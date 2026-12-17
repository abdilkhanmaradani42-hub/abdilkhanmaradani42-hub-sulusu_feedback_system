<?php
/**
 * admin/departments/save.php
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

$id          = (int) ($_POST['id'] ?? 0);
$name        = clean($_POST['name'] ?? '');
$description = trim((string) ($_POST['description'] ?? ''));
$email       = clean($_POST['email'] ?? '');
$contact     = clean($_POST['contact'] ?? '');
$isActive    = !empty($_POST['is_active']) ? 1 : 0;

$errors = [];
if ($name === '') {
    $errors[] = 'Department name is required.';
}
if (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
    $errors[] = 'Department name must be between 3 and 150 characters.';
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please provide a valid email address.';
}
if ($contact !== '' && !preg_match('/^[0-9+\-\s()]{7,30}$/', $contact)) {
    $errors[] = 'Please provide a valid contact number.';
}
if (mb_strlen($description) > 500) {
    $description = mb_substr($description, 0, 500);
}

if (!empty($errors)) {
    set_flash('error', implode(' ', $errors));
    redirect(APP_URL . '/admin/departments/index.php');
}

/* Unique name */
if ($id > 0) {
    $chk = $pdo->prepare("SELECT id FROM departments WHERE name = ? AND id <> ? LIMIT 1");
    $chk->execute([$name, $id]);
} else {
    $chk = $pdo->prepare("SELECT id FROM departments WHERE name = ? LIMIT 1");
    $chk->execute([$name]);
}
if ($chk->fetch()) {
    set_flash('error', 'A department with this name already exists.');
    redirect(APP_URL . '/admin/departments/index.php');
}

try {
    if ($id > 0) {
        $chk = $pdo->prepare("SELECT id FROM departments WHERE id = ? LIMIT 1");
        $chk->execute([$id]);
        if (!$chk->fetch()) {
            set_flash('error', 'Department not found.');
            redirect(APP_URL . '/admin/departments/index.php');
        }

        $pdo->prepare(
            "UPDATE departments
             SET name = ?, description = ?, email = ?, contact = ?, is_active = ?
             WHERE id = ?"
        )->execute([
            $name,
            $description !== '' ? $description : null,
            $email !== '' ? $email : null,
            $contact !== '' ? $contact : null,
            $isActive,
            $id,
        ]);

        $pdo->prepare(
            "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
             VALUES ('admin', ?, 'department_updated', ?, ?)"
        )->execute([
            $adminId,
            "Updated department #{$id}: {$name}",
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);

        set_flash('success', 'Department updated successfully.');
    } else {
        $pdo->prepare(
            "INSERT INTO departments (name, description, email, contact, is_active)
             VALUES (?, ?, ?, ?, ?)"
        )->execute([
            $name,
            $description !== '' ? $description : null,
            $email !== '' ? $email : null,
            $contact !== '' ? $contact : null,
            $isActive,
        ]);
        $newId = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
             VALUES ('admin', ?, 'department_created', ?, ?)"
        )->execute([
            $adminId,
            "Created department #{$newId}: {$name}",
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);

        set_flash('success', 'Department added successfully.');
    }
} catch (Exception $e) {
    set_flash('error', 'Could not save department. Please try again.');
}

redirect(APP_URL . '/admin/departments/index.php');