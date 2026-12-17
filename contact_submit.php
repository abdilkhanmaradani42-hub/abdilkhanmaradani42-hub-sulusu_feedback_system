<?php
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/contact.php');
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/contact.php');
}

$name    = clean($_POST['name'] ?? '');
$email   = clean($_POST['email'] ?? '');
$subject = clean($_POST['subject'] ?? '');
$message = trim((string)($_POST['message'] ?? ''));

$errors = [];
if ($name === '' || mb_strlen($name) < 2)      $errors[] = 'Please enter your name.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';
if ($subject === '' || mb_strlen($subject) < 3) $errors[] = 'Subject is required.';
if ($message === '' || mb_strlen($message) < 10) $errors[] = 'Message must be at least 10 characters.';

if (!empty($errors)) {
    $_SESSION['contact_old'] = compact('name','email','subject','message');
    set_flash('error', implode(' ', $errors));
    redirect(APP_URL . '/contact.php');
}

try {
    $stmt = $pdo->prepare(
        "INSERT INTO contact_messages (name, email, subject, message, ip_address)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$name, $email, $subject, $message, client_ip()]);

    /* Notify admins */
    $adminIds = $pdo->query("SELECT id FROM admins WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
    if ($adminIds) {
        $nStmt = $pdo->prepare(
            "INSERT INTO notifications (recipient_type, recipient_id, title, message, link)
             VALUES ('admin', ?, ?, ?, ?)"
        );
        $nTitle = 'New contact message';
        $nMsg   = "{$name} ({$email}): " . mb_strimwidth($subject, 0, 80, '…');
        $nLink  = APP_URL . '/admin/contact/index.php';
        foreach ($adminIds as $aid) {
            $nStmt->execute([(int)$aid, $nTitle, $nMsg, $nLink]);
        }
    }

    /* Log */
    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('system', NULL, 'contact_message_received', ?, ?)"
    )->execute(["From {$email}: {$subject}", client_ip()]);

    set_flash('success', 'Thank you! Your message has been sent.');
} catch (Exception $e) {
    set_flash('error', 'Could not send your message. Please try again.');
}

redirect(APP_URL . '/contact.php');