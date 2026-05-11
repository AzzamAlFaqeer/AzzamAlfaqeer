<?php

$root = dirname(__DIR__);
$rii = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

$suspiciousMarkers = [
    'Ã',
    'Â',
    'â€',
    'ط·آ',
    'ط¸â',
    'ظ†ظ',
];

$issues = [];

foreach ($rii as $fileInfo) {
    if (!$fileInfo->isFile()) {
        continue;
    }

    $path = $fileInfo->getPathname();
    if (basename($path) === 'encoding_hardening_check.php') {
        continue;
    }

    if (stripos($path, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR) !== false) {
        continue;
    }

    if (!preg_match('/\.php$/i', $path)) {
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

    $score = 0;
    foreach ($suspiciousMarkers as $marker) {
        $score += substr_count($bytes, $marker);
    }

    if ($score >= 3) {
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
