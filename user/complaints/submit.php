<?php
/**
 * user/complaints/submit.php — Complaint Submission Form
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

$u = current_user();
$userId = (int) $u['id'];

/* ---------- Load active categories & departments ---------- */
$categories = $pdo->query(
    "SELECT id, name FROM complaint_categories WHERE is_active = 1 ORDER BY name ASC"
)->fetchAll();

$departments = $pdo->query(
    "SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name ASC"
)->fetchAll();

/* ---------- Preserve form values on error (from session) ---------- */
$old    = $_SESSION['complaint_old']    ?? [];
$errors = $_SESSION['complaint_errors'] ?? [];
unset($_SESSION['complaint_old'], $_SESSION['complaint_errors']);

$page_title      = 'Submit Complaint';
$page_breadcrumb = 'Home / Complaints / Submit';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">

    <?php include __DIR__ . '/../../includes/user_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Submit a Complaint';
        include __DIR__ . '/../../includes/user_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <!-- Page header -->
            <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1>Submit a Complaint</h1>
                    <p>Fill out the form below. Fields marked <span class="text-danger">*</span> are required.</p>
                </div>
                <a href="<?= APP_URL ?>/user/complaints/index.php" class="btn btn-outline-primary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to My Complaints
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

            <form action="store.php" method="POST" enctype="multipart/form-data" novalidate>
                <?= csrf_field() ?>

                <div class="row g-4">

                    <!-- LEFT: Main form -->
                    <div class="col-lg-8">
                        <div class="panel">
                            <div class="panel-head">
                                <h3><i class="fa-solid fa-file-lines me-2 text-indigo"></i>Complaint Details</h3>
                            </div>
                            <div class="panel-body">

                                <!-- Title -->
                                <div class="mb-3">
                                    <label for="title" class="form-label">
                                        Complaint Title <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control" id="title" name="title"
                                           maxlength="255" required
                                           placeholder="e.g. Broken air conditioning in Room 204"
                                           value="<?= e($old['title'] ?? '') ?>">
                                    <div class="form-text">Briefly describe your concern in one line.</div>
                                </div>

                                <!-- Category + Department -->
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label for="category_id" class="form-label">
                                            Category <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="category_id" name="category_id" required>
                                            <option value="">— Select a category —</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?= (int)$cat['id'] ?>"
                                                    <?= (isset($old['category_id']) && (int)$old['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                                                    <?= e($cat['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="department_id" class="form-label">
                                            Concerned Department / Office <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="department_id" name="department_id" required>
                                            <option value="">— Select a department —</option>
                                            <?php foreach ($departments as $dep): ?>
                                                <option value="<?= (int)$dep['id'] ?>"
                                                    <?= (isset($old['department_id']) && (int)$old['department_id'] === (int)$dep['id']) ? 'selected' : '' ?>>
                                                    <?= e($dep['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Priority -->
                                <div class="mb-3">
                                    <label class="form-label d-block">
                                        Priority Level <span class="text-danger">*</span>
                                    </label>
                                    <?php
                                    $priorities = [
                                        'low'    => ['Low',    'secondary', 'Not urgent. General concern.'],
                                        'normal' => ['Normal', 'primary',   'Standard concern requiring attention.'],
                                        'high'   => ['High',   'warning',   'Serious concern needing quick action.'],
                                        'urgent' => ['Urgent', 'danger',    'Immediate attention required.'],
                                    ];
                                    $currentPriority = $old['priority'] ?? 'normal';
                                    ?>
                                    <div class="row g-2">
                                        <?php foreach ($priorities as $val => $meta): ?>
                                            <div class="col-6 col-md-3">
                                                <input type="radio" class="btn-check" name="priority"
                                                       id="prio_<?= $val ?>" value="<?= $val ?>"
                                                       autocomplete="off"
                                                       <?= $currentPriority === $val ? 'checked' : '' ?>>
                                                <label class="btn btn-outline-<?= $meta[1] ?> w-100 py-2"
                                                       for="prio_<?= $val ?>">
                                                    <span class="d-block fw-semibold"><?= $meta[0] ?></span>
                                                    <small class="d-block opacity-75" style="font-size:.68rem;">
                                                        <?= $meta[2] ?>
                                                    </small>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <!-- Description -->
                                <div class="mb-3">
                                    <label for="description" class="form-label">
                                        Complaint Description <span class="text-danger">*</span>
                                    </label>
                                    <textarea class="form-control" id="description" name="description"
                                              rows="7" required minlength="20" maxlength="5000"
                                              placeholder="Describe your complaint in detail. Include what happened, when, where, and who was involved (if applicable)."><?= e($old['description'] ?? '') ?></textarea>
                                    <div class="form-text d-flex justify-content-between">
                                        <span>Minimum 20 characters. Be as specific as possible.</span>
                                        <span id="descCount">0 / 5000</span>
                                    </div>
                                </div>

                                <!-- Attachment -->
                                <div class="mb-0">
                                    <label for="attachment" class="form-label">
                                        Supporting Attachment <small class="text-muted-2">(optional)</small>
                                    </label>
                                    <input type="file" class="form-control" id="attachment" name="attachment"
                                           accept=".jpg,.jpeg,.png,.pdf">
                                    <div class="form-text">
                                        Allowed: JPG, JPEG, PNG, PDF &bull; Max size: <strong>5 MB</strong>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                    <!-- RIGHT: Guidelines + Submit -->
                    <div class="col-lg-4">
                        <div class="panel">
                            <div class="panel-head">
                                <h3><i class="fa-solid fa-circle-info me-2 text-teal"></i>Submission Guidelines</h3>
                            </div>
                            <div class="panel-body">
                                <ul class="list-unstyled mb-0" style="font-size:.88rem;">
                                    <li class="d-flex gap-2 mb-2">
                                        <i class="fa-solid fa-check text-teal mt-1"></i>
                                        <span>Provide a clear, factual description of your concern.</span>
                                    </li>
                                    <li class="d-flex gap-2 mb-2">
                                        <i class="fa-solid fa-check text-teal mt-1"></i>
                                        <span>Attach evidence (photos, screenshots, PDFs) to speed up review.</span>
                                    </li>
                                    <li class="d-flex gap-2 mb-2">
                                        <i class="fa-solid fa-check text-teal mt-1"></i>
                                        <span>Select the correct category and department so the right office handles it.</span>
                                    </li>
                                    <li class="d-flex gap-2 mb-2">
                                        <i class="fa-solid fa-check text-teal mt-1"></i>
                                        <span>Keep responses professional. Abusive content may be rejected.</span>
                                    </li>
                                    <li class="d-flex gap-2">
                                        <i class="fa-solid fa-check text-teal mt-1"></i>
                                        <span>Save your reference number to track progress.</span>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div class="panel">
                            <div class="panel-head">
                                <h3><i class="fa-solid fa-shield-halved me-2 text-indigo"></i>Privacy Notice</h3>
                            </div>
                            <div class="panel-body" style="font-size:.85rem; color: var(--text-muted);">
                                Your complaint will be visible only to authorized university personnel.
                                Your identity will not be shared publicly.
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fa-solid fa-paper-plane me-2"></i> Submit Complaint
                            </button>
                            <a href="<?= APP_URL ?>/user/complaints/index.php"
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
// Live description character counter
document.addEventListener('DOMContentLoaded', function () {
    const ta = document.getElementById('description');
    const counter = document.getElementById('descCount');
    if (ta && counter) {
        const update = () => { counter.textContent = ta.value.length + ' / 5000'; };
        ta.addEventListener('input', update);
        update();
    }

    // Warn if user tries to leave with unsaved content
    let dirty = false;
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('input', () => dirty = true);
        form.addEventListener('submit', () => dirty = false);
        window.addEventListener('beforeunload', (e) => {
            if (dirty) { e.preventDefault(); e.returnValue = ''; }
        });
    }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>