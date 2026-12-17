<?php
/**
 * admin/announcements/save.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/admin/announcements/index.php');
}

$a       = current_admin();
$adminId = (int) $a['id'];

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/admin/announcements/index.php');
}

$id          = (int) ($_POST['id'] ?? 0);
$title       = clean($_POST['title'] ?? '');
$content     = trim((string) ($_POST['content'] ?? ''));
$isPublished = !empty($_POST['is_published']) ? 1 : 0;
$expiresRaw  = clean($_POST['expires_at'] ?? '');

$errors = [];

if ($title === '' || mb_strlen($title) < 4) {
    $errors[] = 'Title must be at least 4 characters.';
}
if (mb_strlen($title) > 255) {
    $errors[] = 'Title is too long.';
}
if ($content === '' || mb_strlen($content) < 20) {
    $errors[] = 'Content must be at least 20 characters.';
}
if (mb_strlen($content) > 5000) {
    $errors[] = 'Content is too long (max 5000 characters).';
}

/* Validate expiry */
$expiresAt = null;
if ($expiresRaw !== '') {
    $ts = strtotime($expiresRaw);
    if ($ts === false) {
        $errors[] = 'Invalid expiry date.';
    } else {
        $expiresAt = date('Y-m-d H:i:s', $ts);
    }
}

if (!empty($errors)) {
    $_SESSION['ann_errors'] = $errors;
    $_SESSION['ann_old']    = [
        'title'        => $title,
        'content'      => $content,
        'is_published' => $isPublished,
        'expires_at'   => $expiresRaw,
    ];
    if ($id > 0) {
        redirect(APP_URL . '/admin/announcements/edit.php?id=' . $id);
    } else {
        redirect(APP_URL . '/admin/announcements/create.php');
    }
}

try {
    $pdo->beginTransaction();

    if ($id > 0) {
        /* ---------- UPDATE ---------- */
        $stmt = $pdo->prepare("SELECT id, is_published FROM announcements WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $existing = $stmt->fetch();

        if (!$existing) {
            $pdo->rollBack();
            set_flash('error', 'Announcement not found.');
            redirect(APP_URL . '/admin/announcements/index.php');
        }

        $upd = $pdo->prepare(
            "UPDATE announcements
             SET title = ?, content = ?, is_published = ?, expires_at = ?
             WHERE id = ?"
        );
        $upd->execute([$title, $content, $isPublished, $expiresAt, $id]);

        /* If it was just published now (previously draft), notify users */
        $wasDraft = (int)$existing['is_published'] === 0;
        if ($wasDraft && $isPublished === 1) {
            notify_all_users($pdo, $title, $id);
        }

        $pdo->prepare(
            "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
             VALUES ('admin', ?, 'announcement_updated', ?, ?)"
        )->execute([
            $adminId,
            "Updated announcement #{$id}: {$title}",
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);

        set_flash('success', 'Announcement updated successfully.');
        redirect(APP_URL . '/admin/announcements/index.php');

    } else {
        /* ---------- INSERT ---------- */
        $ins = $pdo->prepare(
            "INSERT INTO announcements (admin_id, title, content, is_published, expires_at)
             VALUES (?, ?, ?, ?, ?)"
        );
        $ins->execute([$adminId, $title, $content, $isPublished, $expiresAt]);
        $newId = (int) $pdo->lastInsertId();

        if ($isPublished === 1) {
            notify_all_users($pdo, $title, $newId);
        }

        $pdo->prepare(
            "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
             VALUES ('admin', ?, 'announcement_created', ?, ?)"
        )->execute([
            $adminId,
            "Created announcement #{$newId}: {$title}" . ($isPublished ? ' (published)' : ' (draft)'),
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);

        $pdo->commit();
        set_flash('success', $isPublished ? 'Announcement published successfully.' : 'Announcement saved as draft.');
        redirect(APP_URL . '/admin/announcements/index.php');
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('error', 'Could not save announcement. Please try again.');
    redirect(APP_URL . '/admin/announcements/index.php');
}

/**
 * Helper: send a notification to every active user.
 */
function notify_all_users(PDO $pdo, string $title, int $announcementId) {
    $userIds = $pdo->query("SELECT id FROM users WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
    if (empty($userIds)) return;

    $stmt = $pdo->prepare(
        "INSERT INTO notifications (recipient_type, recipient_id, title, message, link)
         VALUES ('user', ?, ?, ?, ?)"
    );
    $msg  = 'New announcement: ' . mb_strimwidth($title, 0, 100, '…');
    $link = APP_URL . '/user/announcements.php';
    foreach ($userIds as $uid) {
        $stmt->execute([(int)$uid, 'New announcement published', $msg, $link]);
    }
}