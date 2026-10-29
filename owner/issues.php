<?php
require_once __DIR__ . '/../config.php';
require_role('business');

$uid = (int) current_user()['id'];

$businesses = rows($pdo, 'SELECT business_id, business_name FROM businesses WHERE user_id = ? ORDER BY business_name', [$uid]);
$licenses = rows($pdo,
    'SELECT l.license_id, l.business_id, l.license_number, t.type_name
     FROM licenses l
     JOIN businesses b ON b.business_id = l.business_id
     JOIN license_types t ON t.type_id = l.type_id
     WHERE b.user_id = ? ORDER BY t.type_name', [$uid]);

$form = ['business_id' => 0, 'license_id' => 0, 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');

    if ($action === 'report') {
        $form = ['business_id' => (int) post('business_id'), 'license_id' => (int) post('license_id'), 'description' => post('description')];

        $owns = (bool) row($pdo, 'SELECT business_id FROM businesses WHERE business_id = ? AND user_id = ?', [$form['business_id'], $uid]);
        $licOk = true;
        if ($form['license_id'] > 0) {
            $licOk = (bool) row($pdo, 'SELECT license_id FROM licenses WHERE license_id = ? AND business_id = ?', [$form['license_id'], $form['business_id']]);
        }

        if (!$owns) {
            flash('error', 'Choose the business the issue is about.');
        } elseif (!$licOk) {
            flash('error', 'That licence does not belong to the chosen business.');
        } elseif (mb_strlen($form['description']) < 10 || mb_strlen($form['description']) > 1000) {
            flash('error', 'Describe the issue in 10 to 1000 characters.');
        } else {
            $pdo->prepare('INSERT INTO issue_reports (business_id, license_id, description) VALUES (?, ?, ?)')
                ->execute([$form['business_id'], $form['license_id'] > 0 ? $form['license_id'] : null, $form['description']]);
            flash('success', 'Issue reported. The administrator will review it.');
            redirect('owner/issues.php');
        }
    } elseif ($action === 'delete') {
        $pdo->prepare(
            "DELETE i FROM issue_reports i JOIN businesses b ON b.business_id = i.business_id
             WHERE i.issue_id = ? AND b.user_id = ? AND i.status = 'Open'")->execute([(int) post('issue_id'), $uid]);
        flash('success', 'Issue withdrawn.');
        redirect('owner/issues.php');
    }
}

$list = rows($pdo,
    'SELECT i.*, b.business_name, t.type_name, l.license_number
     FROM issue_reports i
     JOIN businesses b ON b.business_id = i.business_id
     LEFT JOIN licenses l ON l.license_id = i.license_id
     LEFT JOIN license_types t ON t.type_id = l.type_id
     WHERE b.user_id = ? ORDER BY i.reported_at DESC', [$uid]);

$pageTitle = 'Report Issue';
$navActive = 'issues';
include __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Report a Licensing Issue</h1>
<p class="page-sub">Tell the administrator about delays, wrong fees, missing documents or any other licensing problem.</p>

<div class="grid-2">
    <div class="card">
        <h3>New issue</h3>
        <?php if (!$businesses): ?>
            <div class="alert alert-info">Add a business first on the <a href="<?= e(url('owner/businesses.php')) ?>">My Businesses</a> page.</div>
        <?php else: ?>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="report">

            <label for="issue_business">Business</label>
            <select id="issue_business" name="business_id" required>
                <option value="">Select business</option>
                <?php foreach ($businesses as $b): ?>
                    <option value="<?= (int) $b['business_id'] ?>"<?= selected($form['business_id'], $b['business_id']) ?>><?= e($b['business_name']) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="issue_license">Related licence (optional)</label>
            <select id="issue_license" name="license_id">
                <option value="">Not about a specific licence</option>
                <?php foreach ($licenses as $l): ?>
                    <option value="<?= (int) $l['license_id'] ?>" data-business="<?= (int) $l['business_id'] ?>"<?= selected($form['license_id'], $l['license_id']) ?>><?= e($l['type_name'] . ' (' . $l['license_number'] . ')') ?></option>
                <?php endforeach; ?>
            </select>

            <label for="description">Describe the issue</label>
            <textarea id="description" name="description" maxlength="1000" placeholder="What happened? Include dates, amounts and offices involved." required><?= e($form['description']) ?></textarea>

            <button class="btn btn-primary">Submit issue</button>
        </form>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Your reported issues</h3>
        <?php if (!$list): ?>
            <div class="empty">You have not reported any issues.</div>
        <?php else: foreach ($list as $i): ?>
            <div class="reminder">
                <div>
                    <b><?= e($i['business_name']) ?></b> <?= badge($i['status']) ?><br>
                    <?= nl2br(e($i['description'])) ?><br>
                    <small><?= $i['type_name'] ? e($i['type_name']) . ' &middot; ' : '' ?>Reported <?= fmt_date($i['reported_at']) ?></small>
                </div>
                <?php if ($i['status'] === 'Open'): ?>
                <form method="post" class="inline" data-confirm="Withdraw this issue?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="issue_id" value="<?= (int) $i['issue_id'] ?>">
                    <button class="btn btn-sm btn-danger">Withdraw</button>
                </form>
                <?php endif; ?>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
