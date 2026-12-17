<?php
/**
 * admin/complaints/index.php — All Complaints
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$admin = current_admin();

/* ---------- Filters ---------- */
$search     = clean($_GET['q']           ?? '');
$status     = clean($_GET['status']      ?? '');
$priority   = clean($_GET['priority']    ?? '');
$category   = (int) ($_GET['category']   ?? 0);
$department = (int) ($_GET['department'] ?? 0);
$fromDate   = clean($_GET['from_date']   ?? '');
$toDate     = clean($_GET['to_date']     ?? '');
$sort       = clean($_GET['sort']        ?? 'newest');
$page       = max(1, (int) ($_GET['page'] ?? 1));
$perPage    = 10;
$offset     = ($page - 1) * $perPage;

$validStatuses   = ['submitted','pending_review','under_review','assigned','in_progress','resolved','rejected','closed'];
$validPriorities = ['low','normal','high','urgent'];
$validSorts      = ['newest','oldest','priority'];

if ($status   !== '' && !in_array($status,   $validStatuses,   true)) $status   = '';
if ($priority !== '' && !in_array($priority, $validPriorities, true)) $priority = '';
if (!in_array($sort, $validSorts, true)) $sort = 'newest';

/* ---------- Build WHERE ---------- */
$where  = [];
$params = [];

if ($search !== '') {
    $where[]  = '(c.title LIKE ? OR c.reference_no LIKE ? OR CONCAT(u.first_name," ",u.last_name) LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if ($status !== '')     { $where[] = 'c.status = ?';       $params[] = $status; }
if ($priority !== '')   { $where[] = 'c.priority = ?';     $params[] = $priority; }
if ($category > 0)      { $where[] = 'c.category_id = ?';  $params[] = $category; }
if ($department > 0)    { $where[] = 'c.department_id = ?';$params[] = $department; }
if ($fromDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
    $where[] = 'DATE(c.created_at) >= ?'; $params[] = $fromDate;
}
if ($toDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
    $where[] = 'DATE(c.created_at) <= ?'; $params[] = $toDate;
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

/* ---------- Sort ---------- */
switch ($sort) {
    case 'oldest':   $orderSql = 'c.created_at ASC'; break;
    case 'priority': $orderSql = "FIELD(c.priority,'urgent','high','normal','low'), c.created_at DESC"; break;
    default:         $orderSql = 'c.created_at DESC';
}

/* ---------- Count ---------- */
$countSql = "SELECT COUNT(*)
             FROM complaints c
             LEFT JOIN users u ON u.id = c.user_id
             $whereSql";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

/* ---------- Fetch ---------- */
$listSql = "SELECT c.id, c.reference_no, c.title, c.status, c.priority, c.created_at,
                   cat.name AS category, dep.name AS department,
                   CONCAT(u.first_name,' ',u.last_name) AS complainant,
                   u.user_type, u.school_id,
                   (SELECT COUNT(*) FROM complaint_responses cr WHERE cr.complaint_id = c.id) AS response_count
            FROM complaints c
            LEFT JOIN complaint_categories cat ON cat.id = c.category_id
            LEFT JOIN departments dep ON dep.id = c.department_id
            LEFT JOIN users u ON u.id = c.user_id
            $whereSql
            ORDER BY $orderSql
            LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($listSql);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

/* ---------- Status tab counts ---------- */
$tabCounts = ['all' => (int)$pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn()];
foreach ($validStatuses as $s) {
    $tabCounts[$s] = 0;
}
$tabRows = $pdo->query("SELECT status, COUNT(*) AS c FROM complaints GROUP BY status")->fetchAll();
foreach ($tabRows as $r) {
    if (isset($tabCounts[$r['status']])) $tabCounts[$r['status']] = (int)$r['c'];
}

/* ---------- Filter data ---------- */
$categories  = $pdo->query("SELECT id, name FROM complaint_categories WHERE is_active = 1 ORDER BY name ASC")->fetchAll();
$departments = $pdo->query("SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name ASC")->fetchAll();

/* ---------- Helpers ---------- */
function admin_build_query(array $overrides = []): string {
    $keys = ['q','status','priority','category','department','from_date','to_date','sort','page'];
    $base = [];
    foreach ($keys as $k) { $base[$k] = $_GET[$k] ?? ''; }
    $merged = array_merge($base, $overrides);
    $merged = array_filter($merged, fn($v) => $v !== '' && $v !== null);
    return $merged ? '?' . http_build_query($merged) : '';
}

$statusTabs = [
    ''               => 'All',
    'submitted'      => 'Submitted',
    'pending_review' => 'Pending Review',
    'under_review'   => 'Under Review',
    'assigned'       => 'Assigned',
    'in_progress'    => 'In Progress',
    'resolved'       => 'Resolved',
    'rejected'       => 'Rejected',
    'closed'         => 'Closed',
];

$page_title      = 'All Complaints';
$page_breadcrumb = 'Admin / Complaint Management';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Complaint Management';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header">
                <h1>Complaint Management</h1>
                <p>Review, assign, respond to, and resolve complaints submitted by students and faculty.</p>
            </div>

            <!-- Status tabs -->
            <div class="panel mb-3">
                <div class="panel-body p-2">
                    <ul class="nav nav-pills flex-nowrap overflow-auto" style="gap:.35rem;">
                        <?php foreach ($statusTabs as $val => $label): ?>
                            <?php
                            $countKey = $val === '' ? 'all' : $val;
                            $count    = $tabCounts[$countKey] ?? 0;
                            $isActive = ($status === $val);
                            ?>
                            <li class="nav-item">
                                <a class="nav-link <?= $isActive ? 'active' : '' ?>"
                                   style="white-space:nowrap;font-size:.82rem;font-weight:600;
                                          <?= $isActive ? 'background:var(--electric-indigo);color:#fff;' : 'color:var(--text-muted);' ?>"
                                   href="<?= e(admin_build_query(['status' => $val, 'page' => 1])) ?>">
                                    <?= e($label) ?>
                                    <span class="badge ms-1 <?= $isActive ? 'bg-white text-dark' : 'bg-light text-dark' ?>"
                                          style="font-size:.68rem;">
                                        <?= (int)$count ?>
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <!-- Filters -->
            <div class="panel">
                <div class="panel-body">
                    <form method="GET" action="" class="row g-2 align-items-end">
                        <input type="hidden" name="status" value="<?= e($status) ?>">
                        <div class="col-lg-4 col-md-6">
                            <label class="form-label small">Search</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white">
                                    <i class="fa-solid fa-magnifying-glass text-muted-2"></i>
                                </span>
                                <input type="text" class="form-control" name="q"
                                       placeholder="Reference, title, or complainant"
                                       value="<?= e($search) ?>">
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small">Priority</label>
                            <select name="priority" class="form-select">
                                <option value="">All</option>
                                <?php foreach ($validPriorities as $p): ?>
                                    <option value="<?= $p ?>" <?= $priority === $p ? 'selected' : '' ?>>
                                        <?= ucfirst($p) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small">Category</label>
                            <select name="category" class="form-select">
                                <option value="">All</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int)$cat['id'] ?>"
                                        <?= $category === (int)$cat['id'] ? 'selected' : '' ?>>
                                        <?= e($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small">Department</label>
                            <select name="department" class="form-select">
                                <option value="">All</option>
                                <?php foreach ($departments as $dep): ?>
                                    <option value="<?= (int)$dep['id'] ?>"
                                        <?= $department === (int)$dep['id'] ? 'selected' : '' ?>>
                                        <?= e($dep['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-12">
                            <label class="form-label small">Sort By</label>
                            <select name="sort" class="form-select">
                                <option value="newest"   <?= $sort === 'newest'   ? 'selected' : '' ?>>Newest First</option>
                                <option value="oldest"   <?= $sort === 'oldest'   ? 'selected' : '' ?>>Oldest First</option>
                                <option value="priority" <?= $sort === 'priority' ? 'selected' : '' ?>>Priority</option>
                            </select>
                        </div>

                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small">From Date</label>
                            <input type="date" class="form-control" name="from_date" value="<?= e($fromDate) ?>">
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small">To Date</label>
                            <input type="date" class="form-control" name="to_date" value="<?= e($toDate) ?>">
                        </div>
                        <div class="col-lg-6 col-md-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-filter me-1"></i> Apply Filters
                            </button>
                            <a href="<?= APP_URL ?>/admin/complaints/index.php" class="btn btn-light border">
                                <i class="fa-solid fa-rotate-left me-1"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Results -->
            <div class="panel">
                <div class="panel-head">
                    <h3>
                        <i class="fa-solid fa-list-check me-2 text-indigo"></i>
                        Complaints
                        <span class="badge bg-light text-dark ms-2 fw-semibold"><?= $totalRows ?></span>
                    </h3>
                </div>
                <div class="panel-body p-0">
                    <?php if (!empty($complaints)): ?>
                        <div class="table-responsive">
                            <table class="table-modern">
                                <thead>
                                    <tr>
                                        <th>Reference No.</th>
                                        <th>Complainant</th>
                                        <th>Title</th>
                                        <th>Category</th>
                                        <th>Department</th>
                                        <th>Priority</th>
                                        <th>Status</th>
                                        <th>Submitted</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($complaints as $c): ?>
                                        <tr>
                                            <td>
                                                <a href="<?= APP_URL ?>/admin/complaints/view.php?id=<?= (int)$c['id'] ?>"
                                                   class="ref-link">
                                                    <?= e($c['reference_no']) ?>
                                                </a>
                                            </td>
                                            <td>
                                                <div class="fw-semibold"><?= e($c['complainant'] ?: '—') ?></div>
                                                <small class="text-muted-2">
                                                    <?= e(ucfirst($c['user_type'] ?: '')) ?>
                                                    <?php if (!empty($c['school_id'])): ?>
                                                        &bull; <?= e($c['school_id']) ?>
                                                    <?php endif; ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="fw-semibold">
                                                    <?= e(mb_strimwidth($c['title'], 0, 42, '…')) ?>
                                                </div>
                                                <?php if ((int)$c['response_count'] > 0): ?>
                                                    <small class="text-muted-2">
                                                        <i class="fa-regular fa-comments me-1"></i>
                                                        <?= (int)$c['response_count'] ?>
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= e($c['category'] ?: '—') ?></td>
                                            <td>
                                                <?= e($c['department'] ?: '—') ?>
                                                <?php if (empty($c['department'])): ?>
                                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle ms-1"
                                                          style="font-size:.65rem;">Unassigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= priority_badge($c['priority']) ?></td>
                                            <td><?= status_badge($c['status']) ?></td>
                                            <td class="text-muted-2"><?= e(format_date($c['created_at'])) ?></td>
                                            <td class="text-end">
                                                <a href="<?= APP_URL ?>/admin/complaints/view.php?id=<?= (int)$c['id'] ?>"
                                                   class="btn btn-sm btn-outline-primary"
                                                   title="Manage">
                                                    <i class="fa-solid fa-pen-to-square me-1"></i> Manage
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fa-regular fa-folder-open"></i>
                            <p>No complaints match your filters.</p>
                            <a href="<?= APP_URL ?>/admin/complaints/index.php"
                               class="btn btn-outline-primary btn-sm mt-3">
                                <i class="fa-solid fa-rotate-left me-1"></i> Clear Filters
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                    <small class="text-muted-2">
                        Showing <?= count($complaints) ?> of <?= $totalRows ?>
                        (page <?= $page ?> of <?= $totalPages ?>)
                    </small>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(admin_build_query(['page' => $page - 1])) ?>">
                                <i class="fa-solid fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php
                        $start = max(1, $page - 2);
                        $end   = min($totalPages, $page + 2);
                        for ($i = $start; $i <= $end; $i++):
                        ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e(admin_build_query(['page' => $i])) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(admin_build_query(['page' => $page + 1])) ?>">
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>