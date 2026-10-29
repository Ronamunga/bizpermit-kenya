<?php
require_once __DIR__ . '/../config.php';
require_role('admin');

$authForm = ['authority_id' => 0, 'authority_name' => '', 'level' => 'County', 'website' => ''];
$typeForm = ['type_id' => 0, 'authority_id' => 0, 'type_name' => '', 'description' => '', 'validity_months' => 12];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');

    if ($action === 'save_authority') {
        $authForm = [
            'authority_id'   => (int) post('authority_id'),
            'authority_name' => post('authority_name'),
            'level'          => post('level'),
            'website'        => post('website'),
        ];
        if ($authForm['authority_name'] === '' || mb_strlen($authForm['authority_name']) > 150) {
            flash('error', 'Enter the authority name (up to 150 characters).');
        } elseif (!in_array($authForm['level'], ['County', 'National'], true)) {
            flash('error', 'Choose County or National.');
        } elseif ($authForm['website'] !== '' && !filter_var($authForm['website'], FILTER_VALIDATE_URL)) {
            flash('error', 'Enter a valid website address starting with http:// or https://');
        } else {
            try {
                $web = $authForm['website'] !== '' ? $authForm['website'] : null;
                if ($authForm['authority_id'] > 0) {
                    $pdo->prepare('UPDATE authorities SET authority_name = ?, level = ?, website = ? WHERE authority_id = ?')
                        ->execute([$authForm['authority_name'], $authForm['level'], $web, $authForm['authority_id']]);
                    flash('success', 'Authority updated.');
                } else {
                    $pdo->prepare('INSERT INTO authorities (authority_name, level, website) VALUES (?, ?, ?)')
                        ->execute([$authForm['authority_name'], $authForm['level'], $web]);
                    flash('success', 'Authority added.');
                }
                redirect('admin/reference.php');
            } catch (PDOException $ex) {
                flash('error', 'An authority with that name already exists.');
            }
        }
    } elseif ($action === 'delete_authority') {
        try {
            $pdo->prepare('DELETE FROM authorities WHERE authority_id = ?')->execute([(int) post('authority_id')]);
            flash('success', 'Authority deleted.');
        } catch (PDOException $ex) {
            flash('error', 'This authority still has licence types. Delete or move those first.');
        }
        redirect('admin/reference.php');
    } elseif ($action === 'save_type') {
        $typeForm = [
            'type_id'         => (int) post('type_id'),
            'authority_id'    => (int) post('authority_id'),
            'type_name'       => post('type_name'),
            'description'     => post('description'),
            'validity_months' => (int) post('validity_months'),
        ];
        $authOk = (bool) row($pdo, 'SELECT authority_id FROM authorities WHERE authority_id = ?', [$typeForm['authority_id']]);
        if (!$authOk) {
            flash('error', 'Choose an authority.');
        } elseif ($typeForm['type_name'] === '' || mb_strlen($typeForm['type_name']) > 150) {
            flash('error', 'Enter the licence type name (up to 150 characters).');
        } elseif ($typeForm['validity_months'] < 1 || $typeForm['validity_months'] > 120) {
            flash('error', 'Validity must be between 1 and 120 months.');
        } else {
            try {
                $desc = $typeForm['description'] !== '' ? $typeForm['description'] : null;
                if ($typeForm['type_id'] > 0) {
                    $pdo->prepare('UPDATE license_types SET authority_id = ?, type_name = ?, description = ?, validity_months = ? WHERE type_id = ?')
                        ->execute([$typeForm['authority_id'], $typeForm['type_name'], $desc, $typeForm['validity_months'], $typeForm['type_id']]);
                    flash('success', 'Licence type updated.');
                } else {
                    $pdo->prepare('INSERT INTO license_types (authority_id, type_name, description, validity_months) VALUES (?, ?, ?, ?)')
                        ->execute([$typeForm['authority_id'], $typeForm['type_name'], $desc, $typeForm['validity_months']]);
                    flash('success', 'Licence type added.');
                }
                redirect('admin/reference.php');
            } catch (PDOException $ex) {
                flash('error', 'That authority already has a licence type with this name.');
            }
        }
    } elseif ($action === 'delete_type') {
        try {
            $pdo->prepare('DELETE FROM license_types WHERE type_id = ?')->execute([(int) post('type_id')]);
            flash('success', 'Licence type deleted.');
        } catch (PDOException $ex) {
            flash('error', 'This licence type is used by recorded licences, so it cannot be deleted.');
        }
        redirect('admin/reference.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['edit_auth'])) {
        $f = row($pdo, 'SELECT * FROM authorities WHERE authority_id = ?', [(int) $_GET['edit_auth']]);
        if ($f) {
            $authForm = $f;
            $authForm['website'] = (string) $f['website'];
        }
    }
    if (isset($_GET['edit_type'])) {
        $f = row($pdo, 'SELECT * FROM license_types WHERE type_id = ?', [(int) $_GET['edit_type']]);
        if ($f) {
            $typeForm = $f;
            $typeForm['description'] = (string) $f['description'];
        }
    }
}

$authorities = rows($pdo, 'SELECT a.*, (SELECT COUNT(*) FROM license_types t WHERE t.authority_id = a.authority_id) AS type_count FROM authorities a ORDER BY a.authority_name');
$types = rows($pdo,
    'SELECT t.*, a.authority_name, (SELECT COUNT(*) FROM licenses l WHERE l.type_id = t.type_id) AS used
     FROM license_types t JOIN authorities a ON a.authority_id = t.authority_id
     ORDER BY a.authority_name, t.type_name');

$pageTitle = 'Licensing Information';
$navActive = 'reference';
include __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Licensing Reference Information</h1>
<p class="page-sub">Manage the licensing authorities and licence types that business owners choose from.</p>

<div class="grid-2">
    <div class="card">
        <h3><?= (int) $authForm['authority_id'] > 0 ? 'Edit authority' : 'Add licensing authority' ?></h3>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_authority">
            <input type="hidden" name="authority_id" value="<?= (int) $authForm['authority_id'] ?>">
            <label for="authority_name">Authority name</label>
            <input type="text" id="authority_name" name="authority_name" value="<?= e($authForm['authority_name']) ?>" maxlength="150" required>
            <div class="form-row">
                <div>
                    <label for="level">Level</label>
                    <select id="level" name="level">
                        <option<?= selected($authForm['level'], 'County') ?>>County</option>
                        <option<?= selected($authForm['level'], 'National') ?>>National</option>
                    </select>
                </div>
                <div>
                    <label for="website">Website (optional)</label>
                    <input type="url" id="website" name="website" value="<?= e($authForm['website']) ?>" placeholder="https://">
                </div>
            </div>
            <button class="btn btn-primary"><?= (int) $authForm['authority_id'] > 0 ? 'Update authority' : 'Add authority' ?></button>
            <?php if ((int) $authForm['authority_id'] > 0): ?><a class="btn" href="<?= e(url('admin/reference.php')) ?>">Cancel</a><?php endif; ?>
        </form>

        <h3 style="margin-top:26px">Authorities</h3>
        <div class="table-wrap"><table class="data">
            <tr><th>Name</th><th>Level</th><th>Types</th><th></th></tr>
            <?php foreach ($authorities as $a): ?>
            <tr>
                <td><b><?= e($a['authority_name']) ?></b><?php if ($a['website']): ?><br><small><?= e($a['website']) ?></small><?php endif; ?></td>
                <td><?= e($a['level']) ?></td>
                <td><?= (int) $a['type_count'] ?></td>
                <td class="actions">
                    <a class="btn btn-sm" href="<?= e(url('admin/reference.php?edit_auth=' . $a['authority_id'])) ?>">Edit</a>
                    <form method="post" class="inline" data-confirm="Delete this authority?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_authority">
                        <input type="hidden" name="authority_id" value="<?= (int) $a['authority_id'] ?>">
                        <button class="btn btn-sm btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table></div>
    </div>

    <div class="card">
        <h3><?= (int) $typeForm['type_id'] > 0 ? 'Edit licence type' : 'Add licence type' ?></h3>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_type">
            <input type="hidden" name="type_id" value="<?= (int) $typeForm['type_id'] ?>">
            <label for="t_authority">Issuing authority</label>
            <select id="t_authority" name="authority_id" required>
                <option value="">Select authority</option>
                <?php foreach ($authorities as $a): ?>
                    <option value="<?= (int) $a['authority_id'] ?>"<?= selected($typeForm['authority_id'], $a['authority_id']) ?>><?= e($a['authority_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="type_name">Licence type name</label>
            <input type="text" id="type_name" name="type_name" value="<?= e($typeForm['type_name']) ?>" maxlength="150" required>
            <label for="validity_months">Usual validity (months)</label>
            <input type="number" id="validity_months" name="validity_months" value="<?= (int) $typeForm['validity_months'] ?>" min="1" max="120" required>
            <label for="description">Description (optional)</label>
            <textarea id="description" name="description"><?= e($typeForm['description']) ?></textarea>
            <button class="btn btn-primary"><?= (int) $typeForm['type_id'] > 0 ? 'Update type' : 'Add licence type' ?></button>
            <?php if ((int) $typeForm['type_id'] > 0): ?><a class="btn" href="<?= e(url('admin/reference.php')) ?>">Cancel</a><?php endif; ?>
        </form>

        <h3 style="margin-top:26px">Licence types</h3>
        <div class="table-wrap"><table class="data">
            <tr><th>Type</th><th>Authority</th><th>Months</th><th>Used</th><th></th></tr>
            <?php foreach ($types as $t): ?>
            <tr>
                <td><b><?= e($t['type_name']) ?></b></td>
                <td><?= e($t['authority_name']) ?></td>
                <td><?= (int) $t['validity_months'] ?></td>
                <td><?= (int) $t['used'] ?></td>
                <td class="actions">
                    <a class="btn btn-sm" href="<?= e(url('admin/reference.php?edit_type=' . $t['type_id'])) ?>">Edit</a>
                    <form method="post" class="inline" data-confirm="Delete this licence type?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_type">
                        <input type="hidden" name="type_id" value="<?= (int) $t['type_id'] ?>">
                        <button class="btn btn-sm btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table></div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
