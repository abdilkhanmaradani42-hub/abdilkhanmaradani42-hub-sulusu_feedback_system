<?php
/**
 * admin/announcements/toggle_publish.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$adminId = (int) current_admin()['id'];

$id = (int) ($_GET['id'] ?? 0);
$to = (int) ($_GET['to'] ?? 0);
$to = $to === 1 ? 1 : 0;

if ($id <= 0) {
    set_flash('error', 'Invalid announcement.');
    redirect(APP_URL . '/admin/announcements/index.php');
}

$stmt = $pdo->prepare("SELECT id, title, is_published FROM announcements WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$a = $stmt->fetch();

if (!$a) {
    set_flash('error', 'Announcement not found.');
    redirect(APP_URL . '/admin/announcements/index.php');
}

try {
    $pdo->beginTransaction();

    $pdo->prepare("UPDATE announcements SET is_published = ? WHERE id = ?")
        ->execute([$to, $id]);

    /* If newly published, notify all active users */
    if ($to === 1 && (int)$a['is_published'] === 0) {
        $userIds = $pdo->query("SELECT id FROM users WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($userIds)) {
            $notifStmt = $pdo->prepare(
                "INSERT INTO notifications (recipient_type, recipient_id, title, message, link)
                 VALUES ('user', ?, ?, ?, ?)"
            );
            $msg  = 'New announcement: ' . mb_strimwidth($a['title'], 0, 100, '…');
            $link = APP_URL . '/user/announcements.php';
            foreach ($userIds as $uid) {
                $notifStmt->execute([(int)$uid, 'New announcement published', $msg, $link]);
            }
        }
    }

    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('admin', ?, 'announcement_toggled', ?, ?)"
    )->execute([
        $adminId,
        "Announcement #{$id} ({$a['title']}) set to " . ($to ? 'published' : 'unpublished'),
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    $pdo->commit();

    set_flash('success', 'Announcement ' . ($to ? 'published' : 'unpublished') . ' successfully.');
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('error', 'Could not update announcement status.');
}

redirect(APP_URL . '/admin/announcements/index.php');