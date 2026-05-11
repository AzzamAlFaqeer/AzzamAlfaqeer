<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';
require_once '../../includes/report_print.php';

require_any_permission(['customers', 'reports']);

$page_title = 'كشوف الحساب';
$type = $_GET['type'] ?? 'customer';
$customerId = (int) ($_GET['customer_id'] ?? 0);
$supplierId = (int) ($_GET['supplier_id'] ?? 0);
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$openOnly = (int) ($_GET['open_only'] ?? 1);
$isPrintMode = is_report_print_mode();
$entriesPage = max(1, (int) ($_GET['entries_page'] ?? 1));
$servicesPage = max(1, (int) ($_GET['services_page'] ?? 1));
$entriesPerPage = 40;
$servicesPerPage = 30;
$tenantId = current_tenant_id();

$customers = cache_remember(tenant_cache_key('lookups:active_customers'), 300, static function () use ($pdo, $tenantId) {
    $sql = "SELECT id, name FROM customers WHERE is_active=1";
    $params = [];
    if (table_has_tenant($pdo, 'customers')) {
        $sql .= " AND tenant_id = ?";
        $params[] = $tenantId;
    }
    $sql .= " ORDER BY name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
});
$suppliers = cache_remember(tenant_cache_key('lookups:active_suppliers'), 300, static function () use ($pdo, $tenantId) {
    $sql = "SELECT id, name FROM suppliers WHERE is_active=1";
    $params = [];
    if (table_has_tenant($pdo, 'suppliers')) {
        $sql .= " AND tenant_id = ?";
        $params[] = $tenantId;
    }
    $sql .= " ORDER BY name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
});
$customerPaymentReferenceSql = table_exists($pdo, 'general_receipt_vouchers')
    ? "COALESCE(grv.receipt_number, i.invoice_number)"
    : "i.invoice_number";
$customerPaymentJoinSql = table_exists($pdo, 'general_receipt_vouchers')
    ? " LEFT JOIN general_receipt_vouchers grv ON grv.id = cp.general_receipt_voucher_id "
    : " ";

$summary = null;
$entries = [];
$entity = null;
$serviceRows = [];
$serviceTotals = [
    'services_total' => 0.0,
    'remaining_total' => 0.0,
];
$entriesCount = 0;
$serviceRowsCount = 0;

try {
    if ($type === 'supplier' && $supplierId > 0) {
        $supplierSql = "SELECT * FROM suppliers WHERE id = ?";
        $supplierParams = [$supplierId];
        if (table_has_tenant($pdo, 'suppliers')) {
            $supplierSql .= " AND tenant_id = ?";
            $supplierParams[] = $tenantId;
        }
        $supplierSql .= " LIMIT 1";
        $stmt = $pdo->prepare($supplierSql);
        $stmt->execute($supplierParams);
        $entity = $stmt->fetch();

        $purchaseWhere = ['supplier_id = ?'];
        $purchaseParams = [$supplierId];
        if (table_has_tenant($pdo, 'purchases')) {
            $purchaseWhere[] = 'tenant_id = ?';
            $purchaseParams[] = $tenantId;
        }
        if ($dateFrom) { $purchaseWhere[] = 'purchase_date >= ?'; $purchaseParams[] = $dateFrom; }
        if ($dateTo) { $purchaseWhere[] = 'purchase_date <= ?'; $purchaseParams[] = $dateTo; }
        $purchaseSql = implode(' AND ', $purchaseWhere);

        $summaryStmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) AS total_amount, COALESCE(SUM(cash_paid + network_paid),0) AS total_paid, COALESCE(SUM(remaining_amount),0) AS total_remaining FROM purchases WHERE {$purchaseSql}");
        $summaryStmt->execute($purchaseParams);
        $summary = $summaryStmt->fetch();

        $entriesSql = "SELECT 'purchase' AS entry_type, purchase_date AS entry_date, purchase_number AS reference_no, notes, total_amount AS debit_amount, (cash_paid + network_paid) AS credit_amount, remaining_amount FROM purchases WHERE {$purchaseSql} UNION ALL SELECT 'payment' AS entry_type, DATE(sp.payment_date) AS entry_date, sp.payment_number AS reference_no, sp.notes, 0 AS debit_amount, sp.amount AS credit_amount, 0 AS remaining_amount FROM supplier_payments sp WHERE sp.supplier_id = ? AND COALESCE(sp.is_void, 0) = 0";
        if (table_has_tenant($pdo, 'supplier_payments')) {
            $entriesSql .= " AND sp.tenant_id = ?";
        }
        $entriesSql .= ($dateFrom ? " AND DATE(sp.payment_date) >= ?" : '') . ($dateTo ? " AND DATE(sp.payment_date) <= ?" : '') . " ORDER BY entry_date ASC, reference_no ASC";
        $entriesStmt = $pdo->prepare($entriesSql);
        $entriesParams = $purchaseParams;
        $entriesParams[] = $supplierId;
        if (table_has_tenant($pdo, 'supplier_payments')) {
            $entriesParams[] = $tenantId;
        }
        if ($dateFrom) { $entriesParams[] = $dateFrom; }
        if ($dateTo) { $entriesParams[] = $dateTo; }
        $entriesStmt->execute($entriesParams);
        $entries = $entriesStmt->fetchAll();
    } elseif ($type === 'customer' && $customerId > 0) {
        $customerSql = "SELECT * FROM customers WHERE id = ?";
        $customerParams = [$customerId];
        if (table_has_tenant($pdo, 'customers')) {
            $customerSql .= " AND tenant_id = ?";
            $customerParams[] = $tenantId;
        }
        $customerSql .= " LIMIT 1";
        $stmt = $pdo->prepare($customerSql);
        $stmt->execute($customerParams);
        $entity = $stmt->fetch();

        $invoiceWhere = ['i.customer_id = ?'];
        $invoiceParams = [$customerId];
        if (table_has_tenant($pdo, 'invoices')) {
            $invoiceWhere[] = 'i.tenant_id = ?';
            $invoiceParams[] = $tenantId;
        }
        if ($openOnly === 1) {
            $invoiceWhere[] = 'COALESCE(i.is_void, 0) = 0';
            $invoiceWhere[] = 'i.remaining_credit > 0';
        }
        if ($dateFrom) { $invoiceWhere[] = 'DATE(i.invoice_date) >= ?'; $invoiceParams[] = $dateFrom; }
        if ($dateTo) { $invoiceWhere[] = 'DATE(i.invoice_date) <= ?'; $invoiceParams[] = $dateTo; }
        $invoiceSql = implode(' AND ', $invoiceWhere);

        $summaryStmt = $pdo->prepare("SELECT COALESCE(SUM(i.total_amount),0) AS total_amount, COALESCE(SUM(i.cash_paid + i.network_paid),0) AS total_paid, COALESCE(SUM(i.remaining_credit),0) AS total_remaining FROM invoices i WHERE {$invoiceSql}");
        $summaryStmt->execute($invoiceParams);
        $summary = $summaryStmt->fetch();

        $entriesSql = "SELECT 'invoice' AS entry_type, DATE(i.invoice_date) AS entry_date, i.invoice_number AS reference_no, i.notes, i.total_amount AS debit_amount, (i.cash_paid + i.network_paid) AS credit_amount, i.remaining_credit FROM invoices i WHERE {$invoiceSql} UNION ALL SELECT 'payment' AS entry_type, DATE(cp.payment_date) AS entry_date, {$customerPaymentReferenceSql} AS reference_no, cp.notes, 0 AS debit_amount, cp.amount AS credit_amount, 0 AS remaining_credit FROM customer_payments cp INNER JOIN invoices i ON i.id = cp.invoice_id {$customerPaymentJoinSql} WHERE cp.customer_id = ? AND COALESCE(cp.is_void, 0) = 0";
        if (table_has_tenant($pdo, 'customer_payments')) {
            $entriesSql .= " AND cp.tenant_id = ?";
        }
        if (table_has_tenant($pdo, 'invoices')) {
            $entriesSql .= " AND i.tenant_id = ?";
        }
        $entriesSql .= ($openOnly === 1 ? " AND i.remaining_credit > 0 AND COALESCE(i.is_void, 0) = 0" : '') . ($dateFrom ? " AND DATE(cp.payment_date) >= ?" : '') . ($dateTo ? " AND DATE(cp.payment_date) <= ?" : '') . " ORDER BY entry_date ASC, reference_no ASC";
        $entriesStmt = $pdo->prepare($entriesSql);
        $entriesParams = $invoiceParams;
        $entriesParams[] = $customerId;
        if (table_has_tenant($pdo, 'customer_payments')) {
            $entriesParams[] = $tenantId;
        }
        if (table_has_tenant($pdo, 'invoices')) {
            $entriesParams[] = $tenantId;
        }
        if ($dateFrom) { $entriesParams[] = $dateFrom; }
        if ($dateTo) { $entriesParams[] = $dateTo; }
        $entriesStmt->execute($entriesParams);
        $entries = $entriesStmt->fetchAll();

        $detailsSql = "SELECT i.invoice_number, DATE(i.invoice_date) AS invoice_date, COALESCE(cc.car_name, '-') AS car_name, COALESCE(cc.plate_number, '-') AS plate_number, COALESCE(cc.car_type, '-') AS car_type, ii.item_name AS service_name, ii.total_price AS service_price, i.total_amount, i.remaining_credit FROM invoices i LEFT JOIN customer_cars cc ON cc.id = i.customer_car_id";
        if (table_has_tenant($pdo, 'customer_cars') && table_has_tenant($pdo, 'invoices')) {
            $detailsSql .= " AND cc.tenant_id = i.tenant_id";
        }
        $detailsSql .= " LEFT JOIN invoice_items ii ON ii.invoice_id = i.id AND ii.item_type = 'service'";
        if (table_has_tenant($pdo, 'invoice_items') && table_has_tenant($pdo, 'invoices')) {
            $detailsSql .= " AND ii.tenant_id = i.tenant_id";
        }
        $detailsSql .= " WHERE {$invoiceSql} ORDER BY i.invoice_date DESC, i.id DESC, ii.id ASC";
        $detailsStmt = $pdo->prepare($detailsSql);
        $detailsStmt->execute($invoiceParams);
        $rawServiceRows = $detailsStmt->fetchAll();

        foreach ($rawServiceRows as $row) {
            $serviceRows[] = [
                'invoice_number' => $row['invoice_number'],
                'invoice_date' => $row['invoice_date'],
                'car_name' => $row['car_name'] ?: '-',
                'plate_number' => $row['plate_number'] ?: '-',
                'car_type' => $row['car_type'] ?: '-',
                'service_name' => $row['service_name'] ?: 'بدون خدمة محددة',
                'service_price' => (float) ($row['service_name'] ? $row['service_price'] : $row['total_amount']),
                'remaining_credit' => (float) $row['remaining_credit'],
            ];
        }

        $serviceTotals['services_total'] = array_sum(array_map(static fn(array $row): float => (float) $row['service_price'], $serviceRows));
        $serviceTotals['remaining_total'] = (float) ($summary['total_remaining'] ?? 0);
    }
} catch (PDOException $e) {
    $error_message = $e->getMessage();
    $entity = null;
}

if (!$isPrintMode) {
    $entriesCount = count($entries);
    $serviceRowsCount = count($serviceRows);

    $entriesOffset = ($entriesPage - 1) * $entriesPerPage;
    $servicesOffset = ($servicesPage - 1) * $servicesPerPage;

    $entries = array_slice($entries, $entriesOffset, $entriesPerPage);
    $serviceRows = array_slice($serviceRows, $servicesOffset, $servicesPerPage);
} else {
    $entriesCount = count($entries);
    $serviceRowsCount = count($serviceRows);
}

$buildPageUrl = static function (array $overrides = []): string {
    $params = $_GET;
    unset($params['print']);
    foreach ($overrides as $key => $value) {
        if ($value === null) {
            unset($params[$key]);
        } else {
            $params[$key] = $value;
        }
    }

    return '?' . http_build_query($params);
};

$printSubtitle = 'كشف حساب ' . ($type === 'supplier' ? 'مورد' : 'عميل');
if (!empty($entity['name'])) {
    $printSubtitle .= ' | ' . $entity['name'];
}
if ($dateFrom !== '' || $dateTo !== '') {
    $printSubtitle .= ' | من ' . ($dateFrom !== '' ? $dateFrom : 'البداية') . ' إلى ' . ($dateTo !== '' ? $dateTo : 'اليوم');
}
if ($type === 'customer') {
    $printSubtitle .= $openOnly === 1 ? ' | المفتوح فقط' : ' | كل الحركة';
}

if ($isPrintMode) {
    render_report_print_header($page_title, $printSubtitle, [
        'compact' => true,
        'page_margin' => '5mm',
        'show_toolbar' => false,
        'pdf_filename' => 'statement-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($entity['name'] ?? $type)) . '.pdf',
    ]);

    if (!empty($entity) && $summary) {
        render_report_hero(
            $type === 'customer' ? 'كشف حساب عميل' : 'كشف حساب مورد',
            $type === 'customer' ? 'كشف حساب عميل' : 'كشف حساب مورد',
            $type === 'customer'
                ? 'هذا التقرير يعرض الذمم المفتوحة والحركة المالية وتفاصيل السيارات والخدمات للعميل بشكل مناسب للطباعة والأرشفة.'
                : 'هذا التقرير يعرض المشتريات والدفعات والحركة المالية للمورد بشكل منظم وواضح للطباعة.',
            [
                ['label' => $type === 'customer' ? 'اسم العميل' : 'اسم المورد', 'value' => report_print_escape($entity['name'] ?? '-')],
                ['label' => 'الفترة', 'value' => report_print_escape(($dateFrom !== '' ? $dateFrom : 'البداية') . ' - ' . ($dateTo !== '' ? $dateTo : 'اليوم'))],
                ['label' => 'نطاق العرض', 'value' => report_print_escape($type === 'customer' ? ($openOnly === 1 ? 'الذمم المفتوحة فقط' : 'كل الحركة') : 'كل الحركة')],
            ],
            'report-doc'
        );

        ob_start();
        ?>
        <div class="report-doc__stats">
            <?php
            render_report_stat($type === 'customer' ? 'إجمالي الخدمات' : 'إجمالي المشتريات', number_format((float) ($summary['total_amount'] ?? 0), 2) . ' ر.س', 'القيمة الإجمالية خلال النطاق المحدد', false, 'report-doc');
            render_report_stat('إجمالي المسدد', number_format((float) ($summary['total_paid'] ?? 0), 2) . ' ر.س', 'الدفعات المسجلة فعليًا', false, 'report-doc');
            render_report_stat('الرصيد المتبقي', number_format((float) ($summary['total_remaining'] ?? 0), 2) . ' ر.س', (float) ($summary['total_remaining'] ?? 0) > 0 ? 'يتطلب متابعة أو تحصيل' : 'لا يوجد رصيد مفتوح', (float) ($summary['total_remaining'] ?? 0) > 0, 'report-doc');
            render_report_stat('عدد الحركات', (string) (int) $entriesCount, 'فواتير ودفعات ضمن التقرير', false, 'report-doc');
            ?>
        </div>
        <?php
        $statsHtml = ob_get_clean();
        render_report_section('ملخص الحساب', 'أهم المؤشرات المالية', $statsHtml, 'report-doc');

        if ($type === 'customer') {
            ob_start();
            ?>
            <div class="report-doc__table-wrap">
                <?php if ($serviceRows): ?>
                    <table class="report-doc__table">
                        <thead>
                            <tr>
                                <th>رقم الفاتورة</th>
                                <th>التاريخ</th>
                                <th>اسم السيارة</th>
                                <th>رقم اللوحة</th>
                                <th>نوع السيارة</th>
                                <th>نوع الخدمة</th>
                                <th>السعر</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($serviceRows as $row): ?>
                                <tr>
                                    <td><?php echo report_print_escape($row['invoice_number']); ?></td>
                                    <td><?php echo report_print_escape($row['invoice_date']); ?></td>
                                    <td><?php echo report_print_escape($row['car_name']); ?></td>
                                    <td><?php echo report_print_escape($row['plate_number']); ?></td>
                                    <td><?php echo report_print_escape($row['car_type']); ?></td>
                                    <td><?php echo report_print_escape($row['service_name']); ?></td>
                                    <td><?php echo number_format((float) $row['service_price'], 2); ?> ر.س</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="6">إجمالي الخدمات الظاهرة</th>
                                <td><?php echo number_format((float) $serviceTotals['services_total'], 2); ?> ر.س</td>
                            </tr>
                            <tr>
                                <th colspan="6">إجمالي الرصيد المتبقي</th>
                                <td class="is-danger"><?php echo number_format((float) $serviceTotals['remaining_total'], 2); ?> ر.س</td>
                            </tr>
                        </tfoot>
                    </table>
                <?php else: ?>
                    <?php render_report_note('لا توجد تفاصيل خدمات ضمن هذا النطاق.', 'report-doc'); ?>
                <?php endif; ?>
            </div>
            <?php
            $servicesHtml = ob_get_clean();
            render_report_section('تفاصيل السيارات والخدمات', 'جدول تفصيلي مناسب للتسليم والأرشفة', $servicesHtml, 'report-doc');
        }

        ob_start();
        ?>
        <div class="report-doc__table-wrap">
            <?php if ($entries): ?>
                <table class="report-doc__table">
                    <thead>
                        <tr>
                            <th>النوع</th>
                            <th>التاريخ</th>
                            <th>المرجع</th>
                            <th>الوصف</th>
                            <th>مدين</th>
                            <th>دائن / مدفوع</th>
                            <th>المتبقي</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($entries as $entry): ?>
                            <?php $remaining = (float) ($entry['remaining_amount'] ?? $entry['remaining_credit'] ?? 0); ?>
                            <tr>
                                <td><?php echo report_print_escape($entry['entry_type'] === 'payment' ? 'دفعة' : ($type === 'customer' ? 'فاتورة' : 'شراء')); ?></td>
                                <td><?php echo report_print_escape($entry['entry_date']); ?></td>
                                <td><?php echo report_print_escape($entry['reference_no']); ?></td>
                                <td><?php echo report_print_escape($entry['notes'] ?: '-'); ?></td>
                                <td><?php echo number_format((float) $entry['debit_amount'], 2); ?> ر.س</td>
                                <td><?php echo number_format((float) $entry['credit_amount'], 2); ?> ر.س</td>
                                <td class="<?php echo $remaining > 0 ? 'is-danger' : 'is-good'; ?>"><?php echo number_format($remaining, 2); ?> ر.س</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <?php render_report_note('لا توجد حركة ضمن هذا النطاق.', 'report-doc'); ?>
            <?php endif; ?>
        </div>
        <?php
        $entriesHtml = ob_get_clean();
        render_report_section('الحركة المالية', 'الفواتير والدفعات مرتبة زمنيًا', $entriesHtml, 'report-doc');
    } else {
        render_report_note('اختر العميل أو المورد لعرض كشف الحساب.', 'report-doc');
    }

    render_report_print_footer(true, ['compact' => true, 'show_toolbar' => false]);
    return;
}

if ($isPrintMode) {
    render_report_print_header($page_title, $printSubtitle, [
        'compact' => true,
        'show_toolbar' => false,
        'page_margin' => '5mm',
        'pdf_filename' => 'customer-statement-' . ($type ?? 'summary') . '.pdf',
    ]);
} else {
    include '../../includes/header.php';
}
?>
<?php if ($isPrintMode): ?>
<style>
@page {
    size: A4;
    margin: 8mm;
}
.print-shell {
    max-width: 1000px;
    padding: 0;
}
.print-toolbar,
.print-header .print-subtitle,
.print-meta {
    display: none !important;
}
.prof-report {
    color: #14213d;
}
.prof-hero {
    border: 1px solid #d8e2ef;
    border-radius: 22px;
    overflow: hidden;
    margin-bottom: 10px;
    background: linear-gradient(135deg, #1E1F35 0%, #5A6DB5 58%, #eef6fb 58%, #f8fbfd 100%);
}
.prof-hero__inner {
    display: grid;
    grid-template-columns: 1.15fr .85fr;
    gap: 0;
}
.prof-hero__main {
    padding: 14px 16px;
    color: #fff;
}
.prof-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255,255,255,.16);
    border: 1px solid rgba(255,255,255,.22);
    border-radius: 999px;
    padding: 6px 12px;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 14px;
}
.prof-title {
    font-size: 31px;
    font-weight: 800;
    margin: 0 0 10px;
}
.prof-desc {
    margin: 0;
    line-height: 1.9;
    color: rgba(255,255,255,.92);
    font-size: 14px;
}
.prof-hero__side {
    padding: 14px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.prof-side-card {
    background: rgba(255,255,255,.92);
    border: 1px solid #d9e7f1;
    border-radius: 18px;
    padding: 14px 16px;
    margin-bottom: 12px;
}
.prof-side-card:last-child {
    margin-bottom: 0;
}
.prof-side-label {
    color: #607087;
    font-size: 12px;
    margin-bottom: 6px;
}
.prof-side-value {
    font-size: 19px;
    font-weight: 800;
    color: #14213d;
}
.prof-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 10px;
}
.prof-stat {
    border: 1px solid #dde7f2;
    border-radius: 18px;
    background: #fff;
    padding: 10px 12px;
    min-height: 88px;
}
.prof-stat__label {
    color: #607087;
    font-size: 12px;
    margin-bottom: 10px;
}
.prof-stat__value {
    font-size: 24px;
    font-weight: 800;
    color: #14213d;
}
.prof-stat__value--danger {
    color: #b42318;
}
.prof-stat__sub {
    margin-top: 8px;
    color: #6b7d93;
    font-size: 12px;
}
.prof-section {
    border: 1px solid #dde7f2;
    border-radius: 20px;
    background: #fff;
    overflow: hidden;
    margin-bottom: 10px;
    break-inside: avoid;
}
.prof-section__head {
    padding: 14px 18px;
    background: linear-gradient(180deg, #f8fbfd 0%, #eef4f8 100%);
    border-bottom: 1px solid #dde7f2;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.prof-section__title {
    font-size: 17px;
    font-weight: 800;
    margin: 0;
}
.prof-section__hint {
    color: #6c7b8e;
    font-size: 12px;
}
.prof-table-wrap {
    padding: 10px 12px 14px;
}
.prof-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 12.5px;
}
.prof-table thead th {
    background: #143b63;
    color: #fff;
    padding: 10px 8px;
    font-weight: 700;
    border: 0;
    white-space: nowrap;
}
.prof-table thead th:first-child {
    border-top-right-radius: 12px;
}
.prof-table thead th:last-child {
    border-top-left-radius: 12px;
}
.prof-table tbody td,
.prof-table tfoot td,
.prof-table tfoot th {
    padding: 9px 8px;
    border-bottom: 1px solid #e8eef5;
    vertical-align: middle;
}
.prof-table tbody tr:nth-child(even) td {
    background: #fafcfe;
}
.prof-table tfoot th,
.prof-table tfoot td {
    background: #f5f8fb;
    font-weight: 800;
}
.prof-table .is-danger {
    color: #b42318;
    font-weight: 800;
}
.prof-table .is-good {
    color: #027a48;
    font-weight: 800;
}
.prof-note {
    border: 1px dashed #b8cadf;
    border-radius: 18px;
    padding: 10px 12px;
    background: #fbfdff;
    color: #455468;
    line-height: 1.9;
    font-size: 12px;
}
@media print {
    .institution-header {
        margin-bottom: 10px !important;
    }
    .print-header {
        margin-bottom: 10px !important;
        padding-bottom: 0 !important;
    }
    .print-title {
        font-size: 24px !important;
        margin-bottom: 0 !important;
    }
    .prof-section,
    .prof-stat,
    .prof-side-card,
    .prof-hero {
        box-shadow: none !important;
    }
    .prof-table thead {
        display: table-header-group;
    }
    .prof-table tr,
    .prof-section,
    .prof-grid,
    .prof-note {
        break-inside: avoid;
    }
}
</style>
<div class="prof-report">
    <?php if (!empty($entity) && $summary): ?>
        <section class="prof-hero">
            <div class="prof-hero__inner">
                <div class="prof-hero__main">
                    <div class="prof-eyebrow">نسخة طباعة احترافية</div>
                    <h2 class="prof-title"><?php echo $type === 'customer' ? 'كشف حساب عميل' : 'كشف حساب مورد'; ?></h2>
                    <p class="prof-desc">
                        <?php if ($type === 'customer'): ?>
                            هذا التقرير يعرض الذمم المفتوحة والحركة المالية وتفاصيل السيارات والخدمات للعميل بشكل مناسب للطباعة والأرشفة.
                        <?php else: ?>
                            هذا التقرير يعرض المشتريات والدفعات والحركة المالية للمورد بشكل منظم وواضح للطباعة.
                        <?php endif; ?>
                    </p>
                </div>
                <div class="prof-hero__side">
                    <div class="prof-side-card">
                        <div class="prof-side-label"><?php echo $type === 'customer' ? 'اسم العميل' : 'اسم المورد'; ?></div>
                        <div class="prof-side-value"><?php echo htmlspecialchars($entity['name'] ?? '-'); ?></div>
                    </div>
                    <div class="prof-side-card">
                        <div class="prof-side-label">الفترة</div>
                        <div class="prof-side-value" style="font-size:16px;"><?php echo htmlspecialchars(($dateFrom !== '' ? $dateFrom : 'البداية') . ' - ' . ($dateTo !== '' ? $dateTo : 'اليوم')); ?></div>
                    </div>
                    <?php if ($type === 'customer'): ?>
                        <div class="prof-side-card">
                            <div class="prof-side-label">نطاق العرض</div>
                            <div class="prof-side-value" style="font-size:16px;"><?php echo $openOnly === 1 ? 'الذمم المفتوحة فقط' : 'كل الحركة'; ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="prof-grid">
            <div class="prof-stat">
                <div class="prof-stat__label"><?php echo $type === 'customer' ? 'إجمالي الخدمات' : 'إجمالي المشتريات'; ?></div>
                <div class="prof-stat__value"><?php echo number_format((float) ($summary['total_amount'] ?? 0), 2); ?> ر.س</div>
                <div class="prof-stat__sub">القيمة الإجمالية خلال النطاق المحدد</div>
            </div>
            <div class="prof-stat">
                <div class="prof-stat__label">إجمالي المسدد</div>
                <div class="prof-stat__value"><?php echo number_format((float) ($summary['total_paid'] ?? 0), 2); ?> ر.س</div>
                <div class="prof-stat__sub">الدفعات المسجلة فعليًا</div>
            </div>
            <div class="prof-stat">
                <div class="prof-stat__label">الرصيد المتبقي</div>
                <div class="prof-stat__value prof-stat__value--danger"><?php echo number_format((float) ($summary['total_remaining'] ?? 0), 2); ?> ر.س</div>
                <div class="prof-stat__sub"><?php echo (float) ($summary['total_remaining'] ?? 0) > 0 ? 'يتطلب متابعة أو تحصيل' : 'لا يوجد رصيد مفتوح'; ?></div>
            </div>
            <div class="prof-stat">
                <div class="prof-stat__label">عدد الحركات</div>
                <div class="prof-stat__value"><?php echo number_format((float) $entriesCount, 0); ?></div>
                <div class="prof-stat__sub">فواتير ودفعات ضمن التقرير</div>
            </div>
        </section>

        <?php if ($type === 'customer'): ?>
            <section class="prof-section">
                <div class="prof-section__head">
                    <h3 class="prof-section__title">تفاصيل السيارات والخدمات</h3>
                    <div class="prof-section__hint">جدول تفصيلي مناسب للتسليم والأرشفة</div>
                </div>
                <div class="prof-table-wrap">
                    <?php if ($serviceRows): ?>
                        <table class="prof-table">
                            <thead>
                                <tr>
                                    <th>رقم الفاتورة</th>
                                    <th>التاريخ</th>
                                    <th>اسم السيارة</th>
                                    <th>رقم اللوحة</th>
                                    <th>نوع السيارة</th>
                                    <th>نوع الخدمة</th>
                                    <th>السعر</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($serviceRows as $row): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['invoice_number']); ?></td>
                                        <td><?php echo htmlspecialchars($row['invoice_date']); ?></td>
                                        <td><?php echo htmlspecialchars($row['car_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['plate_number']); ?></td>
                                        <td><?php echo htmlspecialchars($row['car_type']); ?></td>
                                        <td><?php echo htmlspecialchars($row['service_name']); ?></td>
                                        <td><?php echo number_format((float) $row['service_price'], 2); ?> ر.س</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="6">إجمالي الخدمات الظاهرة</th>
                                    <td><?php echo number_format((float) $serviceTotals['services_total'], 2); ?> ر.س</td>
                                </tr>
                                <tr>
                                    <th colspan="6">إجمالي الرصيد المتبقي</th>
                                    <td class="is-danger"><?php echo number_format((float) $serviceTotals['remaining_total'], 2); ?> ر.س</td>
                                </tr>
                            </tfoot>
                        </table>
                    <?php else: ?>
                        <div class="prof-note">لا توجد تفاصيل خدمات ضمن هذا النطاق.</div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="prof-section prof-finance">
            <div class="prof-section__head">
                <h3 class="prof-section__title">الحركة المالية</h3>
                <div class="prof-section__hint">الفواتير والدفعات مرتبة زمنيًا</div>
            </div>
            <div class="prof-table-wrap">
                <?php if ($entries): ?>
                    <table class="prof-table">
                        <thead>
                            <tr>
                                <th>النوع</th>
                                <th>التاريخ</th>
                                <th>المرجع</th>
                                <th>الوصف</th>
                                <th>مدين</th>
                                <th>دائن / مدفوع</th>
                                <th>المتبقي</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($entries as $entry): ?>
                                <?php $remaining = (float) ($entry['remaining_amount'] ?? $entry['remaining_credit'] ?? 0); ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($entry['entry_type'] === 'payment' ? 'دفعة' : ($type === 'customer' ? 'فاتورة' : 'شراء')); ?></td>
                                    <td><?php echo htmlspecialchars($entry['entry_date']); ?></td>
                                    <td><?php echo htmlspecialchars($entry['reference_no']); ?></td>
                                    <td><?php echo htmlspecialchars($entry['notes'] ?: '-'); ?></td>
                                    <td><?php echo number_format((float) $entry['debit_amount'], 2); ?> ر.س</td>
                                    <td><?php echo number_format((float) $entry['credit_amount'], 2); ?> ر.س</td>
                                    <td class="<?php echo $remaining > 0 ? 'is-danger' : 'is-good'; ?>"><?php echo number_format($remaining, 2); ?> ر.س</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="prof-note">لا توجد حركة ضمن هذا النطاق.</div>
                <?php endif; ?>
            </div>
        </section>

    <?php else: ?>
        <div class="prof-note">اختر العميل أو المورد لعرض كشف الحساب.</div>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="container-fluid">
    <div class="card mb-4"><div class="card-body"><form method="GET" class="row g-3 align-items-end">
        <div class="col-md-2"><label class="form-label">نوع الكشف</label><select name="type" class="form-select" onchange="this.form.submit()"><option value="customer" <?php echo $type==='customer'?'selected':''; ?>>عميل</option><option value="supplier" <?php echo $type==='supplier'?'selected':''; ?>>مورد</option></select></div>
        <div class="col-md-4 <?php echo $type==='customer' ? '' : 'd-none'; ?>" id="customerSelectWrap"><label class="form-label">العميل</label><select name="customer_id" class="form-select"><option value="0">اختر العميل</option><?php foreach ($customers as $customer): ?><option value="<?php echo (int)$customer['id']; ?>" <?php echo $customerId === (int)$customer['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($customer['name']); ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4 <?php echo $type==='supplier' ? '' : 'd-none'; ?>" id="supplierSelectWrap"><label class="form-label">المورد</label><select name="supplier_id" class="form-select"><option value="0">اختر المورد</option><?php foreach ($suppliers as $supplier): ?><option value="<?php echo (int)$supplier['id']; ?>" <?php echo $supplierId === (int)$supplier['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($supplier['name']); ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">من</label><input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>"></div>
        <div class="col-md-2"><label class="form-label">إلى</label><input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>"></div>
        <div class="col-md-2 <?php echo $type==='customer' ? '' : 'd-none'; ?>" id="openOnlyWrap"><label class="form-label">عرض الحركة</label><select name="open_only" class="form-select"><option value="1" <?php echo $openOnly===1?'selected':''; ?>>الذمم المفتوحة فقط</option><option value="0" <?php echo $openOnly===0?'selected':''; ?>>كل الحركة</option></select></div>
        <div class="col-md-1"><button type="submit" class="btn btn-primary w-100">عرض</button></div>
        <div class="col-md-1"><a class="btn btn-outline-success w-100" href="<?php echo htmlspecialchars($buildPageUrl(['print' => 1, 'pdf' => null])); ?>" target="_blank">طباعة</a></div>
    </form></div></div>

    <?php if (!empty($entity) && $summary): ?>
    <div class="row mb-4">
        <div class="col-md-4 mb-3"><div class="card h-100"><div class="card-body"><div class="text-muted mb-2"><?php echo $type === 'customer' ? 'العميل' : 'المورد'; ?></div><div class="h4 mb-0"><?php echo htmlspecialchars($entity['name']); ?></div></div></div></div>
        <div class="col-md-4 mb-3"><div class="card h-100"><div class="card-body"><div class="text-muted mb-2"><?php echo $type === 'customer' ? 'إجمالي الخدمات' : 'إجمالي المشتريات'; ?></div><div class="h4 mb-0"><?php echo number_format((float)$summary['total_amount'],2); ?> ر.س</div></div></div></div>
        <div class="col-md-4 mb-3"><div class="card h-100"><div class="card-body"><div class="text-muted mb-2">الرصيد المتبقي</div><div class="h4 mb-0 text-danger"><?php echo number_format((float)$summary['total_remaining'],2); ?> ر.س</div></div></div></div>
    </div>
    <?php if ($type === 'customer' && (float) ($summary['total_remaining'] ?? 0) > 0): ?>
        <div class="mb-3">
            <a class="btn btn-success" href="../customers/settlement.php?customer_id=<?php echo (int) $customerId; ?>">
                <i class="fas fa-money-check-dollar"></i>
                <span>سداد المديونية لهذا العميل</span>
            </a>
        </div>
    <?php endif; ?>

    <?php if ($type === 'customer'): ?>
    <div class="card mb-4">
        <div class="card-header">تفاصيل السيارات والخدمات</div>
        <div class="card-body">
            <?php if ($serviceRows): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>رقم الفاتورة</th>
                                <th>التاريخ</th>
                                <th>اسم السيارة</th>
                                <th>رقم اللوحة</th>
                                <th>نوع السيارة</th>
                                <th>نوع الخدمة</th>
                                <th>السعر</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($serviceRows as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['invoice_number']); ?></td>
                                    <td><?php echo htmlspecialchars($row['invoice_date']); ?></td>
                                    <td><?php echo htmlspecialchars($row['car_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['plate_number']); ?></td>
                                    <td><?php echo htmlspecialchars($row['car_type']); ?></td>
                                    <td><?php echo htmlspecialchars($row['service_name']); ?></td>
                                    <td><?php echo number_format((float) $row['service_price'], 2); ?> ر.س</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="6" class="text-start">إجمالي الخدمات الظاهرة</th>
                                <th><?php echo number_format((float) $serviceTotals['services_total'], 2); ?> ر.س</th>
                            </tr>
                            <tr>
                                <th colspan="6" class="text-start">إجمالي الرصيد المتبقي</th>
                                <th class="text-danger"><?php echo number_format((float) $serviceTotals['remaining_total'], 2); ?> ر.س</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <?php if ($serviceRowsCount > $servicesPerPage): ?>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                        <small class="text-muted">عرض <?php echo count($serviceRows); ?> من أصل <?php echo $serviceRowsCount; ?> خدمة.</small>
                        <nav>
                            <ul class="pagination pagination-sm mb-0">
                                <?php for ($page = 1, $totalPages = (int) ceil($serviceRowsCount / $servicesPerPage); $page <= $totalPages; $page++): ?>
                                    <li class="page-item <?php echo $page === $servicesPage ? 'active' : ''; ?>">
                                        <a class="page-link" href="<?php echo htmlspecialchars($buildPageUrl(['services_page' => $page])); ?>"><?php echo $page; ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="text-center text-muted py-4">لا توجد تفاصيل خدمات ضمن هذا النطاق.</div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="card"><div class="card-header">حركة الحساب</div><div class="card-body">
        <?php if ($entries): ?><div class="table-responsive"><table class="table table-hover"><thead><tr><th>النوع</th><th>التاريخ</th><th>المرجع</th><th>الوصف</th><th>مدين</th><th>دائن / مدفوع</th><th>المتبقي</th></tr></thead><tbody>
        <?php foreach ($entries as $entry): ?><tr><td><?php echo htmlspecialchars($entry['entry_type'] === 'payment' ? 'دفعة' : ($type === 'customer' ? 'فاتورة' : 'شراء')); ?></td><td><?php echo htmlspecialchars($entry['entry_date']); ?></td><td><?php echo htmlspecialchars($entry['reference_no']); ?></td><td><?php echo htmlspecialchars($entry['notes'] ?: '-'); ?></td><td><?php echo number_format((float)$entry['debit_amount'],2); ?> ر.س</td><td><?php echo number_format((float)$entry['credit_amount'],2); ?> ر.س</td><td class="text-danger"><?php echo number_format((float)($entry['remaining_amount'] ?? $entry['remaining_credit'] ?? 0),2); ?> ر.س</td></tr><?php endforeach; ?>
        </tbody></table></div>
        <?php if ($entriesCount > $entriesPerPage): ?>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                <small class="text-muted">عرض <?php echo count($entries); ?> من أصل <?php echo $entriesCount; ?> حركة.</small>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <?php for ($page = 1, $totalPages = (int) ceil($entriesCount / $entriesPerPage); $page <= $totalPages; $page++): ?>
                            <li class="page-item <?php echo $page === $entriesPage ? 'active' : ''; ?>">
                                <a class="page-link" href="<?php echo htmlspecialchars($buildPageUrl(['entries_page' => $page])); ?>"><?php echo $page; ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
        <?php else: ?><div class="text-center text-muted py-4">لا توجد حركة ضمن هذا النطاق.</div><?php endif; ?>
    </div></div>
    <?php else: ?><div class="text-center text-muted py-5">اختر العميل أو المورد لعرض كشف الحساب.</div><?php endif; ?>
</div>
<script>
const typeSelect = document.querySelector('select[name="type"]');
if (typeSelect) {
    typeSelect.addEventListener('change', function() {
        document.getElementById('customerSelectWrap').classList.toggle('d-none', this.value !== 'customer');
        document.getElementById('supplierSelectWrap').classList.toggle('d-none', this.value !== 'supplier');
        document.getElementById('openOnlyWrap').classList.toggle('d-none', this.value !== 'customer');
    });
}
</script>
<?php endif; ?>
<?php
if ($isPrintMode) {
    render_report_print_footer(true, [
        'compact' => true,
        'show_toolbar' => false,
        'page_margin' => '5mm',
    ]);
} else {
    include '../../includes/footer.php';
}
?>
