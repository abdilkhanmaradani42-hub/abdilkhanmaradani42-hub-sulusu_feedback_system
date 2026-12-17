<?php
/**
 * admin/reports/index.php — Complaint Report Builder
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

/* ---------- Filters ---------- */
$fromDate   = clean($_GET['from_date']   ?? '');
$toDate     = clean($_GET['to_date']     ?? '');
$status     = clean($_GET['status']      ?? '');
$priority   = clean($_GET['priority']    ?? '');
$category   = (int) ($_GET['category']   ?? 0);
$department = (int) ($_GET['department'] ?? 0);
$userType   = clean($_GET['user_type']   ?? '');
$groupBy    = clean($_GET['group_by']    ?? 'none'); // none|status|priority|category|department|month

$validStatuses   = ['submitted','pending_review','under_review','assigned','in_progress','resolved','rejected','closed'];
$validPriorities = ['low','normal','high','urgent'];
$validGroups     = ['none','status','priority','category','department','month','user_type'];
$validUserTypes  = ['student','faculty'];

if ($status   !== '' && !in_array($status,   $validStatuses,   true)) $status   = '';
if ($priority !== '' && !in_array($priority, $validPriorities, true)) $priority = '';
if ($userType !== '' && !in_array($userType, $validUserTypes,  true)) $userType = '';
if (!in_array($groupBy, $validGroups, true)) $groupBy = 'none';

/* ---------- Build WHERE ---------- */
$where  = [];
$params = [];

if ($fromDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
    $where[] = 'DATE(c.created_at) >= ?'; $params[] = $fromDate;
}
if ($toDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
    $where[] = 'DATE(c.created_at) <= ?'; $params[] = $toDate;
}
if ($status !== '')     { $where[] = 'c.status = ?';        $params[] = $status; }
if ($priority !== '')   { $where[] = 'c.priority = ?';      $params[] = $priority; }
if ($category > 0)      { $where[] = 'c.category_id = ?';   $params[] = $category; }
if ($department > 0)    { $where[] = 'c.department_id = ?'; $params[] = $department; }
if ($userType !== '')   { $where[] = 'u.user_type = ?';     $params[] = $userType; }
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

/* ---------- Summary statistics ---------- */
$sumSql = "SELECT
    COUNT(*) AS total,
    SUM(CASE WHEN c.status IN ('submitted','pending_review') THEN 1 ELSE 0 END) AS pending,
    SUM(CASE WHEN c.status = 'under_review' THEN 1 ELSE 0 END) AS under_review,
    SUM(CASE WHEN c.status IN ('assigned','in_progress') THEN 1 ELSE 0 END) AS in_progress,
    SUM(CASE WHEN c.status = 'resolved' THEN 1 ELSE 0 END) AS resolved,
    SUM(CASE WHEN c.status = 'rejected' THEN 1 ELSE 0 END) AS rejected,
    SUM(CASE WHEN c.status = 'closed' THEN 1 ELSE 0 END) AS closed,
    SUM(CASE WHEN c.priority = 'urgent' THEN 1 ELSE 0 END) AS urgent,
    SUM(CASE WHEN c.priority = 'high' THEN 1 ELSE 0 END) AS high,
    ROUND(AVG(CASE WHEN c.resolved_at IS NOT NULL THEN TIMESTAMPDIFF(HOUR, c.created_at, c.resolved_at) END), 1) AS avg_resolution_hours
    FROM complaints c
    LEFT JOIN users u ON u.id = c.user_id
    $whereSql";
$sumStmt = $pdo->prepare($sumSql);
$sumStmt->execute($params);
$s = $sumStmt->fetch();

/* ---------- Group-by output ---------- */
$groupedRows = [];
$groupLabel = '';
if ($groupBy !== 'none') {
    $groupMap = [
        'status'     => ['col' => 'c.status',      'label' => 'Status'],
        'priority'   => ['col' => 'c.priority',    'label' => 'Priority'],
        'category'   => ['col' => 'cat.name',      'label' => 'Category'],
        'department' => ['col' => 'dep.name',      'label' => 'Department'],
        'month'      => ['col' => "DATE_FORMAT(c.created_at, '%Y-%m')", 'label' => 'Month'],
        'user_type'  => ['col' => 'u.user_type',   'label' => 'User Type'],
    ];
    $col = $groupMap[$groupBy]['col'];
    $groupLabel = $groupMap[$groupBy]['label'];

    $groupSql = "SELECT $col AS grp, COUNT(*) AS c
                 FROM complaints c
                 LEFT JOIN users u ON u.id = c.user_id
                 LEFT JOIN complaint_categories cat ON cat.id = c.category_id
                 LEFT JOIN departments dep ON dep.id = c.department_id
                 $whereSql
                 GROUP BY grp
                 ORDER BY c DESC";
    $gStmt = $pdo->prepare($groupSql);
    $gStmt->execute($params);
    $groupedRows = $gStmt->fetchAll();
}

/* ---------- Result rows (paginated) ---------- */
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset  = ($page - 1) * $perPage;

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

$listSql = "SELECT c.id, c.reference_no, c.title, c.status, c.priority, c.created_at, c.resolved_at,
                   cat.name AS category, dep.name AS department,
                   CONCAT(u.first_name,' ',u.last_name) AS complainant, u.user_type
            FROM complaints c
            LEFT JOIN users u ON u.id = c.user_id
            LEFT JOIN complaint_categories cat ON cat.id = c.category_id
            LEFT JOIN departments dep ON dep.id = c.department_id
            $whereSql
            ORDER BY c.created_at DESC
            LIMIT $perPage OFFSET $offset";
$listStmt = $pdo->prepare($listSql);
$listStmt->execute($params);
$rows = $listStmt->fetchAll();

/* ---------- Filter data ---------- */
$categories  = $pdo->query("SELECT id, name FROM complaint_categories ORDER BY name ASC")->fetchAll();
$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name ASC")->fetchAll();

/* ---------- Helpers ---------- */
function rq(array $overrides = []): string {
    $keys = ['from_date','to_date','status','priority','category','department','user_type','group_by','page'];
    $base = [];
    foreach ($keys as $k) { $base[$k] = $_GET[$k] ?? ''; }
    $merged = array_filter(array_merge($base, $overrides), fn($v) => $v !== '' && $v !== null);
    return $merged ? '?' . http_build_query($merged) : '';
}
function pretty_status($st) { return ucwords(str_replace('_', ' ', $st)); }

$page_title      = 'Complaint Reports';
$page_breadcrumb = 'Admin / Reports / Complaints';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Complaint Reports';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1>Complaint Reports</h1>
                    <p>Generate filtered reports for complaints with export and print options.</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= APP_URL ?>/admin/reports/export.php<?= e(rq()) ?>"
                       class="btn btn-outline-primary btn-sm">
                        <i class="fa-solid fa-file-csv me-1"></i> Export CSV
                    </a>
                    <a href="<?= APP_URL ?>/admin/reports/print.php<?= e(rq()) ?>"
                       target="_blank"
                       class="btn btn-outline-primary btn-sm">
                        <i class="fa-solid fa-print me-1"></i> Print View
                    </a>
                    <a href="<?= APP_URL ?>/admin/reports/analytics.php"
                       class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-chart-line me-1"></i> Analytics
                    </a>
                </div>
            </div>

            <!-- Filter card -->
            <div class="panel">
                <div class="panel-head">
                    <h3><i class="fa-solid fa-filter me-2 text-indigo"></i>Report Filters</h3>
                </div>
                <div class="panel-body">
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small">From Date</label>
                            <input type="date" class="form-control" name="from_date" value="<?= e($fromDate) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">To Date</label>
                            <input type="date" class="form-control" name="to_date" value="<?= e($toDate) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Status</label>
                            <select name="status" class="form-select">
                                <option value="">All Statuses</option>
                                <?php foreach ($validStatuses as $st): ?>
                                    <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>>
                                        <?= e(pretty_status($st)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Priority</label>
                            <select name="priority" class="form-select">
                                <option value="">All Priorities</option>
                                <?php foreach ($validPriorities as $pr): ?>
                                    <option value="<?= $pr ?>" <?= $priority === $pr ? 'selected' : '' ?>>
                                        <?= ucfirst($pr) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Category</label>
                            <select name="category" class="form-select">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int)$cat['id'] ?>" <?= $category === (int)$cat['id'] ? 'selected' : '' ?>>
                                        <?= e($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Department</label>
                            <select name="department" class="form-select">
                                <option value="">All Departments</option>
                                <?php foreach ($departments as $dep): ?>
                                    <option value="<?= (int)$dep['id'] ?>" <?= $department === (int)$dep['id'] ? 'selected' : '' ?>>
                                        <?= e($dep['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">User Type</label>
                            <select name="user_type" class="form-select">
                                <option value="">All Users</option>
                                <option value="student" <?= $userType === 'student' ? 'selected' : '' ?>>Student</option>
                                <option value="faculty" <?= $userType === 'faculty' ? 'selected' : '' ?>>Faculty</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Group By</label>
                            <select name="group_by" class="form-select">
                                <option value="none"       <?= $groupBy === 'none'       ? 'selected' : '' ?>>No grouping (raw list)</option>
                                <option value="status"     <?= $groupBy === 'status'     ? 'selected' : '' ?>>Status</option>
                                <option value="priority"   <?= $groupBy === 'priority'   ? 'selected' : '' ?>>Priority</option>
                                <option value="category"   <?= $groupBy === 'category'   ? 'selected' : '' ?>>Category</option>
                                <option value="department" <?= $groupBy === 'department' ? 'selected' : '' ?>>Department</option>
                                <option value="month"      <?= $groupBy === 'month'      ? 'selected' : '' ?>>Month</option>
                                <option value="user_type"  <?= $groupBy === 'user_type'  ? 'selected' : '' ?>>User Type</option>
                            </select>
                        </div>
                        <div class="col-md-12 d-flex gap-2">
                            <button class="btn btn-primary">
                                <i class="fa-solid fa-chart-simple me-1"></i> Generate Report
                            </button>
                            <a href="<?= APP_URL ?>/admin/reports/index.php" class="btn btn-light border">
                                <i class="fa-solid fa-rotate-left me-1"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Summary cards -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-indigo"><i class="fa-solid fa-file-lines"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($s['total'] ?? 0) ?></div>
                            <div class="sc-label">Total Complaints</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-warning"><i class="fa-solid fa-hourglass-half"></i></span>
                        <div>
                            <div class="sc-value">
                                <?= (int)($s['pending'] ?? 0) + (int)($s['under_review'] ?? 0) + (int)($s['in_progress'] ?? 0) ?>
                            </div>
                            <div class="sc-label">Active</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-success"><i class="fa-solid fa-circle-check"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($s['resolved'] ?? 0) ?></div>
                            <div class="sc-label">Resolved</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-teal"><i class="fa-solid fa-clock"></i></span>
                        <div>
                            <div class="sc-value">
                                <?php
                                $avg = (float)($s['avg_resolution_hours'] ?? 0);
                                if ($avg <= 0) {
                                    echo '—';
                                } elseif ($avg < 24) {
                                    echo round($avg, 1) . 'h';
                                } else {
                                    echo round($avg / 24, 1) . 'd';
                                }
                                ?>
                            </div>
                            <div class="sc-label">Avg. Resolution</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grouped summary -->
            <?php if ($groupBy !== 'none' && !empty($groupedRows)): ?>
                <div class="panel">
                    <div class="panel-head">
                        <h3>
                            <i class="fa-solid fa-layer-group me-2 text-indigo"></i>
                            Grouped by <?= e($groupLabel) ?>
                        </h3>
                    </div>
                    <div class="panel-body p-0">
                        <div class="table-responsive">
                            <table class="table-modern">
                                <thead>
                                    <tr>
                                        <th><?= e($groupLabel) ?></th>
                                        <th class="text-end">Count</th>
                                        <th class="text-end">% of Total</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $totalForPct = max(1, (int)($s['total'] ?? 1));
                                    foreach ($groupedRows as $g):
                                        $pct = round(((int)$g['c'] / $totalForPct) * 100, 1);
                                        $labelDisplay = $g['grp'] ?: 'Unassigned / Unknown';
                                        if ($groupBy === 'status' || $groupBy === 'priority') {
                                            $labelDisplay = ucwords(str_replace('_', ' ', $labelDisplay));
                                        }
                                        if ($groupBy === 'user_type') {
                                            $labelDisplay = ucfirst($labelDisplay);
                                        }
                                    ?>
                                        <tr>
                                            <td class="fw-semibold"><?= e($labelDisplay) ?></td>
                                            <td class="text-end fw-bold"><?= (int)$g['c'] ?></td>
                                            <td class="text-end"><?= $pct ?>%</td>
                                            <td style="width:40%;">
                                                <div style="height:6px;background:#F1F5F9;border-radius:4px;overflow:hidden;">
                                                    <div style="height:100%;width:<?= $pct ?>%;background:var(--electric-indigo);"></div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Raw list -->
            <?php if ($groupBy === 'none'): ?>
                <div class="panel">
                    <div class="panel-head">
                        <h3>
                            <i class="fa-solid fa-list-check me-2 text-indigo"></i>
                            Report Results
                            <span class="badge bg-light text-dark ms-2 fw-semibold"><?= $totalRows ?></span>
                        </h3>
                    </div>
                    <div class="panel-body p-0">
                        <?php if (!empty($rows)): ?>
                            <div class="table-responsive">
                                <table class="table-modern">
                                    <thead>
                                        <tr>
                                            <th>Reference</th>
                                            <th>Complainant</th>
                                            <th>Category</th>
                                            <th>Department</th>
                                            <th>Priority</th>
                                            <th>Status</th>
                                            <th>Submitted</th>
                                            <th>Resolved</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($rows as $r): ?>
                                            <tr>
                                                <td><span class="ref-link"><?= e($r['reference_no']) ?></span></td>
                                                <td>
                                                    <div class="fw-semibold"><?= e($r['complainant']) ?></div>
                                                    <small class="text-muted-2 text-capitalize"><?= e($r['user_type']) ?></small>
                                                </td>
                                                <td><?= e($r['category'] ?: '—') ?></td>
                                                <td><?= e($r['department'] ?: '—') ?></td>
                                                <td><?= priority_badge($r['priority']) ?></td>
                                                <td><?= status_badge($r['status']) ?></td>
                                                <td class="text-muted-2"><?= e(format_date($r['created_at'])) ?></td>
                                                <td class="text-muted-2">
                                                    <?= $r['resolved_at'] ? e(format_date($r['resolved_at'])) : '—' ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fa-regular fa-folder-open"></i>
                                <p>No complaints match the selected filters.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                        <small class="text-muted-2">Page <?= $page ?> of <?= $totalPages ?> &bull; <?= $totalRows ?> results</small>
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= e(rq(['page' => $page - 1])) ?>">
                                    <i class="fa-solid fa-chevron-left"></i>
                                </a>
                            </li>
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= e(rq(['page' => $i])) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= e(rq(['page' => $page + 1])) ?>">
                                    <i class="fa-solid fa-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>