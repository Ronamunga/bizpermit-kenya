<?php
require_once __DIR__ . '/../config.php';
require_role('admin');

refresh_license_status($pdo);

/* ---------- CSV export (must run before any page output) ---------- */
if (($_GET['export'] ?? '') === 'licenses') {
    $all = rows($pdo,
        'SELECT b.business_name, u.full_name AS owner, u.email, a.authority_name, t.type_name,
                l.license_number, l.issue_date, l.expiry_date, l.status
         FROM licenses l
         JOIN businesses b ON b.business_id = l.business_id
         JOIN users u ON u.user_id = b.user_id
         JOIN license_types t ON t.type_id = l.type_id
         JOIN authorities a ON a.authority_id = t.authority_id
         ORDER BY l.expiry_date ASC');
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="licences_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // so Excel reads UTF-8 correctly
    fputcsv($out, ['Business', 'Owner', 'Owner email', 'Authority', 'Licence type', 'Licence number', 'Issue date', 'Expiry date', 'Status']);
    foreach ($all as $r) {
        fputcsv($out, array_values($r));
    }
    fclose($out);
    exit;
}

$statusCounts = function (string $table, array $labels) use ($pdo): array {
    $res = [];
    foreach ($labels as $l) {
        $res[$l] = (int) scalar($pdo, "SELECT COUNT(*) FROM $table WHERE status = ?", [$l]);
    }
    return $res;
};
$licByStatus = $statusCounts('licenses', ['Active', 'Expiring Soon', 'Expired']);
$appByStatus = $statusCounts('applications', APP_STATUSES);
$issByStatus = $statusCounts('issue_reports', ISSUE_STATUSES);

$byAuthority = rows($pdo,
    'SELECT a.authority_name, COUNT(l.license_id) AS total,
            COALESCE(SUM(l.status = \'Expired\'), 0) AS expired
     FROM authorities a
     LEFT JOIN license_types t ON t.authority_id = a.authority_id
     LEFT JOIN licenses l ON l.type_id = t.type_id
     GROUP BY a.authority_id, a.authority_name ORDER BY total DESC, a.authority_name');

$topBusinesses = rows($pdo,
    'SELECT b.business_name, u.full_name, COUNT(l.license_id) AS total,
            COALESCE(SUM(l.status <> \'Active\'), 0) AS attention
     FROM businesses b JOIN users u ON u.user_id = b.user_id
     LEFT JOIN licenses l ON l.business_id = b.business_id
     GROUP BY b.business_id, b.business_name, u.full_name
     ORDER BY attention DESC, total DESC LIMIT 10');

$totalLic = array_sum($licByStatus);
$complianceRate = $totalLic > 0 ? round($licByStatus['Active'] / $totalLic * 100) : 0;

$pageTitle = 'Reports';
$navActive = 'reports';
include __DIR__ . '/../includes/header.php';

/* small helper: one row of a horizontal bar chart */
function bar_row(string $label, int $value, int $max): void
{
    $w = $max > 0 ? max(2, (int) round($value / $max * 100)) : 2;
    echo '<div class="bar-row"><span class="name">' . e($label) . '</span>'
       . '<div class="bar" style="width:' . $w . 'px"></div><b>' . $value . '</b></div>';
}
?>
<div class="toolbar">
    <div>
        <h1 class="page-title">Summary Report</h1>
        <p class="page-sub" style="margin-bottom:0">Generated on <?= date('d M Y, H:i') ?></p>
    </div>
    <div class="no-print">
        <a class="btn" href="<?= e(url('admin/reports.php?export=licenses')) ?>">Download licences (CSV)</a>
        <button class="btn btn-primary" onclick="window.print()">Print report</button>
    </div>
</div>

<div class="stats">
    <div class="stat green"><div class="num"><?= $complianceRate ?>%</div><div class="label">Licences currently active</div></div>
    <div class="stat"><div class="num"><?= $totalLic ?></div><div class="label">Total licences</div></div>
    <div class="stat red"><div class="num"><?= $licByStatus['Expired'] ?></div><div class="label">Expired licences</div></div>
</div>

<div class="grid-2">
    <div class="card">
        <h3>Licences by status</h3>
        <?php $m = max($licByStatus) ?: 1; foreach ($licByStatus as $k => $v) bar_row($k, $v, $m); ?>
    </div>
    <div class="card">
        <h3>Applications by status</h3>
        <?php $m = max($appByStatus) ?: 1; foreach ($appByStatus as $k => $v) bar_row($k, $v, $m); ?>
    </div>
    <div class="card">
        <h3>Issues by status</h3>
        <?php $m = max($issByStatus) ?: 1; foreach ($issByStatus as $k => $v) bar_row($k, $v, $m); ?>
    </div>
    <div class="card">
        <h3>Licences by authority</h3>
        <div class="table-wrap"><table class="data">
            <tr><th>Authority</th><th>Licences</th><th>Expired</th></tr>
            <?php foreach ($byAuthority as $a): ?>
            <tr><td><?= e($a['authority_name']) ?></td><td><?= (int) $a['total'] ?></td><td><?= (int) $a['expired'] ?></td></tr>
            <?php endforeach; ?>
        </table></div>
    </div>
</div>

<div class="card">
    <h3>Businesses needing the most attention</h3>
    <?php if (!$topBusinesses): ?>
        <div class="empty">No businesses registered yet.</div>
    <?php else: ?>
    <div class="table-wrap"><table class="data">
        <tr><th>Business</th><th>Owner</th><th>Licences</th><th>Expired / expiring</th></tr>
        <?php foreach ($topBusinesses as $b): ?>
        <tr>
            <td><?= e($b['business_name']) ?></td>
            <td><?= e($b['full_name']) ?></td>
            <td><?= (int) $b['total'] ?></td>
            <td><?= (int) $b['attention'] ?></td>
        </tr>
        <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
