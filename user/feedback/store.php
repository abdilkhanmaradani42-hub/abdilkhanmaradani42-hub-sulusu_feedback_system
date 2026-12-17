<?php
/**
 * user/feedback/store.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/user/feedback/submit.php');
}

$u      = current_user();
$userId = (int) $u['id'];

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/user/feedback/submit.php');
}

$category = clean($_POST['category'] ?? '');
$subject  = clean($_POST['subject']  ?? '');
$message  = trim((string) ($_POST['message'] ?? ''));
$rating   = (int) ($_POST['rating'] ?? 0);

$allowedCategories = [
    'General Feedback','Suggestion','Recommendation','Positive Feedback',
    'Service Evaluation','Teaching Quality','Facility Evaluation',
    'System Improvement','Other',
];

$errors = [];

if ($category === '' || !in_array($category, $allowedCategories, true)) {
    $errors[] = 'Please select a valid feedback type.';
}
if ($subject === '' || mb_strlen($subject) < 4) {
    $errors[] = 'Subject must be at least 4 characters.';
}
if (mb_strlen($subject) > 255) {
    $errors[] = 'Subject is too long.';
}
if ($message === '' || mb_strlen($message) < 10) {
    $errors[] = 'Message must be at least 10 characters.';
}
if (mb_strlen($message) > 3000) {
    $errors[] = 'Message is too long (max 3000 characters).';
}
if ($rating < 0 || $rating > 5) {
    $rating = 0;
}

if (!empty($errors)) {
    $_SESSION['feedback_errors'] = $errors;
    $_SESSION['feedback_old']    = [
        'category' => $category,
        'subject'  => $subject,
        'message'  => $message,
        'rating'   => $rating,
    ];
    redirect(APP_URL . '/user/feedback/submit.php');
}

try {
    $pdo->beginTransaction();

    $ratingVal = $rating > 0 ? $rating : null;

    $ins = $pdo->prepare(
        "INSERT INTO feedback (user_id, category, subject, message, rating, status)
         VALUES (?, ?, ?, ?, ?, 'new')"
    );
    $ins->execute([$userId, $category, $subject, $message, $ratingVal]);
    $feedbackId = (int) $pdo->lastInsertId();

    /* Notify all active admins */
    $adminIds = $pdo->query("SELECT id FROM admins WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
    if (!empty($adminIds)) {
        $notifStmt = $pdo->prepare(
            "INSERT INTO notifications (recipient_type, recipient_id, title, message, link)
             VALUES ('admin', ?, ?, ?, ?)"
        );
        $title = 'New feedback submitted';
        $msg   = "{$category}: " . mb_strimwidth($subject, 0, 100, '…');
        $link  = APP_URL . '/admin/feedback/view.php?id=' . $feedbackId;
        foreach ($adminIds as $aid) {
            $notifStmt->execute([(int)$aid, $title, $msg, $link]);
        }
    }

    /* Confirm to the user */
    create_notification(
        $pdo,
        'user',
        $userId,
        'Feedback received',
        'Thank you for sharing your feedback — we appreciate your input.',
        APP_URL . '/user/feedback/view.php?id=' . $feedbackId
    );

    /* Activity log */
    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('user', ?, 'feedback_submitted', ?, ?)"
    )->execute([
        $userId,
        "Submitted feedback #{$feedbackId}: {$subject}",
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    $pdo->commit();

    set_flash('success', 'Feedback submitted successfully. Thank you!');
    redirect(APP_URL . '/user/feedback/index.php');
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('error', 'Could not submit feedback. Please try again.');
    redirect(APP_URL . '/user/feedback/submit.php');
}