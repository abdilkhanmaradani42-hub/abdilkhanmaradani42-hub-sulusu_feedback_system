<?php
/**
 * admin/notifications/index.php — Admin Notifications
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$a      = current_admin();
$adminId = (int) $a['id'];

$filter = clean($_GET['filter'] ?? 'all');
if (!in_array($filter, ['all','unread'], true)) $filter = 'all';

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset  = ($page - 1) * $perPage;

$where  = ['recipient_type = ?', 'recipient_id = ?'];
$params = ['admin', $adminId];
if ($filter === 'unread') $where[] = 'is_read = 0';
$whereSql = 'WHERE ' . implode(' AND ', $where);

$count = $pdo->prepare("SELECT COUNT(*) FROM notifications $whereSql");
$count->execute($params);
$totalRows  = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

$sql = "SELECT id, title, message, link, is_read, created_at
        FROM notifications
        $whereSql
        ORDER BY created_at DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$notifications = $stmt->fetchAll();

/* Summary */
$sum = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) AS unread
     FROM notifications
     WHERE recipient_type = 'admin' AND recipient_id = ?"
);
$sum->execute([$adminId]);
$summary = $sum->fetch();

function build_q(array $overrides = []): string {
    $base = ['filter' => $_GET['filter'] ?? '', 'page' => $_GET['page'] ?? ''];
    $merged = array_filter(array_merge($base, $overrides), fn($v) => $v !== '' && $v !== null);
    return $merged ? '?' . http_build_query($merged) : '';
}

$page_title      = 'Notifications';
$page_breadcrumb = 'Admin / Notifications';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Notifications';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1>Notifications</h1>
                    <p>All system activity relevant to your administrator account.</p>
                </div>
                <?php if ((int)$summary['unread'] > 0): ?>
                    <form action="mark_all_read.php" method="POST" class="m-0">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-primary">
                            <i class="fa-solid fa-check-double me-2"></i>
                            Mark All as Read (<?= (int)$summary['unread'] ?>)
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Stat cards -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-4">
                    <div class="stat-card">
                        <span class="sc-icon i-indigo"><i class="fa-solid fa-bell"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['total'] ?? 0) ?></div>
                            <div class="sc-label">Total</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="stat-card">
                        <span class="sc-icon i-danger"><i class="fa-solid fa-circle-dot"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['unread'] ?? 0) ?></div>
                            <div class="sc-label">Unread</div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="stat-card">
                        <span class="sc-icon i-success"><i class="fa-solid fa-circle-check"></i></span>
                        <div>
                            <div class="sc-value">
                                <?= max(0, (int)($summary['total'] ?? 0) - (int)($summary['unread'] ?? 0)) ?>
                            </div>
                            <div class="sc-label">Read</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter tabs -->
            <div class="panel">
                <div class="panel-body p-2">
                    <ul class="nav nav-pills" style="gap:.35rem;">
                        <li class="nav-item">
                            <a class="nav-link <?= $filter === 'all' ? 'active' : '' ?>"
                               style="<?= $filter === 'all' ? 'background:var(--electric-indigo);color:#fff;' : 'color:var(--text-muted);' ?>font-weight:600;font-size:.85rem;"
                               href="<?= e(build_q(['filter' => 'all', 'page' => 1])) ?>">
                                All <span class="badge bg-light text-dark ms-1"><?= (int)$summary['total'] ?></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $filter === 'unread' ? 'active' : '' ?>"
                               style="<?= $filter === 'unread' ? 'background:var(--electric-indigo);color:#fff;' : 'color:var(--text-muted);' ?>font-weight:600;font-size:.85rem;"
                               href="<?= e(build_q(['filter' => 'unread', 'page' => 1])) ?>">
                                Unread <span class="badge bg-danger ms-1"><?= (int)$summary['unread'] ?></span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- List -->
            <div class="panel">
                <div class="panel-head">
                    <h3>
                        <i class="fa-solid fa-bell me-2 text-indigo"></i>
                        <?= $filter === 'unread' ? 'Unread Notifications' : 'All Notifications' ?>
                        <span class="badge bg-light text-dark ms-2 fw-semibold"><?= $totalRows ?></span>
                    </h3>
                </div>
                <div class="panel-body p-0">
                    <?php if (!empty($notifications)): ?>
                        <?php foreach ($notifications as $n): ?>
                            <?php $isUnread = (int)$n['is_read'] === 0; ?>
                            <div class="notif-item <?= $isUnread ? 'unread' : '' ?>"
                                 style="cursor:pointer;"
                                 onclick="window.location='mark_read.php?id=<?= (int)$n['id'] ?>'">
                                <span class="n-icon">
                                    <i class="fa-solid <?= $isUnread ? 'fa-bell' : 'fa-envelope-open' ?>"></i>
                                </span>
                                <div class="flex-grow-1" style="min-width:0;">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="n-title"><?= e($n['title']) ?></div>
                                        <?php if ($isUnread): ?>
                                            <span class="badge bg-danger" style="font-size:.65rem;">NEW</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="n-msg mt-1"><?= e($n['message']) ?></div>
                                    <div class="n-time mt-1">
                                        <i class="fa-regular fa-clock me-1"></i>
                                        <?= e(format_date($n['created_at'], true)) ?>
                                    </div>
                                </div>
                                <div class="align-self-center text-muted-2">
                                    <i class="fa-solid fa-chevron-right"></i>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fa-regular fa-bell-slash"></i>
                            <p>
                                <?= $filter === 'unread'
                                    ? 'No unread notifications. You are all caught up!'
                                    : 'You have no notifications yet.' ?>
                            </p>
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