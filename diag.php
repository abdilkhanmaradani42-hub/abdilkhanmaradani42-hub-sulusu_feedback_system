<?php
echo '<pre>';
echo 'PHP: ' . PHP_VERSION . "\n\n";

echo '--- File info ---' . "\n";
$f = __DIR__ . '/config/database.php';
echo 'Path: ' . $f . "\n";
echo 'Exists: ' . (file_exists($f) ? 'YES' : 'NO') . "\n";
echo 'Size: ' . (file_exists($f) ? filesize($f) . ' bytes' : '-') . "\n";
echo 'Modified: ' . (file_exists($f) ? date('Y-m-d H:i:s', filemtime($f)) : '-') . "\n\n";

echo '--- First 40 lines of database.php ---' . "\n";
if (file_exists($f)) {
    $lines = file($f);
    for ($i = 0; $i < min(40, count($lines)); $i++) {
        printf("%3d | %s", $i + 1, $lines[$i]);
    }
}

echo "\n--- Constants already defined ---\n";
foreach (['DB_HOST','DB_NAME','DB_USER','DB_PASS','DB_CHARSET','APP_URL'] as $c) {
    echo $c . ': ' . (defined($c) ? var_export(constant($c), true) : 'NOT DEFINED') . "\n";
}

echo '</pre>';