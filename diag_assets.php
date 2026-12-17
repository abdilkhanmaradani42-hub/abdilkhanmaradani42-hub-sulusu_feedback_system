<?php
define('SULUSU_APP', true);
require_once __DIR__ . '/config/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html><head>
<title>Asset Diagnostic</title>
<style>
body{font-family:monospace;padding:20px;background:#f8fafc;color:#0f172a;}
.ok{color:#10b981;font-weight:700;}
.bad{color:#ef4444;font-weight:700;}
.warn{color:#f59e0b;font-weight:700;}
table{border-collapse:collapse;width:100%;margin:10px 0 25px;background:#fff;}
th,td{padding:8px 12px;border:1px solid #e2e8f0;text-align:left;font-size:13px;}
th{background:#f1f5f9;}
h2{margin:25px 0 10px;font-size:16px;}
code{background:#f1f5f9;padding:2px 6px;border-radius:4px;}
</style>
</head><body>

<h1>Asset Diagnostic</h1>

<h2>1. Configuration</h2>
<table>
<tr><th>Constant</th><th>Value</th></tr>
<tr><td>APP_URL</td><td><?= APP_URL ?></td></tr>
<tr><td>APP_NAME</td><td><?= APP_NAME ?></td></tr>
<tr><td>DOCUMENT_ROOT</td><td><?= $_SERVER['DOCUMENT_ROOT'] ?? 'unknown' ?></td></tr>
<tr><td>Script path</td><td><?= __DIR__ ?></td></tr>
</table>

<h2>2. CSS / JS Files on Disk</h2>
<table>
<tr><th>File</th><th>Exists</th><th>Size</th></tr>
<?php
$assets = [
    'assets/css/style.css',
    'assets/css/home.css',
    'assets/css/auth.css',
    'assets/css/dashboard.css',
    'assets/css/responsive.css',
    'assets/css/dark.css',
    'assets/js/main.js',
    'assets/js/dashboard.js',
    'assets/js/dashboard_admin.js',
    'assets/js/reports.js',
    'assets/js/dark_mode.js',
    'assets/images/sulusu-logo.png',
];
foreach ($assets as $rel) {
    $path = __DIR__ . '/' . $rel;
    $exists = file_exists($path);
    $size = $exists ? number_format(filesize($path)) . ' bytes' : '—';
    echo '<tr><td>' . $rel . '</td>'
       . '<td class="' . ($exists ? 'ok' : 'bad') . '">' . ($exists ? 'YES' : 'NO') . '</td>'
       . '<td>' . $size . '</td></tr>';
}
?>
</table>

<h2>3. Asset URLs (open each in a new tab)</h2>
<table>
<tr><th>Asset</th><th>URL</th></tr>
<?php foreach (['assets/css/style.css','assets/css/home.css','assets/css/dashboard.css','assets/css/responsive.css','assets/css/dark.css'] as $rel): ?>
<tr><td><?= $rel ?></td><td><a href="<?= APP_URL ?>/<?= $rel ?>" target="_blank"><?= APP_URL ?>/<?= $rel ?></a></td></tr>
<?php endforeach; ?>
</table>

<h2>4. Server Info</h2>
<table>
<tr><td>PHP version</td><td><?= PHP_VERSION ?></td></tr>
<tr><td>Server software</td><td><?= $_SERVER['SERVER_SOFTWARE'] ?? 'unknown' ?></td></tr>
<tr><td>HTTPS?</td><td><?= (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'yes' : 'no' ?></td></tr>
<tr><td>Request URI</td><td><?= $_SERVER['REQUEST_URI'] ?? '' ?></td></tr>
<tr><td>Session status</td><td><?= session_status() === PHP_SESSION_ACTIVE ? 'active' : 'inactive' ?></td></tr>
</table>

<h2>5. Access Test — Fetch each CSS file inline</h2>
<?php
foreach (['assets/css/style.css','assets/css/home.css','assets/css/dashboard.css'] as $rel) {
    $url = APP_URL . '/' . $rel;
    $ctx = stream_context_create(['http' => ['timeout' => 3, 'ignore_errors' => true]]);
    $content = @file_get_contents($url, false, $ctx);
    $status = 'error';
    if (isset($http_response_header[0])) {
        $status = $http_response_header[0];
    }
    $cls = strpos($status, '200') !== false ? 'ok' : 'bad';
    echo '<div><b>' . $rel . '</b> → <span class="' . $cls . '">' . htmlspecialchars($status) . '</span>';
    if ($content) echo ' (first bytes: ' . htmlspecialchars(substr($content, 0, 40)) . ')';
    echo '</div>';
}
?>

<h2>6. Next Steps</h2>
<p>If any CSS file shows <span class="bad">NO</span> in section 2, that file is missing — you need to create it.</p>
<p>If section 3 links return <span class="bad">404</span>, then APP_URL is wrong or files are in the wrong folder.</p>
<p>If everything shows OK but the site is still unstyled, check <b>DevTools → Console</b> for CSP violations.</p>

</body></html>