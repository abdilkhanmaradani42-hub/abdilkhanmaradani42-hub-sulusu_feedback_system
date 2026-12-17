<?php
/**
 * admin/categories/delete.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/admin/categories/index.php');
}

$admin   = current_admin();
$adminId = (int) $admin['id'];

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/admin/categories/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Invalid category.');
    redirect(APP_URL . '/admin/categories/index.php');
}

$stmt = $pdo->prepare("SELECT id, name FROM complaint_categories WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$cat = $stmt->fetch();

if (!$cat) {
    set_flash('error', 'Category not found.');
    redirect(APP_URL . '/admin/categories/index.php');
}

/* Safety: block if complaints use it */
$chk = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE category_id = ?");
$chk->execute([$id]);
$used = (int) $chk->fetchColumn();

if ($used > 0) {
    set_flash('error', "Cannot delete \"{$cat['name']}\" — it is used by {$used} complaint(s). Deactivate it instead.");
    redirect(APP_URL . '/admin/categories/index.php');
}

try {
    $pdo->prepare("DELETE FROM complaint_categories WHERE id = ?")->execute([$id]);

    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('admin', ?, 'category_deleted', ?, ?)"
    )->execute([
        $adminId,
        "Deleted category #{$id}: {$cat['name']}",
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    set_flash('success', 'Category deleted successfully.');
} catch (Exception $e) {
    set_flash('error', 'Could not delete category.');
}

redirect(APP_URL . '/admin/categories/index.php');