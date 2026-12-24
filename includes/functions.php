<?php
declare(strict_types=1);

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect('login.php');
    }
    return $user;
}

function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('You are not authorized to access this page.');
    }
    return $user;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(419);
        exit('The form expired. Please go back and try again.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function required_string(string $key, string $label, int $maxLength): string
{
    $value = trim((string) ($_POST[$key] ?? ''));
    if ($value === '' || mb_strlen($value) > $maxLength) {
        throw new InvalidArgumentException($label . ' is required and must be at most ' . $maxLength . ' characters.');
    }
    return $value;
}

function valid_email(string $value, string $label): string
{
    if (!filter_var($value, FILTER_VALIDATE_EMAIL) || mb_strlen($value) > 255) {
        throw new InvalidArgumentException('Enter a valid ' . $label . '.');
    }
    return $value;
}

function date_value(string $key, string $label): string
{
    $value = trim((string) ($_POST[$key] ?? ''));
    $date = DateTime::createFromFormat('Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException('Enter a valid ' . strtolower($label) . '.');
    }
    return $value;
}

function show_page_start(string $title): void
{
    $user = current_user();
    $notice = take_flash();
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= h($title) ?> | Clinic Desk</title>
        <link rel="stylesheet" href="assets/style.css">
    </head>
    <body>
    <header class="topbar">
        <a class="brand" href="index.php">Clinic Desk</a>
        <?php if ($user): ?>
            <nav aria-label="Main navigation">
                <a href="index.php">Dashboard</a>
                <?php if ($user['role'] === 'admin'): ?>
                    <a href="doctors.php">Doctors</a>
                    <a href="patients.php">Patients</a>
                <?php endif; ?>
                <a href="appointments.php">Appointments</a>
                <a href="history.php">Patient history</a>
                <span class="user-label"><?= h($user['name']) ?> · <?= h(ucfirst($user['role'])) ?></span>
                <form class="inline-form" action="logout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <button class="link-button" type="submit">Log out</button>
                </form>
            </nav>
        <?php endif; ?>
    </header>
    <main class="container">
        <?php if ($notice): ?>
            <div class="notice notice-<?= h($notice['type']) ?>" role="status"><?= h($notice['message']) ?></div>
        <?php endif; ?>
    <?php
}

function show_page_end(): void
{
    ?>
    </main>
    <footer class="footer">Clinic Desk · Fictional patient data only</footer>
    </body>
    </html>
    <?php
}

function appointment_has_visit(PDO $pdo, int $appointmentId): bool
{
    $statement = $pdo->prepare('SELECT 1 FROM visits WHERE appointment_id = ?');
    $statement->execute([$appointmentId]);
    return (bool) $statement->fetchColumn();
}
