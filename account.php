<?php
require_once __DIR__ . '/config.php';
require_login();

$uid  = (int) current_user()['id'];
$user = row($pdo, 'SELECT * FROM users WHERE user_id = ?', [$uid]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');

    if ($action === 'profile') {
        $name = post('full_name');
        if ($name === '' || mb_strlen($name) > 100) {
            flash('error', 'Enter your full name (up to 100 characters).');
        } else {
            $pdo->prepare('UPDATE users SET full_name = ? WHERE user_id = ?')->execute([$name, $uid]);
            $_SESSION['user']['name'] = $name;
            flash('success', 'Your name was updated.');
        }
    } elseif ($action === 'password') {
        $cur = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['new'] ?? '');
        $con = (string) ($_POST['confirm'] ?? '');
        if (!password_verify($cur, $user['password_hash'])) {
            flash('error', 'Your current password is incorrect.');
        } elseif (!strong_password($new)) {
            flash('error', 'New password must be at least 8 characters and contain letters and numbers.');
        } elseif ($new !== $con) {
            flash('error', 'The new passwords do not match.');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            flash('success', 'Password changed successfully.');
        }
    }
    redirect('account.php');
}

$pageTitle = 'Account';
$navActive = 'account';
include __DIR__ . '/includes/header.php';
?>
<h1 class="page-title">My Account</h1>

<div class="grid-2">
    <div class="card">
        <h3>Profile</h3>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <label>Email (used to log in)</label>
            <input type="text" value="<?= e($user['email']) ?>" disabled>
            <label>Account type</label>
            <input type="text" value="<?= $user['role'] === 'admin' ? 'Administrator' : 'Business owner' ?>" disabled>
            <label for="full_name">Full name</label>
            <input type="text" id="full_name" name="full_name" value="<?= e($user['full_name']) ?>" maxlength="100" required>
            <button class="btn btn-primary">Save name</button>
        </form>
    </div>

    <div class="card">
        <h3>Change password</h3>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <label for="current">Current password</label>
            <input type="password" id="current" name="current" required>
            <label for="new">New password</label>
            <input type="password" id="new" name="new" placeholder="At least 8 characters, letters and numbers" required>
            <label for="confirm">Confirm new password</label>
            <input type="password" id="confirm" name="confirm" required>
            <button class="btn btn-primary">Change password</button>
        </form>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
