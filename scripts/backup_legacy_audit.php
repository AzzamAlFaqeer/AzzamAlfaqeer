<?php
require_once __DIR__ . '/../includes/legacy_backup_tools.php';

$root = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'backups';
$rii = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

$findings = [];
foreach ($rii as $fileInfo) {
    if (!$fileInfo->isFile()) {
        continue;
    }

    $path = $fileInfo->getPathname();
    $legacy = backup_detect_legacy_mysql_dump($path);
    if (empty($legacy['legacy'])) {
        continue;
    }

    $findings[] = [
        'path' => str_replace('\\', '/', $path),
        'format' => $legacy['format'] ?? 'unknown',
        'entry' => $legacy['entry'] ?? null,
        'message' => backup_legacy_mysql_message($path),
    ];
}

echo json_encode([
    'root' => str_replace('\\', '/', $root),
    'legacy_count' => count($findings),
    'findings' => $findings,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
