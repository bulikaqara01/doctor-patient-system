<?php
declare(strict_types=1);

session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/includes/functions.php';

function db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: 'db.fr-roub1.bengt.wasmernet.com';
    $database = getenv('DB_NAME') ?: 'db_080758f9';
    $username = getenv('DB_USER') ?: 'user_3317c91d';
    $password = getenv('DB_PASSWORD') ?: 'pw_fVQRSOdzikStCBTStEQagGmXOYnnr4Gg';
    $port = getenv('DB_PORT') ?: '20184';
    $pdo = new PDO(
        "mysql:host={$host};dbname={$database};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $pdo;
}
