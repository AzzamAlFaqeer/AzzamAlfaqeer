<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';
require_once '../../includes/report_print.php';

require_permission('customers');

if (!isset($_GET['pdf'])) {
    $_GET['pdf'] = '1';
}

$id = (int) ($_GET['id'] ?? 0);
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$tenantId = current_tenant_id();

if ($id <= 0) {
    exit('العميل غير موجود');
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
        exit('العميل غير موجود');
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
            COALESCE(SUM(i.total_amount), 0) AS total_services,
            COALESCE(SUM(i.cash_paid + i.network_paid), 0) AS total_paid,
            COALESCE(SUM(i.remaining_credit), 0) AS total_due
        FROM invoices i
        WHERE {$whereSql}
    ");
    $statsStmt->execute($params);
    $stats = $statsStmt->fetch();

    $invoiceStmt = $pdo->prepare("
        SELECT
            i.invoice_number,
            DATE(i.invoice_date) AS invoice_date,
            i.total_amount,
            i.cash_paid,
            i.network_paid,
            i.remaining_credit,
            cc.car_name,
            cc.plate_number
        FROM invoices i
        LEFT JOIN customer_cars cc ON cc.id = i.customer_car_id
        WHERE {$whereSql}
        ORDER BY i.invoice_date DESC
    ");
    $invoiceStmt->execute($params);
    $rows = $invoiceStmt->fetchAll();
} catch (PDOException $e) {
    exit('حدث خطأ: ' . $e->getMessage());
}

$subtitle = 'اسم العميل: ' . ($customer['name'] ?? '-');
if ($dateFrom || $dateTo) {
    $subtitle .= ' | الفترة: ' . ($dateFrom ?: 'من البداية') . ' - ' . ($dateTo ?: 'حتى اليوم');
}
render_report_print_header('تقرير العميل', $subtitle, [
    'compact' => true,
    'page_margin' => '5mm',
    'show_toolbar' => false,
    'pdf_filename' => 'customer-report-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($customer['name'] ?? 'customer')) . '.pdf',
]);

render_report_hero(
    'تقرير عميل',
    'تقرير العميل',
    'نسخة مهيأة للطباعة تعرض حركة العميل وخلاصة الخدمات والمبالغ المسددة والمتبقية بشكل واضح ومختصر.',
    [
        ['label' => 'اسم العميل', 'value' => report_print_escape($customer['name'] ?: '-')],
        ['label' => 'الجوال', 'value' => report_print_escape($customer['phone'] ?: '-')],
        ['label' => 'الفترة', 'value' => report_print_escape(($dateFrom ?: 'من البداية') . ' - ' . ($dateTo ?: 'حتى اليوم'))],
    ]
);

ob_start();
?>
<div class="report-doc__stats">
    <?php
    render_report_stat('إجمالي الخدمات', number_format((float) $stats['total_services'], 2) . ' ر.س', 'قيمة الفواتير المجمعة');
    render_report_stat('إجمالي السداد', number_format((float) $stats['total_paid'], 2) . ' ر.س', 'المدفوعات المسجلة');
    render_report_stat('المتبقي', number_format((float) $stats['total_due'], 2) . ' ر.س', 'الرصيد المتبقي', (float) $stats['total_due'] > 0);
    render_report_stat('عدد العمليات', (string) count($rows), 'الفواتير المرتبطة');
    ?>
</div>
<?php
$statsHtml = ob_get_clean();
render_report_section('الملخص', 'أهم الأرقام في لمحة واحدة', $statsHtml, 'report-doc');

ob_start();
?>
<div class="report-doc__grid">
    <?php
    render_report_meta_card('اسم العميل', report_print_escape($customer['name'] ?: '-'));
    render_report_meta_card('الجوال', report_print_escape($customer['phone'] ?: '-'));
    render_report_meta_card('البريد', report_print_escape($customer['email'] ?: '-'));
    render_report_meta_card('العنوان', nl2br(report_print_escape($customer['address'] ?: '-')));
    ?>
</div>
<?php
$metaHtml = ob_get_clean();
render_report_section('بيانات العميل', 'الهوية الأساسية للعميل', $metaHtml, 'report-doc');

ob_start();
?>
<div class="report-doc__table-wrap">
    <?php if ($rows): ?>
        <table class="report-doc__table">
            <thead>
                <tr>
                    <th>رقم الفاتورة</th>
                    <th>التاريخ</th>
                    <th>اسم السيارة</th>
                    <th>اللوحة</th>
                    <th>الإجمالي</th>
                    <th>المدفوع</th>
                    <th>المتبقي</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?php echo report_print_escape($row['invoice_number'] ?: '-'); ?></td>
                        <td><?php echo report_print_escape($row['invoice_date'] ?: '-'); ?></td>
                        <td><?php echo report_print_escape($row['car_name'] ?: '-'); ?></td>
                        <td><?php echo report_print_escape($row['plate_number'] ?: '-'); ?></td>
                        <td><?php echo number_format((float) $row['total_amount'], 2); ?> ر.س</td>
                        <td><?php echo number_format((float) ($row['cash_paid'] + $row['network_paid']), 2); ?> ر.س</td>
                        <td class="<?php echo (float) $row['remaining_credit'] > 0 ? 'is-danger' : 'is-good'; ?>"><?php echo number_format((float) $row['remaining_credit'], 2); ?> ر.س</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <?php render_report_note('لا توجد عمليات لهذا العميل ضمن الفترة المحددة.', 'report-doc'); ?>
    <?php endif; ?>
</div>
<?php
$rowsHtml = ob_get_clean();
render_report_section('تفاصيل العمليات', 'الفواتير والمدفوعات المرتبطة بالعميل', $rowsHtml, 'report-doc');

render_report_print_footer(true, ['compact' => true, 'show_toolbar' => false]);
