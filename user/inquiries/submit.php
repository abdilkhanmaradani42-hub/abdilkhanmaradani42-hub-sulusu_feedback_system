<?php
/**
 * user/inquiries/submit.php — Submit Inquiry
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

$u = current_user();

$old    = $_SESSION['inquiry_old']    ?? [];
$errors = $_SESSION['inquiry_errors'] ?? [];
unset($_SESSION['inquiry_old'], $_SESSION['inquiry_errors']);

$inquiryCategories = [
    'General Inquiry',
    'Admission & Enrollment',
    'Academic Records',
    'Tuition & Payment',
    'Scholarships',
    'Student Services',
    'Faculty Concerns',
    'Library',
    'Laboratory',
    'ICT / System Access',
    'Graduation',
    'Document Request',
    'Other',
];

$page_title      = 'Submit Inquiry';
$page_breadcrumb = 'Home / Inquiries / Submit';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/user_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Submit Inquiry';
        include __DIR__ . '/../../includes/user_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1>Ask a Question</h1>
                    <p>Send a general inquiry. Authorized personnel will respond within the system.</p>
                </div>
                <a href="<?= APP_URL ?>/user/inquiries/index.php" class="btn btn-outline-primary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> My Inquiries
                </a>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <strong><i class="fa-solid fa-circle-exclamation me-2"></i>Please correct the following:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="store.php" method="POST" novalidate>
                <?= csrf_field() ?>

                <div class="row g-4">

                    <div class="col-lg-8">
                        <div class="panel">
                            <div class="panel-head">
                                <h3><i class="fa-solid fa-circle-question me-2 text-indigo"></i>Inquiry Details</h3>
                            </div>
                            <div class="panel-body">

                                <div class="mb-3">
                                    <label for="category" class="form-label">
                                        Inquiry Category <span class="text-danger">*</span>
                                    </label>
                                    <select class="form-select" id="category" name="category" required>
                                        <option value="">— Select a category —</option>
                                        <?php foreach ($inquiryCategories as $cat): ?>
                                            <option value="<?= e($cat) ?>"
                                                <?= ($old['category'] ?? '') === $cat ? 'selected' : '' ?>>
                                                <?= e($cat) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="subject" class="form-label">
                                        Subject <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control" id="subject" name="subject"
                                           maxlength="255" required
                                           placeholder="e.g. How do I request an official transcript?"
                                           value="<?= e($old['subject'] ?? '') ?>">
                                </div>

                                <div class="mb-0">
                                    <label for="message" class="form-label">
                                        Your Question <span class="text-danger">*</span>
                                    </label>
                                    <textarea class="form-control" id="message" name="message"
                                              rows="7" required minlength="10" maxlength="3000"
                                              placeholder="Describe your question clearly. Include any relevant details such as your ID number, the office involved, or dates."><?= e($old['message'] ?? '') ?></textarea>
                                    <div class="form-text d-flex justify-content-between">
                                        <span>Minimum 10 characters.</span>
                                        <span id="msgCount">0 / 3000</span>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">

                        <div class="panel">
                            <div class="panel-head">
                                <h3><i class="fa-solid fa-circle-info me-2 text-teal"></i>When to Use</h3>
                            </div>
                            <div class="panel-body" style="font-size:.88rem;">
                                <div class="mb-2"><strong class="text-success">Use Inquiry for:</strong> questions, clarifications, and information requests.</div>
                                <div class="mb-2"><strong class="text-warning">Use Feedback for:</strong> suggestions, praise, evaluations.</div>
                                <div><strong class="text-danger">Use Complaint for:</strong> specific issues needing official resolution.</div>
                            </div>
                        </div>

                        <div class="panel">
                            <div class="panel-head">
                                <h3><i class="fa-solid fa-lightbulb me-2 text-warning"></i>Tips</h3>
                            </div>
                            <div class="panel-body">
                                <ul class="list-unstyled mb-0" style="font-size:.86rem;">
                                    <li class="d-flex gap-2 mb-2">
                                        <i class="fa-solid fa-check text-teal mt-1"></i>
                                        <span>Choose the right category so your inquiry reaches the correct office.</span>
                                    </li>
                                    <li class="d-flex gap-2 mb-2">
                                        <i class="fa-solid fa-check text-teal mt-1"></i>
                                        <span>Include your ID number if the question involves your records.</span>
                                    </li>
                                    <li class="d-flex gap-2">
                                        <i class="fa-solid fa-check text-teal mt-1"></i>
                                        <span>Keep it to a single topic per inquiry for faster response.</span>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fa-solid fa-paper-plane me-2"></i> Send Inquiry
                            </button>
                            <a href="<?= APP_URL ?>/user/inquiries/index.php" class="btn btn-light border">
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
document.addEventListener('DOMContentLoaded', function () {
    const msg = document.getElementById('message');
    const counter = document.getElementById('msgCount');
    if (!msg || !counter) return;
    const update = () => counter.textContent = msg.value.length + ' / 3000';
    msg.addEventListener('input', update);
    update();
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>