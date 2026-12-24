<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
$user = require_role('doctor');
$pdo = db();
$appointmentId = filter_var($_GET['appointment_id'] ?? $_POST['appointment_id'] ?? null, FILTER_VALIDATE_INT);
if (!$appointmentId) {
    redirect('appointments.php');
}
$error = '';

$query = $pdo->prepare(
    'SELECT a.id, a.patient_id, a.status, a.appointment_date, a.appointment_time, a.reason,
            p.full_name AS patient_name, u.name AS doctor_name
     FROM appointments a JOIN doctors d ON d.id = a.doctor_id JOIN users u ON u.id = d.user_id
     JOIN patients p ON p.id = a.patient_id
     WHERE a.id = ? AND d.user_id = ?'
);
$query->execute([$appointmentId, $user['id']]);
$appointment = $query->fetch();
if (!$appointment) {
    http_response_code(404);
    exit('Appointment not found or you are not authorized to view it.');
}
if ($appointment['status'] === 'Cancelled') {
    http_response_code(409);
    exit('A visit cannot be recorded for a cancelled appointment.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $diagnosis = required_string('diagnosis', 'Diagnosis', 5000);
        $treatment = required_string('treatment', 'Treatment', 5000);
        $notes = trim((string) ($_POST['notes'] ?? ''));
        if (mb_strlen($notes) > 5000) {
            throw new InvalidArgumentException('Notes must be at most 5,000 characters.');
        }
        $pdo->beginTransaction();
        $doctorLock = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ? FOR UPDATE');
        $doctorLock->execute([$user['id']]);
        $doctorId = $doctorLock->fetchColumn();
        if (!$doctorId) {
            throw new InvalidArgumentException('Your doctor account is no longer available.');
        }
        $lock = $pdo->prepare('SELECT status FROM appointments WHERE id = ? AND doctor_id = ? FOR UPDATE');
        $lock->execute([$appointmentId, $doctorId]);
        $status = $lock->fetchColumn();
        if ($status === false) {
            throw new InvalidArgumentException('Appointment is no longer available to you.');
        }
        if ($status === 'Cancelled') {
            throw new InvalidArgumentException('A visit cannot be recorded for a cancelled appointment.');
        }
        $existing = $pdo->prepare('SELECT id FROM visits WHERE appointment_id = ?');
        $existing->execute([$appointmentId]);
        if ($existing->fetchColumn()) {
            $pdo->prepare('UPDATE visits SET diagnosis = ?, treatment = ?, notes = ? WHERE appointment_id = ?')
                ->execute([$diagnosis, $treatment, $notes ?: null, $appointmentId]);
        } else {
            $pdo->prepare('INSERT INTO visits (appointment_id, diagnosis, treatment, notes) VALUES (?, ?, ?, ?)')
                ->execute([$appointmentId, $diagnosis, $treatment, $notes ?: null]);
        }
        $pdo->prepare('UPDATE appointments SET status = "Completed" WHERE id = ?')->execute([$appointmentId]);
        $pdo->commit();
        flash('success', 'Visit saved and appointment marked completed.');
        redirect('visits.php?appointment_id=' . $appointmentId);
    } catch (InvalidArgumentException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = 'The visit could not be saved. Please check the database connection and try again.';
    }
}

$query = $pdo->prepare('SELECT diagnosis, treatment, notes FROM visits WHERE appointment_id = ?');
$query->execute([$appointmentId]);
$visit = $query->fetch() ?: [];

show_page_start('Patient visit');
?>
<div class="page-heading"><div><p class="eyebrow">Clinical record</p><h1>Visit details</h1><p class="muted"><?= h($appointment['patient_name']) ?> · <?= h($appointment['appointment_date']) ?> at <?= h(substr((string) $appointment['appointment_time'], 0, 5)) ?></p></div><a class="button button-quiet" href="appointments.php">Back to appointments</a></div>
<?php if ($error): ?><div class="notice notice-error" role="alert"><?= h($error) ?></div><?php endif; ?>
<section class="panel">
    <div class="record-summary"><div><span class="muted">Reason</span><strong><?= h($appointment['reason']) ?></strong></div><div><span class="muted">Status</span><strong><?= h($appointment['status']) ?></strong></div></div>
    <form method="post" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="appointment_id" value="<?= (int) $appointmentId ?>">
        <label>Diagnosis <textarea name="diagnosis" required maxlength="5000" rows="4"><?= h($visit['diagnosis'] ?? '') ?></textarea></label>
        <label>Treatment <textarea name="treatment" required maxlength="5000" rows="4"><?= h($visit['treatment'] ?? '') ?></textarea></label>
        <label>Notes <textarea name="notes" maxlength="5000" rows="4"><?= h($visit['notes'] ?? '') ?></textarea></label>
        <button class="button" type="submit"><?= $visit ? 'Update visit' : 'Save visit and complete appointment' ?></button>
    </form>
</section>
<?php show_page_end(); ?>
