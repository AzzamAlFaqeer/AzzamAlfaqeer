<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';

require_permission('customers');

$id = (int) ($_GET['id'] ?? 0);
$tenantId = current_tenant_id();
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

function column_exists_local(PDO $pdo, string $tableName, string $columnName): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = current_schema() AND TABLE_NAME = ? AND COLUMN_NAME = ?
    ");
    $stmt->execute([$tableName, $columnName]);

    return (int) $stmt->fetchColumn() > 0;
}

try {
    $customerSql = "SELECT * FROM customers WHERE id = ?";
    $customerParams = [$id];
    if (table_has_tenant($pdo, 'customers')) {
        $customerSql .= " AND tenant_id = ?";
        $customerParams[] = $tenantId;
    }
    $stmt = $pdo->prepare($customerSql);
    $stmt->execute($customerParams);
    $customer = $stmt->fetch();

    if (!$customer) {
        die('العميل غير موجود');
    }

    $where = ['i.customer_id = ?'];
    $params = [$id];
    if (table_has_tenant($pdo, 'invoices')) {
        $where[] = 'i.tenant_id = ?';
        $params[] = $tenantId;
    }

    if ($dateFrom) {
        $where[] = 'DATE(i.invoice_date) >= ?';
        $params[] = $dateFrom;
    }

    if ($dateTo) {
        $where[] = 'DATE(i.invoice_date) <= ?';
        $params[] = $dateTo;
    }

    $whereSql = implode(' AND ', $where);

    $statsStmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_invoices,
            COALESCE(SUM(total_amount), 0) AS total_services,
            COALESCE(SUM(cash_paid), 0) AS total_cash,
            COALESCE(SUM(network_paid), 0) AS total_network,
            COALESCE(SUM(remaining_credit), 0) AS total_due,
            MAX(invoice_date) AS last_visit
        FROM invoices i
        WHERE {$whereSql}
    ");
    $statsStmt->execute($params);
    $stats = $statsStmt->fetch();

    $carsWhere = ['customer_id = ?'];
    $carsParams = [$id];
    if (table_has_tenant($pdo, 'customer_cars')) {
        $carsWhere[] = 'tenant_id = ?';
        $carsParams[] = $tenantId;
    }
    if (column_exists_local($pdo, 'customer_cars', 'is_active')) {
        $carsWhere[] = 'is_active = 1';
    }
    if (column_exists_local($pdo, 'customer_cars', 'is_void')) {
        $carsWhere[] = 'COALESCE(is_void, 0) = 0';
    }
    $carsStmt = $pdo->prepare("
        SELECT *
        FROM customer_cars
        WHERE " . implode(' AND ', $carsWhere) . "
        ORDER BY created_at DESC
    ");
    $carsStmt->execute($carsParams);
    $cars = $carsStmt->fetchAll();

    $invoiceSql = "
        SELECT i.*, cc.plate_number, e.name AS employee_name
        FROM invoices i
        LEFT JOIN customer_cars cc ON cc.id = i.customer_car_id";
    if (table_has_tenant($pdo, 'customer_cars')) {
        $invoiceSql .= " AND cc.tenant_id = " . (int) $tenantId;
    }
    $invoiceSql .= "
        LEFT JOIN employees e ON e.id = i.employee_id";
    if (table_has_tenant($pdo, 'employees')) {
        $invoiceSql .= " AND e.tenant_id = " . (int) $tenantId;
    }
    $invoiceSql .= "
        WHERE {$whereSql}
        ORDER BY i.invoice_date DESC
    ";
    $invoiceStmt = $pdo->prepare($invoiceSql);
    $invoiceStmt->execute($params);
    $invoices = $invoiceStmt->fetchAll();

    $paymentWhere = ['cp.customer_id = ?'];
    $paymentParams = [$id];
    if (table_has_tenant($pdo, 'customer_payments')) {
        $paymentWhere[] = 'cp.tenant_id = ?';
        $paymentParams[] = $tenantId;
    }
    if (table_has_tenant($pdo, 'invoices')) {
        $paymentWhere[] = 'i.tenant_id = ?';
        $paymentParams[] = $tenantId;
    }
    if (column_exists_local($pdo, 'customer_payments', 'is_void')) {
        $paymentWhere[] = 'COALESCE(cp.is_void, 0) = 0';
    }
    $paymentStmt = $pdo->prepare("
        SELECT cp.*, i.invoice_number
        FROM customer_payments cp
        INNER JOIN invoices i ON i.id = cp.invoice_id
        WHERE " . implode(' AND ', $paymentWhere) . "
        ORDER BY cp.payment_date DESC
        LIMIT 10
    ");
    $paymentStmt->execute($paymentParams);
    $payments = $paymentStmt->fetchAll();
} catch (PDOException $e) {
    die('حدث خطأ: ' . $e->getMessage());
}
?>

<?php $printUrl = 'print.php?' . http_build_query(['id' => $id, 'date_from' => $dateFrom, 'date_to' => $dateTo]); ?>
<?php $settlementUrl = 'settlement.php?customer_id=' . $id; ?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h5 class="mb-1"><?php echo htmlspecialchars($customer['name']); ?></h5>
        <small class="text-muted">ملف العميل التفصيلي</small>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?php if ((float) ($stats['total_due'] ?? 0) > 0 && has_permission('payments')): ?>
            <a href="<?php echo htmlspecialchars($settlementUrl); ?>" class="btn btn-success">
                <i class="fas fa-money-check-dollar ms-1"></i> سداد المديونية
            </a>
        <?php endif; ?>
        <a href="<?php echo htmlspecialchars($printUrl); ?>" target="_blank" class="btn btn-outline-secondary">
            <i class="fas fa-print ms-1"></i> طباعة تقليدي
        </a>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-6">
        <div class="table-responsive">
            <table class="table table-bordered mb-0">
                <tr><th width="35%">العميل</th><td><?php echo htmlspecialchars($customer['name']); ?></td></tr>
                <tr><th>الجوال</th><td><?php echo htmlspecialchars($customer['phone']); ?></td></tr>
                <tr><th>جوال بديل</th><td><?php echo htmlspecialchars($customer['alt_phone'] ?: '-'); ?></td></tr>
                <tr><th>النوع</th><td><?php echo htmlspecialchars(get_status_name($customer['customer_type'])); ?></td></tr>
                <tr><th>العنوان</th><td><?php echo htmlspecialchars($customer['address'] ?: '-'); ?></td></tr>
                <tr><th>ملاحظات</th><td><?php echo nl2br(htmlspecialchars($customer['notes'] ?: '-')); ?></td></tr>
            </table>
        </div>
    </div>

    <div class="col-md-6">
        <div class="row">
            <div class="col-6 mb-3">
                <div class="card bg-primary text-white text-center">
                    <div class="card-body">
                        <div class="h4 mb-1"><?php echo (int) $stats['total_invoices']; ?></div>
                        <small>عدد الفواتير</small>
                    </div>
                </div>
            </div>
            <div class="col-6 mb-3">
                <div class="card bg-success text-white text-center">
                    <div class="card-body">
                        <div class="h4 mb-1"><?php echo number_format($stats['total_services'], 2); ?></div>
                        <small>إجمالي الخدمات</small>
                    </div>
                </div>
            </div>
            <div class="col-6 mb-3">
                <div class="card bg-info text-white text-center">
                    <div class="card-body">
                        <div class="h4 mb-1"><?php echo number_format($stats['total_cash'] + $stats['total_network'], 2); ?></div>
                        <small>إجمالي المسدد</small>
                    </div>
                </div>
            </div>
            <div class="col-6 mb-3">
                <div class="card bg-danger text-white text-center">
                    <div class="card-body">
                        <div class="h4 mb-1"><?php echo number_format($stats['total_due'], 2); ?></div>
                        <small>المتبقي عليه</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="small text-muted">
            آخر زيارة:
            <?php echo $stats['last_visit'] ? date('Y-m-d H:i', strtotime($stats['last_visit'])) : 'لا يوجد'; ?>
        </div>
    </div>
</div>

<h6 class="fw-bold">سيارات العميل</h6>
<?php if ($cars): ?>
<div class="table-responsive mb-3">
    <table class="table table-sm table-hover">
        <thead>
            <tr>
                <th>اسم السيارة</th>
                <th>اللوحة</th>
                <th>النوع</th>
                <th>الموديل</th>
                <th>اللون</th>
                <th>السنة</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($cars as $car): ?>
            <tr>
                <td><?php echo htmlspecialchars($car['car_name'] ?: '-'); ?></td>
                <td><?php echo htmlspecialchars($car['plate_number']); ?></td>
                <td><?php echo htmlspecialchars($car['car_type']); ?></td>
                <td><?php echo htmlspecialchars($car['car_model'] ?: '-'); ?></td>
                <td><?php echo htmlspecialchars($car['car_color'] ?: '-'); ?></td>
                <td><?php echo htmlspecialchars($car['year'] ?: '-'); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
<p class="text-muted">لا توجد سيارات مسجلة لهذا العميل.</p>
<?php endif; ?>

<h6 class="fw-bold">الفواتير</h6>
<?php if ($invoices): ?>
<div class="table-responsive mb-3">
    <table class="table table-sm table-hover">
        <thead>
            <tr>
                <th>رقم الفاتورة</th>
                <th>التاريخ</th>
                <th>السيارة</th>
                <th>الموظف</th>
                <th>الإجمالي</th>
                <th>المدفوع</th>
                <th>المتبقي</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($invoices as $invoice): ?>
            <tr>
                <td><?php echo htmlspecialchars($invoice['invoice_number']); ?></td>
                <td><?php echo date('Y-m-d H:i', strtotime($invoice['invoice_date'])); ?></td>
                <td><?php echo htmlspecialchars($invoice['plate_number'] ?: '-'); ?></td>
                <td><?php echo htmlspecialchars($invoice['employee_name'] ?: '-'); ?></td>
                <td><?php echo number_format($invoice['total_amount'], 2); ?> ر.س</td>
                <td><?php echo number_format($invoice['cash_paid'] + $invoice['network_paid'], 2); ?> ر.س</td>
                <td class="<?php echo $invoice['remaining_credit'] > 0 ? 'text-danger fw-bold' : 'text-success'; ?>">
                    <?php echo number_format($invoice['remaining_credit'], 2); ?> ر.س
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
<p class="text-muted">لا توجد فواتير لهذا العميل.</p>
<?php endif; ?>

<h6 class="fw-bold">آخر السداديات</h6>
<?php if ($payments): ?>
<div class="table-responsive">
    <table class="table table-sm table-hover">
        <thead>
            <tr>
                <th>الفاتورة</th>
                <th>المبلغ</th>
                <th>الطريقة</th>
                <th>التاريخ</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($payments as $payment): ?>
            <tr>
                <td><?php echo htmlspecialchars($payment['invoice_number']); ?></td>
                <td><?php echo number_format($payment['amount'], 2); ?> ر.س</td>
                <td><?php echo htmlspecialchars(get_status_name($payment['payment_method'])); ?></td>
                <td><?php echo date('Y-m-d H:i', strtotime($payment['payment_date'])); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
<p class="text-muted mb-0">لا توجد دفعات مسجلة لهذا العميل.</p>
<?php endif; ?>
