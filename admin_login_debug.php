<?php
/**
 * admin_login_debug.php
 * TEMPORARY DIAGNOSTIC — DELETE AFTER USE
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: text/html; charset=utf-8');

// Bootstrap without auth
define('SULUSU_APP', true);
require_once __DIR__ . '/config/database.php';

echo '<!DOCTYPE html><html><head><title>Admin Login Debug</title>';
echo '<style>
body{font-family:monospace;padding:20px;background:#f8fafc;color:#0f172a;font-size:14px;line-height:1.6;}
h2{margin-top:28px;padding-bottom:6px;border-bottom:2px solid #4F46E5;color:#172554;}
.ok{color:#10b981;font-weight:700;}
.bad{color:#ef4444;font-weight:700;}
.warn{color:#f59e0b;font-weight:700;}
table{border-collapse:collapse;width:100%;margin:10px 0;background:#fff;font-size:13px;}
th,td{padding:8px 12px;border:1px solid #e2e8f0;text-align:left;}
th{background:#f1f5f9;}
.box{background:#fff;padding:16px;border:1px solid #e2e8f0;border-radius:8px;margin:10px 0;}
</style></head><body>';

echo '<h1>🔍 Admin Login Debug</h1>';

/* ============================================================
   ACTION: Reset admin password
   ============================================================ */
if (isset($_GET['reset']) && $_GET['reset'] === '1') {
    try {
        $newHash = password_hash('Admin@123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE admins SET password = ?, status = 'active' WHERE email = ?");
        $stmt->execute([$newHash, 'admin@sulusu.edu.ph']);
        $affected = $stmt->rowCount();

        if ($affected > 0) {
            echo '<div class="box"><span class="ok">✅ Admin password reset to "Admin@123".</span><br>';
            echo 'New hash: <code>' . htmlspecialchars($newHash) . '</code></div>';
        } else {
            echo '<div class="box"><span class="bad">❌ No rows updated. Admin email might not exist.</span></div>';
        }
    } catch (Exception $e) {
        echo '<div class="box"><span class="bad">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</span></div>';
    }
}

/* ============================================================
   ACTION: Clear login attempts
   ============================================================ */
if (isset($_GET['clear']) && $_GET['clear'] === '1') {
    try {
        $pdo->exec("DELETE FROM login_attempts");
        echo '<div class="box"><span class="ok">✅ Login attempts cleared.</span></div>';
    } catch (Exception $e) {
        echo '<div class="box"><span class="warn">⚠️ login_attempts table may not exist: ' . htmlspecialchars($e->getMessage()) . '</span></div>';
    }
}

/* ============================================================
   1. DATABASE CONNECTION
   ============================================================ */
echo '<h2>1. Database Connection</h2>';
try {
    $ver = $pdo->query("SELECT VERSION()")->fetchColumn();
    echo '<div class="box"><span class="ok">✅ Connected</span> — MySQL ' . htmlspecialchars($ver) . '</div>';
} catch (Exception $e) {
    echo '<div class="box"><span class="bad">❌ ' . htmlspecialchars($e->getMessage()) . '</span></div>';
    exit;
}

/* ============================================================
   2. ADMINS TABLE
   ============================================================ */
echo '<h2>2. Admins Table</h2>';
try {
    $cols = $pdo->query("SHOW COLUMNS FROM admins")->fetchAll();
    echo '<table><tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th></tr>';
    foreach ($cols as $c) {
        echo '<tr><td>' . htmlspecialchars($c['Field']) . '</td><td>' . htmlspecialchars($c['Type'])
           . '</td><td>' . htmlspecialchars($c['Null']) . '</td><td>' . htmlspecialchars($c['Key']) . '</td></tr>';
    }
    echo '</table>';
} catch (Exception $e) {
    echo '<div class="box"><span class="bad">❌ ' . htmlspecialchars($e->getMessage()) . '</span></div>';
}

/* ============================================================
   3. ALL ADMIN ROWS
   ============================================================ */
echo '<h2>3. All Admin Rows</h2>';
try {
    $rows = $pdo->query("SELECT id, admin_code, email, role, status, LEFT(password,10) AS pw_prefix, LENGTH(password) AS pw_len FROM admins")->fetchAll();
    if ($rows) {
        echo '<table><tr><th>ID</th><th>Code</th><th>Email</th><th>Role</th><th>Status</th><th>PW Prefix</th><th>PW Len</th></tr>';
        foreach ($rows as $r) {
            $prefix = htmlspecialchars($r['pw_prefix']);
            $len = (int)$r['pw_len'];
            $pwOk = (strpos($prefix, '$2y$') === 0 || strpos($prefix, '$2a$') === 0 || strpos($prefix, '$argon') === 0) && $len >= 55;
            echo '<tr><td>' . (int)$r['id'] . '</td><td>' . htmlspecialchars($r['admin_code'])
               . '</td><td>' . htmlspecialchars($r['email']) . '</td><td>' . htmlspecialchars($r['role'])
               . '</td><td>' . htmlspecialchars($r['status'])
               . '</td><td>' . $prefix . '</td><td class="' . ($pwOk ? 'ok' : 'bad') . '">' . $len . '</td></tr>';
        }
        echo '</table>';
    } else {
        echo '<div class="box"><span class="bad">❌ No admin rows found. Run the reset link below.</span></div>';
    }
} catch (Exception $e) {
    echo '<div class="box"><span class="bad">❌ ' . htmlspecialchars($e->getMessage()) . '</span></div>';
}

/* ============================================================
   4. PASSWORD VERIFY TEST
   ============================================================ */
echo '<h2>4. Password Verify Test</h2>';
try {
    $stmt = $pdo->prepare("SELECT password FROM admins WHERE email = ? LIMIT 1");
    $stmt->execute(['admin@sulusu.edu.ph']);
    $hash = $stmt->fetchColumn();

    if (!$hash) {
        echo '<div class="box"><span class="bad">❌ Admin row with email admin@sulusu.edu.ph not found.</span></div>';
    } else {
        $verifyResult = password_verify('Admin@123', $hash);
        if ($verifyResult) {
            echo '<div class="box"><span class="ok">✅ password_verify("Admin@123", stored_hash) = TRUE</span><br>';
            echo 'Login should work with password: <strong>Admin@123</strong></div>';
        } else {
            echo '<div class="box"><span class="bad">❌ password_verify("Admin@123", stored_hash) = FALSE</span><br>';
            echo 'The stored hash does NOT match "Admin@123".</div>';
            echo '<div class="box">';
            echo '<a href="?reset=1" style="display:inline-block;padding:10px 18px;background:#4F46E5;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;">🔧 Reset Admin Password Now</a>';
            echo '</div>';
        }

        echo '<div style="margin-top:10px;font-size:12px;color:#64748b;">';
        echo 'Stored hash: <code>' . htmlspecialchars($hash) . '</code>';
        echo '</div>';
    }
} catch (Exception $e) {
    echo '<div class="box"><span class="bad">❌ ' . htmlspecialchars($e->getMessage()) . '</span></div>';
}

/* ============================================================
   5. LOGIN ATTEMPTS (RATE LIMIT)
   ============================================================ */
echo '<h2>5. Login Attempts (Rate Limit)</h2>';
try {
    $count = (int) $pdo->query("SELECT COUNT(*) FROM login_attempts")->fetchColumn();
    $recent = $pdo->query(
        "SELECT identifier, identifier_type, ip_address, success, attempted_at
         FROM login_attempts ORDER BY attempted_at DESC LIMIT 10"
    )->fetchAll();

    echo '<div class="box">Total attempts logged: <strong>' . $count . '</strong></div>';

    if ($recent) {
        echo '<table><tr><th>Identifier</th><th>Type</th><th>IP</th><th>Success</th><th>Time</th></tr>';
        foreach ($recent as $r) {
            echo '<tr><td>' . htmlspecialchars($r['identifier']) . '</td><td>' . htmlspecialchars($r['identifier_type'])
               . '</td><td>' . htmlspecialchars($r['ip_address']) . '</td><td>' . ((int)$r['success'] ? '✅' : '❌')
               . '</td><td>' . htmlspecialchars($r['attempted_at']) . '</td></tr>';
        }
        echo '</table>';
    }

    // Recent failed attempts for this email in last 15 mins
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE identifier_type = 'email' AND identifier = ?
           AND success = 0 AND attempted_at >= NOW() - INTERVAL 15 MINUTE"
    );
    $stmt->execute(['admin@sulusu.edu.ph']);
    $fails = (int) $stmt->fetchColumn();
    $limit = 5;

    echo '<div class="box">Failed attempts for admin email in last 15 min: ';
    if ($fails >= $limit) {
        echo '<span class="bad">' . $fails . ' / ' . $limit . ' — YOU ARE RATE-LIMITED!</span>';
        echo '<br><br><a href="?clear=1" style="display:inline-block;padding:10px 18px;background:#EF4444;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;">🧹 Clear Login Attempts Now</a>';
    } else {
        echo '<span class="ok">' . $fails . ' / ' . $limit . ' — OK</span>';
    }
    echo '</div>';
} catch (Exception $e) {
    echo '<div class="box"><span class="warn">⚠️ ' . htmlspecialchars($e->getMessage()) . '</span></div>';
}

/* ============================================================
   6. SESSION STATUS
   ============================================================ */
echo '<h2>6. Session & Server</h2>';
echo '<div class="box">';
echo 'PHP: ' . PHP_VERSION . '<br>';
echo 'Session status: ' . (session_status() === PHP_SESSION_ACTIVE ? '✅ active' : '⚠️ ' . session_status()) . '<br>';
echo 'Session ID: ' . htmlspecialchars(substr(session_id(), 0, 12)) . '...<br>';
echo 'APP_URL: ' . htmlspecialchars(APP_URL) . '<br>';
echo 'Request URI: ' . htmlspecialchars($_SERVER['REQUEST_URI'] ?? '');
echo '</div>';

/* ============================================================
   QUICK ACTIONS
   ============================================================ */
echo '<h2>Quick Actions</h2>';
echo '<div class="box">';
echo '<a href="?reset=1" style="display:inline-block;padding:10px 18px;background:#4F46E5;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;margin-right:8px;">🔧 Reset Admin Password</a>';
echo '<a href="?clear=1" style="display:inline-block;padding:10px 18px;background:#EF4444;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;margin-right:8px;">🧹 Clear Login Attempts</a>';
echo '<a href="?reset=1&clear=1" style="display:inline-block;padding:10px 18px;background:#10B981;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;">⚡ Do Both</a>';
echo '</div>';

echo '<div class="box" style="background:#FEF3C7;border-color:#F59E0B;">';
echo '<strong>⚠️ Delete this file after fixing login:</strong> <code>admin_login_debug.php</code>';
echo '</div>';

echo '</body></html>';