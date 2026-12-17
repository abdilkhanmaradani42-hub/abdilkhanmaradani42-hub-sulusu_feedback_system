<?php
/**
 * admin/settings/save.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$a = current_admin();
if ($a['role'] !== 'super_admin') {
    set_flash('error', 'Only super administrators can change settings.');
    redirect(APP_URL . '/admin/settings/index.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/admin/settings/index.php');
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/admin/settings/index.php');
}

$adminId = (int) $a['id'];

/* Collect & validate */
$siteName    = clean($_POST['site_name'] ?? '');
$tagline     = clean($_POST['site_tagline'] ?? '');
$contactMail = clean($_POST['contact_email'] ?? '');
$perPage     = (int) ($_POST['items_per_page'] ?? 10);
$maintMsg    = trim((string) ($_POST['maintenance_msg'] ?? ''));

$errors = [];
if ($siteName === '' || mb_strlen($siteName) < 3) $errors[] = 'Site name is required.';
if ($contactMail !== '' && !filter_var($contactMail, FILTER_VALIDATE_EMAIL)) $errors[] = 'Contact email is invalid.';
if (!in_array($perPage, [10,15,20,25,50], true)) $perPage = 10;
if (mb_strlen($maintMsg) > 500) $maintMsg = mb_substr($maintMsg, 0, 500);

if (!empty($errors)) {
    set_flash('error', implode(' ', $errors));
    redirect(APP_URL . '/admin/settings/index.php');
}

$newSettings = [
    'site_name'       => $siteName,
    'site_tagline'    => $tagline,
    'contact_email'   => $contactMail,
    'items_per_page'  => (string)$perPage,
    'maintenance_msg' => $maintMsg,
];

try {
    $pdo->beginTransaction();

    $upsert = $pdo->prepare(
        "INSERT INTO system_settings (setting_key, setting_value)
         VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    );
    foreach ($newSettings as $key => $val) {
        $upsert->execute([$key, $val]);
    }

    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('admin', ?, 'settings_updated', ?, ?)"
    )->execute([
        $adminId,
        'Updated system settings: ' . implode(', ', array_keys($newSettings)),
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    $pdo->commit();

    set_flash('success', 'System settings updated successfully.');
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('error', 'Could not save settings. Please try again.');
}

redirect(APP_URL . '/admin/settings/index.php');