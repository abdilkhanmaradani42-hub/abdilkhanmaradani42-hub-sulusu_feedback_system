<?php
/**
 * admin/complaints/attachment.php
 * Secure attachment download for administrators.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    exit('Invalid request.');
}

$stmt = $pdo->prepare(
    "SELECT a.file_name, a.original_name, a.file_type
     FROM complaint_attachments a
     WHERE a.id = ?
     LIMIT 1"
);
$stmt->execute([$id]);
$att = $stmt->fetch();

if (!$att) {
    http_response_code(404);
    exit('Attachment not found.');
}

$filePath = __DIR__ . '/../../uploads/complaints/' . $att['file_name'];
if (!is_file($filePath)) {
    http_response_code(404);
    exit('File missing on server.');
}

$allowedMimes = ['image/jpeg', 'image/png', 'application/pdf'];
$mime = in_array($att['file_type'], $allowedMimes, true) ? $att['file_type'] : 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($filePath));
header('Content-Disposition: inline; filename="' . rawurlencode($att['original_name']) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, no-cache');

readfile($filePath);
exit;