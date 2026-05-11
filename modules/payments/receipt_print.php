<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';
require_once '../../includes/report_print.php';

require_admin();

if (!isset($_GET['pdf'])) {
    $_GET['pdf'] = '1';
}

$tenantId = current_tenant_id();
$voucherId = (int) ($_GET['id'] ?? 0);
if ($voucherId <= 0) {
    exit('سند القبض غير موجود');
}

$voucherSql = "
    SELECT grv.*, a.account_code, a.account_name, receiver.full_name AS received_by_name
    FROM general_receipt_vouchers grv
    INNER JOIN accounts a ON a.id = grv.account_id";
if (column_exists($pdo, 'accounts', 'tenant_id')) {
    $voucherSql .= " AND a.tenant_id = {$tenantId}";
}
$voucherSql .= "
    LEFT JOIN users receiver ON receiver.id = grv.received_by";
if (column_exists($pdo, 'users', 'tenant_id')) {
    $voucherSql .= " AND receiver.tenant_id = {$tenantId}";
}
$voucherSql .= "
    WHERE grv.id = ?";
$voucherParams = [$voucherId];
if (column_exists($pdo, 'general_receipt_vouchers', 'tenant_id')) {
    $voucherSql .= " AND grv.tenant_id = ?";
    $voucherParams[] = $tenantId;
}
$voucherSql .= "
    LIMIT 1";
$stmt = $pdo->prepare($voucherSql);
$stmt->execute($voucherParams);
$voucher = $stmt->fetch();

if (!$voucher) {
    exit('سند القبض غير موجود');
}

$linkedPayments = [];
$customerSummary = null;
$customerRemaining = null;
$isSettlementVoucher = false;

if (table_exists($pdo, 'customer_payments') && column_exists($pdo, 'customer_payments', 'general_receipt_voucher_id')) {
    $linkedPaymentsSql = "
        SELECT
            cp.amount,
            cp.payment_method,
            cp.notes AS payment_notes,
            i.id AS invoice_id,
            i.invoice_number,
            i.invoice_date,
            i.remaining_credit,
            i.total_amount,
            c.id AS customer_id,
            c.name AS customer_name,
            c.phone AS customer_phone,
            cc.plate_number,
            cc.car_type,
            cc.car_model
        FROM customer_payments cp
        INNER JOIN invoices i ON i.id = cp.invoice_id";
    if (column_exists($pdo, 'invoices', 'tenant_id')) {
        $linkedPaymentsSql .= " AND i.tenant_id = {$tenantId}";
    }
    $linkedPaymentsSql .= "
        INNER JOIN customers c ON c.id = cp.customer_id";
    if (column_exists($pdo, 'customers', 'tenant_id')) {
        $linkedPaymentsSql .= " AND c.tenant_id = {$tenantId}";
    }
    $linkedPaymentsSql .= "
        LEFT JOIN customer_cars cc ON cc.id = i.customer_car_id";
    if (column_exists($pdo, 'customer_cars', 'tenant_id')) {
        $linkedPaymentsSql .= " AND cc.tenant_id = {$tenantId}";
    }
    $linkedPaymentsSql .= "
        WHERE cp.general_receipt_voucher_id = ?
          AND COALESCE(cp.is_void, 0) = 0";
    $linkedPaymentsParams = [$voucherId];
    if (column_exists($pdo, 'customer_payments', 'tenant_id')) {
        $linkedPaymentsSql .= " AND cp.tenant_id = ?";
        $linkedPaymentsParams[] = $tenantId;
    }
    $linkedPaymentsSql .= "
        ORDER BY i.invoice_date ASC, i.id ASC";
    $linkedPaymentsStmt = $pdo->prepare($linkedPaymentsSql);
    $linkedPaymentsStmt->execute($linkedPaymentsParams);
    $linkedPayments = $linkedPaymentsStmt->fetchAll();

    if ($linkedPayments) {
        $isSettlementVoucher = true;
        $firstPayment = $linkedPayments[0];
        $customerSummary = [
            'customer_id' => (int) $firstPayment['customer_id'],
            'customer_name' => $firstPayment['customer_name'],
            'customer_phone' => $firstPayment['customer_phone'],
        ];

        $remainingSql = "
            SELECT COALESCE(SUM(remaining_credit), 0)
            FROM invoices
            WHERE customer_id = ?
              AND COALESCE(is_void, 0) = 0
              AND remaining_credit > 0";
        $remainingParams = [$customerSummary['customer_id']];
        if (column_exists($pdo, 'invoices', 'tenant_id')) {
            $remainingSql .= " AND tenant_id = ?";
            $remainingParams[] = $tenantId;
        }
        $remainingStmt = $pdo->prepare($remainingSql);
        $remainingStmt->execute($remainingParams);
        $customerRemaining = (float) $remainingStmt->fetchColumn();
    }
}

$paymentMethodLabel = get_status_name($voucher['payment_method']);
$subtitle = 'رقم السند: ' . ($voucher['receipt_number'] ?? '-');
if ($isSettlementVoucher && $customerSummary) {
    $subtitle .= ' | العميل: ' . ($customerSummary['customer_name'] ?? '-');
}

$printOptions = [
    'compact' => true,
    'show_toolbar' => false,
    'page_margin' => '5mm',
    'pdf_filename' => 'receipt-' . ($voucher['receipt_number'] ?? ('receipt-' . $voucherId)) . '.pdf',
];

render_report_print_header('سند قبض عام', $subtitle, $printOptions);
?>
<div class="report-pro">
    <section class="report-pro__hero">
        <div class="report-pro__hero-inner">
            <div class="report-pro__hero-main">
                <div class="report-pro__eyebrow">سند مالي معتمد</div>
                <h2 class="report-pro__hero-title">سند قبض عام</h2>
                <p class="report-pro__hero-copy">نموذج مطبوع ومرتب لإثبات استلام المبلغ، مع بيان الطرف المستلم منه والحساب المقابل وأثر السداد عند ارتباطه بمديونية عميل.</p>
            </div>
            <div class="report-pro__hero-side">
                <div class="report-pro__side-card">
                    <div class="report-pro__side-label">رقم السند</div>
                    <div class="report-pro__side-value"><?php echo htmlspecialchars($voucher['receipt_number'] ?: '-'); ?></div>
                </div>
                <div class="report-pro__side-card">
                    <div class="report-pro__side-label">التاريخ</div>
                    <div class="report-pro__side-value" style="font-size:16px;"><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($voucher['receipt_date']))); ?></div>
                </div>
                <div class="report-pro__side-card">
                    <div class="report-pro__side-label">طريقة القبض</div>
                    <div class="report-pro__side-value" style="font-size:16px;"><?php echo htmlspecialchars($paymentMethodLabel ?: '-'); ?></div>
                </div>
            </div>
        </div>
    </section>

    <section class="report-pro__stats">
        <div class="report-pro__stat">
            <div class="report-pro__stat-label">إجمالي مبلغ السند</div>
            <div class="report-pro__stat-value"><?php echo number_format((float) $voucher['amount'], 2); ?> ر.س</div>
            <div class="report-pro__stat-sub">المبلغ المقبوض فعليًا</div>
        </div>
        <div class="report-pro__stat">
            <div class="report-pro__stat-label">استلمنا من</div>
            <div class="report-pro__stat-value" style="font-size:18px;"><?php echo htmlspecialchars($voucher['received_from_name'] ?: '-'); ?></div>
            <div class="report-pro__stat-sub">الطرف الدافع</div>
        </div>
        <div class="report-pro__stat">
            <div class="report-pro__stat-label">الحساب المقابل</div>
            <div class="report-pro__stat-value" style="font-size:18px;"><?php echo htmlspecialchars(($voucher['account_code'] ?? '') . ' - ' . ($voucher['account_name'] ?? '')); ?></div>
            <div class="report-pro__stat-sub">الحساب المحاسبي المرتبط</div>
        </div>
        <div class="report-pro__stat">
            <div class="report-pro__stat-label">المتبقي على العميل</div>
            <div class="report-pro__stat-value <?php echo $isSettlementVoucher && (float) $customerRemaining > 0 ? 'report-pro__stat-value--danger' : ''; ?>"><?php echo $isSettlementVoucher ? number_format((float) $customerRemaining, 2) . ' ر.س' : '-'; ?></div>
            <div class="report-pro__stat-sub"><?php echo $isSettlementVoucher ? ((float) $customerRemaining > 0 ? 'بعد هذا السداد' : 'تم إغلاق المديونية الحالية') : 'غير مرتبط بسداد مجمع'; ?></div>
        </div>
    </section>

    <section class="report-pro__section">
        <div class="report-pro__section-head">
            <h3 class="report-pro__section-title">بيانات السند</h3>
            <div class="report-pro__section-hint">ملخص تنفيذي للسند والمراجع المرتبطة به</div>
        </div>
        <div class="report-pro__body">
            <div class="report-pro__grid">
                <div class="report-pro__meta"><div class="report-pro__meta-label">تم الاستلام بواسطة</div><div class="report-pro__meta-value"><?php echo htmlspecialchars($voucher['received_by_name'] ?: '-'); ?></div></div>
                <div class="report-pro__meta"><div class="report-pro__meta-label">رقم المرجع</div><div class="report-pro__meta-value"><?php echo htmlspecialchars($voucher['reference_number'] ?: '-'); ?></div></div>
                <?php if ($isSettlementVoucher && $customerSummary): ?>
                    <div class="report-pro__meta"><div class="report-pro__meta-label">العميل</div><div class="report-pro__meta-value"><?php echo htmlspecialchars($customerSummary['customer_name'] ?: '-'); ?></div></div>
                    <div class="report-pro__meta"><div class="report-pro__meta-label">رقم الهاتف</div><div class="report-pro__meta-value"><?php echo htmlspecialchars($customerSummary['customer_phone'] ?: '-'); ?></div></div>
                <?php endif; ?>
                <div class="report-pro__meta" style="grid-column: 1 / -1;"><div class="report-pro__meta-label">الملاحظات</div><div class="report-pro__meta-value"><?php echo nl2br(htmlspecialchars($voucher['notes'] ?: '-')); ?></div></div>
            </div>
        </div>
    </section>

    <?php if ($isSettlementVoucher && $linkedPayments): ?>
        <section class="report-pro__section">
            <div class="report-pro__section-head">
                <h3 class="report-pro__section-title">الفواتير التي شملها السداد</h3>
                <div class="report-pro__section-hint">تفاصيل التوزيع على الفواتير المفتوحة</div>
            </div>
            <div class="report-pro__table-wrap">
                <table class="report-pro__table">
                    <thead>
                        <tr>
                            <th>م</th>
                            <th>رقم الفاتورة</th>
                            <th>تاريخ الفاتورة</th>
                            <th>السيارة</th>
                            <th>إجمالي الفاتورة</th>
                            <th>المسدد من السند</th>
                            <th>المتبقي الحالي</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($linkedPayments as $index => $payment): ?>
                            <?php $carLabel = implode(' - ', array_filter([$payment['plate_number'] ?? '', $payment['car_type'] ?? '', $payment['car_model'] ?? ''])) ?: '-'; ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($payment['invoice_number'] ?: ('#' . (int) $payment['invoice_id'])); ?></td>
                                <td><?php echo htmlspecialchars($payment['invoice_date'] ?: '-'); ?></td>
                                <td><?php echo htmlspecialchars($carLabel); ?></td>
                                <td><?php echo number_format((float) $payment['total_amount'], 2); ?> ر.س</td>
                                <td><?php echo number_format((float) $payment['amount'], 2); ?> ر.س</td>
                                <td class="<?php echo (float) $payment['remaining_credit'] > 0 ? 'is-danger' : 'is-good'; ?>"><?php echo number_format((float) $payment['remaining_credit'], 2); ?> ر.س</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <div class="report-pro__signatures">
        <div class="report-pro__signature"><div class="report-pro__signature-label">توقيع المستلم</div><div>............................</div></div>
        <div class="report-pro__signature"><div class="report-pro__signature-label">توقيع المسؤول</div><div>............................</div></div>
    </div>
</div>
<?php render_report_print_footer(true, $printOptions); ?>



