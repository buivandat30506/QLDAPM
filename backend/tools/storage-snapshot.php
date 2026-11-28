<?php

// Read-only inventory, including deterministic row hashes across MySQL/MariaDB.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$result = [];
$schemas = [];
foreach (['ops', 'mysql', 'finance'] as $node) {
    if (config('database.topology') === 'single-database') $node = 'mysql';
    $db = Illuminate\Support\Facades\DB::connection($node);
    if (isset($schemas[$db->getDatabaseName()])) continue;
    $schemas[$db->getDatabaseName()] = true;
    $tables = $db->select("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME", [$db->getDatabaseName()]);
    foreach ($tables as $table) {
        $name = $table->TABLE_NAME;
        $hashes = [];
        foreach ($db->table($name)->cursor() as $row) {
            $values = (array) $row;
            ksort($values);
            foreach ($values as &$value) {
                if ($value !== null) {
                    $value = (string) $value;
                    // MariaDB preserves JSON whitespace; MySQL normalizes it.
                    if (str_starts_with($value, '{') || str_starts_with($value, '[')) {
                        $json = json_decode($value, true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            $normalize = function ($item) use (&$normalize) {
                                if (is_array($item)) {
                                    if (! array_is_list($item)) ksort($item);
                                    return array_map($normalize, $item);
                                }
                                return $item;
                            };
                            $value = json_encode($normalize($json), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        }
                    }
                }
            }
            unset($value);
            $hashes[] = hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
        }
        sort($hashes);
        $result[$node][$name] = ['rows' => count($hashes), 'sha256' => hash('sha256', implode('', $hashes))];
    }
}
echo json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
