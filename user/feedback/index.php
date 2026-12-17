<?php
/**
 * user/feedback/index.php — My Feedback
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

$u      = current_user();
$userId = (int) $u['id'];

$search = clean($_GET['q'] ?? '');
$status = clean($_GET['status'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$validStatuses = ['new','reviewed','archived'];
if ($status !== '' && !in_array($status, $validStatuses, true)) $status = '';

$where  = ['user_id = ?'];
$params = [$userId];

if ($search !== '') {
    $where[] = '(subject LIKE ? OR message LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if ($status !== '') {
    $where[] = 'status = ?';
    $params[] = $status;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$count = $pdo->prepare("SELECT COUNT(*) FROM feedback $whereSql");
$count->execute($params);
$totalRows  = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

$sql = "SELECT id, category, subject, message, rating, status, created_at
        FROM feedback
        $whereSql
        ORDER BY created_at DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$feedbacks = $stmt->fetchAll();

/* Summary cards */
$sumStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) AS new_c,
        SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) AS reviewed_c,
        SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END) AS archived_c
     FROM feedback WHERE user_id = ?"
);
$sumStmt->execute([$userId]);
$summary = $sumStmt->fetch();

function build_q(array $overrides = []): string {
    $base = [
        'q'      => $_GET['q']      ?? '',
        'status' => $_GET['status'] ?? '',
        'page'   => $_GET['page']   ?? '',
    ];
    $merged = array_filter(array_merge($base, $overrides), fn($v) => $v !== '' && $v !== null);
    return $merged ? '?' . http_build_query($merged) : '';
}

function feedback_status_badge($status) {
    $map = ['new' => 'info', 'reviewed' => 'success', 'archived' => 'secondary'];
    $cls = $map[$status] ?? 'secondary';
    return '<span class="badge bg-' . $cls . '">' . ucfirst($status) . '</span>';
}

$page_title      = 'My Feedback';
$page_breadcrumb = 'Home / Feedback';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/user_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'My Feedback';
        include __DIR__ . '/../../includes/user_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1>My Feedback</h1>
                    <p>All the feedback you've shared with the university.</p>
                </div>
                <a href="<?= APP_URL ?>/user/feedback/submit.php" class="btn btn-primary">
                    <i class="fa-solid fa-circle-plus me-2"></i> New Feedback
                </a>
            </div>

            <!-- Summary -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-indigo"><i class="fa-solid fa-comment-dots"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['total'] ?? 0) ?></div>
                            <div class="sc-label">Total</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-info"><i class="fa-solid fa-circle-dot"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['new_c'] ?? 0) ?></div>
                            <div class="sc-label">New</div>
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
                        <span class="sc-icon i-warning"><i class="fa-solid fa-box-archive"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['archived_c'] ?? 0) ?></div>
                            <div class="sc-label">Archived</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="panel">
                <div class="panel-body">
                    <form method="GET" action="" class="row g-2 align-items-end">
                        <div class="col-lg-6 col-md-6">
                            <label class="form-label small">Search</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white">
                                    <i class="fa-solid fa-magnifying-glass text-muted-2"></i>
                                </span>
                                <input type="text" class="form-control" name="q"
                                       placeholder="Search subject or message"
                                       value="<?= e($search) ?>">
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small">Status</label>
                            <select name="status" class="form-select">
                                <option value="">All</option>
                                <option value="new"      <?= $status === 'new'      ? 'selected' : '' ?>>New</option>
                                <option value="reviewed" <?= $status === 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                                <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>Archived</option>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-12 d-flex gap-2">
                            <button class="btn btn-primary flex-fill">
                                <i class="fa-solid fa-filter me-1"></i> Filter
                            </button>
                            <a href="<?= APP_URL ?>/user/feedback/index.php" class="btn btn-light border">
                                <i class="fa-solid fa-rotate-left"></i>
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- List -->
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
                                        <th>Category</th>
                                        <th>Rating</th>
                                        <th>Status</th>
                                        <th>Submitted</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($feedbacks as $i => $f): ?>
                                        <tr>
                                            <td class="text-muted-2"><?= $offset + $i + 1 ?></td>
                                            <td>
                                                <div class="fw-semibold">
                                                    <?= e(mb_strimwidth($f['subject'], 0, 55, '…')) ?>
                                                </div>
                                                <small class="text-muted-2">
                                                    <?= e(mb_strimwidth($f['message'], 0, 70, '…')) ?>
                                                </small>
                                            </td>
                                            <td><?= e($f['category']) ?></td>
                                            <td>
                                                <?php if ((int)$f['rating'] > 0): ?>
                                                    <span style="color:#F59E0B;">
                                                        <?php for ($s = 1; $s <= 5; $s++): ?>
                                                            <i class="fa-<?= $s <= (int)$f['rating'] ? 'solid' : 'regular' ?> fa-star"
                                                               style="font-size:.8rem;"></i>
                                                        <?php endfor; ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted-2">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= feedback_status_badge($f['status']) ?></td>
                                            <td class="text-muted-2"><?= e(format_date($f['created_at'])) ?></td>
                                            <td class="text-end">
                                                <a href="<?= APP_URL ?>/user/feedback/view.php?id=<?= (int)$f['id'] ?>"
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fa-solid fa-eye"></i>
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
                            <p>
                                <?= ($search || $status) ? 'No feedback matches your filters.' : "You haven't submitted any feedback yet." ?>
                            </p>
                            <?php if (!$search && !$status): ?>
                                <a href="<?= APP_URL ?>/user/feedback/submit.php"
                                   class="btn btn-primary btn-sm mt-3">
                                    <i class="fa-solid fa-circle-plus me-1"></i> Share Your First Feedback
                                </a>
                            <?php else: ?>
                                <a href="<?= APP_URL ?>/user/feedback/index.php"
                                   class="btn btn-outline-primary btn-sm mt-3">
                                    <i class="fa-solid fa-rotate-left me-1"></i> Clear Filters
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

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

<?php include __DIR__ . '/../../includes/footer.php'; ?>