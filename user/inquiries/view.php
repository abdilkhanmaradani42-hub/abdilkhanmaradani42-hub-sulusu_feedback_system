<?php
/**
 * user/inquiries/view.php — Inquiry Detail (User)
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

$u      = current_user();
$userId = (int) $u['id'];
$id     = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    set_flash('error', 'Invalid inquiry.');
    redirect(APP_URL . '/user/inquiries/index.php');
}

$stmt = $pdo->prepare(
    "SELECT i.*, CONCAT(u.first_name,' ',u.last_name) AS submitter, u.user_type, u.school_id
     FROM inquiries i
     INNER JOIN users u ON u.id = i.user_id
     WHERE i.id = ? AND i.user_id = ?
     LIMIT 1"
);
$stmt->execute([$id, $userId]);
$i = $stmt->fetch();

if (!$i) {
    set_flash('error', 'Inquiry not found.');
    redirect(APP_URL . '/user/inquiries/index.php');
}

/* Responses */
$respStmt = $pdo->prepare(
    "SELECT r.id, r.message, r.created_at,
            a.first_name AS a_first, a.last_name AS a_last,
            a.profile_picture AS a_avatar, a.role AS a_role
     FROM inquiry_responses r
     LEFT JOIN admins a ON a.id = r.admin_id
     WHERE r.inquiry_id = ?
     ORDER BY r.created_at ASC"
);
$respStmt->execute([$id]);
$responses = $respStmt->fetchAll();

function inq_badge($status) {
    $map = ['new' => 'info', 'answered' => 'success', 'closed' => 'secondary'];
    return '<span class="badge bg-' . ($map[$status] ?? 'secondary') . '">' . ucfirst($status) . '</span>';
}
function initials2($f, $l) { return strtoupper(substr((string)$f, 0, 1) . substr((string)$l, 0, 1)); }

$page_title      = 'Inquiry INQ-' . str_pad((string)$i['id'], 5, '0', STR_PAD_LEFT);
$page_breadcrumb = 'Home / Inquiries / View';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/user_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Inquiry Detail';
        include __DIR__ . '/../../includes/user_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="mb-3">
                <a href="<?= APP_URL ?>/user/inquiries/index.php"
                   class="text-decoration-none small text-muted-2">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to My Inquiries
                </a>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">

                    <!-- Header + message -->
                    <div class="panel">
                        <div class="panel-body">
                            <div class="small text-muted-2 mb-1">
                                <i class="fa-regular fa-hashtag me-1"></i>
                                INQ-<?= str_pad((string)$i['id'], 5, '0', STR_PAD_LEFT) ?>
                            </div>
                            <h1 style="font-family:'Poppins',sans-serif;font-weight:700;font-size:1.35rem;margin-bottom:.5rem;">
                                <?= e($i['subject']) ?>
                            </h1>
                            <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                                <span class="badge bg-indigo-soft text-indigo"><?= e($i['category']) ?></span>
                                <?= inq_badge($i['status']) ?>
                                <span class="text-muted-2 small">
                                    <i class="fa-regular fa-calendar me-1"></i>
                                    <?= e(format_date($i['created_at'], true)) ?>
                                </span>
                            </div>
                            <div class="small text-muted-2 mb-2 text-uppercase fw-bold"
                                 style="letter-spacing:.08em;font-size:.7rem;">Your Question</div>
                            <div style="white-space:pre-wrap;line-height:1.7;"><?= e($i['message']) ?></div>
                        </div>
                    </div>

                    <!-- Responses -->
                    <div class="panel">
                        <div class="panel-head">
                            <h3><i class="fa-regular fa-comments me-2 text-indigo"></i>Responses</h3>
                            <span class="badge bg-light text-dark"><?= count($responses) ?></span>
                        </div>
                        <div class="panel-body">
                            <?php if (empty($responses)): ?>
                                <div class="empty-state" style="padding:2rem 1rem;">
                                    <i class="fa-regular fa-comment-dots"></i>
                                    <p>No response yet. Authorized personnel will respond soon.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($responses as $r): ?>
                                    <div class="d-flex gap-3 mb-4">
                                        <div class="flex-shrink-0">
                                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center"
                                                 style="width:42px;height:42px;font-weight:700;font-size:.85rem;color:#fff;background:var(--modern-teal);">
                                                <?php
                                                $av = $r['a_avatar'] ?? '';
                                                $avPath = __DIR__ . '/../../uploads/profiles/' . $av;
                                                ?>
                                                <?php if ($av && file_exists($avPath)): ?>
                                                    <img src="<?= APP_URL ?>/uploads/profiles/<?= e($av) ?>"
                                                         style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="Avatar">
                                                <?php else: ?>
                                                    <?= e(initials2($r['a_first'], $r['a_last'])) ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1" style="min-width:0;">
                                            <div class="d-flex align-items-center gap-2 mb-1">
                                                <span class="fw-semibold small">
                                                    <?= e(trim($r['a_first'] . ' ' . $r['a_last'])) ?>
                                                </span>
                                                <span class="badge bg-teal-soft text-teal" style="font-size:.68rem;">Administrator</span>
                                                <small class="text-muted-2"><?= e(format_date($r['created_at'], true)) ?></small>
                                            </div>
                                            <div class="p-3 rounded-3"
                                                 style="background:rgba(20,184,166,.06);border:1px solid var(--border);white-space:pre-wrap;line-height:1.6;font-size:.92rem;">
                                                <?= e($r['message']) ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <?php if ($i['status'] === 'closed'): ?>
                                <div class="alert alert-secondary mb-0">
                                    <i class="fa-solid fa-lock me-2"></i>
                                    This inquiry has been closed. If you have a new question, please submit a new inquiry.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

                <div class="col-lg-4">
                    <div class="panel">
                        <div class="panel-head"><h3><i class="fa-solid fa-circle-info me-2 text-indigo"></i>Summary</h3></div>
                        <div class="panel-body small">
                            <div class="mb-2">
                                <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Reference No.</div>
                                <div class="fw-semibold">INQ-<?= str_pad((string)$i['id'], 5, '0', STR_PAD_LEFT) ?></div>
                            </div>
                            <div class="mb-2">
                                <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Category</div>
                                <div class="fw-semibold"><?= e($i['category']) ?></div>
                            </div>
                            <div class="mb-2">
                                <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Status</div>
                                <div><?= inq_badge($i['status']) ?></div>
                            </div>
                            <div class="mb-2">
                                <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Responses</div>
                                <div class="fw-semibold"><?= count($responses) ?></div>
                            </div>
                            <div class="mb-2">
                                <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Sent</div>
                                <div class="fw-semibold"><?= e(format_date($i['created_at'], true)) ?></div>
                            </div>
                            <div>
                                <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Last Update</div>
                                <div class="fw-semibold"><?= e(format_date($i['updated_at'], true)) ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <a href="<?= APP_URL ?>/user/inquiries/submit.php" class="btn btn-primary">
                            <i class="fa-solid fa-circle-plus me-2"></i> Ask Another Question
                        </a>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>