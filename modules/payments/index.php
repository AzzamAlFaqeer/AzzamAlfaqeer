<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';

require_admin();

$page_title = 'السندات العامة';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add_receipt') {
            $result = record_general_receipt_voucher($pdo, [
                'account_id' => $_POST['receipt_account_id'] ?? 0,
                'amount' => $_POST['receipt_amount'] ?? 0,
                'receipt_date' => $_POST['receipt_date'] ?? date('Y-m-d'),
                'payment_method' => $_POST['receipt_payment_method'] ?? 'cash',
                'received_from_name' => $_POST['received_from_name'] ?? '',
                'reference_number' => $_POST['receipt_reference_number'] ?? '',
                'notes' => $_POST['receipt_notes'] ?? '',
                'received_by' => $_SESSION['user_id'] ?? 0,
                'tenant_id' => $tenantId,
            ]);

            $_SESSION['success_message'] = 'تم إنشاء سند القبض العام رقم ' . $result['receipt_number'] . ' بنجاح.';
        } elseif ($action === 'add_payment') {
            $result = record_general_payment_voucher($pdo, [
                'account_id' => $_POST['payment_account_id'] ?? 0,
                'amount' => $_POST['payment_amount'] ?? 0,
                'payment_date' => $_POST['payment_date'] ?? date('Y-m-d'),
                'payment_method' => $_POST['payment_method'] ?? 'cash',
                'paid_to_name' => $_POST['paid_to_name'] ?? '',
                'reference_number' => $_POST['payment_reference_number'] ?? '',
                'notes' => $_POST['payment_notes'] ?? '',
                'paid_by' => $_SESSION['user_id'] ?? 0,
                'tenant_id' => $tenantId,
            ]);

            $_SESSION['success_message'] = 'تم إنشاء سند الصرف العام رقم ' . $result['voucher_number'] . ' بنجاح.';
        } elseif ($action === 'reverse_receipt') {
            $result = reverse_general_receipt_voucher(
                $pdo,
                (int) ($_POST['voucher_id'] ?? 0),
                trim((string) ($_POST['reason'] ?? 'عكس سند قبض عام من شاشة السندات العامة')),
                (int) ($_SESSION['user_id'] ?? 0)
            );

            $_SESSION['success_message'] = 'تم عكس سند القبض العام رقم ' . $result['receipt_number'] . '.';
        } elseif ($action === 'reverse_payment') {
            $result = reverse_general_payment_voucher(
                $pdo,
                (int) ($_POST['voucher_id'] ?? 0),
                trim((string) ($_POST['reason'] ?? 'عكس سند صرف عام من شاشة السندات العامة')),
                (int) ($_SESSION['user_id'] ?? 0)
            );

            $_SESSION['success_message'] = 'تم عكس سند الصرف العام رقم ' . $result['voucher_number'] . '.';
        }

        header('Location: index.php');
        exit;
    } catch (Throwable $e) {
        $error_message = $e->getMessage();
    }
}

ensure_default_accounts($pdo);

$schemaReady = table_exists($pdo, 'general_receipt_vouchers') && table_exists($pdo, 'general_payment_vouchers');
$accounts = [];
$receiptStats = ['active_total' => 0, 'active_count' => 0];
$paymentStats = ['active_total' => 0, 'active_count' => 0];
$receipts = [];
$payments = [];

if ($schemaReady) {
    $accountsStmt = $pdo->query("
        SELECT id, account_code, account_name, account_type
        FROM accounts
        WHERE is_active = 1 AND account_code NOT IN ('1000', '1010')
        ORDER BY account_code ASC
    ");
    $accounts = $accountsStmt->fetchAll();

    $receiptStatsStmt = $pdo->query("
        SELECT
            COALESCE(SUM(CASE WHEN COALESCE(is_void, 0) = 0 THEN amount ELSE 0 END), 0) AS active_total,
            SUM(CASE WHEN COALESCE(is_void, 0) = 0 THEN 1 ELSE 0 END) AS active_count
        FROM general_receipt_vouchers
    ");
    $receiptStats = $receiptStatsStmt->fetch() ?: $receiptStats;

    $paymentStatsStmt = $pdo->query("
        SELECT
            COALESCE(SUM(CASE WHEN COALESCE(is_void, 0) = 0 THEN amount ELSE 0 END), 0) AS active_total,
            SUM(CASE WHEN COALESCE(is_void, 0) = 0 THEN 1 ELSE 0 END) AS active_count
        FROM general_payment_vouchers
    ");
    $paymentStats = $paymentStatsStmt->fetch() ?: $paymentStats;

    $receiptsStmt = $pdo->query("
        SELECT
            grv.*, a.account_code, a.account_name,
            receiver.full_name AS received_by_name,
            voider.full_name AS voided_by_name
        FROM general_receipt_vouchers grv
        INNER JOIN accounts a ON a.id = grv.account_id
        LEFT JOIN users receiver ON receiver.id = grv.received_by
        LEFT JOIN users voider ON voider.id = grv.voided_by
        ORDER BY grv.receipt_date DESC, grv.id DESC
        LIMIT 50
    ");
    $receipts = $receiptsStmt->fetchAll();

    $paymentsStmt = $pdo->query("
        SELECT
            gpv.*, a.account_code, a.account_name,
            payer.full_name AS paid_by_name,
            voider.full_name AS voided_by_name
        FROM general_payment_vouchers gpv
        INNER JOIN accounts a ON a.id = gpv.account_id
        LEFT JOIN users payer ON payer.id = gpv.paid_by
        LEFT JOIN users voider ON voider.id = gpv.voided_by
        ORDER BY gpv.payment_date DESC, gpv.id DESC
        LIMIT 50
    ");
    $payments = $paymentsStmt->fetchAll();
} else {
    $warning_message = 'ميزة السندات العامة تحتاج تنفيذ آخر تحديث لقاعدة البيانات قبل استخدامها.';
}

include '../../includes/header.php';
?>
<div class="container-fluid">
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted mb-2">سندات القبض النشطة</div>
                    <div class="fs-3 fw-bold"><?php echo (int) ($receiptStats['active_count'] ?? 0); ?></div>
                    <div class="small text-success mt-2"><?php echo number_format((float) ($receiptStats['active_total'] ?? 0), 2); ?> ر.س</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted mb-2">سندات الصرف النشطة</div>
                    <div class="fs-3 fw-bold"><?php echo (int) ($paymentStats['active_count'] ?? 0); ?></div>
                    <div class="small text-danger mt-2"><?php echo number_format((float) ($paymentStats['active_total'] ?? 0), 2); ?> ر.س</div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <h5 class="mb-2">ملاحظات العمل</h5>
                    <div class="text-muted">استخدم سند القبض العام عند استلام مبلغ غير مربوط مباشرة بفاتورة عميل، واستخدم سند الصرف العام عند صرف مبلغ عام غير مربوط مباشرة بمورد أو مصروف مفهرس. كل سند ينشئ قيد يومية تلقائي ويمكن عكسه لاحقًا.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white"><h5 class="mb-0">إضافة سند قبض عام</h5></div>
                <div class="card-body">
                    <form method="POST" class="row g-3">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="action" value="add_receipt">
                        <div class="col-md-6"><label class="form-label">التاريخ</label><input type="date" class="form-control" name="receipt_date" value="<?php echo date('Y-m-d'); ?>" required></div>
                        <div class="col-md-6"><label class="form-label">طريقة القبض</label><select class="form-select" name="receipt_payment_method" required><option value="cash">كاش</option><option value="network">شبكة / بنك</option></select></div>
                        <div class="col-md-6"><label class="form-label">استلمنا من</label><input type="text" class="form-control" name="received_from_name" required></div>
                        <div class="col-md-6"><label class="form-label">المبلغ</label><input type="number" class="form-control" name="receipt_amount" step="0.01" min="0.01" required></div>
                        <div class="col-12">
                            <label class="form-label">الحساب المقابل</label>
                            <select class="form-select" name="receipt_account_id" required>
                                <option value="">اختر الحساب المقابل</option>
                                <?php foreach ($accounts as $account): ?>
                                    <option value="<?php echo (int) $account['id']; ?>"><?php echo htmlspecialchars($account['account_code'] . ' - ' . $account['account_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">سيكون القيد: مدين الصندوق / البنك ، دائن الحساب المقابل.</div>
                        </div>
                        <div class="col-md-6"><label class="form-label">رقم مرجع</label><input type="text" class="form-control" name="receipt_reference_number" placeholder="اختياري"></div>
                        <div class="col-md-6"><label class="form-label">ملاحظات</label><input type="text" class="form-control" name="receipt_notes" placeholder="اختياري"></div>
                        <div class="col-12"><button type="submit" class="btn btn-success"><i class="fas fa-plus"></i> <span>حفظ سند القبض</span></button></div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white"><h5 class="mb-0">إضافة سند صرف عام</h5></div>
                <div class="card-body">
                    <form method="POST" class="row g-3">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="action" value="add_payment">
                        <div class="col-md-6"><label class="form-label">التاريخ</label><input type="date" class="form-control" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required></div>
                        <div class="col-md-6"><label class="form-label">طريقة الصرف</label><select class="form-select" name="payment_method" required><option value="cash">كاش</option><option value="network">شبكة / بنك</option></select></div>
                        <div class="col-md-6"><label class="form-label">صرفنا إلى</label><input type="text" class="form-control" name="paid_to_name" required></div>
                        <div class="col-md-6"><label class="form-label">المبلغ</label><input type="number" class="form-control" name="payment_amount" step="0.01" min="0.01" required></div>
                        <div class="col-12">
                            <label class="form-label">الحساب المقابل</label>
                            <select class="form-select" name="payment_account_id" required>
                                <option value="">اختر الحساب المقابل</option>
                                <?php foreach ($accounts as $account): ?>
                                    <option value="<?php echo (int) $account['id']; ?>"><?php echo htmlspecialchars($account['account_code'] . ' - ' . $account['account_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">سيكون القيد: مدين الحساب المقابل ، دائن الصندوق / البنك.</div>
                        </div>
                        <div class="col-md-6"><label class="form-label">رقم مرجع</label><input type="text" class="form-control" name="payment_reference_number" placeholder="اختياري"></div>
                        <div class="col-md-6"><label class="form-label">ملاحظات</label><input type="text" class="form-control" name="payment_notes" placeholder="اختياري"></div>
                        <div class="col-12"><button type="submit" class="btn btn-danger"><i class="fas fa-plus"></i> <span>حفظ سند الصرف</span></button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0">سندات القبض العامة الأخيرة</h5>
            <span class="text-muted small">آخر 50 سندًا</span>
        </div>
        <div class="card-body">
            <?php if ($receipts): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>رقم السند</th><th>التاريخ</th><th>استلمنا من</th><th>الحساب المقابل</th><th>الطريقة</th><th>المبلغ</th><th>الحالة</th><th>الطباعة</th><th>العكس</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($receipts as $receipt): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($receipt['receipt_number']); ?></td>
                                    <td><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($receipt['receipt_date']))); ?></td>
                                    <td><?php echo htmlspecialchars($receipt['received_from_name']); ?></td>
                                    <td><?php echo htmlspecialchars($receipt['account_code'] . ' - ' . $receipt['account_name']); ?></td>
                                    <td><?php echo htmlspecialchars(get_status_name($receipt['payment_method'])); ?></td>
                                    <td><?php echo number_format((float) $receipt['amount'], 2); ?> ر.س</td>
                                    <td><?php if ((int) ($receipt['is_void'] ?? 0) === 1): ?><span class="badge bg-danger">معكوس</span><div class="small text-muted mt-1"><?php echo htmlspecialchars($receipt['voided_at'] ?: '-'); ?></div><?php else: ?><span class="badge bg-success">نشط</span><?php endif; ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="receipt_print.php?id=<?php echo (int) $receipt['id']; ?>&pdf=1" target="_blank" class="btn btn-sm btn-outline-primary">طباعة</a>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ((int) ($receipt['is_void'] ?? 0) === 0): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('تأكيد عكس سند القبض العام؟');">
                                                <?php echo csrf_input(); ?>
                                                <input type="hidden" name="action" value="reverse_receipt">
                                                <input type="hidden" name="voucher_id" value="<?php echo (int) $receipt['id']; ?>">
                                                <input type="hidden" name="reason" value="عكس سند قبض عام من شاشة السندات العامة">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">عكس</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted small"><?php echo htmlspecialchars($receipt['void_reason'] ?: 'تم العكس'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-muted">لا توجد سندات قبض عامة مسجلة حتى الآن.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0">سندات الصرف العامة الأخيرة</h5>
            <span class="text-muted small">آخر 50 سندًا</span>
        </div>
        <div class="card-body">
            <?php if ($payments): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>رقم السند</th><th>التاريخ</th><th>صرفنا إلى</th><th>الحساب المقابل</th><th>الطريقة</th><th>المبلغ</th><th>الحالة</th><th>الطباعة</th><th>العكس</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($payment['voucher_number']); ?></td>
                                    <td><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($payment['payment_date']))); ?></td>
                                    <td><?php echo htmlspecialchars($payment['paid_to_name']); ?></td>
                                    <td><?php echo htmlspecialchars($payment['account_code'] . ' - ' . $payment['account_name']); ?></td>
                                    <td><?php echo htmlspecialchars(get_status_name($payment['payment_method'])); ?></td>
                                    <td><?php echo number_format((float) $payment['amount'], 2); ?> ر.س</td>
                                    <td><?php if ((int) ($payment['is_void'] ?? 0) === 1): ?><span class="badge bg-danger">معكوس</span><div class="small text-muted mt-1"><?php echo htmlspecialchars($payment['voided_at'] ?: '-'); ?></div><?php else: ?><span class="badge bg-success">نشط</span><?php endif; ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="payment_print.php?id=<?php echo (int) $payment['id']; ?>&pdf=1" target="_blank" class="btn btn-sm btn-outline-primary">طباعة</a>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ((int) ($payment['is_void'] ?? 0) === 0): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('تأكيد عكس سند الصرف العام؟');">
                                                <?php echo csrf_input(); ?>
                                                <input type="hidden" name="action" value="reverse_payment">
                                                <input type="hidden" name="voucher_id" value="<?php echo (int) $payment['id']; ?>">
                                                <input type="hidden" name="reason" value="عكس سند صرف عام من شاشة السندات العامة">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">عكس</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted small"><?php echo htmlspecialchars($payment['void_reason'] ?: 'تم العكس'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-muted">لا توجد سندات صرف عامة مسجلة حتى الآن.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>



