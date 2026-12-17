<?php
/**
 * admin/announcements/edit.php
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Invalid announcement.');
    redirect(APP_URL . '/admin/announcements/index.php');
}

$stmt = $pdo->prepare(
    "SELECT id, title, content, is_published, expires_at FROM announcements WHERE id = ? LIMIT 1"
);
$stmt->execute([$id]);
$a = $stmt->fetch();

if (!$a) {
    set_flash('error', 'Announcement not found.');
    redirect(APP_URL . '/admin/announcements/index.php');
}

/* Preserve from session if previously errored */
$old    = $_SESSION['ann_old']    ?? [];
$errors = $_SESSION['ann_errors'] ?? [];
unset($_SESSION['ann_old'], $_SESSION['ann_errors']);

$formTitle   = $old['title']       ?? $a['title'];
$formContent = $old['content']     ?? $a['content'];
$formPub     = isset($old['is_published']) ? (int)$old['is_published'] : (int)$a['is_published'];

$formExpires = $old['expires_at'] ?? '';
if ($formExpires === '' && !empty($a['expires_at'])) {
    $formExpires = date('Y-m-d\TH:i', strtotime($a['expires_at']));
}

$page_title      = 'Edit Announcement';
$page_breadcrumb = 'Admin / Announcements / Edit';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Edit Announcement';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1>Edit Announcement</h1>
                    <p>Update the content, publishing state, or expiry of this announcement.</p>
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
                <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">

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
                                           value="<?= e($formTitle) ?>">
                                </div>

                                <div class="mb-0">
                                    <label for="content" class="form-label">
                                        Content <span class="text-danger">*</span>
                                    </label>
                                    <textarea class="form-control" id="content" name="content"
                                              rows="10" required minlength="20" maxlength="5000"><?= e($formContent) ?></textarea>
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
                                           <?= $formPub === 1 ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="is_published">
                                        Published
                                    </label>
                                    <div class="form-text">
                                        Uncheck to hide it from users while you edit.
                                    </div>
                                </div>

                                <div class="mb-0">
                                    <label for="expires_at" class="form-label">
                                        Expiry Date <small class="text-muted-2">(optional)</small>
                                    </label>
                                    <input type="datetime-local" class="form-control" id="expires_at" name="expires_at"
                                           value="<?= e($formExpires) ?>">
                                    <div class="form-text">
                                        Leave blank for a permanent announcement.
                                    </div>
                                </div>

                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fa-solid fa-floppy-disk me-2"></i> Save Changes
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