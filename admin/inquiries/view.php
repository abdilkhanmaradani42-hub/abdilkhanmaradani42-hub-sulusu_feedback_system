<?php
/**
 * admin/inquiries/view.php — Inquiry Detail + Reply (Admin)
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$adminId = (int) current_admin()['id'];
$id      = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    set_flash('error', 'Invalid inquiry.');
    redirect(APP_URL . '/admin/inquiries/index.php');
}

$stmt = $pdo->prepare(
    "SELECT i.*,
            CONCAT(u.first_name,' ',u.last_name) AS submitter,
            u.user_type, u.school_id, u.email, u.college, u.contact_number
     FROM inquiries i
     LEFT JOIN users u ON u.id = i.user_id
     WHERE i.id = ?
     LIMIT 1"
);
$stmt->execute([$id]);
$i = $stmt->fetch();

if (!$i) {
    set_flash('error', 'Inquiry not found.');
    redirect(APP_URL . '/admin/inquiries/index.php');
}

/* Responses */
$respStmt = $pdo->prepare(
    "SELECT r.id, r.message, r.created_at,
            a.first_name AS a_first, a.last_name AS a_last,
            a.profile_picture AS a_avatar, a.role AS a_role,
            a.id AS admin_id
     FROM inquiry_responses r
     LEFT JOIN admins a ON a.id = r.admin_id
     WHERE r.inquiry_id = ?
     ORDER BY r.created_at ASC"
);
$respStmt->execute([$id]);
$responses = $respStmt->fetchAll();

/* User info for the original message */
$stmt2 = $pdo->prepare("SELECT first_name, last_name, profile_picture FROM users WHERE id = ?");
$stmt2->execute([(int)$i['user_id']]);
$submitterInfo = $stmt2->fetch();

function inq_badge($status) {
    $map = ['new' => 'info', 'answered' => 'success', 'closed' => 'secondary'];
    return '<span class="badge bg-' . ($map[$status] ?? 'secondary') . '">' . ucfirst($status) . '</span>';
}
function initials3($f, $l) { return strtoupper(substr((string)$f, 0, 1) . substr((string)$l, 0, 1)); }

$page_title      = 'Inquiry INQ-' . str_pad((string)$i['id'], 5, '0', STR_PAD_LEFT);
$page_breadcrumb = 'Admin / Inquiries / View';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Inquiry Detail';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="mb-3">
                <a href="<?= APP_URL ?>/admin/inquiries/index.php"
                   class="text-decoration-none small text-muted-2">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Inquiries
                </a>
            </div>

            <div class="row g-4">

                <div class="col-lg-8">

                    <!-- Header + original message (shown as user bubble) -->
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
                        </div>
                    </div>

                    <!-- Conversation -->
                    <div class="panel">
                        <div class="panel-head">
                            <h3><i class="fa-regular fa-comments me-2 text-indigo"></i>Conversation</h3>
                        </div>
                        <div class="panel-body">

                            <!-- Original question (user bubble) -->
                            <div class="d-flex gap-3 mb-4">
                                <div class="flex-shrink-0">
                                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center"
                                         style="width:42px;height:42px;font-weight:700;font-size:.85rem;color:#fff;background:var(--electric-indigo);">
                                        <?php
                                        $uAvatar = $submitterInfo['profile_picture'] ?? '';
                                        $uAvPath = __DIR__ . '/../../uploads/profiles/' . $uAvatar;
                                        ?>
                                        <?php if ($uAvatar && file_exists($uAvPath)): ?>
                                            <img src="<?= APP_URL ?>/uploads/profiles/<?= e($uAvatar) ?>"
                                                 style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="Avatar">
                                        <?php else: ?>
                                            <?= e(initials3($submitterInfo['first_name'] ?? '', $submitterInfo['last_name'] ?? '')) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="flex-grow-1" style="min-width:0;">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="fw-semibold small"><?= e($i['submitter']) ?></span>
                                        <span class="badge bg-indigo-soft text-indigo" style="font-size:.68rem;">
                                            <?= e(ucfirst($i['user_type'])) ?>
                                        </span>
                                        <small class="text-muted-2"><?= e(format_date($i['created_at'], true)) ?></small>
                                    </div>
                                    <div class="p-3 rounded-3"
                                         style="background:rgba(79,70,229,.05);border:1px solid var(--border);white-space:pre-wrap;line-height:1.6;font-size:.92rem;">
                                        <?= e($i['message']) ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Admin responses -->
                            <?php foreach ($responses as $r): ?>
                                <div class="d-flex gap-3 mb-4 flex-row-reverse">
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
                                                <?= e(initials3($r['a_first'], $r['a_last'])) ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1" style="min-width:0;">
                                        <div class="d-flex align-items-center justify-content-end gap-2 mb-1">
                                            <span class="fw-semibold small"><?= e(trim($r['a_first'] . ' ' . $r['a_last'])) ?></span>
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

                            <!-- Reply form -->
                            <?php if ($i['status'] !== 'closed'): ?>
                                <hr class="my-4">
                                <form action="respond.php" method="POST" novalidate>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="inquiry_id" value="<?= (int)$i['id'] ?>">

                                    <label for="message" class="form-label">
                                        <i class="fa-solid fa-reply me-1"></i> Your Response
                                    </label>
                                    <textarea class="form-control mb-2" id="message" name="message"
                                              rows="4" required minlength="2" maxlength="3000"
                                              placeholder="Type your answer to the inquiry…"></textarea>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted-2">
                                            <i class="fa-solid fa-shield-halved me-1"></i>
                                            The user will be notified and the inquiry auto-marked as Answered.
                                        </small>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fa-solid fa-paper-plane me-2"></i> Send Response
                                        </button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="alert alert-secondary mb-0 mt-3">
                                    <i class="fa-solid fa-lock me-2"></i>
                                    This inquiry is closed. Reopen it to send another response.
                                </div>
                            <?php endif; ?>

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
                                <div class="fw-semibold"><?= e($i['submitter'] ?: '—') ?></div>
                            </div>
                            <div class="mb-2">
                                <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Role</div>
                                <div class="fw-semibold text-capitalize"><?= e($i['user_type'] ?: '—') ?></div>
                            </div>
                            <div class="mb-2">
                                <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">ID Number</div>
                                <div class="fw-semibold"><?= e($i['school_id'] ?: '—') ?></div>
                            </div>
                            <div class="mb-2">
                                <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">College / Dept</div>
                                <div class="fw-semibold"><?= e($i['college'] ?: '—') ?></div>
                            </div>
                            <div>
                                <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Email</div>
                                <div class="fw-semibold"><?= e($i['email'] ?: '—') ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Status controls -->
                    <div class="panel">
                        <div class="panel-head"><h3><i class="fa-solid fa-sliders me-2 text-indigo"></i>Status</h3></div>
                        <div class="panel-body">

                            <form action="update.php" method="POST" class="mb-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
                                <label class="form-label small">Change Status</label>
                                <div class="d-flex gap-2">
                                    <select name="status" class="form-select">
                                        <option value="new"      <?= $i['status']==='new'      ? 'selected' : '' ?>>New</option>
                                        <option value="answered" <?= $i['status']==='answered' ? 'selected' : '' ?>>Answered</option>
                                        <option value="closed"   <?= $i['status']==='closed'   ? 'selected' : '' ?>>Closed</option>
                                    </select>
                                    <button class="btn btn-primary" type="submit">
                                        <i class="fa-solid fa-floppy-disk"></i>
                                    </button>
                                </div>
                            </form>

                            <?php if ($i['status'] !== 'closed'): ?>
                                <form action="update.php" method="POST" class="d-grid mb-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
                                    <input type="hidden" name="status" value="closed">
                                    <button class="btn btn-outline-secondary">
                                        <i class="fa-solid fa-lock me-1"></i> Close Inquiry
                                    </button>
                                </form>
                            <?php else: ?>
                                <form action="update.php" method="POST" class="d-grid mb-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
                                    <input type="hidden" name="status" value="answered">
                                    <button class="btn btn-outline-primary">
                                        <i class="fa-solid fa-lock-open me-1"></i> Reopen
                                    </button>
                                </form>
                            <?php endif; ?>

                        </div>
                    </div>

                </div>
            </div>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>