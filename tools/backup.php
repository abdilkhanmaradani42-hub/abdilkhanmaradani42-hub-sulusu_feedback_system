<?php
/**
 * tools/backup.php
 * Super-admin only: download a database dump and uploads archive.
 * Delete this folder in production if you don't want it exposed.
 */
require_once __DIR__ . '/../includes/auth.php';
require_admin_login();

$a = current_admin();
if ($a['role'] !== 'super_admin') {
    http_response_code(403);
    exit('Access denied.');
}

$type = clean($_GET['type'] ?? '');

/* ---------- Backup DB ---------- */
if ($type === 'db') {
    $filename = 'sulusu_backup_' . date('Ymd_His') . '.sql';

    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');

    $tables = ['admins','users','complaint_categories','departments','complaints',
               'complaint_responses','complaint_attachments','complaint_status_history',
               'feedback','inquiries','inquiry_responses','notifications',
               'announcements','ratings','system_settings','activity_logs',
               'login_attempts','contact_messages'];

    echo "-- SuluSU Voice backup\n";
    echo "-- Generated: " . date('Y-m-d H:i:s') . "\n";
    echo "-- By: " . $a['name'] . "\n\n";
    echo "SET NAMES utf8mb4;\n";
    echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $t) {
        try {
            $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch();
            echo "DROP TABLE IF EXISTS `$t`;\n";
            echo $create['Create Table'] . ";\n\n";

            $rows = $pdo->query("SELECT * FROM `$t`")->fetchAll();
            foreach ($rows as $row) {
                $cols = array_map(fn($c) => "`$c`", array_keys($row));
                $vals = array_map(function ($v) use ($pdo) {
                    if ($v === null) return 'NULL';
                    return $pdo->quote((string)$v);
                }, array_values($row));
                echo "INSERT INTO `$t` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");\n";
            }
            echo "\n";
        } catch (Exception $e) {
            echo "-- Skipped $t: " . $e->getMessage() . "\n\n";
        }
    }

    echo "SET FOREIGN_KEY_CHECKS=1;\n";
    exit;
}

/* ---------- Backup uploads (ZIP) ---------- */
if ($type === 'uploads') {
    if (!class_exists('ZipArchive')) {
        exit('ZIP extension not enabled in PHP.');
    }

    $zipPath = sys_get_temp_dir() . '/sulusu_uploads_' . date('Ymd_His') . '.zip';
    $zip = new ZipArchive();
    $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    $uploadsDir = __DIR__ . '/../uploads';
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($uploadsDir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );

    foreach ($files as $file) {
        if ($file->isFile()) {
            $filePath = $file->getRealPath();
            $relPath  = 'uploads/' . substr($filePath, strlen($uploadsDir) + 1);
            $zip->addFile($filePath, $relPath);
        }
    }

    $zip->close();

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . basename($zipPath) . '"');
    header('Content-Length: ' . filesize($zipPath));
    readfile($zipPath);
    @unlink($zipPath);
    exit;
}

/* ---------- Landing page ---------- */
$page_title = 'Backup';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>
<section class="section">
    <div class="container" style="max-width:720px;">
        <h1 class="section-title">Backup Tools</h1>
        <p class="section-subtitle">Download a snapshot of the database or the uploaded files.</p>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="panel h-100 mb-0">
                    <div class="panel-body text-center">
                        <i class="fa-solid fa-database" style="font-size:2rem;color:var(--electric-indigo);"></i>
                        <h3 class="mt-3" style="font-size:1.05rem;">Database Backup</h3>
                        <p class="text-muted-2 small">All tables exported as a single `.sql` file.</p>
                        <a href="?type=db" class="btn btn-primary">
                            <i class="fa-solid fa-download me-1"></i> Download SQL
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="panel h-100 mb-0">
                    <div class="panel-body text-center">
                        <i class="fa-solid fa-folder-zipped" style="font-size:2rem;color:var(--modern-teal);"></i>
                        <h3 class="mt-3" style="font-size:1.05rem;">Uploads Archive</h3>
                        <p class="text-muted-2 small">Profile pictures + complaint attachments as a `.zip`.</p>
                        <a href="?type=uploads" class="btn btn-teal" style="background:var(--modern-teal);color:#fff;">
                            <i class="fa-solid fa-download me-1"></i> Download ZIP
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-warning mt-4">
            <i class="fa-solid fa-triangle-exclamation me-2"></i>
            Store backups securely. They contain personal data.
        </div>

        <a href="<?= APP_URL ?>/admin/dashboard.php" class="btn btn-light border">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>