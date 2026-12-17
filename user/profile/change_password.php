<?php
/**
 * user/profile/change_password.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

$u      = current_user();
$userId = (int) $u['id'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Session expired. Please try again.';
    }

    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    /* Fetch current hash */
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $hash = $stmt->fetchColumn();

    if (!$hash || !password_verify($current, $hash)) {
        $errors[] = 'Current password is incorrect.';
    }
    if (strlen($new) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    } elseif (!preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) {
        $errors[] = 'New password must include letters and numbers.';
    }
    if ($new !== $confirm) {
        $errors[] = 'New passwords do not match.';
    }
    if ($new === $current) {
        $errors[] = 'New password must be different from the current one.';
    }

    if (empty($errors)) {
        try {
            $newHash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
                ->execute([$newHash, $userId]);

            $pdo->prepare(
                "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
                 VALUES ('user', ?, 'password_changed', ?, ?)"
            )->execute([$userId, 'Changed account password', client_ip()]);

            set_flash('success', 'Password updated successfully.');
            redirect(APP_URL . '/user/profile/index.php');
        } catch (Exception $e) {
            $errors[] = 'Could not update password. Please try again.';
        }
    }
}

$page_title      = 'Change Password';
$page_breadcrumb = 'Home / Profile / Change Password';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/user_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Change Password';
        include __DIR__ . '/../../includes/user_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="mb-3">
                <a href="index.php" class="text-decoration-none small text-muted-2">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Profile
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
                            <h3><i class="fa-solid fa-key me-2 text-indigo"></i>Change Password</h3>
                        </div>
                        <div class="panel-body">

                            <form method="POST" action="" novalidate>
                                <?= csrf_field() ?>

                                <div class="mb-3">
                                    <label for="current_password" class="form-label small">Current Password</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="current_password"
                                               name="current_password" required>
                                        <button type="button" class="btn btn-outline-secondary"
                                                onclick="togglePw('current_password', this)">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <hr>

                                <div class="mb-3">
                                    <label for="new_password" class="form-label small">New Password</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="new_password"
                                               name="new_password" required minlength="8"
                                               placeholder="Min 8 chars, letters & numbers">
                                        <button type="button" class="btn btn-outline-secondary"
                                                onclick="togglePw('new_password', this)">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label small">Confirm New Password</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="confirm_password"
                                               name="confirm_password" required minlength="8">
                                        <button type="button" class="btn btn-outline-secondary"
                                                onclick="togglePw('confirm_password', this)">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="alert alert-info small">
                                    <i class="fa-solid fa-shield-halved me-1"></i>
                                    Use a strong password with at least one letter and one number.
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa-solid fa-floppy-disk me-2"></i> Update Password
                                    </button>
                                    <a href="index.php" class="btn btn-light border">Cancel</a>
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
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>