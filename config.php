<?php
declare(strict_types=1);

// HTTPS is terminated at Wasmer's edge proxy, so PHP can see HTTP internally.
$requestIsHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

session_set_cookie_params([
    'httponly' => true,
    'secure' => $requestIsHttps,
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
    if (is_string($databaseUrl) && trim($databaseUrl) !== '') {
        $url = parse_url($databaseUrl);
        if ($url === false || empty($url['host'])) {
            throw new RuntimeException('DATABASE_URL is not a valid database URL.');
        }
        if (isset($url['scheme']) && !in_array(strtolower($url['scheme']), ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('DATABASE_URL must use the mysql:// or mariadb:// scheme.');
        }

        $host = $url['host'];
        $port = (string) ($url['port'] ?? '3306');
        $database = isset($url['path']) ? rawurldecode(ltrim((string) $url['path'], '/')) : '';
        $username = isset($url['user']) ? rawurldecode((string) $url['user']) : '';
        $password = isset($url['pass']) ? rawurldecode((string) $url['pass']) : '';
    } else {
        $host = getenv('DB_HOST') ?: getenv('MYSQL_HOST') ?: 'db.fr-roub1.bengt.wasmernet.com';
        $port = getenv('DB_PORT') ?: getenv('MYSQL_PORT') ?: '20184';
        $database = getenv('DB_NAME') ?: getenv('MYSQL_DATABASE') ?: 'db_080758f9';
        $username = getenv('DB_USER') ?: getenv('MYSQL_USER') ?: 'user_3317c91d';
        $password = getenv('DB_PASSWORD') ?: getenv('MYSQL_PASSWORD') ?: 'pw_fVQRSOdzikStCBTStEQagGmXOYnnr4Gg';
    }

    if ($database === '') {
        throw new RuntimeException('Set the database name in DATABASE_URL or DB_NAME.');
    }

    if (!extension_loaded('pdo_mysql')) {
        throw new RuntimeException('The PHP pdo_mysql extension is required to connect to the database.');
    }

    try {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ];
        if (defined('PDO::MYSQL_ATTR_CONNECT_TIMEOUT')) {
            $options[PDO::MYSQL_ATTR_CONNECT_TIMEOUT] = 5;
        }

        $pdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
            $username,
            $password,
            $options
        );
    } catch (PDOException $exception) {
        throw new RuntimeException(
            'Database connection failed. Check DATABASE_URL or DB_HOST, DB_PORT, DB_NAME, DB_USER, and DB_PASSWORD.',
            0,
            $exception
        );
    }

    return $pdo;
}
