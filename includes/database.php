<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

try {

    $dsn = sprintf(
        "mysql:host=%s;dbname=%s;charset=utf8mb4",
        DB_HOST,
        DB_NAME
    );

    $pdo = new PDO(
        $dsn,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,

            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );

} catch (PDOException $e) {

    error_log(
        '[' . date('Y-m-d H:i:s') . '] Database Connection Error: '
        . $e->getMessage()
        . PHP_EOL,
        3,
        dirname(__DIR__) . '/logs/error.log'
    );

    die('A system error occurred. Please contact the administrator.');

}