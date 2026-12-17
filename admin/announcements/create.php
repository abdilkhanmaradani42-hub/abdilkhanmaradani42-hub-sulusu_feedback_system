<?php
/**
 * admin/announcements/create.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$old    = $_SESSION['ann_old']    ?? [];
$errors = $_SESSION['ann_errors'] ?? [];
unset($_SESSION['ann_old'], $_SESSION['ann_errors']);

$page_title      = 'Create Announcement';
$page_breadcrumb = 'Admin / Announcements / Create';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Create Announcement';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1>Create Announcement</h1>
                    <p>Publish news and updates visible on every student and faculty dashboard.</p>
                </div>
                <a href="<?= APP_URL ?>/admin/announcements/index.php" class="btn btn-outline-primary btn-sm">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Announcements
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

            <form action="save.php" method="POST" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="">

                <div class="row g-4">

                    <div class="col-lg-8">
                        <div class="panel">
                            <div class="panel-head">
                                <h3><i class="fa-solid fa-bullhorn me-2 text-indigo"></i>Announcement Content</h3>
                            </div>
                            <div class="panel-body">

                                <div class="mb-3">
                                    <label for="title" class="form-label">
                                        Title <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control" id="title" name="title"
                                           maxlength="255" required
                                           placeholder="e.g. Enrollment for 2nd Semester Opens Nov 15"
                                           value="<?= e($old['title'] ?? '') ?>">
                                </div>

                                <div class="mb-0">
                                    <label for="content" class="form-label">
                                        Content <span class="text-danger">*</span>
                                    </label>
                                    <textarea class="form-control" id="content" name="content"
                                              rows="10" required minlength="20" maxlength="5000"
                                              placeholder="Write the announcement body here. Use clear, professional language."><?= e($old['content'] ?? '') ?></textarea>
                                    <div class="form-text d-flex justify-content-between">
                                        <span>Minimum 20 characters.</span>
                                        <span id="contentCount">0 / 5000</span>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="panel">
                            <div class="panel-head">
                                <h3><i class="fa-solid fa-sliders me-2 text-indigo"></i>Publishing</h3>
                            </div>
                            <div class="panel-body">

                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" role="switch"
                                           name="is_published" id="is_published" value="1"
                                           <?= !isset($old['is_published']) || (int)$old['is_published'] === 1 ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="is_published">
                                        Publish immediately
                                    </label>
                                    <div class="form-text">
                                        Uncheck to save as a <strong>draft</strong> — users won't see it until you publish.
                                    </div>
                                </div>

                                <div class="mb-0">
                                    <label for="expires_at" class="form-label">
                                        Expiry Date <small class="text-muted-2">(optional)</small>
                                    </label>
                                    <input type="datetime-local" class="form-control" id="expires_at" name="expires_at"
                                           value="<?= e($old['expires_at'] ?? '') ?>">
                                    <div class="form-text">
                                        Leave blank for a permanent announcement. After this date, the announcement is hidden from users.
                                    </div>
                                </div>

                            </div>
                        </div>

                        <div class="panel">
                            <div class="panel-head">
                                <h3><i class="fa-solid fa-lightbulb me-2 text-warning"></i>Tips</h3>
                            </div>
                            <div class="panel-body" style="font-size:.86rem;">
                                <ul class="list-unstyled mb-0">
                                    <li class="d-flex gap-2 mb-2">
                                        <i class="fa-solid fa-check text-teal mt-1"></i>
                                        <span>Use a clear, descriptive title.</span>
                                    </li>
                                    <li class="d-flex gap-2 mb-2">
                                        <i class="fa-solid fa-check text-teal mt-1"></i>
                                        <span>Include dates, deadlines, and contacts if relevant.</span>
                                    </li>
                                    <li class="d-flex gap-2">
                                        <i class="fa-solid fa-check text-teal mt-1"></i>
                                        <span>Set an expiry so outdated announcements hide automatically.</span>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fa-solid fa-paper-plane me-2"></i> Create Announcement
                            </button>
                            <a href="<?= APP_URL ?>/admin/announcements/index.php"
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
document.addEventListener('DOMContentLoaded', function () {
    const ta = document.getElementById('content');
    const counter = document.getElementById('contentCount');
    if (!ta || !counter) return;
    const update = () => counter.textContent = ta.value.length + ' / 5000';
    ta.addEventListener('input', update);
    update();
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>