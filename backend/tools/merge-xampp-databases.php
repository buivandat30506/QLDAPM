<?php

// Invoked by scripts/merge-xampp.py after all application writers have stopped.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Support\DomainTableNames;
use Illuminate\Support\Facades\DB;

$backup = realpath($argv[1] ?? '') ?: throw new RuntimeException('Backup directory required');
$backupRoot = realpath(__DIR__.'/../../backups').DIRECTORY_SEPARATOR;
if (! str_starts_with($backup, $backupRoot) || ! app()->environment('local') || config('database.topology') !== 'single-server') {
    throw new RuntimeException('Only the original local XAMPP schemas may be merged');
}
$sources = ['ops' => 'airline_ops', 'mysql' => 'airline_commerce', 'finance' => 'airline_finance'];
foreach ($sources as $node => $schema) {
    if (config("database.connections.$node.host") !== '127.0.0.1' || DB::connection($node)->getDatabaseName() !== $schema) {
        throw new RuntimeException('Unexpected source connection');
    }
}
$pdo = DB::connection('mysql')->getPdo();
$pdo->exec("SET time_zone = '+00:00'");
$quote = fn ($name) => '`'.str_replace('`', '``', $name).'`';
if ($pdo->query("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='airline'")->fetchColumn()) {
    throw new RuntimeException('Destination airline exists; refusing to overwrite');
}
$mapping = [];
$names = [];
foreach ($sources as $node => $schema) {
    foreach (['TRIGGERS' => 'TRIGGER_SCHEMA', 'ROUTINES' => 'ROUTINE_SCHEMA', 'EVENTS' => 'EVENT_SCHEMA', 'VIEWS' => 'TABLE_SCHEMA'] as $kind => $column) {
        $query = $pdo->prepare("SELECT COUNT(*) FROM information_schema.$kind WHERE $column = ?");
        $query->execute([$schema]);
        if ($query->fetchColumn()) throw new RuntimeException("Review $kind before copying $schema");
    }
    $tables = $pdo->query('SHOW FULL TABLES FROM '.$quote($schema)." WHERE Table_type='BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $physical = DomainTableNames::resolve($table, DomainTableNames::aliases($node));
        if (isset($names[$physical])) throw new RuntimeException('Unexpected name collision: '.$physical);
        $names[$physical] = true;
        $mapping[] = compact('node', 'schema', 'table', 'physical');
    }
}
file_put_contents($backup.'/table-mapping.json', json_encode($mapping, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
$snapshot = function (string $schema, string $table) use ($pdo, $quote): array {
    $rows = $pdo->query('SELECT * FROM '.$quote($schema).'.'.$quote($table));
    $hashes = [];
    while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
        ksort($row);
        foreach ($row as &$value) if ($value !== null) $value = (string) $value;
        unset($value);
        $hashes[] = hash('sha256', json_encode($row, JSON_THROW_ON_ERROR));
    }
    sort($hashes);

    return ['rows' => count($hashes), 'sha256' => hash('sha256', implode('', $hashes))];
};
$before = [];
foreach ($mapping as $item) $before[$item['schema'].'.'.$item['table']] = $snapshot($item['schema'], $item['table']);
file_put_contents($backup.'/source-counts-hashes.json', json_encode($before, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
$pdo->exec('CREATE DATABASE `airline` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
try {
    foreach ($mapping as $item) {
        ['schema' => $schema, 'table' => $table, 'physical' => $physical, 'node' => $node] = $item;
        $ddl = $pdo->query('SHOW CREATE TABLE '.$quote($schema).'.'.$quote($table))->fetch(PDO::FETCH_NUM)[1];
        $ddl = preg_replace('/^CREATE TABLE `[^`]+`/', 'CREATE TABLE `airline`.'.$quote($physical), $ddl, 1);
        $ddl = preg_replace_callback('/REFERENCES (?:`([^`]+)`\.)?`([^`]+)`/', function ($match) use ($node, $schema, $quote) {
            if ($match[1] !== '' && $match[1] !== $schema) throw new RuntimeException('Unexpected cross-schema reference');
            return 'REFERENCES `airline`.'.$quote(DomainTableNames::resolve($match[2], DomainTableNames::aliases($node)));
        }, $ddl);
        $pdo->exec($ddl);
        $pdo->exec('INSERT INTO `airline`.'.$quote($physical).' SELECT * FROM '.$quote($schema).'.'.$quote($table));
    }
} finally {
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
}
$after = [];
foreach ($mapping as $item) {
    $key = $item['schema'].'.'.$item['table'];
    $after[$key] = $snapshot('airline', $item['physical']);
    if ($before[$key] !== $after[$key]) throw new RuntimeException('Copy verification failed: '.$key);
}
file_put_contents($backup.'/merged-counts-hashes.json', json_encode($after, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
echo json_encode(['database' => 'airline', 'tables' => count($mapping), 'rows' => array_sum(array_column($after, 'rows')), 'all_rows_identical' => true], JSON_THROW_ON_ERROR).PHP_EOL;
