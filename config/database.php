<?php
/**
 * config/database.php
 * Centralized PDO connection + security bootstrap.
 */

// Prevent direct access warnings
if (!defined('SULUSU_APP')) {
    define('SULUSU_APP', true);
}

// ---- Security bootstrap (headers + hardened session) ----
require_once __DIR__ . '/security.php';

// ---- Database credentials (XAMPP defaults) ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'sulusu_feedback_system');
define('DB_USER', 'root');
define('DB_PASS', '');       // Default XAMPP password is empty
define('DB_CHARSET', 'utf8mb4');

// ---- Application constants ----
define('APP_NAME', 'SuluSU Voice');
// Build the application URL automatically for localhost and shared hosting.
// This avoids hard-coding the XAMPP URL when deploying to InfinityFree.
$httpsEnabled = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
);
$scheme = $httpsEnabled ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

$projectRoot = realpath(dirname(__DIR__));
$documentRoot = isset($_SERVER['DOCUMENT_ROOT'])
    ? realpath($_SERVER['DOCUMENT_ROOT'])
    : false;

$appBasePath = '';
if ($projectRoot !== false && $documentRoot !== false
    && strpos($projectRoot, $documentRoot) === 0) {
    $appBasePath = str_replace(
        DIRECTORY_SEPARATOR,
        '/',
        substr($projectRoot, strlen($documentRoot))
    );
}
$appBasePath = rtrim($appBasePath, '/');

define('APP_URL', $scheme . '://' . $host . $appBasePath);
define('APP_YEAR', '2026');

// ---- Timezone ----
date_default_timezone_set('Asia/Manila');

// ---- Create the PDO connection ----
try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Do not leak credentials in production
    die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
}