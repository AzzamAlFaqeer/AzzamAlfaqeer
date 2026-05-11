<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/business_logic.php';

require_permission('invoices');

$id = (int) ($_GET['id'] ?? 0);
$tenantId = current_tenant_id();
$pageTitle = 'عرض الفاتورة';
$error_message = '';

try {
    $invoiceSql = "SELECT i.*, c.name AS customer_name, c.phone AS customer_phone, cc.plate_number, e.name AS employee_name FROM invoices i LEFT JOIN customers c ON c.id = i.customer_id";
    if (tenant_column_exists($pdo, 'customers', 'tenant_id')) {
        $invoiceSql .= " AND c.tenant_id = " . (int) $tenantId;
    }
    $invoiceSql .= " LEFT JOIN customer_cars cc ON cc.id = i.customer_car_id";
    if (tenant_column_exists($pdo, 'customer_cars', 'tenant_id')) {
        $invoiceSql .= " AND cc.tenant_id = " . (int) $tenantId;
    }
    $invoiceSql .= " LEFT JOIN employees e ON e.id = i.employee_id";
    if (tenant_column_exists($pdo, 'employees', 'tenant_id')) {
        $invoiceSql .= " AND e.tenant_id = " . (int) $tenantId;
    }
    $invoiceSql .= " WHERE i.id = ?";
    $invoiceParams = [$id];
    if (tenant_column_exists($pdo, 'invoices', 'tenant_id')) {
        $invoiceSql .= " AND i.tenant_id = ?";
        $invoiceParams[] = $tenantId;
    }
    $invoiceSql .= " LIMIT 1";
    $stmt = $pdo->prepare($invoiceSql);
    $stmt->execute($invoiceParams);
    $invoice = $stmt->fetch();
    if (!$invoice) {
        throw new RuntimeException('الفاتورة غير موجودة.');
    }

    $itemsSql = "SELECT ii.* 
                 FROM invoice_items ii 
                 WHERE ii.invoice_id = ?";
    $itemsParams = [$id];
    if (tenant_column_exists($pdo, 'invoice_items', 'tenant_id')) {
        $itemsSql .= " AND ii.tenant_id = ?";
        $itemsParams[] = $tenantId;
    }
    $itemsSql .= " ORDER BY ii.id ASC";
    $itemsStmt = $pdo->prepare($itemsSql);
    $itemsStmt->execute($itemsParams);
    $items = $itemsStmt->fetchAll();

    if (table_exists($pdo, 'general_receipt_vouchers')) {
        $paymentsSql = "SELECT cp.*, grv.receipt_number AS batch_receipt_number FROM customer_payments cp LEFT JOIN general_receipt_vouchers grv ON grv.id = cp.general_receipt_voucher_id WHERE cp.invoice_id = ?";
    } else {
        $paymentsSql = "SELECT cp.*, NULL AS batch_receipt_number FROM customer_payments cp WHERE cp.invoice_id = ?";
    }
    $paymentsParams = [$id];
    if (tenant_column_exists($pdo, 'customer_payments', 'tenant_id')) {
        $paymentsSql .= " AND cp.tenant_id = ?";
        $paymentsParams[] = $tenantId;
    }
    $paymentsSql .= " ORDER BY cp.payment_date DESC, cp.id DESC";
    $paymentsStmt = $pdo->prepare($paymentsSql);
    $paymentsStmt->execute($paymentsParams);
    $payments = $paymentsStmt->fetchAll();

    $activePayments = array_filter($payments, static fn($row) => (int) ($row['is_void'] ?? 0) === 0);
} catch (Throwable $e) {
    $error_message = $e->getMessage();
}

include __DIR__ . '/../../includes/header.php';
?>

<?php if ($error_message !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php elseif ($invoice): ?>

<div class="container-fluid">
    <!-- Header with actions -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h4 class="mb-1">
                <i class="fas fa-file-invoice me-2"></i>
                فاتورة رقم: <?php echo htmlspecialchars($invoice['invoice_number']); ?>
            </h4>
            <span class="text-muted">
                <?php echo (int) ($invoice['is_void'] ?? 0) === 1 ? '<span class="badge bg-danger">ملغاة</span>' : '<span class="badge bg-success">نشطة</span>'; ?>
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> العودة للفواتير
            </a>
            <a href="../reports/jasper_report.php?type=invoice&invoice_id=<?php echo (int) $invoice['id']; ?>" class="btn btn-primary" target="_blank">
                <i class="fas fa-file-pdf me-1"></i> طباعة
            </a>
            <a href="print.php?id=<?php echo (int) $invoice['id']; ?>" class="btn btn-outline-secondary" target="_blank">
                <i class="fas fa-print me-1"></i> طباعة تقليدي
            </a>
            <?php if ((int) ($invoice['is_void'] ?? 0) === 0 && count($activePayments) === 0): ?>
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#voidModal">
                    <i class="fas fa-times me-1"></i> إلغاء الفاتورة
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main info cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-header bg-white fw-bold">
                    <i class="fas fa-info-circle me-1"></i> معلومات الفاتورة
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr><th width="35%">رقم الفاتورة</th><td><?php echo htmlspecialchars($invoice['invoice_number']); ?></td></tr>
                        <tr><th>العميل</th><td><?php echo htmlspecialchars($invoice['customer_name'] ?: '-'); ?></td></tr>
                        <tr><th>الجوال</th><td><?php echo htmlspecialchars($invoice['customer_phone'] ?: '-'); ?></td></tr>
                        <tr><th>السيارة</th><td><?php echo htmlspecialchars($invoice['plate_number'] ?: '-'); ?></td></tr>
                        <tr><th>الموظف</th><td><?php echo htmlspecialchars($invoice['employee_name'] ?: '-'); ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-header bg-white fw-bold">
                    <i class="fas fa-calculator me-1"></i> الملخص المالي
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr><th width="35%">التاريخ</th><td><?php echo date('Y-m-d H:i', strtotime($invoice['invoice_date'])); ?></td></tr>
                        <tr><th>الإجمالي</th><td class="fw-bold"><?php echo number_format((float) $invoice['total_amount'], 2); ?> ر.س</td></tr>
                        <tr><th>كاش</th><td><?php echo number_format((float) $invoice['cash_paid'], 2); ?> ر.س</td></tr>
                        <tr><th>شبكة</th><td><?php echo number_format((float) $invoice['network_paid'], 2); ?> ر.س</td></tr>
                        <tr>
                            <th>المتبقي</th>
                            <td class="<?php echo (float) $invoice['remaining_credit'] > 0 ? 'text-danger fw-bold fs-5' : 'text-success fw-bold fs-5'; ?>">
                                <?php echo number_format((float) $invoice['remaining_credit'], 2); ?> ر.س
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Invoice items -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">
            <i class="fas fa-list me-1"></i> بنود الفاتورة
        </div>
        <div class="card-body p-0">
            <?php if ($items): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>النوع</th>
                                <th>البند</th>
                                <th>اللوحة</th>
                                <th>الكمية</th>
                                <th>السعر</th>
                                <th>الإجمالي</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $index => $item): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars(get_status_name($item['item_type'])); ?></td>
                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                <td><?php echo htmlspecialchars($item['car_plate'] ?: '-'); ?></td>
                                <td><?php echo number_format((float) $item['quantity'], 3); ?></td>
                                <td><?php echo number_format((float) $item['unit_price'], 2); ?> ر.س</td>
                                <td class="fw-bold"><?php echo number_format((float) $item['total_price'], 2); ?> ر.س</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-4">لا توجد بنود في هذه الفاتورة.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Payments -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-credit-card me-1"></i> دفعات العميل</span>
            <?php if ((int) ($invoice['is_void'] ?? 0) === 0): ?>
                <a href="add_payment.php?invoice_id=<?php echo (int) $invoice['id']; ?>" class="btn btn-sm btn-primary">
                    <i class="fas fa-plus me-1"></i> إضافة دفعة
                </a>
            <?php endif; ?>
        </div>
        <div class="card-body p-0">
            <?php if ($payments): ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>التاريخ</th>
                                <th>الطريقة</th>
                                <th>المبلغ</th>
                                <th>المرجع</th>
                                <th>الحالة</th>
                                <th>الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                            <tr class="<?php echo (int) ($payment['is_void'] ?? 0) === 1 ? 'table-secondary opacity-75' : ''; ?>">
                                <td><?php echo date('Y-m-d H:i', strtotime($payment['payment_date'])); ?></td>
                                <td><?php echo htmlspecialchars(get_status_name($payment['payment_method'])); ?></td>
                                <td class="fw-bold"><?php echo number_format((float) $payment['amount'], 2); ?> ر.س</td>
                                <td><?php echo htmlspecialchars($payment['batch_receipt_number'] ?: '-'); ?></td>
                                <td>
                                    <?php echo (int) ($payment['is_void'] ?? 0) === 1 
                                        ? '<span class="badge bg-danger">معكوسة</span>' 
                                        : '<span class="badge bg-success">نشطة</span>'; ?>
                                </td>
                                <td>
                                    <?php if ((int) ($payment['is_void'] ?? 0) === 0 && empty($payment['general_receipt_voucher_id'])): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                onclick="confirmReverse(<?php echo (int) $payment['id']; ?>)">
                                            <i class="fas fa-undo me-1"></i> عكس
                                        </button>
                                        <form id="reverse-form-<?php echo (int) $payment['id']; ?>" 
                                              method="POST" action="reverse_payment.php" style="display:none;">
                                            <?php echo csrf_input(); ?>
                                            <input type="hidden" name="payment_id" value="<?php echo (int) $payment['id']; ?>">
                                            <input type="hidden" name="reason" value="عكس دفعة عميل من شاشة الفاتورة">
                                            <input type="hidden" name="redirect_to" value="view.php?id=<?php echo (int) $invoice['id']; ?>">
                                        </form>
                                    <?php elseif ((int) ($payment['general_receipt_voucher_id'] ?? 0) > 0): ?>
                                        <span class="text-muted small">
                                            <a href="../payments/batch_receipt.php?id=<?php echo (int) $payment['general_receipt_voucher_id']; ?>" target="_blank">
                                                يعكس من سند القبض
                                            </a>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small">تم العكس</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-4">لا توجد دفعات مسجلة على هذه الفاتورة.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Void Modal -->
<div class="modal fade" id="voidModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="void.php">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="invoice_id" value="<?php echo (int) $invoice['id']; ?>">
                <input type="hidden" name="redirect_to" value="index.php">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-exclamation-triangle text-danger me-2"></i>
                        تأكيد إلغاء الفاتورة
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-circle me-1"></i>
                        هل أنت متأكد من إلغاء فاتورة رقم <strong><?php echo htmlspecialchars($invoice['invoice_number']); ?></strong>؟
                        <br><br>
                        <small class="text-muted">سيتم إنشاء قيد عكسي تلقائيًا في سجل التدقيق.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">سبب الإلغاء (اختياري)</label>
                        <textarea class="form-control" name="reason" rows="3" placeholder="أدخل سبب الإلغاء..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-danger">تأكيد الإلغاء</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function confirmReverse(paymentId) {
    if (confirm('هل أنت متأكد من عكس هذه الدفعة؟')) {
        document.getElementById('reverse-form-' + paymentId).submit();
    }
}
</script>

<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
