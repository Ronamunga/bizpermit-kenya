<?php
require_once __DIR__ . '/../config.php';
require_role('admin');

refresh_license_status($pdo);
generate_reminders($pdo);

$count = function (string $sql) use ($pdo) {
    return (int) scalar($pdo, $sql);
};
$owners   = $count("SELECT COUNT(*) FROM users WHERE role = 'business'");
$biz      = $count('SELECT COUNT(*) FROM businesses');
$lic      = $count('SELECT COUNT(*) FROM licenses');
$active   = $count("SELECT COUNT(*) FROM licenses WHERE status = 'Active'");
$soon     = $count("SELECT COUNT(*) FROM licenses WHERE status = 'Expiring Soon'");
$expired  = $count("SELECT COUNT(*) FROM licenses WHERE status = 'Expired'");
$pending  = $count("SELECT COUNT(*) FROM applications WHERE status IN ('Submitted','Under Review')");
$openIss  = $count("SELECT COUNT(*) FROM issue_reports WHERE status <> 'Resolved'");

$expiring = rows($pdo,
    "SELECT l.*, t.type_name, b.business_name, u.full_name
     FROM licenses l
     JOIN businesses b ON b.business_id = l.business_id
     JOIN users u ON u.user_id = b.user_id
     JOIN license_types t ON t.type_id = l.type_id
     WHERE l.status IN ('Expired','Expiring Soon')
     ORDER BY l.expiry_date ASC LIMIT 8");

$apps = rows($pdo,
    "SELECT a.*, t.type_name, b.business_name
     FROM applications a
     JOIN licenses l ON l.license_id = a.license_id
     JOIN businesses b ON b.business_id = l.business_id
     JOIN license_types t ON t.type_id = l.type_id
     WHERE a.status IN ('Submitted','Under Review')
     ORDER BY a.submission_date ASC LIMIT 8");

$pageTitle = 'Admin Dashboard';
$navActive = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Administrator Dashboard</h1>
<p class="page-sub">System-wide overview of licensing and compliance.</p>

<div class="stats">
    <div class="stat"><div class="num"><?= $owners ?></div><div class="label">Business owners</div></div>
    <div class="stat"><div class="num"><?= $biz ?></div><div class="label">Businesses</div></div>
    <div class="stat"><div class="num"><?= $lic ?></div><div class="label">Licences recorded</div></div>
    <div class="stat green"><div class="num"><?= $active ?></div><div class="label">Active</div></div>
    <div class="stat amber"><div class="num"><?= $soon ?></div><div class="label">Expiring soon</div></div>
    <div class="stat red"><div class="num"><?= $expired ?></div><div class="label">Expired</div></div>
    <div class="stat"><div class="num"><?= $pending ?></div><div class="label">Pending applications</div></div>
    <div class="stat red"><div class="num"><?= $openIss ?></div><div class="label">Unresolved issues</div></div>
</div>

<div class="card">
    <h3>Expired and expiring licences</h3>
    <?php if (!$expiring): ?>
        <div class="empty">No licences are expired or expiring soon.</div>
    <?php else: ?>
    <div class="table-wrap"><table class="data">
        <tr><th>Business</th><th>Owner</th><th>Licence</th><th>Expires</th><th>Status</th></tr>
        <?php foreach ($expiring as $l): ?>
        <tr>
            <td><?= e($l['business_name']) ?></td>
            <td><?= e($l['full_name']) ?></td>
            <td><?= e($l['type_name']) ?> <small>(<?= e($l['license_number']) ?>)</small></td>
            <td><?= fmt_date($l['expiry_date']) ?> <small>- <?= e(days_text($l['expiry_date'])) ?></small></td>
            <td><?= badge($l['status']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table></div>
    <p style="margin-top:12px"><a href="<?= e(url('admin/applications.php')) ?>">See all &rarr;</a></p>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Pending applications</h3>
    <?php if (!$apps): ?>
        <div class="empty">No applications are waiting.</div>
    <?php else: ?>
    <div class="table-wrap"><table class="data">
        <tr><th>Reference</th><th>Business</th><th>Licence</th><th>Submitted</th><th>Status</th></tr>
        <?php foreach ($apps as $a): ?>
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
