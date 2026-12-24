<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
$user = require_login();
$pdo = db();
$selectedId = filter_var($_GET['patient_id'] ?? null, FILTER_VALIDATE_INT);

if ($user['role'] === 'admin') {
    $patients = $pdo->query('SELECT id, full_name FROM patients ORDER BY full_name')->fetchAll();
} else {
    $query = $pdo->prepare(
        'SELECT DISTINCT p.id, p.full_name FROM patients p
         JOIN appointments a ON a.patient_id = p.id JOIN doctors d ON d.id = a.doctor_id
         WHERE d.user_id = ? ORDER BY p.full_name'
    );
    $query->execute([$user['id']]);
    $patients = $query->fetchAll();
}

$patient = null;
$history = [];
if ($selectedId) {
    $patientQuery = $pdo->prepare('SELECT id, full_name, birth_date, gender, phone, email FROM patients WHERE id = ?');
    $patientQuery->execute([$selectedId]);
    $patient = $patientQuery->fetch();
    if ($patient) {
        $sql = 'SELECT a.id AS appointment_id, a.appointment_date, a.appointment_time, a.reason, a.status,
                       u.name AS doctor_name, v.diagnosis, v.treatment, v.notes, v.created_at
                FROM appointments a JOIN doctors d ON d.id = a.doctor_id JOIN users u ON u.id = d.user_id
                LEFT JOIN visits v ON v.appointment_id = a.id
                WHERE a.patient_id = ?';
        $parameters = [$selectedId];
        if ($user['role'] === 'doctor') {
            $sql .= ' AND d.user_id = ?';
            $parameters[] = $user['id'];
        }
        $sql .= ' ORDER BY a.appointment_date DESC, a.appointment_time DESC';
        $query = $pdo->prepare($sql);
        $query->execute($parameters);
        $history = $query->fetchAll();
        if ($user['role'] === 'doctor' && !$history) {
            $patient = null;
            http_response_code(404);
        }
    }
}

show_page_start('Patient history');
?>
<div class="page-heading"><div><p class="eyebrow">Records</p><h1>Patient history</h1><p class="muted">Appointments and recorded visits, ordered by date.</p></div></div>
<section class="panel">
    <form method="get" class="search-form">
        <label class="select-label">Patient
            <select name="patient_id" required>
                <option value="">Choose a patient…</option>
                <?php foreach ($patients as $option): ?><option value="<?= (int) $option['id'] ?>" <?= $selectedId === (int) $option['id'] ? 'selected' : '' ?>><?= h($option['full_name']) ?></option><?php endforeach; ?>
            </select>
        </label>
        <button class="button" type="submit">Show history</button>
    </form>
</section>
<?php if ($selectedId && !$patient): ?><div class="notice notice-error" role="alert">Patient not found or you are not authorized to view this history.</div><?php endif; ?>
<?php if ($patient): ?>
<section class="panel">
    <div class="section-bar"><div><h2><?= h($patient['full_name']) ?></h2><p class="muted"><?= h($patient['birth_date']) ?> · <?= h($patient['gender']) ?></p></div><span><?= count($history) ?> appointment(s)</span></div>
    <div class="table-wrap"><table><thead><tr><th>Date</th><th>Doctor</th><th>Reason</th><th>Status</th><th>Diagnosis / treatment / notes</th></tr></thead><tbody>
    <?php foreach ($history as $item): ?><tr><td><?= h($item['appointment_date']) ?><br><span class="muted"><?= h(substr((string) $item['appointment_time'], 0, 5)) ?></span></td><td><?= h($item['doctor_name']) ?></td><td><?= h($item['reason']) ?></td><td><span class="status status-<?= strtolower(h($item['status'])) ?>"><?= h($item['status']) ?></span></td><td><?php if ($item['diagnosis']): ?><strong>Diagnosis:</strong> <?= nl2br(h($item['diagnosis'])) ?><br><strong>Treatment:</strong> <?= nl2br(h($item['treatment'])) ?><?php if ($item['notes']): ?><br><strong>Notes:</strong> <?= nl2br(h($item['notes'])) ?><?php endif; ?><?php else: ?><span class="muted">No visit recorded.</span><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$history): ?><tr><td colspan="5" class="empty">No appointment history available.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php endif; ?>
<?php show_page_end(); ?>
