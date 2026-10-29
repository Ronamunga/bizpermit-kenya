<?php
/* Navigation + page start for logged-in pages.
   Set $pageTitle and $navActive before including. */
$__u       = current_user();
$__role    = $__u['role'] ?? '';
$pageTitle = $pageTitle ?? APP_NAME;
$navActive = $navActive ?? '';
$__unread  = 0;

if ($__role === 'admin') {
    $__links = [
        ['dashboard',    'Dashboard',               'admin/dashboard.php'],
        ['reference',    'Licensing Info',          'admin/reference.php'],
        ['applications', 'Applications & Expiries', 'admin/applications.php'],
        ['issues',       'Issues',                  'admin/issues.php'],
        ['reports',      'Reports',                 'admin/reports.php'],
        ['users',        'Users',                   'admin/users.php'],
        ['account',      'Account',                 'account.php'],
    ];
} else {
    $__links = [
        ['dashboard',    'Dashboard',     'owner/dashboard.php'],
        ['businesses',   'My Businesses', 'owner/businesses.php'],
        ['licenses',     'Licenses',      'owner/licenses.php'],
        ['applications', 'Applications',  'owner/applications.php'],
        ['reminders',    'Reminders',     'owner/reminders.php'],
        ['issues',       'Report Issue',  'owner/issues.php'],
        ['account',      'Account',       'account.php'],
    ];
    $__unread = (int) scalar($pdo,
        'SELECT COUNT(*) FROM reminders r
         JOIN licenses l ON l.license_id = r.license_id
         JOIN businesses b ON b.business_id = l.business_id
         WHERE b.user_id = ? AND r.is_read = 0', [$__u['id']]);
}
$__parts = explode(' ', trim($__u['name'] ?? ''));
$__first = $__parts[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('style.css')) ?>">
</head>
<body>
<nav class="navbar app-nav">
    <a class="logo" href="<?= e(url(home_for_role($__role))) ?>"><span>Biz</span>Permit Kenya</a>
    <div class="app-links">
        <?php foreach ($__links as $l): ?>
            <a href="<?= e(url($l[2])) ?>" class="<?= $navActive === $l[0] ? 'active' : '' ?>"><?= e($l[1]) ?><?php if ($l[0] === 'reminders' && $__unread > 0): ?> <span class="count"><?= $__unread ?></span><?php endif; ?></a>
        <?php endforeach; ?>
        <a href="<?= e(url('logout.php')) ?>" class="logout-link">Logout (<?= e($__first) ?>)</a>
    </div>
</nav>
<main class="container">
<?php render_flash(); ?>
