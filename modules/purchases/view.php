<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';

require_permission('purchases');

$purchaseId = (int) ($_GET['id'] ?? 0);
if ($purchaseId <= 0) {
    header('Location: list.php');
    exit;
}

$tenantId = current_tenant_id();
$page_title = 'تفاصيل فاتورة الشراء';
$error_message = '';

try {
    $purchaseSql = "SELECT p.*, s.name AS supplier_name, s.phone AS supplier_phone, s.contact_person, creator.full_name AS created_by_name, voider.full_name AS voided_by_name FROM purchases p LEFT JOIN suppliers s ON s.id = p.supplier_id";
    if (table_has_tenant($pdo, 'suppliers')) {
        $purchaseSql .= " AND s.tenant_id = " . (int) $tenantId;
    }
    $purchaseSql .= " LEFT JOIN users creator ON creator.id = p.created_by";
    if (table_has_tenant($pdo, 'users')) {
        $purchaseSql .= " AND creator.tenant_id = " . (int) $tenantId;
    }
    $purchaseSql .= " LEFT JOIN users voider ON voider.id = p.voided_by";
    if (table_has_tenant($pdo, 'users')) {
        $purchaseSql .= " AND voider.tenant_id = " . (int) $tenantId;
    }
    $purchaseSql .= " WHERE p.id = ?";
    $purchaseParams = [$purchaseId];
    if (table_has_tenant($pdo, 'purchases')) {
        $purchaseSql .= " AND p.tenant_id = ?";
        $purchaseParams[] = $tenantId;
    }
    $purchaseSql .= " LIMIT 1";
    $headerStmt = $pdo->prepare($purchaseSql);
    $headerStmt->execute($purchaseParams);
    $purchase = $headerStmt->fetch();
    if (!$purchase) {
        throw new RuntimeException('فاتورة الشراء غير موجودة.');
    }

    $itemsSql = "SELECT pi.*, p.name AS product_name, p.unit FROM purchase_items pi LEFT JOIN products p ON p.id = pi.product_id";
    if (table_has_tenant($pdo, 'products')) {
        $itemsSql .= " AND p.tenant_id = " . (int) $tenantId;
    }
    $itemsSql .= " WHERE pi.purchase_id = ?";
    $itemsParams = [$purchaseId];
    if (table_has_tenant($pdo, 'purchase_items')) {
        $itemsSql .= " AND pi.tenant_id = ?";
        $itemsParams[] = $tenantId;
    }
    $itemsSql .= " ORDER BY pi.id ASC";
    $itemsStmt = $pdo->prepare($itemsSql);
    $itemsStmt->execute($itemsParams);
    $items = $itemsStmt->fetchAll();

    $payments = [];
    if (table_exists($pdo, 'supplier_payments')) {
        $paymentsSql = "SELECT sp.*, pv.voucher_number, voider.full_name AS voided_by_name FROM supplier_payments sp LEFT JOIN payment_vouchers pv ON pv.supplier_payment_id = sp.id";
        if (table_has_tenant($pdo, 'payment_vouchers')) {
            $paymentsSql .= " AND pv.tenant_id = " . (int) $tenantId;
        }
        $paymentsSql .= " LEFT JOIN users voider ON voider.id = sp.voided_by";
        if (table_has_tenant($pdo, 'users')) {
            $paymentsSql .= " AND voider.tenant_id = " . (int) $tenantId;
        }
        $paymentsSql .= " WHERE sp.purchase_id = ?";
        $paymentsParams = [$purchaseId];
        if (table_has_tenant($pdo, 'supplier_payments')) {
            $paymentsSql .= " AND sp.tenant_id = ?";
            $paymentsParams[] = $tenantId;
        }
        $paymentsSql .= " ORDER BY sp.payment_date DESC, sp.id DESC";
        $paymentsStmt = $pdo->prepare($paymentsSql);
        $paymentsStmt->execute($paymentsParams);
        $payments = $paymentsStmt->fetchAll();
    }
} catch (Throwable $e) {
    $error_message = $e->getMessage();
    $purchase = null;
    $items = [];
    $payments = [];
}

include '../../includes/header.php';
?>
<div class="container-fluid">
    <?php if ($purchase): ?>
        <div class="d-flex justify-content-between mb-3 flex-wrap gap-2">
            <a href="print.php?id=<?php echo (int) $purchaseId; ?>&pdf=1" target="_blank" class="btn btn-outline-secondary">طباعة فاتورة الشراء</a>
            <?php if ((int) ($purchase['is_void'] ?? 0) === 0): ?>
                <form method="POST" action="void.php" onsubmit="return confirm('تأكيد إلغاء فاتورة الشراء وإنشاء قيد عكسي واضح؟');">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="purchase_id" value="<?php echo (int) $purchaseId; ?>">
                    <input type="hidden" name="reason" value="إلغاء فاتورة شراء من صفحة التفاصيل">
                    <input type="hidden" name="redirect_to" value="list.php">
                    <button type="submit" class="btn btn-outline-danger">إلغاء فاتورة الشراء</button>
                </form>
            <?php else: ?>
                <span class="badge bg-danger align-self-center">الفاتورة ملغاة</span>
            <?php endif; ?>
        </div>

        <?php if ((int) ($purchase['is_void'] ?? 0) === 1): ?>
            <div class="alert alert-danger">
                <strong>سجل الإلغاء:</strong>
                ألغيت بواسطة <?php echo htmlspecialchars($purchase['voided_by_name'] ?: '-'); ?>
                بتاريخ <?php echo htmlspecialchars($purchase['voided_at'] ?: '-'); ?>
                <br>السبب: <?php echo nl2br(htmlspecialchars($purchase['void_reason'] ?: '-')); ?>
            </div>
        <?php endif; ?>

        <div class="row mb-4">
            <div class="col-lg-8 mb-3"><div class="card h-100"><div class="card-header">بيانات الفاتورة</div><div class="card-body"><div class="table-responsive"><table class="table table-bordered mb-0"><tbody><tr><th>رقم النظام</th><td><?php echo htmlspecialchars($purchase['purchase_number']); ?></td><th>رقم الفاتورة الورقية</th><td><?php echo htmlspecialchars($purchase['paper_invoice_number'] ?: '-'); ?></td></tr><tr><th>المورد</th><td><?php echo htmlspecialchars($purchase['supplier_name'] ?: '-'); ?></td><th>تاريخ الشراء</th><td><?php echo htmlspecialchars($purchase['purchase_date']); ?></td></tr><tr><th>تاريخ الاستلام</th><td><?php echo htmlspecialchars($purchase['received_date'] ?: '-'); ?></td><th>أدخلها</th><td><?php echo htmlspecialchars($purchase['created_by_name'] ?: '-'); ?></td></tr><tr><th>طريقة الدفع</th><td><?php echo htmlspecialchars(get_status_name($purchase['payment_method'])); ?></td><th>جوال المورد</th><td><?php echo htmlspecialchars($purchase['supplier_phone'] ?: '-'); ?></td></tr><tr><th>المسؤول</th><td colspan="3"><?php echo htmlspecialchars($purchase['contact_person'] ?: '-'); ?></td></tr></tbody></table></div><?php if (!empty($purchase['notes'])): ?><hr><strong>ملاحظات:</strong><div><?php echo nl2br(htmlspecialchars($purchase['notes'])); ?></div><?php endif; ?></div></div></div>
            <div class="col-lg-4 mb-3"><div class="card h-100"><div class="card-header">الملخص المالي</div><div class="card-body"><div class="mb-3"><strong>الإجمالي:</strong> <?php echo number_format((float) $purchase['total_amount'], 2); ?> ر.س</div><div class="mb-3"><strong>مدفوع كاش:</strong> <?php echo number_format((float) $purchase['cash_paid'], 2); ?> ر.س</div><div class="mb-3"><strong>مدفوع شبكة:</strong> <?php echo number_format((float) $purchase['network_paid'], 2); ?> ر.س</div><div class="mb-3"><strong>المتبقي:</strong> <span class="<?php echo (float) $purchase['remaining_amount'] > 0 ? 'text-danger fw-bold' : 'text-success fw-bold'; ?>"><?php echo number_format((float) $purchase['remaining_amount'], 2); ?> ر.س</span></div><div class="mb-3"><strong>ملف PDF:</strong><br><?php if (!empty($purchase['paper_invoice_pdf'])): ?><a href="/car_detailing_system/<?php echo htmlspecialchars($purchase['paper_invoice_pdf']); ?>" target="_blank" class="btn btn-outline-primary btn-sm mt-2">فتح الفاتورة</a><?php else: ?>-<?php endif; ?></div></div></div></div>
        </div>

        <div class="card mb-4"><div class="card-header">بنود فاتورة الشراء</div><div class="card-body"><?php if ($items): ?><div class="table-responsive"><table class="table table-hover"><thead><tr><th>#</th><th>الصنف</th><th>الكمية</th><th>الوحدة</th><th>تكلفة الوحدة</th><th>الإجمالي</th><th>آخر سعر سابق</th></tr></thead><tbody><?php foreach ($items as $index => $item): ?><tr><td><?php echo $index + 1; ?></td><td><?php echo htmlspecialchars($item['item_name']); ?></td><td><?php echo number_format((float) $item['quantity'], 3); ?></td><td><?php echo htmlspecialchars($item['unit'] ?: '-'); ?></td><td><?php echo number_format((float) $item['unit_cost'], 2); ?> ر.س</td><td><?php echo number_format((float) $item['total_cost'], 2); ?> ر.س</td><td><?php echo $item['last_purchase_price'] !== null ? number_format((float) $item['last_purchase_price'], 2) . ' ر.س' : '-'; ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="text-muted">لا توجد بنود محفوظة لهذه الفاتورة.</div><?php endif; ?></div></div>

        <div class="card"><div class="card-header">الدفعات المرتبطة</div><div class="card-body"><?php if ($payments): ?><div class="table-responsive"><table class="table table-hover"><thead><tr><th>رقم الدفعة</th><th>التاريخ</th><th>الطريقة</th><th>المبلغ</th><th>سند الصرف</th><th>الحالة</th><th>سجل العكس</th><th>الإجراء</th></tr></thead><tbody><?php foreach ($payments as $payment): ?><tr><td><?php echo htmlspecialchars($payment['payment_number']); ?></td><td><?php echo date('Y-m-d H:i', strtotime($payment['payment_date'])); ?></td><td><?php echo htmlspecialchars(get_status_name($payment['payment_method'])); ?></td><td><?php echo number_format((float) $payment['amount'], 2); ?> ر.س</td><td><?php echo htmlspecialchars($payment['voucher_number'] ?: '-'); ?></td><td><?php echo (int) ($payment['is_void'] ?? 0) === 1 ? '<span class="badge bg-danger">معكوسة</span>' : '<span class="badge bg-success">نشطة</span>'; ?></td><td><?php if ((int) ($payment['is_void'] ?? 0) === 1): ?><div class="small text-danger"><?php echo htmlspecialchars($payment['voided_by_name'] ?: '-'); ?></div><div class="small text-muted"><?php echo htmlspecialchars($payment['voided_at'] ?: '-'); ?></div><div class="small"><?php echo htmlspecialchars($payment['void_reason'] ?: '-'); ?></div><?php else: ?>-<?php endif; ?></td><td><?php if ((int) ($payment['is_void'] ?? 0) === 0 && (int) ($purchase['is_void'] ?? 0) === 0): ?><form method="POST" action="../suppliers/reverse_payment.php" onsubmit="return confirm('تأكيد عكس دفعة المورد؟');" class="d-inline"><?php echo csrf_input(); ?><input type="hidden" name="payment_id" value="<?php echo (int) $payment['id']; ?>"><input type="hidden" name="reason" value="عكس دفعة مورد من صفحة الشراء"><input type="hidden" name="redirect_to" value="../purchases/view.php?id=<?php echo (int) $purchaseId; ?>"><button type="submit" class="btn btn-sm btn-outline-danger">عكس</button></form><?php else: ?><span class="text-muted">-</span><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="text-muted">لا توجد دفعات مسجلة على هذه الفاتورة.</div><?php endif; ?></div></div>
    <?php endif; ?>
</div>
<?php include '../../includes/footer.php'; ?>

