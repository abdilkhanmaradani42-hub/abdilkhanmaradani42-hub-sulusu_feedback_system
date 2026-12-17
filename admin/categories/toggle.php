<?php
/**
 * admin/categories/toggle.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$admin   = current_admin();
$adminId = (int) $admin['id'];

$id = (int) ($_GET['id'] ?? 0);
$to = (int) ($_GET['to'] ?? 0);
$to = $to === 1 ? 1 : 0;

if ($id <= 0) {
    set_flash('error', 'Invalid category.');
    redirect(APP_URL . '/admin/categories/index.php');
}

$stmt = $pdo->prepare("SELECT id, name, is_active FROM complaint_categories WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$cat = $stmt->fetch();

if (!$cat) {
    set_flash('error', 'Category not found.');
    redirect(APP_URL . '/admin/categories/index.php');
}

try {
    $pdo->prepare("UPDATE complaint_categories SET is_active = ? WHERE id = ?")
        ->execute([$to, $id]);

    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('admin', ?, 'category_toggled', ?, ?)"
    )->execute([
        $adminId,
        "Set category #{$id} ({$cat['name']}) to " . ($to ? 'active' : 'inactive'),
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    set_flash('success', 'Category ' . ($to ? 'activated' : 'deactivated') . ' successfully.');
} catch (Exception $e) {
    set_flash('error', 'Could not update category status.');
}

redirect(APP_URL . '/admin/categories/index.php');