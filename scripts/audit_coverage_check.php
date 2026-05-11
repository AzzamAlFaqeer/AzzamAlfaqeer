<?php

$repoRoot = realpath(__DIR__ . '/..');
if ($repoRoot === false) {
    fwrite(STDERR, "Unable to resolve repository root.\n");
    exit(1);
}

$scanRoots = [
    $repoRoot . DIRECTORY_SEPARATOR . 'modules',
    $repoRoot . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'business_logic.php',
];

function extract_log_activity_calls(string $contents): array
{
    $calls = [];
    $offset = 0;

    while (($start = strpos($contents, 'log_activity(', $offset)) !== false) {
        $prefix = substr($contents, max(0, $start - 16), min(16, $start));
        if (str_contains($prefix, 'function ')) {
            $offset = $start + 13;
            continue;
        }

        $length = strlen($contents);
        $depth = 0;
        $inString = false;
        $stringDelimiter = '';
        $escaped = false;
        $end = null;

        for ($i = $start; $i < $length; $i++) {
            $ch = $contents[$i];

            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                    continue;
                }
                if ($ch === '\\') {
                    $escaped = true;
                    continue;
                }
                if ($ch === $stringDelimiter) {
                    $inString = false;
                    $stringDelimiter = '';
                }
                continue;
            }

            if ($ch === '\'' || $ch === '"') {
                $inString = true;
                $stringDelimiter = $ch;
                continue;
            }

            if ($ch === '(') {
                $depth++;
                continue;
            }

            if ($ch === ')') {
                $depth--;
                if ($depth === 0) {
                    $end = $i;
                    break;
                }
            }
        }

        if ($end !== null) {
            $calls[] = substr($contents, $start, $end - $start + 1);
            $offset = $end + 1;
            continue;
        }

        $offset = $start + 13;
    }

    return $calls;
}

function gather_php_files(string $path): array
{
    if (is_file($path)) {
        return [$path];
    }

    $files = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $fileInfo) {
        if (!$fileInfo->isFile()) {
            continue;
        }

        if (strtolower($fileInfo->getExtension()) !== 'php') {
            continue;
        }

        $files[] = $fileInfo->getPathname();
    }

    sort($files);
    return $files;
}

echo "Audit Coverage Check\n";
echo str_repeat('=', 40) . "\n";

$files = [];
foreach ($scanRoots as $scanRoot) {
    $files = array_merge($files, gather_php_files($scanRoot));
}
$files = array_values(array_unique($files));
sort($files);

$failures = [];

foreach ($files as $file) {
    $contents = file_get_contents($file);
    if ($contents === false) {
        $failures[] = $file . ' (unreadable)';
        continue;
    }

    foreach (extract_log_activity_calls($contents) as $call) {
        if (stripos($call, 'before_data') === false) {
            $failures[] = $file . ' (missing before_data in log_activity call)';
            break;
        }
    }
}

if ($failures === []) {
    echo "[OK] audit coverage check passed\n";
    exit(0);
}

echo "[FAIL] audit coverage check found " . count($failures) . " issue(s)\n";
foreach ($failures as $failure) {
    echo "- {$failure}\n";
}

exit(1);
