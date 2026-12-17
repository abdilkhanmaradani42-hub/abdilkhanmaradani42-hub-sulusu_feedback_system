<?php
/**
 * admin/inquiries/update.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/admin/inquiries/index.php');
}

$adminId = (int) current_admin()['id'];

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/admin/inquiries/index.php');
}

$id     = (int) ($_POST['id'] ?? 0);
$status = clean($_POST['status'] ?? '');

if ($id <= 0 || !in_array($status, ['new','answered','closed'], true)) {
    set_flash('error', 'Invalid request.');
    redirect(APP_URL . '/admin/inquiries/index.php');
}

$stmt = $pdo->prepare("SELECT id, user_id, status, subject FROM inquiries WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$i = $stmt->fetch();

if (!$i) {
    set_flash('error', 'Inquiry not found.');
    redirect(APP_URL . '/admin/inquiries/index.php');
}

if ($i['status'] === $status) {
    set_flash('info', 'No change made.');
    redirect(APP_URL . '/admin/inquiries/view.php?id=' . $id);
}

try {
    $pdo->prepare("UPDATE inquiries SET status = ? WHERE id = ?")->execute([$status, $id]);

    /* Notify user of status change */
    $labels = ['new' => 'New', 'answered' => 'Answered', 'closed' => 'Closed'];
    create_notification(
        $pdo,
        'user',
        (int) $i['user_id'],
        'Inquiry status updated',
        "Your inquiry \"" . mb_strimwidth($i['subject'], 0, 80, '…') . "\" is now marked as {$labels[$status]}.",
        APP_URL . '/user/inquiries/view.php?id=' . $id
    );

    /* Activity log */
    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('admin', ?, 'inquiry_status_updated', ?, ?)"
    )->execute([
        $adminId,
        "Inquiry #{$id} status: {$i['status']} → {$status}",
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    set_flash('success', 'Inquiry status updated to "' . $labels[$status] . '".');
} catch (Exception $e) {
    set_flash('error', 'Could not update status.');
}

redirect(APP_URL . '/admin/inquiries/view.php?id=' . $id);