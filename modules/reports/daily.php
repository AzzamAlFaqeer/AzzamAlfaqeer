<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';
require_once '../../includes/report_print.php';

require_permission('reports');

$page_title = 'تقرير الإيرادات';
$preset = $_GET['preset'] ?? 'day';
$date = $_GET['date'] ?? date('Y-m-d');
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$isPrintMode = is_report_print_mode();
if ($isPrintMode && !isset($_GET['pdf'])) {
    $_GET['pdf'] = '1';
}

switch ($preset) {
    case 'week':
        $startDate = date('Y-m-d', strtotime('monday this week', strtotime($date)));
        $endDate = date('Y-m-d', strtotime('sunday this week', strtotime($date)));
        break;
    case 'month':
        $startDate = date('Y-m-01', strtotime($date));
        $endDate = date('Y-m-t', strtotime($date));
        break;
    case 'custom':
        $startDate = $dateFrom;
        $endDate = $dateTo;
        break;
    default:
        $startDate = $date;
        $endDate = $date;
        break;
}

$tenantId = current_tenant_id();

try {
    $statsSql = "SELECT COUNT(*) AS total_invoices, COALESCE(SUM(total_amount),0) AS total_revenue, COALESCE(SUM(cash_paid),0) AS total_cash, COALESCE(SUM(network_paid),0) AS total_network, COALESCE(SUM(remaining_credit),0) AS total_credit FROM invoices WHERE COALESCE(is_void, 0) = 0 AND DATE(invoice_date) BETWEEN ? AND ?";
    $statsParams = [$startDate, $endDate];
    if (table_has_tenant($pdo, 'invoices')) { $statsSql .= " AND tenant_id = ?"; $statsParams[] = $tenantId; }
    $statsStmt = $pdo->prepare($statsSql);
    $statsStmt->execute($statsParams);
    $invoiceStats = $statsStmt->fetch();

    $paymentSql = "SELECT COALESCE(SUM(CASE WHEN payment_method='cash' THEN amount ELSE 0 END),0) AS extra_cash_collections, COALESCE(SUM(CASE WHEN payment_method='network' THEN amount ELSE 0 END),0) AS extra_network_collections FROM customer_payments WHERE COALESCE(is_void, 0) = 0 AND DATE(payment_date) BETWEEN ? AND ?";
    $paymentParams = [$startDate, $endDate];
    if (table_has_tenant($pdo, 'customer_payments')) { $paymentSql .= " AND tenant_id = ?"; $paymentParams[] = $tenantId; }
    $paymentStmt = $pdo->prepare($paymentSql);
    $paymentStmt->execute($paymentParams);
    $paymentStats = $paymentStmt->fetch();

    $expensesSql = "SELECT COALESCE(SUM(amount),0) AS total_expenses, COALESCE(SUM(CASE WHEN payment_method='cash' THEN amount ELSE 0 END),0) AS cash_expenses, COALESCE(SUM(CASE WHEN payment_method='network' THEN amount ELSE 0 END),0) AS network_expenses FROM expenses WHERE COALESCE(is_void, 0) = 0 AND expense_date BETWEEN ? AND ?";
    $expensesParams = [$startDate, $endDate];
    if (table_has_tenant($pdo, 'expenses')) { $expensesSql .= " AND tenant_id = ?"; $expensesParams[] = $tenantId; }
    $expensesStmt = $pdo->prepare($expensesSql);
    $expensesStmt->execute($expensesParams);
    $expenseStats = $expensesStmt->fetch();

    $commissionStats = ['total_commissions' => 0];
    if (table_exists($pdo, 'employee_commissions')) {
        $commissionSql = "SELECT COALESCE(SUM(amount),0) AS total_commissions FROM employee_commissions WHERE COALESCE(is_void, 0) = 0 AND commission_date BETWEEN ? AND ?";
        $commissionParams = [$startDate, $endDate];
        if (table_has_tenant($pdo, 'employee_commissions')) { $commissionSql .= " AND tenant_id = ?"; $commissionParams[] = $tenantId; }
        $commissionStmt = $pdo->prepare($commissionSql);
        $commissionStmt->execute($commissionParams);
        $commissionStats = $commissionStmt->fetch();
    }

    $detailsSql = "SELECT i.invoice_number, i.invoice_date, i.total_amount, i.cash_paid, i.network_paid, i.remaining_credit, c.name AS customer_name, cc.plate_number FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id LEFT JOIN customer_cars cc ON cc.id=i.customer_car_id WHERE DATE(i.invoice_date) BETWEEN ? AND ?";
    $detailsParams = [$startDate, $endDate];
    if (table_has_tenant($pdo, 'invoices')) { $detailsSql .= " AND i.tenant_id = ?"; $detailsParams[] = $tenantId; }
    $detailsSql .= " ORDER BY i.invoice_date DESC";
    $detailsStmt = $pdo->prepare($detailsSql);
    $detailsStmt->execute($detailsParams);
    $invoices = $detailsStmt->fetchAll();

    $netCollected = (float) $invoiceStats['total_cash'] + (float) $invoiceStats['total_network'] + (float) $paymentStats['extra_cash_collections'] + (float) $paymentStats['extra_network_collections'];
    $profitPreview = $netCollected - (float) $expenseStats['total_expenses'] - (float) $commissionStats['total_commissions'];
} catch (PDOException $e) {
    $error_message = $e->getMessage();
    $invoiceStats = ['total_invoices' => 0, 'total_revenue' => 0, 'total_cash' => 0, 'total_network' => 0, 'total_credit' => 0];
    $paymentStats = ['extra_cash_collections' => 0, 'extra_network_collections' => 0];
    $expenseStats = ['total_expenses' => 0, 'cash_expenses' => 0, 'network_expenses' => 0];
    $commissionStats = ['total_commissions' => 0];
    $invoices = [];
    $netCollected = 0;
    $profitPreview = 0;
}

if ($isPrintMode) {
    render_report_print_header($page_title, 'الفترة المعروضة: ' . $startDate . ' إلى ' . $endDate, [
        'compact' => true,
        'page_margin' => '5mm',
        'show_toolbar' => false,
        'pdf_filename' => 'daily-report-' . $startDate . '-to-' . $endDate . '.pdf',
    ]);
} else {
    include '../../includes/header.php';
}
?>
<?php if ($isPrintMode): ?>
<?php
render_report_hero(
    'تقرير مالي مطبوع',
    'تقرير الإيرادات',
    'ملخص احترافي للإيرادات والتحصيل والمصروفات خلال الفترة المحددة مع جدول تفصيلي للفواتير المسجلة.',
    [
        ['label' => 'الفترة', 'value' => report_print_escape($startDate . ' - ' . $endDate)],
        ['label' => 'عدد الفواتير', 'value' => (string) (int) ($invoiceStats['total_invoices'] ?? 0)],
        ['label' => 'صافي تشغيلي', 'value' => report_print_escape(number_format((float) $profitPreview, 2) . ' ر.س'), 'style' => $profitPreview < 0 ? 'color:#b42318' : ''],
    ],
    'report-doc'
);

ob_start();
?>
<div class="report-doc__stats">
    <?php
    render_report_stat('إجمالي الفواتير', number_format((float) $invoiceStats['total_revenue'], 2) . ' ر.س', '', false, 'report-doc');
    render_report_stat('إجمالي الكاش المقبوض', number_format((float) $invoiceStats['total_cash'] + (float) $paymentStats['extra_cash_collections'], 2) . ' ر.س', '', false, 'report-doc');
    render_report_stat('إجمالي الشبكة المقبوض', number_format((float) $invoiceStats['total_network'] + (float) $paymentStats['extra_network_collections'], 2) . ' ر.س', '', false, 'report-doc');
    render_report_stat('الآجل المتبقي', number_format((float) $invoiceStats['total_credit'], 2) . ' ر.س', '', true, 'report-doc');
    ?>
</div>
<?php
$statsHtml = ob_get_clean();
render_report_section('ملخص الإيرادات', 'المؤشرات الأساسية خلال الفترة المحددة', $statsHtml, 'report-doc');

ob_start();
?>
<div class="report-doc__stats">
    <?php
    render_report_stat('المصروفات', number_format((float) $expenseStats['total_expenses'], 2) . ' ر.س', '', true, 'report-doc');
    render_report_stat('العمولات', number_format((float) $commissionStats['total_commissions'], 2) . ' ر.س', '', false, 'report-doc');
    render_report_stat('إجمالي التحصيل', number_format((float) $netCollected, 2) . ' ر.س', '', false, 'report-doc');
    render_report_stat('صافي تشغيلي', number_format((float) $profitPreview, 2) . ' ر.س', '', $profitPreview < 0, 'report-doc');
    ?>
</div>
<?php
$financeHtml = ob_get_clean();
render_report_section('ملخص المصروفات والأرباح', 'عرض تحليلي سريع', $financeHtml, 'report-doc');

ob_start();
?>
<div class="report-doc__table-wrap">
    <?php if ($invoices): ?>
        <table class="report-doc__table">
            <thead><tr><th>رقم الفاتورة</th><th>التاريخ</th><th>العميل</th><th>السيارة</th><th>كاش</th><th>شبكة</th><th>آجل</th><th>الإجمالي</th></tr></thead>
            <tbody>
            <?php foreach ($invoices as $invoice): ?>
                <tr>
                    <td><?php echo htmlspecialchars($invoice['invoice_number']); ?></td>
                    <td><?php echo date('Y-m-d H:i', strtotime($invoice['invoice_date'])); ?></td>
                    <td><?php echo htmlspecialchars($invoice['customer_name'] ?: '-'); ?></td>
                    <td><?php echo htmlspecialchars($invoice['plate_number'] ?: '-'); ?></td>
                    <td><?php echo number_format((float) $invoice['cash_paid'], 2); ?></td>
                    <td><?php echo number_format((float) $invoice['network_paid'], 2); ?></td>
                    <td class="is-danger"><?php echo number_format((float) $invoice['remaining_credit'], 2); ?></td>
                    <td><?php echo number_format((float) $invoice['total_amount'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <?php render_report_note('لا توجد فواتير في هذه الفترة.', 'report-doc'); ?>
    <?php endif; ?>
</div>
<?php
$tableHtml = ob_get_clean();
render_report_section('تفاصيل الفواتير', 'الفواتير الداخلة في التقرير خلال الفترة المحددة', $tableHtml, 'report-doc');
render_report_print_footer(true, ['compact' => true, 'show_toolbar' => false]);
?>
<?php else: ?>
<div class="container-fluid">
    <div class="card mb-4"><div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-2"><label class="form-label">النطاق</label><select class="form-select" name="preset"><option value="day" <?php echo $preset==='day'?'selected':''; ?>>يومي</option><option value="week" <?php echo $preset==='week'?'selected':''; ?>>أسبوعي</option><option value="month" <?php echo $preset==='month'?'selected':''; ?>>شهري</option><option value="custom" <?php echo $preset==='custom'?'selected':''; ?>>فترة مخصصة</option></select></div>
            <div class="col-md-2"><label class="form-label">تاريخ مرجعي</label><input type="date" class="form-control" name="date" value="<?php echo htmlspecialchars($date); ?>"></div>
            <div class="col-md-2"><label class="form-label">من</label><input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>"></div>
            <div class="col-md-2"><label class="form-label">إلى</label><input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>"></div>
            <div class="col-md-1"><button type="submit" class="btn btn-primary w-100">تحديث</button></div>
            <div class="col-md-2"><a class="btn btn-primary w-100" href="<?php echo htmlspecialchars('jasper_report.php?type=daily&preset=' . urlencode($preset) . '&date=' . urlencode($date) . '&date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo)); ?>" target="_blank">طباعة</a></div>
            <div class="col-md-2"><a class="btn btn-outline-secondary w-100" href="<?php echo htmlspecialchars(report_print_url()); ?>" target="_blank">طباعة تقليدي</a></div>
        </form>
        <div class="mt-3 text-muted">الفترة المعروضة: <?php echo htmlspecialchars($startDate); ?> إلى <?php echo htmlspecialchars($endDate); ?></div>
    </div></div>

    <div class="row mb-4">
        <div class="col-md-3 mb-3"><div class="card h-100 bg-primary text-white"><div class="card-body text-center"><div class="h3"><?php echo number_format((float)$invoiceStats['total_revenue'],2); ?></div><small>إجمالي الفواتير</small></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100 bg-success text-white"><div class="card-body text-center"><div class="h3"><?php echo number_format((float)$invoiceStats['total_cash'] + (float)$paymentStats['extra_cash_collections'],2); ?></div><small>إجمالي الكاش المقبوض</small></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100 bg-info text-white"><div class="card-body text-center"><div class="h3"><?php echo number_format((float)$invoiceStats['total_network'] + (float)$paymentStats['extra_network_collections'],2); ?></div><small>إجمالي الشبكة المقبوض</small></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100 bg-warning text-dark"><div class="card-body text-center"><div class="h3"><?php echo number_format((float)$invoiceStats['total_credit'],2); ?></div><small>الآجل المتبقي</small></div></div></div>
    </div>

    <div class="row mb-4">
        <div class="col-md-4 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="h4 text-danger"><?php echo number_format((float)$expenseStats['total_expenses'],2); ?></div><small>المصروفات</small></div></div></div>
        <div class="col-md-4 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="h4 text-warning"><?php echo number_format((float)$commissionStats['total_commissions'],2); ?></div><small>العمولات المحتسبة</small></div></div></div>
        <div class="col-md-4 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="h4 <?php echo $profitPreview >= 0 ? 'text-success' : 'text-danger'; ?>"><?php echo number_format($profitPreview,2); ?></div><small>صافي تشغيلي مبدئي</small></div></div></div>
    </div>

    <div class="card">
        <div class="card-header">تفاصيل الفواتير</div>
        <div class="card-body">
            <?php if ($invoices): ?>
            <div class="table-responsive"><table class="table table-hover"><thead><tr><th>رقم الفاتورة</th><th>التاريخ</th><th>العميل</th><th>السيارة</th><th>كاش</th><th>شبكة</th><th>آجل</th><th>الإجمالي</th></tr></thead><tbody>
            <?php foreach ($invoices as $invoice): ?><tr><td><?php echo htmlspecialchars($invoice['invoice_number']); ?></td><td><?php echo date('Y-m-d H:i', strtotime($invoice['invoice_date'])); ?></td><td><?php echo htmlspecialchars($invoice['customer_name'] ?: '-'); ?></td><td><?php echo htmlspecialchars($invoice['plate_number'] ?: '-'); ?></td><td><?php echo number_format((float)$invoice['cash_paid'],2); ?></td><td><?php echo number_format((float)$invoice['network_paid'],2); ?></td><td class="text-danger"><?php echo number_format((float)$invoice['remaining_credit'],2); ?></td><td class="fw-bold"><?php echo number_format((float)$invoice['total_amount'],2); ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
            <?php else: ?><div class="text-center text-muted py-4">لا توجد فواتير في هذه الفترة.</div><?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>
<?php
if ($isPrintMode) {
    render_report_print_footer(true, [
        'compact' => true,
        'show_toolbar' => false,
        'page_margin' => '5mm',
        'pdf_filename' => 'daily-report-' . $startDate . '-to-' . $endDate . '.pdf',
    ]);
} else {
    include '../../includes/footer.php';
}
?>
