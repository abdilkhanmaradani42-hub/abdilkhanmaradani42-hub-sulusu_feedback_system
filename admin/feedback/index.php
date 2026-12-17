<?php
/**
 * admin/feedback/index.php — Manage Feedback
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$search   = clean($_GET['q']        ?? '');
$status   = clean($_GET['status']   ?? '');
$category = clean($_GET['category'] ?? '');
$ratingF  = (int) ($_GET['rating']  ?? 0);
$fromDate = clean($_GET['from_date'] ?? '');
$toDate   = clean($_GET['to_date']   ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 10;
$offset   = ($page - 1) * $perPage;

$validStatuses = ['new','reviewed','archived'];
if ($status !== '' && !in_array($status, $validStatuses, true)) $status = '';

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = '(f.subject LIKE ? OR f.message LIKE ? OR CONCAT(u.first_name," ",u.last_name) LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if ($status !== '')     { $where[] = 'f.status = ?';   $params[] = $status; }
if ($category !== '')   { $where[] = 'f.category = ?'; $params[] = $category; }
if ($ratingF > 0)       { $where[] = 'f.rating = ?';   $params[] = $ratingF; }
if ($fromDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
    $where[] = 'DATE(f.created_at) >= ?'; $params[] = $fromDate;
}
if ($toDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
    $where[] = 'DATE(f.created_at) <= ?'; $params[] = $toDate;
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

/* Count */
$countSql = "SELECT COUNT(*) FROM feedback f
             LEFT JOIN users u ON u.id = f.user_id
             $whereSql";
$count = $pdo->prepare($countSql);
$count->execute($params);
$totalRows  = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

/* Fetch */
$sql = "SELECT f.id, f.category, f.subject, f.message, f.rating, f.status, f.created_at,
               CONCAT(u.first_name,' ',u.last_name) AS submitter, u.user_type, u.school_id
        FROM feedback f
        LEFT JOIN users u ON u.id = f.user_id
        $whereSql
        ORDER BY f.created_at DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$feedbacks = $stmt->fetchAll();

/* Summary counts */
$summary = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) AS new_c,
        SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) AS reviewed_c,
        SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END) AS archived_c,
        AVG(NULLIF(rating,0)) AS avg_rating
     FROM feedback"
)->fetch();

/* Category list for filter */
$categoryList = $pdo->query(
    "SELECT DISTINCT category FROM feedback ORDER BY category ASC"
)->fetchAll(PDO::FETCH_COLUMN);

function a_build_q(array $overrides = []): string {
    $keys = ['q','status','category','rating','from_date','to_date','page'];
    $base = [];
    foreach ($keys as $k) { $base[$k] = $_GET[$k] ?? ''; }
    $merged = array_filter(array_merge($base, $overrides), fn($v) => $v !== '' && $v !== null);
    return $merged ? '?' . http_build_query($merged) : '';
}

function fb_status_badge($status) {
    $map = ['new' => 'info', 'reviewed' => 'success', 'archived' => 'secondary'];
    return '<span class="badge bg-' . ($map[$status] ?? 'secondary') . '">' . ucfirst($status) . '</span>';
}

$page_title      = 'Feedback Management';
$page_breadcrumb = 'Admin / Communication / Feedback';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Feedback Management';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header">
                <h1>Feedback Management</h1>
                <p>Review, acknowledge, and archive feedback submitted by students and faculty.</p>
            </div>

            <!-- Summary -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-indigo"><i class="fa-solid fa-comment-dots"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['total'] ?? 0) ?></div>
                            <div class="sc-label">Total Feedback</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-info"><i class="fa-solid fa-circle-dot"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['new_c'] ?? 0) ?></div>
                            <div class="sc-label">Unread (New)</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-success"><i class="fa-solid fa-circle-check"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['reviewed_c'] ?? 0) ?></div>
                            <div class="sc-label">Reviewed</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-warning"><i class="fa-solid fa-star"></i></span>
                        <div>
                            <div class="sc-value">
                                <?= $summary['avg_rating'] ? number_format((float)$summary['avg_rating'], 1) : '—' ?>
                            </div>
                            <div class="sc-label">Avg. Rating</div>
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
                            <input type="text" class="form-control" name="q"
                                   placeholder="Subject, message, or submitter"
                                   value="<?= e($search) ?>">
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small">Status</label>
                            <select name="status" class="form-select">
                                <option value="">All</option>
                                <option value="new"      <?= $status === 'new'      ? 'selected' : '' ?>>New</option>
                                <option value="reviewed" <?= $status === 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                                <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>Archived</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6">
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
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small">Rating</label>
                            <select name="rating" class="form-select">
                                <option value="0">Any</option>
                                <?php for ($r = 5; $r >= 1; $r--): ?>
                                    <option value="<?= $r ?>" <?= $ratingF === $r ? 'selected' : '' ?>>
                                        <?= $r ?> Star<?= $r > 1 ? 's' : '' ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small">From Date</label>
                            <input type="date" class="form-control" name="from_date" value="<?= e($fromDate) ?>">
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small">To Date</label>
                            <input type="date" class="form-control" name="to_date" value="<?= e($toDate) ?>">
                        </div>
                        <div class="col-lg-10 col-md-12 d-flex gap-2">
                            <button class="btn btn-primary">
                                <i class="fa-solid fa-filter me-1"></i> Apply Filters
                            </button>
                            <a href="<?= APP_URL ?>/admin/feedback/index.php" class="btn btn-light border">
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
                        <i class="fa-solid fa-comments me-2 text-indigo"></i>
                        Feedback
                        <span class="badge bg-light text-dark ms-2 fw-semibold"><?= $totalRows ?></span>
                    </h3>
                </div>
                <div class="panel-body p-0">
                    <?php if (!empty($feedbacks)): ?>
                        <div class="table-responsive">
                            <table class="table-modern">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Subject</th>
                                        <th>Submitter</th>
                                        <th>Category</th>
                                        <th>Rating</th>
                                        <th>Status</th>
                                        <th>Submitted</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($feedbacks as $i => $f): ?>
                                        <tr>
                                            <td class="text-muted-2"><?= $offset + $i + 1 ?></td>
                                            <td>
                                                <div class="fw-semibold">
                                                    <?= e(mb_strimwidth($f['subject'], 0, 50, '…')) ?>
                                                </div>
                                                <small class="text-muted-2">
                                                    <?= e(mb_strimwidth($f['message'], 0, 60, '…')) ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="fw-semibold"><?= e($f['submitter'] ?: '—') ?></div>
                                                <small class="text-muted-2 text-capitalize">
                                                    <?= e($f['user_type'] ?: '') ?>
                                                    <?php if (!empty($f['school_id'])): ?>
                                                        &bull; <?= e($f['school_id']) ?>
                                                    <?php endif; ?>
                                                </small>
                                            </td>
                                            <td><?= e($f['category']) ?></td>
                                            <td>
                                                <?php if ((int)$f['rating'] > 0): ?>
                                                    <span style="color:#F59E0B;">
                                                        <?php for ($s = 1; $s <= 5; $s++): ?>
                                                            <i class="fa-<?= $s <= (int)$f['rating'] ? 'solid' : 'regular' ?> fa-star"
                                                               style="font-size:.75rem;"></i>
                                                        <?php endfor; ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted-2">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= fb_status_badge($f['status']) ?></td>
                                            <td class="text-muted-2"><?= e(format_date($f['created_at'])) ?></td>
                                            <td class="text-end">
                                                <a href="<?= APP_URL ?>/admin/feedback/view.php?id=<?= (int)$f['id'] ?>"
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
                            <i class="fa-regular fa-comment-dots"></i>
                            <p>No feedback matches your filters.</p>
                            <a href="<?= APP_URL ?>/admin/feedback/index.php"
                               class="btn btn-outline-primary btn-sm mt-3">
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
                            <a class="page-link" href="<?= e(a_build_q(['page' => $page - 1])) ?>">
                                <i class="fa-solid fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e(a_build_q(['page' => $i])) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(a_build_q(['page' => $page + 1])) ?>">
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