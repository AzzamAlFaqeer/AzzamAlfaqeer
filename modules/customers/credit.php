<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/report_print.php';

require_any_permission(['customers', 'reports']);

$page_title = 'ذمم العملاء';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$isPrintMode = is_report_print_mode();
$tenantId = current_tenant_id();

$invoiceWhere = ['i.remaining_credit > 0'];
$params = [];
if (table_has_tenant($pdo, 'invoices')) {
    $invoiceWhere[] = 'i.tenant_id = ?';
    $params[] = $tenantId;
}
if ($dateFrom) { $invoiceWhere[] = 'DATE(i.invoice_date) >= ?'; $params[] = $dateFrom; }
if ($dateTo) { $invoiceWhere[] = 'DATE(i.invoice_date) <= ?'; $params[] = $dateTo; }
$invoiceWhereSql = implode(' AND ', $invoiceWhere);

try {
    $platesTenantCondition = table_has_tenant($pdo, 'customer_cars') && table_has_tenant($pdo, 'customers') ? ' AND cc.tenant_id = c.tenant_id' : '';
    $customersSql = "SELECT c.id, c.name, c.phone, COALESCE(SUM(i.remaining_credit),0) AS total_due, COUNT(i.id) AS invoices_count, MAX(i.invoice_date) AS last_transaction, (SELECT STRING_AGG(cc.plate_number, ' / ' ORDER BY cc.plate_number) FROM customer_cars cc WHERE cc.customer_id=c.id AND cc.is_active=1{$platesTenantCondition}) AS plates FROM customers c INNER JOIN invoices i ON i.customer_id=c.id";
    if (table_has_tenant($pdo, 'customers')) {
        $customersSql .= " AND c.tenant_id = i.tenant_id";
    }
    $customersSql .= " WHERE c.is_active=1 AND {$invoiceWhereSql}";
    if (table_has_tenant($pdo, 'customers')) {
        $customersSql .= " AND c.tenant_id = ?";
    }
    $customersSql .= " GROUP BY c.id, c.name, c.phone ORDER BY total_due DESC, c.name";
    $customersStmt = $pdo->prepare($customersSql);
    $customersParams = $params;
    if (table_has_tenant($pdo, 'customers')) {
        $customersParams[] = $tenantId;
    }
    $customersStmt->execute($customersParams);
    $customersWithDebt = $customersStmt->fetchAll();

    $invoicesSql = "SELECT i.id, i.invoice_number, i.invoice_date, i.total_amount, i.cash_paid, i.network_paid, i.remaining_credit, c.name AS customer_name, c.phone AS customer_phone, COALESCE(cc.car_name, '-') AS car_name, COALESCE(cc.plate_number, '-') AS plate_number, COALESCE(cc.car_type, '-') AS car_type, ii.item_name AS service_name, COALESCE(ii.total_price, i.total_amount) AS service_price, (CURRENT_DATE - DATE(i.invoice_date)) AS overdue_days FROM invoices i INNER JOIN customers c ON c.id=i.customer_id";
    if (table_has_tenant($pdo, 'customers') && table_has_tenant($pdo, 'invoices')) {
        $invoicesSql .= " AND c.tenant_id = i.tenant_id";
    }
    $invoicesSql .= " LEFT JOIN customer_cars cc ON cc.id=i.customer_car_id";
    if (table_has_tenant($pdo, 'customer_cars') && table_has_tenant($pdo, 'invoices')) {
        $invoicesSql .= " AND cc.tenant_id = i.tenant_id";
    }
    $invoicesSql .= " LEFT JOIN invoice_items ii ON ii.invoice_id = i.id AND ii.item_type = 'service'";
    if (table_has_tenant($pdo, 'invoice_items') && table_has_tenant($pdo, 'invoices')) {
        $invoicesSql .= " AND ii.tenant_id = i.tenant_id";
    }
    $invoicesSql .= " WHERE {$invoiceWhereSql}";
    if (table_has_tenant($pdo, 'customers')) {
        $invoicesSql .= " AND c.tenant_id = ?";
    }
    $invoicesSql .= " ORDER BY i.invoice_date ASC, i.id ASC, ii.id ASC";
    $invoicesStmt = $pdo->prepare($invoicesSql);
    $invoiceParams = $params;
    if (table_has_tenant($pdo, 'customers')) {
        $invoiceParams[] = $tenantId;
    }
    $invoicesStmt->execute($invoiceParams);
    $creditInvoices = $invoicesStmt->fetchAll();

    $totalCredit = array_sum(array_map(static fn($row) => (float) $row['total_due'], $customersWithDebt));
    $servicesTotal = array_sum(array_map(static fn($row) => (float) $row['service_price'], $creditInvoices));
} catch (PDOException $e) {
    $customersWithDebt = [];
    $creditInvoices = [];
    $totalCredit = 0;
    $servicesTotal = 0;
    $error_message = $e->getMessage();
}

if ($isPrintMode) {
    $subtitle = 'ذمم العملاء';
    if ($dateFrom !== '' || $dateTo !== '') {
        $subtitle .= ' | من ' . ($dateFrom !== '' ? $dateFrom : 'البداية') . ' إلى ' . ($dateTo !== '' ? $dateTo : 'اليوم');
    }
    $printOptions = [
        'compact' => true,
        'show_toolbar' => false,
        'page_margin' => '5mm',
        'pdf_filename' => 'customer-credit-' . ($dateFrom !== '' ? $dateFrom : 'start') . '-to-' . ($dateTo !== '' ? $dateTo : 'today') . '.pdf',
    ];
    render_report_print_header($page_title, $subtitle, $printOptions);
} else {
    include '../../includes/header.php';
}
?>
<div class="container-fluid">
    <div class="card mb-4"><div class="card-body"><form method="GET" class="row g-3 align-items-end">
        <div class="col-md-3"><label class="form-label">من تاريخ</label><input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>"></div>
        <div class="col-md-3"><label class="form-label">إلى تاريخ</label><input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>"></div>
        <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">تحديث</button></div>
        <div class="col-md-2"><a class="btn btn-outline-success w-100" href="<?php echo htmlspecialchars(report_print_url()); ?>" target="_blank">طباعة</a></div>
        <div class="col-md-2 text-end"><div class="fw-bold text-danger"><?php echo number_format($totalCredit,2); ?> ر.س</div><small class="text-muted">إجمالي الذمم</small></div>
    </form></div></div>

    <div class="card mb-4"><div class="card-header">العملاء الذين عليهم ذمم</div><div class="card-body">
        <?php if ($customersWithDebt): ?><div class="table-responsive"><table class="table table-hover"><thead><tr><th>العميل</th><th>الجوال</th><th>السيارات</th><th>عدد الفواتير</th><th>آخر حركة</th><th>الإجمالي المتبقي</th><th>عرض</th></tr></thead><tbody>
        <?php foreach ($customersWithDebt as $customer): ?><tr><td><?php echo htmlspecialchars($customer['name']); ?></td><td><?php echo htmlspecialchars($customer['phone']); ?></td><td><?php echo htmlspecialchars($customer['plates'] ?: '-'); ?></td><td><?php echo (int)$customer['invoices_count']; ?></td><td><?php echo $customer['last_transaction'] ? date('Y-m-d', strtotime($customer['last_transaction'])) : '-'; ?></td><td class="text-danger fw-bold"><?php echo number_format((float)$customer['total_due'],2); ?> ر.س</td><td class="d-flex gap-2 flex-wrap"><a class="btn btn-sm btn-outline-primary" href="statements.php?type=customer&customer_id=<?php echo (int)$customer['id']; ?>">كشف حساب</a><a class="btn btn-sm btn-success" href="settlement.php?customer_id=<?php echo (int)$customer['id']; ?>">سداد</a></td></tr><?php endforeach; ?>
        </tbody></table></div><?php else: ?><div class="text-center text-muted py-4">لا توجد ذمم حالياً.</div><?php endif; ?>
    </div></div>

    <div class="card"><div class="card-header">تفاصيل الذمم حسب السيارة والخدمة</div><div class="card-body">
        <?php if ($creditInvoices): ?><div class="table-responsive"><table class="table table-hover"><thead><tr><th>رقم الفاتورة</th><th>العميل</th><th>اسم السيارة</th><th>رقم اللوحة</th><th>نوع السيارة</th><th>نوع الخدمة</th><th>التاريخ</th><th>السعر</th><th>المتبقي</th><th>التأخير</th></tr></thead><tbody>
        <?php foreach ($creditInvoices as $invoice): ?><tr><td><?php echo htmlspecialchars($invoice['invoice_number']); ?></td><td><?php echo htmlspecialchars($invoice['customer_name']); ?></td><td><?php echo htmlspecialchars($invoice['car_name']); ?></td><td><?php echo htmlspecialchars($invoice['plate_number']); ?></td><td><?php echo htmlspecialchars($invoice['car_type']); ?></td><td><?php echo htmlspecialchars($invoice['service_name'] ?: 'بدون خدمة محددة'); ?></td><td><?php echo date('Y-m-d', strtotime($invoice['invoice_date'])); ?></td><td><?php echo number_format((float)$invoice['service_price'],2); ?> ر.س</td><td class="text-danger fw-bold"><?php echo number_format((float)$invoice['remaining_credit'],2); ?> ر.س</td><td><?php echo (int)$invoice['overdue_days']; ?> يوم</td></tr><?php endforeach; ?>
        </tbody><tfoot><tr><th colspan="7" class="text-start">إجمالي أسعار الخدمات الظاهرة</th><th><?php echo number_format((float)$servicesTotal,2); ?> ر.س</th><th class="text-danger"><?php echo number_format((float)$totalCredit,2); ?> ر.س</th><th></th></tr></tfoot></table></div><?php else: ?><div class="text-center text-muted py-4">لا توجد فواتير آجلة.</div><?php endif; ?>
    </div></div>
</div>
<?php
if ($isPrintMode) {
    render_report_print_footer(true, $printOptions ?? []);
} else {
    include '../../includes/footer.php';
}
?>

