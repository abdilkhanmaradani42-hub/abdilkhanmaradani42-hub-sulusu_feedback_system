<?php
/**
 * TEMPORARY hash generator — DELETE AFTER USE
 */
header('Content-Type: text/plain; charset=utf-8');

$password = $_GET['pw'] ?? 'Admin@123';

echo "Password: {$password}\n";
echo "Hash: " . password_hash($password, PASSWORD_DEFAULT) . "\n\n";
echo "--- Verify test ---\n";
$h = password_hash($password, PASSWORD_DEFAULT);
echo "Verify: " . (password_verify($password, $h) ? 'PASS ✅' : 'FAIL ❌') . "\n\n";
echo "--- Default accounts ---\n";
echo "Admin@123 hash: " . password_hash('Admin@123', PASSWORD_DEFAULT) . "\n";
echo "Test1234  hash: " . password_hash('Test1234',  PASSWORD_DEFAULT) . "\n";