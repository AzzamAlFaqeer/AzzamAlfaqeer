<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/report_print.php';

require_admin();

function journal_type_label(string $type): string
{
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

function looks_mojibake(string $text): bool
{
    $text = trim($text);
    if ($text === '') {
        return false;
    }

    if (str_contains($text, '???') || str_contains($text, '�')) {
        return true;
    }

    preg_match_all('/[طظ]/u', $text, $matches);
    return count($matches[0]) >= 3;
}

function extract_reference_suffix(array $entry): string
{
    $description = trim((string) ($entry['description'] ?? ''));
    if ($description !== '' && preg_match('/([A-Z]{2,}-\d{6}-\d+|\d+)$/', $description, $matches)) {
        return $matches[1];
    }

    return (string) ($entry['reference_id'] ?? '');
}

function journal_entry_description(array $entry): string
{
    $description = trim((string) ($entry['description'] ?? ''));
    if ($description !== '' && !looks_mojibake($description)) {
        return $description;
    }

    $suffix = extract_reference_suffix($entry);
    $type = (string) ($entry['reference_type'] ?? '');

    $fallbacks = [
        'inventory_issue' => 'إثبات صرف مخزني رقم ',
        'purchase' => 'إثبات مشتريات ',
        'invoice' => 'إثبات فاتورة ',
        'customer_payment' => 'تحصيل دفعة من الفاتورة ',
        'supplier_payment' => 'سداد دفعة للمورد عن شراء ',
        'expense' => 'إثبات مصروف ',
        'expense_reverse' => 'عكس مصروف رقم ',
        'customer_payment_reverse' => 'عكس سداد عميل عن الفاتورة ',
        'supplier_payment_reverse' => 'عكس سداد مورد عن الشراء ',
        'invoice_void' => 'إلغاء فاتورة مبيعات ',
        'purchase_void' => 'إلغاء فاتورة شراء ',
        'cash_network_transfer' => 'توريد كاش للشبكة ',
        'cash_network_transfer_reverse' => 'عكس توريد كاش للشبكة ',
        'employee_advance' => 'سلفة موظف ',
        'employee_salary_payment' => 'صرف راتب ',
        'general_receipt_voucher' => 'سند قبض عام ',
        'general_receipt_voucher_reverse' => 'عكس سند قبض عام ',
        'general_payment_voucher' => 'سند صرف عام ',
        'general_payment_voucher_reverse' => 'عكس سند صرف عام ',
    ];

    if (isset($fallbacks[$type])) {
        return trim($fallbacks[$type] . $suffix);
    }

    return $description !== '' ? $description : '-';
}

function journal_account_label(string $accountCode, string $accountName): string
{
    $systemAccounts = [
        '1000' => 'الصندوق',
        '1010' => 'البنك / الشبكة',
        '1100' => 'ذمم العملاء',
        '1200' => 'المخزون',
        '1300' => 'سلف الموظفين',
        '2100' => 'ذمم الموردين',
        '2200' => 'مستحقات الرواتب',
        '4000' => 'إيرادات الخدمات',
        '4010' => 'إيرادات المنتجات',
        '5000' => 'تكلفة المواد المستهلكة',
        '5100' => 'الرواتب والعمولات',
        '5200' => 'المصروفات التشغيلية',
    ];

    $resolvedName = looks_mojibake($accountName) ? ($systemAccounts[$accountCode] ?? $accountName) : $accountName;
    return $accountCode . ' - ' . $resolvedName;
}

function journal_line_description(array $entry, array $line): string
{
    $description = trim((string) ($line['line_description'] ?? ''));
    if ($description !== '' && !looks_mojibake($description)) {
        return $description;
    }

    $type = (string) ($entry['reference_type'] ?? '');
    $accountCode = (string) ($line['account_code'] ?? '');
    $isDebit = (float) ($line['debit'] ?? 0) > 0;

    $fallbacks = [
        'inventory_issue' => [
            '5000_debit' => 'إثبات تكلفة المواد المصروفة',
            '1200_credit' => 'إخراج مواد من المخزون',
        ],
        'cash_network_transfer' => [
            '1010_debit' => 'إثبات التوريد إلى حساب الشبكة',
            '1000_credit' => 'تخفيض رصيد الصندوق مقابل التوريد',
        ],
        'cash_network_transfer_reverse' => [
            '1000_debit' => 'عكس التوريد وإعادة المبلغ إلى الصندوق',
            '1010_credit' => 'عكس القيد من حساب الشبكة',
        ],
        'employee_advance' => [
            '1300_debit' => 'إثبات سلفة الموظف',
            '1000_credit' => 'صرف سلفة نقدية للموظف',
            '1010_credit' => 'صرف سلفة للموظف عبر الشبكة',
        ],
        'employee_salary_payment' => [
            '5100_debit' => 'إثبات تكلفة الرواتب والعمولات',
            '2200_credit' => 'إثبات مستحقات رواتب',
            '1000_credit' => 'سداد راتب نقدًا',
            '1010_credit' => 'سداد راتب عبر الشبكة',
        ],
        'expense' => [
            '5200_debit' => 'إثبات مصروف تشغيلي',
            '1000_credit' => 'سداد المصروف نقدًا',
            '1010_credit' => 'سداد المصروف عبر الشبكة',
        ],
        'invoice' => [
            '1000_debit' => 'تحصيل نقدي من الفاتورة',
            '1010_debit' => 'تحصيل عبر الشبكة من الفاتورة',
            '1100_debit' => 'إثبات ذمة على العميل',
            '4000_credit' => 'إيراد خدمات',
            '4010_credit' => 'إيراد منتجات',
        ],
        'purchase' => [
            '1200_debit' => 'إضافة مواد إلى المخزون',
            '1000_credit' => 'سداد شراء نقدًا',
            '1010_credit' => 'سداد شراء عبر الشبكة',
            '2100_credit' => 'إثبات ذمة للمورد',
        ],
        'general_receipt_voucher' => [
            '1000_debit' => 'استلام نقدية بموجب سند قبض عام',
            '1010_debit' => 'استلام عبر الشبكة بموجب سند قبض عام',
        ],
        'general_receipt_voucher_reverse' => [
            '1000_credit' => 'عكس مبلغ سند القبض من الصندوق',
            '1010_credit' => 'عكس مبلغ سند القبض من الشبكة',
        ],
        'general_payment_voucher' => [
            '1000_credit' => 'صرف نقدي بموجب سند صرف عام',
            '1010_credit' => 'صرف عبر الشبكة بموجب سند صرف عام',
        ],
        'general_payment_voucher_reverse' => [
            '1000_debit' => 'استرجاع مبلغ سند الصرف إلى الصندوق',
            '1010_debit' => 'استرجاع مبلغ سند الصرف إلى الشبكة',
        ],
    ];

    $key = $accountCode . '_' . ($isDebit ? 'debit' : 'credit');
    return $fallbacks[$type][$key] ?? ($description !== '' ? $description : '-');
}

$page_title = 'قيود اليومية';
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$referenceType = trim((string) ($_GET['reference_type'] ?? ''));
$search = trim((string) ($_GET['search'] ?? ''));
$isPrintMode = is_report_print_mode();
$tenantId = current_tenant_id();

$where = ['DATE(je.entry_date) BETWEEN ? AND ?'];
$params = [$dateFrom, $dateTo];
if (table_has_tenant($pdo, 'journal_entries')) { $where[] = 'je.tenant_id = ?'; $params[] = $tenantId; }
if ($referenceType !== '') {
    $where[] = 'je.reference_type = ?';
    $params[] = $referenceType;
}
if ($search !== '') {
    $where[] = '(je.description LIKE ? OR je.reference_type LIKE ? OR je.reference_id LIKE ?)';
    $searchLike = '%' . $search . '%';
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
}
$whereSql = implode(' AND ', $where);

try {
    $typesSql = "SELECT DISTINCT reference_type FROM journal_entries WHERE reference_type IS NOT NULL AND reference_type <> ''";
    $typesParams = [];
    if (table_has_tenant($pdo, 'journal_entries')) { $typesSql .= " AND tenant_id = ?"; $typesParams[] = $tenantId; }
    $typesSql .= " ORDER BY reference_type";
    $typesStmt = $pdo->prepare($typesSql);
    $typesStmt->execute($typesParams);
    $referenceTypes = $typesStmt->fetchAll(PDO::FETCH_COLUMN);

    $entriesStmt = $pdo->prepare("SELECT je.*, creator.full_name AS created_by_name, original.id AS original_entry_id, original.entry_date AS original_entry_date, original.reference_type AS original_reference_type, original.reference_id AS original_reference_id, original.description AS original_description, reversed.id AS reversed_entry_id, reversed.entry_date AS reversed_entry_date, reversed.reference_type AS reversed_reference_type, reversed.reference_id AS reversed_reference_id, reversed.description AS reversed_description FROM journal_entries je LEFT JOIN users creator ON creator.id = je.created_by LEFT JOIN journal_entries original ON original.id = je.reversal_of_entry_id LEFT JOIN journal_entries reversed ON reversed.reversal_of_entry_id = je.id WHERE {$whereSql} ORDER BY je.entry_date DESC, je.id DESC");
    $entriesStmt->execute($params);
    $entries = $entriesStmt->fetchAll();

    $linesSql = "SELECT jel.*, a.account_code, a.account_name FROM journal_entry_lines jel INNER JOIN accounts a ON a.id = jel.account_id WHERE jel.journal_entry_id = ?";
    if (table_has_tenant($pdo, 'journal_entry_lines')) { $linesSql .= " AND jel.tenant_id = ?"; }
    if (table_has_tenant($pdo, 'accounts')) { $linesSql .= " AND a.tenant_id = ?"; }
    $linesSql .= " ORDER BY jel.id ASC";
    $linesStmt = $pdo->prepare($linesSql);
    foreach ($entries as &$entry) {
        $lineParams = [(int) $entry['id']];
        if (table_has_tenant($pdo, 'journal_entry_lines')) { $lineParams[] = $tenantId; }
        if (table_has_tenant($pdo, 'accounts')) { $lineParams[] = $tenantId; }
        $linesStmt->execute($lineParams);
        $entry['lines'] = $linesStmt->fetchAll();
    }
    unset($entry);
} catch (PDOException $e) {
    $error_message = $e->getMessage();
    $referenceTypes = [];
    $entries = [];
}

$totalEntries = count($entries);
$totalDebitAll = 0.0;
$totalCreditAll = 0.0;
foreach ($entries as $entry) {
    $totalDebitAll += (float) ($entry['total_debit'] ?? 0);
    $totalCreditAll += (float) ($entry['total_credit'] ?? 0);
}

if ($isPrintMode) {
    $subtitle = 'الفترة من ' . $dateFrom . ' إلى ' . $dateTo;
    if ($referenceType !== '') {
        $subtitle .= ' | النوع: ' . journal_type_label($referenceType);
    }
    if ($search !== '') {
        $subtitle .= ' | بحث: ' . $search;
    }
    render_report_print_header($page_title, $subtitle, [
        'compact' => true,
        'page_margin' => '5mm',
        'show_toolbar' => false,
        'pdf_filename' => 'journal-' . date('Ymd-His') . '.pdf',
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
                <div class="report-pro__eyebrow">تقرير محاسبي تفصيلي</div>
                <h2 class="report-pro__hero-title">قيود اليومية</h2>
                <p class="report-pro__hero-copy">سجل منظم لجميع القيود خلال الفترة المحددة مع بيان نوع المرجع ووصف الحركة وتفاصيل الحسابات المدينة والدائنة.</p>
            </div>
            <div class="report-pro__hero-side">
                <div class="report-pro__side-card"><div class="report-pro__side-label">الفترة</div><div class="report-pro__side-value" style="font-size:16px;"><?php echo htmlspecialchars($dateFrom . ' - ' . $dateTo); ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">عدد القيود</div><div class="report-pro__side-value"><?php echo $totalEntries; ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">إجمالي الحركة</div><div class="report-pro__side-value" style="font-size:16px;"><?php echo number_format($totalDebitAll, 2); ?> ر.س</div></div>
            </div>
        </div>
    </section>

    <section class="report-pro__stats">
        <div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي القيود</div><div class="report-pro__stat-value"><?php echo $totalEntries; ?></div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي المدين</div><div class="report-pro__stat-value"><?php echo number_format($totalDebitAll, 2); ?> ر.س</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي الدائن</div><div class="report-pro__stat-value"><?php echo number_format($totalCreditAll, 2); ?> ر.س</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">فلتر النوع</div><div class="report-pro__stat-value" style="font-size:18px;"><?php echo htmlspecialchars($referenceType !== '' ? journal_type_label($referenceType) : 'كل القيود'); ?></div></div>
    </section>

    <?php if ($entries): ?>
        <?php foreach ($entries as $entry): ?>
            <section class="report-pro__section">
                <div class="report-pro__section-head">
                    <h3 class="report-pro__section-title">قيد رقم <?php echo (int) $entry['id']; ?></h3>
                    <div class="report-pro__section-hint"><?php echo htmlspecialchars((string) $entry['entry_date']); ?> | <?php echo htmlspecialchars(journal_type_label((string) ($entry['reference_type'] ?? ''))); ?> #<?php echo htmlspecialchars((string) ($entry['reference_id'] ?? '-')); ?></div>
                </div>
                <div class="report-pro__body">
                    <div class="report-pro__grid" style="margin-bottom:12px;">
                        <div class="report-pro__meta"><div class="report-pro__meta-label">وصف القيد</div><div class="report-pro__meta-value"><?php echo htmlspecialchars(journal_entry_description($entry)); ?></div></div>
                        <div class="report-pro__meta"><div class="report-pro__meta-label">أُنشئ بواسطة</div><div class="report-pro__meta-value"><?php echo htmlspecialchars((string) ($entry['created_by_name'] ?: '-')); ?></div></div>
                    </div>
                    <?php if (!empty($entry['reversal_of_entry_id'])): ?>
                        <div class="report-pro__note" style="margin-bottom:12px;">قيد عكسي مرتبط بالقيد الأصلي رقم <?php echo (int) $entry['original_entry_id']; ?> بتاريخ <?php echo htmlspecialchars((string) ($entry['original_entry_date'] ?: '-')); ?>.</div>
                    <?php elseif (!empty($entry['reversed_entry_id'])): ?>
                        <div class="report-pro__note" style="margin-bottom:12px;">تم إنشاء قيد عكسي لهذا القيد برقم <?php echo (int) $entry['reversed_entry_id']; ?> بتاريخ <?php echo htmlspecialchars((string) ($entry['reversed_entry_date'] ?: '-')); ?>.</div>
                    <?php endif; ?>
                </div>
                <div class="report-pro__table-wrap">
                    <table class="report-pro__table">
                        <thead><tr><th>الحساب</th><th>الوصف</th><th>مدين</th><th>دائن</th></tr></thead>
                        <tbody>
                            <?php foreach ($entry['lines'] as $line): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(journal_account_label((string) $line['account_code'], (string) $line['account_name'])); ?></td>
                                    <td><?php echo htmlspecialchars(journal_line_description($entry, $line)); ?></td>
                                    <td><?php echo number_format((float) $line['debit'], 2); ?> ر.س</td>
                                    <td><?php echo number_format((float) $line['credit'], 2); ?> ر.س</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot><tr><th colspan="2">إجمالي القيد</th><td><?php echo number_format((float) $entry['total_debit'], 2); ?> ر.س</td><td><?php echo number_format((float) $entry['total_credit'], 2); ?> ر.س</td></tr></tfoot>
                    </table>
                </div>
            </section>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="report-pro__note">لا توجد قيود ضمن هذا النطاق.</div>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="container-fluid">
    <div class="card mb-4"><div class="card-body"><form method="GET" class="row g-3 align-items-end"><div class="col-md-2"><label class="form-label">من</label><input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>"></div><div class="col-md-2"><label class="form-label">إلى</label><input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>"></div><div class="col-md-3"><label class="form-label">نوع المرجع</label><select class="form-select" name="reference_type"><option value="">كل الأنواع</option><?php foreach ($referenceTypes as $type): ?><option value="<?php echo htmlspecialchars($type); ?>" <?php echo $referenceType === $type ? 'selected' : ''; ?>><?php echo htmlspecialchars(journal_type_label((string) $type)); ?></option><?php endforeach; ?></select></div><div class="col-md-3"><label class="form-label">بحث</label><input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="وصف أو نوع أو رقم مرجع"></div><div class="col-md-1 d-flex"><button type="submit" class="btn btn-primary w-100">عرض</button></div><div class="col-md-1 d-flex"><a class="btn btn-primary w-100" href="<?php echo htmlspecialchars('jasper_report.php?type=journal&date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo)); ?>" target="_blank">طباعة</a></div><div class="col-md-1 d-flex"><a class="btn btn-outline-secondary w-100" href="<?php echo htmlspecialchars(report_print_url()); ?>" target="_blank">طباعة تقليدي</a></div></form></div></div>

    <div class="card"><div class="card-header">قيود اليومية</div><div class="card-body">
        <?php if ($entries): ?>
            <?php foreach ($entries as $entry): ?>
                <div class="card mb-4 border <?php echo !empty($entry['reversal_of_entry_id']) ? 'border-danger' : 'border-light'; ?>">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
                            <div>
                                <h5 class="mb-1">قيد رقم <?php echo (int) $entry['id']; ?></h5>
                                <div class="text-muted small"><?php echo htmlspecialchars((string) $entry['entry_date']); ?> | <?php echo htmlspecialchars(journal_type_label((string) ($entry['reference_type'] ?? ''))); ?> #<?php echo htmlspecialchars((string) ($entry['reference_id'] ?? '-')); ?></div>
                                <div><?php echo htmlspecialchars(journal_entry_description($entry)); ?></div>
                            </div>
                            <div class="text-start">
                                <div><strong>إجمالي مدين:</strong> <?php echo number_format((float) $entry['total_debit'], 2); ?> ر.س</div>
                                <div><strong>إجمالي دائن:</strong> <?php echo number_format((float) $entry['total_credit'], 2); ?> ر.س</div>
                                <div class="small text-muted">بواسطة: <?php echo htmlspecialchars((string) ($entry['created_by_name'] ?: '-')); ?></div>
                            </div>
                        </div>

                        <?php if (!empty($entry['reversal_of_entry_id'])): ?>
                            <div class="alert alert-danger py-2 mb-3"><strong>قيد عكسي:</strong> مرتبط بالقيد الأصلي رقم <?php echo (int) $entry['original_entry_id']; ?> بتاريخ <?php echo htmlspecialchars((string) ($entry['original_entry_date'] ?: '-')); ?></div>
                        <?php elseif (!empty($entry['reversed_entry_id'])): ?>
                            <div class="alert alert-warning py-2 mb-3"><strong>له قيد عكسي مرتبط:</strong> القيد رقم <?php echo (int) $entry['reversed_entry_id']; ?> بتاريخ <?php echo htmlspecialchars((string) ($entry['reversed_entry_date'] ?: '-')); ?></div>
                        <?php endif; ?>

                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0">
                                <thead><tr><th>الحساب</th><th>الوصف</th><th>مدين</th><th>دائن</th></tr></thead>
                                <tbody>
                                    <?php foreach ($entry['lines'] as $line): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars(journal_account_label((string) $line['account_code'], (string) $line['account_name'])); ?></td>
                                            <td><?php echo htmlspecialchars(journal_line_description($entry, $line)); ?></td>
                                            <td><?php echo number_format((float) $line['debit'], 2); ?> ر.س</td>
                                            <td><?php echo number_format((float) $line['credit'], 2); ?> ر.س</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center text-muted py-5">لا توجد قيود ضمن هذا النطاق.</div>
        <?php endif; ?>
    </div></div>
</div>
<?php endif; ?>
<?php
if ($isPrintMode) {
    render_report_print_footer(true, ['compact' => true, 'show_toolbar' => false]);
} else {
    include '../../includes/footer.php';
}
?>
