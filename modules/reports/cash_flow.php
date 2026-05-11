<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/report_print.php';

require_permission('reports');

$tenantId = current_tenant_id();
$page_title = 'قائمة التدفقات النقدية';
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$isPrintMode = is_report_print_mode();

function cash_flow_type_label(string $type): string
{
    $map = [
        'invoice' => 'مقبوضات الفواتير',
        'customer_payment' => 'تحصيل ذمم العملاء',
        'customer_payment_reverse' => 'عكس تحصيل العملاء',
        'purchase' => 'مدفوعات المشتريات',
        'purchase_void' => 'عكس مدفوعات المشتريات',
        'supplier_payment' => 'مدفوعات الموردين',
        'supplier_payment_reverse' => 'استرجاع من الموردين',
        'expense' => 'مدفوعات المصروفات',
        'expense_reverse' => 'استرداد مصروفات',
        'employee_advance' => 'سلف الموظفين',
        'employee_salary_payment' => 'صرف الرواتب',
        'general_receipt_voucher' => 'سندات قبض عامة',
        'general_receipt_voucher_reverse' => 'عكس سندات القبض العامة',
        'general_payment_voucher' => 'سندات صرف عامة',
        'general_payment_voucher_reverse' => 'عكس سندات الصرف العامة',
        'invoice_void' => 'إلغاء فاتورة بيع',
    ];

    return $map[$type] ?? ($type !== '' ? $type : 'غير مصنف');
}

function cash_flow_balance_until(PDO $pdo, string $date, bool $inclusive = true, int $tenantId = 1): float
{
    $operator = $inclusive ? '<=' : '<';
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(jel.debit - jel.credit), 0)
        FROM journal_entry_lines jel
        INNER JOIN journal_entries je ON je.id = jel.journal_entry_id
        INNER JOIN accounts a ON a.id = jel.account_id
        WHERE a.account_code IN ('1000', '1010')
          AND DATE(je.entry_date) {$operator} ?
          AND a.tenant_id = ?
    ");
    $stmt->execute([$date, $tenantId]);
    return (float) $stmt->fetchColumn();
}

$inflows = [];
$outflows = [];
$transfers = [];
$totals = [
    'opening_balance' => 0.0,
    'total_inflows' => 0.0,
    'total_outflows' => 0.0,
    'net_cash_flow' => 0.0,
    'closing_balance' => 0.0,
];

try {
    $totals['opening_balance'] = cash_flow_balance_until($pdo, $dateFrom, false, $tenantId);
    $totals['closing_balance'] = cash_flow_balance_until($pdo, $dateTo, true, $tenantId);

    $stmt = $pdo->prepare("
        SELECT
            je.reference_type,
            COALESCE(SUM(CASE WHEN jel.debit > 0 THEN jel.debit ELSE 0 END), 0) AS inflow_amount,
            COALESCE(SUM(CASE WHEN jel.credit > 0 THEN jel.credit ELSE 0 END), 0) AS outflow_amount
        FROM journal_entry_lines jel
        INNER JOIN journal_entries je ON je.id = jel.journal_entry_id
        INNER JOIN accounts a ON a.id = jel.account_id
        WHERE a.account_code IN ('1000', '1010')
          AND DATE(je.entry_date) BETWEEN ? AND ?
          AND a.tenant_id = ?
        GROUP BY je.reference_type
        ORDER BY je.reference_type ASC
    ");
    $stmt->execute([$dateFrom, $dateTo, $tenantId]);

    $internalTransferTypes = ['cash_network_transfer', 'cash_network_transfer_reverse'];

    foreach ($stmt->fetchAll() as $row) {
        $type = (string) ($row['reference_type'] ?? '');
        $entry = [
            'reference_type' => $type,
            'label' => cash_flow_type_label($type),
            'inflow' => (float) $row['inflow_amount'],
            'outflow' => (float) $row['outflow_amount'],
            'net' => (float) $row['inflow_amount'] - (float) $row['outflow_amount'],
        ];

        if (in_array($type, $internalTransferTypes, true)) {
            $transfers[] = $entry;
            continue;
        }

        if ($entry['inflow'] > 0) {
            $inflows[] = $entry;
            $totals['total_inflows'] += $entry['inflow'];
        }

        if ($entry['outflow'] > 0) {
            $outflows[] = $entry;
            $totals['total_outflows'] += $entry['outflow'];
        }
    }

    $totals['net_cash_flow'] = $totals['total_inflows'] - $totals['total_outflows'];
} catch (PDOException $e) {
    $error_message = $e->getMessage();
}

$printSubtitle = 'الفترة من ' . $dateFrom . ' إلى ' . $dateTo;

if ($isPrintMode) {
    render_report_print_header($page_title, $printSubtitle, [
        'compact' => true,
        'page_margin' => '5mm',
        'show_toolbar' => false,
        'pdf_filename' => 'cash-flow-' . date('Ymd-His') . '.pdf',
    ]);
} else {
    include '../../includes/header.php';
}
?>
<?php if ($isPrintMode): ?>
<div class="report-pro">
    <section class="report-pro__hero"><div class="report-pro__hero-inner"><div class="report-pro__hero-main"><div class="report-pro__eyebrow">حركة النقدية</div><h2 class="report-pro__hero-title">قائمة التدفقات النقدية</h2><p class="report-pro__hero-copy">تقرير مطبوع يوضح التدفقات الداخلة والخارجة وصافي الحركة خلال الفترة، مع استبعاد التحويلات الداخلية من صافي الأثر التشغيلي.</p></div><div class="report-pro__hero-side"><div class="report-pro__side-card"><div class="report-pro__side-label">الفترة</div><div class="report-pro__side-value" style="font-size:16px;"><?php echo htmlspecialchars($dateFrom . ' - ' . $dateTo); ?></div></div><div class="report-pro__side-card"><div class="report-pro__side-label">صافي التدفق</div><div class="report-pro__side-value <?php echo $totals['net_cash_flow'] < 0 ? 'is-danger' : 'is-good'; ?>" style="font-size:16px;"><?php echo number_format($totals['net_cash_flow'], 2); ?> ر.س</div></div><div class="report-pro__side-card"><div class="report-pro__side-label">الرصيد الختامي</div><div class="report-pro__side-value" style="font-size:16px;"><?php echo number_format($totals['closing_balance'], 2); ?> ر.س</div></div></div></div></section>
    <section class="report-pro__stats"><div class="report-pro__stat"><div class="report-pro__stat-label">الرصيد الافتتاحي</div><div class="report-pro__stat-value"><?php echo number_format($totals['opening_balance'], 2); ?> ر.س</div></div><div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي التدفقات الداخلة</div><div class="report-pro__stat-value"><?php echo number_format($totals['total_inflows'], 2); ?> ر.س</div></div><div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي التدفقات الخارجة</div><div class="report-pro__stat-value report-pro__stat-value--danger"><?php echo number_format($totals['total_outflows'], 2); ?> ر.س</div></div><div class="report-pro__stat"><div class="report-pro__stat-label">الرصيد الختامي</div><div class="report-pro__stat-value"><?php echo number_format($totals['closing_balance'], 2); ?> ر.س</div></div></section>
    <section class="report-pro__section"><div class="report-pro__section-head"><h3 class="report-pro__section-title">التدفقات النقدية الداخلة</h3><div class="report-pro__section-hint">المقبوضات خلال الفترة</div></div><div class="report-pro__table-wrap"><?php if ($inflows): ?><table class="report-pro__table"><thead><tr><th>البند</th><th>التدفق الداخل</th></tr></thead><tbody><?php foreach ($inflows as $row): ?><tr><td><?php echo htmlspecialchars($row['label']); ?></td><td><?php echo number_format((float) $row['inflow'], 2); ?> ر.س</td></tr><?php endforeach; ?></tbody><tfoot><tr><th>الإجمالي</th><td><?php echo number_format($totals['total_inflows'], 2); ?> ر.س</td></tr></tfoot></table><?php else: ?><div class="report-pro__note">لا توجد تدفقات داخلة خلال هذه الفترة.</div><?php endif; ?></div></section>
    <section class="report-pro__section"><div class="report-pro__section-head"><h3 class="report-pro__section-title">التدفقات النقدية الخارجة</h3><div class="report-pro__section-hint">المدفوعات خلال الفترة</div></div><div class="report-pro__table-wrap"><?php if ($outflows): ?><table class="report-pro__table"><thead><tr><th>البند</th><th>التدفق الخارج</th></tr></thead><tbody><?php foreach ($outflows as $row): ?><tr><td><?php echo htmlspecialchars($row['label']); ?></td><td><?php echo number_format((float) $row['outflow'], 2); ?> ر.س</td></tr><?php endforeach; ?></tbody><tfoot><tr><th>الإجمالي</th><td><?php echo number_format($totals['total_outflows'], 2); ?> ر.س</td></tr></tfoot></table><?php else: ?><div class="report-pro__note">لا توجد تدفقات خارجة خلال هذه الفترة.</div><?php endif; ?></div></section>
    <section class="report-pro__section"><div class="report-pro__section-head"><h3 class="report-pro__section-title">التحويلات الداخلية المستبعدة من الصافي</h3><div class="report-pro__section-hint">حركات بين الصندوق والشبكة لا تغير صافي النقدية</div></div><div class="report-pro__table-wrap"><?php if ($transfers): ?><table class="report-pro__table"><thead><tr><th>البند</th><th>داخل</th><th>خارج</th><th>الأثر الصافي</th></tr></thead><tbody><?php foreach ($transfers as $row): ?><tr><td><?php echo htmlspecialchars($row['label']); ?></td><td><?php echo number_format((float) $row['inflow'], 2); ?> ر.س</td><td><?php echo number_format((float) $row['outflow'], 2); ?> ر.س</td><td><?php echo number_format((float) $row['net'], 2); ?> ر.س</td></tr><?php endforeach; ?></tbody></table><?php else: ?><div class="report-pro__note">لا توجد تحويلات داخلية خلال هذه الفترة.</div><?php endif; ?></div></section>
</div>
<?php else: ?>
<div class="container-fluid"><div class="card mb-4"><div class="card-body"><form method="GET" class="row g-3 align-items-end"><div class="col-md-3"><label class="form-label">من</label><input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>"></div><div class="col-md-3"><label class="form-label">إلى</label><input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>"></div><div class="col-md-1"><button type="submit" class="btn btn-primary w-100">عرض</button></div><div class="col-md-2"><a class="btn btn-primary w-100" href="<?php echo htmlspecialchars('jasper_report.php?type=cash_flow&date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo)); ?>" target="_blank">طباعة</a></div><div class="col-md-2"><a class="btn btn-outline-secondary w-100" href="<?php echo htmlspecialchars(report_print_url()); ?>" target="_blank">طباعة تقليدي</a></div><div class="col-md-2"><a class="btn btn-outline-secondary w-100" href="daily.php?date_from=<?php echo htmlspecialchars($dateFrom); ?>&date_to=<?php echo htmlspecialchars($dateTo); ?>&preset=custom">الإيرادات</a></div></form></div></div>
    <div class="row g-3 mb-4"><div class="col-lg-3 col-md-6"><div class="card h-100 border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted mb-2">الرصيد الافتتاحي</div><div class="fs-4 fw-bold text-primary"><?php echo number_format($totals['opening_balance'], 2); ?> ر.س</div></div></div></div><div class="col-lg-3 col-md-6"><div class="card h-100 border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted mb-2">إجمالي التدفقات الداخلة</div><div class="fs-4 fw-bold text-success"><?php echo number_format($totals['total_inflows'], 2); ?> ر.س</div></div></div></div><div class="col-lg-3 col-md-6"><div class="card h-100 border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted mb-2">إجمالي التدفقات الخارجة</div><div class="fs-4 fw-bold text-danger"><?php echo number_format($totals['total_outflows'], 2); ?> ر.س</div></div></div></div><div class="col-lg-3 col-md-6"><div class="card h-100 border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted mb-2">الرصيد الختامي</div><div class="fs-4 fw-bold <?php echo $totals['closing_balance'] >= 0 ? 'text-dark' : 'text-danger'; ?>"><?php echo number_format($totals['closing_balance'], 2); ?> ر.س</div></div></div></div></div>
    <div class="row g-4"><div class="col-xl-6"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>التدفقات النقدية الداخلة</strong><span class="text-success fw-bold"><?php echo number_format($totals['total_inflows'], 2); ?> ر.س</span></div><div class="card-body"><?php if ($inflows): ?><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>البند</th><th>التدفق الداخل</th></tr></thead><tbody><?php foreach ($inflows as $row): ?><tr><td><?php echo htmlspecialchars($row['label']); ?></td><td class="text-success fw-bold"><?php echo number_format((float) $row['inflow'], 2); ?> ر.س</td></tr><?php endforeach; ?><tr class="table-light fw-bold"><td>إجمالي التدفقات الداخلة</td><td><?php echo number_format($totals['total_inflows'], 2); ?> ر.س</td></tr></tbody></table></div><?php else: ?><div class="text-muted">لا توجد تدفقات داخلة خلال هذه الفترة.</div><?php endif; ?></div></div></div><div class="col-xl-6"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>التدفقات النقدية الخارجة</strong><span class="text-danger fw-bold"><?php echo number_format($totals['total_outflows'], 2); ?> ر.س</span></div><div class="card-body"><?php if ($outflows): ?><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>البند</th><th>التدفق الخارج</th></tr></thead><tbody><?php foreach ($outflows as $row): ?><tr><td><?php echo htmlspecialchars($row['label']); ?></td><td class="text-danger fw-bold"><?php echo number_format((float) $row['outflow'], 2); ?> ر.س</td></tr><?php endforeach; ?><tr class="table-light fw-bold"><td>إجمالي التدفقات الخارجة</td><td><?php echo number_format($totals['total_outflows'], 2); ?> ر.س</td></tr></tbody></table></div><?php else: ?><div class="text-muted">لا توجد تدفقات خارجة خلال هذه الفترة.</div><?php endif; ?></div></div></div></div>
    <div class="row g-4 mt-1"><div class="col-xl-6"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white"><strong>ملخص الحركة النقدية</strong></div><div class="card-body"><table class="table align-middle mb-0"><tr><th>الرصيد الافتتاحي</th><td class="text-end"><?php echo number_format($totals['opening_balance'], 2); ?> ر.س</td></tr><tr><th>صافي التدفق خلال الفترة</th><td class="text-end <?php echo $totals['net_cash_flow'] >= 0 ? 'text-success' : 'text-danger'; ?>"><?php echo number_format($totals['net_cash_flow'], 2); ?> ر.س</td></tr><tr class="fw-bold table-light"><th>الرصيد الختامي</th><td class="text-end"><?php echo number_format($totals['closing_balance'], 2); ?> ر.س</td></tr></table></div></div></div><div class="col-xl-6"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white"><strong>التحويلات الداخلية المستبعدة من الصافي</strong></div><div class="card-body"><?php if ($transfers): ?><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>البند</th><th>داخل</th><th>خارج</th><th>الأثر الصافي</th></tr></thead><tbody><?php foreach ($transfers as $row): ?><tr><td><?php echo htmlspecialchars($row['label']); ?></td><td class="text-success"><?php echo number_format((float) $row['inflow'], 2); ?> ر.س</td><td class="text-danger"><?php echo number_format((float) $row['outflow'], 2); ?> ر.س</td><td><?php echo number_format((float) $row['net'], 2); ?> ر.س</td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="text-muted">لا توجد تحويلات داخلية خلال هذه الفترة.</div><?php endif; ?></div></div></div></div></div>
<?php endif; ?>
<?php
if ($isPrintMode) {
    render_report_print_footer(true, ['compact' => true, 'show_toolbar' => false]);
} else {
    include '../../includes/footer.php';
}
?>
