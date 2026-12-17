<?php
/**
 * user/complaints/view.php — Complaint Detail + Conversation
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

$u      = current_user();
$userId = (int) $u['id'];
$id     = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    set_flash('error', 'Invalid complaint ID.');
    redirect(APP_URL . '/user/complaints/index.php');
}

/* ---------- Fetch complaint (ownership enforced) ---------- */
$stmt = $pdo->prepare(
    "SELECT c.*,
            cat.name AS category,
            dep.name AS department,
            u.school_id, u.user_type, u.first_name, u.middle_name, u.last_name,
            u.email, u.college, u.contact_number
     FROM complaints c
     LEFT JOIN complaint_categories cat ON cat.id = c.category_id
     LEFT JOIN departments dep ON dep.id = c.department_id
     LEFT JOIN users u ON u.id = c.user_id
     WHERE c.id = ? AND c.user_id = ?
     LIMIT 1"
);
$stmt->execute([$id, $userId]);
$c = $stmt->fetch();

if (!$c) {
    set_flash('error', 'Complaint not found or you do not have access.');
    redirect(APP_URL . '/user/complaints/index.php');
}

/* ---------- Attachments ---------- */
$attStmt = $pdo->prepare(
    "SELECT id, file_name, original_name, file_type, file_size, uploaded_at
     FROM complaint_attachments WHERE complaint_id = ? ORDER BY uploaded_at ASC"
);
$attStmt->execute([$id]);
$attachments = $attStmt->fetchAll();

/* ---------- Conversation (responses) ---------- */
$respStmt = $pdo->prepare(
    "SELECT cr.id, cr.sender_type, cr.sender_id, cr.message, cr.created_at,
            u.first_name AS u_first, u.last_name AS u_last, u.profile_picture AS u_avatar,
            a.first_name AS a_first, a.last_name AS a_last, a.profile_picture AS a_avatar,
            a.role AS a_role
     FROM complaint_responses cr
     LEFT JOIN users u  ON u.id = cr.sender_id AND cr.sender_type = 'user'
     LEFT JOIN admins a ON a.id = cr.sender_id AND cr.sender_type = 'admin'
     WHERE cr.complaint_id = ?
     ORDER BY cr.created_at ASC"
);
$respStmt->execute([$id]);
$responses = $respStmt->fetchAll();

/* ---------- Status timeline ---------- */
$tlStmt = $pdo->prepare(
    "SELECT old_status, new_status, changer_type, remarks, created_at
     FROM complaint_status_history
     WHERE complaint_id = ?
     ORDER BY created_at ASC"
);
$tlStmt->execute([$id]);
$timeline = $tlStmt->fetchAll();

/* ---------- Can user reply? ---------- */
$canReply = !in_array($c['status'], ['rejected', 'closed'], true);

/* ---------- Can user rate? ---------- */
$ratingRow = $pdo->prepare("SELECT id FROM ratings WHERE complaint_id = ? LIMIT 1");
$ratingRow->execute([$id]);
$alreadyRated = (bool) $ratingRow->fetch();
$canRate = ($c['status'] === 'resolved' && !$alreadyRated);

/* ---------- Helpers ---------- */
function fmt_size($bytes) {
    if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024)    return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}
function file_icon($mime) {
    if (strpos($mime, 'pdf') !== false)  return 'fa-file-pdf';
    if (strpos($mime, 'image') !== false) return 'fa-file-image';
    return 'fa-file';
}
function initials($first, $last) {
    return strtoupper(substr((string)$first, 0, 1) . substr((string)$last, 0, 1));
}

$page_title      = 'Complaint Detail';
$page_breadcrumb = 'Home / Complaints / ' . $c['reference_no'];
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/user_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Complaint Detail';
        include __DIR__ . '/../../includes/user_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <!-- Back -->
            <div class="mb-3">
                <a href="<?= APP_URL ?>/user/complaints/index.php"
                   class="text-decoration-none small text-muted-2">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to My Complaints
                </a>
            </div>

            <!-- Header card -->
            <div class="panel mb-4">
                <div class="panel-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                        <div style="min-width:0;">
                            <div class="ref-link mb-1"><?= e($c['reference_no']) ?></div>
                            <h1 style="font-family:'Poppins',sans-serif;font-weight:700;font-size:1.4rem;margin-bottom:.5rem;">
                                <?= e($c['title']) ?>
                            </h1>
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <?= status_badge($c['status']) ?>
                                <?= priority_badge($c['priority']) ?>
                                <span class="text-muted-2 small">
                                    <i class="fa-regular fa-calendar me-1"></i>
                                    Submitted <?= e(format_date($c['created_at'], true)) ?>
                                </span>
                            </div>
                        </div>
                        <?php if ($canRate): ?>
                            <a href="#rate" class="btn btn-success">
                                <i class="fa-solid fa-star me-2"></i> Rate Resolution
                            </a>
                        <?php elseif ($alreadyRated && $c['status'] === 'resolved'): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle py-2 px-3">
                                <i class="fa-solid fa-check me-1"></i> You have rated this
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="row g-4">

                <!-- LEFT: Details + Conversation -->
                <div class="col-lg-8">

                    <!-- Information cards -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="panel h-100 mb-0">
                                <div class="panel-head"><h3><i class="fa-solid fa-user me-2 text-indigo"></i>Complainant</h3></div>
                                <div class="panel-body">
                                    <div class="small">
                                        <div class="mb-2">
                                            <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Name</div>
                                            <div class="fw-semibold">
                                                <?= e(trim($c['first_name'] . ' ' . ($c['middle_name'] ? $c['middle_name'] . ' ' : '') . $c['last_name'])) ?>
                                            </div>
                                        </div>
                                        <div class="mb-2">
                                            <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Role</div>
                                            <div class="fw-semibold text-capitalize"><?= e($c['user_type']) ?></div>
                                        </div>
                                        <div class="mb-2">
                                            <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">ID Number</div>
                                            <div class="fw-semibold"><?= e($c['school_id']) ?></div>
                                        </div>
                                        <div>
                                            <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">College / Dept</div>
                                            <div class="fw-semibold"><?= e($c['college'] ?: '—') ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="panel h-100 mb-0">
                                <div class="panel-head"><h3><i class="fa-solid fa-circle-info me-2 text-teal"></i>Complaint Info</h3></div>
                                <div class="panel-body">
                                    <div class="small">
                                        <div class="mb-2">
                                            <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Category</div>
                                            <div class="fw-semibold"><?= e($c['category'] ?: '—') ?></div>
                                        </div>
                                        <div class="mb-2">
                                            <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Assigned Department</div>
                                            <div class="fw-semibold"><?= e($c['department'] ?: 'Not yet assigned') ?></div>
                                        </div>
                                        <div class="mb-2">
                                            <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Priority</div>
                                            <div><?= priority_badge($c['priority']) ?></div>
                                        </div>
                                        <div>
                                            <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Last Update</div>
                                            <div class="fw-semibold"><?= e(format_date($c['updated_at'], true)) ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="panel">
                        <div class="panel-head"><h3><i class="fa-solid fa-align-left me-2 text-indigo"></i>Description</h3></div>
                        <div class="panel-body">
                            <div style="white-space:pre-wrap;line-height:1.7;"><?= e($c['description']) ?></div>
                        </div>
                    </div>

                    <!-- Attachments -->
                    <?php if (!empty($attachments)): ?>
                        <div class="panel">
                            <div class="panel-head">
                                <h3><i class="fa-solid fa-paperclip me-2 text-indigo"></i>Attachments</h3>
                            </div>
                            <div class="panel-body">
                                <div class="row g-2">
                                    <?php foreach ($attachments as $a): ?>
                                        <div class="col-md-6">
                                            <a href="<?= APP_URL ?>/user/complaints/attachment.php?id=<?= (int)$a['id'] ?>"
                                               target="_blank"
                                               class="d-flex align-items-center gap-3 p-3 rounded-3 text-decoration-none text-dark"
                                               style="background:var(--bg-soft);border:1px solid var(--border);">
                                                <i class="fa-solid <?= e(file_icon($a['file_type'])) ?>"
                                                   style="font-size:1.5rem;color:var(--electric-indigo);"></i>
                                                <div style="min-width:0;">
                                                    <div class="fw-semibold text-truncate">
                                                        <?= e($a['original_name']) ?>
                                                    </div>
                                                    <small class="text-muted-2">
                                                        <?= e(fmt_size($a['file_size'])) ?> &bull;
                                                        <?= e(format_date($a['uploaded_at'], true)) ?>
                                                    </small>
                                                </div>
                                                <i class="fa-solid fa-download ms-auto text-muted-2"></i>
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Conversation -->
                    <div class="panel">
                        <div class="panel-head">
                            <h3><i class="fa-regular fa-comments me-2 text-indigo"></i>Conversation</h3>
                            <span class="badge bg-light text-dark"><?= count($responses) ?></span>
                        </div>
                        <div class="panel-body">

                            <?php if (empty($responses)): ?>
                                <div class="empty-state" style="padding:2rem 1rem;">
                                    <i class="fa-regular fa-comment-dots"></i>
                                    <p>No responses yet. University personnel will respond shortly.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($responses as $r): ?>
                                    <?php
                                    $isAdmin = $r['sender_type'] === 'admin';
                                    $name = $isAdmin
                                        ? trim($r['a_first'] . ' ' . $r['a_last'])
                                        : trim($r['u_first'] . ' ' . $r['u_last']);
                                    $avatarFile = $isAdmin ? $r['a_avatar'] : $r['u_avatar'];
                                    $avatarPath = __DIR__ . '/../../uploads/profiles/' . $avatarFile;
                                    $roleLabel = $isAdmin ? 'Administrator' : ucfirst($c['user_type']);
                                    ?>
                                    <div class="d-flex gap-3 mb-4 <?= $isAdmin ? '' : 'flex-row-reverse' ?>">
                                        <div class="flex-shrink-0">
                                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center"
                                                 style="width:42px;height:42px;font-weight:700;font-size:.85rem;color:#fff;
                                                        background: <?= $isAdmin ? 'var(--modern-teal)' : 'var(--electric-indigo)' ?>;">
                                                <?php if ($avatarFile && file_exists($avatarPath)): ?>
                                                    <img src="<?= APP_URL ?>/uploads/profiles/<?= e($avatarFile) ?>"
                                                         alt="Avatar"
                                                         style="width:100%;height:100%;object-fit:cover;border-radius:50%;">
                                                <?php else: ?>
                                                    <?= e(initials($isAdmin ? $r['a_first'] : $r['u_first'],
                                                                   $isAdmin ? $r['a_last']  : $r['u_last'])) ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1" style="min-width:0;">
                                            <div class="d-flex align-items-center gap-2 mb-1 <?= $isAdmin ? '' : 'justify-content-end' ?>">
                                                <span class="fw-semibold small"><?= e($name) ?></span>
                                                <span class="badge <?= $isAdmin ? 'bg-teal-soft text-teal' : 'bg-indigo-soft text-indigo' ?>"
                                                      style="font-size:.68rem;">
                                                    <?= e($roleLabel) ?>
                                                </span>
                                                <small class="text-muted-2"><?= e(format_date($r['created_at'], true)) ?></small>
                                            </div>
                                            <div class="p-3 rounded-3"
                                                 style="background: <?= $isAdmin ? 'rgba(20,184,166,.06)' : 'rgba(79,70,229,.05)' ?>;
                                                        border:1px solid var(--border);white-space:pre-wrap;line-height:1.6;font-size:.92rem;">
                                                <?= e($r['message']) ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <!-- Reply form -->
                            <?php if ($canReply): ?>
                                <hr class="my-4">
                                <form action="reply.php" method="POST" novalidate>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="complaint_id" value="<?= (int)$c['id'] ?>">

                                    <label for="message" class="form-label">
                                        <i class="fa-solid fa-reply me-1"></i> Add a Reply
                                    </label>
                                    <textarea class="form-control mb-2" id="message" name="message"
                                              rows="4" required minlength="2" maxlength="3000"
                                              placeholder="Type your message to the assigned office…"></textarea>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted-2">
                                            Please keep responses respectful and on-topic.
                                        </small>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fa-solid fa-paper-plane me-2"></i> Send Reply
                                        </button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="alert alert-info mb-0 mt-3">
                                    <i class="fa-solid fa-lock me-2"></i>
                                    This complaint is <strong><?= e(ucfirst(str_replace('_',' ', $c['status']))) ?></strong>
                                    and can no longer receive new replies.
                                </div>
                            <?php endif; ?>

                        </div>
                    </div>

                </div>

                <!-- RIGHT: Timeline + Rating -->
                <div class="col-lg-4">

                    <!-- Status Timeline -->
                    <div class="panel">
                        <div class="panel-head"><h3><i class="fa-solid fa-timeline me-2 text-indigo"></i>Status Timeline</h3></div>
                        <div class="panel-body">
                            <div class="timeline">
                                <?php foreach ($timeline as $i => $t): ?>
                                    <div class="d-flex gap-3 mb-3 position-relative">
                                        <div class="flex-shrink-0">
                                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center"
                                                 style="width:32px;height:32px;font-size:.75rem;color:#fff;
                                                        background:var(--electric-indigo);">
                                                <i class="fa-solid fa-circle-check"></i>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="fw-semibold small"><?= status_badge($t['new_status']) ?></div>
                                            <div class="text-muted-2" style="font-size:.78rem;">
                                                <?= e(format_date($t['created_at'], true)) ?>
                                            </div>
                                            <?php if (!empty($t['remarks'])): ?>
                                                <div class="text-muted-2" style="font-size:.78rem;">
                                                    <?= e($t['remarks']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Rating card -->
                    <?php if ($c['status'] === 'resolved'): ?>
                        <div class="panel" id="rate">
                            <div class="panel-head"><h3><i class="fa-solid fa-star me-2 text-warning"></i>Rate the Resolution</h3></div>
                            <div class="panel-body">
                                <?php if ($alreadyRated): ?>
                                    <div class="alert alert-success mb-0">
                                        <i class="fa-solid fa-check me-2"></i>
                                        Thank you for your feedback.
                                    </div>
                                <?php else: ?>
                                    <form action="rate.php" method="POST">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="complaint_id" value="<?= (int)$c['id'] ?>">
                                        <label class="form-label small">How satisfied are you?</label>
                                        <div class="mb-3" id="starPicker" style="font-size:1.4rem;color:#CBD5E1;cursor:pointer;">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <i class="fa-solid fa-star" data-value="<?= $s ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <input type="hidden" name="rating" id="ratingValue" value="5">
                                        <textarea class="form-control mb-2" name="comment" rows="3"
                                                  maxlength="1000"
                                                  placeholder="Optional comments about the resolution…"></textarea>
                                        <button type="submit" class="btn btn-success w-100">
                                            <i class="fa-solid fa-paper-plane me-2"></i> Submit Rating
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </div>

        </main>
    </div>
</div>

<script>
// Star rating picker
(function () {
    const picker = document.getElementById('starPicker');
    const hidden = document.getElementById('ratingValue');
    if (!picker || !hidden) return;
    const stars = picker.querySelectorAll('i');
    let current = parseInt(hidden.value, 10) || 5;

    function paint(n) {
        stars.forEach((s, idx) => {
            s.style.color = idx < n ? '#F59E0B' : '#CBD5E1';
        });
    }
    paint(current);
    stars.forEach(s => {
        s.addEventListener('mouseenter', () => paint(parseInt(s.dataset.value, 10)));
        s.addEventListener('click', () => {
            current = parseInt(s.dataset.value, 10);
            hidden.value = current;
            paint(current);
        });
    });
    picker.addEventListener('mouseleave', () => paint(current));
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>