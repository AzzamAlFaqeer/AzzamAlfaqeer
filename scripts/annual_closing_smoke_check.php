<?php
if (function_exists('sapi_windows_cp_set')) {
    @sapi_windows_cp_set(65001);
}

require_once __DIR__ . '/../config/database.php';

function table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = current_schema()
          AND table_name = ?
    ");
    $stmt->execute([$table]);
    return (int) $stmt->fetchColumn() > 0;
}

function column_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.columns
        WHERE table_schema = current_schema()
          AND table_name = ?
          AND column_name = ?
    ");
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

$checks = [];

$requiredTables = [
    'annual_closing_batches',
    'annual_closing_steps',
    'annual_closing_entries',
    'annual_closing_approvals',
    'period_locks',
    'period_unlock_requests',
    'post_closing_tasks',
    'annual_closing_sample_reviews',
];

foreach ($requiredTables as $table) {
    $exists = table_exists($pdo, $table);
    $checks[] = [
        'name' => 'table ' . $table,
        'ok' => $exists,
        'details' => $exists ? 'present' : 'missing',
    ];
}

$requiredColumns = [
    ['table' => 'annual_closing_batches', 'column' => 'approved_by'],
    ['table' => 'annual_closing_batches', 'column' => 'approved_at'],
    ['table' => 'institution_settings', 'column' => 'accounting_period_type'],
    ['table' => 'institution_settings', 'column' => 'fiscal_year_start_month'],
];

foreach ($requiredColumns as $item) {
    $exists = column_exists($pdo, $item['table'], $item['column']);
    $checks[] = [
        'name' => $item['table'] . ' column ' . $item['column'],
        'ok' => $exists,
        'details' => $exists ? 'present' : 'missing',
    ];
}

$constraintStmt = $pdo->prepare("
    SELECT pg_get_constraintdef(c.oid) AS def
    FROM pg_constraint c
    JOIN pg_class t ON t.oid = c.conrelid
    JOIN pg_namespace n ON n.oid = t.relnamespace
    WHERE n.nspname = current_schema()
      AND t.relname = 'institution_settings'
      AND c.conname = ?
    LIMIT 1
");

$constraintStmt->execute(['chk_accounting_period_type']);
$periodConstraint = (string) ($constraintStmt->fetchColumn() ?: '');
$hasQuarterly = stripos($periodConstraint, 'quarterly') !== false;
$checks[] = [
    'name' => 'constraint chk_accounting_period_type includes quarterly',
    'ok' => $hasQuarterly,
    'details' => $hasQuarterly ? 'quarterly found' : 'quarterly missing',
];

$constraintStmt->execute(['chk_fiscal_year_start_month']);
$fiscalConstraint = (string) ($constraintStmt->fetchColumn() ?: '');
$hasFiscalRange = stripos($fiscalConstraint, '>= 1') !== false && stripos($fiscalConstraint, '<= 12') !== false;
$checks[] = [
    'name' => 'constraint chk_fiscal_year_start_month range',
    'ok' => $hasFiscalRange,
    'details' => $hasFiscalRange ? 'range 1..12 found' : 'range missing',
];

$modulePath = __DIR__ . '/../modules/platform/annual_closing/index.php';
$lintOutput = [];
$lintCode = 0;
exec('php -l ' . escapeshellarg($modulePath) . ' 2>&1', $lintOutput, $lintCode);
$checks[] = [
    'name' => 'annual closing module syntax',
    'ok' => $lintCode === 0,
    'details' => implode(' | ', $lintOutput),
];

$failures = 0;
echo "Annual Closing Smoke Check\n";
echo str_repeat('=', 40) . "\n";

foreach ($checks as $check) {
    if (!$check['ok']) {
        $failures++;
    }
    echo ($check['ok'] ? '[OK] ' : '[FAIL] ') . $check['name'] . "\n";
    echo '  ' . $check['details'] . "\n";
}

if ($failures > 0) {
    exit(1);
}

