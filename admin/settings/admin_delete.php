<?php
/**
 * admin/settings/admin_delete.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$me = current_admin();
if ($me['role'] !== 'super_admin') {
    set_flash('error', 'Access denied.');
    redirect(APP_URL . '/admin/settings/index.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/admin/settings/admins.php');
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired.');
    redirect(APP_URL . '/admin/settings/admins.php');
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0 || $id === (int)$me['id']) {
    set_flash('error', 'Invalid operation. You cannot delete your own account.');
    redirect(APP_URL . '/admin/settings/admins.php');
}

$stmt = $pdo->prepare("SELECT first_name, last_name, email FROM admins WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$ad = $stmt->fetch();

if (!$ad) {
    set_flash('error', 'Administrator not found.');
    redirect(APP_URL . '/admin/settings/admins.php');
}

try {
    $pdo->prepare("DELETE FROM admins WHERE id = ?")->execute([$id]);

    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('admin', ?, 'admin_deleted', ?, ?)"
    )->execute([
        (int)$me['id'],
        "Deleted admin #{$id} ({$ad['email']})",
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    set_flash('success', 'Administrator deleted.');
} catch (Exception $e) {
    set_flash('error', 'Could not delete admin.');
}

redirect(APP_URL . '/admin/settings/admins.php');