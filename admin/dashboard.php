<?php
/**
 * admin/dashboard.php — Administrator Dashboard
 */
require_once __DIR__ . '/../includes/auth.php';
require_admin_login();

$a      = current_admin();
$adminId = (int) $a['id'];

/* ============================================================
   STAT CARDS
   ============================================================ */

// Complaint totals by status
$statStmt = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status IN ('submitted','pending_review') THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'under_review' THEN 1 ELSE 0 END) AS under_review,
        SUM(CASE WHEN status IN ('assigned','in_progress') THEN 1 ELSE 0 END) AS in_progress,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected
     FROM complaints"
);
$cs = $statStmt->fetch();
$totalComplaints = (int)($cs['total']        ?? 0);
$pendingCount    = (int)($cs['pending']      ?? 0);
$underReviewCount= (int)($cs['under_review'] ?? 0);
$inProgressCount = (int)($cs['in_progress']  ?? 0);
$resolvedCount   = (int)($cs['resolved']     ?? 0);
$rejectedCount   = (int)($cs['rejected']     ?? 0);

// User totals
$userStmt = $pdo->query(
    "SELECT
        SUM(CASE WHEN user_type = 'student' THEN 1 ELSE 0 END) AS students,
        SUM(CASE WHEN user_type = 'faculty' THEN 1 ELSE 0 END) AS faculty
     FROM users WHERE status = 'active'"
);
$us = $userStmt->fetch();
$totalStudents = (int)($us['students'] ?? 0);
$totalFaculty  = (int)($us['faculty']  ?? 0);

// New inquiries
$newInquiries = (int) $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn();

// Unread notifications for this admin
$unreadCount = unread_notifications($pdo, 'admin', $adminId);

/* ============================================================
   CHART 1 — STATUS DOUGHNUT
   ============================================================ */
$statusMap = [
    'submitted'      => 'Submitted',
    'pending_review' => 'Pending Review',
    'under_review'   => 'Under Review',
    'assigned'       => 'Assigned',
    'in_progress'    => 'In Progress',
    'resolved'       => 'Resolved',
    'rejected'       => 'Rejected',
    'closed'         => 'Closed',
];
$statusCounts = array_fill_keys(array_keys($statusMap), 0);
$sRows = $pdo->query("SELECT status, COUNT(*) AS c FROM complaints GROUP BY status")->fetchAll();
foreach ($sRows as $r) {
    if (isset($statusCounts[$r['status']])) {
        $statusCounts[$r['status']] = (int)$r['c'];
    }
}
$statusLabels = [];
$statusValues = [];
foreach ($statusCounts as $key => $val) {
    // Only include statuses that have at least 1 OR are core statuses
    if ($val > 0 || in_array($key, ['submitted','under_review','in_progress','resolved','rejected'])) {
        $statusLabels[] = $statusMap[$key];
        $statusValues[] = $val;
    }
}
$statusChartData = ['labels' => $statusLabels, 'values' => $statusValues];

/* ============================================================
   CHART 2 — MONTHLY TREND (last 12 months)
   ============================================================ */
$trendLabels = [];
$trendValues = [];
for ($i = 11; $i >= 0; $i--) {
    $monthStart = date('Y-m-01', strtotime("-$i months"));
    $monthEnd   = date('Y-m-t',  strtotime("-$i months"));
    $label      = date('M Y', strtotime($monthStart));
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM complaints
         WHERE DATE(created_at) BETWEEN ? AND ?"
    );
    $stmt->execute([$monthStart, $monthEnd]);
    $trendLabels[] = $label;
    $trendValues[] = (int) $stmt->fetchColumn();
}
$trendChartData = ['labels' => $trendLabels, 'values' => $trendValues];

/* ============================================================
   CHART 3 — CATEGORY BAR (top 6 categories)
   ============================================================ */
$catRows = $pdo->query(
    "SELECT cat.name, COUNT(c.id) AS c
     FROM complaint_categories cat
     LEFT JOIN complaints c ON c.category_id = cat.id
     GROUP BY cat.id, cat.name
     HAVING c > 0
     ORDER BY c DESC
     LIMIT 6"
)->fetchAll();

$catLabels = [];
$catValues = [];
foreach ($catRows as $r) {
    $catLabels[] = $r['name'];
    $catValues[] = (int) $r['c'];
}
$categoryChartData = ['labels' => $catLabels, 'values' => $catValues];

/* ============================================================
   RECENT COMPLAINTS
   ============================================================ */
$recent = $pdo->query(
    "SELECT c.id, c.reference_no, c.title, c.status, c.priority, c.created_at,
            cat.name AS category, dep.name AS department,
            CONCAT(u.first_name, ' ', u.last_name) AS complainant,
            u.user_type
     FROM complaints c
     LEFT JOIN complaint_categories cat ON cat.id = c.category_id
     LEFT JOIN departments dep ON dep.id = c.department_id
     LEFT JOIN users u ON u.id = c.user_id
     ORDER BY c.created_at DESC
     LIMIT 8"
)->fetchAll();

/* ============================================================
   PAGE SETUP
   ============================================================ */
$page_title      = 'Admin Dashboard';
$page_breadcrumb = 'Admin / Dashboard';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../includes/header.php';
?>
<div class="app-shell">

    <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Dashboard';
        include __DIR__ . '/../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <!-- Welcome banner -->
            <div class="welcome-banner">
                <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                    <div>
                        <h2>Welcome back, <?= e($a['first_name']) ?>!</h2>
                        <p>
                            You have <strong><?= $pendingCount ?></strong> pending
                            <?= $pendingCount === 1 ? 'complaint' : 'complaints' ?> awaiting review
                            and <strong><?= $newInquiries ?></strong> new
                            <?= $newInquiries === 1 ? 'inquiry' : 'inquiries' ?>.
                        </p>
                    </div>
                    <a href="<?= APP_URL ?>/admin/complaints/index.php?status=submitted"
                       class="btn btn-quick">
                        <i class="fa-solid fa-inbox me-2"></i> Review Pending
                    </a>
                </div>
            </div>

            <!-- ============================================================
                 STAT CARDS
                 ============================================================ -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <span class="sc-icon i-indigo"><i class="fa-solid fa-file-lines"></i></span>
                        <div>
                            <div class="sc-value"><?= $totalComplaints ?></div>
                            <div class="sc-label">Total Complaints</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <span class="sc-icon i-warning"><i class="fa-solid fa-hourglass-half"></i></span>
                        <div>
                            <div class="sc-value"><?= $pendingCount ?></div>
                            <div class="sc-label">Pending</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <span class="sc-icon i-info"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <div>
                            <div class="sc-value"><?= $underReviewCount ?></div>
                            <div class="sc-label">Under Review</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <span class="sc-icon i-violet"><i class="fa-solid fa-gears"></i></span>
                        <div>
                            <div class="sc-value"><?= $inProgressCount ?></div>
                            <div class="sc-label">In Progress</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <span class="sc-icon i-success"><i class="fa-solid fa-circle-check"></i></span>
                        <div>
                            <div class="sc-value"><?= $resolvedCount ?></div>
                            <div class="sc-label">Resolved</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <span class="sc-icon i-teal"><i class="fa-solid fa-user-graduate"></i></span>
                        <div>
                            <div class="sc-value"><?= $totalStudents ?></div>
                            <div class="sc-label">Students</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <span class="sc-icon i-teal"><i class="fa-solid fa-chalkboard-user"></i></span>
                        <div>
                            <div class="sc-value"><?= $totalFaculty ?></div>
                            <div class="sc-label">Faculty</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <span class="sc-icon i-danger"><i class="fa-solid fa-circle-question"></i></span>
                        <div>
                            <div class="sc-value"><?= $newInquiries ?></div>
                            <div class="sc-label">New Inquiries</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============================================================
                 CHARTS
                 ============================================================ -->
            <div class="row g-3 mb-4">

                <!-- Status doughnut -->
                <div class="col-lg-4">
                    <div class="panel h-100 mb-0">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-chart-pie me-2 text-indigo"></i>Complaint Status</h3>
                        </div>
                        <div class="panel-body">
                            <div id="statusChartData" data-chart='<?= json_encode($statusChartData) ?>' hidden></div>
                            <div style="height:280px;">
                                <canvas id="statusChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Monthly trend -->
                <div class="col-lg-8">
                    <div class="panel h-100 mb-0">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-chart-line me-2 text-indigo"></i>Monthly Complaint Trend</h3>
                            <small class="text-muted-2">Last 12 months</small>
                        </div>
                        <div class="panel-body">
                            <div id="trendChartData" data-chart='<?= json_encode($trendChartData) ?>' hidden></div>
                            <div style="height:280px;">
                                <canvas id="trendChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Category bar -->
                <div class="col-12">
                    <div class="panel mb-0">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-chart-bar me-2 text-indigo"></i>Complaints by Category</h3>
                            <small class="text-muted-2">Top categories by volume</small>
                        </div>
                        <div class="panel-body">
                            <div id="categoryChartData" data-chart='<?= json_encode($categoryChartData) ?>' hidden></div>
                            <?php if (!empty($catLabels)): ?>
                                <div style="height:<?= max(200, count($catLabels) * 44) ?>px;">
                                    <canvas id="categoryChart"></canvas>
                                </div>
                            <?php else: ?>
                                <div class="empty-state" style="padding:2rem;">
                                    <i class="fa-regular fa-chart-bar"></i>
                                    <p>No complaints to display yet.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ============================================================
                 RECENT COMPLAINTS
                 ============================================================ -->
            <div class="panel">
                <div class="panel-head">
                    <h3><i class="fa-solid fa-clock-rotate-left me-2 text-indigo"></i>Recent Complaints</h3>
                    <div class="panel-actions">
                        <a href="<?= APP_URL ?>/admin/complaints/index.php"
                           class="btn btn-sm btn-outline-primary">
                            View All
                        </a>
                    </div>
                </div>
                <div class="panel-body p-0">
                    <?php if (!empty($recent)): ?>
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
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent as $c): ?>
                                        <tr>
                                            <td>
                                                <a href="<?= APP_URL ?>/admin/complaints/view.php?id=<?= (int)$c['id'] ?>"
                                                   class="ref-link">
                                                    <?= e($c['reference_no']) ?>
                                                </a>
                                            </td>
                                            <td>
                                                <div class="fw-semibold"><?= e($c['complainant'] ?: '—') ?></div>
                                                <small class="text-muted-2 text-capitalize">
                                                    <?= e($c['user_type'] ?: '') ?>
                                                </small>
                                            </td>
                                            <td><?= e($c['category'] ?: '—') ?></td>
                                            <td><?= e($c['department'] ?: 'Unassigned') ?></td>
                                            <td><?= priority_badge($c['priority']) ?></td>
                                            <td><?= status_badge($c['status']) ?></td>
                                            <td class="text-muted-2"><?= e(format_date($c['created_at'])) ?></td>
                                            <td class="text-end">
                                                <a href="<?= APP_URL ?>/admin/complaints/view.php?id=<?= (int)$c['id'] ?>"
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
                            <i class="fa-regular fa-folder-open"></i>
                            <p>No complaints have been submitted yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/dashboard_admin.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>