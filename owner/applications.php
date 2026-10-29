<?php
require_once __DIR__ . '/../config.php';
require_role('business');

$uid = (int) current_user()['id'];
refresh_license_status($pdo);

$myLicenses = rows($pdo,
    'SELECT l.license_id, l.license_number, t.type_name, b.business_name
     FROM licenses l
     JOIN businesses b ON b.business_id = l.business_id
     JOIN license_types t ON t.type_id = l.type_id
     WHERE b.user_id = ? ORDER BY b.business_name, t.type_name', [$uid]);

$form = [
    'application_id' => 0, 'license_id' => (int) ($_GET['license_id'] ?? 0), 'reference_number' => '',
    'submission_date' => date('Y-m-d'), 'status' => 'Submitted', 'follow_up_notes' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');

    if ($action === 'save') {
        $form = [
            'application_id'   => (int) post('application_id'),
            'license_id'       => (int) post('license_id'),
            'reference_number' => post('reference_number'),
            'submission_date'  => post('submission_date'),
            'status'           => post('status'),
            'follow_up_notes'  => post('follow_up_notes'),
        ];
        $owns = (bool) row($pdo,
            'SELECT l.license_id FROM licenses l JOIN businesses b ON b.business_id = l.business_id
             WHERE l.license_id = ? AND b.user_id = ?', [$form['license_id'], $uid]);

        if (!$owns) {
            flash('error', 'Choose one of your licences.');
        } elseif ($form['reference_number'] === '' || mb_strlen($form['reference_number']) > 80) {
            flash('error', 'Enter the application reference number (up to 80 characters).');
        } elseif (!valid_date($form['submission_date'])) {
            flash('error', 'Enter a valid submission date.');
        } elseif (!in_array($form['status'], APP_STATUSES, true)) {
            flash('error', 'Choose a valid status.');
        } else {
            if ($form['application_id'] > 0) {
                $pdo->prepare(
                    'UPDATE applications a
                     JOIN licenses l ON l.license_id = a.license_id
                     JOIN businesses b ON b.business_id = l.business_id
                     SET a.license_id = ?, a.reference_number = ?, a.submission_date = ?, a.status = ?, a.follow_up_notes = ?
                     WHERE a.application_id = ? AND b.user_id = ?')
                    ->execute([$form['license_id'], $form['reference_number'], $form['submission_date'], $form['status'], $form['follow_up_notes'], $form['application_id'], $uid]);
                flash('success', 'Application updated.');
            } else {
                $pdo->prepare('INSERT INTO applications (license_id, reference_number, submission_date, status, follow_up_notes) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$form['license_id'], $form['reference_number'], $form['submission_date'], $form['status'], $form['follow_up_notes']]);
                flash('success', 'Application added.');
            }
            if ($form['status'] === 'Approved') {
                flash('info', 'Approved? Remember to update the licence issue and expiry dates once you receive the renewed licence.');
            }
            redirect('owner/applications.php');
        }
    } elseif ($action === 'delete') {
        $pdo->prepare(
            'DELETE a FROM applications a
             JOIN licenses l ON l.license_id = a.license_id
             JOIN businesses b ON b.business_id = l.business_id
             WHERE a.application_id = ? AND b.user_id = ?')->execute([(int) post('application_id'), $uid]);
        flash('success', 'Application deleted.');
        redirect('owner/applications.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $found = row($pdo,
        'SELECT a.* FROM applications a
         JOIN licenses l ON l.license_id = a.license_id
         JOIN businesses b ON b.business_id = l.business_id
         WHERE a.application_id = ? AND b.user_id = ?', [(int) $_GET['edit'], $uid]);
    if ($found) {
        $form = $found;
    }
}

$fs = (string) ($_GET['status'] ?? '');
if (!in_array($fs, APP_STATUSES, true)) {
    $fs = '';
}
$sql = 'SELECT a.*, t.type_name, b.business_name, l.license_number
        FROM applications a
        JOIN licenses l ON l.license_id = a.license_id
        JOIN businesses b ON b.business_id = l.business_id
        JOIN license_types t ON t.type_id = l.type_id
        WHERE b.user_id = ?';
$params = [$uid];
if ($fs !== '') {
    $sql .= ' AND a.status = ?';
    $params[] = $fs;
}
$sql .= ' ORDER BY a.submission_date DESC, a.application_id DESC';
$list = rows($pdo, $sql, $params);

$editing = (int) $form['application_id'] > 0;
$pageTitle = 'Applications';
$navActive = 'applications';
include __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Licence Applications</h1>
<p class="page-sub">Track new and renewal applications you have submitted to licensing authorities.</p>

<div class="grid-2">
    <div class="card">
        <h3><?= $editing ? 'Edit application' : 'Track an application' ?></h3>
        <?php if (!$myLicenses): ?>
            <div class="alert alert-info">Record a licence first, then you can track its applications.</div>
        <?php else: ?>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="application_id" value="<?= (int) $form['application_id'] ?>">

            <label for="license_id">Licence</label>
            <select id="license_id" name="license_id" required>
                <option value="">Select licence</option>
                <?php foreach ($myLicenses as $l): ?>
                    <option value="<?= (int) $l['license_id'] ?>"<?= selected($form['license_id'], $l['license_id']) ?>><?= e($l['business_name'] . ' - ' . $l['type_name'] . ' (' . $l['license_number'] . ')') ?></option>
                <?php endforeach; ?>
            </select>

            <label for="reference_number">Application reference number</label>
            <input type="text" id="reference_number" name="reference_number" value="<?= e($form['reference_number']) ?>" maxlength="80" required>

            <div class="form-row">
                <div>
                    <label for="submission_date">Date submitted</label>
                    <input type="date" id="submission_date" name="submission_date" value="<?= e($form['submission_date']) ?>" required>
                </div>
                <div>
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <?php foreach (APP_STATUSES as $s): ?>
                            <option<?= selected($form['status'], $s) ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <label for="follow_up_notes">Follow-up notes</label>
            <textarea id="follow_up_notes" name="follow_up_notes" placeholder="e.g. Who to call, what was paid, what to bring"><?= e($form['follow_up_notes']) ?></textarea>

            <button class="btn btn-primary"><?= $editing ? 'Save changes' : 'Add application' ?></button>
            <?php if ($editing): ?><a class="btn" href="<?= e(url('owner/applications.php')) ?>">Cancel</a><?php endif; ?>
        </form>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Your applications</h3>
        <form method="get" class="filters">
            <select name="status" onchange="this.form.submit()">
                <option value="">All statuses</option>
                <?php foreach (APP_STATUSES as $s): ?>
                    <option<?= selected($fs, $s) ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php if (!$list): ?>
            <div class="empty">No applications to show.</div>
        <?php else: ?>
        <div class="table-wrap"><table class="data">
            <tr><th>Reference</th><th>Licence</th><th>Submitted</th><th>Status</th><th></th></tr>
            <?php foreach ($list as $a): ?>
            <tr>
                <td><b><?= e($a['reference_number']) ?></b><?php if ($a['follow_up_notes']): ?><br><small><?= e(mb_strimwidth($a['follow_up_notes'], 0, 60, '...')) ?></small><?php endif; ?></td>
                <td><?= e($a['type_name']) ?><br><small><?= e($a['business_name']) ?></small></td>
                <td><?= fmt_date($a['submission_date']) ?></td>
                <td><?= badge($a['status']) ?></td>
                <td class="actions">
                    <a class="btn btn-sm" href="<?= e(url('owner/applications.php?edit=' . $a['application_id'])) ?>">Edit</a>
                    <form method="post" class="inline" data-confirm="Delete this application?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="application_id" value="<?= (int) $a['application_id'] ?>">
                        <button class="btn btn-sm btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table></div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
