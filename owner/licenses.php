<?php
require_once __DIR__ . '/../config.php';
require_role('business');

$uid = (int) current_user()['id'];
refresh_license_status($pdo);

$q  = trim((string) ($_GET['q'] ?? ''));
$fs = (string) ($_GET['status'] ?? '');
$fb = (int) ($_GET['business'] ?? 0);

$sql = 'SELECT l.*, t.type_name, a.authority_name, b.business_name
        FROM licenses l
        JOIN businesses b ON b.business_id = l.business_id
        JOIN license_types t ON t.type_id = l.type_id
        JOIN authorities a ON a.authority_id = t.authority_id
        WHERE b.user_id = ?';
$params = [$uid];

if (in_array($fs, ['Active', 'Expiring Soon', 'Expired'], true)) {
    $sql .= ' AND l.status = ?';
    $params[] = $fs;
} else {
    $fs = '';
}
if ($fb > 0) {
    $sql .= ' AND l.business_id = ?';
    $params[] = $fb;
}
if ($q !== '') {
    $sql .= ' AND (l.license_number LIKE ? OR t.type_name LIKE ? OR b.business_name LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
$sql .= ' ORDER BY l.expiry_date ASC';

$list       = rows($pdo, $sql, $params);
$businesses = rows($pdo, 'SELECT business_id, business_name FROM businesses WHERE user_id = ? ORDER BY business_name', [$uid]);

$pageTitle = 'Licences';
$navActive = 'licenses';
include __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <div>
        <h1 class="page-title">Licences &amp; Permits</h1>
        <p class="page-sub" style="margin-bottom:0">All licence records for your businesses.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('owner/license_form.php')) ?>">+ Add licence</a>
</div>

<div class="card">
    <form method="get" class="filters">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search number, type or business">
        <select name="business">
            <option value="0">All businesses</option>
            <?php foreach ($businesses as $b): ?>
                <option value="<?= (int) $b['business_id'] ?>"<?= selected($fb, $b['business_id']) ?>><?= e($b['business_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status">
            <option value="">All statuses</option>
            <?php foreach (['Active', 'Expiring Soon', 'Expired'] as $st): ?>
                <option<?= selected($fs, $st) ?>><?= e($st) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-primary">Filter</button>
        <a class="btn" href="<?= e(url('owner/licenses.php')) ?>">Clear</a>
    </form>

    <?php if (!$list): ?>
        <div class="empty">No licences found. <?= $businesses ? '' : 'Add a business first, then ' ?>Use "Add licence" to record one.</div>
    <?php else: ?>
    <div class="table-wrap"><table class="data">
        <tr><th>Business</th><th>Licence type</th><th>Authority</th><th>Number</th><th>Issued</th><th>Expires</th><th>Status</th><th></th></tr>
        <?php foreach ($list as $l): ?>
        <tr>
            <td><?= e($l['business_name']) ?></td>
            <td><b><?= e($l['type_name']) ?></b></td>
            <td><?= e($l['authority_name']) ?></td>
            <td><?= e($l['license_number']) ?></td>
            <td><?= fmt_date($l['issue_date']) ?></td>
            <td><?= fmt_date($l['expiry_date']) ?><br><small><?= e(days_text($l['expiry_date'])) ?></small></td>
            <td><?= badge($l['status']) ?></td>
            <td class="actions"><a class="btn btn-sm" href="<?= e(url('owner/license_view.php?id=' . $l['license_id'])) ?>">Open</a></td>
        </tr>
        <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
