<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/report_print.php';

require_admin();

if (!isset($_GET['pdf'])) {
    $_GET['pdf'] = '1';
}

$tenantId = current_tenant_id();
$voucherId = (int) ($_GET['id'] ?? 0);
if ($voucherId <= 0) {
    exit('سند الصرف غير موجود');
}

$voucherSql = "
    SELECT gpv.*, a.account_code, a.account_name, payer.full_name AS paid_by_name
    FROM general_payment_vouchers gpv
    INNER JOIN accounts a ON a.id = gpv.account_id";
if (column_exists($pdo, 'accounts', 'tenant_id')) {
    $voucherSql .= " AND a.tenant_id = {$tenantId}";
}
$voucherSql .= "
    LEFT JOIN users payer ON payer.id = gpv.paid_by";
if (column_exists($pdo, 'users', 'tenant_id')) {
    $voucherSql .= " AND payer.tenant_id = {$tenantId}";
}
$voucherSql .= "
    WHERE gpv.id = ?";
$voucherParams = [$voucherId];
if (column_exists($pdo, 'general_payment_vouchers', 'tenant_id')) {
    $voucherSql .= " AND gpv.tenant_id = ?";
    $voucherParams[] = $tenantId;
}
$voucherSql .= "
    LIMIT 1";
$stmt = $pdo->prepare($voucherSql);
$stmt->execute($voucherParams);
$voucher = $stmt->fetch();

if (!$voucher) {
    exit('سند الصرف غير موجود');
}

$printOptions = [
    'compact' => true,
    'show_toolbar' => false,
    'page_margin' => '5mm',
    'pdf_filename' => 'payment-' . ($voucher['voucher_number'] ?? ('payment-' . $voucherId)) . '.pdf',
];

render_report_print_header('سند صرف عام', 'رقم السند: ' . ($voucher['voucher_number'] ?? '-'), $printOptions);
?>
<div class="report-pro">
    <section class="report-pro__hero">
        <div class="report-pro__hero-inner">
            <div class="report-pro__hero-main">
                <div class="report-pro__eyebrow">سند مالي معتمد</div>
                <h2 class="report-pro__hero-title">سند صرف عام</h2>
                <p class="report-pro__hero-copy">نموذج رسمي لإثبات صرف مبلغ مالي إلى طرف محدد مع توثيق الحساب المقابل وطريقة الصرف والمرجع المالي المرتبط.</p>
            </div>
            <div class="report-pro__hero-side">
                <div class="report-pro__side-card"><div class="report-pro__side-label">رقم السند</div><div class="report-pro__side-value"><?php echo htmlspecialchars($voucher['voucher_number'] ?: '-'); ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">تاريخ الصرف</div><div class="report-pro__side-value" style="font-size:16px;"><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($voucher['payment_date']))); ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">طريقة الصرف</div><div class="report-pro__side-value" style="font-size:16px;"><?php echo htmlspecialchars(get_status_name($voucher['payment_method'])); ?></div></div>
            </div>
        </div>
    </section>

    <section class="report-pro__stats">
        <div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي مبلغ السند</div><div class="report-pro__stat-value"><?php echo number_format((float) $voucher['amount'], 2); ?> ر.س</div><div class="report-pro__stat-sub">المبلغ المصروف</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">صرفنا إلى</div><div class="report-pro__stat-value" style="font-size:18px;"><?php echo htmlspecialchars($voucher['paid_to_name'] ?: '-'); ?></div><div class="report-pro__stat-sub">الطرف المستفيد</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">الحساب المقابل</div><div class="report-pro__stat-value" style="font-size:18px;"><?php echo htmlspecialchars(($voucher['account_code'] ?? '') . ' - ' . ($voucher['account_name'] ?? '')); ?></div><div class="report-pro__stat-sub">الحساب المحاسبي المستخدم</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">رقم المرجع</div><div class="report-pro__stat-value" style="font-size:18px;"><?php echo htmlspecialchars($voucher['reference_number'] ?: '-'); ?></div><div class="report-pro__stat-sub">مرجع العملية إن وجد</div></div>
    </section>

    <section class="report-pro__section">
        <div class="report-pro__section-head">
            <h3 class="report-pro__section-title">بيانات سند الصرف</h3>
            <div class="report-pro__section-hint">تفاصيل الطرف المستفيد والملاحظة المالية</div>
        </div>
        <div class="report-pro__body">
            <div class="report-pro__grid">
                <div class="report-pro__meta"><div class="report-pro__meta-label">تم الصرف بواسطة</div><div class="report-pro__meta-value"><?php echo htmlspecialchars($voucher['paid_by_name'] ?: '-'); ?></div></div>
                <div class="report-pro__meta"><div class="report-pro__meta-label">طريقة الصرف</div><div class="report-pro__meta-value"><?php echo htmlspecialchars(get_status_name($voucher['payment_method']) ?: '-'); ?></div></div>
                <div class="report-pro__meta"><div class="report-pro__meta-label">المستفيد</div><div class="report-pro__meta-value"><?php echo htmlspecialchars($voucher['paid_to_name'] ?: '-'); ?></div></div>
                <div class="report-pro__meta"><div class="report-pro__meta-label">رقم المرجع</div><div class="report-pro__meta-value"><?php echo htmlspecialchars($voucher['reference_number'] ?: '-'); ?></div></div>
                <div class="report-pro__meta" style="grid-column: 1 / -1;"><div class="report-pro__meta-label">الملاحظات</div><div class="report-pro__meta-value"><?php echo nl2br(htmlspecialchars($voucher['notes'] ?: '-')); ?></div></div>
            </div>
        </div>
    </section>

    <div class="report-pro__signatures">
        <div class="report-pro__signature"><div class="report-pro__signature-label">توقيع المستفيد</div><div>............................</div></div>
        <div class="report-pro__signature"><div class="report-pro__signature-label">توقيع المسؤول</div><div>............................</div></div>
    </div>
</div>
<?php render_report_print_footer(true, $printOptions); ?>



