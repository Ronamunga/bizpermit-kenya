<?php
/* Shared helper functions */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path)
{
    header('Location: ' . url($path));
    exit;
}

/* ---------- flash messages ---------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function render_flash(): void
{
    if (!empty($_SESSION['flash'])) {
        foreach ($_SESSION['flash'] as $f) {
            echo '<div class="alert alert-' . e($f['type']) . '">' . e($f['msg']) . '</div>';
        }
        unset($_SESSION['flash']);
    }
}

/* ---------- CSRF protection ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        exit('Invalid or expired form. Please go back, refresh the page and try again.');
    }
}

/* ---------- authentication / roles ---------- */
function current_user()
{
    return $_SESSION['user'] ?? null;
}

function home_for_role(string $role): string
{
    return $role === 'admin' ? 'admin/dashboard.php' : 'owner/dashboard.php';
}

function require_login(): void
{
    if (!current_user()) {
        flash('error', 'Please log in to continue.');
        redirect('index.php');
    }
}

function require_role(string $role): void
{
    require_login(); // not logged in? go to login page
    $u = current_user();
    if ($u['role'] !== $role) { // wrong role? go to own dashboard
        redirect(home_for_role($u['role']));
    }
}

/* ---------- small database helpers ---------- */
function rows(PDO $pdo, string $sql, array $params = []): array
{
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function row(PDO $pdo, string $sql, array $params = [])
{
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetch();
}

function scalar(PDO $pdo, string $sql, array $params = [])
{
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchColumn();
}

/* ---------- input / validation helpers ---------- */
function post(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

function valid_date(string $d): bool
{
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x !== false && $x->format('Y-m-d') === $d;
}

function strong_password(string $p): bool
{
    return strlen($p) >= 8 && preg_match('/[A-Za-z]/', $p) && preg_match('/\d/', $p);
}

function selected($a, $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

/* ---------- dates ---------- */
function fmt_date($d): string
{
    if (!$d) {
        return '-';
    }
    $t = strtotime((string) $d);
    return $t ? date('d M Y', $t) : '-';
}

function days_left(string $expiry): int
{
    return (int) round((strtotime($expiry) - strtotime(date('Y-m-d'))) / 86400);
}

function days_text(string $expiry): string
{
    $d = days_left($expiry);
    if ($d < 0) {
        return abs($d) . ' day(s) overdue';
    }
    if ($d === 0) {
        return 'Expires today';
    }
    return $d . ' day(s) left';
}

/* ---------- status badges ---------- */
function badge(string $status): string
{
    $map = [
        'Active' => 'green', 'Approved' => 'green', 'Resolved' => 'green',
        'Expiring Soon' => 'amber', 'Under Review' => 'amber', 'In Progress' => 'amber',
        'Expired' => 'red', 'Rejected' => 'red', 'Open' => 'red',
        'Submitted' => 'blue',
    ];
    $c = $map[$status] ?? 'grey';
    return '<span class="badge badge-' . $c . '">' . e($status) . '</span>';
}

const APP_STATUSES   = ['Submitted', 'Under Review', 'Approved', 'Rejected'];
const ISSUE_STATUSES = ['Open', 'In Progress', 'Resolved'];

/* ---------- licence status + reminders ---------- */

/* Keeps licenses.status in step with the expiry date. */
function refresh_license_status(PDO $pdo): void
{
    $pdo->exec(
        "UPDATE licenses SET status = CASE
            WHEN expiry_date < CURDATE() THEN 'Expired'
            WHEN expiry_date <= DATE_ADD(CURDATE(), INTERVAL " . (int) REMINDER_DAYS . " DAY) THEN 'Expiring Soon'
            ELSE 'Active' END"
    );
}

/* Creates a reminder for every licence that is expired or expires soon
   (once per licence and expiry date). Pass a user id to limit it to one owner. */
function generate_reminders(PDO $pdo, ?int $userId = null): void
{
    $sql = 'SELECT l.license_id, l.expiry_date, t.type_name, b.business_name
            FROM licenses l
            JOIN license_types t ON t.type_id = l.type_id
            JOIN businesses b ON b.business_id = l.business_id
            WHERE l.expiry_date <= DATE_ADD(CURDATE(), INTERVAL ' . (int) REMINDER_DAYS . ' DAY)';
    $params = [];
    if ($userId !== null) {
        $sql .= ' AND b.user_id = ?';
        $params[] = $userId;
    }
    $check = $pdo->prepare('SELECT COUNT(*) FROM reminders WHERE license_id = ? AND message = ?');
    $ins   = $pdo->prepare('INSERT INTO reminders (license_id, reminder_date, message) VALUES (?, ?, ?)');

    foreach (rows($pdo, $sql, $params) as $r) {
        $d = fmt_date($r['expiry_date']);
        if (days_left($r['expiry_date']) < 0) {
            $msg = $r['type_name'] . ' for ' . $r['business_name'] . ' expired on ' . $d . '. Renew it as soon as possible.';
        } else {
            $msg = $r['type_name'] . ' for ' . $r['business_name'] . ' expires on ' . $d . '. Start the renewal process.';
        }
        $check->execute([$r['license_id'], $msg]);
        if ((int) $check->fetchColumn() === 0) { //has it been saved before
            $ins->execute([$r['license_id'], date('Y-m-d'), $msg]);
        }
    }
}

/* Deletes uploaded files from disk (call BEFORE deleting the database rows). */
function remove_files(PDO $pdo, string $scope, int $id): void
{
    if ($scope === 'business') {
        $sql = 'SELECT d.file_reference FROM documents d JOIN licenses l ON l.license_id = d.license_id WHERE l.business_id = ?';
    } else {
        $sql = 'SELECT file_reference FROM documents WHERE license_id = ?';
    }
    foreach (rows($pdo, $sql, [$id]) as $r) {
        $p = UPLOAD_DIR . basename($r['file_reference']);
        if (is_file($p)) {
            @unlink($p);
        }
    }
}
