<?php
/**
 * admin/settings/profile.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/upload_helper.php';
require_admin_login();

$a       = current_admin();
$adminId = (int) $a['id'];

$errors = [];

/* ============================================================
   Handle POST actions
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Session expired. Please try again.';
    }

    $action = clean($_POST['action'] ?? '');

    /* ---------- Avatar ---------- */
    if ($action === 'avatar' && empty($errors)) {
        if (empty($_FILES['avatar']['name'])) {
            $errors[] = 'Please choose an image.';
        } else {
            $res = handle_upload(
                $_FILES['avatar'],
                __DIR__ . '/../../uploads/profiles',
                ['jpg','jpeg','png'],
                ['image/jpeg','image/png'],
                2 * 1024 * 1024
            );
            if (!$res['success']) {
                $errors[] = 'Avatar upload failed: ' . $res['error'];
            } else {
                /* Delete old */
                $old = $pdo->prepare("SELECT profile_picture FROM admins WHERE id = ?");
                $old->execute([$adminId]);
                $oldAv = $old->fetchColumn();
                if ($oldAv) {
                    $p = __DIR__ . '/../../uploads/profiles/' . $oldAv;
                    if (is_file($p)) @unlink($p);
                }
                $pdo->prepare("UPDATE admins SET profile_picture = ? WHERE id = ?")
                    ->execute([$res['filename'], $adminId]);
                $_SESSION['admin']['avatar'] = $res['filename'];

                $pdo->prepare(
                    "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
                     VALUES ('admin', ?, 'admin_avatar_updated', ?, ?)"
                )->execute([$adminId, 'Updated admin profile picture', $_SERVER['REMOTE_ADDR'] ?? null]);

                set_flash('success', 'Profile picture updated.');
                redirect(APP_URL . '/admin/settings/profile.php');
            }
        }
    }

    /* ---------- Profile info ---------- */
    if ($action === 'profile' && empty($errors)) {
        $firstName = clean($_POST['first_name'] ?? '');
        $middleName= clean($_POST['middle_name'] ?? '');
        $lastName  = clean($_POST['last_name'] ?? '');
        $contact   = clean($_POST['contact_number'] ?? '');

        if ($firstName === '' || mb_strlen($firstName) < 2) $errors[] = 'First name is required.';
        if ($lastName === ''  || mb_strlen($lastName)  < 2) $errors[] = 'Last name is required.';
        if ($contact !== '' && !preg_match('/^[0-9+\-\s()]{7,30}$/', $contact))
            $errors[] = 'Invalid contact number.';

        if (empty($errors)) {
            $pdo->prepare(
                "UPDATE admins
                 SET first_name = ?, middle_name = ?, last_name = ?, contact_number = ?
                 WHERE id = ?"
            )->execute([
                $firstName,
                $middleName !== '' ? $middleName : null,
                $lastName,
                $contact !== '' ? $contact : null,
                $adminId,
            ]);

            $_SESSION['admin']['first_name'] = $firstName;
            $_SESSION['admin']['last_name']  = $lastName;
            $_SESSION['admin']['name']       = trim($firstName . ' ' . $lastName);

            $pdo->prepare(
                "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
                 VALUES ('admin', ?, 'admin_profile_updated', ?, ?)"
            )->execute([$adminId, 'Updated admin profile', $_SERVER['REMOTE_ADDR'] ?? null]);

            set_flash('success', 'Profile updated successfully.');
            redirect(APP_URL . '/admin/settings/profile.php');
        }
    }

    /* ---------- Change password ---------- */
    if ($action === 'password' && empty($errors)) {
        $cur     = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = $pdo->prepare("SELECT password FROM admins WHERE id = ? LIMIT 1");
        $stmt->execute([$adminId]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($cur, $hash))       $errors[] = 'Current password is incorrect.';
        if (strlen($new) < 8)                               $errors[] = 'New password must be at least 8 characters.';
        elseif (!preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new))
                                                            $errors[] = 'New password must include letters and numbers.';
        if ($new !== $confirm)                              $errors[] = 'New passwords do not match.';
        if ($new === $cur)                                  $errors[] = 'New password must differ from current.';

        if (empty($errors)) {
            $newHash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?")
                ->execute([$newHash, $adminId]);

            $pdo->prepare(
                "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
                 VALUES ('admin', ?, 'admin_password_changed', ?, ?)"
            )->execute([$adminId, 'Changed admin password', $_SERVER['REMOTE_ADDR'] ?? null]);

            set_flash('success', 'Password updated successfully.');
            redirect(APP_URL . '/admin/settings/profile.php');
        }
    }
}

/* Fetch fresh admin record */
$stmt = $pdo->prepare(
    "SELECT id, admin_code, first_name, middle_name, last_name, email,
            contact_number, role, profile_picture, status, last_login, created_at
     FROM admins WHERE id = ? LIMIT 1"
);
$stmt->execute([$adminId]);
$admin = $stmt->fetch();

$page_title      = 'Admin Profile';
$page_breadcrumb = 'Admin / Settings / Profile';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'My Admin Profile';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header">
                <h1>My Admin Profile</h1>
                <p>Manage your administrator account, avatar, and password.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $err): ?>
                        <div><i class="fa-solid fa-circle-exclamation me-2"></i><?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="row g-4">

                <!-- Left: Avatar -->
                <div class="col-lg-4">
                    <div class="panel">
                        <div class="panel-head"><h3><i class="fa-solid fa-user-circle me-2 text-indigo"></i>Profile Picture</h3></div>
                        <div class="panel-body text-center">
                            <div class="mb-3">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle"
                                     style="width:130px;height:130px;background:var(--electric-indigo);color:#fff;
                                            font-weight:700;font-size:2.6rem;overflow:hidden;">
                                    <?php
                                    $av = $admin['profile_picture'] ?? '';
                                    $avPath = __DIR__ . '/../../uploads/profiles/' . $av;
                                    if ($av && file_exists($avPath)): ?>
                                        <img src="<?= APP_URL ?>/uploads/profiles/<?= e($av) ?>?v=<?= time() ?>"
                                             style="width:100%;height:100%;object-fit:cover;" alt="Avatar">
                                    <?php else: ?>
                                        <?= e(strtoupper(substr($admin['first_name'],0,1) . substr($admin['last_name'],0,1))) ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <form action="" method="POST" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="avatar">
                                <input type="file" class="form-control form-control-sm mb-2" name="avatar"
                                       accept=".jpg,.jpeg,.png" required>
                                <div class="form-text text-start mb-2">JPG or PNG &bull; Max 2 MB</div>
                                <button type="submit" class="btn btn-primary btn-sm w-100">
                                    <i class="fa-solid fa-upload me-1"></i> Upload
                                </button>
                            </form>

                            <hr class="my-3">

                            <div class="small text-muted-2">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Admin Code</span>
                                    <strong><?= e($admin['admin_code'] ?: '—') ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Role</span>
                                    <strong class="text-capitalize"><?= e(str_replace('_',' ', $admin['role'])) ?></strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Last Login</span>
                                    <strong><?= $admin['last_login'] ? e(format_date($admin['last_login'])) : 'Never' ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Info + Password -->
                <div class="col-lg-8">

                    <div class="panel">
                        <div class="panel-head"><h3><i class="fa-solid fa-user-pen me-2 text-indigo"></i>Account Information</h3></div>
                        <div class="panel-body">
                            <form action="" method="POST" novalidate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="profile">

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small">Admin Code</label>
                                        <input type="text" class="form-control" value="<?= e($admin['admin_code']) ?>" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small">Role</label>
                                        <input type="text" class="form-control text-capitalize"
                                               value="<?= e(str_replace('_',' ', $admin['role'])) ?>" disabled>
                                    </div>

                                    <div class="col-md-4">
                                        <label for="first_name" class="form-label small">First Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="first_name" name="first_name"
                                               value="<?= e($admin['first_name']) ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="middle_name" class="form-label small">Middle Name</label>
                                        <input type="text" class="form-control" id="middle_name" name="middle_name"
                                               value="<?= e($admin['middle_name'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="last_name" class="form-label small">Last Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="last_name" name="last_name"
                                               value="<?= e($admin['last_name']) ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label small">Email (locked)</label>
                                        <input type="email" class="form-control" value="<?= e($admin['email']) ?>" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="contact_number" class="form-label small">Contact Number</label>
                                        <input type="text" class="form-control" id="contact_number" name="contact_number"
                                               value="<?= e($admin['contact_number'] ?? '') ?>"
                                               pattern="[0-9+\-\s()]{7,30}">
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end mt-4">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa-solid fa-floppy-disk me-2"></i> Save Profile
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="panel">
                        <div class="panel-head"><h3><i class="fa-solid fa-key me-2 text-indigo"></i>Change Password</h3></div>
                        <div class="panel-body">
                            <form action="" method="POST" novalidate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="password">

                                <div class="row g-3">
                                    <div class="col-md-12">
                                        <label for="current_password" class="form-label small">Current Password</label>
                                        <input type="password" class="form-control" id="current_password"
                                               name="current_password" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="new_password" class="form-label small">New Password</label>
                                        <input type="password" class="form-control" id="new_password"
                                               name="new_password" required minlength="8">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="confirm_password" class="form-label small">Confirm New Password</label>
                                        <input type="password" class="form-control" id="confirm_password"
                                               name="confirm_password" required minlength="8">
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end mt-4">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa-solid fa-floppy-disk me-2"></i> Update Password
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>
            </div>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>