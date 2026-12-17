<?php
/**
 * admin/departments/toggle.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$admin   = current_admin();
$adminId = (int) $admin['id'];

$id = (int) ($_GET['id'] ?? 0);
$to = (int) ($_GET['to'] ?? 0);
$to = $to === 1 ? 1 : 0;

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

try {
    $pdo->prepare("UPDATE departments SET is_active = ? WHERE id = ?")->execute([$to, $id]);

    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('admin', ?, 'department_toggled', ?, ?)"
    )->execute([
        $adminId,
        "Set department #{$id} ({$d['name']}) to " . ($to ? 'active' : 'inactive'),
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    set_flash('success', 'Department ' . ($to ? 'activated' : 'deactivated') . ' successfully.');
} catch (Exception $e) {
    set_flash('error', 'Could not update department status.');
}

redirect(APP_URL . '/admin/departments/index.php');