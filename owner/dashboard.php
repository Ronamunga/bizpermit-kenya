<?php
require_once __DIR__ . '/../config.php';
require_role('business');

$uid = (int) current_user()['id'];
refresh_license_status($pdo);
generate_reminders($pdo, $uid);

$s = row($pdo,
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(l.status = 'Active'), 0)        AS active,
            COALESCE(SUM(l.status = 'Expiring Soon'), 0) AS soon,
            COALESCE(SUM(l.status = 'Expired'), 0)       AS expired
     FROM licenses l JOIN businesses b ON b.business_id = l.business_id
     WHERE b.user_id = ?", [$uid]);

$businesses = (int) scalar($pdo, 'SELECT COUNT(*) FROM businesses WHERE user_id = ?', [$uid]);
$pending = (int) scalar($pdo,
    "SELECT COUNT(*) FROM applications a
     JOIN licenses l ON l.license_id = a.license_id
     JOIN businesses b ON b.business_id = l.business_id
     WHERE b.user_id = ? AND a.status IN ('Submitted','Under Review')", [$uid]);
$openIssues = (int) scalar($pdo,
    "SELECT COUNT(*) FROM issue_reports i JOIN businesses b ON b.business_id = i.business_id
     WHERE b.user_id = ? AND i.status <> 'Resolved'", [$uid]);

$attention = rows($pdo,
    "SELECT l.*, t.type_name, b.business_name
     FROM licenses l
     JOIN businesses b ON b.business_id = l.business_id
     JOIN license_types t ON t.type_id = l.type_id
     WHERE b.user_id = ? AND l.status IN ('Expired','Expiring Soon')
     ORDER BY l.expiry_date ASC LIMIT 8", [$uid]);

$recentApps = rows($pdo,
    "SELECT a.*, t.type_name, b.business_name
     FROM applications a
     JOIN licenses l ON l.license_id = a.license_id
     JOIN businesses b ON b.business_id = l.business_id
     JOIN license_types t ON t.type_id = l.type_id
     WHERE b.user_id = ? ORDER BY a.submission_date DESC, a.application_id DESC LIMIT 5", [$uid]);

$pageTitle = 'Dashboard';
$navActive = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Welcome, <?= e(current_user()['name']) ?></h1>
<p class="page-sub">Here is the current state of your licences and compliance.</p>

<?php if ($businesses === 0): ?>
    <div class="alert alert-info">
        You have not added a business yet. <a href="<?= e(url('owner/businesses.php')) ?>"><b>Add your first business</b></a>
        and then record its licences.
    </div>
<?php endif; ?>

<div class="stats">
    <div class="stat"><div class="num"><?= $businesses ?></div><div class="label">Businesses</div></div>
    <div class="stat"><div class="num"><?= (int) $s['total'] ?></div><div class="label">Total licences</div></div>
    <div class="stat green"><div class="num"><?= (int) $s['active'] ?></div><div class="label">Active</div></div>
    <div class="stat amber"><div class="num"><?= (int) $s['soon'] ?></div><div class="label">Expiring within <?= REMINDER_DAYS ?> days</div></div>
    <div class="stat red"><div class="num"><?= (int) $s['expired'] ?></div><div class="label">Expired</div></div>
    <div class="stat"><div class="num"><?= $pending ?></div><div class="label">Pending applications</div></div>
    <div class="stat"><div class="num"><?= $openIssues ?></div><div class="label">Open issues</div></div>
</div>

<div class="card">
    <h3>Licences needing attention</h3>
    <?php if (!$attention): ?>
        <div class="empty">Nothing urgent. All your licences are active.</div>
    <?php else: ?>
    <div class="table-wrap"><table class="data">
        <tr><th>Business</th><th>Licence</th><th>Number</th><th>Expiry date</th><th>Time</th><th>Status</th><th></th></tr>
        <?php foreach ($attention as $l): ?>
        <tr>
            <td><?= e($l['business_name']) ?></td>
            <td><?= e($l['type_name']) ?></td>
            <td><?= e($l['license_number']) ?></td>
            <td><?= fmt_date($l['expiry_date']) ?></td>
            <td><?= e(days_text($l['expiry_date'])) ?></td>
            <td><?= badge($l['status']) ?></td>
            <td class="actions">
                <a class="btn btn-sm" href="<?= e(url('owner/license_view.php?id=' . $l['license_id'])) ?>">View</a>
                <a class="btn btn-sm btn-primary" href="<?= e(url('owner/applications.php?license_id=' . $l['license_id'])) ?>">Renew</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Recent applications</h3>
    <?php if (!$recentApps): ?>
        <div class="empty">No applications tracked yet.</div>
    <?php else: ?>
    <div class="table-wrap"><table class="data">
        <tr><th>Reference</th><th>Business</th><th>Licence</th><th>Submitted</th><th>Status</th></tr>
        <?php foreach ($recentApps as $a): ?>
        <tr>
            <td><?= e($a['reference_number']) ?></td>
            <td><?= e($a['business_name']) ?></td>
            <td><?= e($a['type_name']) ?></td>
            <td><?= fmt_date($a['submission_date']) ?></td>
            <td><?= badge($a['status']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
