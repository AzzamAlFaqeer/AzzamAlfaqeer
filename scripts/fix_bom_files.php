<?php
$files = [
    __DIR__ . '/../includes/auth.php',
    __DIR__ . '/../includes/functions.php',
];
foreach ($files as $path) {
    if (!is_file($path)) continue;
    $content = file_get_contents($path);
    if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
        file_put_contents($path, substr($content, 3));
        echo "Removed BOM from: $path\n";
    }
}