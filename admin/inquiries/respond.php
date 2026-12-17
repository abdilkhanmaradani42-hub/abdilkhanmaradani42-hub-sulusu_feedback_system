<?php
/**
 * admin/inquiries/respond.php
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

$inquiryId = (int) ($_POST['inquiry_id'] ?? 0);
$message   = trim((string) ($_POST['message'] ?? ''));

if ($inquiryId <= 0) {
    set_flash('error', 'Invalid inquiry.');
    redirect(APP_URL . '/admin/inquiries/index.php');
}
if ($message === '' || mb_strlen($message) < 2) {
    set_flash('error', 'Response message is too short.');
    redirect(APP_URL . '/admin/inquiries/view.php?id=' . $inquiryId);
}
if (mb_strlen($message) > 3000) {
    set_flash('error', 'Response message is too long (max 3000 characters).');
    redirect(APP_URL . '/admin/inquiries/view.php?id=' . $inquiryId);
}

$stmt = $pdo->prepare(
    "SELECT id, user_id, status, subject FROM inquiries WHERE id = ? LIMIT 1"
);
$stmt->execute([$inquiryId]);
$i = $stmt->fetch();

if (!$i) {
    set_flash('error', 'Inquiry not found.');
    redirect(APP_URL . '/admin/inquiries/index.php');
}
if ($i['status'] === 'closed') {
    set_flash('error', 'This inquiry is closed. Reopen it before responding.');
    redirect(APP_URL . '/admin/inquiries/view.php?id=' . $inquiryId);
}

try {
    $pdo->beginTransaction();

    /* 1. Insert response */
    $ins = $pdo->prepare(
        "INSERT INTO inquiry_responses (inquiry_id, admin_id, message)
         VALUES (?, ?, ?)"
    );
    $ins->execute([$inquiryId, $adminId, $message]);

    /* 2. Auto-advance status if still 'new' */
    if ($i['status'] === 'new') {
        $pdo->prepare("UPDATE inquiries SET status = 'answered' WHERE id = ?")
            ->execute([$inquiryId]);
    }

    /* 3. Notify user */
    create_notification(
        $pdo,
        'user',
        (int) $i['user_id'],
        'Your inquiry has been answered',
        "Response to: " . mb_strimwidth($i['subject'], 0, 100, '…'),
        APP_URL . '/user/inquiries/view.php?id=' . $inquiryId
    );

    /* 4. Activity log */
    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('admin', ?, 'inquiry_responded', ?, ?)"
    )->execute([
        $adminId,
        "Responded to inquiry #{$inquiryId}",
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    $pdo->commit();

    set_flash('success', 'Response sent successfully.');
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('error', 'Could not send response. Please try again.');
}

redirect(APP_URL . '/admin/inquiries/view.php?id=' . $inquiryId);