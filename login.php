<?php
/**
 * login.php — Authentication (Users + Admins)
 * Step 17 version — with login rate limiting.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/login_guard.php';

// Already logged in? Route them.
if (is_admin()) redirect(APP_URL . '/admin/dashboard.php');
if (is_user())  redirect(APP_URL . '/user/dashboard.php');

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Opportunistic housekeeping (~1% of requests)
    if (random_int(1, 100) === 1) {
        prune_login_attempts($pdo, 30);
    }

    // CSRF check
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Session expired. Please try again.';
    }

    $email    = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Password is required.';
    }

    // Rate-limit check (before verifying credentials)
    if (empty($errors)) {
        $blocked = login_blocked($pdo, $email);
        if ($blocked) {
            $errors[] = $blocked;
            record_login_attempt($pdo, $email, false);
        }
    }

    if (empty($errors)) {
        // Try admin first, then users
        $adminStmt = $pdo->prepare(
            "SELECT id, admin_code, first_name, last_name, email, password, role,
                    profile_picture, status
             FROM admins WHERE email = ? LIMIT 1"
        );
        $adminStmt->execute([$email]);
        $admin = $adminStmt->fetch();

        if ($admin) {
            if ($admin['status'] !== 'active') {
                $errors[] = 'Your administrator account is inactive. Contact the system owner.';
            } elseif (!password_verify($password, $admin['password'])) {
                $errors[] = 'Invalid email or password.';
            } else {
                login_admin($admin);
                $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?")
                    ->execute([$admin['id']]);
                record_login_attempt($pdo, $email, true);
                set_flash('success', 'Welcome back, ' . $admin['first_name'] . '!');
                redirect(APP_URL . '/admin/dashboard.php');
            }
        } else {
            $userStmt = $pdo->prepare(
                "SELECT id, school_id, first_name, last_name, email, password,
                        user_type, college, profile_picture, status
                 FROM users WHERE email = ? LIMIT 1"
            );
            $userStmt->execute([$email]);
            $user = $userStmt->fetch();

            if ($user) {
                if ($user['status'] !== 'active') {
                    $errors[] = 'Your account is inactive. Please contact the administrator.';
                } elseif (!password_verify($password, $user['password'])) {
                    $errors[] = 'Invalid email or password.';
                } else {
                    login_user($user);
                    $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")
                        ->execute([$user['id']]);
                    record_login_attempt($pdo, $email, true);
                    set_flash('success', 'Welcome back, ' . $user['first_name'] . '!');
                    redirect(APP_URL . '/user/dashboard.php');
                }
            } else {
                $errors[] = 'Invalid email or password.';
            }
        }

        // Record any failure
        if (!empty($errors)) {
            record_login_attempt($pdo, $email, false);
        }
    }
}

$page_title = 'Login';
$extra_css  = ['auth.css'];
$body_class = 'auth-page';

include __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">

    <!-- LEFT: Brand Panel -->
    <aside class="auth-aside">
        <a href="<?= APP_URL ?>/index.php" class="brand">
            <img src="<?= APP_URL ?>/assets/images/sulusu-logo.png" alt="SuluSU Logo">
            <div>
                <div class="brand-title">SuluSU <span style="color:var(--modern-teal)">Voice</span></div>
                <div class="brand-sub">Feedback &amp; Complaint System</div>
            </div>
        </a>

        <div class="aside-body">
            <h2>Your concerns <span class="accent">deserve to be heard.</span></h2>
            <p>
                Submit concerns, monitor progress, and communicate with authorized
                university personnel through one secure platform.
            </p>

            <ul class="feature-list">
                <li><i class="fa-solid fa-shield-halved"></i> Secure account and session protection</li>
                <li><i class="fa-solid fa-list-check"></i> Track every complaint in real time</li>
                <li><i class="fa-solid fa-comments"></i> Direct two-way communication with offices</li>
                <li><i class="fa-solid fa-chart-simple"></i> Transparent status updates and reports</li>
            </ul>
        </div>

        <div class="aside-footer">
            <div class="tagline mb-1">Speak &bull; Track &bull; Resolve</div>
            &copy; <?= date('Y') ?> Sulu State University
        </div>
    </aside>

    <!-- RIGHT: Login Form -->
    <main class="auth-main">
        <div class="auth-card">

            <div class="auth-logo-mobile">
                <img src="<?= APP_URL ?>/assets/images/sulusu-logo.png" alt="SuluSU Logo">
                <div>
                    <div class="brand-title">SuluSU <span class="text-teal">Voice</span></div>
                    <small class="text-muted-2" style="font-size:.68rem;letter-spacing:.08em;text-transform:uppercase;">
                        Feedback &amp; Complaint System
                    </small>
                </div>
            </div>

            <h1>Sign in to your account</h1>
            <p class="auth-subtitle">Access your dashboard to submit and track concerns.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $err): ?>
                        <div><i class="fa-solid fa-circle-exclamation me-2"></i><?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php display_flash(); ?>

            <form method="POST" action="" novalidate>
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-icon-group">
                        <i class="fa-solid fa-envelope input-icon"></i>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?= e($email) ?>" placeholder="you@sulusu.edu.ph"
                               required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-icon-group">
                        <i class="fa-solid fa-lock input-icon"></i>
                        <input type="password" class="form-control" id="password" name="password"
                               placeholder="Enter your password" required>
                        <button type="button" class="toggle-password" data-target="password" aria-label="Show password">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember">
                        <label class="form-check-label small" for="remember">Remember me</label>
                    </div>
                    <a href="<?= APP_URL ?>/forgot_password.php" class="small">Forgot password?</a>
                </div>

                <button type="submit" class="btn-auth-primary">
                    <i class="fa-solid fa-right-to-bracket me-2"></i> Sign In
                </button>

                <div class="auth-divider">or</div>

                <div class="auth-footer-link">
                    Don't have an account?
                    <a href="<?= APP_URL ?>/register.php">Create one now</a>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
// Toggle password visibility
document.querySelectorAll('.toggle-password').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const target = document.getElementById(this.dataset.target);
        const icon = this.querySelector('i');
        if (!target) return;
        if (target.type === 'password') {
            target.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            target.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    });
});
</script>

</body>
</html>