<?php
/**
 * user/notifications/mark_read.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

$u      = current_user();
$userId = (int) $u['id'];
$id     = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    redirect(APP_URL . '/user/notifications/index.php');
}

$stmt = $pdo->prepare(
    "SELECT id, link FROM notifications
     WHERE id = ? AND recipient_type = 'user' AND recipient_id = ?
     LIMIT 1"
);
$stmt->execute([$id, $userId]);
$n = $stmt->fetch();

if (!$n) {
    set_flash('error', 'Notification not found.');
    redirect(APP_URL . '/user/notifications/index.php');
}

$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?")->execute([$id]);

$target = $n['link'] ?: '';
if ($target === '' || strpos($target, APP_URL) !== 0) {
    redirect(APP_URL . '/user/notifications/index.php');
}
redirect($target);