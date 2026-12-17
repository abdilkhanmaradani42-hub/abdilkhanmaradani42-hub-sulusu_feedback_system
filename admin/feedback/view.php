<?php
/**
 * admin/feedback/view.php — Feedback Detail (Admin)
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$adminId = (int) current_admin()['id'];
$id      = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    set_flash('error', 'Invalid feedback ID.');
    redirect(APP_URL . '/admin/feedback/index.php');
}

$stmt = $pdo->prepare(
    "SELECT f.*,
            CONCAT(u.first_name,' ',u.last_name) AS submitter,
            u.user_type, u.school_id, u.email, u.college, u.contact_number
     FROM feedback f
     LEFT JOIN users u ON u.id = f.user_id
     WHERE f.id = ?
     LIMIT 1"
);
$stmt->execute([$id]);
$f = $stmt->fetch();

if (!$f) {
    set_flash('error', 'Feedback not found.');
    redirect(APP_URL . '/admin/feedback/index.php');
}

/* Mark as read (auto-advance from 'new' to 'reviewed' when opened by an admin) */
if ($f['status'] === 'new') {
    $pdo->prepare("UPDATE feedback SET status = 'reviewed' WHERE id = ?")->execute([$id]);
    $f['status'] = 'reviewed';

    $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('admin', ?, 'feedback_viewed', ?, ?)"
    )->execute([
        $adminId,
        "Opened feedback #{$id} (auto-marked reviewed)",
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}

function fb_badge($status) {
    $map = ['new' => 'info', 'reviewed' => 'success', 'archived' => 'secondary'];
    return '<span class="badge bg-' . ($map[$status] ?? 'secondary') . '">' . ucfirst($status) . '</span>';
}

$page_title      = 'Feedback Detail';
$page_breadcrumb = 'Admin / Feedback / ' . $f['id'];
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Feedback Detail';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="mb-3">
                <a href="<?= APP_URL ?>/admin/feedback/index.php"
                   class="text-decoration-none small text-muted-2">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Feedback
                </a>
            </div>

            <div class="row g-4">

                <div class="col-lg-8">
                    <div class="panel">
                        <div class="panel-body">
                            <div class="small text-muted-2 mb-1">
                                <i class="fa-regular fa-hashtag me-1"></i> Feedback #<?= (int)$f['id'] ?>
                            </div>
                            <h1 style="font-family:'Poppins',sans-serif;font-weight:700;font-size:1.4rem;margin-bottom:.5rem;">
                                <?= e($f['subject']) ?>
                            </h1>
                            <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                                <span class="badge bg-indigo-soft text-indigo"><?= e($f['category']) ?></span>
                                <?= fb_badge($f['status']) ?>
                                <span class="text-muted-2 small">
                                    <i class="fa-regular fa-calendar me-1"></i>
                                    <?= e(format_date($f['created_at'], true)) ?>
                                </span>
                            </div>

                            <?php if ((int)$f['rating'] > 0): ?>
                                <div class="mb-3 p-3 rounded-3" style="background:var(--bg-soft);border:1px solid var(--border);">
                                    <div class="small text-muted-2 mb-1">Rating Given</div>
                                    <div style="font-size:1.3rem;color:#F59E0B;">
                                        <?php for ($s = 1; $s <= 5; $s++): ?>
                                            <i class="fa-<?= $s <= (int)$f['rating'] ? 'solid' : 'regular' ?> fa-star"></i>
                                        <?php endfor; ?>
                                        <span class="ms-2 fw-bold" style="font-size:1rem;color:var(--text-dark);">
                                            <?= (int)$f['rating'] ?>.0
                                        </span>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="small text-muted-2 mb-2 text-uppercase fw-bold"
                                 style="letter-spacing:.08em;font-size:.7rem;">Message</div>
                            <div style="white-space:pre-wrap;line-height:1.7;"><?= e($f['message']) ?></div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">

                    <!-- Submitter card -->
                    <div class="panel">
                        <div class="panel-head"><h3><i class="fa-solid fa-user me-2 text-indigo"></i>Submitter</h3></div>
                        <div class="panel-body small">
                            <div class="mb-2">
                                <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Name</div>
                                <div class="fw-semibold"><?= e($f['submitter'] ?: '—') ?></div>
                            </div>
                            <div class="mb-2">
                                <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Role</div>
                                <div class="fw-semibold text-capitalize"><?= e($f['user_type'] ?: '—') ?></div>
                            </div>
                            <div class="mb-2">
                                <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">ID Number</div>
                                <div class="fw-semibold"><?= e($f['school_id'] ?: '—') ?></div>
                            </div>
                            <div class="mb-2">
                                <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">College / Dept</div>
                                <div class="fw-semibold"><?= e($f['college'] ?: '—') ?></div>
                            </div>
                            <div class="mb-2">
                                <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Email</div>
                                <div class="fw-semibold"><?= e($f['email'] ?: '—') ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="panel">
                        <div class="panel-head"><h3><i class="fa-solid fa-sliders me-2 text-indigo"></i>Actions</h3></div>
                        <div class="panel-body">

                            <form action="update.php" method="POST" class="mb-3">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                                <label class="form-label small">Change Status</label>
                                <div class="d-flex gap-2 mb-2">
                                    <select name="status" class="form-select">
                                        <option value="new"      <?= $f['status']==='new'      ? 'selected' : '' ?>>New</option>
                                        <option value="reviewed" <?= $f['status']==='reviewed' ? 'selected' : '' ?>>Reviewed</option>
                                        <option value="archived" <?= $f['status']==='archived' ? 'selected' : '' ?>>Archived</option>
                                    </select>
                                    <button class="btn btn-primary" type="submit">
                                        <i class="fa-solid fa-floppy-disk"></i>
                                    </button>
                                </div>
                            </form>

                            <?php if ($f['status'] !== 'reviewed'): ?>
                                <form action="update.php" method="POST" class="d-grid mb-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                                    <input type="hidden" name="status" value="reviewed">
                                    <button class="btn btn-success">
                                        <i class="fa-solid fa-check me-1"></i> Mark as Reviewed
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php if ($f['status'] !== 'archived'): ?>
                                <form action="update.php" method="POST" class="d-grid mb-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                                    <input type="hidden" name="status" value="archived">
                                    <button class="btn btn-outline-secondary">
                                        <i class="fa-solid fa-box-archive me-1"></i> Archive Feedback
                                    </button>
                                </form>
                            <?php endif; ?>

                            <hr>

                            <p class="small text-muted-2 mb-0">
                                <i class="fa-solid fa-info-circle me-1"></i>
                                Feedback does not require a formal reply. Use the status to indicate whether it's been seen.
                            </p>

                        </div>
                    </div>

                </div>
            </div>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>