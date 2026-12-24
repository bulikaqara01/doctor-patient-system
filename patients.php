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
            $name = required_string('full_name', 'Full name', 180);
            $birthDate = date_value('birth_date', 'Birth date');
            $gender = (string) ($_POST['gender'] ?? '');
            if (!in_array($gender, ['Female', 'Male', 'Other'], true)) {
                throw new InvalidArgumentException('Select a valid gender.');
            }
            $phone = trim((string) ($_POST['phone'] ?? ''));
            if (mb_strlen($phone) > 30) {
                throw new InvalidArgumentException('Phone must be at most 30 characters.');
            }
            $email = trim((string) ($_POST['email'] ?? ''));
            if ($email !== '') {
                $email = valid_email($email, 'email address');
            } else {
                $email = null;
            }
            $values = [$name, $birthDate, $gender, $phone ?: null, $email];
            if ($id > 0) {
                $values[] = $id;
                $pdo->prepare('UPDATE patients SET full_name = ?, birth_date = ?, gender = ?, phone = ?, email = ? WHERE id = ?')->execute($values);
                flash('success', 'Patient updated.');
            } else {
                $pdo->prepare('INSERT INTO patients (full_name, birth_date, gender, phone, email) VALUES (?, ?, ?, ?, ?)')->execute($values);
                flash('success', 'Patient added.');
            }
            redirect('patients.php');
        }
        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $check = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE patient_id = ?');
            $check->execute([$id]);
            if ((int) $check->fetchColumn() > 0) {
                throw new InvalidArgumentException('This patient has appointments and cannot be deleted.');
            }
            $pdo->prepare('DELETE FROM patients WHERE id = ?')->execute([$id]);
            flash('success', 'Patient deleted.');
            redirect('patients.php');
        }
        throw new InvalidArgumentException('Unknown action.');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        $error = $exception->getCode() === '23000'
            ? 'This patient is linked to other data and cannot be deleted.'
            : 'The patient could not be saved. Please check the database connection and try again.';
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $query = $pdo->prepare('SELECT * FROM patients WHERE id = ?');
    $query->execute([(int) $_GET['edit']]);
    $edit = $query->fetch() ?: null;
}
$search = trim((string) ($_GET['q'] ?? ''));
$query = $pdo->prepare('SELECT * FROM patients WHERE full_name LIKE ? ORDER BY full_name');
$query->execute(['%' . $search . '%']);
$patients = $query->fetchAll();

show_page_start('Patients');
?>
<div class="page-heading"><div><p class="eyebrow">Administration</p><h1>Patients</h1><p class="muted">Maintain fictional patient records.</p></div></div>
<?php if ($error): ?><div class="notice notice-error" role="alert"><?= h($error) ?></div><?php endif; ?>
<section class="panel">
    <h2><?= $edit ? 'Edit patient' : 'Add patient' ?></h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
        <label>Full name <input name="full_name" required maxlength="180" value="<?= h($edit['full_name'] ?? '') ?>"></label>
        <label>Birth date <input type="date" name="birth_date" required value="<?= h($edit['birth_date'] ?? '') ?>"></label>
        <label>Gender <select name="gender" required><option value="">Select…</option><?php foreach (['Female', 'Male', 'Other'] as $gender): ?><option value="<?= h($gender) ?>" <?= ($edit['gender'] ?? '') === $gender ? 'selected' : '' ?>><?= h($gender) ?></option><?php endforeach; ?></select></label>
        <label>Phone <input name="phone" maxlength="30" value="<?= h($edit['phone'] ?? '') ?>"></label>
        <label>Email <input type="email" name="email" maxlength="255" value="<?= h($edit['email'] ?? '') ?>"></label>
        <div class="form-actions"><button class="button" type="submit"><?= $edit ? 'Save changes' : 'Add patient' ?></button><?php if ($edit): ?><a class="button button-quiet" href="patients.php">Cancel</a><?php endif; ?></div>
    </form>
</section>
<section class="panel">
    <div class="section-bar"><h2>Patient directory</h2><form method="get" class="search-form"><input name="q" placeholder="Search by name" value="<?= h($search) ?>"><button class="button button-secondary" type="submit">Search</button></form></div>
    <div class="table-wrap"><table><thead><tr><th>Name</th><th>Birth date</th><th>Gender</th><th>Phone</th><th>Email</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($patients as $patient): ?><tr><td><?= h($patient['full_name']) ?></td><td><?= h($patient['birth_date']) ?></td><td><?= h($patient['gender']) ?></td><td><?= h($patient['phone']) ?></td><td><?= h($patient['email']) ?></td><td class="actions"><a href="patients.php?edit=<?= (int) $patient['id'] ?>">Edit</a><a href="history.php?patient_id=<?= (int) $patient['id'] ?>">History</a><form method="post" onsubmit="return confirm('Delete this patient?')"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $patient['id'] ?>"><button class="text-danger" type="submit">Delete</button></form></td></tr><?php endforeach; ?>
    <?php if (!$patients): ?><tr><td colspan="6" class="empty">No patients found.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php show_page_end(); ?>
