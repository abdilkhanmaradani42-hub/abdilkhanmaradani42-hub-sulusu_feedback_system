<?php
/**
 * admin/complaints/respond.php — Admin reply
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/admin/complaints/index.php');
}

$admin   = current_admin();
$adminId = (int) $admin['id'];

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/admin/complaints/index.php');
}

$complaintId = (int) ($_POST['complaint_id'] ?? 0);
$message     = trim((string) ($_POST['message'] ?? ''));

if ($complaintId <= 0) {
    set_flash('error', 'Invalid complaint.');
    redirect(APP_URL . '/admin/complaints/index.php');
}
if ($message === '' || mb_strlen($message) < 2) {
    set_flash('error', 'Response message is too short.');
    redirect(APP_URL . '/admin/complaints/view.php?id=' . $complaintId);
}
if (mb_strlen($message) > 3000) {
    set_flash('error', 'Response message is too long (max 3000 characters).');
    redirect(APP_URL . '/admin/complaints/view.php?id=' . $complaintId);
}

/* ---------- Verify complaint exists ---------- */
$stmt = $pdo->prepare(
    "SELECT id, reference_no, user_id, status FROM complaints WHERE id = ? LIMIT 1"
);
$stmt->execute([$complaintId]);
$c = $stmt->fetch();

if (!$c) {
    set_flash('error', 'Complaint not found.');
    redirect(APP_URL . '/admin/complaints/index.php');
}

try {
    $pdo->beginTransaction();

    /* 1. Insert response */
    $ins = $pdo->prepare(
        "INSERT INTO complaint_responses (complaint_id, sender_type, sender_id, message)
         VALUES (?, 'admin', ?, ?)"
    );
    $ins->execute([$complaintId, $adminId, $message]);

    /* 2. Notify user */
    create_notification(
        $pdo,
        'user',
        (int) $c['user_id'],
        'New response on your complaint',
        "Admin replied on {$c['reference_no']}: " . mb_strimwidth($message, 0, 120, '…'),
        APP_URL . '/user/complaints/view.php?id=' . $complaintId
    );

    /* 3. Optionally auto-advance status from 'submitted' → 'under_review' */
    if ($c['status'] === 'submitted') {
        $pdo->prepare("UPDATE complaints SET status = 'under_review' WHERE id = ?")
            ->execute([$complaintId]);

        $pdo->prepare(
            "INSERT INTO complaint_status_history
                (complaint_id, old_status, new_status, changed_by, changer_type, remarks)
             VALUES (?, 'submitted', 'under_review', ?, 'admin', 'Auto-advanced upon first admin response.')"
        )->execute([$complaintId, $adminId]);
    }

    /* 4. Activity log */
    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('admin', ?, 'complaint_responded', ?, ?)"
    )->execute([
        $adminId,
        "Replied to complaint {$c['reference_no']}",
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    $pdo->commit();

    set_flash('success', 'Response sent successfully.');
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('error', 'Could not send response. Please try again.');
}

redirect(APP_URL . '/admin/complaints/view.php?id=' . $complaintId);