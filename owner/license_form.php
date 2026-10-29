<?php
require_once __DIR__ . '/../config.php';
require_role('business');

$uid = (int) current_user()['id'];
$id  = (int) ($_GET['id'] ?? $_POST['license_id'] ?? 0);

$businesses = rows($pdo, 'SELECT business_id, business_name FROM businesses WHERE user_id = ? ORDER BY business_name', [$uid]);
$types = rows($pdo,
    'SELECT t.type_id, t.type_name, t.validity_months, a.authority_name
     FROM license_types t JOIN authorities a ON a.authority_id = t.authority_id
     ORDER BY a.authority_name, t.type_name');

$form = [
    'license_id' => 0, 'business_id' => (int) ($_GET['business'] ?? 0), 'type_id' => 0,
    'license_number' => '', 'issue_date' => date('Y-m-d'), 'expiry_date' => '',
];

if ($id > 0) {
    $existing = row($pdo,
        'SELECT l.* FROM licenses l JOIN businesses b ON b.business_id = l.business_id
         WHERE l.license_id = ? AND b.user_id = ?', [$id, $uid]);
    if (!$existing) {
        flash('error', 'Licence not found.');
        redirect('owner/licenses.php');
    }
    $form = $existing;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $form = [
        'license_id'     => $id,
        'business_id'    => (int) post('business_id'),
        'type_id'        => (int) post('type_id'),
        'license_number' => post('license_number'),
        'issue_date'     => post('issue_date'),
        'expiry_date'    => post('expiry_date'),
    ];

    $ownsBusiness = (bool) row($pdo, 'SELECT business_id FROM businesses WHERE business_id = ? AND user_id = ?', [$form['business_id'], $uid]);
    $typeExists   = (bool) row($pdo, 'SELECT type_id FROM license_types WHERE type_id = ?', [$form['type_id']]);
    $err = '';

    if (!$ownsBusiness)                              $err = 'Choose one of your businesses.';
    elseif (!$typeExists)                            $err = 'Choose a licence type.';
    elseif ($form['license_number'] === '' || mb_strlen($form['license_number']) > 80) $err = 'Enter the licence number (up to 80 characters).';
    elseif (!valid_date($form['issue_date']) || !valid_date($form['expiry_date'])) $err = 'Enter valid issue and expiry dates.';
    elseif ($form['expiry_date'] < $form['issue_date']) $err = 'The expiry date cannot be before the issue date.';

    if ($err !== '') {
        flash('error', $err);
    } else {
        if ($id > 0) {
            $pdo->prepare('UPDATE licenses SET business_id = ?, type_id = ?, license_number = ?, issue_date = ?, expiry_date = ? WHERE license_id = ?')
                ->execute([$form['business_id'], $form['type_id'], $form['license_number'], $form['issue_date'], $form['expiry_date'], $id]);
            $newId = $id;
            flash('success', 'Licence updated.');
        } else {
            $pdo->prepare('INSERT INTO licenses (business_id, type_id, license_number, issue_date, expiry_date) VALUES (?, ?, ?, ?, ?)')
                ->execute([$form['business_id'], $form['type_id'], $form['license_number'], $form['issue_date'], $form['expiry_date']]);
            $newId = (int) $pdo->lastInsertId();
            flash('success', 'Licence recorded.');
        }
        refresh_license_status($pdo);
        generate_reminders($pdo, $uid);
        redirect('owner/license_view.php?id=' . $newId);
    }
}

$pageTitle = $id > 0 ? 'Edit licence' : 'Add licence';
$navActive = 'licenses';
include __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title"><?= $id > 0 ? 'Edit licence' : 'Record a licence' ?></h1>
<p class="page-sub">Enter the details exactly as they appear on the licence or permit.</p>

<?php if (!$businesses): ?>
    <div class="alert alert-info">You need to <a href="<?= e(url('owner/businesses.php')) ?>"><b>add a business</b></a> before recording a licence.</div>
<?php else: ?>
<div class="card" style="max-width:720px">
    <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="license_id" value="<?= (int) $id ?>">

        <label for="business_id">Business</label>
        <select id="business_id" name="business_id" required>
            <option value="">Select business</option>
            <?php foreach ($businesses as $b): ?>
                <option value="<?= (int) $b['business_id'] ?>"<?= selected($form['business_id'], $b['business_id']) ?>><?= e($b['business_name']) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="type_id">Licence type</label>
        <select id="type_id" name="type_id" required>
            <option value="">Select licence type</option>
            <?php $group = null; foreach ($types as $t):
                if ($group !== $t['authority_name']):
                    if ($group !== null) echo '</optgroup>';
                    $group = $t['authority_name'];
                    echo '<optgroup label="' . e($group) . '">';
                endif; ?>
                <option value="<?= (int) $t['type_id'] ?>" data-months="<?= (int) $t['validity_months'] ?>"<?= selected($form['type_id'], $t['type_id']) ?>><?= e($t['type_name']) ?></option>
            <?php endforeach; if ($group !== null) echo '</optgroup>'; ?>
        </select>

        <label for="license_number">Licence / permit number</label>
        <input type="text" id="license_number" name="license_number" value="<?= e($form['license_number']) ?>" maxlength="80" required>

        <div class="form-row">
            <div>
                <label for="issue_date">Issue date</label>
                <input type="date" id="issue_date" name="issue_date" value="<?= e($form['issue_date']) ?>" required>
            </div>
            <div>
                <label for="expiry_date">Expiry date</label>
                <input type="date" id="expiry_date" name="expiry_date" value="<?= e($form['expiry_date']) ?>" required>
            </div>
        </div>
        <p class="hint">The expiry date is suggested from the issue date and licence type. You can change it.</p>

        <button class="btn btn-primary"><?= $id > 0 ? 'Save changes' : 'Record licence' ?></button>
        <a class="btn" href="<?= e(url($id > 0 ? 'owner/license_view.php?id=' . $id : 'owner/licenses.php')) ?>">Cancel</a>
    </form>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
