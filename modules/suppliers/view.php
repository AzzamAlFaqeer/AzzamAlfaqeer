<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';

require_permission('suppliers');

$supplierId = (int) ($_GET['id'] ?? 0);
if ($supplierId <= 0) {
    header('Location: index.php');
    exit;
}

$page_title = 'كشف حساب المورد';
$success_message = '';
$error_message = '';
$tenantId = current_tenant_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_payment') {
    require_valid_csrf();
    try {
        $result = record_supplier_payment($pdo, [
            'supplier_id' => $supplierId,
            'purchase_id' => $_POST['purchase_id'] ?? 0,
            'amount' => $_POST['amount'] ?? 0,
            'payment_method' => $_POST['payment_method'] ?? 'cash',
            'notes' => $_POST['notes'] ?? '',
            'paid_by' => $_SESSION['user_id'],
            'tenant_id' => $tenantId,
        ]);
        log_activity($pdo, 'supplier_payment_add', 'Supplier payment added: ' . $result['payment_number'], [
            'module' => 'suppliers',
            'entity_type' => 'supplier_payment',
            'entity_id' => $result['payment_id'] ?? null,
            'before_data' => [
                'supplier_id' => $supplierId,
                'purchase_id' => (int) ($_POST['purchase_id'] ?? 0),
                'amount' => (float) ($_POST['amount'] ?? 0),
                'payment_method' => (string) ($_POST['payment_method'] ?? 'cash'),
            ],
            'after_data' => $result,
        ]);
        $success_message = 'تم تسجيل دفعة المورد بنجاح. رقم السند: ' . ($result['voucher_number'] ?? '-');
    } catch (Throwable $e) {
        $error_message = $e->getMessage();
    }
}

try {
    $supplierSql = "SELECT * FROM suppliers WHERE id = ? AND is_active = 1";
    $supplierParams = [$supplierId];
    if (table_has_tenant($pdo, 'suppliers')) {
        $supplierSql .= " AND tenant_id = ?";
        $supplierParams[] = $tenantId;
    }
    $stmt = $pdo->prepare($supplierSql);
    $stmt->execute($supplierParams);
    $supplier = $stmt->fetch();
    if (!$supplier) {
        throw new RuntimeException('المورد غير موجود.');
    }

    $summarySql = "SELECT COALESCE(SUM(CASE WHEN COALESCE(is_void,0)=0 THEN total_amount ELSE 0 END), 0) AS total_purchases, COALESCE(SUM(CASE WHEN COALESCE(is_void,0)=0 THEN cash_paid + network_paid ELSE 0 END), 0) AS total_paid, COALESCE(SUM(CASE WHEN COALESCE(is_void,0)=0 THEN remaining_amount ELSE 0 END), 0) AS outstanding_amount, COUNT(*) AS purchases_count FROM purchases WHERE supplier_id = ?";
    $summaryParams = [$supplierId];
    if (table_has_tenant($pdo, 'purchases')) {
        $summarySql .= " AND tenant_id = ?";
        $summaryParams[] = $tenantId;
    }
    $summaryStmt = $pdo->prepare($summarySql);
    $summaryStmt->execute($summaryParams);
    $summary = $summaryStmt->fetch();

    $purchasesSql = "SELECT p.*, voider.full_name AS voided_by_name FROM purchases p LEFT JOIN users voider ON voider.id = p.voided_by WHERE supplier_id = ?";
    $purchasesParams = [$supplierId];
    if (table_has_tenant($pdo, 'purchases')) {
        $purchasesSql .= " AND p.tenant_id = ?";
        $purchasesParams[] = $tenantId;
    }
    $purchasesSql .= " ORDER BY purchase_date DESC, id DESC";
    $purchasesStmt = $pdo->prepare($purchasesSql);
    $purchasesStmt->execute($purchasesParams);
    $purchases = $purchasesStmt->fetchAll();

    $openSql = "SELECT id, purchase_number, purchase_date, total_amount, remaining_amount FROM purchases WHERE supplier_id = ? AND COALESCE(is_void, 0) = 0 AND remaining_amount > 0";
    $openParams = [$supplierId];
    if (table_has_tenant($pdo, 'purchases')) {
        $openSql .= " AND tenant_id = ?";
        $openParams[] = $tenantId;
    }
    $openSql .= " ORDER BY purchase_date ASC, id ASC";
    $openPurchasesStmt = $pdo->prepare($openSql);
    $openPurchasesStmt->execute($openParams);
    $openPurchases = $openPurchasesStmt->fetchAll();

    $paymentsSql = "SELECT sp.*, pv.voucher_number, pv.id AS voucher_id, p.purchase_number, voider.full_name AS voided_by_name FROM supplier_payments sp LEFT JOIN payment_vouchers pv ON pv.supplier_payment_id = sp.id LEFT JOIN purchases p ON p.id = sp.purchase_id LEFT JOIN users voider ON voider.id = sp.voided_by WHERE sp.supplier_id = ?";
    $paymentsParams = [$supplierId];
    if (table_has_tenant($pdo, 'supplier_payments')) {
        $paymentsSql .= " AND sp.tenant_id = ?";
        $paymentsParams[] = $tenantId;
    }
    if (table_has_tenant($pdo, 'purchases')) {
        $paymentsSql .= " AND p.tenant_id = ?";
        $paymentsParams[] = $tenantId;
    }
    $paymentsSql .= " ORDER BY sp.payment_date DESC, sp.id DESC";
    $paymentsStmt = $pdo->prepare($paymentsSql);
    $paymentsStmt->execute($paymentsParams);
    $payments = $paymentsStmt->fetchAll();
} catch (Throwable $e) {
    $error_message = $e->getMessage();
    $supplier = null;
    $summary = ['total_purchases' => 0, 'total_paid' => 0, 'outstanding_amount' => 0, 'purchases_count' => 0];
    $purchases = [];
    $openPurchases = [];
    $payments = [];
}

include '../../includes/header.php';
?>
<div class="container-fluid">
    <?php if ($supplier): ?>
        <div class="row mb-4">
            <div class="col-lg-8 mb-3"><div class="card h-100"><div class="card-body"><div class="d-flex justify-content-between align-items-start gap-3 flex-wrap"><div><h3 class="mb-2"><?php echo htmlspecialchars($supplier['name']); ?></h3><div class="text-muted mb-1">المسؤول: <?php echo htmlspecialchars($supplier['contact_person'] ?: '-'); ?></div><div class="text-muted mb-1">الجوال: <?php echo htmlspecialchars($supplier['phone'] ?: '-'); ?></div><div class="text-muted mb-1">البريد: <?php echo htmlspecialchars($supplier['email'] ?: '-'); ?></div><div class="text-muted">العنوان: <?php echo htmlspecialchars($supplier['address'] ?: '-'); ?></div></div><div class="d-flex gap-2 flex-wrap"><a href="print.php?id=<?php echo $supplierId; ?>" target="_blank" class="btn btn-outline-secondary">طباعة كشف الحساب</a></div></div><?php if (!empty($supplier['notes'])): ?><hr><div><strong>ملاحظات:</strong> <?php echo nl2br(htmlspecialchars($supplier['notes'])); ?></div><?php endif; ?></div></div></div>
            <div class="col-lg-4 mb-3"><div class="card h-100"><div class="card-header">تسجيل دفعة للمورد</div><div class="card-body"><?php if ($openPurchases): ?><form method="POST"><input type="hidden" name="action" value="add_payment"><?php echo csrf_input(); ?><div class="mb-3"><label class="form-label">فاتورة الشراء</label><select class="form-select" name="purchase_id" required><?php foreach ($openPurchases as $purchase): ?><option value="<?php echo (int) $purchase['id']; ?>"><?php echo htmlspecialchars($purchase['purchase_number']); ?> | متبقي <?php echo number_format((float) $purchase['remaining_amount'], 2); ?> ر.س</option><?php endforeach; ?></select></div><div class="mb-3"><label class="form-label">المبلغ</label><input type="number" class="form-control" name="amount" step="0.01" min="0.01" required></div><div class="mb-3"><label class="form-label">طريقة الدفع</label><select class="form-select" name="payment_method"><option value="cash">كاش</option><option value="network">شبكة / بنك</option></select></div><div class="mb-3"><label class="form-label">ملاحظات</label><textarea class="form-control" name="notes" rows="2"></textarea></div><button type="submit" class="btn btn-primary w-100">حفظ الدفعة وإنشاء سند صرف</button></form><?php else: ?><div class="text-success">لا توجد مبالغ مستحقة على هذا المورد حالياً.</div><?php endif; ?></div></div></div>
        </div>

        <div class="row mb-4"><div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body"><div class="text-muted mb-2">عدد فواتير الشراء</div><div class="h4 mb-0"><?php echo (int) $summary['purchases_count']; ?></div></div></div></div><div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body"><div class="text-muted mb-2">إجمالي المشتريات</div><div class="h4 mb-0"><?php echo number_format((float) $summary['total_purchases'], 2); ?> ر.س</div></div></div></div><div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body"><div class="text-muted mb-2">إجمالي المدفوع</div><div class="h4 mb-0 text-success"><?php echo number_format((float) $summary['total_paid'], 2); ?> ر.س</div></div></div></div><div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body"><div class="text-muted mb-2">الرصيد المستحق</div><div class="h4 mb-0 text-danger"><?php echo number_format((float) $summary['outstanding_amount'], 2); ?> ر.س</div></div></div></div></div>

        <div class="card mb-4"><div class="card-header">فواتير الشراء</div><div class="card-body"><?php if ($purchases): ?><div class="table-responsive"><table class="table table-hover"><thead><tr><th>رقم الشراء</th><th>التاريخ</th><th>الإجمالي</th><th>المدفوع</th><th>المتبقي</th><th>طريقة الدفع</th><th>الحالة</th><th>سجل الإلغاء</th></tr></thead><tbody><?php foreach ($purchases as $purchase): ?><tr><td><?php echo htmlspecialchars($purchase['purchase_number']); ?></td><td><?php echo htmlspecialchars($purchase['purchase_date']); ?></td><td><?php echo number_format((float) $purchase['total_amount'], 2); ?> ر.س</td><td><?php echo number_format((float) $purchase['cash_paid'] + (float) $purchase['network_paid'], 2); ?> ر.س</td><td class="<?php echo (float) $purchase['remaining_amount'] > 0 ? 'text-danger fw-bold' : 'text-success fw-bold'; ?>"><?php echo number_format((float) $purchase['remaining_amount'], 2); ?> ر.س</td><td><?php echo htmlspecialchars(get_status_name($purchase['payment_method'])); ?></td><td><?php echo (int) ($purchase['is_void'] ?? 0) === 1 ? '<span class="badge bg-danger">ملغاة</span>' : '<span class="badge bg-success">نشطة</span>'; ?></td><td><?php if ((int) ($purchase['is_void'] ?? 0) === 1): ?><div class="small text-danger"><?php echo htmlspecialchars($purchase['voided_by_name'] ?: '-'); ?></div><div class="small text-muted"><?php echo htmlspecialchars($purchase['voided_at'] ?: '-'); ?></div><div class="small"><?php echo htmlspecialchars($purchase['void_reason'] ?: '-'); ?></div><?php else: ?>-<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="text-center text-muted py-3">لا توجد فواتير شراء لهذا المورد.</div><?php endif; ?></div></div>

        <div class="card"><div class="card-header">دفعات المورد وسندات الصرف</div><div class="card-body"><?php if ($payments): ?><div class="table-responsive"><table class="table table-hover"><thead><tr><th>رقم الدفعة</th><th>سند الصرف</th><th>رقم الشراء</th><th>التاريخ</th><th>الطريقة</th><th>المبلغ</th><th>الحالة</th><th>سجل العكس</th><th>الطباعة</th><th>الإجراء</th></tr></thead><tbody><?php foreach ($payments as $payment): ?><tr><td><?php echo htmlspecialchars($payment['payment_number']); ?></td><td><?php echo htmlspecialchars($payment['voucher_number'] ?: '-'); ?></td><td><?php echo htmlspecialchars($payment['purchase_number'] ?: '-'); ?></td><td><?php echo date('Y-m-d H:i', strtotime($payment['payment_date'])); ?></td><td><?php echo htmlspecialchars(get_status_name($payment['payment_method'])); ?></td><td><?php echo number_format((float) $payment['amount'], 2); ?> ر.س</td><td><?php echo (int) ($payment['is_void'] ?? 0) === 1 ? '<span class="badge bg-danger">معكوسة</span>' : '<span class="badge bg-success">نشطة</span>'; ?></td><td><?php if ((int) ($payment['is_void'] ?? 0) === 1): ?><div class="small text-danger"><?php echo htmlspecialchars($payment['voided_by_name'] ?: '-'); ?></div><div class="small text-muted"><?php echo htmlspecialchars($payment['voided_at'] ?: '-'); ?></div><div class="small"><?php echo htmlspecialchars($payment['void_reason'] ?: '-'); ?></div><?php else: ?>-<?php endif; ?></td><td><?php if (!empty($payment['voucher_id'])): ?><a href="voucher_print.php?id=<?php echo (int) $payment['voucher_id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary">سند الصرف</a><?php else: ?>-<?php endif; ?></td><td><?php if ((int) ($payment['is_void'] ?? 0) === 0): ?><form method="POST" action="reverse_payment.php" onsubmit="return confirm('تأكيد عكس دفعة المورد؟');" class="d-inline"><?php echo csrf_input(); ?><input type="hidden" name="payment_id" value="<?php echo (int) $payment['id']; ?>"><input type="hidden" name="reason" value="عكس دفعة مورد من كشف المورد"><input type="hidden" name="redirect_to" value="view.php?id=<?php echo (int) $supplierId; ?>"><button type="submit" class="btn btn-sm btn-outline-danger">عكس</button></form><?php else: ?><span class="text-muted">تم العكس</span><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="text-center text-muted py-3">لا توجد دفعات مسجلة لهذا المورد.</div><?php endif; ?></div></div>
    <?php endif; ?>
</div>
<?php include '../../includes/footer.php'; ?>

