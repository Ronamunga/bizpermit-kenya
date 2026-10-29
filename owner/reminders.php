<?php
require_once __DIR__ . '/../config.php';
require_role('business');

$uid = (int) current_user()['id'];
refresh_license_status($pdo);
generate_reminders($pdo, $uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');
    $rid    = (int) post('reminder_id');


    if ($action === 'read') {
        $pdo->prepare('UPDATE reminders r JOIN licenses l ON l.license_id = r.license_id JOIN businesses b ON b.business_id = l.business_id
                       SET r.is_read = 1 WHERE r.reminder_id = ? AND b.user_id = ?')->execute([$rid, $uid]);
    } elseif ($action === 'read_all') {
        $pdo->prepare('UPDATE reminders r JOIN licenses l ON l.license_id = r.license_id JOIN businesses b ON b.business_id = l.business_id
                       SET r.is_read = 1 WHERE b.user_id = ?')->execute([$uid]);
        flash('success', 'All reminders marked as read.');
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE r FROM reminders r JOIN licenses l ON l.license_id = r.license_id JOIN businesses b ON b.business_id = l.business_id
                       WHERE r.reminder_id = ? AND b.user_id = ?')->execute([$rid, $uid]);
    }
    redirect('owner/reminders.php');
}

$list = rows($pdo,
    'SELECT r.*, l.license_id, l.expiry_date, l.status AS license_status
     FROM reminders r
     JOIN licenses l ON l.license_id = r.license_id
     JOIN businesses b ON b.business_id = l.business_id
     WHERE b.user_id = ?
     ORDER BY r.is_read ASC, r.reminder_date DESC, r.reminder_id DESC', [$uid]);

$unread = 0;
foreach ($list as $r) {
    if (!$r['is_read']) {
        $unread++;
    }
}

$pageTitle = 'Reminders';
$navActive = 'reminders';
include __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <div>
        <h1 class="page-title">Expiry Reminders</h1>
        <p class="page-sub" style="margin-bottom:0">Reminders are created automatically for licences that expire within <?= REMINDER_DAYS ?> days or have already expired.</p>
    </div>
    <?php if ($unread > 0): ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="read_all">
        <button class="btn">Mark all as read (<?= $unread ?>)</button>
    </form>
    <?php endif; ?>
</div>

<?php if (!$list): ?>
    <div class="card"><div class="empty">No reminders right now. You will be reminded here when a licence is close to expiry.</div></div>
<?php else: foreach ($list as $r): ?>
    <div class="reminder<?= $r['is_read'] ? '' : ' unread' ?>">
        <div>
            <b><?= e($r['message']) ?></b><br>
            <small>Created <?= fmt_date($r['reminder_date']) ?> &middot; <?= e(days_text($r['expiry_date'])) ?> &middot; <?= badge($r['license_status']) ?></small>
        </div>
        <div class="actions">
            <a class="btn btn-sm btn-primary" href="<?= e(url('owner/applications.php?license_id=' . $r['license_id'])) ?>">Start renewal</a>
            <a class="btn btn-sm" href="<?= e(url('owner/license_view.php?id=' . $r['license_id'])) ?>">View licence</a>
            <?php if (!$r['is_read']): ?>
            <form method="post" class="inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="read">
                <input type="hidden" name="reminder_id" value="<?= (int) $r['reminder_id'] ?>">
                <button class="btn btn-sm btn-green">Mark read</button>
            </form>
            <?php endif; ?>
            <form method="post" class="inline" data-confirm="Delete this reminder?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="reminder_id" value="<?= (int) $r['reminder_id'] ?>">
                <button class="btn btn-sm btn-danger">Delete</button>
            </form>
        </div>
    </div>
<?php endforeach; endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
