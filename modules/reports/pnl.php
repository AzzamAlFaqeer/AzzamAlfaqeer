<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';
require_once '../../includes/report_print.php';

require_permission('reports');

$page_title = 'الأرباح والخسائر';
$preset = $_GET['preset'] ?? 'month';
$date = $_GET['date'] ?? date('Y-m-d');
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$isPrintMode = is_report_print_mode();

switch ($preset) {
    case 'week':
        $startDate = date('Y-m-d', strtotime('monday this week', strtotime($date)));
        $endDate = date('Y-m-d', strtotime('sunday this week', strtotime($date)));
        break;
    case 'day':
        $startDate = $date;
        $endDate = $date;
        break;
    case 'custom':
        $startDate = $dateFrom;
        $endDate = $dateTo;
        break;
    default:
        $startDate = date('Y-m-01', strtotime($date));
        $endDate = date('Y-m-t', strtotime($date));
        break;
}

$tenantId = current_tenant_id();

$report = [
    'service_revenue' => 0,
    'product_revenue' => 0,
    'material_cost' => 0,
    'payroll_cost' => 0,
    'operating_expenses' => 0,
    'cash_collected' => 0,
    'network_collected' => 0,
    'credit_sales' => 0,
];

try {
    if (table_exists($pdo, 'journal_entries') && table_exists($pdo, 'journal_entry_lines') && table_exists($pdo, 'accounts')) {
        $sql = "SELECT a.account_code, COALESCE(SUM(jel.debit),0) AS total_debit, COALESCE(SUM(jel.credit),0) AS total_credit FROM journal_entry_lines jel INNER JOIN journal_entries je ON je.id=jel.journal_entry_id INNER JOIN accounts a ON a.id=jel.account_id WHERE DATE(je.entry_date) BETWEEN ? AND ?";
        $params = [$startDate, $endDate];
        if (table_has_tenant($pdo, 'journal_entries')) { $sql .= " AND je.tenant_id = ?"; $params[] = $tenantId; }
        if (table_has_tenant($pdo, 'journal_entry_lines')) { $sql .= " AND jel.tenant_id = ?"; $params[] = $tenantId; }
        if (table_has_tenant($pdo, 'accounts')) { $sql .= " AND a.tenant_id = ?"; $params[] = $tenantId; }
        $sql .= " GROUP BY a.account_code";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        foreach ($stmt->fetchAll() as $row) {
            $debit = (float) ($row['total_debit'] ?? 0);
            $credit = (float) ($row['total_credit'] ?? 0);
            switch ($row['account_code']) {
                // Revenue should be net credit (credit - debit) to account for reversals.
                case '4000': $report['service_revenue'] = $credit - $debit; break;
                case '4010': $report['product_revenue'] = $credit - $debit; break;
                // Expense should be net debit (debit - credit) to account for reversals.
                case '5000': $report['material_cost'] = $debit - $credit; break;
                case '5100': $report['payroll_cost'] = $debit - $credit; break;
                case '5200': $report['operating_expenses'] = $debit - $credit; break;
            }
        }
    }

    $collectionSql = "SELECT COALESCE(SUM(cash_paid),0) AS cash_invoices, COALESCE(SUM(network_paid),0) AS network_invoices, COALESCE(SUM(credit_amount),0) AS credit_sales FROM invoices WHERE COALESCE(is_void, 0) = 0 AND DATE(invoice_date) BETWEEN ? AND ?";
    $collectionParams = [$startDate, $endDate];
    if (table_has_tenant($pdo, 'invoices')) { $collectionSql .= " AND tenant_id = ?"; $collectionParams[] = $tenantId; }
    $collectionStmt = $pdo->prepare($collectionSql);
    $collectionStmt->execute($collectionParams);
    $collection = $collectionStmt->fetch();

    $extraSql = "SELECT COALESCE(SUM(CASE WHEN payment_method='cash' THEN amount ELSE 0 END),0) AS extra_cash, COALESCE(SUM(CASE WHEN payment_method='network' THEN amount ELSE 0 END),0) AS extra_network FROM customer_payments WHERE COALESCE(is_void, 0) = 0 AND DATE(payment_date) BETWEEN ? AND ?";
    $extraParams = [$startDate, $endDate];
    if (table_has_tenant($pdo, 'customer_payments')) { $extraSql .= " AND tenant_id = ?"; $extraParams[] = $tenantId; }
    $extraStmt = $pdo->prepare($extraSql);
    $extraStmt->execute($extraParams);
    $extra = $extraStmt->fetch();

    $report['cash_collected'] = (float) $collection['cash_invoices'] + (float) $extra['extra_cash'];
    $report['network_collected'] = (float) $collection['network_invoices'] + (float) $extra['extra_network'];
    $report['credit_sales'] = (float) $collection['credit_sales'];
} catch (PDOException $e) {
    $error_message = $e->getMessage();
}

$totalRevenue = $report['service_revenue'] + $report['product_revenue'];
$totalExpenses = $report['material_cost'] + $report['payroll_cost'] + $report['operating_expenses'];
$netProfit = $totalRevenue - $totalExpenses;

if ($isPrintMode) {
    render_report_print_header($page_title, 'الفترة المعروضة: ' . $startDate . ' إلى ' . $endDate, [
        'compact' => true,
        'page_margin' => '5mm',
        'show_toolbar' => false,
        'pdf_filename' => 'pnl-' . date('Ymd-His') . '.pdf',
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
                <div class="report-pro__eyebrow">تقرير مالي تحليلي</div>
                <h2 class="report-pro__hero-title">الأرباح والخسائر</h2>
                <p class="report-pro__hero-copy">ملخص منظم للإيرادات والمصروفات وصافي الربح أو الخسارة مع إبراز التحصيل والمبيعات الآجلة خلال الفترة المحددة.</p>
            </div>
            <div class="report-pro__hero-side">
                <div class="report-pro__side-card"><div class="report-pro__side-label">الفترة</div><div class="report-pro__side-value" style="font-size:16px;"><?php echo htmlspecialchars($startDate . ' - ' . $endDate); ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">إجمالي الإيرادات</div><div class="report-pro__side-value"><?php echo number_format((float) $totalRevenue, 2); ?> ر.س</div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">صافي النتيجة</div><div class="report-pro__side-value <?php echo $netProfit < 0 ? 'is-danger' : ''; ?>" style="font-size:16px;"><?php echo number_format((float) $netProfit, 2); ?> ر.س</div></div>
            </div>
        </div>
    </section>

    <section class="report-pro__stats">
        <div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي الإيرادات</div><div class="report-pro__stat-value"><?php echo number_format($totalRevenue,2); ?></div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي المصروفات</div><div class="report-pro__stat-value report-pro__stat-value--danger"><?php echo number_format($totalExpenses,2); ?></div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">صافي الربح / الخسارة</div><div class="report-pro__stat-value <?php echo $netProfit < 0 ? 'report-pro__stat-value--danger' : ''; ?>"><?php echo number_format($netProfit,2); ?></div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">المحصّل الفعلي</div><div class="report-pro__stat-value"><?php echo number_format($report['cash_collected'] + $report['network_collected'],2); ?></div></div>
    </section>

    <section class="report-pro__section">
        <div class="report-pro__section-head">
            <h3 class="report-pro__section-title">تفصيل الإيرادات والمصروفات</h3>
            <div class="report-pro__section-hint">عرض موجز بحسب الفئات الرئيسية</div>
        </div>
        <div class="report-pro__table-wrap">
            <table class="report-pro__table">
                <thead><tr><th>البند</th><th>القيمة</th><th>التصنيف</th></tr></thead>
                <tbody>
                    <tr><td>إيرادات الخدمات</td><td><?php echo number_format($report['service_revenue'],2); ?> ر.س</td><td>إيراد</td></tr>
                    <tr><td>إيرادات المنتجات</td><td><?php echo number_format($report['product_revenue'],2); ?> ر.س</td><td>إيراد</td></tr>
                    <tr><td>تكلفة المواد المستهلكة</td><td><?php echo number_format($report['material_cost'],2); ?> ر.س</td><td>مصروف</td></tr>
                    <tr><td>الرواتب والعمولات</td><td><?php echo number_format($report['payroll_cost'],2); ?> ر.س</td><td>مصروف</td></tr>
                    <tr><td>المصروفات التشغيلية</td><td><?php echo number_format($report['operating_expenses'],2); ?> ر.س</td><td>مصروف</td></tr>
                </tbody>
                <tfoot>
                    <tr><th>إجمالي الإيرادات</th><td><?php echo number_format($totalRevenue,2); ?> ر.س</td><td>إيراد</td></tr>
                    <tr><th>إجمالي المصروفات</th><td><?php echo number_format($totalExpenses,2); ?> ر.س</td><td>مصروف</td></tr>
                    <tr><th>صافي النتيجة</th><td class="<?php echo $netProfit < 0 ? 'is-danger' : 'is-good'; ?>"><?php echo number_format($netProfit,2); ?> ر.س</td><td><?php echo $netProfit >= 0 ? 'ربح' : 'خسارة'; ?></td></tr>
                </tfoot>
            </table>
        </div>
    </section>

    <section class="report-pro__section page-break-before">
        <div class="report-pro__section-head">
            <h3 class="report-pro__section-title">ملخص التحصيل والمبيعات الآجلة</h3>
            <div class="report-pro__section-hint">المقبوض نقدًا وشبكة والمبيعات الآجلة</div>
        </div>
        <div class="report-pro__table-wrap">
            <table class="report-pro__table">
                <thead><tr><th>البند</th><th>القيمة</th></tr></thead>
                <tbody>
                    <tr><td>الكاش المحصّل</td><td><?php echo number_format($report['cash_collected'],2); ?> ر.س</td></tr>
                    <tr><td>الشبكة المحصّلة</td><td><?php echo number_format($report['network_collected'],2); ?> ر.س</td></tr>
                    <tr><td>المبيعات الآجلة</td><td class="is-danger"><?php echo number_format($report['credit_sales'],2); ?> ر.س</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php else: ?>
<div class="container-fluid">
    <div class="card mb-4"><div class="card-body"><form method="GET" class="row g-3 align-items-end">
        <div class="col-md-2"><label class="form-label">النطاق</label><select class="form-select" name="preset"><option value="day" <?php echo $preset==='day'?'selected':''; ?>>يومي</option><option value="week" <?php echo $preset==='week'?'selected':''; ?>>أسبوعي</option><option value="month" <?php echo $preset==='month'?'selected':''; ?>>شهري</option><option value="custom" <?php echo $preset==='custom'?'selected':''; ?>>فترة مخصصة</option></select></div>
        <div class="col-md-2"><label class="form-label">تاريخ مرجعي</label><input type="date" class="form-control" name="date" value="<?php echo htmlspecialchars($date); ?>"></div>
        <div class="col-md-2"><label class="form-label">من</label><input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>"></div>
        <div class="col-md-2"><label class="form-label">إلى</label><input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>"></div>
        <div class="col-md-1"><button type="submit" class="btn btn-primary w-100">تحديث</button></div>
        <div class="col-md-12">
            <?php $engineBaseParams = 'preset=' . urlencode($preset) . '&date=' . urlencode($date) . '&date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo); ?>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-primary" href="<?php echo htmlspecialchars('pnl_pdf.php?style=stimulsoft&' . $engineBaseParams); ?>" target="_blank">Stimulsoft Style PDF</a>
                <a class="btn btn-outline-success" href="<?php echo htmlspecialchars('pnl_pdf.php?style=telerik&' . $engineBaseParams); ?>" target="_blank">Telerik Style PDF</a>
                <a class="btn btn-outline-warning" href="<?php echo htmlspecialchars('pnl_pdf.php?style=fastreport&' . $engineBaseParams); ?>" target="_blank">FastReport Style PDF</a>
                <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars('pnl_pdf.php?style=pentaho&' . $engineBaseParams); ?>" target="_blank">Pentaho Style PDF</a>
            </div>
        </div>
    </form></div></div>

    <div class="row mb-4">
        <div class="col-md-3 mb-3"><div class="card h-100 bg-success text-white"><div class="card-body text-center"><div class="h3"><?php echo number_format($totalRevenue,2); ?></div><small>إجمالي الإيرادات</small></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100 bg-danger text-white"><div class="card-body text-center"><div class="h3"><?php echo number_format($totalExpenses,2); ?></div><small>إجمالي المصروفات</small></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100 <?php echo $netProfit >= 0 ? 'bg-primary text-white' : 'bg-warning text-dark'; ?>"><div class="card-body text-center"><div class="h3"><?php echo number_format($netProfit,2); ?></div><small>صافي الربح / الخسارة</small></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100 bg-info text-white"><div class="card-body text-center"><div class="h3"><?php echo number_format($report['cash_collected'] + $report['network_collected'],2); ?></div><small>المحصّل الفعلي</small></div></div></div>
    </div>

    <div class="row">
        <div class="col-lg-6 mb-4"><div class="card h-100"><div class="card-header">الإيرادات</div><div class="card-body">
            <table class="table"><tr><th>إيرادات الخدمات</th><td class="text-end"><?php echo number_format($report['service_revenue'],2); ?> ر.س</td></tr><tr><th>إيرادات المنتجات</th><td class="text-end"><?php echo number_format($report['product_revenue'],2); ?> ر.س</td></tr><tr class="fw-bold"><th>الإجمالي</th><td class="text-end"><?php echo number_format($totalRevenue,2); ?> ر.س</td></tr></table>
        </div></div></div>
        <div class="col-lg-6 mb-4"><div class="card h-100"><div class="card-header">المصروفات</div><div class="card-body">
            <table class="table"><tr><th>تكلفة المواد المستهلكة</th><td class="text-end"><?php echo number_format($report['material_cost'],2); ?> ر.س</td></tr><tr><th>الرواتب والعمولات</th><td class="text-end"><?php echo number_format($report['payroll_cost'],2); ?> ر.س</td></tr><tr><th>المصروفات التشغيلية</th><td class="text-end"><?php echo number_format($report['operating_expenses'],2); ?> ر.س</td></tr><tr class="fw-bold"><th>الإجمالي</th><td class="text-end"><?php echo number_format($totalExpenses,2); ?> ر.س</td></tr></table>
        </div></div></div>
    </div>

    <div class="card"><div class="card-header">ملخص التحصيل والمبيعات الآجلة</div><div class="card-body"><div class="row">
        <div class="col-md-4"><div class="mini-metric"><span>الكاش المحصّل</span><strong><?php echo number_format($report['cash_collected'],2); ?> ر.س</strong></div></div>
        <div class="col-md-4"><div class="mini-metric"><span>الشبكة المحصّلة</span><strong><?php echo number_format($report['network_collected'],2); ?> ر.س</strong></div></div>
        <div class="col-md-4"><div class="mini-metric"><span>المبيعات الآجلة</span><strong><?php echo number_format($report['credit_sales'],2); ?> ر.س</strong></div></div>
    </div></div></div>
</div>
<?php endif; ?>
<?php
if ($isPrintMode) {
    render_report_print_footer(true, ['compact' => true, 'show_toolbar' => false]);
} else {
    include '../../includes/footer.php';
}
?>
