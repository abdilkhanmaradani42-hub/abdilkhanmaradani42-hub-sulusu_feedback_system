<?php
/**
 * forgot_password.php — Placeholder for password reset
 */
require_once __DIR__ . '/includes/auth.php';

$page_title = 'Forgot Password';
$extra_css  = ['auth.css'];
$body_class = 'auth-page';

include __DIR__ . '/includes/header.php';
?>
<div class="auth-wrapper">
    <aside class="auth-aside">
        <a href="<?= APP_URL ?>/index.php" class="brand">
            <img src="<?= APP_URL ?>/assets/images/sulusu-logo.png" alt="SuluSU Logo">
            <div>
                <div class="brand-title">SuluSU <span style="color:var(--modern-teal)">Voice</span></div>
                <div class="brand-sub">Feedback &amp; Complaint System</div>
            </div>
        </a>
        <div class="aside-body">
            <h2>Password recovery <span class="accent">coming soon.</span></h2>
            <p>Meanwhile, please contact the university ICT Office for account assistance.</p>
            <ul class="feature-list">
                <li><i class="fa-solid fa-envelope"></i> ict@sulusu.edu.ph</li>
                <li><i class="fa-solid fa-phone"></i> ICT Office Helpdesk</li>
            </ul>
        </div>
        <div class="aside-footer">
            <div class="tagline mb-1">Speak &bull; Track &bull; Resolve</div>
            &copy; <?= date('Y') ?> Sulu State University
        </div>
    </aside>

    <main class="auth-main">
        <div class="auth-card">
            <h1>Forgot your password?</h1>
            <p class="auth-subtitle">
                Automated password reset is being finalized. In the meantime,
                please reach out to the ICT Office and an administrator will reset your account.
            </p>

            <div class="alert alert-info">
                <i class="fa-solid fa-circle-info me-2"></i>
                For urgent assistance, email <strong>ict@sulusu.edu.ph</strong> using your
                registered SuluSU email address.
            </div>

            <a href="<?= APP_URL ?>/login.php" class="btn-auth-primary d-block text-center text-decoration-none">
                <i class="fa-solid fa-arrow-left me-2"></i> Back to Sign In
            </a>
        </div>
    </main>
</div>
</body>
</html>