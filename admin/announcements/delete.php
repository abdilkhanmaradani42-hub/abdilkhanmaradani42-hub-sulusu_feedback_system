<?php
/**
 * admin/announcements/delete.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/admin/announcements/index.php');
}

$adminId = (int) current_admin()['id'];

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/admin/announcements/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Invalid announcement.');
    redirect(APP_URL . '/admin/announcements/index.php');
}

$stmt = $pdo->prepare("SELECT id, title FROM announcements WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$a = $stmt->fetch();

if (!$a) {
    set_flash('error', 'Announcement not found.');
    redirect(APP_URL . '/admin/announcements/index.php');
}

try {
    $pdo->prepare("DELETE FROM announcements WHERE id = ?")->execute([$id]);

    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('admin', ?, 'announcement_deleted', ?, ?)"
    )->execute([
        $adminId,
        "Deleted announcement #{$id}: {$a['title']}",
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    set_flash('success', 'Announcement deleted successfully.');
} catch (Exception $e) {
    set_flash('error', 'Could not delete announcement.');
}

redirect(APP_URL . '/admin/announcements/index.php');