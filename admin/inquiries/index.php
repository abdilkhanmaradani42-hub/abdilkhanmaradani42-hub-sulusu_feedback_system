<?php
/**
 * admin/inquiries/index.php — Manage Inquiries
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$search   = clean($_GET['q']        ?? '');
$status   = clean($_GET['status']   ?? '');
$category = clean($_GET['category'] ?? '');
$fromDate = clean($_GET['from_date'] ?? '');
$toDate   = clean($_GET['to_date']   ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 10;
$offset   = ($page - 1) * $perPage;

$validStatuses = ['new','answered','closed'];
if ($status !== '' && !in_array($status, $validStatuses, true)) $status = '';

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = '(i.subject LIKE ? OR i.message LIKE ? OR CONCAT(u.first_name," ",u.last_name) LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if ($status !== '')   { $where[] = 'i.status = ?';   $params[] = $status; }
if ($category !== '') { $where[] = 'i.category = ?'; $params[] = $category; }
if ($fromDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
    $where[] = 'DATE(i.created_at) >= ?'; $params[] = $fromDate;
}
if ($toDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
    $where[] = 'DATE(i.created_at) <= ?'; $params[] = $toDate;
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$countSql = "SELECT COUNT(*) FROM inquiries i LEFT JOIN users u ON u.id = i.user_id $whereSql";
$count = $pdo->prepare($countSql);
$count->execute($params);
$totalRows  = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

$sql = "SELECT i.id, i.category, i.subject, i.status, i.created_at,
               CONCAT(u.first_name,' ',u.last_name) AS submitter,
               u.user_type, u.school_id,
               (SELECT COUNT(*) FROM inquiry_responses r WHERE r.inquiry_id = i.id) AS response_count
        FROM inquiries i
        LEFT JOIN users u ON u.id = i.user_id
        $whereSql
        ORDER BY i.created_at DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$inquiries = $stmt->fetchAll();

$summary = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) AS new_c,
        SUM(CASE WHEN status = 'answered' THEN 1 ELSE 0 END) AS answered_c,
        SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) AS closed_c
     FROM inquiries"
)->fetch();

$categoryList = $pdo->query("SELECT DISTINCT category FROM inquiries ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);

function a_build_q(array $overrides = []): string {
    $keys = ['q','status','category','from_date','to_date','page'];
    $base = [];
    foreach ($keys as $k) { $base[$k] = $_GET[$k] ?? ''; }
    $merged = array_filter(array_merge($base, $overrides), fn($v) => $v !== '' && $v !== null);
    return $merged ? '?' . http_build_query($merged) : '';
}

function inq_badge($status) {
    $map = ['new' => 'info', 'answered' => 'success', 'closed' => 'secondary'];
    return '<span class="badge bg-' . ($map[$status] ?? 'secondary') . '">' . ucfirst($status) . '</span>';
}

$page_title      = 'Inquiry Management';
$page_breadcrumb = 'Admin / Communication / Inquiries';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Inquiry Management';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header">
                <h1>Inquiry Management</h1>
                <p>Respond to questions and information requests from students and faculty.</p>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-indigo"><i class="fa-solid fa-circle-question"></i></span>
                        <div><div class="sc-value"><?= (int)($summary['total'] ?? 0) ?></div><div class="sc-label">Total</div></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-danger"><i class="fa-solid fa-circle-dot"></i></span>
                        <div><div class="sc-value"><?= (int)($summary['new_c'] ?? 0) ?></div><div class="sc-label">Unanswered</div></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-success"><i class="fa-solid fa-circle-check"></i></span>
                        <div><div class="sc-value"><?= (int)($summary['answered_c'] ?? 0) ?></div><div class="sc-label">Answered</div></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-warning"><i class="fa-solid fa-lock"></i></span>
                        <div><div class="sc-value"><?= (int)($summary['closed_c'] ?? 0) ?></div><div class="sc-label">Closed</div></div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-body">
                    <form method="GET" action="" class="row g-2 align-items-end">
                        <div class="col-lg-4 col-md-6">
                            <label class="form-label small">Search</label>
                            <input type="text" class="form-control" name="q"
                                   placeholder="Subject, message, or submitter"
                                   value="<?= e($search) ?>">
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small">Status</label>
                            <select name="status" class="form-select">
                                <option value="">All</option>
                                <option value="new"      <?= $status === 'new'      ? 'selected' : '' ?>>New</option>
                                <option value="answered" <?= $status === 'answered' ? 'selected' : '' ?>>Answered</option>
                                <option value="closed"   <?= $status === 'closed'   ? 'selected' : '' ?>>Closed</option>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small">Category</label>
                            <select name="category" class="form-select">
                                <option value="">All</option>
                                <?php foreach ($categoryList as $cat): ?>
                                    <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                                        <?= e($cat) ?>
                                    </option>
                                <?php endforeach; ?>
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
                        <div class="col-lg-9 col-md-12 d-flex gap-2">
                            <button class="btn btn-primary">
                                <i class="fa-solid fa-filter me-1"></i> Apply Filters
                            </button>
                            <a href="<?= APP_URL ?>/admin/inquiries/index.php" class="btn btn-light border">
                                <i class="fa-solid fa-rotate-left me-1"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h3>
                        <i class="fa-solid fa-circle-question me-2 text-indigo"></i>
                        Inquiries
                        <span class="badge bg-light text-dark ms-2 fw-semibold"><?= $totalRows ?></span>
                    </h3>
                </div>
                <div class="panel-body p-0">
                    <?php if (!empty($inquiries)): ?>
                        <div class="table-responsive">
                            <table class="table-modern">
                                <thead>
                                    <tr>
                                        <th>Reference</th>
                                        <th>Submitter</th>
                                        <th>Subject</th>
                                        <th>Category</th>
                                        <th>Responses</th>
                                        <th>Status</th>
                                        <th>Sent</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($inquiries as $i): ?>
                                        <tr>
                                            <td>
                                                <span class="ref-link">
                                                    INQ-<?= str_pad((string)$i['id'], 5, '0', STR_PAD_LEFT) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="fw-semibold"><?= e($i['submitter'] ?: '—') ?></div>
                                                <small class="text-muted-2 text-capitalize">
                                                    <?= e($i['user_type'] ?: '') ?>
                                                    <?php if (!empty($i['school_id'])): ?>
                                                        &bull; <?= e($i['school_id']) ?>
                                                    <?php endif; ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="fw-semibold">
                                                    <?= e(mb_strimwidth($i['subject'], 0, 45, '…')) ?>
                                                </div>
                                            </td>
                                            <td><?= e($i['category']) ?></td>
                                            <td>
                                                <span class="badge bg-indigo-soft text-indigo">
                                                    <?= (int)$i['response_count'] ?>
                                                </span>
                                            </td>
                                            <td><?= inq_badge($i['status']) ?></td>
                                            <td class="text-muted-2"><?= e(format_date($i['created_at'])) ?></td>
                                            <td class="text-end">
                                                <a href="<?= APP_URL ?>/admin/inquiries/view.php?id=<?= (int)$i['id'] ?>"
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fa-solid fa-reply me-1"></i> Respond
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
                            <p>No inquiries match your filters.</p>
                            <a href="<?= APP_URL ?>/admin/inquiries/index.php" class="btn btn-outline-primary btn-sm mt-3">
                                <i class="fa-solid fa-rotate-left me-1"></i> Clear Filters
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                    <small class="text-muted-2">Page <?= $page ?> of <?= $totalPages ?></small>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(a_build_q(['page' => $page - 1])) ?>"><i class="fa-solid fa-chevron-left"></i></a>
                        </li>
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e(a_build_q(['page' => $i])) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(a_build_q(['page' => $page + 1])) ?>"><i class="fa-solid fa-chevron-right"></i></a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>