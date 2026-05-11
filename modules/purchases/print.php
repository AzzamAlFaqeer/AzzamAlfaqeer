<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/report_print.php';

require_permission('purchases');

if (!isset($_GET['pdf'])) {
    $_GET['pdf'] = '1';
}

$purchaseId = (int) ($_GET['id'] ?? 0);
if ($purchaseId <= 0) {
    exit('فاتورة الشراء غير موجودة.');
}

$headerStmt = $pdo->prepare("SELECT p.*, s.name AS supplier_name, s.phone AS supplier_phone, s.contact_person FROM purchases p LEFT JOIN suppliers s ON s.id = p.supplier_id WHERE p.id = ? LIMIT 1");
$headerStmt->execute([$purchaseId]);
$purchase = $headerStmt->fetch();
if (!$purchase) {
    exit('فاتورة الشراء غير موجودة.');
}

$itemsStmt = $pdo->prepare("SELECT * FROM purchase_items WHERE purchase_id = ? ORDER BY id ASC");
$itemsStmt->execute([$purchaseId]);
$items = $itemsStmt->fetchAll();

$totalPaid = (float) $purchase['cash_paid'] + (float) $purchase['network_paid'];
$purchaseNumber = (string) ($purchase['purchase_number'] ?? '-');

render_report_print_header('فاتورة شراء', 'رقم الشراء: ' . $purchaseNumber, [
    'compact' => true,
    'page_margin' => '5mm',
    'show_toolbar' => false,
    'pdf_filename' => 'purchase-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', $purchaseNumber) . '.pdf',
]);

render_report_hero(
    'فاتورة شراء',
    'فاتورة شراء',
    'نسخة موحدة للطباعة تجمع المورد والبنود والإجماليات والرصيد في قالب واحد خفيف وواضح.',
    [
        ['label' => 'رقم الشراء', 'value' => report_print_escape($purchaseNumber)],
        ['label' => 'المورد', 'value' => report_print_escape($purchase['supplier_name'] ?: '-')],
        ['label' => 'التاريخ', 'value' => report_print_escape($purchase['purchase_date'] ?: '-')],
    ]
);

ob_start();
?>
<div class="report-doc__stats">
    <?php
    render_report_stat('الإجمالي', number_format((float) $purchase['total_amount'], 2) . ' ر.س', 'قيمة فاتورة الشراء');
    render_report_stat('كاش', number_format((float) $purchase['cash_paid'], 2) . ' ر.س', 'المدفوع نقدًا');
    render_report_stat('شبكة', number_format((float) $purchase['network_paid'], 2) . ' ر.س', 'المدفوع عبر الشبكة');
    render_report_stat('المتبقي', number_format((float) $purchase['remaining_amount'], 2) . ' ر.س', 'الرصيد الحالي', (float) $purchase['remaining_amount'] > 0);
    ?>
</div>
<?php
$statsHtml = ob_get_clean();
render_report_section('ملخص الشراء', 'الأرقام الرئيسية في بطاقة واحدة', $statsHtml, 'report-doc');

ob_start();
?>
<div class="report-doc__grid">
    <?php
    render_report_meta_card('المورد', report_print_escape($purchase['supplier_name'] ?: '-'));
    render_report_meta_card('الجوال', report_print_escape($purchase['supplier_phone'] ?: '-'));
    render_report_meta_card('المسؤول', report_print_escape($purchase['contact_person'] ?: '-'));
    render_report_meta_card('تاريخ الشراء', report_print_escape($purchase['purchase_date'] ?: '-'));
    render_report_meta_card('رقم الفاتورة الورقية', report_print_escape($purchase['paper_invoice_number'] ?: '-'));
    render_report_meta_card('تاريخ الاستلام', report_print_escape($purchase['received_date'] ?: '-'));
    render_report_meta_card('طريقة الدفع', report_print_escape(get_status_name($purchase['payment_method'])));
    render_report_meta_card('بيان الفاتورة', report_print_escape((float) $purchase['remaining_amount'] > 0 ? 'يوجد رصيد متبقٍ على هذه الفاتورة' : 'الفاتورة مسددة بالكامل'));
    ?>
</div>
<?php
$metaHtml = ob_get_clean();
render_report_section('بيانات الشراء', 'الحقول الأساسية المهيأة للطباعة', $metaHtml, 'report-doc');

ob_start();
?>
<div class="report-doc__table-wrap">
    <?php if ($items): ?>
        <table class="report-doc__table">
            <thead>
                <tr>
                    <th style="width: 10%;">#</th>
                    <th>الصنف</th>
                    <th style="width: 14%;">الكمية</th>
                    <th style="width: 18%;">السعر</th>
                    <th style="width: 20%;">الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $index => $item): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td><?php echo report_print_escape($item['item_name']); ?></td>
                        <td><?php echo number_format((float) $item['quantity'], 3); ?></td>
                        <td><?php echo number_format((float) $item['unit_cost'], 2); ?> ر.س</td>
                        <td><?php echo number_format((float) $item['total_cost'], 2); ?> ر.س</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="2">عدد البنود</th>
                    <td colspan="3"><?php echo count($items); ?> بند</td>
                </tr>
            </tfoot>
        </table>
    <?php else: ?>
        <?php render_report_note('لا توجد بنود مسجلة على هذه الفاتورة.', 'report-doc'); ?>
    <?php endif; ?>
</div>
<?php
$itemsHtml = ob_get_clean();
render_report_section('بنود الفاتورة', 'تفاصيل الأصناف والكميات والأسعار', $itemsHtml, 'report-doc');

ob_start();
?>
<div class="report-doc__grid">
    <?php
    render_report_meta_card('الإجمالي', number_format((float) $purchase['total_amount'], 2) . ' ر.س');
    render_report_meta_card('المدفوع', number_format($totalPaid, 2) . ' ر.س');
    render_report_meta_card('المتبقي', number_format((float) $purchase['remaining_amount'], 2) . ' ر.س');
    render_report_meta_card('عدد البنود', (string) count($items));
    ?>
</div>
<?php
$totalsHtml = ob_get_clean();
render_report_section('الملخص المالي', 'الإجماليات النهائية للفاتورة', $totalsHtml, 'report-doc');

render_report_section(
    'ملاحظات',
    'أي تفاصيل إضافية مرتبطة بالشراء',
    '<div class="report-doc__note"><strong>ملاحظات:</strong><br>' . nl2br(report_print_escape($purchase['notes'] ?: 'لا توجد ملاحظات إضافية.')) . '</div>',
    'report-doc'
);

render_report_signatures([
    ['label' => 'توقيع المورد'],
    ['label' => 'اعتماد المحاسب'],
], 'report-doc');

render_report_print_footer(true, ['compact' => true, 'show_toolbar' => false]);
