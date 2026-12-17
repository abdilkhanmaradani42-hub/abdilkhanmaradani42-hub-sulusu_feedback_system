<?php
/**
 * admin/feedback/update.php — Change feedback status
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/admin/feedback/index.php');
}

$adminId = (int) current_admin()['id'];

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/admin/feedback/index.php');
}

$id     = (int) ($_POST['id'] ?? 0);
$status = clean($_POST['status'] ?? '');

if ($id <= 0 || !in_array($status, ['new','reviewed','archived'], true)) {
    set_flash('error', 'Invalid request.');
    redirect(APP_URL . '/admin/feedback/index.php');
}

$stmt = $pdo->prepare("SELECT id, status, subject FROM feedback WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$f = $stmt->fetch();

if (!$f) {
    set_flash('error', 'Feedback not found.');
    redirect(APP_URL . '/admin/feedback/index.php');
}

try {
    $pdo->prepare("UPDATE feedback SET status = ? WHERE id = ?")
        ->execute([$status, $id]);

    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('admin', ?, 'feedback_updated', ?, ?)"
    )->execute([
        $adminId,
        "Feedback #{$id} ({$f['subject']}) status: {$f['status']} → {$status}",
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    set_flash('success', 'Feedback status updated to "' . ucfirst($status) . '".');
} catch (Exception $e) {
    set_flash('error', 'Could not update feedback status.');
}

redirect(APP_URL . '/admin/feedback/view.php?id=' . $id);