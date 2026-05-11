<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';
require_once '../../includes/report_print.php';

require_permission('suppliers');

if (!isset($_GET['pdf'])) {
    $_GET['pdf'] = '1';
}

$tenantId = current_tenant_id();
$supplierId = (int) ($_GET['id'] ?? 0);
if ($supplierId <= 0) {
    exit('المورد غير موجود');
}

$supplierSql = "SELECT * FROM suppliers WHERE id = ?";
$supplierParams = [$supplierId];
if (column_exists($pdo, 'suppliers', 'tenant_id')) {
    $supplierSql .= " AND tenant_id = ?";
    $supplierParams[] = $tenantId;
}
$stmt = $pdo->prepare($supplierSql);
$stmt->execute($supplierParams);
$supplier = $stmt->fetch();
if (!$supplier) {
    exit('المورد غير موجود');
}

$summarySql = "
    SELECT
        COALESCE(SUM(total_amount), 0) AS total_purchases,
        COALESCE(SUM(cash_paid + network_paid), 0) AS total_paid,
        COALESCE(SUM(remaining_amount), 0) AS outstanding_amount
    FROM purchases
    WHERE supplier_id = ?";
$summaryParams = [$supplierId];
if (column_exists($pdo, 'purchases', 'tenant_id')) {
    $summarySql .= " AND tenant_id = ?";
    $summaryParams[] = $tenantId;
}
$summaryStmt = $pdo->prepare($summarySql);
$summaryStmt->execute($summaryParams);
$summary = $summaryStmt->fetch();

$statementSql = "
    SELECT 'purchase' AS entry_type, purchase_date AS entry_date, purchase_number AS reference_no,
           total_amount AS debit_amount, (cash_paid + network_paid) AS credit_amount,
           remaining_amount, notes
    FROM purchases
    WHERE supplier_id = ?";
$statementParams = [$supplierId];
if (column_exists($pdo, 'purchases', 'tenant_id')) {
    $statementSql .= " AND tenant_id = ?";
    $statementParams[] = $tenantId;
}
$statementSql .= "
    UNION ALL
    SELECT 'payment' AS entry_type, DATE(payment_date) AS entry_date, payment_number AS reference_no,
           0 AS debit_amount, amount AS credit_amount,
           0 AS remaining_amount, notes
    FROM supplier_payments
    WHERE supplier_id = ?";
$statementParams[] = $supplierId;
if (column_exists($pdo, 'supplier_payments', 'tenant_id')) {
    $statementSql .= " AND tenant_id = ?";
    $statementParams[] = $tenantId;
}
$statementSql .= "
    ORDER BY entry_date ASC, reference_no ASC";
$statementStmt = $pdo->prepare($statementSql);
$statementStmt->execute($statementParams);
$entries = $statementStmt->fetchAll();

$supplierName = (string) ($supplier['name'] ?? '-');
render_report_print_header('كشف حساب المورد', 'اسم المورد: ' . $supplierName, [
    'compact' => true,
    'page_margin' => '5mm',
    'show_toolbar' => false,
    'pdf_filename' => 'supplier-statement-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', $supplierName) . '.pdf',
]);

render_report_hero(
    'كشف حساب احترافي',
    'كشف حساب المورد',
    'عرض موحد للمشتريات والدفعات والرصيد المستحق على المورد بشكل منظم مناسب للطباعة والأرشفة.',
    [
        ['label' => 'اسم المورد', 'value' => report_print_escape($supplierName)],
        ['label' => 'المسؤول', 'value' => report_print_escape($supplier['contact_person'] ?: '-')],
        ['label' => 'الجوال', 'value' => report_print_escape($supplier['phone'] ?: '-')],
    ]
);

ob_start();
?>
<div class="report-doc__stats">
    <?php
    render_report_stat('إجمالي المشتريات', number_format((float) $summary['total_purchases'], 2) . ' ر.س', 'فاتورة الشراء المتراكمة');
    render_report_stat('إجمالي المدفوع', number_format((float) $summary['total_paid'], 2) . ' ر.س', 'إجمالي دفعات المورد');
    render_report_stat('الرصيد المستحق', number_format((float) $summary['outstanding_amount'], 2) . ' ر.س', 'المتبقي الواجب سداده', (float) $summary['outstanding_amount'] > 0);
    render_report_stat('عدد الحركات', (string) count($entries), 'مشتريات ودفعات مسجلة');
    ?>
</div>
<?php
$statsHtml = ob_get_clean();
render_report_section('ملخص المورد', 'الأرقام الرئيسية في لقطة واحدة', $statsHtml, 'report-doc');

ob_start();
?>
<div class="report-doc__grid">
    <?php
    render_report_meta_card('اسم المورد', report_print_escape($supplierName));
    render_report_meta_card('المسؤول', report_print_escape($supplier['contact_person'] ?: '-'));
    render_report_meta_card('الجوال', report_print_escape($supplier['phone'] ?: '-'));
    render_report_meta_card('البريد', report_print_escape($supplier['email'] ?: '-'));
    render_report_meta_card('العنوان', nl2br(report_print_escape($supplier['address'] ?: '-')));
    render_report_meta_card('الحالة', report_print_escape(get_status_name($supplier['status'] ?? '')));
    ?>
</div>
<?php
$metaHtml = ob_get_clean();
render_report_section('بيانات المورد', 'معلومات تعريفية أساسية', $metaHtml, 'report-doc');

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
                    <th>إجمالي العملية</th>
                    <th>المدفوع</th>
                    <th>المتبقي</th>
                    <th>ملاحظات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($entries as $entry): ?>
                    <tr>
                        <td><?php echo report_print_escape($entry['entry_type'] === 'purchase' ? 'فاتورة شراء' : 'دفعة مورد'); ?></td>
                        <td><?php echo report_print_escape($entry['entry_date']); ?></td>
                        <td><?php echo report_print_escape($entry['reference_no']); ?></td>
                        <td><?php echo number_format((float) $entry['debit_amount'], 2); ?> ر.س</td>
                        <td><?php echo number_format((float) $entry['credit_amount'], 2); ?> ر.س</td>
                        <td class="<?php echo (float) $entry['remaining_amount'] > 0 ? 'is-danger' : 'is-good'; ?>"><?php echo number_format((float) $entry['remaining_amount'], 2); ?> ر.س</td>
                        <td><?php echo report_print_escape($entry['notes'] ?: '-'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <?php render_report_note('لا توجد حركات مسجلة لهذا المورد.', 'report-doc'); ?>
    <?php endif; ?>
</div>
<?php
$entriesHtml = ob_get_clean();
render_report_section('الحركة المالية للمورد', 'جميع العمليات مرتبة زمنيًا', $entriesHtml, 'report-doc');

render_report_print_footer(true, ['compact' => true, 'show_toolbar' => false]);
