<?php
/**
 * admin/users/delete.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/admin/users/index.php');
}

$adminId = (int) current_admin()['id'];

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/admin/users/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Invalid user.');
    redirect(APP_URL . '/admin/users/index.php');
}

$stmt = $pdo->prepare(
    "SELECT id, first_name, last_name, email FROM users WHERE id = ? LIMIT 1"
);
$stmt->execute([$id]);
$u = $stmt->fetch();

if (!$u) {
    set_flash('error', 'User not found.');
    redirect(APP_URL . '/admin/users/index.php');
}

/* Safety: block if complaints exist */
$chk = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = ?");
$chk->execute([$id]);
$cCount = (int) $chk->fetchColumn();

if ($cCount > 0) {
    set_flash('error', "Cannot delete {$u['first_name']} {$u['last_name']} — {$cCount} complaint(s) on record. Deactivate the account instead.");
    redirect(APP_URL . '/admin/users/index.php');
}

try {
    /* Cascading FKs will remove feedback, inquiries, and any dependent rows automatically */
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);

    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('admin', ?, 'user_deleted', ?, ?)"
    )->execute([
        $adminId,
        "Deleted user #{$id}: {$u['first_name']} {$u['last_name']} ({$u['email']})",
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    set_flash('success', 'User account deleted successfully.');
} catch (Exception $e) {
    set_flash('error', 'Could not delete user. Please try again.');
}

redirect(APP_URL . '/admin/users/index.php');