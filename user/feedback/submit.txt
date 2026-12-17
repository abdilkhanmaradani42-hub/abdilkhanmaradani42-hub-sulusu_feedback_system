<?php
/**
 * user/feedback/submit.php — Submit Feedback
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

$u = current_user();

$old    = $_SESSION['feedback_old']    ?? [];
$errors = $_SESSION['feedback_errors'] ?? [];
unset($_SESSION['feedback_old'], $_SESSION['feedback_errors']);

$feedbackCategories = [
    'General Feedback',
    'Suggestion',
    'Recommendation',
    'Positive Feedback',
    'Service Evaluation',
    'Teaching Quality',
    'Facility Evaluation',
    'System Improvement',
    'Other',
];

$page_title      = 'Submit Feedback';
$page_breadcrumb = 'Home / Feedback / Submit';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/user_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Submit Feedback';
        include __DIR__ . '/../../includes/user_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1>Share Your Feedback</h1>
                    <p>Your suggestions help improve university services. Feedback is different from a complaint — it's for general impressions, ideas, and evaluations.</p>
                </div>
                <a href="<?= APP_URL ?>/user/feedback/index.php" class="btn btn-outline-primary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> My Feedback
                </a>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <strong><i class="fa-solid fa-circle-exclamation me-2"></i>Please correct the following:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="store.php" method="POST" novalidate>
                <?= csrf_field() ?>

                <div class="row g-4">

                    <!-- LEFT -->
                    <div class="col-lg-8">
                        <div class="panel">
                            <div class="panel-head">
                                <h3><i class="fa-solid fa-comment-dots me-2 text-indigo"></i>Feedback Details</h3>
                            </div>
                            <div class="panel-body">

                                <!-- Category -->
                                <div class="mb-3">
                                    <label for="category" class="form-label">
                                        Feedback Type <span class="text-danger">*</span>
                                    </label>
                                    <select class="form-select" id="category" name="category" required>
                                        <option value="">— Select a type —</option>
                                        <?php foreach ($feedbackCategories as $fc): ?>
                                            <option value="<?= e($fc) ?>"
                                                <?= ($old['category'] ?? '') === $fc ? 'selected' : '' ?>>
                                                <?= e($fc) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Subject -->
                                <div class="mb-3">
                                    <label for="subject" class="form-label">
                                        Subject <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control" id="subject" name="subject"
                                           maxlength="255" required
                                           placeholder="e.g. Suggestion for improving the enrollment process"
                                           value="<?= e($old['subject'] ?? '') ?>">
                                </div>

                                <!-- Rating -->
                                <div class="mb-3">
                                    <label class="form-label d-block">
                                        Overall Rating <small class="text-muted-2">(optional)</small>
                                    </label>
                                    <div class="d-flex align-items-center gap-3">
                                        <div id="starPicker" style="font-size:1.6rem;color:#CBD5E1;cursor:pointer;user-select:none;">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <i class="fa-solid fa-star" data-value="<?= $s ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <span id="ratingLabel" class="text-muted-2 small"></span>
                                        <input type="hidden" name="rating" id="ratingValue"
                                               value="<?= (int)($old['rating'] ?? 0) ?>">
                                        <button type="button" id="clearRating"
                                                class="btn btn-sm btn-light border ms-auto"
                                                style="display:none;">
                                            Clear
                                        </button>
                                    </div>
                                    <div class="form-text">Rate your overall experience with the university service you're giving feedback on.</div>
                                </div>

                                <!-- Message -->
                                <div class="mb-0">
                                    <label for="message" class="form-label">
                                        Message <span class="text-danger">*</span>
                                    </label>
                                    <textarea class="form-control" id="message" name="message"
                                              rows="7" required minlength="10" maxlength="3000"
                                              placeholder="Share your thoughts, suggestions, or positive feedback…"><?= e($old['message'] ?? '') ?></textarea>
                                    <div class="form-text d-flex justify-content-between">
                                        <span>Minimum 10 characters.</span>
                                        <span id="msgCount">0 / 3000</span>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                    <!-- RIGHT -->
                    <div class="col-lg-4">
                        <div class="panel">
                            <div class="panel-head">
                                <h3><i class="fa-solid fa-circle-info me-2 text-teal"></i>Feedback Tips</h3>
                            </div>
                            <div class="panel-body">
                                <ul class="list-unstyled mb-0" style="font-size:.88rem;">
                                    <li class="d-flex gap-2 mb-2">
                                        <i class="fa-solid fa-check text-teal mt-1"></i>
                                        <span>Be constructive — describe what could be improved.</span>
                                    </li>
                                    <li class="d-flex gap-2 mb-2">
                                        <i class="fa-solid fa-check text-teal mt-1"></i>
                                        <span>Positive feedback is welcome too — recognize good service.</span>
                                    </li>
                                    <li class="d-flex gap-2 mb-2">
                                        <i class="fa-solid fa-check text-teal mt-1"></i>
                                        <span>Use the rating stars for quick quantitative feedback.</span>
                                    </li>
                                    <li class="d-flex gap-2">
                                        <i class="fa-solid fa-check text-teal mt-1"></i>
                                        <span>If it's an actionable concern, submit a complaint instead.</span>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div class="panel">
                            <div class="panel-head">
                                <h3><i class="fa-solid fa-lightbulb me-2 text-warning"></i>Complaint vs Feedback</h3>
                            </div>
                            <div class="panel-body" style="font-size:.85rem;">
                                <div class="mb-2"><strong>Use Feedback for:</strong> ideas, praise, general suggestions, satisfaction ratings.</div>
                                <div><strong>Use a Complaint for:</strong> specific issues needing an official response and resolution.</div>
                                <a href="<?= APP_URL ?>/user/complaints/submit.php"
                                   class="btn btn-outline-primary btn-sm mt-3 w-100">
                                    <i class="fa-solid fa-circle-plus me-1"></i> Submit a Complaint Instead
                                </a>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fa-solid fa-paper-plane me-2"></i> Submit Feedback
                            </button>
                            <a href="<?= APP_URL ?>/user/feedback/index.php"
                               class="btn btn-light border">
                                Cancel
                            </a>
                        </div>
                    </div>
                </div>
            </form>

        </main>
    </div>
</div>

<script>
(function () {
    const picker   = document.getElementById('starPicker');
    const hidden   = document.getElementById('ratingValue');
    const label    = document.getElementById('ratingLabel');
    const clearBtn = document.getElementById('clearRating');
    const msg      = document.getElementById('message');
    const counter  = document.getElementById('msgCount');

    if (!picker || !hidden) return;
    const stars = picker.querySelectorAll('i');
    const words = ['', 'Poor', 'Fair', 'Good', 'Very Good', 'Excellent'];
    let current = parseInt(hidden.value, 10) || 0;

    function paint(n) {
        stars.forEach((s, idx) => {
            s.style.color = idx < n ? '#F59E0B' : '#CBD5E1';
        });
        label.textContent = n > 0 ? words[n] + ' (' + n + '/5)' : '';
        clearBtn.style.display = n > 0 ? '' : 'none';
    }
    paint(current);

    stars.forEach(s => {
        s.addEventListener('mouseenter', () => paint(parseInt(s.dataset.value, 10)));
        s.addEventListener('click',      () => {
            current = parseInt(s.dataset.value, 10);
            hidden.value = current;
            paint(current);
        });
    });
    picker.addEventListener('mouseleave', () => paint(current));

    clearBtn.addEventListener('click', () => {
        current = 0;
        hidden.value = 0;
        paint(0);
    });

    if (msg && counter) {
        const update = () => counter.textContent = msg.value.length + ' / 3000';
        msg.addEventListener('input', update);
        update();
    }
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>