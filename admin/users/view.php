<?php
/**
 * admin/users/view.php — User Profile (Admin)
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$adminId = (int) current_admin()['id'];
$id      = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    set_flash('error', 'Invalid user ID.');
    redirect(APP_URL . '/admin/users/index.php');
}

$stmt = $pdo->prepare(
    "SELECT id, school_id, user_type, first_name, middle_name, last_name,
            gender, college, email, contact_number, profile_picture,
            status, last_login, created_at, updated_at
     FROM users WHERE id = ? LIMIT 1"
);
$stmt->execute([$id]);
$u = $stmt->fetch();

if (!$u) {
    set_flash('error', 'User not found.');
    redirect(APP_URL . '/admin/users/index.php');
}

/* Counts */
$stats = $pdo->prepare(
    "SELECT
        (SELECT COUNT(*) FROM complaints WHERE user_id = ?) AS c_total,
        (SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status IN ('submitted','pending_review')) AS c_pending,
        (SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status IN ('under_review','assigned','in_progress')) AS c_ongoing,
        (SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status = 'resolved') AS c_resolved,
        (SELECT COUNT(*) FROM feedback WHERE user_id = ?)   AS fb_total,
        (SELECT COUNT(*) FROM inquiries WHERE user_id = ?)  AS inq_total,
        (SELECT AVG(rating) FROM ratings WHERE user_id = ?) AS avg_rating"
);
$stats->execute([$id, $id, $id, $id, $id, $id, $id]);
$s = $stats->fetch();

/* Recent complaints */
$recCom = $pdo->prepare(
    "SELECT c.id, c.reference_no, c.title, c.status, c.priority, c.created_at,
            cat.name AS category
     FROM complaints c
     LEFT JOIN complaint_categories cat ON cat.id = c.category_id
     WHERE c.user_id = ?
     ORDER BY c.created_at DESC
     LIMIT 5"
);
$recCom->execute([$id]);
$recentComplaints = $recCom->fetchAll();

/* Recent feedback */
$recFb = $pdo->prepare(
    "SELECT id, subject, category, status, rating, created_at
     FROM feedback WHERE user_id = ?
     ORDER BY created_at DESC LIMIT 5"
);
$recFb->execute([$id]);
$recentFeedback = $recFb->fetchAll();

/* Recent inquiries */
$recInq = $pdo->prepare(
    "SELECT id, subject, category, status, created_at
     FROM inquiries WHERE user_id = ?
     ORDER BY created_at DESC LIMIT 5"
);
$recInq->execute([$id]);
$recentInquiries = $recInq->fetchAll();

function initials4($f, $l) { return strtoupper(substr((string)$f,0,1) . substr((string)$l,0,1)); }

$page_title      = 'User Profile';
$page_breadcrumb = 'Admin / Users / ' . $u['first_name'] . ' ' . $u['last_name'];
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'User Profile';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <a href="<?= APP_URL ?>/admin/users/index.php"
                   class="text-decoration-none small text-muted-2">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Users
                </a>
                <div class="d-flex gap-2">
                    <a href="<?= APP_URL ?>/admin/users/reset_password.php?id=<?= (int)$u['id'] ?>"
                       class="btn btn-sm btn-outline-primary">
                        <i class="fa-solid fa-key me-1"></i> Reset Password
                    </a>
                    <a href="<?= APP_URL ?>/admin/users/toggle.php?id=<?= (int)$u['id'] ?>&to=<?= $u['status'] === 'active' ? 'inactive' : 'active' ?>"
                       class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                        <?php if ($u['status'] === 'active'): ?>
                            <i class="fa-solid fa-circle-pause me-1"></i> Deactivate
                        <?php else: ?>
                            <i class="fa-solid fa-circle-play me-1"></i> Activate
                        <?php endif; ?>
                    </a>
                </div>
            </div>

            <!-- Profile header -->
            <div class="panel mb-4">
                <div class="panel-body">
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center"
                             style="width:80px;height:80px;background:var(--electric-indigo);color:#fff;font-weight:700;font-size:1.5rem;">
                            <?php
                            $av = $u['profile_picture'] ?? '';
                            $avPath = __DIR__ . '/../../uploads/profiles/' . $av;
                            if ($av && file_exists($avPath)): ?>
                                <img src="<?= APP_URL ?>/uploads/profiles/<?= e($av) ?>"
                                     style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="">
                            <?php else: ?>
                                <?= e(initials4($u['first_name'], $u['last_name'])) ?>
                            <?php endif; ?>
                        </div>
                        <div style="min-width:0;">
                            <h1 style="font-family:'Poppins',sans-serif;font-weight:700;font-size:1.4rem;margin-bottom:.25rem;">
                                <?= e(trim($u['first_name'] . ' ' . ($u['middle_name'] ? $u['middle_name'] . ' ' : '') . $u['last_name'])) ?>
                            </h1>
                            <div class="d-flex flex-wrap gap-2 align-items-center small">
                                <span class="badge <?= $u['user_type'] === 'student' ? 'bg-indigo-soft text-indigo' : 'bg-teal-soft text-teal' ?>">
                                    <?= e(ucfirst($u['user_type'])) ?>
                                </span>
                                <?php if ($u['status'] === 'active'): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                                <span class="text-muted-2">
                                    <i class="fa-regular fa-id-card me-1"></i><?= e($u['school_id']) ?>
                                </span>
                                <span class="text-muted-2">
                                    <i class="fa-regular fa-envelope me-1"></i><?= e($u['email']) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Activity stat cards -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-indigo"><i class="fa-solid fa-file-lines"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($s['c_total'] ?? 0) ?></div>
                            <div class="sc-label">Complaints</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-warning"><i class="fa-solid fa-hourglass-half"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($s['c_pending'] ?? 0) ?></div>
                            <div class="sc-label">Pending</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-success"><i class="fa-solid fa-circle-check"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($s['c_resolved'] ?? 0) ?></div>
                            <div class="sc-label">Resolved</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-teal"><i class="fa-solid fa-star"></i></span>
                        <div>
                            <div class="sc-value">
                                <?= $s['avg_rating'] ? number_format((float)$s['avg_rating'], 1) : '—' ?>
                            </div>
                            <div class="sc-label">Avg. Rating</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">

                <!-- Left: Info + Activity tabs -->
                <div class="col-lg-8">

                    <!-- Personal info -->
                    <div class="panel">
                        <div class="panel-head"><h3><i class="fa-solid fa-user me-2 text-indigo"></i>Personal Information</h3></div>
                        <div class="panel-body">
                            <div class="row g-3 small">
                                <div class="col-md-6">
                                    <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Full Name</div>
                                    <div class="fw-semibold"><?= e(trim($u['first_name'] . ' ' . ($u['middle_name'] ? $u['middle_name'] . ' ' : '') . $u['last_name'])) ?></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Gender</div>
                                    <div class="fw-semibold text-capitalize"><?= e($u['gender'] ?: '—') ?></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Email</div>
                                    <div class="fw-semibold"><?= e($u['email']) ?></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Contact Number</div>
                                    <div class="fw-semibold"><?= e($u['contact_number'] ?: '—') ?></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">College / Department</div>
                                    <div class="fw-semibold"><?= e($u['college'] ?: '—') ?></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Student / Employee ID</div>
                                    <div class="fw-semibold"><?= e($u['school_id']) ?></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Registered</div>
                                    <div class="fw-semibold"><?= e(format_date($u['created_at'], true)) ?></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="text-muted-2" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;">Last Login</div>
                                    <div class="fw-semibold">
                                        <?= $u['last_login'] ? e(format_date($u['last_login'], true)) : 'Never' ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent complaints -->
                    <div class="panel">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-list-check me-2 text-indigo"></i>Recent Complaints</h3>
                            <span class="badge bg-light text-dark"><?= (int)($s['c_total'] ?? 0) ?> total</span>
                        </div>
                        <div class="panel-body p-0">
                            <?php if (!empty($recentComplaints)): ?>
                                <div class="table-responsive">
                                    <table class="table-modern">
                                        <thead>
                                            <tr>
                                                <th>Reference</th>
                                                <th>Title</th>
                                                <th>Status</th>
                                                <th>Date</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentComplaints as $c): ?>
                                                <tr>
                                                    <td><a class="ref-link" href="<?= APP_URL ?>/admin/complaints/view.php?id=<?= (int)$c['id'] ?>"><?= e($c['reference_no']) ?></a></td>
                                                    <td><?= e(mb_strimwidth($c['title'], 0, 50, '…')) ?></td>
                                                    <td><?= status_badge($c['status']) ?></td>
                                                    <td class="text-muted-2"><?= e(format_date($c['created_at'])) ?></td>
                                                    <td class="text-end">
                                                        <a href="<?= APP_URL ?>/admin/complaints/view.php?id=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="fa-solid fa-eye"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="empty-state" style="padding:2rem;"><p>No complaints submitted.</p></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Recent feedback -->
                    <div class="panel">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-comment-dots me-2 text-indigo"></i>Recent Feedback</h3>
                            <span class="badge bg-light text-dark"><?= (int)($s['fb_total'] ?? 0) ?> total</span>
                        </div>
                        <div class="panel-body p-0">
                            <?php if (!empty($recentFeedback)): ?>
                                <div class="table-responsive">
                                    <table class="table-modern">
                                        <thead>
                                            <tr><th>Subject</th><th>Category</th><th>Rating</th><th>Status</th><th>Date</th><th></th></tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentFeedback as $f): ?>
                                                <tr>
                                                    <td><?= e(mb_strimwidth($f['subject'], 0, 45, '…')) ?></td>
                                                    <td><?= e($f['category']) ?></td>
                                                    <td>
                                                        <?php if ((int)$f['rating'] > 0): ?>
                                                            <span style="color:#F59E0B;">
                                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                    <i class="fa-<?= $i <= (int)$f['rating'] ? 'solid' : 'regular' ?> fa-star" style="font-size:.72rem;"></i>
                                                                <?php endfor; ?>
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-muted-2">—</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><span class="badge bg-<?= $f['status'] === 'new' ? 'info' : ($f['status'] === 'reviewed' ? 'success' : 'secondary') ?>"><?= e(ucfirst($f['status'])) ?></span></td>
                                                    <td class="text-muted-2"><?= e(format_date($f['created_at'])) ?></td>
                                                    <td class="text-end">
                                                        <a href="<?= APP_URL ?>/admin/feedback/view.php?id=<?= (int)$f['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="fa-solid fa-eye"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="empty-state" style="padding:2rem;"><p>No feedback submitted.</p></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Recent inquiries -->
                    <div class="panel">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-circle-question me-2 text-indigo"></i>Recent Inquiries</h3>
                            <span class="badge bg-light text-dark"><?= (int)($s['inq_total'] ?? 0) ?> total</span>
                        </div>
                        <div class="panel-body p-0">
                            <?php if (!empty($recentInquiries)): ?>
                                <div class="table-responsive">
                                    <table class="table-modern">
                                        <thead>
                                            <tr><th>Subject</th><th>Category</th><th>Status</th><th>Date</th><th></th></tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentInquiries as $i): ?>
                                                <tr>
                                                    <td><?= e(mb_strimwidth($i['subject'], 0, 50, '…')) ?></td>
                                                    <td><?= e($i['category']) ?></td>
                                                    <td>
                                                        <span class="badge bg-<?= $i['status'] === 'new' ? 'info' : ($i['status'] === 'answered' ? 'success' : 'secondary') ?>">
                                                            <?= e(ucfirst($i['status'])) ?>
                                                        </span>
                                                    </td>
                                                    <td class="text-muted-2"><?= e(format_date($i['created_at'])) ?></td>
                                                    <td class="text-end">
                                                        <a href="<?= APP_URL ?>/admin/inquiries/view.php?id=<?= (int)$i['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="fa-solid fa-eye"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="empty-state" style="padding:2rem;"><p>No inquiries sent.</p></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right: Quick actions -->
                <div class="col-lg-4">
                    <div class="panel">
                        <div class="panel-head"><h3><i class="fa-solid fa-sliders me-2 text-indigo"></i>Quick Actions</h3></div>
                        <div class="panel-body d-grid gap-2">
                            <a href="<?= APP_URL ?>/admin/users/reset_password.php?id=<?= (int)$u['id'] ?>"
                               class="btn btn-outline-primary">
                                <i class="fa-solid fa-key me-2"></i> Reset Password
                            </a>

                            <?php if ($u['status'] === 'active'): ?>
                                <a href="<?= APP_URL ?>/admin/users/toggle.php?id=<?= (int)$u['id'] ?>&to=inactive"
                                   class="btn btn-outline-danger"
                                   onclick="return confirm('Deactivate this account? The user will not be able to sign in.');">
                                    <i class="fa-solid fa-circle-pause me-2"></i> Deactivate Account
                                </a>
                            <?php else: ?>
                                <a href="<?= APP_URL ?>/admin/users/toggle.php?id=<?= (int)$u['id'] ?>&to=active"
                                   class="btn btn-outline-success">
                                    <i class="fa-solid fa-circle-play me-2"></i> Activate Account
                                </a>
                            <?php endif; ?>

                            <?php if ((int)($s['c_total'] ?? 0) === 0): ?>
                                <button class="btn btn-outline-danger"
                                        onclick='confirmDelete(<?= (int)$u["id"] ?>, <?= json_encode($u["first_name"].' '.$u["last_name"], JSON_HEX_APOS|JSON_HEX_QUOT) ?>, 0);'>
                                    <i class="fa-solid fa-trash me-2"></i> Delete Account
                                </button>
                            <?php else: ?>
                                <button class="btn btn-outline-secondary" disabled
                                        title="Cannot delete — user has complaints on file">
                                    <i class="fa-solid fa-trash me-2"></i> Delete Account
                                </button>
                                <div class="small text-muted-2 text-center">
                                    <i class="fa-solid fa-circle-info me-1"></i>
                                    Delete is blocked because this user has complaints on record.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<form action="delete.php" method="POST" id="deleteForm" style="display:none;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" id="delete_id">
</form>

<script>
function confirmDelete(id, name) {
    if (confirm('Delete user "' + name + '"?\n\nThis permanently removes their account, feedback, and inquiries. This cannot be undone.')) {
        document.getElementById('delete_id').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>