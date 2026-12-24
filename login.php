<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

if (current_user()) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if (filter_var($email, FILTER_VALIDATE_EMAIL) && $password !== '') {
        try {
            $statement = db()->prepare('SELECT id, name, email, password, role FROM users WHERE email = ?');
            $statement->execute([$email]);
            $user = $statement->fetch();
            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                unset($user['password']);
                $_SESSION['user'] = $user;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                redirect('index.php');
            }
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            $error = 'The database is currently unavailable. Please try again later.';
        } finally {
            unset($statement);
        }
    }
    if ($error === '') {
        $error = 'Email or password is incorrect.';
    }
}

show_page_start('Sign in');
?>
<section class="auth-card">
    <p class="eyebrow">Clinic management</p>
    <h1>Sign in</h1>
    <p class="muted">Use your administrator or doctor account to continue.</p>
    <?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= h($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <label>Email <input type="email" name="email" required maxlength="255" autocomplete="username"></label>
        <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
        <button class="button" type="submit">Sign in</button>
    </form>
</section>
<?php show_page_end(); ?>
