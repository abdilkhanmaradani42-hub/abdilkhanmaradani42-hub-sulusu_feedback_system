<?php
/**
 * admin/users/index.php — Manage Users
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$search  = clean($_GET['q'] ?? '');
$role    = clean($_GET['role'] ?? '');      // student|faculty
$status  = clean($_GET['status'] ?? '');    // active|inactive
$college = clean($_GET['college'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

if (!in_array($role, ['student','faculty'], true))     $role = '';
if (!in_array($status, ['active','inactive'], true))   $status = '';

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = '(u.school_id LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?
                 OR CONCAT(u.first_name," ",u.last_name) LIKE ? OR u.email LIKE ?)';
    for ($i = 0; $i < 5; $i++) $params[] = "%{$search}%";
}
if ($role !== '')    { $where[] = 'u.user_type = ?';  $params[] = $role; }
if ($status !== '')  { $where[] = 'u.status = ?';     $params[] = $status; }
if ($college !== '') { $where[] = 'u.college = ?';    $params[] = $college; }
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

/* Count */
$count = $pdo->prepare("SELECT COUNT(*) FROM users u $whereSql");
$count->execute($params);
$totalRows  = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

/* Fetch */
$sql = "SELECT u.id, u.school_id, u.user_type, u.first_name, u.middle_name, u.last_name,
               u.gender, u.college, u.email, u.contact_number, u.status, u.profile_picture,
               u.created_at, u.last_login,
               (SELECT COUNT(*) FROM complaints c WHERE c.user_id = u.id) AS complaints_count,
               (SELECT COUNT(*) FROM feedback f WHERE f.user_id = u.id)   AS feedback_count,
               (SELECT COUNT(*) FROM inquiries i WHERE i.user_id = u.id)  AS inquiries_count
        FROM users u
        $whereSql
        ORDER BY u.created_at DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

/* Summary */
$summary = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN user_type = 'student' THEN 1 ELSE 0 END) AS students,
        SUM(CASE WHEN user_type = 'faculty' THEN 1 ELSE 0 END) AS faculty,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_c,
        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) AS inactive_c
     FROM users"
)->fetch();

/* Colleges for filter */
$colleges = $pdo->query(
    "SELECT DISTINCT college FROM users
     WHERE college IS NOT NULL AND college <> ''
     ORDER BY college ASC"
)->fetchAll(PDO::FETCH_COLUMN);

function build_q(array $overrides = []): string {
    $keys = ['q','role','status','college','page'];
    $base = [];
    foreach ($keys as $k) { $base[$k] = $_GET[$k] ?? ''; }
    $merged = array_filter(array_merge($base, $overrides), fn($v) => $v !== '' && $v !== null);
    return $merged ? '?' . http_build_query($merged) : '';
}

function user_initials($f, $l) { return strtoupper(substr((string)$f,0,1) . substr((string)$l,0,1)); }

$page_title      = 'User Management';
$page_breadcrumb = 'Admin / Management / Users';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'User Management';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header">
                <h1>User Management</h1>
                <p>View, filter, activate, or manage student and faculty accounts.</p>
            </div>

            <!-- Stat cards -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-indigo"><i class="fa-solid fa-users"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['total'] ?? 0) ?></div>
                            <div class="sc-label">Total Users</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-teal"><i class="fa-solid fa-user-graduate"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['students'] ?? 0) ?></div>
                            <div class="sc-label">Students</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-violet"><i class="fa-solid fa-chalkboard-user"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['faculty'] ?? 0) ?></div>
                            <div class="sc-label">Faculty</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-success"><i class="fa-solid fa-circle-check"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['active_c'] ?? 0) ?></div>
                            <div class="sc-label">Active</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="panel">
                <div class="panel-body">
                    <form method="GET" action="" class="row g-2 align-items-end">
                        <div class="col-lg-4 col-md-6">
                            <label class="form-label small">Search</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white">
                                    <i class="fa-solid fa-magnifying-glass text-muted-2"></i>
                                </span>
                                <input type="text" class="form-control" name="q"
                                       placeholder="ID, name, or email"
                                       value="<?= e($search) ?>">
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small">Role</label>
                            <select name="role" class="form-select">
                                <option value="">All</option>
                                <option value="student" <?= $role === 'student' ? 'selected' : '' ?>>Student</option>
                                <option value="faculty" <?= $role === 'faculty' ? 'selected' : '' ?>>Faculty</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small">Status</label>
                            <select name="status" class="form-select">
                                <option value="">All</option>
                                <option value="active"   <?= $status === 'active'   ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="col-lg-4 col-md-6">
                            <label class="form-label small">College / Dept</label>
                            <select name="college" class="form-select">
                                <option value="">All</option>
                                <?php foreach ($colleges as $col): ?>
                                    <option value="<?= e($col) ?>" <?= $college === $col ? 'selected' : '' ?>>
                                        <?= e($col) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-4 col-md-6 d-flex gap-2">
                            <button class="btn btn-primary">
                                <i class="fa-solid fa-filter me-1"></i> Apply Filters
                            </button>
                            <a href="<?= APP_URL ?>/admin/users/index.php" class="btn btn-light border">
                                <i class="fa-solid fa-rotate-left me-1"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Table -->
            <div class="panel">
                <div class="panel-head">
                    <h3>
                        <i class="fa-solid fa-users me-2 text-indigo"></i>
                        Users
                        <span class="badge bg-light text-dark ms-2 fw-semibold"><?= $totalRows ?></span>
                    </h3>
                </div>
                <div class="panel-body p-0">
                    <?php if (!empty($users)): ?>
                        <div class="table-responsive">
                            <table class="table-modern">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>ID Number</th>
                                        <th>Role</th>
                                        <th>College / Dept</th>
                                        <th>Activity</th>
                                        <th>Status</th>
                                        <th>Joined</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $u): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center"
                                                          style="width:38px;height:38px;background:var(--electric-indigo);color:#fff;font-weight:700;font-size:.78rem;">
                                                        <?php
                                                        $av = $u['profile_picture'] ?? '';
                                                        $avPath = __DIR__ . '/../../uploads/profiles/' . $av;
                                                        if ($av && file_exists($avPath)): ?>
                                                            <img src="<?= APP_URL ?>/uploads/profiles/<?= e($av) ?>"
                                                                 style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="">
                                                        <?php else: ?>
                                                            <?= e(user_initials($u['first_name'], $u['last_name'])) ?>
                                                        <?php endif; ?>
                                                    </span>
                                                    <div>
                                                        <div class="fw-semibold">
                                                            <?= e($u['first_name'] . ' ' . $u['last_name']) ?>
                                                        </div>
                                                        <small class="text-muted-2"><?= e($u['email']) ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?= e($u['school_id']) ?></td>
                                            <td>
                                                <span class="badge <?= $u['user_type'] === 'student' ? 'bg-indigo-soft text-indigo' : 'bg-teal-soft text-teal' ?>">
                                                    <?= e(ucfirst($u['user_type'])) ?>
                                                </span>
                                            </td>
                                            <td><?= e($u['college'] ?: '—') ?></td>
                                            <td>
                                                <div class="d-flex gap-2 small text-muted-2">
                                                    <span title="Complaints">
                                                        <i class="fa-solid fa-file-lines me-1"></i><?= (int)$u['complaints_count'] ?>
                                                    </span>
                                                    <span title="Feedback">
                                                        <i class="fa-solid fa-comment-dots me-1"></i><?= (int)$u['feedback_count'] ?>
                                                    </span>
                                                    <span title="Inquiries">
                                                        <i class="fa-solid fa-circle-question me-1"></i><?= (int)$u['inquiries_count'] ?>
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ((int)$u['status'] === 1 || $u['status'] === 'active'): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-muted-2"><?= e(format_date($u['created_at'])) ?></td>
                                            <td class="text-end">
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-light border" data-bs-toggle="dropdown">
                                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        <li>
                                                            <a class="dropdown-item"
                                                               href="<?= APP_URL ?>/admin/users/view.php?id=<?= (int)$u['id'] ?>">
                                                                <i class="fa-solid fa-eye me-2 text-muted-2"></i> View Profile
                                                            </a>
                                                        </li>
                                                        <li>
                                                            <a class="dropdown-item"
                                                               href="<?= APP_URL ?>/admin/users/reset_password.php?id=<?= (int)$u['id'] ?>">
                                                                <i class="fa-solid fa-key me-2 text-muted-2"></i> Reset Password
                                                            </a>
                                                        </li>
                                                        <li>
                                                            <a class="dropdown-item"
                                                               href="<?= APP_URL ?>/admin/users/toggle.php?id=<?= (int)$u['id'] ?>&to=<?= $u['status'] === 'active' ? 'inactive' : 'active' ?>">
                                                                <?php if ($u['status'] === 'active'): ?>
                                                                    <i class="fa-solid fa-circle-pause me-2 text-muted-2"></i> Deactivate
                                                                <?php else: ?>
                                                                    <i class="fa-solid fa-circle-play me-2 text-muted-2"></i> Activate
                                                                <?php endif; ?>
                                                            </a>
                                                        </li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <a class="dropdown-item text-danger" href="#"
                                                               onclick='confirmDelete(<?= (int)$u["id"] ?>, <?= json_encode($u["first_name"].' '.$u["last_name"], JSON_HEX_APOS|JSON_HEX_QUOT) ?>, <?= (int)$u["complaints_count"] ?>); return false;'>
                                                                <i class="fa-solid fa-trash me-2"></i> Delete User
                                                            </a>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fa-regular fa-users-slash"></i>
                            <p>No users match your filters.</p>
                            <a href="<?= APP_URL ?>/admin/users/index.php" class="btn btn-outline-primary btn-sm mt-3">
                                <i class="fa-solid fa-rotate-left me-1"></i> Clear Filters
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                    <small class="text-muted-2">Page <?= $page ?> of <?= $totalPages ?></small>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(build_q(['page' => $page - 1])) ?>">
                                <i class="fa-solid fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e(build_q(['page' => $i])) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(build_q(['page' => $page + 1])) ?>">
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>

        </main>
    </div>
</div>

<form action="delete.php" method="POST" id="deleteForm" style="display:none;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" id="delete_id">
</form>

<script>
function confirmDelete(id, name, complaints) {
    if (complaints > 0) {
        alert('Cannot delete "' + name + '".\n\nThis user has submitted ' + complaints + ' complaint(s).\nDeactivate the account instead to preserve records.');
        return;
    }
    if (confirm('Delete user "' + name + '"?\n\nThis permanently removes the account and all its feedback and inquiries. This cannot be undone.')) {
        document.getElementById('delete_id').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>