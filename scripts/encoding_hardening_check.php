<?php

$root = dirname(__DIR__);
$rii = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

$suspiciousMarkers = [
    'Ã',
    'Â',
    'â€',
    'Ø',
    'Ù',
    'ط',
    'ظ',
];

$issues = [];
$allowedExtensions = ['php', 'html', 'css', 'js'];
$excludedDirs = [
    DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . '.github' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . '.vscode' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . 'dist' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . 'node_modules' . DIRECTORY_SEPARATOR,
];
$excludedFiles = [
    'includes/encoding.php',
    'scripts/encoding_hardening_check.php',
    'scripts/predeploy_check.php',
    'fix_encoding.php',
    'fix_all_encodings.php',
    'aggressive_fix.php',
    'smart_fix.php',
    'tools/find_mojibake.php',
];

foreach ($rii as $fileInfo) {
    if (!$fileInfo->isFile()) {
        continue;
    }

    $path = $fileInfo->getPathname();
    if (basename($path) === 'encoding_hardening_check.php') {
        continue;
    }

    $relativePath = str_replace('\\', '/', substr($path, strlen($root) + 1));
    if (in_array($relativePath, $excludedFiles, true)) {
        continue;
    }

    foreach ($excludedDirs as $excludedDir) {
        if (stripos($path, $excludedDir) !== false) {
            continue 2;
        }
    }

    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedExtensions, true)) {
        continue;
    }

    $bytes = @file_get_contents($path);
    if ($bytes === false) {
        $issues[] = ['file' => $path, 'type' => 'unreadable'];
        continue;
    }

    if (str_starts_with($bytes, "\xEF\xBB\xBF")) {
        $issues[] = ['file' => $path, 'type' => 'bom'];
    }

    if (!mb_check_encoding($bytes, 'UTF-8')) {
        $issues[] = ['file' => $path, 'type' => 'invalid-utf8'];
        continue;
    }

    $score = 0;
    foreach ($suspiciousMarkers as $marker) {
        $score += substr_count($bytes, $marker);
    }

    if ($score >= 4) {
        $issues[] = ['file' => $path, 'type' => 'mojibake-suspected'];
    }
}

echo "Encoding Hardening Check\n";
echo "========================================\n";

if ($issues === []) {
    echo "[OK] no BOM or suspicious mojibake markers found\n";
    exit(0);
}

foreach ($issues as $issue) {
    echo '[' . strtoupper($issue['type']) . '] ' . $issue['file'] . "\n";
}

exit(1);
