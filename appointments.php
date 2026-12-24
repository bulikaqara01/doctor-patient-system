<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
$user = require_login();
$pdo = db();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    require_role('admin');
    try {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $doctorId = filter_var($_POST['doctor_id'] ?? null, FILTER_VALIDATE_INT);
            $patientId = filter_var($_POST['patient_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$doctorId || !$patientId) {
                throw new InvalidArgumentException('Choose a valid doctor and patient.');
            }
            $date = date_value('appointment_date', 'Appointment date');
            $time = trim((string) ($_POST['appointment_time'] ?? ''));
            if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)) {
                throw new InvalidArgumentException('Enter a valid appointment time.');
            }
            $reason = required_string('reason', 'Reason', 500);
            $status = (string) ($_POST['status'] ?? '');
            if (!in_array($status, ['Pending', 'Completed', 'Cancelled'], true)) {
                throw new InvalidArgumentException('Select a valid appointment status.');
            }
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT id FROM doctors WHERE id = ? FOR UPDATE');
            $lock->execute([$doctorId]);
            if (!$lock->fetchColumn()) {
                throw new InvalidArgumentException('The selected doctor does not exist.');
            }
            $patientCheck = $pdo->prepare('SELECT 1 FROM patients WHERE id = ?');
            $patientCheck->execute([$patientId]);
            if (!$patientCheck->fetchColumn()) {
                throw new InvalidArgumentException('The selected patient does not exist.');
            }

            if ($status === 'Pending') {
                $conflictSql = 'SELECT id FROM appointments
                    WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ?
                    AND status = "Pending" AND id <> ? LIMIT 1';
                $conflict = $pdo->prepare($conflictSql);
                $conflict->execute([$doctorId, $date, $time, $id]);
                if ($conflict->fetchColumn()) {
                    throw new InvalidArgumentException('This doctor already has a pending appointment at that date and time.');
                }
            }

            if ($id > 0) {
                $existing = $pdo->prepare('SELECT doctor_id FROM appointments WHERE id = ? FOR UPDATE');
                $existing->execute([$id]);
                if (!$existing->fetchColumn()) {
                    throw new InvalidArgumentException('Appointment not found.');
                }
                $hasVisit = appointment_has_visit($pdo, $id);
                if ($hasVisit && $status !== 'Completed') {
                    throw new InvalidArgumentException('An appointment with a recorded visit must remain completed.');
                }
                $pdo->prepare('UPDATE appointments SET doctor_id = ?, patient_id = ?, appointment_date = ?, appointment_time = ?, reason = ?, status = ? WHERE id = ?')
                    ->execute([$doctorId, $patientId, $date, $time, $reason, $status, $id]);
                $message = 'Appointment updated.';
            } else {
                $pdo->prepare('INSERT INTO appointments (doctor_id, patient_id, appointment_date, appointment_time, reason, status) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$doctorId, $patientId, $date, $time, $reason, $status]);
                $message = 'Appointment created.';
            }
            $pdo->commit();
            flash('success', $message);
            redirect('appointments.php');
        }

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->beginTransaction();
            $query = $pdo->prepare('SELECT id FROM appointments WHERE id = ? FOR UPDATE');
            $query->execute([$id]);
            if (!$query->fetchColumn()) {
                throw new InvalidArgumentException('Appointment not found.');
            }
            if (appointment_has_visit($pdo, $id)) {
                throw new InvalidArgumentException('An appointment with a recorded visit cannot be deleted.');
            }
            $pdo->prepare('DELETE FROM appointments WHERE id = ?')->execute([$id]);
            $pdo->commit();
            flash('success', 'Appointment deleted.');
            redirect('appointments.php');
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
            ? 'The appointment is linked to other data and cannot be changed.'
            : 'The appointment could not be saved. Please check the database connection and try again.';
    }
}

$edit = null;
if ($user['role'] === 'admin' && isset($_GET['edit'])) {
    $query = $pdo->prepare('SELECT * FROM appointments WHERE id = ?');
    $query->execute([(int) $_GET['edit']]);
    $edit = $query->fetch() ?: null;
}

$doctors = [];
$patients = [];
if ($user['role'] === 'admin') {
    $doctors = $pdo->query('SELECT d.id, u.name, d.specialization FROM doctors d JOIN users u ON u.id = d.user_id ORDER BY u.name')->fetchAll();
    $patients = $pdo->query('SELECT id, full_name FROM patients ORDER BY full_name')->fetchAll();
    $query = $pdo->prepare(
        'SELECT a.*, u.name AS doctor_name, d.id AS doctor_id, d.specialization, p.full_name AS patient_name
         FROM appointments a JOIN doctors d ON d.id = a.doctor_id JOIN users u ON u.id = d.user_id
         JOIN patients p ON p.id = a.patient_id ORDER BY a.appointment_date DESC, a.appointment_time DESC'
    );
    $query->execute();
} else {
    $query = $pdo->prepare(
        'SELECT a.*, u.name AS doctor_name, d.id AS doctor_id, d.specialization, p.full_name AS patient_name
         FROM appointments a JOIN doctors d ON d.id = a.doctor_id JOIN users u ON u.id = d.user_id
         JOIN patients p ON p.id = a.patient_id WHERE d.user_id = ?
         ORDER BY a.appointment_date DESC, a.appointment_time DESC'
    );
    $query->execute([$user['id']]);
}
$appointments = $query->fetchAll();

show_page_start('Appointments');
?>
<div class="page-heading"><div><p class="eyebrow"><?= $user['role'] === 'admin' ? 'Administration' : 'Your schedule' ?></p><h1>Appointments</h1><p class="muted"><?= $user['role'] === 'admin' ? 'Schedule and manage clinic appointments.' : 'Only appointments assigned to you are shown.' ?></p></div></div>
<?php if ($error): ?><div class="notice notice-error" role="alert"><?= h($error) ?></div><?php endif; ?>
<?php if ($user['role'] === 'admin'): ?>
<section class="panel">
    <h2><?= $edit ? 'Edit appointment' : 'Schedule appointment' ?></h2>
    <?php if (!$doctors || !$patients): ?><p class="muted">Add at least one doctor and one patient before scheduling.</p><?php else: ?>
    <form method="post" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
        <label>Doctor <select name="doctor_id" required><option value="">Choose doctor…</option><?php foreach ($doctors as $doctor): ?><option value="<?= (int) $doctor['id'] ?>" <?= (int) ($edit['doctor_id'] ?? 0) === (int) $doctor['id'] ? 'selected' : '' ?>><?= h($doctor['name'] . ' · ' . $doctor['specialization']) ?></option><?php endforeach; ?></select></label>
        <label>Patient <select name="patient_id" required><option value="">Choose patient…</option><?php foreach ($patients as $patient): ?><option value="<?= (int) $patient['id'] ?>" <?= (int) ($edit['patient_id'] ?? 0) === (int) $patient['id'] ? 'selected' : '' ?>><?= h($patient['full_name']) ?></option><?php endforeach; ?></select></label>
        <label>Date <input type="date" name="appointment_date" required value="<?= h($edit['appointment_date'] ?? '') ?>"></label>
        <label>Time <input type="time" name="appointment_time" required value="<?= h(isset($edit['appointment_time']) ? substr((string) $edit['appointment_time'], 0, 5) : '') ?>"></label>
        <label class="span-two">Reason <input name="reason" required maxlength="500" value="<?= h($edit['reason'] ?? '') ?>"></label>
        <label>Status <select name="status" required><?php foreach (['Pending', 'Completed', 'Cancelled'] as $status): ?><option value="<?= h($status) ?>" <?= ($edit['status'] ?? 'Pending') === $status ? 'selected' : '' ?>><?= h($status) ?></option><?php endforeach; ?></select></label>
        <div class="form-actions"><button class="button" type="submit"><?= $edit ? 'Save changes' : 'Schedule appointment' ?></button><?php if ($edit): ?><a class="button button-quiet" href="appointments.php">Cancel</a><?php endif; ?></div>
    </form>
    <?php endif; ?>
</section>
<?php endif; ?>
<section class="panel">
    <h2>Appointment list</h2>
    <div class="table-wrap"><table><thead><tr><th>Date & time</th><th>Doctor</th><th>Patient</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($appointments as $appointment): ?><tr><td><?= h($appointment['appointment_date']) ?><br><span class="muted"><?= h(substr((string) $appointment['appointment_time'], 0, 5)) ?></span></td><td><?= h($appointment['doctor_name']) ?></td><td><?= h($appointment['patient_name']) ?></td><td><?= h($appointment['reason']) ?></td><td><span class="status status-<?= strtolower(h($appointment['status'])) ?>"><?= h($appointment['status']) ?></span></td><td class="actions"><?php if ($user['role'] === 'doctor'): ?><?php if ($appointment['status'] === 'Cancelled'): ?><span class="muted">No visit</span><?php else: ?><a href="visits.php?appointment_id=<?= (int) $appointment['id'] ?>"><?= appointment_has_visit($pdo, (int) $appointment['id']) ? 'View / edit visit' : 'Record visit' ?></a><?php endif; ?><?php else: ?><a href="appointments.php?edit=<?= (int) $appointment['id'] ?>">Edit</a><a href="history.php?patient_id=<?= (int) $appointment['patient_id'] ?>">History</a><form method="post" onsubmit="return confirm('Delete this appointment?')"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $appointment['id'] ?>"><button class="text-danger" type="submit">Delete</button></form><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$appointments): ?><tr><td colspan="6" class="empty">No appointments found.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php show_page_end(); ?>
