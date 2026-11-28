<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

$result = ['nodes' => [], 'foreign_keys_checked' => 0];
$schemas = [];
foreach (['ops', 'mysql', 'finance'] as $node) {
    if (config('database.topology') === 'single-database') $node = 'mysql';
    $db = DB::connection($node);
    $schema = $db->getDatabaseName();
    if (isset($schemas[$schema])) continue;
    $schemas[$schema] = true;
    // Physical table names from information_schema must bypass module aliases.
    $db = DB::connection('mysql')->getDatabaseName() === $schema ? DB::connection('mysql') : $db;
    $tables = $db->select("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME", [$schema]);
    foreach ($tables as $table) {
        $count = $db->table($table->TABLE_NAME)->count();
        if ($count === 0) throw new RuntimeException("Empty table: $node.$table->TABLE_NAME");
        $result['nodes'][$node]['tables'][$table->TABLE_NAME] = $count;
    }
    $keys = $db->select('SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_SCHEMA, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION', [$schema]);
    $groups = [];
    foreach ($keys as $key) $groups[$key->TABLE_NAME.'.'.$key->CONSTRAINT_NAME][] = $key;
    $quote = fn ($name) => '`'.str_replace('`', '``', $name).'`';
    foreach ($groups as $name => $columns) {
        $first = $columns[0];
        if (config('database.topology') === 'single-database' && $first->REFERENCED_TABLE_SCHEMA !== $schema) throw new RuntimeException('Foreign key still references an old database');
        $join = []; $nonnull = [];
        foreach ($columns as $column) {
            $join[] = 'c.'.$quote($column->COLUMN_NAME).' = p.'.$quote($column->REFERENCED_COLUMN_NAME);
            $nonnull[] = 'c.'.$quote($column->COLUMN_NAME).' IS NOT NULL';
        }
        $sql = 'SELECT COUNT(*) AS n FROM '.$quote($first->TABLE_NAME).' c LEFT JOIN '.$quote($first->REFERENCED_TABLE_SCHEMA).'.'.$quote($first->REFERENCED_TABLE_NAME).' p ON '.implode(' AND ', $join).' WHERE '.implode(' AND ', $nonnull).' AND p.'.$quote($first->REFERENCED_COLUMN_NAME).' IS NULL';
        if ($db->selectOne($sql)->n > 0) throw new RuntimeException("Orphan foreign key: $node.$name");
        $result['foreign_keys_checked']++;
    }
    $result['nodes'][$node]['database'] = $schema;
}
$flights = DB::connection('ops')->table('flights')->pluck('id')->all();
if (DB::table('inventory')->whereNotIn('flight_id', $flights)->exists()) throw new RuntimeException('Orphan flight inventory');
$result['all_tables_populated'] = true;
$result['flight_projection_valid'] = true;
echo json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
