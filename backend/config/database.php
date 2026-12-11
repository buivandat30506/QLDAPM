<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 30/10/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Định nghĩa database chung và ba connection logic ops/mysql/finance.
 */

$unified = env('DB_TOPOLOGY', 'single-database') === 'single-database';
$connection = fn ($host, $database, $node) => [
    'driver' => 'mysql', 'host' => $host, 'port' => env('DB_PORT', 3306),
    'database' => $database, 'username' => env('DB_USERNAME', 'root'),
    'password' => env('DB_PASSWORD'), 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '', 'strict' => true, 'engine' => 'InnoDB',
    'timezone' => '+00:00',
    'options' => [PDO::ATTR_TIMEOUT => 3],
    'table_aliases' => $unified ? \App\Support\DomainTableNames::aliases($node) : [],
];

return [
    'default' => 'mysql',
    'topology' => env('DB_TOPOLOGY', 'single-database'),
    'connections' => [
        'mysql' => $connection(env('DB_HOST', '127.0.0.1'), env('DB_DATABASE', 'airline'), 'mysql'),
        'ops' => $connection($unified ? env('DB_HOST', '127.0.0.1') : env('DB1_HOST', '127.0.0.1'), $unified ? env('DB_DATABASE', 'airline') : env('DB1_DATABASE', env('DB_DATABASE', 'airline_ops')), 'ops'),
        'finance' => $connection($unified ? env('DB_HOST', '127.0.0.1') : env('DB3_HOST', '127.0.0.1'), $unified ? env('DB_DATABASE', 'airline') : env('DB3_DATABASE', env('DB_DATABASE', 'airline_finance')), 'finance'),
    ],
    'migrations' => ['table' => 'migrations', 'update_date_on_publish' => true],
];
