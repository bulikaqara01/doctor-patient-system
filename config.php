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

    $databaseUrl = getenv('DATABASE_URL');
    if ($databaseUrl) {
        $url = parse_url($databaseUrl);
        $host = $url['host'] ?? '127.0.0.1';
        $port = (string) ($url['port'] ?? '3306');
        $database = isset($url['path']) ? ltrim((string) $url['path'], '/') : '';
        $username = $url['user'] ?? '';
        $password = isset($url['pass']) ? rawurldecode((string) $url['pass']) : '';
    } else {
        $host = getenv('DB_HOST') ?: getenv('MYSQL_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: getenv('MYSQL_PORT') ?: '3306';
        $database = getenv('DB_NAME') ?: getenv('MYSQL_DATABASE') ?: 'doctor_patient_db';
        $username = getenv('DB_USER') ?: getenv('MYSQL_USER') ?: 'root';
        $password = getenv('DB_PASSWORD') ?: getenv('MYSQL_PASSWORD') ?: '';
    }

    try {
        $pdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
                PDO::MYSQL_ATTR_CONNECT_TIMEOUT => 5,
            ]
        );
    } catch (PDOException $exception) {
        throw new RuntimeException(
            'Database connection failed. Configure DB_HOST, DB_PORT, DB_NAME, DB_USER, and DB_PASSWORD.',
            0,
            $exception
        );
    }

    return $pdo;
}
