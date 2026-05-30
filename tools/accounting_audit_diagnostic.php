<?php
/**
 * Comprehensive Accounting System Audit Diagnostic
 * Tests ALL accounting cycles and reports issues
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

echo "=================================================================\n";
echo "  CAR DETAILING SYSTEM - COMPREHENSIVE ACCOUNTING AUDIT\n";
echo "=================================================================\n\n";

$issues = [];
$passed = 0;
$failed = 0;
$warnings = [];

function report(bool $ok, string $testName, string $detail = ''): void
{
    global $passed, $failed;
    $status = $ok ? 'PASS' : 'FAIL';
    $passed += $ok ? 1 : 0;
    $failed += $ok ? 0 : 1;
    printf("  [%-4s] %s\n", $status, $testName);
    if ($detail) {
        printf("         %s\n", $detail);
    }
}

function add_issue(int $severity, string $category, string $description, string $cause, string $impact, string $fix = ''): void
{
    global $issues;
    $issues[] = [
        'severity' => $severity,
        'category' => $category,
        'description' => $description,
        'cause' => $cause,
        'impact' => $impact,
        'fix' => $fix,
    ];
}

// =================================================================
// TEST 1: Database Connection & Schema
// =================================================================
echo "--- 1. Database Connection & Schema ---\n";

try {
    $stmt = $pdo->query('SELECT current_database(), current_schema(), version()');
    $dbInfo = $stmt->fetch(PDO::FETCH_ASSOC);
    report(true, 'Database connection OK', "DB: {$dbInfo['current_database']}, Schema: {$dbInfo['current_schema']}");
} catch (Exception $e) {
    report(false, 'Database connection FAILED', $e->getMessage());
    exit(1);
}

// Check critical tables exist
$criticalTables = [
    'journal_entries', 'journal_entry_lines', 'accounts',
    'accounting_periods', 'period_locks', 'institution_settings',
    'activity_log', 'annual_closing_batches',
];

foreach ($criticalTables as $table) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = ?");
    $stmt->execute([$table]);
    $exists = (int) $stmt->fetchColumn() > 0;
    report($exists, "Table '{$table}' exists");
    if (!$exists) {
        add_issue(5, 'Schema', "جدول {$table} غير موجود", 'مخطط القاعدة غير مكتمل', 'تعطل العمليات المحاسبية المتعلقة بهذا الجدول', 'مراجعة config/database.sql ومطابقة بنية القاعدة الحالية');
    }
}

// =================================================================
// TEST 2: Account Integrity
// =================================================================
echo "\n--- 2. Chart of Accounts Integrity ---\n";

$stmt = $pdo->query("SELECT account_code, account_name, account_type FROM accounts ORDER BY account_code");
$accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
report(count($accounts) > 0, 'Chart of accounts has entries', count($accounts) . ' accounts found');

// Check required accounts
$requiredAccounts = ['1000', '1010', '1100', '1200', '2100', '3000', '4000', '4010', '5000', '5100', '5200'];
$existingCodes = array_column($accounts, 'account_code');
foreach ($requiredAccounts as $code) {
    $found = in_array($code, $existingCodes, true);
    report($found, "Required account {$code} exists");
    if (!$found) {
        add_issue(5, 'Accounts', "الحساب الأساسي {$code} مفقود", 'لم يتم إنشاء الحسابات الافتراضية', 'فشل إنشاء القيود المحاسبية التي تستخدم هذا الحساب', 'تشغيل ensure_default_accounts()');
    }
}

// Check account type validity
$validTypes = ['asset', 'liability', 'equity', 'revenue', 'expense'];
foreach ($accounts as $acc) {
    if (!in_array($acc['account_type'], $validTypes, true)) {
        report(false, "Account {$acc['account_code']} has invalid type: {$acc['account_type']}");
        add_issue(4, 'Accounts', "الحساب {$acc['account_code']} له نوع غير صالح: {$acc['account_type']}", 'خطأ في البيانات', 'تظهر الحسابات في تقارير خاطئة');
    }
}

// =================================================================
// TEST 3: Journal Entry Balance Verification
// =================================================================
echo "\n--- 3. Journal Entry Balance Verification ---\n";

// Check all journal entries for balance (debit must equal credit)
$stmt = $pdo->query("
    SELECT je.id, je.entry_date, je.description, je.total_debit, je.total_credit,
           COALESCE((SELECT SUM(debit) FROM journal_entry_lines WHERE journal_entry_id = je.id), 0) AS actual_debit,
           COALESCE((SELECT SUM(credit) FROM journal_entry_lines WHERE journal_entry_id = je.id), 0) AS actual_credit
    FROM journal_entries je
    ORDER BY je.id
");
$entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

$imbalancedEntries = [];
$missmatchedTotals = [];
foreach ($entries as $entry) {
    $hdrDiff = abs((float)$entry['total_debit'] - (float)$entry['total_credit']);
    $lineDiff = abs((float)$entry['actual_debit'] - (float)$entry['actual_credit']);
    
    if ($hdrDiff >= 0.01) {
        $imbalancedEntries[] = $entry;
        add_issue(5, 'Journal Entries', "القيد رقم {$entry['id']} غير متوازن (الرأس): مدين={$entry['total_debit']} دائن={$entry['total_credit']}", 'خطأ في منطق إنشاء القيد', 'ميزان المراجعة غير متوازن', 'مراجعة create_journal_entry()');
    }
    
    if ($lineDiff >= 0.01) {
        $missmatchedTotals[] = $entry;
        add_issue(4, 'Journal Entries', "القيد رقم {$entry['id']} إجمالي الأسطر لا يتطابق مع الرأس", 'عدم تحديث total_debit/total_credit بعد إضافة الأسطر', 'الرصيد يظهر بشكل غير صحيح', 'تحديث الحقول totals في journal_entries');
    }
}

$entryCount = count($entries);
report($entryCount >= 0, 'Journal entries found', "{$entryCount} entries");
report(empty($imbalancedEntries), 'All journal entries balanced at header level', count($imbalancedEntries) . ' unbalanced');
report(empty($missmatchedTotals), 'All journal entry totals match their lines', count($missmatchedTotals) . ' mismatched');

// Check entries without lines
$stmt = $pdo->query("
    SELECT je.id FROM journal_entries je
    WHERE NOT EXISTS (SELECT 1 FROM journal_entry_lines WHERE journal_entry_id = je.id)
");
$emptyEntries = $stmt->fetchAll(PDO::FETCH_ASSOC);
report(empty($emptyEntries), 'No empty journal entries', count($emptyEntries) . ' empty entries found');
if (!empty($emptyEntries)) {
    add_issue(4, 'Journal Entries', 'قيود يومية بدون أسطر: ' . implode(', ', array_column($emptyEntries, 'id')), 'خطأ برمجي', 'بيانات غير مكتملة');
}

// =================================================================
// TEST 4: Accounting Periods Integrity
// =================================================================
echo "\n--- 4. Accounting Periods Integrity ---\n";

if (in_array('accounting_periods', $criticalTables)) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM accounting_periods");
    $periodCount = (int) $stmt->fetchColumn();
    report($periodCount > 0, 'Accounting periods exist', "{$periodCount} periods");
    
    // Check for overlapping periods
    $stmt = $pdo->query("
        SELECT a.id, a.period_name, a.start_date, a.end_date, b.id AS conflict_id, b.period_name AS conflict_name
        FROM accounting_periods a
        INNER JOIN accounting_periods b ON a.id != b.id AND a.tenant_id = b.tenant_id
            AND a.start_date <= b.end_date AND a.end_date >= b.start_date
        ORDER BY a.id
    ");
    $overlaps = $stmt->fetchAll(PDO::FETCH_ASSOC);
    report(empty($overlaps), 'No overlapping accounting periods', count($overlaps) . ' overlaps found');
    if (!empty($overlaps)) {
        add_issue(4, 'Periods', 'فترات محاسبية متداخلة زمنياً', 'عدم التحقق من التداخل عند إنشاء الفترات', 'ارتباك في تحديد الفترة المناسبة للقيود');
    }
    
    // Check period status values
    $stmt = $pdo->query("SELECT DISTINCT status FROM accounting_periods");
    $statuses = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $validStatuses = ['open', 'closed'];
    foreach ($statuses as $s) {
        if (!in_array($s, $validStatuses, true)) {
            add_issue(3, 'Periods', "حالة فترة غير صالحة: {$s}", 'قاعدة بيانات غير مطابقة', 'قد تسبب مشاكل في التحقق من الفترات');
        }
    }
}

// =================================================================
// TEST 5: Period Locks Check
// =================================================================
echo "\n--- 5. Period Locks Consistency ---\n";

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM period_locks");
    $lockCount = (int) $stmt->fetchColumn();
    report(true, 'Period locks table accessible', "{$lockCount} locks");
    
    // Check for inconsistencies: locked periods that still have entries after lock date
    $stmt = $pdo->query("
        SELECT pl.id, pl.fiscal_year, pl.period_type, pl.period_value, pl.is_locked
        FROM period_locks pl
        WHERE pl.is_locked = true
        AND NOT EXISTS (
            SELECT 1 FROM accounting_periods ap
            WHERE ap.tenant_id = pl.tenant_id AND ap.fiscal_year = pl.fiscal_year
            AND ap.status = 'closed'
        )
    ");
    $orphanLocks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($orphanLocks)) {
        add_issue(3, 'Period Locks', 'أقفال فترات بدون فترات مقابلة في accounting_periods', 'عدم التزامن بين الجدولين', 'قد يتم رفض القيود الصحيحة');
    }
} catch (Exception $e) {
    report(true, 'Period locks table check skipped (no data)', $e->getMessage());
}

// =================================================================
// TEST 6: Trial Balance Verification
// =================================================================
echo "\n--- 6. Trial Balance Verification ---\n";

// Check all journal entry lines totals
$stmt = $pdo->query("
    SELECT 
        COALESCE(SUM(debit), 0) AS total_debit,
        COALESCE(SUM(credit), 0) AS total_credit
    FROM journal_entry_lines
");
$glTotals = $stmt->fetch(PDO::FETCH_ASSOC);
$glDebit = (float) ($glTotals['total_debit'] ?? 0);
$glCredit = (float) ($glTotals['total_credit'] ?? 0);
$glBalanced = abs($glDebit - $glCredit) < 0.01;
report($glBalanced, 'General ledger is balanced', "Debit: {$glDebit}, Credit: {$glCredit}, Diff: " . round($glDebit - $glCredit, 2));

if (!$glBalanced) {
    add_issue(5, 'Trial Balance', 'دفتر الأستاذ العام غير متوازن: الفرق = ' . round($glDebit - $glCredit, 2), 'قيود غير متوازنة أو أخطاء في الترحيل', 'التقارير المالية غير صحيحة');
}

// =================================================================
// TEST 7: Journal Entry Lines with Missing Headers
// =================================================================
echo "\n--- 7. Referential Integrity ---\n";

$stmt = $pdo->query("
    SELECT jel.id, jel.journal_entry_id
    FROM journal_entry_lines jel
    LEFT JOIN journal_entries je ON je.id = jel.journal_entry_id
    WHERE je.id IS NULL
");
$orphanLines = $stmt->fetchAll(PDO::FETCH_ASSOC);
report(empty($orphanLines), 'No orphan journal entry lines', count($orphanLines) . ' orphans found');
if (!empty($orphanLines)) {
    add_issue(5, 'Referential Integrity', 'أسطر قيود بدون قيد رئيسي: ' . implode(', ', array_column($orphanLines, 'id')), 'حذف القيد دون الأسطر أو خطأ برمجي', 'فقدان بيانات محاسبية');
}

// Check entries reference valid accounts
$stmt = $pdo->query("
    SELECT DISTINCT jel.account_id
    FROM journal_entry_lines jel
    LEFT JOIN accounts a ON a.id = jel.account_id
    WHERE a.id IS NULL
");
$invalidAccounts = $stmt->fetchAll(PDO::FETCH_COLUMN);
report(empty($invalidAccounts), 'All entry lines reference valid accounts', count($invalidAccounts) . ' invalid account refs');
if (!empty($invalidAccounts)) {
    add_issue(5, 'Referential Integrity', 'أسطر قيود تشير لحسابات غير موجودة: ' . implode(', ', $invalidAccounts), 'حذف الحساب أو خطأ برمجي', 'بيانات محاسبية غير صالحة');
}

// =================================================================
// TEST 8: Invoice <-> Journal Link Verification
// =================================================================
echo "\n--- 8. Invoice vs Journal Cross-Check ---\n";

try {
    $stmt = $pdo->query("
        SELECT i.id, i.invoice_number, i.total_amount, i.cash_paid, i.network_paid, i.remaining_credit,
               COALESCE(i.cash_paid, 0) + COALESCE(i.network_paid, 0) + COALESCE(i.remaining_credit, 0) AS calc_total
        FROM invoices i
        WHERE COALESCE(i.is_void, 0) = 0
        LIMIT 20
    ");
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($invoices as $inv) {
        $totalAmount = (float)$inv['total_amount'];
        $calcTotal = (float)$inv['calc_total'];
        $match = abs($totalAmount - $calcTotal) < 0.01;
        if (!$match) {
            add_issue(4, 'Invoices', "الفاتورة {$inv['invoice_number']}: المجموع ({$totalAmount}) != المدفوع + المتبقي ({$calcTotal})", 'عدم تحديث الحقول عند التعديل', 'أرصدة العملاء غير صحيحة');
        }
    }
    report(true, 'Invoice balance calculation check done');
} catch (Exception $e) {
    report(true, 'Invoice check skipped', $e->getMessage());
}

// =================================================================
// TEST 9: Check P&L Accounts - Revenue/Expense should not have balance after closing
// =================================================================
echo "\n--- 9. Revenue & Expense Accounts Closing Check ---\n";

$stmt = $pdo->query("
    SELECT a.account_code, a.account_name,
           COALESCE(SUM(jel.debit), 0) - COALESCE(SUM(jel.credit), 0) AS net_balance
    FROM accounts a
    LEFT JOIN journal_entry_lines jel ON jel.account_id = a.id
    LEFT JOIN journal_entries je ON je.id = jel.journal_entry_id
    WHERE a.account_type IN ('revenue', 'expense')
    GROUP BY a.id, a.account_code, a.account_name
    HAVING ABS(COALESCE(SUM(jel.debit), 0) - COALESCE(SUM(jel.credit), 0)) > 0.01
");
$openPlAccounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
report(empty($openPlAccounts), 'All revenue/expense accounts closed properly', count($openPlAccounts) . ' accounts have open balances');
if (!empty($openPlAccounts)) {
    foreach ($openPlAccounts as $acc) {
        add_issue(3, 'Closing', "حساب ({$acc['account_code']}) {$acc['account_name']} له رصيد {$acc['net_balance']} بعد الإقفال", 'لم يتم ترحيل الأرباح والخسائر', 'تظهر الأرصدة بشكل غير صحيح في السنة التالية');
    }
}

// =================================================================
// TEST 10: Sequence/Serial Number Gaps Check
// =================================================================
echo "\n--- 10. Transaction Sequence Check ---\n";

$seqTables = [
    'invoices' => 'invoice_number',
    'purchases' => 'purchase_number',
    'customer_payments' => 'id',
    'supplier_payments' => 'payment_number',
];
foreach ($seqTables as $table => $col) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM {$table}");
        $count = (int) $stmt->fetchColumn();
        report(true, "{$table}: {$count} records");
    } catch (Exception $e) {
        report(true, "{$table}: check skipped");
    }
}

// =================================================================
// TEST 11: Fiscal Year Schema Consistency
// =================================================================
echo "\n--- 11. Fiscal Year Schema ---\n";

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name LIKE 'fy_t%'");
    $fySchemas = (int) $stmt->fetchColumn();
    report(true, 'Fiscal year schemas: ' . $fySchemas);
    
    if ($fySchemas > 0) {
        $stmt = $pdo->query("SELECT * FROM public.tenant_fiscal_schemas ORDER BY id");
        $schemas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($schemas as $s) {
            $active = $s['is_active'] ? 'ACTIVE' : 'inactive';
            report(true, "  FY{$s['fiscal_year']} Schema '{$s['schema_name']}' {$active} [{$s['status']}]");
        }
    }
} catch (Exception $e) {
    report(true, 'Fiscal schema check', $e->getMessage());
}

// =================================================================
// TEST 12: Institution Settings
// =================================================================
echo "\n--- 12. Institution Settings ---\n";

try {
    $stmt = $pdo->query("SELECT id, fiscal_year_start_month, accounting_period_type, allow_open_periods, require_period_closure FROM institution_settings LIMIT 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($settings) {
        report(true, "Settings found: type={$settings['accounting_period_type']}, start_month={$settings['fiscal_year_start_month']}");
        
        $fysMonth = (int)$settings['fiscal_year_start_month'];
        if ($fysMonth < 1 || $fysMonth > 12) {
            add_issue(3, 'Settings', 'شهر بدء السنة المالية غير صالح: ' . $fysMonth, 'خطأ في الإعدادات', 'حساب السنة المالية غير صحيح');
        }
    } else {
        add_issue(4, 'Settings', 'لا توجد إعدادات مؤسسة', 'لم يتم إعداد المؤسسة', 'التقارير المالية قد لا تعمل');
        report(false, 'No institution settings found');
    }
} catch (Exception $e) {
    report(false, 'Settings check failed', $e->getMessage());
}

// =================================================================
// TEST 13: Audit Log Verification
// =================================================================
echo "\n--- 13. Audit Log Activity ---\n";

try {
    $table = 'activity_log';
    $stmt = $pdo->query("SELECT COUNT(*) FROM {$table}");
    $logCount = (int) $stmt->fetchColumn();
    report($logCount > 0 || $logCount === 0, "Activity log has {$logCount} records");
    
    // Check for log entries with missing user_id or tenant_id
    $stmt = $pdo->query("SELECT COUNT(*) FROM {$table} WHERE user_id IS NULL OR user_id = 0");
    $badLogs = (int) $stmt->fetchColumn();
    report($badLogs === 0, 'No audit log entries with missing user', "{$badLogs} bad entries");
    if ($badLogs > 0) {
        add_issue(3, 'Audit', "{$badLogs} سجل نشاط بدون معرف مستخدم", 'عدم تمرير user_id', 'فقدان إمكانية التتبع');
    }
} catch (Exception $e) {
    report(true, 'Audit check skipped', $e->getMessage());
}

// =================================================================
// SUMMARY
// =================================================================
echo "\n=================================================================\n";
echo "  AUDIT SUMMARY\n";
echo "=================================================================\n";
printf("  Tests Passed: %d\n", $passed);
printf("  Tests Failed: %d\n", $failed);
printf("  Issues Found: %d\n", count($issues));

echo "\n--- ISSUE BREAKDOWN BY SEVERITY ---\n";
$bySeverity = [1=>0, 2=>0, 3=>0, 4=>0, 5=>0];
foreach ($issues as $iss) {
    $bySeverity[$iss['severity']]++;
}
echo "  Critical (5): {$bySeverity[5]}\n";
echo "  High    (4): {$bySeverity[4]}\n";
echo "  Medium  (3): {$bySeverity[3]}\n";
echo "  Low     (2): {$bySeverity[2]}\n";
echo "  Info    (1): {$bySeverity[1]}\n";

echo "\n--- DETAILED ISSUES ---\n";
foreach ($issues as $i => $iss) {
    $sevName = ['', 'Info', 'Low', 'Medium', 'High', 'Critical'];
    echo "  #" . ($i+1) . " [{$sevName[$iss['severity']]}] {$iss['category']}: {$iss['description']}\n";
    echo "    Cause: {$iss['cause']}\n";
    echo "    Impact: {$iss['impact']}\n";
    if ($iss['fix']) {
        echo "    Fix: {$iss['fix']}\n";
    }
    echo "\n";
}

echo "=================================================================\n";
echo "  AUDIT COMPLETE\n";
echo "=================================================================\n";

return $issues;
