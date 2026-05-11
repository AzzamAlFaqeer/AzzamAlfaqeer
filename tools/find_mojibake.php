<?php
$root = dirname(__DIR__);
$extensions = ['php', 'sql', 'md'];
$skipDirs = ['vendor', '.git', 'node_modules'];
$patterns = [
    'ط§', 'ط¹', 'ط³', 'طھ', 'ط±', 'ط®', 'ظ…', 'ظ„', 'ظٹ', 'ظ‡', 'ظˆ',
];

$iterator = new RecursiveIteratorIterator(
    new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        static function (SplFileInfo $current) use ($skipDirs): bool {
            if ($current->isDir()) {
                return !in_array($current->getFilename(), $skipDirs, true);
            }

            return true;
        }
    )
);

$hits = [];
foreach ($iterator as $file) {
    if (!$file instanceof SplFileInfo || !$file->isFile()) {
        continue;
    }

    $ext = strtolower($file->getExtension());
    if (!in_array($ext, $extensions, true)) {
        continue;
    }

    $path = $file->getPathname();
    if (basename($path) === basename(__FILE__)) {
        continue;
    }
    $content = @file_get_contents($path);
    if ($content === false) {
        continue;
    }

    $score = 0;
    foreach ($patterns as $pattern) {
        $score += substr_count($content, $pattern);
    }

    if ($score < 4) {
        continue;
    }

    $relative = str_replace($root . DIRECTORY_SEPARATOR, '', $path);
    $hits[] = [$relative, $score];
}

usort($hits, static fn(array $a, array $b): int => $b[1] <=> $a[1]);

if (!$hits) {
    echo "No suspicious mojibake patterns found." . PHP_EOL;
    exit(0);
}

echo "Suspicious Arabic encoding issues:" . PHP_EOL;
foreach ($hits as [$path, $score]) {
    echo str_pad((string) $score, 6, ' ', STR_PAD_LEFT) . '  ' . $path . PHP_EOL;
}

exit(1);
