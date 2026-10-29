<?php
require_once __DIR__ . '/../config.php';
require_role('business');

$uid = (int) current_user()['id'];
$id  = (int) ($_GET['id'] ?? $_POST['license_id'] ?? 0);
refresh_license_status($pdo);

function load_license(PDO $pdo, int $id, int $uid)
{
    return row($pdo,
        'SELECT l.*, t.type_name, t.description, a.authority_name, b.business_name
         FROM licenses l
         JOIN businesses b ON b.business_id = l.business_id
         JOIN license_types t ON t.type_id = l.type_id
         JOIN authorities a ON a.authority_id = t.authority_id
         WHERE l.license_id = ? AND b.user_id = ?', [$id, $uid]);
}

$lic = load_license($pdo, $id, $uid);
if (!$lic) {
    flash('error', 'Licence not found.');
    redirect('owner/licenses.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');

    if ($action === 'delete_license') {
        remove_files($pdo, 'license', $id);
        $pdo->prepare('DELETE FROM licenses WHERE license_id = ?')->execute([$id]);
        flash('success', 'Licence deleted.');
        redirect('owner/licenses.php');
    }

    if ($action === 'upload') {
        $name = post('document_name');
        $file = $_FILES['document'] ?? null;
        $allowed = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];

        if ($name === '' || mb_strlen($name) > 150) {
            flash('error', 'Enter a document name (up to 150 characters).');
        } elseif (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            flash('error', 'Choose a file to upload.');
        } elseif ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || $file['size'] > MAX_UPLOAD_BYTES) {
            flash('error', 'The file is too large. The limit is ' . (MAX_UPLOAD_BYTES / 1024 / 1024) . ' MB.');
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            flash('error', 'The upload failed. Please try again.');
        } else {
            $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $mime = '';
            if (function_exists('finfo_open')) {
                $fi   = finfo_open(FILEINFO_MIME_TYPE);
                $mime = (string) finfo_file($fi, $file['tmp_name']);
                finfo_close($fi);
            }
            if (!isset($allowed[$ext]) || ($mime !== '' && $mime !== $allowed[$ext])) {
                flash('error', 'Only PDF, JPG or PNG files are allowed.');
            } else {
                if (!is_dir(UPLOAD_DIR)) {
                    mkdir(UPLOAD_DIR, 0775, true);
                }
                $stored = bin2hex(random_bytes(16)) . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $stored)) {
                    $pdo->prepare('INSERT INTO documents (license_id, document_name, file_reference) VALUES (?, ?, ?)')
                        ->execute([$id, $name, $stored]);
                    flash('success', 'Document uploaded.');
                } else {
                    flash('error', 'Could not save the file. Check that the uploads folder is writable.');
                }
            }
        }
    }

    if ($action === 'delete_doc') {
        $doc = row($pdo, 'SELECT * FROM documents WHERE document_id = ? AND license_id = ?', [(int) post('document_id'), $id]);
        if ($doc) {
            $p = UPLOAD_DIR . basename($doc['file_reference']);
            if (is_file($p)) {
                @unlink($p);
            }
            $pdo->prepare('DELETE FROM documents WHERE document_id = ?')->execute([$doc['document_id']]);
            flash('success', 'Document deleted.');
        }
    }
    redirect('owner/license_view.php?id=' . $id);
}

$docs = rows($pdo, 'SELECT * FROM documents WHERE license_id = ? ORDER BY uploaded_at DESC', [$id]);
$apps = rows($pdo, 'SELECT * FROM applications WHERE license_id = ? ORDER BY submission_date DESC', [$id]);

$pageTitle = $lic['type_name'];
$navActive = 'licenses';
include __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <div>
        <h1 class="page-title"><?= e($lic['type_name']) ?> <?= badge($lic['status']) ?></h1>
        <p class="page-sub" style="margin-bottom:0"><?= e($lic['business_name']) ?> &middot; <?= e($lic['authority_name']) ?></p>
    </div>
    <div>
        <a class="btn btn-primary" href="<?= e(url('owner/applications.php?license_id=' . $id)) ?>">Track renewal / application</a>
        <a class="btn" href="<?= e(url('owner/license_form.php?id=' . $id)) ?>">Edit</a>
        <form method="post" class="inline" data-confirm="Delete this licence with its applications and documents?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_license">
            <input type="hidden" name="license_id" value="<?= $id ?>">
            <button class="btn btn-danger">Delete</button>
        </form>
    </div>
</div>

<div class="card">
    <dl class="details">
        <div><dt>Licence number</dt><dd><?= e($lic['license_number']) ?></dd></div>
        <div><dt>Issue date</dt><dd><?= fmt_date($lic['issue_date']) ?></dd></div>
        <div><dt>Expiry date</dt><dd><?= fmt_date($lic['expiry_date']) ?></dd></div>
        <div><dt>Time remaining</dt><dd><?= e(days_text($lic['expiry_date'])) ?></dd></div>
    </dl>
    <?php if ($lic['description']): ?>
        <p class="hint" style="margin:16px 0 0"><?= e($lic['description']) ?></p>
    <?php endif; ?>
</div>

<div class="grid-2">
    <div class="card">
        <h3>Documents</h3>
        <form method="post" enctype="multipart/form-data" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload">
            <input type="hidden" name="license_id" value="<?= $id ?>">
            <label for="document_name">Document name</label>
            <input type="text" id="document_name" name="document_name" placeholder="e.g. Scanned permit, Payment receipt" maxlength="150" required>
            <label for="document">File (PDF, JPG or PNG, max <?= (int) (MAX_UPLOAD_BYTES / 1024 / 1024) ?> MB)</label>
            <input type="file" id="document" name="document" accept=".pdf,.jpg,.jpeg,.png" required>
            <button class="btn btn-primary">Upload document</button>
        </form>

        <?php if (!$docs): ?>
            <div class="empty">No documents stored for this licence.</div>
        <?php else: ?>
        <table class="data">
            <?php foreach ($docs as $d): ?>
            <tr>
                <td><b><?= e($d['document_name']) ?></b><br><small><?= fmt_date($d['uploaded_at']) ?></small></td>
                <td class="actions">
                    <a class="btn btn-sm" target="_blank" href="<?= e(url('owner/download.php?id=' . $d['document_id'])) ?>">View</a>
                    <form method="post" class="inline" data-confirm="Delete this document?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_doc">
                        <input type="hidden" name="license_id" value="<?= $id ?>">
                        <input type="hidden" name="document_id" value="<?= (int) $d['document_id'] ?>">
                        <button class="btn btn-sm btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Applications for this licence</h3>
        <?php if (!$apps): ?>
            <div class="empty">No applications tracked yet.</div>
        <?php else: ?>
        <table class="data">
            <tr><th>Reference</th><th>Submitted</th><th>Status</th></tr>
            <?php foreach ($apps as $a): ?>
            <tr>
                <td><a href="<?= e(url('owner/applications.php?edit=' . $a['application_id'])) ?>"><?= e($a['reference_number']) ?></a></td>
                <td><?= fmt_date($a['submission_date']) ?></td>
                <td><?= badge($a['status']) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
