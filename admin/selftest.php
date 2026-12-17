<?php
/**
 * admin/selftest.php
 * Self-diagnostic tool. Delete after final QA.
 */
require_once __DIR__ . '/../includes/auth.php';
require_admin_login();

$me = current_admin();

/* ---------- Checks ---------- */
$checks = [];

/* 1. DB connection */
$checks[] = [
    'label' => 'Database connection',
    'ok'    => isset($pdo) && $pdo instanceof PDO,
    'note'  => 'PDO instance active',
];

/* 2. Required tables */
$required = [
    'admins','users','complaints','complaint_categories','departments',
    'complaint_responses','complaint_attachments','complaint_status_history',
    'feedback','inquiries','inquiry_responses','notifications',
    'announcements','ratings','system_settings','activity_logs','login_attempts',
];
$missing = [];
foreach ($required as $t) {
    try {
        $pdo->query("SELECT 1 FROM `$t` LIMIT 1");
    } catch (Exception $e) {
        $missing[] = $t;
    }
}
$checks[] = [
    'label' => 'Required tables (' . count($required) . ')',
    'ok'    => empty($missing),
    'note'  => empty($missing) ? 'All present' : 'Missing: ' . implode(', ', $missing),
];

/* 3. Upload folders */
$folders = [
    'uploads'             => __DIR__ . '/../uploads',
    'uploads/profiles'    => __DIR__ . '/../uploads/profiles',
    'uploads/complaints'  => __DIR__ . '/../uploads/complaints',
];
foreach ($folders as $label => $path) {
    $checks[] = [
        'label' => "Folder: $label",
        'ok'    => is_dir($path) && is_writable($path),
        'note'  => is_dir($path) ? (is_writable($path) ? 'Writable' : 'NOT writable') : 'Missing',
    ];
}

/* 4. .htaccess present */
$htaccesses = [
    'config/.htaccess'   => __DIR__ . '/../config/.htaccess',
    'includes/.htaccess' => __DIR__ . '/../includes/.htaccess',
    'uploads/.htaccess'  => __DIR__ . '/../uploads/.htaccess',
    '.htaccess (root)'   => __DIR__ . '/../.htaccess',
];
foreach ($htaccesses as $label => $path) {
    $checks[] = [
        'label' => "Protection: $label",
        'ok'    => is_file($path),
        'note'  => is_file($path) ? 'Present' : 'Missing',
    ];
}

/* 5. Security headers */
$checks[] = [
    'label' => 'Security headers function',
    'ok'    => function_exists('e') && function_exists('csrf_field') && function_exists('client_ip'),
    'note'  => 'Core helpers loaded',
];

/* 6. Session state */
$checks[] = [
    'label' => 'Session active',
    'ok'    => session_status() === PHP_SESSION_ACTIVE,
    'note'  => 'Session ID: ' . substr(session_id(), 0, 8) . '…',
];

/* 7. Data counts */
$counts = [
    'Users'         => (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'Complaints'    => (int) $pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn(),
    'Feedback'      => (int) $pdo->query("SELECT COUNT(*) FROM feedback")->fetchColumn(),
    'Inquiries'     => (int) $pdo->query("SELECT COUNT(*) FROM inquiries")->fetchColumn(),
    'Announcements' => (int) $pdo->query("SELECT COUNT(*) FROM announcements")->fetchColumn(),
    'Notifications' => (int) $pdo->query("SELECT COUNT(*) FROM notifications")->fetchColumn(),
];

/* 8. PHP version */
$checks[] = [
    'label' => 'PHP version',
    'ok'    => version_compare(PHP_VERSION, '7.4.0', '>='),
    'note'  => PHP_VERSION,
];

/* 9. Extension check */
$checks[] = [
    'label' => 'PDO MySQL extension',
    'ok'    => extension_loaded('pdo_mysql'),
    'note'  => extension_loaded('pdo_mysql') ? 'Loaded' : 'Missing',
];
$checks[] = [
    'label' => 'Fileinfo extension',
    'ok'    => extension_loaded('fileinfo'),
    'note'  => extension_loaded('fileinfo') ? 'Loaded' : 'Missing (upload MIME checks fail)',
];

/* ---------- Summary ---------- */
$total  = count($checks);
$passed = count(array_filter($checks, fn($c) => $c['ok']));

$page_title      = 'System Self-Test';
$page_breadcrumb = 'Admin / Self-Test';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'System Self-Test';
        include __DIR__ . '/../includes/admin_header.php';
        ?>

        <main class="app-content">

            <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1>System Self-Test</h1>
                    <p>Quick health check for administrator diagnostics.</p>
                </div>
                <span class="badge bg-<?= $passed === $total ? 'success' : 'warning' ?> py-2 px-3"
                      style="font-size:.85rem;">
                    <?= $passed ?> / <?= $total ?> checks passed
                </span>
            </div>

            <div class="alert alert-info small">
                <i class="fa-solid fa-shield-halved me-2"></i>
                This page is for development / QA. <strong>Delete it before deploying</strong>.
            </div>

            <div class="row g-3 mb-4">
                <?php foreach ($checks as $c): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="panel h-100 mb-0">
                            <div class="panel-body d-flex align-items-start gap-3">
                                <div style="font-size:1.4rem;line-height:1;"
                                     class="<?= $c['ok'] ? 'text-success' : 'text-danger' ?>">
                                    <i class="fa-solid <?= $c['ok'] ? 'fa-circle-check' : 'fa-circle-xmark' ?>"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fw-semibold small"><?= e($c['label']) ?></div>
                                    <small class="text-muted-2"><?= e($c['note']) ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="panel">
                <div class="panel-head"><h3><i class="fa-solid fa-database me-2 text-indigo"></i>Record Counts</h3></div>
                <div class="panel-body">
                    <div class="row g-3">
                        <?php foreach ($counts as $label => $count): ?>
                            <div class="col-6 col-md-4 col-lg-2">
                                <div class="text-center p-3 rounded-3"
                                     style="background:var(--bg-soft);border:1px solid var(--border);">
                                    <div class="fw-bold" style="font-size:1.35rem;color:var(--electric-indigo);">
                                        <?= (int)$count ?>
                                    </div>
                                    <small class="text-muted-2"><?= e($label) ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>