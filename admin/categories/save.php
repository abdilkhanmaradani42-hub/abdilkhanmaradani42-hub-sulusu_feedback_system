<?php
/**
 * admin/categories/save.php
 * Create or update a complaint category.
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

$id          = (int) ($_POST['id'] ?? 0);
$name        = clean($_POST['name'] ?? '');
$description = trim((string) ($_POST['description'] ?? ''));
$isActive    = !empty($_POST['is_active']) ? 1 : 0;

/* Validate */
$errors = [];
if ($name === '') {
    $errors[] = 'Category name is required.';
}
if (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
    $errors[] = 'Category name must be between 3 and 150 characters.';
}
if (mb_strlen($description) > 500) {
    $description = mb_substr($description, 0, 500);
}

if (!empty($errors)) {
    set_flash('error', implode(' ', $errors));
    redirect(APP_URL . '/admin/categories/index.php');
}

/* Unique name check */
if ($id > 0) {
    $chk = $pdo->prepare("SELECT id FROM complaint_categories WHERE name = ? AND id <> ? LIMIT 1");
    $chk->execute([$name, $id]);
} else {
    $chk = $pdo->prepare("SELECT id FROM complaint_categories WHERE name = ? LIMIT 1");
    $chk->execute([$name]);
}
if ($chk->fetch()) {
    set_flash('error', 'A category with this name already exists.');
    redirect(APP_URL . '/admin/categories/index.php');
}

try {
    if ($id > 0) {
        /* Update */
        $chk = $pdo->prepare("SELECT id FROM complaint_categories WHERE id = ? LIMIT 1");
        $chk->execute([$id]);
        if (!$chk->fetch()) {
            set_flash('error', 'Category not found.');
            redirect(APP_URL . '/admin/categories/index.php');
        }

        $upd = $pdo->prepare(
            "UPDATE complaint_categories
             SET name = ?, description = ?, is_active = ?
             WHERE id = ?"
        );
        $upd->execute([
            $name,
            $description !== '' ? $description : null,
            $isActive,
            $id,
        ]);

        $pdo->prepare(
            "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
             VALUES ('admin', ?, 'category_updated', ?, ?)"
        )->execute([
            $adminId,
            "Updated category #{$id}: {$name}",
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);

        set_flash('success', 'Category updated successfully.');
    } else {
        /* Insert */
        $ins = $pdo->prepare(
            "INSERT INTO complaint_categories (name, description, is_active)
             VALUES (?, ?, ?)"
        );
        $ins->execute([
            $name,
            $description !== '' ? $description : null,
            $isActive,
        ]);
        $newId = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
             VALUES ('admin', ?, 'category_created', ?, ?)"
        )->execute([
            $adminId,
            "Created category #{$newId}: {$name}",
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);

        set_flash('success', 'Category added successfully.');
    }
} catch (Exception $e) {
    set_flash('error', 'Could not save category. Please try again.');
}

redirect(APP_URL . '/admin/categories/index.php');