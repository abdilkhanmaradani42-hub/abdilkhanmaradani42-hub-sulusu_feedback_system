<?php
require_once __DIR__ . '/includes/auth.php';

$page_title = 'About';
$extra_css  = ['home.css'];
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>
<section class="hero" style="padding:3.5rem 0 3.75rem;">
    <div class="container">
        <span class="hero-eyebrow"><i class="fa-solid fa-circle-info"></i> About the System</span>
        <h1 style="font-size:clamp(1.9rem,4vw,2.8rem);">Building Better Communication at <br class="d-none d-lg-block">Sulu State University</h1>
        <p class="hero-desc" style="max-width:720px;">
            SuluSU Voice is a web-based feedback and complaint management system
            for students and faculty of Sulu State University.
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-5 align-items-start">
            <div class="col-lg-7">
                <h2 class="section-title">Our Purpose</h2>
                <p class="text-muted-2 mb-3">
                    The system provides students and faculty with a centralized platform
                    for communicating concerns, submitting feedback, and monitoring complaint
                    resolution. It replaces scattered paper-based reports and informal channels
                    with a single, organized, and secure digital workspace.
                </p>
                <p class="text-muted-2 mb-4">
                    Every submission is tracked from intake to resolution. Authorized
                    university personnel can categorize, assign, respond to, and close
                    complaints while maintaining a complete record for transparency and
                    accountability.
                </p>

                <h3 class="mt-4 mb-3" style="font-size:1.15rem;">What We Aim to Improve</h3>
                <div class="row g-3">
                    <?php
                    $goals = [
                        ['fa-comments',       'Communication',       'Direct two-way communication with offices.'],
                        ['fa-eye',            'Transparency',        'Visible status updates for every concern.'],
                        ['fa-list-check',     'Monitoring',          'Track every complaint from intake to closure.'],
                        ['fa-bolt',           'Response Time',       'Faster routing to the right office.'],
                        ['fa-folder-tree',    'Record Keeping',      'Permanent digital records and history.'],
                        ['fa-user-shield',    'Accountability',      'Auditable actions across the system.'],
                        ['fa-mobile-screen',  'Convenience',         'Submit and track from any device.'],
                        ['fa-gauge-high',     'Efficiency',          'Reduce administrative overhead.'],
                    ];
                    foreach ($goals as $g): ?>
                        <div class="col-md-6">
                            <div class="d-flex gap-3">
                                <span class="why-icon i-indigo" style="width:38px;height:38px;min-width:38px;font-size:.95rem;">
                                    <i class="fa-solid <?= $g[0] ?>"></i>
                                </span>
                                <div>
                                    <div class="fw-semibold small"><?= e($g[1]) ?></div>
                                    <div class="text-muted-2" style="font-size:.85rem;"><?= e($g[2]) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="about-visual mb-4">
                    <h3>Speak &bull; Track &bull; Resolve</h3>
                    <p>The three principles behind every feature of SuluSU Voice.</p>
                    <div class="mt-3">
                        <span class="pill"><i class="fa-solid fa-shield-halved"></i> Secure</span>
                        <span class="pill"><i class="fa-solid fa-bolt"></i> Fast</span>
                        <span class="pill"><i class="fa-solid fa-eye"></i> Transparent</span>
                        <span class="pill"><i class="fa-solid fa-users"></i> Community</span>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-body">
                        <h3 style="font-size:1.05rem;">Quick Links</h3>
                        <div class="d-grid gap-2 mt-3">
                            <a href="<?= APP_URL ?>/register.php" class="btn btn-primary">
                                <i class="fa-solid fa-user-plus me-2"></i> Create Account
                            </a>
                            <a href="<?= APP_URL ?>/login.php" class="btn btn-outline-primary">
                                <i class="fa-solid fa-right-to-bracket me-2"></i> Sign In
                            </a>
                            <a href="<?= APP_URL ?>/contact.php" class="btn btn-light border">
                                <i class="fa-solid fa-envelope me-2"></i> Contact Us
                            </a>
                        </div>
                    </div>
                </div>

                <div class="panel mt-3">
                    <div class="panel-body text-center">
                        <img src="<?= APP_URL ?>/assets/images/sulusu-logo.png"
                             alt="Sulu State University" style="height:80px;margin-bottom:1rem;">
                        <div class="fw-semibold">Sulu State University</div>
                        <div class="text-muted-2 small">Capitol Site, Jolo, Sulu</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>