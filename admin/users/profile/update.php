<?php
/**
 * user/profile/update.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/upload_helper.php';
require_user_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/user/profile/index.php');
}

$u      = current_user();
$userId = (int) $u['id'];

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/user/profile/index.php');
}

$action = clean($_POST['action'] ?? '');

/* ============================================================
   AVATAR UPLOAD
   ============================================================ */
if ($action === 'avatar') {
    if (empty($_FILES['avatar']['name'])) {
        set_flash('error', 'Please choose an image file first.');
        redirect(APP_URL . '/user/profile/index.php');
    }

    $res = handle_upload(
        $_FILES['avatar'],
        __DIR__ . '/../../uploads/profiles',
        ['jpg','jpeg','png'],
        ['image/jpeg','image/png'],
        2 * 1024 * 1024
    );

    if (!$res['success']) {
        set_flash('error', 'Avatar upload failed: ' . $res['error']);
        redirect(APP_URL . '/user/profile/index.php');
    }

    try {
        /* Delete old avatar if exists */
        $old = $pdo->prepare("SELECT profile_picture FROM users WHERE id = ?");
        $old->execute([$userId]);
        $oldAvatar = $old->fetchColumn();

        if ($oldAvatar) {
            $oldPath = __DIR__ . '/../../uploads/profiles/' . $oldAvatar;
            if (is_file($oldPath)) @unlink($oldPath);
        }

        $pdo->prepare("UPDATE users SET profile_picture = ? WHERE id = ?")
            ->execute([$res['filename'], $userId]);

        /* Refresh session avatar */
        $_SESSION['user']['avatar'] = $res['filename'];

        $pdo->prepare(
            "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
             VALUES ('user', ?, 'profile_avatar_updated', ?, ?)"
        )->execute([$userId, 'Updated profile picture', $_SERVER['REMOTE_ADDR'] ?? null]);

        set_flash('success', 'Profile picture updated.');
    } catch (Exception $e) {
        set_flash('error', 'Could not update profile picture.');
    }

    redirect(APP_URL . '/user/profile/index.php');
}

/* ============================================================
   PROFILE INFO UPDATE
   ============================================================ */
if ($action === 'profile') {
    $firstName = clean($_POST['first_name'] ?? '');
    $middleName= clean($_POST['middle_name'] ?? '');
    $lastName  = clean($_POST['last_name'] ?? '');
    $gender    = clean($_POST['gender'] ?? '');
    $college   = clean($_POST['college'] ?? '');
    $contact   = clean($_POST['contact_number'] ?? '');

    $errors = [];
    if ($firstName === '' || mb_strlen($firstName) < 2)   $errors[] = 'First name is required.';
    if ($lastName === ''  || mb_strlen($lastName)  < 2)   $errors[] = 'Last name is required.';
    if ($gender !== '' && !in_array($gender, ['male','female','other'], true))
        $errors[] = 'Invalid gender.';
    if ($contact !== '' && !preg_match('/^[0-9+\-\s()]{7,30}$/', $contact))
        $errors[] = 'Invalid contact number.';

    if (!empty($errors)) {
        set_flash('error', implode(' ', $errors));
        redirect(APP_URL . '/user/profile/index.php');
    }

    try {
        $pdo->prepare(
            "UPDATE users
             SET first_name = ?, middle_name = ?, last_name = ?, gender = ?,
                 college = ?, contact_number = ?
             WHERE id = ?"
        )->execute([
            $firstName,
            $middleName !== '' ? $middleName : null,
            $lastName,
            $gender !== '' ? $gender : null,
            $college !== '' ? $college : null,
            $contact !== '' ? $contact : null,
            $userId,
        ]);

        /* Refresh session name */
        $_SESSION['user']['first_name'] = $firstName;
        $_SESSION['user']['last_name']  = $lastName;
        $_SESSION['user']['name']       = trim($firstName . ' ' . $lastName);
        $_SESSION['user']['college']    = $college;

        $pdo->prepare(
            "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
             VALUES ('user', ?, 'profile_updated', ?, ?)"
        )->execute([$userId, 'Updated personal information', $_SERVER['REMOTE_ADDR'] ?? null]);

        set_flash('success', 'Profile updated successfully.');
    } catch (Exception $e) {
        set_flash('error', 'Could not update profile.');
    }

    redirect(APP_URL . '/user/profile/index.php');
}

set_flash('error', 'Invalid request.');
redirect(APP_URL . '/user/profile/index.php');