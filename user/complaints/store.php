<?php
/**
 * user/complaints/store.php
 * Process complaint submission.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/upload_helper.php';
require_user_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/user/complaints/submit.php');
}

$u = current_user();
$userId = (int) $u['id'];

/* ---------- CSRF ---------- */
if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/user/complaints/submit.php');
}

/* ---------- Collect & sanitize ---------- */
$title        = clean($_POST['title'] ?? '');
$categoryId   = (int) ($_POST['category_id'] ?? 0);
$departmentId = (int) ($_POST['department_id'] ?? 0);
$description  = trim((string) ($_POST['description'] ?? ''));
$priority     = clean($_POST['priority'] ?? 'normal');

$errors = [];

/* ---------- Validate ---------- */
if ($title === '' || mb_strlen($title) < 5) {
    $errors[] = 'Complaint title must be at least 5 characters.';
}
if (mb_strlen($title) > 255) {
    $errors[] = 'Complaint title is too long.';
}
if ($categoryId <= 0) {
    $errors[] = 'Please select a complaint category.';
}
if ($departmentId <= 0) {
    $errors[] = 'Please select the concerned department.';
}
if ($description === '' || mb_strlen($description) < 20) {
    $errors[] = 'Complaint description must be at least 20 characters.';
}
if (mb_strlen($description) > 5000) {
    $errors[] = 'Complaint description is too long.';
}
if (!in_array($priority, ['low','normal','high','urgent'], true)) {
    $priority = 'normal';
}

/* ---------- Verify category & department exist and are active ---------- */
if (empty($errors)) {
    $chk = $pdo->prepare("SELECT id FROM complaint_categories WHERE id = ? AND is_active = 1");
    $chk->execute([$categoryId]);
    if (!$chk->fetch()) {
        $errors[] = 'The selected category is invalid or inactive.';
    }

    $chk = $pdo->prepare("SELECT id FROM departments WHERE id = ? AND is_active = 1");
    $chk->execute([$departmentId]);
    if (!$chk->fetch()) {
        $errors[] = 'The selected department is invalid or inactive.';
    }
}

/* ---------- Attachment pre-validation ---------- */
$attachmentResult = null;
if (empty($errors) && !empty($_FILES['attachment']['name'])) {
    $preErr = validate_attachment_or_null($_FILES['attachment'], 5 * 1024 * 1024);
    if ($preErr) {
        $errors[] = $preErr;
    }
}

/* ---------- On error, preserve input and bounce back ---------- */
if (!empty($errors)) {
    $_SESSION['complaint_errors'] = $errors;
    $_SESSION['complaint_old']    = [
        'title'         => $title,
        'category_id'   => $categoryId,
        'department_id' => $departmentId,
        'description'   => $description,
        'priority'      => $priority,
    ];
    redirect(APP_URL . '/user/complaints/submit.php');
}

/* ---------- Handle attachment ---------- */
$uploadDir = __DIR__ . '/../../uploads/complaints';
if (!empty($_FILES['attachment']['name'])) {
    $attachmentResult = handle_upload(
        $_FILES['attachment'],
        $uploadDir,
        ['jpg','jpeg','png','pdf'],
        ['image/jpeg','image/png','application/pdf'],
        5 * 1024 * 1024
    );
    if (!$attachmentResult['success']) {
        $_SESSION['complaint_errors'] = [$attachmentResult['error']];
        $_SESSION['complaint_old']    = [
            'title'         => $title,
            'category_id'   => $categoryId,
            'department_id' => $departmentId,
            'description'   => $description,
            'priority'      => $priority,
        ];
        redirect(APP_URL . '/user/complaints/submit.php');
    }
}

/* ---------- Insert (transaction) ---------- */
try {
    $pdo->beginTransaction();

    // 1. Generate reference number
    $referenceNo = generate_complaint_reference($pdo);

    // 2. Insert complaint
    $insert = $pdo->prepare(
        "INSERT INTO complaints
            (reference_no, user_id, category_id, department_id, title, description, priority, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'submitted')"
    );
    $insert->execute([
        $referenceNo,
        $userId,
        $categoryId,
        $departmentId,
        $title,
        $description,
        $priority,
    ]);
    $complaintId = (int) $pdo->lastInsertId();

    // 3. Attachment row
    if ($attachmentResult && $attachmentResult['success']) {
        $att = $pdo->prepare(
            "INSERT INTO complaint_attachments
                (complaint_id, file_name, original_name, file_type, file_size)
             VALUES (?, ?, ?, ?, ?)"
        );
        $att->execute([
            $complaintId,
            $attachmentResult['filename'],
            $attachmentResult['original'],
            $attachmentResult['mime'],
            $attachmentResult['size'],
        ]);
    }

    // 4. Status history
    $hist = $pdo->prepare(
        "INSERT INTO complaint_status_history
            (complaint_id, old_status, new_status, changed_by, changer_type, remarks)
         VALUES (?, NULL, 'submitted', ?, 'user', 'Complaint submitted by user.')"
    );
    $hist->execute([$complaintId, $userId]);

    // 5. Notify all active admins
    $adminIds = $pdo->query("SELECT id FROM admins WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
    $notifTitle = 'New complaint submitted';
    $notifMsg   = "Reference {$referenceNo} — {$title}";
    $notifLink  = APP_URL . '/admin/complaints/view.php?id=' . $complaintId;

    $notifStmt = $pdo->prepare(
        "INSERT INTO notifications
            (recipient_type, recipient_id, title, message, link)
         VALUES ('admin', ?, ?, ?, ?)"
    );
    foreach ($adminIds as $aid) {
        $notifStmt->execute([(int)$aid, $notifTitle, $notifMsg, $notifLink]);
    }

    // 6. Notify the submitting user (confirmation)
    create_notification(
        $pdo,
        'user',
        $userId,
        'Complaint submitted successfully',
        "Your complaint {$referenceNo} has been received and is awaiting review.",
        APP_URL . '/user/complaints/view.php?id=' . $complaintId
    );

    // 7. Activity log
    $log = $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('user', ?, 'complaint_submitted', ?, ?)"
    );
    $log->execute([
        $userId,
        "Submitted complaint {$referenceNo}",
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    $pdo->commit();

    set_flash('success', "Complaint submitted! Reference No: {$referenceNo}");
    redirect(APP_URL . '/user/complaints/success.php?id=' . $complaintId);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Clean up uploaded file if it wasn't recorded
    if ($attachmentResult && $attachmentResult['success']) {
        $orphan = $uploadDir . '/' . $attachmentResult['filename'];
        if (is_file($orphan)) @unlink($orphan);
    }
    $_SESSION['complaint_errors'] = ['Submission failed: ' . $e->getMessage()];
    redirect(APP_URL . '/user/complaints/submit.php');
}