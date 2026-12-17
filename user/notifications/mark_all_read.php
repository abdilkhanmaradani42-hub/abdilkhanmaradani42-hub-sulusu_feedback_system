<?php
/**
 * user/notifications/mark_all_read.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/user/notifications/index.php');
}

$u      = current_user();
$userId = (int) $u['id'];

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/user/notifications/index.php');
}

try {
    $stmt = $pdo->prepare(
        "UPDATE notifications
         SET is_read = 1
         WHERE recipient_type = 'user' AND recipient_id = ? AND is_read = 0"
    );
    $stmt->execute([$userId]);
    $count = $stmt->rowCount();

    set_flash(
        $count > 0 ? 'success' : 'info',
        $count > 0
            ? "Marked {$count} notification(s) as read."
            : 'No unread notifications.'
    );
} catch (Exception $e) {
    set_flash('error', 'Could not update notifications.');
}

redirect(APP_URL . '/user/notifications/index.php');