<?php
/**
 * admin/settings/admin_save.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$me = current_admin();
if ($me['role'] !== 'super_admin') {
    set_flash('error', 'Access denied.');
    redirect(APP_URL . '/admin/settings/index.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/admin/settings/admins.php');
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired.');
    redirect(APP_URL . '/admin/settings/admins.php');
}

$id          = (int) ($_POST['id'] ?? 0);
$adminCode   = clean($_POST['admin_code'] ?? '');
$role        = clean($_POST['role'] ?? 'staff');
$status      = clean($_POST['status'] ?? 'active');
$firstName   = clean($_POST['first_name'] ?? '');
$middleName  = clean($_POST['middle_name'] ?? '');
$lastName    = clean($_POST['last_name'] ?? '');
$email       = clean($_POST['email'] ?? '');
$contact     = clean($_POST['contact_number'] ?? '');
$password    = $_POST['password'] ?? '';
$passwordCon = $_POST['password_confirm'] ?? '';

$errors = [];
if (!in_array($role, ['super_admin','admin','staff'], true)) $errors[] = 'Invalid role.';
if (!in_array($status, ['active','inactive'], true)) $errors[] = 'Invalid status.';
if ($firstName === '') $errors[] = 'First name is required.';
if ($lastName === '')  $errors[] = 'Last name is required.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
if ($contact !== '' && !preg_match('/^[0-9+\-\s()]{7,30}$/', $contact))
    $errors[] = 'Invalid contact number.';

if ($password !== '' || $passwordCon !== '') {
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password))
        $errors[] = 'Password must include letters and numbers.';
    if ($password !== $passwordCon) $errors[] = 'Passwords do not match.';
}

/* Uniqueness */
if ($id > 0) {
    $chk = $pdo->prepare("SELECT id FROM admins WHERE email = ? AND id <> ? LIMIT 1");
    $chk->execute([$email, $id]);
} else {
    $chk = $pdo->prepare("SELECT id FROM admins WHERE email = ? LIMIT 1");
    $chk->execute([$email]);
}
if ($chk->fetch()) $errors[] = 'Email is already in use.';

if (!empty($errors)) {
    set_flash('error', implode(' ', $errors));
    redirect(APP_URL . '/admin/settings/admins.php');
}

try {
    $pdo->beginTransaction();
    $adminId = (int) $me['id'];

    if ($id > 0) {
        /* Update */
        $sql = "UPDATE admins SET
                    admin_code = ?, first_name = ?, middle_name = ?, last_name = ?,
                    email = ?, contact_number = ?, role = ?, status = ?";
        $params = [
            $adminCode !== '' ? $adminCode : null,
            $firstName, $middleName !== '' ? $middleName : null, $lastName,
            $email, $contact !== '' ? $contact : null, $role, $status,
        ];

        if ($password !== '') {
            $sql .= ", password = ?";
            $params[] = password_hash($password, PASSWORD_DEFAULT);
        }
        $sql .= " WHERE id = ?";
        $params[] = $id;

        $pdo->prepare($sql)->execute($params);

        $pdo->prepare(
            "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
             VALUES ('admin', ?, 'admin_updated', ?, ?)"
        )->execute([
            $adminId,
            "Updated admin #{$id} ({$email})",
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);

        set_flash('success', 'Administrator updated.');
    } else {
        /* Create */
        if ($adminCode === '') {
            /* Auto-generate code */
            $next = (int) $pdo->query("SELECT COUNT(*)+1 FROM admins")->fetchColumn();
            $adminCode = 'ADMIN-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
            /* ensure uniqueness */
            $chk = $pdo->prepare("SELECT 1 FROM admins WHERE admin_code = ? LIMIT 1");
            $chk->execute([$adminCode]);
            while ($chk->fetch()) {
                $next++;
                $adminCode = 'ADMIN-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
                $chk->execute([$adminCode]);
            }
        }

        $plainPw = $password;
        if ($plainPw === '') {
            /* Auto-generate */
            $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
            $plainPw = '';
            for ($i = 0; $i < 10; $i++) $plainPw .= $chars[random_int(0, strlen($chars) - 1)];
        }

        $pdo->prepare(
            "INSERT INTO admins (admin_code, first_name, middle_name, last_name, email,
                                 contact_number, password, role, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute([
            $adminCode,
            $firstName,
            $middleName !== '' ? $middleName : null,
            $lastName,
            $email,
            $contact !== '' ? $contact : null,
            password_hash($plainPw, PASSWORD_DEFAULT),
            $role,
            $status,
        ]);
        $newId = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
             VALUES ('admin', ?, 'admin_created', ?, ?)"
        )->execute([
            $adminId,
            "Created admin #{$newId} ({$email}) role {$role}",
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);

        set_flash('success', "Administrator created. Temporary password: {$plainPw} (share it securely!)");
    }

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('error', 'Could not save admin account.');
}

redirect(APP_URL . '/admin/settings/admins.php');