<?php
require_once __DIR__ . '/../config.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (post('action') === 'reset') {
        $target = row($pdo, "SELECT user_id, full_name FROM users WHERE user_id = ? AND role = 'business'", [(int) post('user_id')]);
        if ($target) {
            $temp = 'Bp@' . strtoupper(bin2hex(random_bytes(3))) . '9';
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
                ->execute([password_hash($temp, PASSWORD_DEFAULT), $target['user_id']]);
            flash('success', 'Temporary password for ' . $target['full_name'] . ': ' . $temp . '  (share it securely; they should change it under Account).');
        } else {
            flash('error', 'User not found.');
        }
    }
    redirect('admin/users.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$sql = "SELECT u.*, (SELECT COUNT(*) FROM businesses b WHERE b.user_id = u.user_id) AS biz
        FROM users u WHERE u.role = 'business'";
$params = [];
if ($q !== '') {
    $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ?)';
    $params = ['%' . $q . '%', '%' . $q . '%'];
}
$sql .= ' ORDER BY u.created_at DESC';
$list = rows($pdo, $sql, $params);

$pageTitle = 'Users';
$navActive = 'users';
include __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Business Owners</h1>
<p class="page-sub">Registered business accounts. Use "Reset password" if an owner is locked out.</p>

<div class="card">
    <form method="get" class="filters">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search name or email">
        <button class="btn btn-primary">Search</button>
        <a class="btn" href="<?= e(url('admin/users.php')) ?>">Clear</a>
    </form>
    <?php if (!$list): ?>
        <div class="empty">No business owners found.</div>
    <?php else: ?>
    <div class="table-wrap"><table class="data">
        <tr><th>Name</th><th>Email</th><th>Businesses</th><th>Joined</th><th></th></tr>
        <?php foreach ($list as $u): ?>
        <tr>
            <td><b><?= e($u['full_name']) ?></b></td>
            <td><?= e($u['email']) ?></td>
            <td><?= (int) $u['biz'] ?></td>
            <td><?= fmt_date($u['created_at']) ?></td>
            <td class="actions">
                <form method="post" class="inline" data-confirm="Reset the password for this user? Their old password will stop working.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reset">
                    <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                    <button class="btn btn-sm">Reset password</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
