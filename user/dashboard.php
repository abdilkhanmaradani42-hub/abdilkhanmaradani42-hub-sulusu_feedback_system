<?php
/**
 * user/dashboard.php — Student / Faculty Dashboard
 */
require_once __DIR__ . '/../includes/auth.php';
require_user_login();

$u = current_user();
$userId = (int) $u['id'];

/* Stat counts */
$statStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status IN ('submitted','pending_review') THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status IN ('under_review','assigned','in_progress') THEN 1 ELSE 0 END) AS ongoing,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved,
        SUM(CASE WHEN status IN ('rejected','closed') THEN 1 ELSE 0 END) AS closed
     FROM complaints
     WHERE user_id = ?"
);
$statStmt->execute([$userId]);
$stats = $statStmt->fetch();
$total    = (int)($stats['total']    ?? 0);
$pending  = (int)($stats['pending']  ?? 0);
$ongoing  = (int)($stats['ongoing']  ?? 0);
$resolved = (int)($stats['resolved'] ?? 0);

/* Unread notifications */
$unreadCount = unread_notifications($pdo, 'user', $userId);

/* Recent complaints */
$recentStmt = $pdo->prepare(
    "SELECT c.id, c.reference_no, c.title, c.status, c.priority, c.created_at,
            cat.name AS category
     FROM complaints c
     LEFT JOIN complaint_categories cat ON cat.id = c.category_id
     WHERE c.user_id = ?
     ORDER BY c.created_at DESC
     LIMIT 5"
);
$recentStmt->execute([$userId]);
$recentComplaints = $recentStmt->fetchAll();

/* Announcements */
$annStmt = $pdo->query(
    "SELECT title, content, created_at
     FROM announcements
     WHERE is_published = 1
       AND (expires_at IS NULL OR expires_at >= NOW())
     ORDER BY created_at DESC
     LIMIT 4"
);
$announcements = $annStmt->fetchAll();

/* Page setup */
$page_title      = 'Dashboard';
$page_breadcrumb = 'Home / Dashboard';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../includes/header.php';
?>
<div class="app-shell">

    <?php include __DIR__ . '/../includes/user_sidebar.php'; ?>

    <div class="app-main">
        <?php include __DIR__ . '/../includes/user_header.php'; ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="welcome-banner">
                <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                    <div>
                        <h2>Welcome back, <?= e($u['first_name']) ?>! 👋</h2>
                        <p>
                            You have <strong><?= $pending + $ongoing ?></strong> active
                            <?= ($pending + $ongoing) === 1 ? 'concern' : 'concerns' ?> being processed.
                            Track their progress below or submit a new one.
                        </p>
                    </div>
                    <a href="<?= APP_URL ?>/user/complaints/submit.php" class="btn btn-quick">
                        <i class="fa-solid fa-circle-plus me-2"></i> Submit a Concern
                    </a>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <span class="sc-icon i-indigo"><i class="fa-solid fa-file-lines"></i></span>
                        <div>
                            <div class="sc-value"><?= $total ?></div>
                            <div class="sc-label">Total</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <span class="sc-icon i-warning"><i class="fa-solid fa-hourglass-half"></i></span>
                        <div>
                            <div class="sc-value"><?= $pending ?></div>
                            <div class="sc-label">Pending</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <span class="sc-icon i-info"><i class="fa-solid fa-gears"></i></span>
                        <div>
                            <div class="sc-value"><?= $ongoing ?></div>
                            <div class="sc-label">In Progress</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <span class="sc-icon i-success"><i class="fa-solid fa-circle-check"></i></span>
                        <div>
                            <div class="sc-value"><?= $resolved ?></div>
                            <div class="sc-label">Resolved</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">

                <div class="col-lg-7">
                    <div class="panel">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-list-check me-2 text-indigo"></i>Recent Complaints</h3>
                            <div class="panel-actions">
                                <a href="<?= APP_URL ?>/user/complaints/index.php"
                                   class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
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
                                                    <td>
                                                        <a href="<?= APP_URL ?>/user/complaints/view.php?id=<?= (int)$c['id'] ?>"
                                                           class="ref-link"><?= e($c['reference_no']) ?></a>
                                                    </td>
                                                    <td>
                                                        <div class="fw-semibold">
                                                            <?= e(mb_strimwidth($c['title'], 0, 40, '…')) ?>
                                                        </div>
                                                        <div class="text-muted-2" style="font-size:.75rem;">
                                                            <?= e($c['category'] ?: 'Uncategorized') ?>
                                                        </div>
                                                    </td>
                                                    <td><?= status_badge($c['status']) ?></td>
                                                    <td class="text-muted-2"><?= e(format_date($c['created_at'])) ?></td>
                                                    <td class="text-end">
                                                        <a href="<?= APP_URL ?>/user/complaints/view.php?id=<?= (int)$c['id'] ?>"
                                                           class="btn btn-sm btn-light"><i class="fa-solid fa-eye"></i></a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fa-regular fa-folder-open"></i>
                                    <p>You haven't submitted any complaints yet.</p>
                                    <a href="<?= APP_URL ?>/user/complaints/submit.php"
                                       class="btn btn-primary btn-sm mt-3">
                                        <i class="fa-solid fa-circle-plus me-1"></i> Submit Your First Concern
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="panel">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-bullhorn me-2 text-teal"></i>Announcements</h3>
                        </div>
                        <div class="panel-body p-0">
                            <?php if (!empty($announcements)): ?>
                                <?php foreach ($announcements as $a): ?>
                                    <div class="announcement-item">
                                        <span class="a-icon"><i class="fa-solid fa-bullhorn"></i></span>
                                        <div>
                                            <h5><?= e($a['title']) ?></h5>
                                            <p><?= e(mb_strimwidth($a['content'], 0, 130, '…')) ?></p>
                                            <div class="a-date">
                                                <i class="fa-regular fa-clock me-1"></i>
                                                <?= e(format_date($a['created_at'], true)) ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fa-regular fa-bell"></i>
                                    <p>No announcements at the moment.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>