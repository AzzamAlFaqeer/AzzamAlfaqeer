<?php

$repoRoot = realpath(__DIR__ . '/..');
if ($repoRoot === false) {
    fwrite(STDERR, "Unable to resolve repository root.\n");
    exit(1);
}

$criticalFiles = [
    'includes/functions.php',
    'includes/auth.php',
    'includes/header.php',
    'includes/encoding.php',
    'includes/report_print.php',
    'includes/business_logic.php',
    'config/database.php',
    'scripts/auth_smoke_check.php',
    'scripts/accounting_smoke_check.php',
    'scripts/audit_context_smoke_check.php',
    'scripts/audit_coverage_check.php',
    'scripts/audit_index_smoke_check.php',
    'scripts/apply_audit_indexes.php',
    'login.php',
    'logout.php',
    'super_admin/header.php',
    'super_admin/notifications.php',
    'modules/invoices/pos.php',
    'modules/invoices/payment.php',
    'modules/invoices/reverse_payment.php',
    'modules/invoices/void.php',
    'modules/purchases/index.php',
    'modules/expenses/index.php',
    'modules/employees/adjustments.php',
    'modules/employees/payroll.php',
    'modules/products/issues.php',
];

function runLint(string $file): array
{
    $cmd = escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file);
    $output = [];
    $exitCode = 0;
    exec($cmd, $output, $exitCode);

    return [$exitCode === 0, implode(PHP_EOL, $output)];
}

function isCleanUtf8(string $contents): bool
{
    if (substr($contents, 0, 3) === "\xEF\xBB\xBF") {
        return false;
    }

    return (bool) preg_match('//u', $contents);
}

function looksLikeMojibake(string $contents): bool
{
    return preg_match('/[طظâ€Â]{2,}/u', $contents) === 1;
}

$mojibakeCheckExclusions = [
    'includes/encoding.php',
];

$failures = [];

echo "Predeploy Check\n";
echo str_repeat('=', 40) . "\n";

foreach ($criticalFiles as $relativePath) {
    $absolutePath = $repoRoot . DIRECTORY_SEPARATOR . $relativePath;
    if (!is_file($absolutePath)) {
        $failures[] = $relativePath . ' (missing)';
        echo "[FAIL] {$relativePath} missing\n";
        continue;
    }

    $contents = file_get_contents($absolutePath);
    if ($contents === false) {
        $failures[] = $relativePath . ' (unreadable)';
        echo "[FAIL] {$relativePath} unreadable\n";
        continue;
    }

    [$lintOk, $lintOutput] = runLint($absolutePath);
    if ($lintOk) {
        echo "[LINT OK] {$relativePath}\n";
    } else {
        $failures[] = $relativePath . ' (lint)';
        echo "[LINT FAIL] {$relativePath}\n";
        echo $lintOutput . "\n";
    }

    if (!isCleanUtf8($contents)) {
        $failures[] = $relativePath . ' (utf8)';
        echo "[UTF8 FAIL] {$relativePath}\n";
    }

    if (!in_array($relativePath, $mojibakeCheckExclusions, true) && looksLikeMojibake($contents)) {
        $failures[] = $relativePath . ' (mojibake)';
        echo "[TEXT FAIL] {$relativePath}\n";
    }
}

$encodingScript = $repoRoot . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'encoding_hardening_check.php';
if (is_file($encodingScript)) {
    [$lintOk, $lintOutput] = runLint($encodingScript);
    if ($lintOk) {
        echo "[LINT OK] scripts/encoding_hardening_check.php\n";
    } else {
        $failures[] = 'scripts/encoding_hardening_check.php (lint)';
        echo "[LINT FAIL] scripts/encoding_hardening_check.php\n";
        echo $lintOutput . "\n";
    }
}

if ($failures === []) {
    echo "[OK] predeploy checks passed\n";
    exit(0);
}

echo "[FAIL] predeploy checks found " . count($failures) . " issue(s)\n";
foreach ($failures as $failure) {
    echo "- {$failure}\n";
}

exit(1);
