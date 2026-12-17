<?php
/**
 * register.php — Student & Faculty Registration
 */
require_once __DIR__ . '/includes/auth.php';

if (is_admin()) redirect(APP_URL . '/admin/dashboard.php');
if (is_user())  redirect(APP_URL . '/user/dashboard.php');

$errors = [];
$old = [
    'school_id'      => '',
    'user_type'      => '',
    'first_name'     => '',
    'middle_name'    => '',
    'last_name'      => '',
    'gender'         => '',
    'college'        => '',
    'email'          => '',
    'contact_number' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Session expired. Please try again.';
    }

    // Collect & sanitize
    foreach ($old as $key => $_) {
        $old[$key] = clean($_POST[$key] ?? '');
    }
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $agree     = !empty($_POST['agree']);

    // Validate required
    $required = ['school_id','user_type','first_name','last_name','gender','email','contact_number'];
    foreach ($required as $f) {
        if ($old[$f] === '') $errors[] = ucwords(str_replace('_',' ', $f)) . ' is required.';
    }

    // User type
    if (!in_array($old['user_type'], ['student','faculty'], true)) {
        $errors[] = 'Please select a valid user type.';
    }

    // Gender
    if ($old['gender'] !== '' && !in_array($old['gender'], ['male','female','other'], true)) {
        $errors[] = 'Please select a valid gender.';
    }

    // Email
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Contact number (basic)
    if ($old['contact_number'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $old['contact_number'])) {
        $errors[] = 'Please enter a valid contact number.';
    }

    // Passwords
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one letter and one number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if (!$agree) {
        $errors[] = 'You must accept the Terms and Privacy Policy.';
    }

    // Uniqueness checks
    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? OR school_id = ? LIMIT 1");
        $chk->execute([$old['email'], $old['school_id']]);
        if ($chk->fetch()) {
            $errors[] = 'Email or Student/Employee ID is already registered.';
        }
    }

    // Insert
    if (empty($errors)) {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO users
                    (school_id, user_type, first_name, middle_name, last_name,
                     gender, college, email, contact_number, password, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')"
            );
            $stmt->execute([
                $old['school_id'],
                $old['user_type'],
                $old['first_name'],
                $old['middle_name'] !== '' ? $old['middle_name'] : null,
                $old['last_name'],
                $old['gender'],
                $old['college'] !== '' ? $old['college'] : null,
                $old['email'],
                $old['contact_number'],
                $hash,
            ]);

            set_flash('success', 'Registration successful! You may now sign in.');
            redirect(APP_URL . '/login.php');
        } catch (PDOException $e) {
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}

$page_title = 'Create Account';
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
            <h2>Join the <span class="accent">SuluSU Voice</span> community.</h2>
            <p>
                Register as a student or faculty member to submit concerns, provide feedback,
                and track their progress — all in one secure platform.
            </p>

            <ul class="feature-list">
                <li><i class="fa-solid fa-user-graduate"></i> Students &amp; faculty only</li>
                <li><i class="fa-solid fa-lock"></i> Passwords are securely hashed</li>
                <li><i class="fa-solid fa-bell"></i> Real-time notifications</li>
                <li><i class="fa-solid fa-comments"></i> Direct replies from offices</li>
            </ul>
        </div>

        <div class="aside-footer">
            <div class="tagline mb-1">Speak &bull; Track &bull; Resolve</div>
            &copy; <?= date('Y') ?> Sulu State University
        </div>
    </aside>

    <!-- RIGHT: Registration Form -->
    <main class="auth-main">
        <div class="auth-card register-card">

            <div class="auth-logo-mobile">
                <img src="<?= APP_URL ?>/assets/images/sulusu-logo.png" alt="SuluSU Logo">
                <div>
                    <div class="brand-title">SuluSU <span class="text-teal">Voice</span></div>
                    <small class="text-muted-2" style="font-size:.68rem;letter-spacing:.08em;text-transform:uppercase;">
                        Feedback &amp; Complaint System
                    </small>
                </div>
            </div>

            <h1>Create your account</h1>
            <p class="auth-subtitle">Students and faculty may register. Administrators are created internally.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $err): ?>
                        <div><i class="fa-solid fa-circle-exclamation me-2"></i><?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" novalidate>
                <?= csrf_field() ?>

                <!-- Row: ID + User Type -->
                <div class="row g-3 mb-2">
                    <div class="col-md-6">
                        <label for="school_id" class="form-label">Student / Employee ID</label>
                        <div class="input-icon-group">
                            <i class="fa-solid fa-id-card input-icon"></i>
                            <input type="text" class="form-control" id="school_id" name="school_id"
                                   value="<?= e($old['school_id']) ?>" placeholder="e.g. 2023-00123" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="user_type" class="form-label">I am a</label>
                        <select class="form-select" id="user_type" name="user_type" required>
                            <option value="">— Select —</option>
                            <option value="student" <?= $old['user_type']==='student'?'selected':'' ?>>Student</option>
                            <option value="faculty" <?= $old['user_type']==='faculty'?'selected':'' ?>>Faculty</option>
                        </select>
                    </div>
                </div>

                <!-- Row: Name -->
                <div class="row g-3 mb-2">
                    <div class="col-md-4">
                        <label for="first_name" class="form-label">First Name</label>
                        <input type="text" class="form-control" id="first_name" name="first_name"
                               value="<?= e($old['first_name']) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label for="middle_name" class="form-label">Middle Name <small class="text-muted-2">(optional)</small></label>
                        <input type="text" class="form-control" id="middle_name" name="middle_name"
                               value="<?= e($old['middle_name']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" class="form-control" id="last_name" name="last_name"
                               value="<?= e($old['last_name']) ?>" required>
                    </div>
                </div>

                <!-- Row: Gender + College -->
                <div class="row g-3 mb-2">
                    <div class="col-md-4">
                        <label for="gender" class="form-label">Gender</label>
                        <select class="form-select" id="gender" name="gender" required>
                            <option value="">— Select —</option>
                            <option value="male"   <?= $old['gender']==='male'?'selected':'' ?>>Male</option>
                            <option value="female" <?= $old['gender']==='female'?'selected':'' ?>>Female</option>
                            <option value="other"  <?= $old['gender']==='other'?'selected':'' ?>>Prefer not to say</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label for="college" class="form-label">College / Department</label>
                        <input type="text" class="form-control" id="college" name="college"
                               value="<?= e($old['college']) ?>"
                               placeholder="e.g. College of Computer Studies">
                    </div>
                </div>

                <!-- Row: Email + Contact -->
                <div class="row g-3 mb-2">
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-icon-group">
                            <i class="fa-solid fa-envelope input-icon"></i>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= e($old['email']) ?>" placeholder="you@sulusu.edu.ph" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="contact_number" class="form-label">Contact Number</label>
                        <div class="input-icon-group">
                            <i class="fa-solid fa-phone input-icon"></i>
                            <input type="text" class="form-control" id="contact_number" name="contact_number"
                                   value="<?= e($old['contact_number']) ?>" placeholder="09XX XXX XXXX" required>
                        </div>
                    </div>
                </div>

                <!-- Row: Password -->
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-icon-group">
                            <i class="fa-solid fa-lock input-icon"></i>
                            <input type="password" class="form-control" id="password" name="password"
                                   placeholder="Min 8 chars, letters & numbers" required>
                            <button type="button" class="toggle-password" data-target="password" aria-label="Show password">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <div class="input-icon-group">
                            <i class="fa-solid fa-lock input-icon"></i>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                   placeholder="Re-enter password" required>
                            <button type="button" class="toggle-password" data-target="confirm_password" aria-label="Show password">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" id="agree" name="agree" required>
                    <label class="form-check-label small" for="agree">
                        I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>.
                    </label>
                </div>

                <button type="submit" class="btn-auth-primary">
                    <i class="fa-solid fa-user-plus me-2"></i> Create Account
                </button>

                <div class="auth-divider">or</div>

                <div class="auth-footer-link">
                    Already have an account?
                    <a href="<?= APP_URL ?>/login.php">Sign in here</a>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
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