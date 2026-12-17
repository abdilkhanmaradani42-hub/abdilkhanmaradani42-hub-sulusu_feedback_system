<?php
/**
 * user/complaints/rate.php — Save user rating for a resolved complaint
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/user/complaints/index.php');
}

$u      = current_user();
$userId = (int) $u['id'];

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired.');
    redirect(APP_URL . '/user/complaints/index.php');
}

$complaintId = (int) ($_POST['complaint_id'] ?? 0);
$rating      = (int) ($_POST['rating'] ?? 0);
$comment     = trim((string) ($_POST['comment'] ?? ''));

if ($complaintId <= 0 || $rating < 1 || $rating > 5) {
    set_flash('error', 'Invalid rating submission.');
    redirect(APP_URL . '/user/complaints/index.php');
}
if (mb_strlen($comment) > 1000) {
    $comment = mb_substr($comment, 0, 1000);
}

// Verify ownership & status
$stmt = $pdo->prepare(
    "SELECT id, status FROM complaints WHERE id = ? AND user_id = ? LIMIT 1"
);
$stmt->execute([$complaintId, $userId]);
$c = $stmt->fetch();

if (!$c || $c['status'] !== 'resolved') {
    set_flash('error', 'Only resolved complaints can be rated.');
    redirect(APP_URL . '/user/complaints/index.php');
}

// Prevent duplicate rating
$chk = $pdo->prepare("SELECT id FROM ratings WHERE complaint_id = ? LIMIT 1");
$chk->execute([$complaintId]);
if ($chk->fetch()) {
    set_flash('error', 'You have already rated this complaint.');
    redirect(APP_URL . '/user/complaints/view.php?id=' . $complaintId);
}

try {
    $ins = $pdo->prepare(
        "INSERT INTO ratings (complaint_id, user_id, rating, comment)
         VALUES (?, ?, ?, ?)"
    );
    $ins->execute([
        $complaintId,
        $userId,
        $rating,
        $comment !== '' ? $comment : null,
    ]);
    set_flash('success', 'Thank you for rating this resolution.');
} catch (Exception $e) {
    set_flash('error', 'Could not save your rating. Please try again.');
}

redirect(APP_URL . '/user/complaints/view.php?id=' . $complaintId);