<?php
/* Serves an uploaded document - only to the owner of the licence it belongs to. */
require_once __DIR__ . '/../config.php';
require_role('business');

$uid = (int) current_user()['id'];
$d = row($pdo,
    'SELECT d.* FROM documents d
     JOIN licenses l ON l.license_id = d.license_id
     JOIN businesses b ON b.business_id = l.business_id
     WHERE d.document_id = ? AND b.user_id = ?', [(int) ($_GET['id'] ?? 0), $uid]);

$types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];

if (!$d) {
    http_response_code(404);
    exit('Document not found.');
}
$ext  = strtolower(pathinfo($d['file_reference'], PATHINFO_EXTENSION));
$path = UPLOAD_DIR . basename($d['file_reference']);
if (!isset($types[$ext]) || !is_file($path)) {
    http_response_code(404);
    exit('File not found on the server.');
}

$safeName = preg_replace('/[^A-Za-z0-9_\- ]/', '_', $d['document_name']);
header('Content-Type: ' . $types[$ext]);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="' . $safeName . '.' . $ext . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
