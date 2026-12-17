<?php
/**
 * admin/settings/index.php — System Settings
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$a = current_admin();
/* Only super_admin can change settings */
$canEdit = ($a['role'] === 'super_admin');

/* Load settings */
$rows = $pdo->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll();
$settings = [];
foreach ($rows as $r) $settings[$r['setting_key']] = $r['setting_value'];

/* Defaults */
$defaults = [
    'site_name'       => 'SuluSU Voice',
    'site_tagline'    => 'Feedback & Complaint System',
    'contact_email'   => 'feedback@sulusu.edu.ph',
    'items_per_page'  => '10',
    'maintenance_msg' => '',
];

foreach ($defaults as $k => $v) {
    if (!isset($settings[$k])) $settings[$k] = $v;
}

$page_title      = 'System Settings';
$page_breadcrumb = 'Admin / Settings / System';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'System Settings';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header">
                <h1>System Settings</h1>
                <p>Configure global options for SuluSU Voice.</p>
            </div>

            <?php if (!$canEdit): ?>
                <div class="alert alert-warning">
                    <i class="fa-solid fa-lock me-2"></i>
                    Only a <strong>Super Administrator</strong> can edit system settings. You are viewing them in read-only mode.
                </div>
            <?php endif; ?>

            <form action="save.php" method="POST" novalidate>
                <?= csrf_field() ?>

                <div class="row g-4">

                    <div class="col-lg-8">
                        <div class="panel">
                            <div class="panel-head"><h3><i class="fa-solid fa-gears me-2 text-indigo"></i>General</h3></div>
                            <div class="panel-body">

                                <div class="mb-3">
                                    <label for="site_name" class="form-label small">Site Name</label>
                                    <input type="text" class="form-control" id="site_name" name="site_name"
                                           maxlength="100" value="<?= e($settings['site_name']) ?>"
                                           <?= $canEdit ? '' : 'disabled' ?>>
                                    <div class="form-text">Displayed in headers and emails.</div>
                                </div>

                                <div class="mb-3">
                                    <label for="site_tagline" class="form-label small">Tagline</label>
                                    <input type="text" class="form-control" id="site_tagline" name="site_tagline"
                                           maxlength="150" value="<?= e($settings['site_tagline']) ?>"
                                           <?= $canEdit ? '' : 'disabled' ?>>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="contact_email" class="form-label small">Contact Email</label>
                                        <input type="email" class="form-control" id="contact_email" name="contact_email"
                                               maxlength="150" value="<?= e($settings['contact_email']) ?>"
                                               <?= $canEdit ? '' : 'disabled' ?>>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="items_per_page" class="form-label small">Items per Page</label>
                                        <select class="form-select" id="items_per_page" name="items_per_page"
                                                <?= $canEdit ? '' : 'disabled' ?>>
                                            <?php foreach ([10, 15, 20, 25, 50] as $n): ?>
                                                <option value="<?= $n ?>" <?= (int)$settings['items_per_page'] === $n ? 'selected' : '' ?>>
                                                    <?= $n ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="mt-3">
                                    <label for="maintenance_msg" class="form-label small">
                                        Maintenance Banner <small class="text-muted-2">(leave blank to hide)</small>
                                    </label>
                                    <textarea class="form-control" id="maintenance_msg" name="maintenance_msg"
                                              rows="3" maxlength="500"
                                              placeholder="e.g. Scheduled maintenance on November 20, 8:00 PM to 10:00 PM."
                                              <?= $canEdit ? '' : 'disabled' ?>><?= e($settings['maintenance_msg']) ?></textarea>
                                    <div class="form-text">If set, this banner appears at the top of every dashboard.</div>
                                </div>

                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="panel">
                            <div class="panel-head"><h3><i class="fa-solid fa-circle-info me-2 text-teal"></i>Information</h3></div>
                            <div class="panel-body small text-muted-2">
                                <p>
                                    <i class="fa-solid fa-shield-halved me-2 text-indigo"></i>
                                    Changing settings is logged in the activity log.
                                </p>
                                <p class="mb-0">
                                    <i class="fa-solid fa-lightbulb me-2 text-warning"></i>
                                    Some settings may need a page refresh to take effect.
                                </p>
                            </div>
                        </div>

                        <?php if ($canEdit): ?>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fa-solid fa-floppy-disk me-2"></i> Save Settings
                                </button>
                                <a href="<?= APP_URL ?>/admin/dashboard.php" class="btn btn-light border">Cancel</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </form>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>