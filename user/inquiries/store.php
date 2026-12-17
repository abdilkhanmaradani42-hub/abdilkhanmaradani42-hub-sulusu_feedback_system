<?php
/**
 * user/inquiries/store.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/user/inquiries/submit.php');
}

$u      = current_user();
$userId = (int) $u['id'];

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/user/inquiries/submit.php');
}

$category = clean($_POST['category'] ?? '');
$subject  = clean($_POST['subject']  ?? '');
$message  = trim((string) ($_POST['message'] ?? ''));

$allowedCategories = [
    'General Inquiry','Admission & Enrollment','Academic Records','Tuition & Payment',
    'Scholarships','Student Services','Faculty Concerns','Library','Laboratory',
    'ICT / System Access','Graduation','Document Request','Other',
];

$errors = [];
if ($category === '' || !in_array($category, $allowedCategories, true)) {
    $errors[] = 'Please select a valid inquiry category.';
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
    $errors[] = 'Message is too long.';
}

if (!empty($errors)) {
    $_SESSION['inquiry_errors'] = $errors;
    $_SESSION['inquiry_old']    = compact('category','subject','message');
    redirect(APP_URL . '/user/inquiries/submit.php');
}

try {
    $pdo->beginTransaction();

    $ins = $pdo->prepare(
        "INSERT INTO inquiries (user_id, category, subject, message, status)
         VALUES (?, ?, ?, ?, 'new')"
    );
    $ins->execute([$userId, $category, $subject, $message]);
    $inquiryId = (int) $pdo->lastInsertId();

    /* Notify admins */
    $adminIds = $pdo->query("SELECT id FROM admins WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
    if (!empty($adminIds)) {
        $notifStmt = $pdo->prepare(
            "INSERT INTO notifications (recipient_type, recipient_id, title, message, link)
             VALUES ('admin', ?, ?, ?, ?)"
        );
        $title = 'New inquiry submitted';
        $msg   = "{$category}: " . mb_strimwidth($subject, 0, 100, '…');
        $link  = APP_URL . '/admin/inquiries/view.php?id=' . $inquiryId;
        foreach ($adminIds as $aid) {
            $notifStmt->execute([(int)$aid, $title, $msg, $link]);
        }
    }

    /* Confirm to user */
    create_notification(
        $pdo,
        'user',
        $userId,
        'Inquiry received',
        'Your inquiry has been received. An authorized personnel will respond soon.',
        APP_URL . '/user/inquiries/view.php?id=' . $inquiryId
    );

    /* Activity log */
    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('user', ?, 'inquiry_submitted', ?, ?)"
    )->execute([
        $userId,
        "Submitted inquiry #{$inquiryId}: {$subject}",
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    $pdo->commit();

    set_flash('success', 'Inquiry submitted successfully. Reference: INQ-' . str_pad((string)$inquiryId, 5, '0', STR_PAD_LEFT));
    redirect(APP_URL . '/user/inquiries/view.php?id=' . $inquiryId);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('error', 'Could not submit inquiry. Please try again.');
    redirect(APP_URL . '/user/inquiries/submit.php');
}