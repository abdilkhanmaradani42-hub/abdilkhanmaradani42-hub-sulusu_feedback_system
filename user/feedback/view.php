<?php
/**
 * user/feedback/view.php — Feedback Detail (User)
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

$u      = current_user();
$userId = (int) $u['id'];
$id     = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    set_flash('error', 'Invalid feedback ID.');
    redirect(APP_URL . '/user/feedback/index.php');
}

$stmt = $pdo->prepare(
    "SELECT f.*, CONCAT(u.first_name,' ',u.last_name) AS submitter, u.user_type
     FROM feedback f
     INNER JOIN users u ON u.id = f.user_id
     WHERE f.id = ? AND f.user_id = ?
     LIMIT 1"
);
$stmt->execute([$id, $userId]);
$f = $stmt->fetch();

if (!$f) {
    set_flash('error', 'Feedback not found.');
    redirect(APP_URL . '/user/feedback/index.php');
}

function fb_badge($status) {
    $map = ['new' => 'info', 'reviewed' => 'success', 'archived' => 'secondary'];
    return '<span class="badge bg-' . ($map[$status] ?? 'secondary') . '">' . ucfirst($status) . '</span>';
}

$page_title      = 'Feedback Detail';
$page_breadcrumb = 'Home / Feedback / ' . $f['id'];
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/user_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Feedback Detail';
        include __DIR__ . '/../../includes/user_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="mb-3">
                <a href="<?= APP_URL ?>/user/feedback/index.php"
                   class="text-decoration-none small text-muted-2">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to My Feedback
                </a>
            </div>

            <div class="row justify-content-center">
                <div class="col-lg-9">

                    <div class="panel">
                        <div class="panel-body">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                                <div>
                                    <div class="small text-muted-2 mb-1">
                                        <i class="fa-regular fa-hashtag me-1"></i> Feedback #<?= (int)$f['id'] ?>
                                    </div>
                                    <h1 style="font-family:'Poppins',sans-serif;font-weight:700;font-size:1.4rem;margin-bottom:.5rem;">
                                        <?= e($f['subject']) ?>
                                    </h1>
                                    <div class="d-flex flex-wrap gap-2 align-items-center">
                                        <span class="badge bg-indigo-soft text-indigo"><?= e($f['category']) ?></span>
                                        <?= fb_badge($f['status']) ?>
                                        <span class="text-muted-2 small">
                                            <i class="fa-regular fa-calendar me-1"></i>
                                            <?= e(format_date($f['created_at'], true)) ?>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <?php if ((int)$f['rating'] > 0): ?>
                                <div class="mb-3 p-3 rounded-3" style="background:var(--bg-soft);border:1px solid var(--border);">
                                    <div class="small text-muted-2 mb-1">Your Rating</div>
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

                    <?php if ($f['status'] === 'archived'): ?>
                        <div class="alert alert-secondary">
                            <i class="fa-solid fa-box-archive me-2"></i>
                            This feedback has been archived and is no longer being actively reviewed.
                        </div>
                    <?php endif; ?>

                </div>
            </div>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>