<?php
// Usage: php scripts/lifecycle_verify.php storage/selenium/lifecycle_meta.json
if ($argc < 2) {
    fwrite(STDERR, "Usage: php scripts/lifecycle_verify.php <meta_json_path>\n");
    exit(2);
}

$metaPath = $argv[1];
if (!is_file($metaPath)) {
    fwrite(STDERR, "Meta file not found: {$metaPath}\n");
    exit(2);
}

$meta = json_decode((string) file_get_contents($metaPath), true);
if (!is_array($meta)) {
    fwrite(STDERR, "Invalid meta json\n");
    exit(2);
}

require_once __DIR__ . '/../config/database.php';

$tenantName = (string) ($meta['tenant_name'] ?? '');
$tag = (string) ($meta['tag'] ?? '');
$fiscalYear = (int) ($meta['fiscal_year'] ?? (int) date('Y'));

$checks = [];
$errors = [];

$add_check = function (string $name, bool $passed, $expected = null, $actual = null, string $details = '') use (&$checks, &$errors): void {
    $row = [
        'name' => $name,
        'passed' => $passed,
        'expected' => $expected,
        'actual' => $actual,
        'details' => $details,
    ];
    $checks[] = $row;
    if (!$passed) {
        $errors[] = $row;
    }
};

$fetch_one = function (string $sql, array $params = []) use ($pdo): ?array {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
};

$fetch_all = function (string $sql, array $params = []) use ($pdo): array {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
};

$tenant = $fetch_one('SELECT id, name, status FROM tenants WHERE name = ? ORDER BY id DESC LIMIT 1', [$tenantName]);
$tenantId = (int) ($tenant['id'] ?? 0);
$add_check('Tenant created', $tenantId > 0, 'tenant exists', $tenantId > 0 ? $tenant : null, $tenantName);

if ($tenantId <= 0) {
    $result = [
        'meta' => $meta,
        'passed' => false,
        'summary' => ['total' => count($checks), 'passed' => 0, 'failed' => count($errors)],
        'checks' => $checks,
        'errors' => $errors,
    ];
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit(1);
}

$inst = $fetch_one('SELECT shop_name_ar, shop_name_en, accounting_period_type, fiscal_year_start_month FROM institution_settings WHERE tenant_id = ? ORDER BY id ASC LIMIT 1', [$tenantId]);
$add_check('Institution settings saved', !empty($inst) && !empty($inst['shop_name_ar']), 'non-empty settings', $inst);

$count_like = function (string $table, string $column) use ($fetch_one, $tenantId, $tag): int {
    $row = $fetch_one("SELECT COUNT(*) AS c FROM {$table} WHERE tenant_id = ? AND {$column} LIKE ?", [$tenantId, '%' . $tag . '%']);
    return (int) ($row['c'] ?? 0);
};

$entities = [
    ['customers', 'name', 1],
    ['departments', 'name', 1],
    ['employees', 'name', 1],
    ['suppliers', 'name', 1],
    ['products', 'name', 1],
    ['services', 'name', 1],
];

foreach ($entities as [$table, $column, $expected]) {
    $actual = $count_like($table, $column);
    $add_check("{$table} created", $actual >= $expected, ">={$expected}", $actual);
}

$userCountRow = $fetch_one('SELECT COUNT(*) AS c FROM users WHERE tenant_id = ? AND LOWER(username) LIKE LOWER(?)', [$tenantId, 'u_' . $tag . '%']);
$userCount = (int) ($userCountRow['c'] ?? 0);
$add_check('Additional users created', $userCount >= 1, '>=1', $userCount);

$invoices = $fetch_all('SELECT id, invoice_number, total_amount, cash_paid, network_paid, remaining_credit, status, notes FROM invoices WHERE tenant_id = ? AND notes LIKE ? ORDER BY id ASC', [$tenantId, '%' . $tag . '%']);
$add_check('Sales invoices created', count($invoices) === 3, 3, count($invoices));

$paid = 0;
$partial = 0;
$unpaid = 0;
$statusOk = true;
foreach ($invoices as $inv) {
    $total = round((float) $inv['total_amount'], 2);
    $paidAmt = round((float) $inv['cash_paid'] + (float) $inv['network_paid'], 2);
    $remaining = round((float) $inv['remaining_credit'], 2);
    $expectedRemaining = max(0.0, round($total - $paidAmt, 2));
    if (abs($remaining - $expectedRemaining) > 0.01) {
        $statusOk = false;
    }

    if ((string) $inv['status'] === 'paid') {
        $paid++;
    } elseif ((string) $inv['status'] === 'partial') {
        $partial++;
    } elseif ((string) $inv['status'] === 'unpaid') {
        $unpaid++;
    }
}
$add_check('Invoice balances consistent', $statusOk, 'remaining = total - paid', $invoices);
$add_check('Invoice statuses distribution', $paid === 2 && $unpaid === 1, 'paid=2, unpaid=1', ['paid' => $paid, 'partial' => $partial, 'unpaid' => $unpaid]);

$purchases = $fetch_all('SELECT id, purchase_number, total_amount, cash_paid, network_paid, remaining_amount, payment_method, notes FROM purchases WHERE tenant_id = ? AND notes LIKE ? ORDER BY id ASC', [$tenantId, '%' . $tag . '%']);
$add_check('Purchase invoices created', count($purchases) === 3, 3, count($purchases));

$purchaseBalanceOk = true;
foreach ($purchases as $pur) {
    $total = round((float) $pur['total_amount'], 2);
    $paidAmt = round((float) $pur['cash_paid'] + (float) $pur['network_paid'], 2);
    $remaining = round((float) $pur['remaining_amount'], 2);
    $expectedRemaining = max(0.0, round($total - $paidAmt, 2));
    if (abs($remaining - $expectedRemaining) > 0.01) {
        $purchaseBalanceOk = false;
    }
}
$add_check('Purchase balances consistent', $purchaseBalanceOk, 'remaining = total - paid', $purchases);

$invoiceIds = array_map(static fn(array $r): int => (int) $r['id'], $invoices);
$purchaseIds = array_map(static fn(array $r): int => (int) $r['id'], $purchases);

$check_journal_for_refs = function (string $refType, array $ids) use ($fetch_all, $tenantId): array {
    if (!$ids) {
        return ['missing' => [], 'entries' => []];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $params = array_merge([$tenantId, $refType], $ids);
    $rows = $fetch_all("SELECT id, reference_id, total_debit, total_credit FROM journal_entries WHERE tenant_id = ? AND reference_type = ? AND reference_id IN ({$placeholders})", $params);
    $covered = [];
    foreach ($rows as $r) {
        $covered[(int) $r['reference_id']] = true;
    }
    $missing = [];
    foreach ($ids as $id) {
        if (!isset($covered[$id])) {
            $missing[] = $id;
        }
    }
    return ['missing' => $missing, 'entries' => $rows];
};

$invoiceJournal = $check_journal_for_refs('invoice', $invoiceIds);
$purchaseJournal = $check_journal_for_refs('purchase', $purchaseIds);

$add_check('Journal entries linked to invoices', count($invoiceJournal['missing']) === 0, 'none missing', $invoiceJournal['missing']);
$add_check('Journal entries linked to purchases', count($purchaseJournal['missing']) === 0, 'none missing', $purchaseJournal['missing']);

$allEntries = array_merge($invoiceJournal['entries'], $purchaseJournal['entries']);
$balanced = true;
foreach ($allEntries as $entry) {
    if (abs((float) $entry['total_debit'] - (float) $entry['total_credit']) > 0.01) {
        $balanced = false;
        break;
    }
}
$add_check('Journal entries balanced', $balanced, 'debit == credit', $allEntries);

$periodsRow = $fetch_one('SELECT COUNT(*) AS c FROM accounting_periods WHERE tenant_id = ? AND fiscal_year IN (?, ?) AND status = ?', [$tenantId, $fiscalYear, $fiscalYear + 1, 'open']);
$periodCount = (int) ($periodsRow['c'] ?? 0);
$add_check('Financial periods generated', $periodCount > 0, '>0 open periods for current/next year', $periodCount);

$batch = $fetch_one('SELECT id, status, executed_at FROM annual_closing_batches WHERE tenant_id = ? AND fiscal_year = ? ORDER BY id DESC LIMIT 1', [$tenantId, $fiscalYear]);
$add_check('Annual closing batch exists', !empty($batch), 'exists', $batch);

if (!empty($batch)) {
    $add_check('Annual closing completed', (string) ($batch['status'] ?? '') === 'completed', 'completed', (string) ($batch['status'] ?? ''));

    $acEntriesRow = $fetch_one('SELECT COUNT(*) AS c FROM annual_closing_entries WHERE batch_id = ?', [(int) $batch['id']]);
    $add_check('Annual closing entries created', (int) ($acEntriesRow['c'] ?? 0) > 0, '>0', (int) ($acEntriesRow['c'] ?? 0));

    $openingEntry = $fetch_one('SELECT id FROM journal_entries WHERE tenant_id = ? AND reference_type = ? AND reference_id = ? ORDER BY id DESC LIMIT 1', [$tenantId, 'annual_opening_balance', (int) $batch['id']]);
    $add_check('Opening balance entry created', !empty($openingEntry), 'exists', $openingEntry);
}

$lock = $fetch_one('SELECT is_locked, locked_at FROM period_locks WHERE tenant_id = ? AND fiscal_year = ? AND period_type IN (?, ?) ORDER BY id DESC LIMIT 1', [$tenantId, $fiscalYear, 'annually', 'yearly']);
$add_check('Year lock after annual closing', !empty($lock) && (($lock['is_locked'] === true) || ($lock['is_locked'] === 't') || ((int) $lock['is_locked'] === 1)), 'locked', $lock);

$passedCount = 0;
foreach ($checks as $check) {
    if (!empty($check['passed'])) {
        $passedCount++;
    }
}

$result = [
    'meta' => $meta,
    'passed' => count($errors) === 0,
    'summary' => [
        'total' => count($checks),
        'passed' => $passedCount,
        'failed' => count($errors),
    ],
    'checks' => $checks,
    'errors' => $errors,
];

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit(count($errors) === 0 ? 0 : 1);
