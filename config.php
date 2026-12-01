<?php
/* ------------------------------------------------------------------
   BizPermit Kenya - configuration, session and database connection
   ------------------------------------------------------------------ */

// ---- Database settings (XAMPP defaults) ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'bizpermit');
define('DB_USER', 'root');
define('DB_PASS', '');                       // XAMPP's default root password is empty

// ---- Application settings ----
define('APP_NAME', 'BizPermit Kenya');
define('REMINDER_DAYS', 30);                 // create expiry reminders this many days ahead
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024); // 2 MB (XAMPP's default PHP upload limit)
define('UPLOAD_DIR', __DIR__ . '/uploads/');

date_default_timezone_set('Africa/Nairobi');

// ---- Work out the URL of this folder (e.g. /bizpermit) ----
$__docRoot = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$__appDir  = rtrim(str_replace('\\', '/', (string) realpath(__DIR__)), '/');
if ($__docRoot !== '' && stripos($__appDir, $__docRoot) === 0) {
    define('BASE_URL', substr($__appDir, strlen($__docRoot)));
} else {
    define('BASE_URL', '/bizpermit');
}

// ---- Session ("Remember me" keeps the session for 30 days) ----
$__remember = isset($_COOKIE['bp_remember']);
if ($__remember) {
    ini_set('session.gc_maxlifetime', '2592000');
}
session_set_cookie_params([
    'lifetime' => $__remember ? 2592000 : 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();// to rememeber who logged in 

// ---- Database connection (PDO) ----
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $ex) {
    http_response_code(500);
    exit('<h3>Database connection failed</h3><p>Make sure MySQL is started in the XAMPP Control Panel '
       . 'and that you imported <b>database.sql</b> in phpMyAdmin.</p><p>Details: '
       . htmlspecialchars($ex->getMessage()) . '</p>');
}

require_once __DIR__ . '/includes/functions.php';
