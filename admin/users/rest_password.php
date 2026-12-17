<?php
/**
 * admin/users/reset_password.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$adminId = (int) current_admin()['id'];
$id      = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id <= 0) {
    set_flash('error', 'Invalid user.');
    redirect(APP_URL . '/admin/users/index.php');
}

$stmt = $pdo->prepare(
    "SELECT id, first_name, last_name, email, school_id FROM users WHERE id = ? LIMIT 1"
);
$stmt->execute([$id]);
$u = $stmt->fetch();

if (!$u) {
    set_flash('error', 'User not found.');
    redirect(APP_URL . '/admin/users/index.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Session expired. Please try again.';
    }

    $newPw      = $_POST['new_password']     ?? '';
    $confirmPw  = $_POST['confirm_password'] ?? '';

    if (strlen($newPw) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Za-z]/', $newPw) || !preg_match('/[0-9]/', $newPw)) {
        $errors[] = 'Password must contain at least one letter and one number.';
    }
    if ($newPw !== $confirmPw) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        try {
            $hash = password_hash($newPw, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $id]);

            /* Notify the user */
            create_notification(
                $pdo,
                'user',
                $id,
                'Password reset by administrator',
                'Your password has been reset. If you did not request this, please contact the ICT Office immediately.',
                APP_URL . '/login.php'
            );

            /* Activity log */
            $pdo->prepare(
                "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
                 VALUES ('admin', ?, 'user_password_reset', ?, ?)"
            )->execute([
                $adminId,
                "Reset password for user #{$id} ({$u['first_name']} {$u['last_name']})",
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);

            set_flash('success', 'Password reset successfully. Please inform the user of the new temporary password.');
            redirect(APP_URL . '/admin/users/view.php?id=' . $id);
        } catch (Exception $e) {
            $errors[] = 'Could not reset password. Please try again.';
        }
    }
}

$page_title      = 'Reset Password';
$page_breadcrumb = 'Admin / Users / Reset Password';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Reset User Password';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="mb-3">
                <a href="<?= APP_URL ?>/admin/users/view.php?id=<?= (int)$u['id'] ?>"
                   class="text-decoration-none small text-muted-2">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to User
                </a>
            </div>

            <div class="row justify-content-center">
                <div class="col-lg-6">

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <?php foreach ($errors as $err): ?>
                                <div><i class="fa-solid fa-circle-exclamation me-2"></i><?= e($err) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="panel">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-key me-2 text-indigo"></i>Reset Password</h3>
                        </div>
                        <div class="panel-body">

                            <div class="alert alert-warning small">
                                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                                You are resetting the password for
                                <strong><?= e($u['first_name'] . ' ' . $u['last_name']) ?></strong>
                                (<?= e($u['school_id']) ?>).
                                The user will be notified and should change this password after signing in.
                            </div>

                            <form method="POST" action="" novalidate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">

                                <div class="mb-3">
                                    <label for="new_password" class="form-label">
                                        New Temporary Password <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="new_password"
                                               name="new_password" required minlength="8"
                                               placeholder="Min 8 chars, letters and numbers">
                                        <button type="button" class="btn btn-outline-secondary"
                                                onclick="togglePw('new_password', this)">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">
                                        Confirm Password <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="confirm_password"
                                               name="confirm_password" required minlength="8">
                                        <button type="button" class="btn btn-outline-secondary"
                                                onclick="togglePw('confirm_password', this)">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <button type="button" class="btn btn-sm btn-light border"
                                            onclick="suggestPassword();">
                                        <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Generate Random
                                    </button>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa-solid fa-floppy-disk me-2"></i> Reset Password
                                    </button>
                                    <a href="<?= APP_URL ?>/admin/users/view.php?id=<?= (int)$u['id'] ?>"
                                       class="btn btn-light border">
                                        Cancel
                                    </a>
                                </div>
                            </form>

                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<script>
function togglePw(fieldId, btn) {
    const el = document.getElementById(fieldId);
    const icon = btn.querySelector('i');
    if (!el) return;
    if (el.type === 'password') {
        el.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        el.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
function suggestPassword() {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$';
    let pwd = '';
    const arr = new Uint32Array(12);
    crypto.getRandomValues(arr);
    for (let i = 0; i < 12; i++) pwd += chars[arr[i] % chars.length];
    // Ensure at least one letter and one number
    pwd = 'A' + pwd.substring(1, 10) + '7' + pwd.substring(11);
    document.getElementById('new_password').value = pwd;
    document.getElementById('confirm_password').value = pwd;
    document.getElementById('new_password').type = 'text';
    document.getElementById('confirm_password').type = 'text';
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>