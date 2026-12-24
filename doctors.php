<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_role('admin');
$pdo = db();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = required_string('name', 'Name', 150);
            $email = valid_email(required_string('email', 'Email', 255), 'email address');
            $specialization = required_string('specialization', 'Specialization', 120);
            $phone = trim((string) ($_POST['phone'] ?? ''));
            if (mb_strlen($phone) > 30) {
                throw new InvalidArgumentException('Phone must be at most 30 characters.');
            }
            $pdo->beginTransaction();
            if ($id > 0) {
                $query = $pdo->prepare('SELECT u.id FROM doctors d JOIN users u ON u.id = d.user_id WHERE d.id = ?');
                $query->execute([$id]);
                $userId = $query->fetchColumn();
                if (!$userId) {
                    throw new InvalidArgumentException('Doctor not found.');
                }
                $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?')->execute([$name, $email, $userId]);
                $pdo->prepare('UPDATE doctors SET specialization = ?, phone = ? WHERE id = ?')->execute([$specialization, $phone ?: null, $id]);
                if ((string) ($_POST['password'] ?? '') !== '') {
                    $password = (string) $_POST['password'];
                    if (strlen($password) < 10) {
                        throw new InvalidArgumentException('New password must be at least 10 characters.');
                    }
                    $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
                }
                $message = 'Doctor account updated.';
            } else {
                $password = (string) ($_POST['password'] ?? '');
                if (strlen($password) < 10) {
                    throw new InvalidArgumentException('Password must be at least 10 characters.');
                }
                $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, "doctor")')
                    ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                $userId = (int) $pdo->lastInsertId();
                $pdo->prepare('INSERT INTO doctors (user_id, specialization, phone) VALUES (?, ?, ?)')
                    ->execute([$userId, $specialization, $phone ?: null]);
                $message = 'Doctor account created.';
            }
            $pdo->commit();
            flash('success', $message);
            redirect('doctors.php');
        }

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->beginTransaction();
            $query = $pdo->prepare('SELECT user_id FROM doctors WHERE id = ? FOR UPDATE');
            $query->execute([$id]);
            $userId = $query->fetchColumn();
            if (!$userId) {
                throw new InvalidArgumentException('Doctor not found.');
            }
            $query = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE doctor_id = ?');
            $query->execute([$id]);
            if ((int) $query->fetchColumn() > 0) {
                throw new InvalidArgumentException('This doctor has appointments and cannot be deleted.');
            }
            $pdo->prepare('DELETE FROM doctors WHERE id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
            $pdo->commit();
            flash('success', 'Doctor deleted.');
            redirect('doctors.php');
        }
        throw new InvalidArgumentException('Unknown action.');
    } catch (InvalidArgumentException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $exception->getCode() === '23000'
            ? 'That email address is already in use, or this record is linked to other data.'
            : 'The doctor could not be saved. Please check the database connection and try again.';
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $query = $pdo->prepare('SELECT d.id, d.specialization, d.phone, u.name, u.email FROM doctors d JOIN users u ON u.id = d.user_id WHERE d.id = ?');
    $query->execute([(int) $_GET['edit']]);
    $edit = $query->fetch() ?: null;
}
$search = trim((string) ($_GET['q'] ?? ''));
$query = $pdo->prepare('SELECT d.id, d.specialization, d.phone, u.name, u.email FROM doctors d JOIN users u ON u.id = d.user_id WHERE u.name LIKE ? ORDER BY u.name');
$query->execute(['%' . $search . '%']);
$doctors = $query->fetchAll();

show_page_start('Doctors');
?>
<div class="page-heading"><div><p class="eyebrow">Administration</p><h1>Doctors</h1><p class="muted">Create and maintain doctor accounts.</p></div></div>
<?php if ($error): ?><div class="notice notice-error" role="alert"><?= h($error) ?></div><?php endif; ?>
<section class="panel">
    <h2><?= $edit ? 'Edit doctor' : 'Add doctor' ?></h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
        <label>Full name <input name="name" required maxlength="150" value="<?= h($edit['name'] ?? '') ?>"></label>
        <label>Email <input type="email" name="email" required maxlength="255" value="<?= h($edit['email'] ?? '') ?>"></label>
        <label>Specialization <input name="specialization" required maxlength="120" value="<?= h($edit['specialization'] ?? '') ?>"></label>
        <label>Phone <input name="phone" maxlength="30" value="<?= h($edit['phone'] ?? '') ?>"></label>
        <label>Password <?= $edit ? '<span class="muted">(leave blank to keep current)</span>' : '' ?><input type="password" name="password" <?= $edit ? '' : 'required' ?> minlength="10" autocomplete="new-password"></label>
        <div class="form-actions"><button class="button" type="submit"><?= $edit ? 'Save changes' : 'Create doctor' ?></button><?php if ($edit): ?><a class="button button-quiet" href="doctors.php">Cancel</a><?php endif; ?></div>
    </form>
</section>
<section class="panel">
    <div class="section-bar"><h2>Doctor directory</h2><form method="get" class="search-form"><input name="q" placeholder="Search by name" value="<?= h($search) ?>"><button class="button button-secondary" type="submit">Search</button></form></div>
    <div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Specialization</th><th>Phone</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($doctors as $doctor): ?><tr><td><?= h($doctor['name']) ?></td><td><?= h($doctor['email']) ?></td><td><?= h($doctor['specialization']) ?></td><td><?= h($doctor['phone']) ?></td><td class="actions"><a href="doctors.php?edit=<?= (int) $doctor['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Delete this doctor account?')"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $doctor['id'] ?>"><button class="text-danger" type="submit">Delete</button></form></td></tr><?php endforeach; ?>
    <?php if (!$doctors): ?><tr><td colspan="5" class="empty">No doctors found.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php show_page_end(); ?>
