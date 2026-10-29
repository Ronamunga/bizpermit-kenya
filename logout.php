<?php
require_once __DIR__ . '/config.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => '/']);
}
setcookie('bp_remember', '', ['expires' => time() - 3600, 'path' => '/']);
session_destroy();

session_start();
flash('success', 'You have been logged out.');
redirect('index.php');
