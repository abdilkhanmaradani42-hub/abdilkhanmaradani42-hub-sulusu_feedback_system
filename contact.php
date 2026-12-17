<?php
require_once __DIR__ . '/includes/auth.php';

$errors = [];
$old = $_SESSION['contact_old'] ?? [];
unset($_SESSION['contact_old']);

$page_title = 'Contact';
$extra_css  = ['home.css'];
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>
<section class="hero" style="padding:3.5rem 0 3.75rem;">
    <div class="container">
        <span class="hero-eyebrow"><i class="fa-solid fa-envelope"></i> Get in Touch</span>
        <h1 style="font-size:clamp(1.9rem,4vw,2.8rem);">Contact SuluSU Voice</h1>
        <p class="hero-desc" style="max-width:640px;">
            Send us a message. For official complaints or inquiries, please log in first.
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-7">
                <?php display_flash(); ?>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $err): ?>
                            <div><i class="fa-solid fa-circle-exclamation me-2"></i><?= e($err) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="panel">
                    <div class="panel-head">
                        <h3><i class="fa-solid fa-paper-plane me-2 text-indigo"></i>Send a Message</h3>
                    </div>
                    <div class="panel-body">
                        <form action="contact_submit.php" method="POST" novalidate>
                            <?= csrf_field() ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Your Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="name"
                                           value="<?= e($old['name'] ?? '') ?>" required maxlength="150">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" name="email"
                                           value="<?= e($old['email'] ?? '') ?>" required maxlength="150">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Subject <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="subject"
                                           value="<?= e($old['subject'] ?? '') ?>" required maxlength="255">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Message <span class="text-danger">*</span></label>
                                    <textarea class="form-control" name="message" rows="6"
                                              required minlength="10" maxlength="3000"><?= e($old['message'] ?? '') ?></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fa-solid fa-paper-plane me-2"></i> Send Message
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="panel">
                    <div class="panel-head"><h3><i class="fa-solid fa-address-book me-2 text-indigo"></i>Contact Information</h3></div>
                    <div class="panel-body">
                        <div class="d-flex gap-3 mb-3">
                            <span class="why-icon i-teal" style="width:40px;height:40px;min-width:40px;">
                                <i class="fa-solid fa-location-dot"></i>
                            </span>
                            <div>
                                <div class="fw-semibold small">Address</div>
                                <div class="text-muted-2" style="font-size:.9rem;">
                                    Sulu State University<br>Capitol Site, Jolo, Sulu
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-3 mb-3">
                            <span class="why-icon i-indigo" style="width:40px;height:40px;min-width:40px;">
                                <i class="fa-solid fa-envelope"></i>
                            </span>
                            <div>
                                <div class="fw-semibold small">Email</div>
                                <div class="text-muted-2" style="font-size:.9rem;">
                                    feedback@sulusu.edu.ph<br>ict@sulusu.edu.ph
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-3">
                            <span class="why-icon i-violet" style="width:40px;height:40px;min-width:40px;">
                                <i class="fa-solid fa-globe"></i>
                            </span>
                            <div>
                                <div class="fw-semibold small">Website</div>
                                <div class="text-muted-2" style="font-size:.9rem;">www.sulusu.edu.ph</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-body" style="font-size:.88rem;">
                        <div class="fw-semibold mb-2">
                            <i class="fa-solid fa-circle-exclamation text-warning me-2"></i>
                            Need to file a complaint or inquiry?
                        </div>
                        <p class="text-muted-2 mb-3">
                            For official submissions, please <strong>sign in</strong> and use the appropriate
                            module. This contact form is for general questions about the system only.
                        </p>
                        <div class="d-grid gap-2">
                            <a href="<?= APP_URL ?>/login.php" class="btn btn-outline-primary btn-sm">
                                <i class="fa-solid fa-right-to-bracket me-1"></i> Sign In
                            </a>
                            <a href="<?= APP_URL ?>/register.php" class="btn btn-light border btn-sm">
                                <i class="fa-solid fa-user-plus me-1"></i> Register
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>