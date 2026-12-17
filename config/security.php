<?php
/**
 * config/security.php
 * Global security headers + hardened session configuration.
 * Must be loaded before session_start() and before any output.
 */

/* ---------- Security headers ---------- */
if (!headers_sent()) {
    // Prevent clickjacking
    header('X-Frame-Options: SAMEORIGIN');
    // Prevent MIME sniffing
    header('X-Content-Type-Options: nosniff');
    // Referrer policy
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // Restrict browser features
    header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
    // Basic XSS protection (legacy browsers)
    header('X-XSS-Protection: 1; mode=block');

    // Content Security Policy (lighter version — allows CDNs used by the app)
    $csp = "default-src 'self'; "
         . "img-src 'self' data: https:; "
         . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com; "
         . "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com data:; "
         . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; "
         . "connect-src 'self'; "
         . "frame-ancestors 'self'; "
         . "base-uri 'self'; "
         . "form-action 'self';";
    header('Content-Security-Policy: ' . $csp);
}

/* ---------- Harden session cookies ---------- */
if (session_status() === PHP_SESSION_NONE) {

    // Detect HTTPS to decide on Secure flag
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') == 443)
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    // PHP 7.3+ supports cookie options array
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,          // only send over HTTPS when available
        'httponly' => true,              // not accessible via JavaScript
        'samesite' => 'Lax',             // mitigates CSRF for cross-site navigations
    ]);

    // Reduce session fixation/hijacking risk
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.gc_maxlifetime', '7200'); // 2 hours

    session_start();
}

/* ---------- Session idle timeout + fingerprint ---------- */
define('SESSION_IDLE_TIMEOUT', 7200); // 2 hours

if (!empty($_SESSION['last_activity'])
    && (time() - (int)$_SESSION['last_activity']) > SESSION_IDLE_TIMEOUT) {
    // Expired — wipe and restart
    $_SESSION = [];
    session_destroy();
    session_start();
    session_regenerate_id(true);
    $_SESSION['flash']['info'] = 'Your session expired due to inactivity. Please log in again.';
}
$_SESSION['last_activity'] = time();

/* ---------- Session fingerprint (soft check) ---------- */
function session_fingerprint(): string {
    $ua  = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $acc = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
    return hash('sha256', $ua . '|' . $acc);
}

if (empty($_SESSION['fingerprint'])) {
    $_SESSION['fingerprint'] = session_fingerprint();
} elseif (!hash_equals($_SESSION['fingerprint'], session_fingerprint())) {
    // Significant change → force re-login
    $_SESSION = [];
    session_destroy();
    session_start();
    session_regenerate_id(true);
    $_SESSION['flash']['warning'] = 'For your security, please log in again.';
}