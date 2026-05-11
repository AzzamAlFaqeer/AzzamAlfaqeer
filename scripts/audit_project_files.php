<?php
declare(strict_types=1);

/**
 * Project file audit for:
 * - empty files
 * - suspicious/encrypted-like files
 * - orphaned / unused files
 * - duplicate files
 *
 * Usage:
 *   php scripts/audit_project_files.php
 *   php scripts/audit_project_files.php --report=docs/file-audit-report.md
 *   php scripts/audit_project_files.php --delete-empty --backup-dir=storage/file-audit-backup
 */

$root = realpath(__DIR__ . '/..');
if ($root === false) {
    fwrite(STDERR, "Unable to resolve project root.\n");
    exit(1);
}

$args = getopt('', ['report::', 'backup-dir::', 'delete-empty', 'help']);
if (isset($args['help'])) {
    echo "Usage: php scripts/audit_project_files.php [--report=path] [--backup-dir=path] [--delete-empty]\n";
    exit(0);
}

$reportPath = $args['report'] ?? $root . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . 'file-audit-report.md';
$backupDir = $args['backup-dir'] ?? $root . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'file-audit-backup';
$deleteEmpty = array_key_exists('delete-empty', $args);

$skipDirsForUsage = [
    'vendor',
];

$intentionalEmptyNames = [
    '.gitkeep',
];

$standardEntrypointNames = [
    'index.php', 'login.php', 'logout.php', 'print.php', 'view.php', 'payment.php',
    'reverse_payment.php', 'void.php', 'get_remaining.php', 'index.html', 'index.htm',
];

$tempNamePatterns = [
    '/(^|[\/\\\\])~[^\/\\\\]+$/',
    '/(^|[\/\\\\])\._[^\/\\\\]+$/',
    '/(^|[\/\\\\])_tmp[^\/\\\\]*$/i',
    '/(^|[\/\\\\])tmp[^\/\\\\]*$/i',
    '/(^|[\/\\\\])temp[^\/\\\\]*$/i',
    '/\.(tmp|old|bak|swp|swo)$/i',
    '/backup_manager\.php$/i',
];

$allFiles = [];
$textIndex = [];
$duplicateBuckets = [];

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS | FilesystemIterator::FOLLOW_SYMLINKS),
    RecursiveIteratorIterator::SELF_FIRST
);

foreach ($iterator as $fileInfo) {
    if (!$fileInfo->isFile()) {
        continue;
    }

    $fullPath = $fileInfo->getPathname();
    $relativePath = ltrim(str_replace([$root, '\\'], ['', '/'], $fullPath), '/');
    $basename = basename($fullPath);

    $allFiles[] = [
        'full' => $fullPath,
        'rel' => $relativePath,
        'base' => $basename,
        'size' => $fileInfo->getSize(),
        'mtime' => $fileInfo->getMTime(),
    ];
}

$readableExts = ['php', 'html', 'htm', 'css', 'js', 'json', 'xml', 'txt', 'md', 'sql', 'ini', 'yml', 'yaml', 'env', 'lock', 'csv'];

$isTextFile = static function (string $path) use ($readableExts): bool {
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return in_array($ext, $readableExts, true) || in_array(basename($path), ['composer.json', 'composer.lock'], true);
};

$stripComments = static function (string $content, string $path): string {
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

    if ($ext === 'php') {
        $tokens = @token_get_all($content);
        if (!is_array($tokens)) {
            return preg_replace('/^\s+/m', '', $content) ?? $content;
        }

        $meaningful = '';
        foreach ($tokens as $token) {
            if (is_array($token)) {
                $id = $token[0];
                if (in_array($id, [T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO, T_CLOSE_TAG, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                    continue;
                }
                $meaningful .= $token[1];
            } else {
                $meaningful .= $token;
            }
        }
        return trim($meaningful);
    }

    $patterns = [
        '/\/\*.*?\*\//s',
        '/<!--.*?-->/s',
        '/^\s*#.*$/m',
        '/^\s*\/\/.*$/m',
        '/^\s*;.*$/m',
    ];
    $content = preg_replace($patterns, '', $content) ?? $content;
    return trim($content);
};

$looksEncrypted = static function (string $content, string $path) use ($isTextFile): array {
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $reason = [];

    if (!$isTextFile($path)) {
        $reason[] = 'binary/non-text content';
        return $reason;
    }

    $size = strlen($content);
    if ($size < 64) {
        return [];
    }

    if (preg_match('/[A-Za-z0-9+\/=]{200,}/', $content)) {
        $reason[] = 'long base64-like payload';
    }

    if (preg_match('/(?:[0-9a-fA-F]{2}){128,}/', $content)) {
        $reason[] = 'long hex-like payload';
    }

    $asciiLetters = preg_match_all('/[A-Za-z]/', $content);
    $nonAscii = preg_match_all('/[^\x00-\x7F]/u', $content);
    $printable = preg_match_all('/[\x20-\x7E]/', $content);
    $printableRatio = $size > 0 ? ($printable / $size) : 1.0;

    if ($size > 512 && $printableRatio < 0.35 && ($nonAscii > $asciiLetters)) {
        $reason[] = 'low printable ASCII ratio with heavy non-ASCII content';
    }

    if ($ext === 'php' && strpos($content, '<?php') === false && $size > 2048 && (count($reason) > 0 || preg_match('/[\x80-\xFF]/', $content))) {
        $reason[] = 'PHP extension without readable PHP markers';
    }

    return array_values(array_unique($reason));
};

$emptyFiles = [];
$suspiciousFiles = [];
$tempFiles = [];
$orphanFiles = [];
$duplicateGroups = [];
$duplicateMap = [];

foreach ($allFiles as $file) {
    $path = $file['full'];
    $rel = $file['rel'];
    $base = $file['base'];
    $size = $file['size'];

    $content = '';
    $isText = $isTextFile($path);
    if ($size > 0 && $isText) {
        $content = @file_get_contents($path);
        if ($content === false) {
            $content = '';
            $isText = false;
        }
    }

    $normalized = '';
    if ($isText && $size > 0) {
        $normalized = $stripComments($content, $path);
    }

    $isIntentionalEmpty = in_array($base, $intentionalEmptyNames, true);

    if ($size === 0 && !$isIntentionalEmpty) {
        $emptyFiles[] = [
            'path' => $rel,
            'size' => 0,
            'reason' => '0 bytes',
            'recommendation' => 'delete',
        ];
    } elseif ($size > 0 && $isText && $normalized === '' && !$isIntentionalEmpty) {
        $emptyFiles[] = [
            'path' => $rel,
            'size' => $size,
            'reason' => 'whitespace/comments only',
            'recommendation' => 'delete if not intentionally reserved',
        ];
    }

    $tempHit = false;
    foreach ($tempNamePatterns as $pattern) {
        if (preg_match($pattern, $rel) === 1) {
            $tempHit = true;
            break;
        }
    }
    if ($tempHit) {
        $tempFiles[] = [
            'path' => $rel,
            'size' => $size,
            'modified' => date('Y-m-d H:i:s', $file['mtime']),
        ];
    }

    $encReasons = $looksEncrypted($content, $path);
    if ($encReasons !== []) {
        $suspiciousFiles[] = [
            'path' => $rel,
            'size' => $size,
            'type' => implode('; ', $encReasons),
            'reason' => 'file content is not human-readable / looks encoded',
            'recommendation' => 'review manually; decrypt only if the file is required, otherwise archive or delete',
        ];
    }

    if (!str_contains(str_replace('\\', '/', $rel), '/vendor/')) {
        $duplicateMap[sha1((string) @file_get_contents($path))][] = $rel;
    }
}

// Build search corpus for usage detection from non-vendor text files.
$searchCorpus = [];
foreach ($allFiles as $file) {
    $rel = $file['rel'];
    if (str_contains(str_replace('\\', '/', $rel), '/vendor/')) {
        continue;
    }

    $path = $file['full'];
    if (!$isTextFile($path)) {
        continue;
    }

    $content = @file_get_contents($path);
    if ($content === false) {
        continue;
    }

    $searchCorpus[] = [
        'rel' => $rel,
        'content' => $content,
    ];
}

foreach ($allFiles as $file) {
    $path = $file['full'];
    $rel = $file['rel'];
    $base = $file['base'];
    $size = $file['size'];

    $relUnix = str_replace('\\', '/', $rel);
    if (str_contains($relUnix, '/vendor/')) {
        continue;
    }

    if (preg_match('/^(index|login|logout|view|print|payment|reverse_payment|void|get_remaining)\.(php|html|htm)$/i', $base)) {
        continue;
    }
    if (preg_match('/(composer\.json|composer\.lock|README\.md|README|LICENSE)$/i', $base)) {
        continue;
    }

    $tempLike = false;
    foreach ($tempNamePatterns as $pattern) {
        if (preg_match($pattern, $rel) === 1) {
            $tempLike = true;
            break;
        }
    }

    $hasReference = false;
    foreach ($searchCorpus as $entry) {
        if ($entry['rel'] === $rel) {
            continue;
        }
        if (stripos($entry['content'], $base) !== false || stripos($entry['content'], $rel) !== false || stripos($entry['content'], $relUnix) !== false) {
            $hasReference = true;
            break;
        }
    }

    if (!$hasReference || $tempLike) {
        $orphanFiles[] = [
            'path' => $rel,
            'modified' => date('Y-m-d H:i:s', $file['mtime']),
            'reason' => $tempLike ? 'temporary/backup-style filename' : 'no references found in project source',
            'recommendation' => $tempLike ? 'move to archive or delete after verification' : 'archive first, then delete if still unused',
        ];
    }
}

foreach ($duplicateMap as $hash => $paths) {
    if (count($paths) < 2) {
        continue;
    }

    sort($paths);
    $duplicateGroups[] = $paths;
}

// Prepare report.
$lines = [];
$lines[] = '# Project File Audit Report';
$lines[] = '';
$lines[] = '- Generated: ' . date('Y-m-d H:i:s');
$lines[] = '- Root: `' . $root . '`';
$lines[] = '- Scanned files: ' . count($allFiles);
$lines[] = '- Empty files: ' . count($emptyFiles);
$lines[] = '- Suspicious/encoded files: ' . count($suspiciousFiles);
$lines[] = '- Temp/backup-like files: ' . count($tempFiles);
$lines[] = '- Orphan candidates: ' . count($orphanFiles);
$lines[] = '- Duplicate groups: ' . count($duplicateGroups);
$lines[] = '';

$appendTable = static function (array $headers, array $rows) use (&$lines): void {
    $lines[] = '| ' . implode(' | ', $headers) . ' |';
    $lines[] = '| ' . implode(' | ', array_map(static fn() => '---', $headers)) . ' |';
    foreach ($rows as $row) {
        $lines[] = '| ' . implode(' | ', array_map(static function ($value): string {
            $value = (string) $value;
            $value = str_replace(["\r", "\n", '|'], [' ', ' ', '\\|'], $value);
            return $value;
        }, $row)) . ' |';
    }
    $lines[] = '';
};

$lines[] = '## 1) Empty Files';
$lines[] = '';
if ($emptyFiles === []) {
    $lines[] = '_No empty files found._';
    $lines[] = '';
} else {
    $appendTable(['Path', 'Size', 'Reason', 'Recommendation'], array_map(static fn($row) => [
        $row['path'],
        (string) $row['size'] . ' bytes',
        $row['reason'],
        $row['recommendation'],
    ], $emptyFiles));
}

$lines[] = '## 2) Suspicious / Encoded / Possibly Encrypted Files';
$lines[] = '';
if ($suspiciousFiles === []) {
    $lines[] = '_No suspicious encoded files found._';
    $lines[] = '';
} else {
    $appendTable(['Path', 'Size', 'Heuristic type', 'Reason', 'Recommendation'], array_map(static fn($row) => [
        $row['path'],
        (string) $row['size'] . ' bytes',
        $row['type'],
        $row['reason'],
        $row['recommendation'],
    ], $suspiciousFiles));
}

$lines[] = '## 3) Temp / Backup / Orphan Candidates';
$lines[] = '';
if ($tempFiles === [] && $orphanFiles === []) {
    $lines[] = '_No temporary or orphan candidates found._';
    $lines[] = '';
} else {
    if ($tempFiles !== []) {
        $lines[] = '### Temp / Backup-like Names';
        $lines[] = '';
        $appendTable(['Path', 'Size', 'Last modified'], array_map(static fn($row) => [
            $row['path'],
            (string) $row['size'] . ' bytes',
            $row['modified'],
        ], $tempFiles));
    }
    if ($orphanFiles !== []) {
        $lines[] = '### Orphan Candidates';
        $lines[] = '';
        $appendTable(['Path', 'Last modified', 'Reason', 'Recommendation'], array_map(static fn($row) => [
            $row['path'],
            $row['modified'],
            $row['reason'],
            $row['recommendation'],
        ], $orphanFiles));
    }
}

$lines[] = '## 4) Duplicate File Groups';
$lines[] = '';
if ($duplicateGroups === []) {
    $lines[] = '_No duplicate groups detected._';
    $lines[] = '';
} else {
    foreach ($duplicateGroups as $group) {
        $lines[] = '- ' . implode(', ', array_map(static fn($p) => '`' . $p . '`', $group));
    }
    $lines[] = '';
}

$lines[] = '## 5) Safe Cleanup Strategy';
$lines[] = '';
$lines[] = '1. Move temp/orphan candidates into `storage/_archived/YYYY-MM-DD/` first.';
$lines[] = '2. Keep the archive for 14 days before permanent deletion.';
$lines[] = '3. Delete empty files immediately only after excluding intentional placeholders like `.gitkeep`.';
$lines[] = '4. Investigate suspicious/encoded files manually before deleting; if they are not required, archive then remove.';
$lines[] = '5. Do not bulk-delete `vendor/` files; treat them as composer-managed unless a file is clearly temporary or broken.';
$lines[] = '';

$report = implode(PHP_EOL, $lines);
@file_put_contents($reportPath, $report);

if ($deleteEmpty) {
    if (!is_dir($backupDir)) {
        @mkdir($backupDir, 0777, true);
    }
    $deleted = [];
    foreach ($emptyFiles as $file) {
        $src = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file['path']);
        if (!is_file($src)) {
            continue;
        }
        $dest = $backupDir . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], '_', $file['path']);
        @copy($src, $dest);
        if (@unlink($src)) {
            $deleted[] = $file['path'];
        }
    }
    if ($deleted !== []) {
        file_put_contents($reportPath, PHP_EOL . PHP_EOL . 'Deleted empty files:' . PHP_EOL . implode(PHP_EOL, array_map(static fn($p) => '- ' . $p, $deleted)), FILE_APPEND);
    }
}

echo $report . PHP_EOL;

