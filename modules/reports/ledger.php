<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/report_print.php';

require_admin();

function ledger_reference_label(?string $type): string
{
    $type = trim((string) $type);
    $map = [
        'invoice' => 'فاتورة بيع',
        'expense' => 'مصروف',
        'customer_payment' => 'سداد عميل',
        'customer_payment_reverse' => 'عكس سداد عميل',
        'supplier_payment' => 'سداد مورد',
        'supplier_payment_reverse' => 'عكس سداد مورد',
        'purchase' => 'فاتورة شراء',
        'purchase_void' => 'إلغاء فاتورة شراء',
        'invoice_void' => 'إلغاء فاتورة بيع',
        'inventory_issue' => 'صرف مخزني',
        'employee_advance' => 'سلفة موظف',
        'employee_salary_payment' => 'صرف راتب',
        'cash_network_transfer' => 'توريد كاش للشبكة',
        'cash_network_transfer_reverse' => 'عكس توريد كاش للشبكة',
        'general_receipt_voucher' => 'سند قبض عام',
        'general_receipt_voucher_reverse' => 'عكس سند قبض عام',
        'general_payment_voucher' => 'سند صرف عام',
        'general_payment_voucher_reverse' => 'عكس سند صرف عام',
    ];

    return $map[$type] ?? ($type !== '' ? $type : '-');
}

$page_title = 'دفتر الأستاذ';
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$accountId = (int) ($_GET['account_id'] ?? 0);
$isPrintMode = is_report_print_mode();
$tenantId = current_tenant_id();

$accounts = [];
$selectedAccount = null;
$openingBalance = 0.0;
$totalDebit = 0.0;
$totalCredit = 0.0;
$closingBalance = 0.0;
$entries = [];

try {
    $accountsSql = "SELECT id, account_code, account_name, account_type FROM accounts WHERE COALESCE(is_active, 1) = 1";
    $accountsParams = [];
    if (table_has_tenant($pdo, 'accounts')) { $accountsSql .= " AND tenant_id = ?"; $accountsParams[] = $tenantId; }
    $accountsSql .= " ORDER BY account_code ASC";
    $accountsStmt = $pdo->prepare($accountsSql);
    $accountsStmt->execute($accountsParams);
    $accounts = $accountsStmt->fetchAll();

    if ($accountId > 0) {
        $accountSql = "SELECT * FROM accounts WHERE id = ?";
        $accountParams = [$accountId];
        if (table_has_tenant($pdo, 'accounts')) { $accountSql .= " AND tenant_id = ?"; $accountParams[] = $tenantId; }
        $accountSql .= " LIMIT 1";
        $accountStmt = $pdo->prepare($accountSql);
        $accountStmt->execute($accountParams);
        $selectedAccount = $accountStmt->fetch();

        if ($selectedAccount) {
            $openingSql = "SELECT COALESCE(SUM(jel.debit - jel.credit), 0) AS opening_balance FROM journal_entry_lines jel INNER JOIN journal_entries je ON je.id = jel.journal_entry_id WHERE jel.account_id = ? AND DATE(je.entry_date) < ?";
            $openingParams = [$accountId, $dateFrom];
            if (table_has_tenant($pdo, 'journal_entry_lines')) { $openingSql .= " AND jel.tenant_id = ?"; $openingParams[] = $tenantId; }
            if (table_has_tenant($pdo, 'journal_entries')) { $openingSql .= " AND je.tenant_id = ?"; $openingParams[] = $tenantId; }
            $openingStmt = $pdo->prepare($openingSql);
            $openingStmt->execute($openingParams);
            $openingBalance = (float) ($openingStmt->fetchColumn() ?: 0);

            $entriesSql = "SELECT je.id AS journal_entry_id, je.entry_date, je.reference_type, je.reference_id, je.description AS entry_description, jel.id AS line_id, jel.line_description, jel.debit, jel.credit FROM journal_entry_lines jel INNER JOIN journal_entries je ON je.id = jel.journal_entry_id WHERE jel.account_id = ? AND DATE(je.entry_date) BETWEEN ? AND ?";
            $entriesParams = [$accountId, $dateFrom, $dateTo];
            if (table_has_tenant($pdo, 'journal_entry_lines')) { $entriesSql .= " AND jel.tenant_id = ?"; $entriesParams[] = $tenantId; }
            if (table_has_tenant($pdo, 'journal_entries')) { $entriesSql .= " AND je.tenant_id = ?"; $entriesParams[] = $tenantId; }
            $entriesSql .= " ORDER BY je.entry_date ASC, je.id ASC, jel.id ASC";
            $entriesStmt = $pdo->prepare($entriesSql);
            $entriesStmt->execute($entriesParams);
            $entries = $entriesStmt->fetchAll();

            $runningBalance = $openingBalance;
            foreach ($entries as &$entry) {
                $entry['debit'] = (float) $entry['debit'];
                $entry['credit'] = (float) $entry['credit'];
                $totalDebit += $entry['debit'];
                $totalCredit += $entry['credit'];
                $runningBalance += $entry['debit'] - $entry['credit'];
                $entry['running_balance'] = $runningBalance;
            }
            unset($entry);

            $closingBalance = $openingBalance + $totalDebit - $totalCredit;
        }
    }
} catch (PDOException $e) {
    $error_message = $e->getMessage();
}

$printSubtitle = 'الفترة من ' . $dateFrom . ' إلى ' . $dateTo;
if ($selectedAccount) {
    $printSubtitle .= ' | الحساب: ' . ($selectedAccount['account_code'] ?? '') . ' - ' . ($selectedAccount['account_name'] ?? '');
}

if ($isPrintMode) {
    render_report_print_header($page_title, $printSubtitle, [
        'compact' => true,
        'page_margin' => '5mm',
        'show_toolbar' => false,
        'pdf_filename' => 'ledger-' . date('Ymd-His') . '.pdf',
    ]);
} else {
    include '../../includes/header.php';
}
?>
<?php if ($isPrintMode): ?>
<div class="report-pro">
    <section class="report-pro__hero">
        <div class="report-pro__hero-inner">
            <div class="report-pro__hero-main">
                <div class="report-pro__eyebrow">سجل حساب تفصيلي</div>
                <h2 class="report-pro__hero-title">دفتر الأستاذ</h2>
                <p class="report-pro__hero-copy">عرض منظم لحركة الحساب المختار مع الرصيد الافتتاحي وحركة المدين والدائن والرصيد الجاري لكل قيد خلال الفترة المحددة.</p>
            </div>
            <div class="report-pro__hero-side">
                <div class="report-pro__side-card"><div class="report-pro__side-label">الحساب</div><div class="report-pro__side-value" style="font-size:15px;"><?php echo htmlspecialchars($selectedAccount ? ($selectedAccount['account_code'] . ' - ' . $selectedAccount['account_name']) : 'لم يتم اختيار حساب'); ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">الفترة</div><div class="report-pro__side-value" style="font-size:16px;"><?php echo htmlspecialchars($dateFrom . ' - ' . $dateTo); ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">عدد الحركات</div><div class="report-pro__side-value"><?php echo count($entries); ?></div></div>
            </div>
        </div>
    </section>

    <?php if ($selectedAccount): ?>
        <section class="report-pro__stats">
            <div class="report-pro__stat"><div class="report-pro__stat-label">الرصيد الافتتاحي</div><div class="report-pro__stat-value <?php echo $openingBalance < 0 ? 'report-pro__stat-value--danger' : ''; ?>"><?php echo number_format($openingBalance, 2); ?> ر.س</div></div>
            <div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي المدين</div><div class="report-pro__stat-value"><?php echo number_format($totalDebit, 2); ?> ر.س</div></div>
            <div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي الدائن</div><div class="report-pro__stat-value report-pro__stat-value--danger"><?php echo number_format($totalCredit, 2); ?> ر.س</div></div>
            <div class="report-pro__stat"><div class="report-pro__stat-label">الرصيد الختامي</div><div class="report-pro__stat-value <?php echo $closingBalance < 0 ? 'report-pro__stat-value--danger' : ''; ?>"><?php echo number_format($closingBalance, 2); ?> ر.س</div></div>
        </section>

        <section class="report-pro__section">
            <div class="report-pro__section-head">
                <h3 class="report-pro__section-title">حركة الحساب</h3>
                <div class="report-pro__section-hint">الرصيد الجاري يتم تحديثه بعد كل حركة</div>
            </div>
            <div class="report-pro__table-wrap">
                <table class="report-pro__table">
                    <thead><tr><th>التاريخ</th><th>رقم القيد</th><th>المرجع</th><th>الوصف</th><th>مدين</th><th>دائن</th><th>الرصيد الجاري</th></tr></thead>
                    <tbody>
                        <tr>
                            <td colspan="6"><strong>الرصيد الافتتاحي قبل الفترة</strong></td>
                            <td><?php echo number_format($openingBalance, 2); ?> ر.س</td>
                        </tr>
                        <?php if ($entries): ?>
                            <?php foreach ($entries as $entry): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars((string) $entry['entry_date']); ?></td>
                                    <td>#<?php echo (int) $entry['journal_entry_id']; ?></td>
                                    <td><?php echo htmlspecialchars(ledger_reference_label((string) ($entry['reference_type'] ?? ''))); ?></td>
                                    <td><?php echo htmlspecialchars((string) (($entry['line_description'] ?: $entry['entry_description']) ?: '-')); ?></td>
                                    <td><?php echo number_format((float) $entry['debit'], 2); ?> ر.س</td>
                                    <td><?php echo number_format((float) $entry['credit'], 2); ?> ر.س</td>
                                    <td class="<?php echo (float) $entry['running_balance'] < 0 ? 'is-danger' : 'is-good'; ?>"><?php echo number_format((float) $entry['running_balance'], 2); ?> ر.س</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7">لا توجد حركة على هذا الحساب ضمن الفترة المحددة.</td></tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot><tr><th colspan="4">الإجماليات</th><td><?php echo number_format($totalDebit, 2); ?> ر.س</td><td><?php echo number_format($totalCredit, 2); ?> ر.س</td><td><?php echo number_format($closingBalance, 2); ?> ر.س</td></tr></tfoot>
                </table>
            </div>
        </section>
    <?php else: ?>
        <div class="report-pro__note">اختر حسابًا لعرض دفتر الأستاذ التفصيلي وطباعته بشكل احترافي.</div>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="container-fluid">
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">الحساب</label>
                    <select class="form-select" name="account_id" required>
                        <option value="0">اختر الحساب</option>
                        <?php foreach ($accounts as $account): ?>
                            <option value="<?php echo (int) $account['id']; ?>" <?php echo $accountId === (int) $account['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($account['account_code'] . ' - ' . $account['account_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">من</label>
                    <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">إلى</label>
                    <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>">
                </div>
                <div class="col-md-2 d-flex">
                    <button type="submit" class="btn btn-primary w-100">عرض</button>
                </div>
                <div class="col-md-2 d-flex">
                    <a class="btn btn-primary w-100 <?php echo $selectedAccount ? '' : 'disabled'; ?>" href="<?php echo htmlspecialchars('jasper_report.php?type=ledger&account_id=' . (int) $accountId . '&date_from=' . urlencode((string) $dateFrom) . '&date_to=' . urlencode((string) $dateTo)); ?>" target="_blank">طباعة</a>
                </div>
                <div class="col-md-2 d-flex">
                    <a class="btn btn-outline-secondary w-100 <?php echo $selectedAccount ? '' : 'disabled'; ?>" href="<?php echo htmlspecialchars(report_print_url()); ?>" target="_blank">طباعة تقليدي</a>
                </div>
            </form>
        </div>
    </div>

    <?php if ($selectedAccount): ?>
        <div class="row mb-4">
            <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="text-muted mb-2">الرصيد الافتتاحي</div><div class="h4 <?php echo $openingBalance >= 0 ? 'text-primary' : 'text-danger'; ?>"><?php echo number_format($openingBalance, 2); ?> ر.س</div></div></div></div>
            <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="text-muted mb-2">إجمالي المدين</div><div class="h4 text-success"><?php echo number_format($totalDebit, 2); ?> ر.س</div></div></div></div>
            <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="text-muted mb-2">إجمالي الدائن</div><div class="h4 text-danger"><?php echo number_format($totalCredit, 2); ?> ر.س</div></div></div></div>
            <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="text-muted mb-2">الرصيد الختامي</div><div class="h4 <?php echo $closingBalance >= 0 ? 'text-primary' : 'text-danger'; ?>"><?php echo number_format($closingBalance, 2); ?> ر.س</div></div></div></div>
        </div>

        <div class="card">
            <div class="card-header"><?php echo htmlspecialchars('حركة الحساب: ' . $selectedAccount['account_code'] . ' - ' . $selectedAccount['account_name']); ?></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead><tr><th>التاريخ</th><th>القيد</th><th>النوع</th><th>الوصف</th><th>مدين</th><th>دائن</th><th>الرصيد الجاري</th></tr></thead>
                        <tbody>
                            <tr class="table-light fw-bold"><td colspan="6">الرصيد الافتتاحي قبل الفترة</td><td><?php echo number_format($openingBalance, 2); ?> ر.س</td></tr>
                            <?php if ($entries): ?>
                                <?php foreach ($entries as $entry): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars((string) $entry['entry_date']); ?></td>
                                        <td>#<?php echo (int) $entry['journal_entry_id']; ?></td>
                                        <td><?php echo htmlspecialchars(ledger_reference_label((string) ($entry['reference_type'] ?? ''))); ?></td>
                                        <td><?php echo htmlspecialchars((string) (($entry['line_description'] ?: $entry['entry_description']) ?: '-')); ?></td>
                                        <td><?php echo number_format((float) $entry['debit'], 2); ?> ر.س</td>
                                        <td><?php echo number_format((float) $entry['credit'], 2); ?> ر.س</td>
                                        <td class="<?php echo (float) $entry['running_balance'] >= 0 ? 'text-primary' : 'text-danger'; ?>"><?php echo number_format((float) $entry['running_balance'], 2); ?> ر.س</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="text-center text-muted py-4">لا توجد حركة على هذا الحساب ضمن الفترة المحددة.</td></tr>
                            <?php endif; ?>
                            <tr class="table-light fw-bold"><td colspan="4">الإجماليات</td><td><?php echo number_format($totalDebit, 2); ?> ر.س</td><td><?php echo number_format($totalCredit, 2); ?> ر.س</td><td><?php echo number_format($closingBalance, 2); ?> ر.س</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="card"><div class="card-body text-center text-muted py-5">اختر حسابًا لعرض دفتر الأستاذ التفصيلي.</div></div>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php
if ($isPrintMode) {
    render_report_print_footer(true, ['compact' => true, 'show_toolbar' => false]);
} else {
    include '../../includes/footer.php';
}
?>
