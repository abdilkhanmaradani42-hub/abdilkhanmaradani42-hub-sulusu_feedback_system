<?php
/**
 * admin/complaints/view.php — Complaint Detail + Management
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$admin = current_admin();
$id    = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    set_flash('error', 'Invalid complaint ID.');
    redirect(APP_URL . '/admin/complaints/index.php');
}

/* ---------- Fetch complaint ---------- */
$stmt = $pdo->prepare(
    "SELECT c.*,
            cat.name AS category,
            dep.name AS department,
            u.school_id, u.user_type, u.first_name, u.middle_name, u.last_name,
            u.email, u.college, u.contact_number, u.profile_picture AS user_avatar,
            u.created_at AS user_registered
     FROM complaints c
     LEFT JOIN complaint_categories cat ON cat.id = c.category_id
     LEFT JOIN departments dep ON dep.id = c.department_id
     LEFT JOIN users u ON u.id = c.user_id
     WHERE c.id = ?
     LIMIT 1"
);
$stmt->execute([$id]);
$c = $stmt->fetch();

if (!$c) {
    set_flash('error', 'Complaint not found.');
    redirect(APP_URL . '/admin/complaints/index.php');
}

/* ---------- Attachments ---------- */
$attStmt = $pdo->prepare(
    "SELECT id, file_name, original_name, file_type, file_size, uploaded_at
     FROM complaint_attachments WHERE complaint_id = ? ORDER BY uploaded_at ASC"
);
$attStmt->execute([$id]);
$attachments = $attStmt->fetchAll();

/* ---------- Conversation ---------- */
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

/* ---------- Status history ---------- */
$tlStmt = $pdo->prepare(
    "SELECT h.old_status, h.new_status, h.changer_type, h.remarks, h.created_at,
            u.first_name AS u_first, u.last_name AS u_last,
            a.first_name AS a_first, a.last_name AS a_last
     FROM complaint_status_history h
     LEFT JOIN users u  ON u.id = h.changed_by AND h.changer_type = 'user'
     LEFT JOIN admins a ON a.id = h.changed_by AND h.changer_type = 'admin'
     WHERE h.complaint_id = ?
     ORDER BY h.created_at ASC"
);
$tlStmt->execute([$id]);
$timeline = $tlStmt->fetchAll();

/* ---------- Rating (if any) ---------- */
$ratingStmt = $pdo->prepare(
    "SELECT rating, comment, created_at FROM ratings WHERE complaint_id = ? LIMIT 1"
);
$ratingStmt->execute([$id]);
$rating = $ratingStmt->fetch();

/* ---------- Data for dropdowns ---------- */
$categories  = $pdo->query("SELECT id, name FROM complaint_categories WHERE is_active = 1 ORDER BY name ASC")->fetchAll();
$departments = $pdo->query("SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name ASC")->fetchAll();

/* ---------- Helpers ---------- */
function fmt_size($bytes) {
    if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024)    return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}
function file_icon($mime) {
    if (strpos($mime, 'pdf') !== false)   return 'fa-file-pdf';
    if (strpos($mime, 'image') !== false) return 'fa-file-image';
    return 'fa-file';
}
function initials($f, $l) { return strtoupper(substr((string)$f, 0, 1) . substr((string)$l, 0, 1)); }

$statusOptions = [
    'submitted'      => 'Submitted',
    'pending_review' => 'Pending Review',
    'under_review'   => 'Under Review',
    'assigned'       => 'Assigned',
    'in_progress'    => 'In Progress',
    'resolved'       => 'Resolved',
    'rejected'       => 'Rejected',
    'closed'         => 'Closed',
];

$page_title      = 'Complaint ' . $c['reference_no'];
$page_breadcrumb = 'Admin / Complaints / ' . $c['reference_no'];
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Complaint Detail';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <a href="<?= APP_URL ?>/admin/complaints/index.php"
                   class="text-decoration-none small text-muted-2">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to All Complaints
                </a>
                <div class="d-flex gap-2">
                    <a href="<?= APP_URL ?>/admin/complaints/index.php?status=<?= e($c['status']) ?>"
                       class="btn btn-sm btn-light border">
                        <i class="fa-solid fa-filter me-1"></i> Similar (<?= e(ucwords(str_replace('_',' ', $c['status']))) ?>)
                    </a>
                </div>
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
                    </div>
                </div>
            </div>

            <div class="row g-4">

                <!-- LEFT: Details -->
                <div class="col-lg-8">

                    <!-- Info cards -->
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
                                        <div class="mb-2">
                                            <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">College / Dept</div>
                                            <div class="fw-semibold"><?= e($c['college'] ?: '—') ?></div>
                                        </div>
                                        <div class="mb-2">
                                            <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Email</div>
                                            <div class="fw-semibold"><?= e($c['email']) ?></div>
                                        </div>
                                        <div>
                                            <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Contact</div>
                                            <div class="fw-semibold"><?= e($c['contact_number'] ?: '—') ?></div>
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
                                        <div class="mb-2">
                                            <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Current Status</div>
                                            <div><?= status_badge($c['status']) ?></div>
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
                                            <a href="<?= APP_URL ?>/admin/complaints/attachment.php?id=<?= (int)$a['id'] ?>"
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
                                    <p>No responses yet. Send the first official reply below.</p>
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
                                    <div class="d-flex gap-3 mb-4 <?= $isAdmin ? 'flex-row-reverse' : '' ?>">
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
                                            <div class="d-flex align-items-center gap-2 mb-1 <?= $isAdmin ? 'justify-content-end' : '' ?>">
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
                            <hr class="my-4">
                            <form action="respond.php" method="POST" novalidate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="complaint_id" value="<?= (int)$c['id'] ?>">

                                <label for="message" class="form-label">
                                    <i class="fa-solid fa-reply me-1"></i> Official Response
                                </label>
                                <textarea class="form-control mb-2" id="message" name="message"
                                          rows="4" required minlength="2" maxlength="3000"
                                          placeholder="Type your official response to the complainant…"></textarea>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted-2">
                                        <i class="fa-solid fa-shield-halved me-1"></i>
                                        Your reply will be visible to the complainant and logged in the audit trail.
                                    </small>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa-solid fa-paper-plane me-2"></i> Send Response
                                    </button>
                                </div>
                            </form>

                        </div>
                    </div>

                </div>

                <!-- RIGHT: Management panel + timeline -->
                <div class="col-lg-4">

                    <!-- Management panel -->
                    <div class="panel">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-sliders me-2 text-indigo"></i>Manage Complaint</h3>
                        </div>
                        <div class="panel-body">
                            <form action="update.php" method="POST" novalidate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="complaint_id" value="<?= (int)$c['id'] ?>">

                                <div class="mb-3">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-select" required>
                                        <?php foreach ($statusOptions as $val => $label): ?>
                                            <option value="<?= $val ?>" <?= $c['status'] === $val ? 'selected' : '' ?>>
                                                <?= e($label) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Priority</label>
                                    <select name="priority" class="form-select" required>
                                        <?php foreach (['low','normal','high','urgent'] as $p): ?>
                                            <option value="<?= $p ?>" <?= $c['priority'] === $p ? 'selected' : '' ?>>
                                                <?= ucfirst($p) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Assigned Department</label>
                                    <select name="department_id" class="form-select">
                                        <option value="0">— Unassigned —</option>
                                        <?php foreach ($departments as $d): ?>
                                            <option value="<?= (int)$d['id'] ?>"
                                                <?= (int)$c['department_id'] === (int)$d['id'] ? 'selected' : '' ?>>
                                                <?= e($d['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">
                                        Remarks <small class="text-muted-2">(optional)</small>
                                    </label>
                                    <textarea class="form-control" name="remarks" rows="3" maxlength="500"
                                              placeholder="Internal note attached to this status change…"></textarea>
                                </div>

                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fa-solid fa-floppy-disk me-2"></i> Update Complaint
                                </button>
                            </form>

                            <hr class="my-3">

                            <div class="d-grid gap-2">
                                <?php if ($c['status'] !== 'resolved' && $c['status'] !== 'closed'): ?>
                                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#resolveModal">
                                        <i class="fa-solid fa-circle-check me-2"></i> Mark as Resolved
                                    </button>
                                <?php endif; ?>

                                <?php if ($c['status'] !== 'rejected' && $c['status'] !== 'closed'): ?>
                                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                        <i class="fa-solid fa-circle-xmark me-2"></i> Reject Complaint
                                    </button>
                                <?php endif; ?>

                                <?php if ($c['status'] === 'resolved'): ?>
                                    <form action="update.php" method="POST" class="d-grid">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="complaint_id" value="<?= (int)$c['id'] ?>">
                                        <input type="hidden" name="status" value="closed">
                                        <input type="hidden" name="priority" value="<?= e($c['priority']) ?>">
                                        <input type="hidden" name="department_id" value="<?= (int)$c['department_id'] ?>">
                                        <input type="hidden" name="remarks" value="Complaint closed after resolution.">
                                        <button type="submit" class="btn btn-dark">
                                            <i class="fa-solid fa-lock me-2"></i> Close Complaint
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Rating -->
                    <?php if ($rating): ?>
                        <div class="panel">
                            <div class="panel-head"><h3><i class="fa-solid fa-star me-2 text-warning"></i>User Rating</h3></div>
                            <div class="panel-body">
                                <div class="mb-2" style="font-size:1.3rem;color:#F59E0B;">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fa-<?= $i <= (int)$rating['rating'] ? 'solid' : 'regular' ?> fa-star"></i>
                                    <?php endfor; ?>
                                    <span class="ms-2 fw-bold" style="font-size:1rem;color:var(--text-dark);">
                                        <?= (int)$rating['rating'] ?>.0
                                    </span>
                                </div>
                                <?php if (!empty($rating['comment'])): ?>
                                    <div class="text-muted-2" style="font-size:.88rem;font-style:italic;">
                                        "<?= e($rating['comment']) ?>"
                                    </div>
                                <?php endif; ?>
                                <div class="text-muted-2 mt-2" style="font-size:.75rem;">
                                    <?= e(format_date($rating['created_at'], true)) ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Timeline -->
                    <div class="panel">
                        <div class="panel-head"><h3><i class="fa-solid fa-timeline me-2 text-indigo"></i>Status Timeline</h3></div>
                        <div class="panel-body">
                            <?php foreach ($timeline as $t): ?>
                                <?php
                                $actorName = '';
                                if ($t['changer_type'] === 'admin' && $t['a_first']) {
                                    $actorName = trim($t['a_first'] . ' ' . $t['a_last']);
                                } elseif ($t['changer_type'] === 'user' && $t['u_first']) {
                                    $actorName = trim($t['u_first'] . ' ' . $t['u_last']);
                                } elseif ($t['changer_type'] === 'system') {
                                    $actorName = 'System';
                                }
                                ?>
                                <div class="d-flex gap-3 mb-3">
                                    <div class="flex-shrink-0">
                                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center"
                                             style="width:32px;height:32px;font-size:.75rem;color:#fff;background:var(--electric-indigo);">
                                            <i class="fa-solid fa-circle-check"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="fw-semibold small"><?= status_badge($t['new_status']) ?></div>
                                        <div class="text-muted-2" style="font-size:.78rem;">
                                            <?= e(format_date($t['created_at'], true)) ?>
                                            <?php if ($actorName): ?> &bull; <?= e($actorName) ?><?php endif; ?>
                                        </div>
                                        <?php if (!empty($t['remarks'])): ?>
                                            <div class="text-muted-2" style="font-size:.78rem;font-style:italic;">
                                                <?= e($t['remarks']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                </div>
            </div>

        </main>
    </div>
</div>

<!-- Resolve modal -->
<div class="modal fade" id="resolveModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="update.php" method="POST" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="complaint_id" value="<?= (int)$c['id'] ?>">
            <input type="hidden" name="status" value="resolved">
            <input type="hidden" name="priority" value="<?= e($c['priority']) ?>">
            <input type="hidden" name="department_id" value="<?= (int)$c['department_id'] ?>">

            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-circle-check text-success me-2"></i>Mark as Resolved</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted-2 small">
                    Marking this complaint as <strong>Resolved</strong> will notify the complainant
                    and enable them to rate the resolution.
                </p>
                <label class="form-label">Resolution Remarks <small class="text-muted-2">(optional)</small></label>
                <textarea class="form-control" name="remarks" rows="3" maxlength="500"
                          placeholder="Summary of the resolution, e.g. 'Projector replaced on Sept 12.'"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success">
                    <i class="fa-solid fa-check me-1"></i> Confirm Resolution
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Reject modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="update.php" method="POST" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="complaint_id" value="<?= (int)$c['id'] ?>">
            <input type="hidden" name="status" value="rejected">
            <input type="hidden" name="priority" value="<?= e($c['priority']) ?>">
            <input type="hidden" name="department_id" value="<?= (int)$c['department_id'] ?>">

            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-circle-xmark text-danger me-2"></i>Reject Complaint</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning small mb-3">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i>
                    The complainant will be notified that their complaint has been rejected.
                </div>
                <label class="form-label">Reason for Rejection <span class="text-danger">*</span></label>
                <textarea class="form-control" name="remarks" rows="3" maxlength="500" required
                          placeholder="e.g. Duplicate of SULUSU-CMP-2026-00002, or falls outside university jurisdiction…"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">
                    <i class="fa-solid fa-ban me-1"></i> Reject Complaint
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>