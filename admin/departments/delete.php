<?php
/**
 * admin/departments/delete.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/admin/departments/index.php');
}

$admin   = current_admin();
$adminId = (int) $admin['id'];

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/admin/departments/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Invalid department.');
    redirect(APP_URL . '/admin/departments/index.php');
}

$stmt = $pdo->prepare("SELECT id, name FROM departments WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$d = $stmt->fetch();

if (!$d) {
    set_flash('error', 'Department not found.');
    redirect(APP_URL . '/admin/departments/index.php');
}

$chk = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE department_id = ?");
$chk->execute([$id]);
$used = (int) $chk->fetchColumn();

if ($used > 0) {
    set_flash('error', "Cannot delete \"{$d['name']}\" — it is assigned to {$used} complaint(s). Deactivate it instead.");
    redirect(APP_URL . '/admin/departments/index.php');
}

try {
    $pdo->prepare("DELETE FROM departments WHERE id = ?")->execute([$id]);

    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('admin', ?, 'department_deleted', ?, ?)"
    )->execute([
        $adminId,
        "Deleted department #{$id}: {$d['name']}",
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    set_flash('success', 'Department deleted successfully.');
} catch (Exception $e) {
    set_flash('error', 'Could not delete department.');
}

redirect(APP_URL . '/admin/departments/index.php');