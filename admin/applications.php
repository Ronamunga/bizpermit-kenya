<?php
require_once __DIR__ . '/../config.php';
require_role('admin');

refresh_license_status($pdo);

$fs = (string) ($_GET['status'] ?? 'pending');
$days = (int) ($_GET['days'] ?? 30);
if (!in_array($days, [30, 60, 90], true)) {
    $days = 30;
}

$sql = 'SELECT a.*, t.type_name, b.business_name, u.full_name
        FROM applications a
        JOIN licenses l ON l.license_id = a.license_id
        JOIN businesses b ON b.business_id = l.business_id
        JOIN users u ON u.user_id = b.user_id
        JOIN license_types t ON t.type_id = l.type_id';
$params = [];
if ($fs === 'pending') {
    $sql .= " WHERE a.status IN ('Submitted','Under Review')";
} elseif (in_array($fs, APP_STATUSES, true)) {
    $sql .= ' WHERE a.status = ?';
    $params[] = $fs;
} else {
    $fs = 'all';
}
$sql .= ' ORDER BY a.submission_date ASC, a.application_id ASC';
$apps = rows($pdo, $sql, $params);

$expiring = rows($pdo,
    'SELECT l.*, t.type_name, a.authority_name, b.business_name, u.full_name, u.email
     FROM licenses l
     JOIN businesses b ON b.business_id = l.business_id
     JOIN users u ON u.user_id = b.user_id
     JOIN license_types t ON t.type_id = l.type_id
     JOIN authorities a ON a.authority_id = t.authority_id
     WHERE l.expiry_date <= DATE_ADD(CURDATE(), INTERVAL ' . $days . ' DAY)
     ORDER BY l.expiry_date ASC');

$pageTitle = 'Applications & Expiries';
$navActive = 'applications';
include __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Applications &amp; Upcoming Expiries</h1>
<p class="page-sub">View-only summaries of what business owners have submitted and which licences need attention.</p>

<div class="card">
    <h3>Applications</h3>
    <form method="get" class="filters">
        <input type="hidden" name="days" value="<?= $days ?>">
        <select name="status" onchange="this.form.submit()">
            <option value="pending"<?= selected($fs, 'pending') ?>>Pending (Submitted + Under Review)</option>
            <option value="all"<?= selected($fs, 'all') ?>>All applications</option>
            <?php foreach (APP_STATUSES as $s): ?>
                <option<?= selected($fs, $s) ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <?php if (!$apps): ?>
        <div class="empty">No applications match this filter.</div>
    <?php else: ?>
    <div class="table-wrap"><table class="data">
        <tr><th>Reference</th><th>Business</th><th>Owner</th><th>Licence</th><th>Submitted</th><th>Status</th><th>Notes</th></tr>
        <?php foreach ($apps as $a): ?>
        <tr>
            <td><b><?= e($a['reference_number']) ?></b></td>
            <td><?= e($a['business_name']) ?></td>
            <td><?= e($a['full_name']) ?></td>
            <td><?= e($a['type_name']) ?></td>
            <td><?= fmt_date($a['submission_date']) ?></td>
            <td><?= badge($a['status']) ?></td>
            <td><small><?= e(mb_strimwidth((string) $a['follow_up_notes'], 0, 70, '...')) ?></small></td>
        </tr>
        <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Licences expired or expiring within <?= $days ?> days</h3>
    <form method="get" class="filters">
        <input type="hidden" name="status" value="<?= e($fs) ?>">
        <select name="days" onchange="this.form.submit()">
            <?php foreach ([30, 60, 90] as $d): ?>
                <option value="<?= $d ?>"<?= selected($days, $d) ?>>Next <?= $d ?> days</option>
            <?php endforeach; ?>
        </select>
    </form>
    <?php if (!$expiring): ?>
        <div class="empty">No licences expire in this period.</div>
    <?php else: ?>
    <div class="table-wrap"><table class="data">
        <tr><th>Business</th><th>Owner</th><th>Licence</th><th>Authority</th><th>Expires</th><th>Status</th></tr>
        <?php foreach ($expiring as $l): ?>
        <tr>
            <td><?= e($l['business_name']) ?></td>
            <td><?= e($l['full_name']) ?><br><small><?= e($l['email']) ?></small></td>
            <td><?= e($l['type_name']) ?><br><small><?= e($l['license_number']) ?></small></td>
            <td><?= e($l['authority_name']) ?></td>
            <td><?= fmt_date($l['expiry_date']) ?><br><small><?= e(days_text($l['expiry_date'])) ?></small></td>
            <td><?= badge($l['status']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
