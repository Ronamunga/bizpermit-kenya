<?php
require_once __DIR__ . '/../config.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $status = post('status');
    if (in_array($status, ISSUE_STATUSES, true)) {
        $pdo->prepare('UPDATE issue_reports SET status = ? WHERE issue_id = ?')->execute([$status, (int) post('issue_id')]);
        flash('success', 'Issue status updated.');
    } else {
        flash('error', 'Invalid status.');
    }
    redirect('admin/issues.php' . (isset($_GET['status']) ? '?status=' . urlencode((string) $_GET['status']) : ''));
}

$fs = (string) ($_GET['status'] ?? '');
$sql = 'SELECT i.*, b.business_name, u.full_name, u.email, t.type_name, l.license_number
        FROM issue_reports i
        JOIN businesses b ON b.business_id = i.business_id
        JOIN users u ON u.user_id = b.user_id
        LEFT JOIN licenses l ON l.license_id = i.license_id
        LEFT JOIN license_types t ON t.type_id = l.type_id';
$params = [];
if (in_array($fs, ISSUE_STATUSES, true)) {
    $sql .= ' WHERE i.status = ?';
    $params[] = $fs;
} else {
    $fs = '';
}
$sql .= " ORDER BY FIELD(i.status, 'Open', 'In Progress', 'Resolved'), i.reported_at DESC";
$list = rows($pdo, $sql, $params);

$pageTitle = 'Reported Issues';
$navActive = 'issues';
include __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Reported Issues</h1>
<p class="page-sub">Licensing problems reported by business owners. Update the status as you work on them.</p>

<div class="card">
    <form method="get" class="filters">
        <select name="status" onchange="this.form.submit()">
            <option value="">All issues</option>
            <?php foreach (ISSUE_STATUSES as $s): ?>
                <option<?= selected($fs, $s) ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if (!$list): ?>
        <div class="empty">No issues to show.</div>
    <?php else: ?>
    <div class="table-wrap"><table class="data">
        <tr><th>Reported</th><th>Business / Owner</th><th>Licence</th><th>Issue</th><th>Status</th><th>Update</th></tr>
        <?php foreach ($list as $i): ?>
        <tr>
            <td><?= fmt_date($i['reported_at']) ?></td>
            <td><b><?= e($i['business_name']) ?></b><br><small><?= e($i['full_name']) ?> &middot; <?= e($i['email']) ?></small></td>
            <td><?= $i['type_name'] ? e($i['type_name']) . '<br><small>' . e($i['license_number']) . '</small>' : '-' ?></td>
            <td style="max-width:320px"><?= nl2br(e($i['description'])) ?></td>
            <td><?= badge($i['status']) ?></td>
            <td>
                <form method="post" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="issue_id" value="<?= (int) $i['issue_id'] ?>">
                    <select name="status" class="inline-select">
                        <?php foreach (ISSUE_STATUSES as $s): ?>
                            <option<?= selected($i['status'], $s) ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-sm btn-primary">Save</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
