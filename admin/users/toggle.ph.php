<?php
/**
 * admin/users/toggle.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$adminId = (int) current_admin()['id'];

$id = (int) ($_GET['id'] ?? 0);
$to = clean($_GET['to'] ?? '');
if (!in_array($to, ['active','inactive'], true)) $to = 'active';

if ($id <= 0) {
    set_flash('error', 'Invalid user.');
    redirect(APP_URL . '/admin/users/index.php');
}

$stmt = $pdo->prepare("SELECT id, first_name, last_name, status FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$u = $stmt->fetch();

if (!$u) {
    set_flash('error', 'User not found.');
    redirect(APP_URL . '/admin/users/index.php');
}

if ($u['status'] === $to) {
    set_flash('info', 'Account is already ' . $to . '.');
    redirect(APP_URL . '/admin/users/view.php?id=' . $id);
}

try {
    $pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$to, $id]);

    /* Notify the user */
    create_notification(
        $pdo,
        'user',
        $id,
        'Account status changed',
        "Your account has been set to " . ucfirst($to) . " by an administrator.",
        APP_URL . '/login.php'
    );

    /* Activity log */
    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('admin', ?, 'user_status_toggled', ?, ?)"
    )->execute([
        $adminId,
        "User #{$id} ({$u['first_name']} {$u['last_name']}) set to {$to}",
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    set_flash('success', 'Account ' . $to . ' successfully.');
} catch (Exception $e) {
    set_flash('error', 'Could not update account status.');
}

redirect(APP_URL . '/admin/users/view.php?id=' . $id);