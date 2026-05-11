<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/report_print.php';

require_permission('expenses');

$transferId = (int) ($_GET['id'] ?? 0);
$tenantId = current_tenant_id();
if ($transferId <= 0) {
    exit('سند التوريد غير موجود');
}

$stmt = $pdo->prepare("
    SELECT t.*, creator.full_name AS created_by_name, voider.full_name AS voided_by_name
    FROM cash_network_transfers t
    LEFT JOIN users creator ON creator.id = t.created_by
    LEFT JOIN users voider ON voider.id = t.voided_by
    WHERE t.id = ?" . (table_has_tenant($pdo, 'cash_network_transfers') ? " AND t.tenant_id = ?" : "") . "
");
$params = [$transferId];
if (table_has_tenant($pdo, 'cash_network_transfers')) {
    $params[] = $tenantId;
}
$stmt->execute($params);
$transfer = $stmt->fetch();

if (!$transfer) {
    exit('سند التوريد غير موجود');
}

$printOptions = [
    'compact' => true,
    'show_toolbar' => false,
    'page_margin' => '5mm',
    'pdf_filename' => 'cash-transfer-' . ($transfer['transfer_number'] ?? ('transfer-' . $transferId)) . '.pdf',
];

render_report_print_header('سند توريد كاش إلى الشبكة', 'رقم السند: ' . ($transfer['transfer_number'] ?? '-'), $printOptions);
?>
<div class="report-pro">
    <section class="report-pro__hero">
        <div class="report-pro__hero-inner">
            <div class="report-pro__hero-main">
                <div class="report-pro__eyebrow">سند حركة نقدية</div>
                <h2 class="report-pro__hero-title">سند توريد كاش إلى الشبكة</h2>
                <p class="report-pro__hero-copy">مستند معتمد لإثبات توريد مبلغ نقدي وتحويله إلى الشبكة، مع توثيق المستلم ومنشئ العملية والحالة المحاسبية للسند.</p>
            </div>
            <div class="report-pro__hero-side">
                <div class="report-pro__side-card"><div class="report-pro__side-label">رقم السند</div><div class="report-pro__side-value"><?php echo htmlspecialchars($transfer['transfer_number'] ?: '-'); ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">التاريخ</div><div class="report-pro__side-value" style="font-size:16px;"><?php echo htmlspecialchars($transfer['transfer_date'] ?: '-'); ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">الحالة</div><div class="report-pro__side-value" style="font-size:16px;"><?php echo (int) ($transfer['is_void'] ?? 0) === 1 ? 'معكوس' : 'نشط'; ?></div></div>
            </div>
        </div>
    </section>

    <section class="report-pro__stats">
        <div class="report-pro__stat"><div class="report-pro__stat-label">المبلغ</div><div class="report-pro__stat-value"><?php echo number_format((float) $transfer['amount'], 2); ?> ر.س</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">الشخص المستلم</div><div class="report-pro__stat-value" style="font-size:18px;"><?php echo htmlspecialchars($transfer['received_by_name'] ?: '-'); ?></div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">أدخلها</div><div class="report-pro__stat-value" style="font-size:18px;"><?php echo htmlspecialchars($transfer['created_by_name'] ?: '-'); ?></div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">الحالة</div><div class="report-pro__stat-value <?php echo (int) ($transfer['is_void'] ?? 0) === 1 ? 'report-pro__stat-value--danger' : ''; ?>" style="font-size:18px;"><?php echo (int) ($transfer['is_void'] ?? 0) === 1 ? 'معكوس' : 'نشط'; ?></div></div>
    </section>

    <section class="report-pro__section">
        <div class="report-pro__section-head">
            <h3 class="report-pro__section-title">بيانات السند</h3>
            <div class="report-pro__section-hint">معلومات العملية والحالة الحالية</div>
        </div>
        <div class="report-pro__body">
            <div class="report-pro__grid">
                <div class="report-pro__meta"><div class="report-pro__meta-label">الشخص المستلم</div><div class="report-pro__meta-value"><?php echo htmlspecialchars($transfer['received_by_name'] ?: '-'); ?></div></div>
                <div class="report-pro__meta"><div class="report-pro__meta-label">أدخل العملية</div><div class="report-pro__meta-value"><?php echo htmlspecialchars($transfer['created_by_name'] ?: '-'); ?></div></div>
                <div class="report-pro__meta" style="grid-column: 1 / -1;"><div class="report-pro__meta-label">البيان</div><div class="report-pro__meta-value"><?php echo nl2br(htmlspecialchars($transfer['notes'] ?: '-')); ?></div></div>
                <?php if ((int) ($transfer['is_void'] ?? 0) === 1): ?>
                    <div class="report-pro__meta"><div class="report-pro__meta-label">تم العكس بواسطة</div><div class="report-pro__meta-value"><?php echo htmlspecialchars($transfer['voided_by_name'] ?: '-'); ?></div></div>
                    <div class="report-pro__meta"><div class="report-pro__meta-label">تاريخ العكس</div><div class="report-pro__meta-value"><?php echo htmlspecialchars($transfer['voided_at'] ?: '-'); ?></div></div>
                    <div class="report-pro__meta" style="grid-column: 1 / -1;"><div class="report-pro__meta-label">سبب العكس</div><div class="report-pro__meta-value"><?php echo nl2br(htmlspecialchars($transfer['void_reason'] ?: '-')); ?></div></div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
<?php render_report_print_footer(true, $printOptions); ?>

