<?php
/**
 * admin/reports/analytics.php — Advanced Analytics
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

/* ============================================================
   KPI: complaint totals
   ============================================================ */
$kpi = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved,
        SUM(CASE WHEN status IN ('submitted','pending_review','under_review','assigned','in_progress') THEN 1 ELSE 0 END) AS active,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected,
        ROUND(AVG(CASE WHEN resolved_at IS NOT NULL THEN TIMESTAMPDIFF(HOUR, created_at, resolved_at) END), 1) AS avg_hours,
        SUM(CASE WHEN priority = 'urgent' THEN 1 ELSE 0 END) AS urgent
     FROM complaints"
)->fetch();

$resolutionRate = ((int)$kpi['total'] > 0)
    ? round(((int)$kpi['resolved'] / (int)$kpi['total']) * 100, 1)
    : 0;

/* ============================================================
   CHART 1: Monthly trend (12 months)
   ============================================================ */
$trendLabels = [];
$trendValues = [];
for ($i = 11; $i >= 0; $i--) {
    $start = date('Y-m-01', strtotime("-$i months"));
    $end   = date('Y-m-t',  strtotime("-$i months"));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$start, $end]);
    $trendLabels[] = date('M Y', strtotime($start));
    $trendValues[] = (int) $stmt->fetchColumn();
}
$monthlyTrendData = ['labels' => $trendLabels, 'values' => $trendValues];

/* ============================================================
   CHART 2: Status distribution
   ============================================================ */
$statusMap = [
    'submitted'      => ['Submitted',     '#3B82F6'],
    'pending_review' => ['Pending Review','#64748B'],
    'under_review'   => ['Under Review',  '#4F46E5'],
    'assigned'       => ['Assigned',      '#8B5CF6'],
    'in_progress'    => ['In Progress',   '#F59E0B'],
    'resolved'       => ['Resolved',      '#10B981'],
    'rejected'       => ['Rejected',      '#EF4444'],
    'closed'         => ['Closed',        '#0F172A'],
];
$rows = $pdo->query("SELECT status, COUNT(*) AS c FROM complaints GROUP BY status")->fetchAll();
$statusData = ['labels' => [], 'values' => [], 'colors' => []];
foreach ($statusMap as $key => [$label, $color]) {
    $count = 0;
    foreach ($rows as $r) if ($r['status'] === $key) $count = (int)$r['c'];
    if ($count > 0) {
        $statusData['labels'][] = $label;
        $statusData['values'][] = $count;
        $statusData['colors'][] = $color;
    }
}

/* ============================================================
   CHART 3: Department workload (all departments with ≥1 complaint)
   ============================================================ */
$dRows = $pdo->query(
    "SELECT dep.name, COUNT(c.id) AS c
     FROM departments dep
     LEFT JOIN complaints c ON c.department_id = dep.id
     GROUP BY dep.id, dep.name
     HAVING c > 0
     ORDER BY c DESC
     LIMIT 10"
)->fetchAll();
$deptLabels = array_column($dRows, 'name');
$deptValues = array_map('intval', array_column($dRows, 'c'));
$deptBarData = ['labels' => $deptLabels, 'values' => $deptValues];

/* ============================================================
   CHART 4: Priority split
   ============================================================ */
$pRows = $pdo->query("SELECT priority, COUNT(*) AS c FROM complaints GROUP BY priority")->fetchAll();
$priorityOrder = ['low','normal','high','urgent'];
$prioMap = ['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'];
$priorityData = ['labels' => [], 'values' => []];
foreach ($priorityOrder as $p) {
    $count = 0;
    foreach ($pRows as $r) if ($r['priority'] === $p) $count = (int)$r['c'];
    if ($count > 0) {
        $priorityData['labels'][] = $prioMap[$p];
        $priorityData['values'][] = $count;
    }
}

/* ============================================================
   CHART 5: Satisfaction distribution (ratings 1–5)
   ============================================================ */
$satRows = $pdo->query("SELECT rating, COUNT(*) AS c FROM ratings GROUP BY rating")->fetchAll();
$satData = ['labels' => ['1 ★','2 ★','3 ★','4 ★','5 ★'], 'values' => [0,0,0,0,0]];
foreach ($satRows as $r) {
    $idx = max(1, min(5, (int)$r['rating'])) - 1;
    $satData['values'][$idx] = (int)$r['c'];
}
$avgSatisfaction = $pdo->query("SELECT AVG(rating) FROM ratings")->fetchColumn();

/* ============================================================
   Additional KPIs
   ============================================================ */
$topCategory = $pdo->query(
    "SELECT cat.name, COUNT(c.id) AS c
     FROM complaint_categories cat
     LEFT JOIN complaints c ON c.category_id = cat.id
     GROUP BY cat.id, cat.name
     HAVING c > 0
     ORDER BY c DESC LIMIT 1"
)->fetch();

$busiestDept = $deptLabels[0] ?? '—';

$totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();

$page_title      = 'Analytics';
$page_breadcrumb = 'Admin / Reports / Analytics';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Analytics';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1>Analytics Overview</h1>
                    <p>High-level insights into complaint volume, distribution, and resolution performance.</p>
                </div>
                <a href="<?= APP_URL ?>/admin/reports/index.php" class="btn btn-outline-primary btn-sm">
                    <i class="fa-solid fa-file-lines me-1"></i> Open Report Builder
                </a>
            </div>

            <!-- KPI cards -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <span class="sc-icon i-indigo"><i class="fa-solid fa-file-lines"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($kpi['total'] ?? 0) ?></div>
                            <div class="sc-label">Total Complaints</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <span class="sc-icon i-success"><i class="fa-solid fa-percent"></i></span>
                        <div>
                            <div class="sc-value"><?= $resolutionRate ?>%</div>
                            <div class="sc-label">Resolution Rate</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <span class="sc-icon i-teal"><i class="fa-solid fa-clock"></i></span>
                        <div>
                            <div class="sc-value">
                                <?php
                                $avg = (float)($kpi['avg_hours'] ?? 0);
                                if ($avg <= 0) { echo '—'; }
                                elseif ($avg < 24) { echo round($avg, 1) . 'h'; }
                                else { echo round($avg / 24, 1) . 'd'; }
                                ?>
                            </div>
                            <div class="sc-label">Avg. Resolution</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <span class="sc-icon i-warning"><i class="fa-solid fa-star"></i></span>
                        <div>
                            <div class="sc-value">
                                <?= $avgSatisfaction ? number_format((float)$avgSatisfaction, 1) . ' / 5' : '—' ?>
                            </div>
                            <div class="sc-label">Satisfaction</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Secondary highlights -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="panel h-100 mb-0">
                        <div class="panel-head"><h3><i class="fa-solid fa-fire me-2 text-danger"></i>Busiest Department</h3></div>
                        <div class="panel-body">
                            <div class="fw-bold" style="font-size:1.05rem;"><?= e($busiestDept) ?></div>
                            <small class="text-muted-2">Highest complaint load</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="panel h-100 mb-0">
                        <div class="panel-head"><h3><i class="fa-solid fa-tag me-2 text-indigo"></i>Top Category</h3></div>
                        <div class="panel-body">
                            <div class="fw-bold" style="font-size:1.05rem;"><?= e($topCategory['name'] ?? '—') ?></div>
                            <small class="text-muted-2">
                                <?= $topCategory ? (int)$topCategory['c'] . ' complaint(s)' : 'No data yet' ?>
                            </small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="panel h-100 mb-0">
                        <div class="panel-head"><h3><i class="fa-solid fa-user-group me-2 text-teal"></i>Active Users</h3></div>
                        <div class="panel-body">
                            <div class="fw-bold" style="font-size:1.05rem;"><?= (int)$totalUsers ?></div>
                            <small class="text-muted-2">Students &amp; faculty</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts row 1 -->
            <div class="row g-3 mb-3">
                <div class="col-lg-8">
                    <div class="panel h-100 mb-0">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-chart-line me-2 text-indigo"></i>Monthly Complaint Trend</h3>
                            <small class="text-muted-2">Last 12 months</small>
                        </div>
                        <div class="panel-body">
                            <div id="monthlyTrendData" data-chart='<?= json_encode($monthlyTrendData) ?>' hidden></div>
                            <div style="height:300px;"><canvas id="monthlyTrendChart"></canvas></div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="panel h-100 mb-0">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-chart-pie me-2 text-indigo"></i>Status Distribution</h3>
                        </div>
                        <div class="panel-body">
                            <div id="statusDonutData" data-chart='<?= json_encode($statusData) ?>' hidden></div>
                            <div style="height:300px;">
                                <?php if (!empty($statusData['values'])): ?>
                                    <canvas id="statusDonutChart"></canvas>
                                <?php else: ?>
                                    <div class="empty-state" style="padding:2rem;"><p>No data.</p></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts row 2 -->
            <div class="row g-3 mb-3">
                <div class="col-lg-8">
                    <div class="panel h-100 mb-0">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-building-columns me-2 text-indigo"></i>Complaints per Department</h3>
                            <small class="text-muted-2">Top 10 offices</small>
                        </div>
                        <div class="panel-body">
                            <div id="deptBarData" data-chart='<?= json_encode($deptBarData) ?>' hidden></div>
                            <?php if (!empty($deptBarData['labels'])): ?>
                                <div style="height:<?= max(240, count($deptBarData['labels']) * 42) ?>px;">
                                    <canvas id="deptBarChart"></canvas>
                                </div>
                            <?php else: ?>
                                <div class="empty-state" style="padding:2rem;"><p>No department data yet.</p></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="panel h-100 mb-0">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-flag me-2 text-indigo"></i>Priority Split</h3>
                        </div>
                        <div class="panel-body">
                            <div id="priorityPieData" data-chart='<?= json_encode($priorityData) ?>' hidden></div>
                            <div style="height:300px;">
                                <?php if (!empty($priorityData['values'])): ?>
                                    <canvas id="priorityPieChart"></canvas>
                                <?php else: ?>
                                    <div class="empty-state" style="padding:2rem;"><p>No data.</p></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts row 3 -->
            <div class="row g-3 mb-3">
                <div class="col-lg-8">
                    <div class="panel h-100 mb-0">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-star me-2 text-warning"></i>User Satisfaction Distribution</h3>
                            <small class="text-muted-2">Based on resolution ratings</small>
                        </div>
                        <div class="panel-body">
                            <div id="satisfactionBarData" data-chart='<?= json_encode($satData) ?>' hidden></div>
                            <div style="height:280px;"><canvas id="satisfactionBarChart"></canvas></div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="panel h-100 mb-0">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-list-ol me-2 text-indigo"></i>Key Numbers</h3>
                        </div>
                        <div class="panel-body">
                            <div class="d-flex justify-content-between border-bottom py-2">
                                <span class="text-muted-2">Active (open) complaints</span>
                                <strong><?= (int)($kpi['active'] ?? 0) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between border-bottom py-2">
                                <span class="text-muted-2">Resolved</span>
                                <strong><?= (int)($kpi['resolved'] ?? 0) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between border-bottom py-2">
                                <span class="text-muted-2">Rejected</span>
                                <strong><?= (int)($kpi['rejected'] ?? 0) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between border-bottom py-2">
                                <span class="text-muted-2">Urgent-priority complaints</span>
                                <strong><?= (int)($kpi['urgent'] ?? 0) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between py-2">
                                <span class="text-muted-2">Total ratings collected</span>
                                <strong><?= array_sum($satData['values']) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/reports.js"></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>