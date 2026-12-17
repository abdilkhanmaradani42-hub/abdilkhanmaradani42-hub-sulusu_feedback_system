<?php
/**
 * index.php — Public Homepage
 */
require_once __DIR__ . '/includes/auth.php';

$page_title = 'Your Voice Matters';
$body_class = 'public-home';
$extra_css  = ['home.css'];

// Load active categories for the "Categories" section
$categories = [];
try {
    $stmt = $pdo->query("SELECT name FROM complaint_categories WHERE is_active = 1 ORDER BY name ASC LIMIT 12");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    $categories = [];
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<!-- ============================================================
     HERO
     ============================================================ -->
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="hero-eyebrow">
                    <i class="fa-solid fa-shield-halved"></i>
                    Secure &bull; Transparent &bull; Student-Centered
                </span>
                <h1>
                    Your Voice <span class="accent">Matters.</span>
                </h1>
                <p class="hero-subtitle">
                    SuluSU Feedback &amp; Complaint Management System
                </p>
                <p class="hero-desc">
                    A secure and transparent platform where students and faculty can submit
                    concerns, provide feedback, track complaint progress, and communicate
                    with authorized university personnel.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= APP_URL ?>/register.php" class="btn btn-hero-primary">
                        <i class="fa-solid fa-paper-plane me-2"></i> Submit a Concern
                    </a>
                    <a href="#how" class="btn btn-hero-secondary">
                        <i class="fa-solid fa-circle-play me-2"></i> Learn How It Works
                    </a>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="hero-visual">
                    <div class="stat-row">
                        <span class="stat-icon icon-teal"><i class="fa-solid fa-comment-dots"></i></span>
                        <div>
                            <p class="stat-title">Submit Concerns</p>
                            <p class="stat-desc">File complaints, feedback or inquiries</p>
                        </div>
                    </div>
                    <div class="stat-row">
                        <span class="stat-icon icon-indigo"><i class="fa-solid fa-magnifying-glass-chart"></i></span>
                        <div>
                            <p class="stat-title">Track Progress</p>
                            <p class="stat-desc">Live status updates from offices</p>
                        </div>
                    </div>
                    <div class="stat-row">
                        <span class="stat-icon icon-violet"><i class="fa-solid fa-comments"></i></span>
                        <div>
                            <p class="stat-title">Direct Response</p>
                            <p class="stat-desc">Official replies from personnel</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     HOW IT WORKS
     ============================================================ -->
<section class="section" id="how">
    <div class="container text-center">
        <span class="section-eyebrow">How It Works</span>
        <h2 class="section-title">Four Simple Steps</h2>
        <p class="section-subtitle">
            From submission to resolution — every step is tracked and transparent.
        </p>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="step-card">
                    <div class="step-number">Step 01</div>
                    <div class="step-icon i-indigo"><i class="fa-solid fa-pen-to-square"></i></div>
                    <h3>Submit</h3>
                    <p>Submit your complaint, concern, feedback, or inquiry through a guided form.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="step-card">
                    <div class="step-number">Step 02</div>
                    <div class="step-icon i-info"><i class="fa-solid fa-user-shield"></i></div>
                    <h3>Review</h3>
                    <p>Authorized university personnel review and categorize your submission.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="step-card">
                    <div class="step-number">Step 03</div>
                    <div class="step-icon i-teal"><i class="fa-solid fa-chart-line"></i></div>
                    <h3>Track</h3>
                    <p>Monitor the progress and status of your concern in real time.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="step-card">
                    <div class="step-number">Step 04</div>
                    <div class="step-icon i-violet"><i class="fa-solid fa-circle-check"></i></div>
                    <h3>Resolve</h3>
                    <p>Receive an official response and resolution from the concerned office.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     WHY USE THE SYSTEM
     ============================================================ -->
<section class="section why-section">
    <div class="container">
        <div class="text-center">
            <span class="section-eyebrow">Why Use SuluSU Voice</span>
            <h2 class="section-title">Built for the SuluSU Community</h2>
            <p class="section-subtitle">
                A modern, accessible, and organized way for students and faculty to be heard.
            </p>
        </div>

        <div class="row g-3">
            <div class="col-md-6 col-lg-4">
                <div class="why-card">
                    <span class="why-icon i-indigo"><i class="fa-solid fa-mobile-screen-button"></i></span>
                    <div>
                        <h4>Easy Submission</h4>
                        <p>Submit concerns conveniently from any device, anytime.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="why-card">
                    <span class="why-icon i-teal"><i class="fa-solid fa-eye"></i></span>
                    <div>
                        <h4>Transparent Tracking</h4>
                        <p>Monitor every update and status change regarding your complaint.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="why-card">
                    <span class="why-icon i-violet"><i class="fa-solid fa-lock"></i></span>
                    <div>
                        <h4>Secure Communication</h4>
                        <p>Communicate safely with authorized university personnel.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="why-card">
                    <span class="why-icon i-warning"><i class="fa-solid fa-bolt"></i></span>
                    <div>
                        <h4>Faster Response</h4>
                        <p>Help offices organize and respond to concerns efficiently.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="why-card">
                    <span class="why-icon i-info"><i class="fa-solid fa-folder-tree"></i></span>
                    <div>
                        <h4>Organized Records</h4>
                        <p>Maintain digital records of submitted complaints and responses.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="why-card">
                    <span class="why-icon i-success"><i class="fa-solid fa-graduation-cap"></i></span>
                    <div>
                        <h4>Better University Services</h4>
                        <p>Feedback drives continuous improvement across the university.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     CATEGORIES
     ============================================================ -->
<section class="section" id="categories">
    <div class="container text-center">
        <span class="section-eyebrow">Complaint Categories</span>
        <h2 class="section-title">What You Can Report</h2>
        <p class="section-subtitle">
            Choose the category that best fits your concern. Administrators can respond faster
            when submissions are properly classified.
        </p>

        <div class="d-flex flex-wrap justify-content-center mt-3">
            <?php if (!empty($categories)): ?>
                <?php foreach ($categories as $cat): ?>
                    <span class="category-chip">
                        <i class="fa-solid fa-circle-dot"></i>
                        <?= e($cat) ?>
                    </span>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-muted-2">Categories will appear here once configured.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ============================================================
     ABOUT
     ============================================================ -->
<section class="section" id="about">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="about-visual">
                    <h3>Speak &bull; Track &bull; Resolve</h3>
                    <p>
                        SuluSU Voice replaces scattered paper-based complaints with a single,
                        organized, and secure channel for the entire university community.
                    </p>
                    <span class="pill"><i class="fa-solid fa-shield-halved"></i> Secure</span>
                    <span class="pill"><i class="fa-solid fa-bolt"></i> Fast</span>
                    <span class="pill"><i class="fa-solid fa-eye"></i> Transparent</span>
                    <span class="pill"><i class="fa-solid fa-users"></i> Community-Driven</span>
                </div>
            </div>
            <div class="col-lg-6 about-content">
                <span class="section-eyebrow">About the System</span>
                <h2 class="section-title mb-3">
                    Building Better Communication at Sulu State University
                </h2>
                <p>
                    The Web-Based Feedback and Complaint Management System provides students and
                    faculty with a centralized platform for communicating concerns, submitting
                    feedback, and monitoring complaint resolution.
                </p>
                <p>
                    The system helps authorized university personnel organize concerns and respond
                    efficiently while promoting transparency, accountability, and continuous
                    improvement within Sulu State University.
                </p>
                <a href="<?= APP_URL ?>/register.php" class="btn btn-primary mt-2">
                    <i class="fa-solid fa-user-plus me-2"></i> Get Started
                </a>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>