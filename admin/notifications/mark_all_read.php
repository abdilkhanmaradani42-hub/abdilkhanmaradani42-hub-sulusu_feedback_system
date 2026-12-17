<?php
/**
 * admin/notifications/mark_all_read.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/admin/notifications/index.php');
}

$a       = current_admin();
$adminId = (int) $a['id'];

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/admin/notifications/index.php');
}

try {
    $stmt = $pdo->prepare(
        "UPDATE notifications
         SET is_read = 1
         WHERE recipient_type = 'admin' AND recipient_id = ? AND is_read = 0"
    );
    $stmt->execute([$adminId]);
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

redirect(APP_URL . '/admin/notifications/index.php');