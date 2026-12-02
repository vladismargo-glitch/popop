<?php
$driver = getenv('DB_DRIVER') ?: 'sqlite';

if ($driver === 'sqlite') {
    return [
        'driver' => 'sqlite',
        'database' => getenv('DB_DATABASE') ?: dirname(__DIR__) . '/storage/hr.sqlite',
        'foreign_key_constraints' => true,
    ];
}

return [
    'driver' => 'mysql',
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => getenv('DB_PORT') ?: '3306',
    'database' => getenv('DB_DATABASE') ?: 'hr',
    'username' => getenv('DB_USERNAME') ?: 'root',
    'password' => getenv('DB_PASSWORD') ?: '',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
];
