<?php
/**
 * admin/notifications/mark_read.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$a       = current_admin();
$adminId = (int) $a['id'];
$id      = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    redirect(APP_URL . '/admin/notifications/index.php');
}

$stmt = $pdo->prepare(
    "SELECT id, link FROM notifications
     WHERE id = ? AND recipient_type = 'admin' AND recipient_id = ?
     LIMIT 1"
);
$stmt->execute([$id, $adminId]);
$n = $stmt->fetch();

if (!$n) {
    set_flash('error', 'Notification not found.');
    redirect(APP_URL . '/admin/notifications/index.php');
}

$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?")->execute([$id]);

$target = $n['link'] ?: '';
if ($target === '' || strpos($target, APP_URL) !== 0) {
    redirect(APP_URL . '/admin/notifications/index.php');
}
redirect($target);