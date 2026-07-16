<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';
require_once '../../includes/report_print.php';

require_permission('reports');

$_GET['pdf'] = '1';

$style = strtolower(trim((string) ($_GET['style'] ?? 'stimulsoft')));
$preset = $_GET['preset'] ?? 'month';
$date = $_GET['date'] ?? date('Y-m-d');
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');

$styleMap = [
    'stimulsoft' => ['name' => 'Stimulsoft', 'hero' => '#1b4965', 'accent' => '#62b6cb'],
    'telerik' => ['name' => 'Telerik', 'hero' => '#33415c', 'accent' => '#00a8e8'],
    'fastreport' => ['name' => 'FastReport', 'hero' => '#2f3e46', 'accent' => '#84a98c'],
    'pentaho' => ['name' => 'Pentaho', 'hero' => '#1d3557', 'accent' => '#e63946'],
];
if (!isset($styleMap[$style])) {
    $style = 'stimulsoft';
}
$variant = $styleMap[$style];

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
                case '4000': $report['service_revenue'] = $credit - $debit; break;
                case '4010': $report['product_revenue'] = $credit - $debit; break;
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
    // Keep zero values when a query fails.
}

$totalRevenue = $report['service_revenue'] + $report['product_revenue'];
$totalExpenses = $report['material_cost'] + $report['payroll_cost'] + $report['operating_expenses'];
$netProfit = $totalRevenue - $totalExpenses;

render_report_print_header('تقرير الأرباح والخسائر', 'الفترة: ' . $startDate . ' إلى ' . $endDate . ' | النمط: ' . $variant['name'], [
    'compact' => true,
    'show_toolbar' => false,
    'page_margin' => '7mm',
    'pdf_filename' => 'pnl-' . $style . '-' . $startDate . '-to-' . $endDate . '.pdf',
    'show_pdf_error_notice' => false,
]);
?>
<style>
    .pnl-pdf { color:#0f172a; }
    .pnl-pdf .hero { border-radius:16px; padding:16px 18px; color:#fff; margin-bottom:14px; background: linear-gradient(120deg, <?php echo report_print_escape($variant['hero']); ?> 0%, <?php echo report_print_escape($variant['accent']); ?> 100%); }
    .pnl-pdf .hero h2 { margin:0 0 6px; font-size:22px; font-weight:800; }
    .pnl-pdf .hero p { margin:0; opacity:.95; }
    .pnl-pdf .cards { display:grid; grid-template-columns: repeat(4,1fr); gap:10px; margin-bottom:12px; }
    .pnl-pdf .cardx { border:1px solid #dbe3ec; border-radius:12px; padding:10px; background:#fff; }
    .pnl-pdf .lab { color:#64748b; font-size:11px; margin-bottom:5px; }
    .pnl-pdf .val { font-weight:800; font-size:16px; }
    .pnl-pdf table { width:100%; border-collapse:collapse; font-size:12px; margin-bottom:12px; }
    .pnl-pdf th, .pnl-pdf td { border:1px solid #dbe3ec; padding:8px; text-align:center; }
    .pnl-pdf th { background:#eef3f8; font-weight:800; }
    .neg { color:#b91c1c; font-weight:800; }
</style>

<div class="pnl-pdf">
    <div class="hero">
        <h2>الأرباح والخسائر</h2>
        <p>نسخة PDF احترافية مباشرة بدون تحويل صفحة HTML.</p>
    </div>

    <div class="cards">
        <div class="cardx"><div class="lab">إجمالي الإيرادات</div><div class="val"><?php echo format_amount((float) $totalRevenue); ?></div></div>
        <div class="cardx"><div class="lab">إجمالي المصروفات</div><div class="val"><?php echo format_amount((float) $totalExpenses); ?></div></div>
        <div class="cardx"><div class="lab">صافي الربح / الخسارة</div><div class="val <?php echo $netProfit < 0 ? 'neg' : ''; ?>"><?php echo format_amount((float) $netProfit); ?></div></div>
        <div class="cardx"><div class="lab">المحصل الفعلي</div><div class="val"><?php echo format_amount((float) ($report['cash_collected'] + $report['network_collected'])); ?></div></div>
    </div>

    <table>
        <thead><tr><th>البند</th><th>القيمة</th><th>التصنيف</th></tr></thead>
        <tbody>
            <tr><td>إيرادات الخدمات</td><td><?php echo format_amount((float) $report['service_revenue']); ?></td><td>إيراد</td></tr>
            <tr><td>إيرادات المنتجات</td><td><?php echo format_amount((float) $report['product_revenue']); ?></td><td>إيراد</td></tr>
            <tr><td>تكلفة المواد</td><td><?php echo format_amount((float) $report['material_cost']); ?></td><td>مصروف</td></tr>
            <tr><td>الرواتب والعمولات</td><td><?php echo format_amount((float) $report['payroll_cost']); ?></td><td>مصروف</td></tr>
            <tr><td>المصروفات التشغيلية</td><td><?php echo format_amount((float) $report['operating_expenses']); ?></td><td>مصروف</td></tr>
            <tr><td><strong>صافي الربح / الخسارة</strong></td><td class="<?php echo $netProfit < 0 ? 'neg' : ''; ?>"><strong><?php echo format_amount((float) $netProfit); ?></strong></td><td><?php echo $netProfit >= 0 ? 'ربح' : 'خسارة'; ?></td></tr>
        </tbody>
    </table>

    <table>
        <thead><tr><th>ملخص التحصيل</th><th>القيمة</th></tr></thead>
        <tbody>
            <tr><td>الكاش المحصل</td><td><?php echo format_amount((float) $report['cash_collected']); ?></td></tr>
            <tr><td>الشبكة المحصلة</td><td><?php echo format_amount((float) $report['network_collected']); ?></td></tr>
            <tr><td>المبيعات الآجلة</td><td class="neg"><?php echo format_amount((float) $report['credit_sales']); ?></td></tr>
        </tbody>
    </table>
</div>
<?php render_report_print_footer(false, ['compact' => true, 'show_toolbar' => false]); ?>
