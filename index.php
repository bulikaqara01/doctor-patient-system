<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
$user = require_login();
$pdo = db();

if ($user['role'] === 'admin') {
    $counts = [
        'Doctors' => (int) $pdo->query('SELECT COUNT(*) FROM doctors')->fetchColumn(),
        'Patients' => (int) $pdo->query('SELECT COUNT(*) FROM patients')->fetchColumn(),
        'Appointments' => (int) $pdo->query('SELECT COUNT(*) FROM appointments')->fetchColumn(),
        'Visits' => (int) $pdo->query('SELECT COUNT(*) FROM visits')->fetchColumn(),
    ];
} else {
    $statement = $pdo->prepare(
        'SELECT
            (SELECT COUNT(*) FROM appointments a JOIN doctors d ON d.id = a.doctor_id WHERE d.user_id = ?) AS appointments,
            (SELECT COUNT(*) FROM visits v JOIN appointments a ON a.id = v.appointment_id JOIN doctors d ON d.id = a.doctor_id WHERE d.user_id = ?) AS visits'
    );
    $statement->execute([$user['id'], $user['id']]);
    $totals = $statement->fetch();
    $counts = ['Appointments' => (int) $totals['appointments'], 'Visits' => (int) $totals['visits']];
}

show_page_start('Dashboard');
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Overview</p>
        <h1>Welcome, <?= h($user['name']) ?></h1>
        <p class="muted">Here is your clinic activity at a glance.</p>
    </div>
</section>
<section class="stat-grid" aria-label="Clinic statistics">
    <?php foreach ($counts as $label => $count): ?>
        <article class="stat-card">
            <span class="stat-label"><?= h($label) ?></span>
            <strong><?= $count ?></strong>
        </article>
    <?php endforeach; ?>
</section>
<section class="panel">
    <h2>Quick links</h2>
    <div class="quick-links">
        <?php if ($user['role'] === 'admin'): ?>
            <a class="button" href="doctors.php">Manage doctors</a>
            <a class="button button-secondary" href="patients.php">Manage patients</a>
        <?php endif; ?>
        <a class="button button-secondary" href="appointments.php">View appointments</a>
        <a class="button button-secondary" href="history.php">Patient history</a>
    </div>
</section>
<?php show_page_end(); ?>
