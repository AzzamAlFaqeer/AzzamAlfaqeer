<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/report_print.php';

require_permission('suppliers');

if (!isset($_GET['pdf'])) {
    $_GET['pdf'] = '1';
}

$voucherId = (int) ($_GET['id'] ?? 0);
$tenantId = current_tenant_id();
if ($voucherId <= 0) {
    exit('سند الصرف غير موجود');
}

$stmt = $pdo->prepare("
    SELECT pv.*, s.name AS supplier_name, s.contact_person, p.purchase_number, u.full_name AS paid_by_name
    FROM payment_vouchers pv
    LEFT JOIN suppliers s ON s.id = pv.supplier_id
    LEFT JOIN purchases p ON p.id = pv.purchase_id
    LEFT JOIN users u ON u.id = pv.paid_by
    WHERE pv.id = ?
");
$stmt->execute([$voucherId]);
$voucher = $stmt->fetch();

if (!$voucher) {
    exit('سند الصرف غير موجود');
}

$printOptions = [
    'compact' => true,
    'show_toolbar' => false,
    'page_margin' => '5mm',
    'pdf_filename' => 'supplier-voucher-' . ($voucher['voucher_number'] ?? ('voucher-' . $voucherId)) . '.pdf',
];

render_report_print_header('سند صرف المورد', 'رقم السند: ' . ($voucher['voucher_number'] ?? '-'), $printOptions);
?>
<div class="report-pro">
    <section class="report-pro__hero">
        <div class="report-pro__hero-inner">
            <div class="report-pro__hero-main">
                <div class="report-pro__eyebrow">سند صرف مورد</div>
                <h2 class="report-pro__hero-title">سند صرف</h2>
                <p class="report-pro__hero-copy">مستند معتمد لإثبات دفع مستحقات المورد، مع ربط عملية الصرف بفاتورة الشراء والجهة المستفيدة والمبلغ المصروف.</p>
            </div>
            <div class="report-pro__hero-side">
                <div class="report-pro__side-card"><div class="report-pro__side-label">رقم السند</div><div class="report-pro__side-value"><?php echo htmlspecialchars($voucher['voucher_number'] ?: '-'); ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">التاريخ</div><div class="report-pro__side-value" style="font-size:16px;"><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($voucher['voucher_date']))); ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">طريقة الدفع</div><div class="report-pro__side-value" style="font-size:16px;"><?php echo htmlspecialchars(get_status_name($voucher['payment_method'])); ?></div></div>
            </div>
        </div>
    </section>

    <section class="report-pro__stats">
        <div class="report-pro__stat"><div class="report-pro__stat-label">مبلغ السند</div><div class="report-pro__stat-value"><?php echo number_format((float) $voucher['amount'], 2); ?> ر.س</div><div class="report-pro__stat-sub">القيمة المصروفة للمورد</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">اسم المورد</div><div class="report-pro__stat-value" style="font-size:18px;"><?php echo htmlspecialchars($voucher['supplier_name'] ?: '-'); ?></div><div class="report-pro__stat-sub">الجهة المستفيدة</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">فاتورة الشراء</div><div class="report-pro__stat-value" style="font-size:18px;"><?php echo htmlspecialchars($voucher['purchase_number'] ?: '-'); ?></div><div class="report-pro__stat-sub">المرجع الشرائي المرتبط</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">تم الصرف بواسطة</div><div class="report-pro__stat-value" style="font-size:18px;"><?php echo htmlspecialchars($voucher['paid_by_name'] ?: '-'); ?></div><div class="report-pro__stat-sub">المستخدم المنفذ</div></div>
    </section>

    <section class="report-pro__section">
        <div class="report-pro__section-head">
            <h3 class="report-pro__section-title">بيانات سند الصرف</h3>
            <div class="report-pro__section-hint">تفاصيل المستفيد والمرجع المالي</div>
        </div>
        <div class="report-pro__body">
            <div class="report-pro__grid">
                <div class="report-pro__meta"><div class="report-pro__meta-label">المورد</div><div class="report-pro__meta-value"><?php echo htmlspecialchars($voucher['supplier_name'] ?: '-'); ?></div></div>
                <div class="report-pro__meta"><div class="report-pro__meta-label">المسؤول</div><div class="report-pro__meta-value"><?php echo htmlspecialchars($voucher['contact_person'] ?: '-'); ?></div></div>
                <div class="report-pro__meta"><div class="report-pro__meta-label">فاتورة الشراء</div><div class="report-pro__meta-value"><?php echo htmlspecialchars($voucher['purchase_number'] ?: '-'); ?></div></div>
                <div class="report-pro__meta"><div class="report-pro__meta-label">طريقة الدفع</div><div class="report-pro__meta-value"><?php echo htmlspecialchars(get_status_name($voucher['payment_method'])); ?></div></div>
                <div class="report-pro__meta" style="grid-column: 1 / -1;"><div class="report-pro__meta-label">الملاحظات</div><div class="report-pro__meta-value"><?php echo nl2br(htmlspecialchars($voucher['notes'] ?: '-')); ?></div></div>
            </div>
        </div>
    </section>

    <div class="report-pro__signatures">
        <div class="report-pro__signature"><div class="report-pro__signature-label">توقيع المستفيد</div><div>............................</div></div>
        <div class="report-pro__signature"><div class="report-pro__signature-label">اعتماد المسؤول</div><div>............................</div></div>
    </div>
</div>
<?php render_report_print_footer(true, $printOptions); ?>


