<?php
/**
 * user/complaints/reply.php — Handle user reply
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/user/complaints/index.php');
}

$u      = current_user();
$userId = (int) $u['id'];

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/user/complaints/index.php');
}

$complaintId = (int) ($_POST['complaint_id'] ?? 0);
$message     = trim((string) ($_POST['message'] ?? ''));

if ($complaintId <= 0) {
    set_flash('error', 'Invalid complaint.');
    redirect(APP_URL . '/user/complaints/index.php');
}
if ($message === '' || mb_strlen($message) < 2) {
    set_flash('error', 'Reply message is too short.');
    redirect(APP_URL . '/user/complaints/view.php?id=' . $complaintId);
}
if (mb_strlen($message) > 3000) {
    set_flash('error', 'Reply message is too long (max 3000 characters).');
    redirect(APP_URL . '/user/complaints/view.php?id=' . $complaintId);
}

/* ---------- Verify ownership & status ---------- */
$stmt = $pdo->prepare(
    "SELECT id, reference_no, status, title
     FROM complaints WHERE id = ? AND user_id = ? LIMIT 1"
);
$stmt->execute([$complaintId, $userId]);
$c = $stmt->fetch();

if (!$c) {
    set_flash('error', 'Complaint not found.');
    redirect(APP_URL . '/user/complaints/index.php');
}

if (in_array($c['status'], ['rejected','closed'], true)) {
    set_flash('error', 'This complaint can no longer receive replies.');
    redirect(APP_URL . '/user/complaints/view.php?id=' . $complaintId);
}

/* ---------- Insert reply + notify admins ---------- */
try {
    $pdo->beginTransaction();

    $ins = $pdo->prepare(
        "INSERT INTO complaint_responses (complaint_id, sender_type, sender_id, message)
         VALUES (?, 'user', ?, ?)"
    );
    $ins->execute([$complaintId, $userId, $message]);

    // Notify all active admins
    $adminIds = $pdo->query("SELECT id FROM admins WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
    $notifStmt = $pdo->prepare(
        "INSERT INTO notifications (recipient_type, recipient_id, title, message, link)
         VALUES ('admin', ?, ?, ?, ?)"
    );
    $notifTitle = 'New reply on complaint';
    $notifMsg   = "{$c['reference_no']} — {$u['name']} replied.";
    $notifLink  = APP_URL . '/admin/complaints/view.php?id=' . $complaintId;
    foreach ($adminIds as $aid) {
        $notifStmt->execute([(int)$aid, $notifTitle, $notifMsg, $notifLink]);
    }

    $pdo->commit();

    set_flash('success', 'Your reply was sent.');
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('error', 'Could not send reply. Please try again.');
}

redirect(APP_URL . '/user/complaints/view.php?id=' . $complaintId);