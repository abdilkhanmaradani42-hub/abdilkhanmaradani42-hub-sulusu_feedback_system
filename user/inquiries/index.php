<?php
/**
 * user/inquiries/index.php — My Inquiries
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

$validStatuses = ['new','answered','closed'];
if ($status !== '' && !in_array($status, $validStatuses, true)) $status = '';

$where  = ['i.user_id = ?'];
$params = [$userId];

if ($search !== '') {
    $where[]  = '(i.subject LIKE ? OR i.message LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if ($status !== '') {
    $where[]  = 'i.status = ?';
    $params[] = $status;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$count = $pdo->prepare("SELECT COUNT(*) FROM inquiries i $whereSql");
$count->execute($params);
$totalRows  = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

$sql = "SELECT i.id, i.category, i.subject, i.status, i.created_at,
               (SELECT COUNT(*) FROM inquiry_responses r WHERE r.inquiry_id = i.id) AS response_count
        FROM inquiries i
        $whereSql
        ORDER BY i.created_at DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$inquiries = $stmt->fetchAll();

/* Summary */
$sum = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) AS new_c,
        SUM(CASE WHEN status = 'answered' THEN 1 ELSE 0 END) AS answered_c,
        SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) AS closed_c
     FROM inquiries WHERE user_id = ?"
);
$sum->execute([$userId]);
$summary = $sum->fetch();

function build_q(array $overrides = []): string {
    $base = ['q' => $_GET['q'] ?? '', 'status' => $_GET['status'] ?? '', 'page' => $_GET['page'] ?? ''];
    $merged = array_filter(array_merge($base, $overrides), fn($v) => $v !== '' && $v !== null);
    return $merged ? '?' . http_build_query($merged) : '';
}

function inq_badge($status) {
    $map = ['new' => 'info', 'answered' => 'success', 'closed' => 'secondary'];
    return '<span class="badge bg-' . ($map[$status] ?? 'secondary') . '">' . ucfirst($status) . '</span>';
}

$page_title      = 'My Inquiries';
$page_breadcrumb = 'Home / Inquiries';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/user_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'My Inquiries';
        include __DIR__ . '/../../includes/user_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1>My Inquiries</h1>
                    <p>Track all the questions you've sent and their responses.</p>
                </div>
                <a href="<?= APP_URL ?>/user/inquiries/submit.php" class="btn btn-primary">
                    <i class="fa-solid fa-circle-plus me-2"></i> New Inquiry
                </a>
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
                        <span class="sc-icon i-info"><i class="fa-solid fa-circle-dot"></i></span>
                        <div><div class="sc-value"><?= (int)($summary['new_c'] ?? 0) ?></div><div class="sc-label">New</div></div>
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
                        <div class="col-lg-6 col-md-6">
                            <label class="form-label small">Search</label>
                            <input type="text" class="form-control" name="q"
                                   placeholder="Search subject or message"
                                   value="<?= e($search) ?>">
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small">Status</label>
                            <select name="status" class="form-select">
                                <option value="">All</option>
                                <option value="new"      <?= $status === 'new'      ? 'selected' : '' ?>>New</option>
                                <option value="answered" <?= $status === 'answered' ? 'selected' : '' ?>>Answered</option>
                                <option value="closed"   <?= $status === 'closed'   ? 'selected' : '' ?>>Closed</option>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-12 d-flex gap-2">
                            <button class="btn btn-primary flex-fill">
                                <i class="fa-solid fa-filter me-1"></i> Filter
                            </button>
                            <a href="<?= APP_URL ?>/user/inquiries/index.php" class="btn btn-light border">
                                <i class="fa-solid fa-rotate-left"></i>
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
                                        <th>Subject</th>
                                        <th>Category</th>
                                        <th>Responses</th>
                                        <th>Status</th>
                                        <th>Sent</th>
                                        <th></th>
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
                                                <div class="fw-semibold">
                                                    <?= e(mb_strimwidth($i['subject'], 0, 50, '…')) ?>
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
                                                <a href="<?= APP_URL ?>/user/inquiries/view.php?id=<?= (int)$i['id'] ?>"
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
                            <i class="fa-regular fa-circle-question"></i>
                            <p>
                                <?= ($search || $status) ? 'No inquiries match your filters.' : "You haven't sent any inquiries yet." ?>
                            </p>
                            <a href="<?= APP_URL ?>/user/inquiries/submit.php"
                               class="btn btn-primary btn-sm mt-3">
                                <i class="fa-solid fa-circle-plus me-1"></i> Send Your First Inquiry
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
                            <a class="page-link" href="<?= e(build_q(['page' => $page - 1])) ?>"><i class="fa-solid fa-chevron-left"></i></a>
                        </li>
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e(build_q(['page' => $i])) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(build_q(['page' => $page + 1])) ?>"><i class="fa-solid fa-chevron-right"></i></a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>