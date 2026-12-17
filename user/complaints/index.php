<?php
/**
 * user/complaints/index.php — My Complaints
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

$u      = current_user();
$userId = (int) $u['id'];

/* ---------- Filters ---------- */
$search   = clean($_GET['q']       ?? '');
$status   = clean($_GET['status']  ?? '');
$priority = clean($_GET['priority'] ?? '');
$category = (int) ($_GET['category'] ?? 0);
$page     = max(1, (int) ($_GET['page'] ?? 1));

$perPage = 10;
$offset  = ($page - 1) * $perPage;

$validStatuses   = ['submitted','pending_review','under_review','assigned','in_progress','resolved','rejected','closed'];
$validPriorities = ['low','normal','high','urgent'];

if ($status   !== '' && !in_array($status,   $validStatuses,   true)) $status   = '';
if ($priority !== '' && !in_array($priority, $validPriorities, true)) $priority = '';

/* ---------- Build WHERE ---------- */
$where  = ['c.user_id = ?'];
$params = [$userId];

if ($search !== '') {
    $where[]  = '(c.title LIKE ? OR c.reference_no LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if ($status !== '') {
    $where[]  = 'c.status = ?';
    $params[] = $status;
}
if ($priority !== '') {
    $where[]  = 'c.priority = ?';
    $params[] = $priority;
}
if ($category > 0) {
    $where[]  = 'c.category_id = ?';
    $params[] = $category;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

/* ---------- Count ---------- */
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM complaints c $whereSql");
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

/* ---------- Fetch rows ---------- */
$sql = "SELECT c.id, c.reference_no, c.title, c.status, c.priority, c.created_at, c.updated_at,
               cat.name AS category, dep.name AS department,
               (SELECT COUNT(*) FROM complaint_responses cr WHERE cr.complaint_id = c.id) AS response_count
        FROM complaints c
        LEFT JOIN complaint_categories cat ON cat.id = c.category_id
        LEFT JOIN departments dep ON dep.id = c.department_id
        $whereSql
        ORDER BY c.created_at DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

/* ---------- Categories for filter ---------- */
$categories = $pdo->query(
    "SELECT id, name FROM complaint_categories WHERE is_active = 1 ORDER BY name ASC"
)->fetchAll();

/* ---------- Helpers ---------- */
function build_query(array $overrides = []): string {
    $base = [
        'q'        => $_GET['q']        ?? '',
        'status'   => $_GET['status']   ?? '',
        'priority' => $_GET['priority'] ?? '',
        'category' => $_GET['category'] ?? '',
        'page'     => $_GET['page']     ?? '',
    ];
    $merged = array_merge($base, $overrides);
    $merged = array_filter($merged, fn($v) => $v !== '' && $v !== null);
    return $merged ? '?' . http_build_query($merged) : '';
}

$page_title      = 'My Complaints';
$page_breadcrumb = 'Home / Complaints';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/user_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'My Complaints';
        include __DIR__ . '/../../includes/user_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <!-- Page header -->
            <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1>My Complaints</h1>
                    <p>Track the progress of every concern you've submitted.</p>
                </div>
                <a href="<?= APP_URL ?>/user/complaints/submit.php" class="btn btn-primary">
                    <i class="fa-solid fa-circle-plus me-2"></i> New Complaint
                </a>
            </div>

            <!-- Filters -->
            <div class="panel">
                <div class="panel-body">
                    <form method="GET" action="" class="row g-2 align-items-end">
                        <div class="col-lg-4 col-md-6">
                            <label class="form-label small">Search</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted-2"></i></span>
                                <input type="text" class="form-control" name="q"
                                       placeholder="Reference no. or title"
                                       value="<?= e($search) ?>">
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small">Status</label>
                            <select name="status" class="form-select">
                                <option value="">All</option>
                                <?php foreach ($validStatuses as $s): ?>
                                    <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>>
                                        <?= ucwords(str_replace('_',' ', $s)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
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
                        <div class="col-lg-2 col-md-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-fill">
                                <i class="fa-solid fa-filter me-1"></i> Filter
                            </button>
                            <a href="<?= APP_URL ?>/user/complaints/index.php" class="btn btn-light border">
                                <i class="fa-solid fa-rotate-left"></i>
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
                        Results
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
                                        <th>Title</th>
                                        <th>Category</th>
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
                                                <a href="<?= APP_URL ?>/user/complaints/view.php?id=<?= (int)$c['id'] ?>"
                                                   class="ref-link">
                                                    <?= e($c['reference_no']) ?>
                                                </a>
                                            </td>
                                            <td>
                                                <div class="fw-semibold">
                                                    <?= e(mb_strimwidth($c['title'], 0, 46, '…')) ?>
                                                </div>
                                                <?php if ((int)$c['response_count'] > 0): ?>
                                                    <small class="text-muted-2">
                                                        <i class="fa-regular fa-comments me-1"></i>
                                                        <?= (int)$c['response_count'] ?> response<?= (int)$c['response_count'] === 1 ? '' : 's' ?>
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= e($c['category'] ?: '—') ?></td>
                                            <td><?= priority_badge($c['priority']) ?></td>
                                            <td><?= status_badge($c['status']) ?></td>
                                            <td class="text-muted-2"><?= e(format_date($c['created_at'])) ?></td>
                                            <td class="text-end">
                                                <a href="<?= APP_URL ?>/user/complaints/view.php?id=<?= (int)$c['id'] ?>"
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fa-solid fa-eye me-1"></i> View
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
                            <p>
                                <?= ($search || $status || $priority || $category)
                                    ? 'No complaints match your filters.'
                                    : "You haven't submitted any complaints yet." ?>
                            </p>
                            <?php if (!$search && !$status && !$priority && !$category): ?>
                                <a href="<?= APP_URL ?>/user/complaints/submit.php"
                                   class="btn btn-primary btn-sm mt-3">
                                    <i class="fa-solid fa-circle-plus me-1"></i> Submit Your First Concern
                                </a>
                            <?php else: ?>
                                <a href="<?= APP_URL ?>/user/complaints/index.php"
                                   class="btn btn-outline-primary btn-sm mt-3">
                                    <i class="fa-solid fa-rotate-left me-1"></i> Clear Filters
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                    <small class="text-muted-2">
                        Showing <?= count($complaints) ?> of <?= $totalRows ?> complaints
                        (page <?= $page ?> of <?= $totalPages ?>)
                    </small>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(build_query(['page' => $page - 1])) ?>">
                                <i class="fa-solid fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php
                        $start = max(1, $page - 2);
                        $end   = min($totalPages, $page + 2);
                        for ($i = $start; $i <= $end; $i++):
                        ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e(build_query(['page' => $i])) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(build_query(['page' => $page + 1])) ?>">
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