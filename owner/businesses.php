<?php
require_once __DIR__ . '/../config.php';
require_role('business');

$uid  = (int) current_user()['id'];
$form = ['business_id' => 0, 'business_name' => '', 'business_activity' => '', 'location' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');

    if ($action === 'save') {
        $id   = (int) post('business_id');
        $name = post('business_name');
        $act  = post('business_activity');
        $loc  = post('location');

        if ($name === '' || $act === '' || $loc === '') {
            flash('error', 'Please fill in the business name, activity and location.');
            $form = ['business_id' => $id, 'business_name' => $name, 'business_activity' => $act, 'location' => $loc];
        } elseif (mb_strlen($name) > 150 || mb_strlen($act) > 150 || mb_strlen($loc) > 150) {
            flash('error', 'Each field can have at most 150 characters.');
            $form = ['business_id' => $id, 'business_name' => $name, 'business_activity' => $act, 'location' => $loc];
        } else {
            if ($id > 0) {
                $st = $pdo->prepare('UPDATE businesses SET business_name = ?, business_activity = ?, location = ? WHERE business_id = ? AND user_id = ?');
                $st->execute([$name, $act, $loc, $id, $uid]);
                flash('success', 'Business updated.');
            } else {
                $st = $pdo->prepare('INSERT INTO businesses (user_id, business_name, business_activity, location) VALUES (?, ?, ?, ?)');
                $st->execute([$uid, $name, $act, $loc]);
                flash('success', 'Business added. You can now record its licences.');
            }
            redirect('owner/businesses.php');
        }
    } elseif ($action === 'delete') {
        $id = (int) post('business_id');
        if (row($pdo, 'SELECT business_id FROM businesses WHERE business_id = ? AND user_id = ?', [$id, $uid])) {
            remove_files($pdo, 'business', $id);
            $pdo->prepare('DELETE FROM businesses WHERE business_id = ? AND user_id = ?')->execute([$id, $uid]);
            flash('success', 'Business and all its licence records were deleted.');
        }
        redirect('owner/businesses.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $found = row($pdo, 'SELECT * FROM businesses WHERE business_id = ? AND user_id = ?', [(int) $_GET['edit'], $uid]);
    if ($found) {
        $form = $found;
    }
}

$list = rows($pdo,
    'SELECT b.*, (SELECT COUNT(*) FROM licenses l WHERE l.business_id = b.business_id) AS lic_count
     FROM businesses b WHERE b.user_id = ? ORDER BY b.created_at DESC', [$uid]);

$pageTitle = 'My Businesses';
$navActive = 'businesses';
include __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">My Businesses</h1>
<p class="page-sub">Add each business you operate, then record its licences and permits.</p>

<div class="grid-2">
    <div class="card">
        <h3><?= (int) $form['business_id'] > 0 ? 'Edit business' : 'Add a business' ?></h3>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="business_id" value="<?= (int) $form['business_id'] ?>">

            <label for="business_name">Business name</label>
            <input type="text" id="business_name" name="business_name" value="<?= e($form['business_name']) ?>" maxlength="150" required>

            <label for="business_activity">Business activity</label>
            <input type="text" id="business_activity" name="business_activity" value="<?= e($form['business_activity']) ?>" placeholder="e.g. Retail - groceries" maxlength="150" required>

            <label for="location">Location</label>
            <input type="text" id="location" name="location" value="<?= e($form['location']) ?>" placeholder="e.g. Githurai 45, Nairobi" maxlength="150" required>

            <button class="btn btn-primary"><?= (int) $form['business_id'] > 0 ? 'Update business' : 'Add business' ?></button>
            <?php if ((int) $form['business_id'] > 0): ?>
                <a class="btn" href="<?= e(url('owner/businesses.php')) ?>">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card">
        <h3>Your businesses</h3>
        <?php if (!$list): ?>
            <div class="empty">No businesses yet. Use the form to add one.</div>
        <?php else: ?>
        <div class="table-wrap"><table class="data">
            <tr><th>Business</th><th>Activity / Location</th><th>Licences</th><th></th></tr>
            <?php foreach ($list as $b): ?>
            <tr>
                <td><b><?= e($b['business_name']) ?></b></td>
                <td><?= e($b['business_activity']) ?><br><small><?= e($b['location']) ?></small></td>
                <td><a href="<?= e(url('owner/licenses.php?business=' . $b['business_id'])) ?>"><?= (int) $b['lic_count'] ?></a></td>
                <td class="actions">
                    <a class="btn btn-sm" href="<?= e(url('owner/businesses.php?edit=' . $b['business_id'])) ?>">Edit</a>
                    <form method="post" class="inline" data-confirm="Delete this business and ALL its licences, applications and documents?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="business_id" value="<?= (int) $b['business_id'] ?>">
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
