<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$email = 'admin@clinic.test';
$password = 'ClinicDemo123!';
$statement = db()->prepare('SELECT id FROM users WHERE email = ?');
$statement->execute([$email]);
if ($statement->fetchColumn()) {
    fwrite(STDOUT, "Demo administrator already exists: {$email}\n");
    exit(0);
}

db()->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, "admin")')
    ->execute(['Clinic Administrator', $email, password_hash($password, PASSWORD_DEFAULT)]);
fwrite(STDOUT, "Demo administrator created.\nEmail: {$email}\nPassword: {$password}\n");
