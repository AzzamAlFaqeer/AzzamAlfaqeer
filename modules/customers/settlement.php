<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';

require_permission('payments');

$page_title = 'سداد مديونية عميل';
$customerId = (int) ($_GET['customer_id'] ?? $_POST['customer_id'] ?? 0);
$success_message = '';
$error_message = '';
$tenantId = current_tenant_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    try {
        $result = record_customer_batch_payment($pdo, [
            'customer_id' => $customerId,
            'payment_method' => $_POST['payment_method'] ?? 'cash',
            'payment_date' => $_POST['payment_date'] ?? date('Y-m-d'),
            'notes' => $_POST['notes'] ?? '',
            'received_by' => (int) ($_SESSION['user_id'] ?? 0),
            'allocations' => $_POST['allocations'] ?? [],
            'tenant_id' => $tenantId,
        ]);

        $_SESSION['success_message'] = 'تم تسجيل سداد مجمّع للعميل بنجاح برقم سند ' . $result['receipt_number'] . '.';
        header('Location: ../payments/receipt_print.php?id=' . (int) $result['voucher_id']);
        exit;
    } catch (Throwable $e) {
        $error_message = $e->getMessage();
    }
}

$customers = $pdo->query("
    SELECT id, name, phone
    FROM customers
    WHERE is_active = 1
    ORDER BY name
")->fetchAll();

$customer = null;
$openInvoices = [];
$customerSummary = ['total_due' => 0, 'invoices_count' => 0];

if ($customerId > 0) {
    $customerSql = "SELECT id, name, phone FROM customers WHERE id = ? AND is_active = 1";
    $customerParams = [$customerId];
    if (table_has_tenant($pdo, 'customers')) {
        $customerSql .= " AND tenant_id = ?";
        $customerParams[] = $tenantId;
    }
    $customerSql .= " LIMIT 1";
    $customerStmt = $pdo->prepare($customerSql);
    $customerStmt->execute($customerParams);
    $customer = $customerStmt->fetch();

    if ($customer) {
        $summaryStmt = $pdo->prepare("
            SELECT
                COALESCE(SUM(i.remaining_credit), 0) AS total_due,
                COUNT(*) AS invoices_count
            FROM invoices i
            WHERE i.customer_id = ? AND COALESCE(i.is_void, 0) = 0 AND i.remaining_credit > 0
        ");
        $summaryStmt->execute([$customerId]);
        $customerSummary = $summaryStmt->fetch() ?: $customerSummary;

        $invoicesStmt = $pdo->prepare("
            SELECT
                i.id,
                i.invoice_number,
                i.invoice_date,
                i.total_amount,
                i.cash_paid,
                i.network_paid,
                i.remaining_credit,
                cc.plate_number
            FROM invoices i
            LEFT JOIN customer_cars cc ON cc.id = i.customer_car_id
            WHERE i.customer_id = ? AND COALESCE(i.is_void, 0) = 0 AND i.remaining_credit > 0
            ORDER BY i.invoice_date ASC, i.id ASC
        ");
        $invoicesStmt->execute([$customerId]);
        $openInvoices = $invoicesStmt->fetchAll();
    }
}

include '../../includes/header.php';
?>
<div class="container-fluid">
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h2 class="mb-1">سداد مجمّع لمديونية العملاء</h2>
                    <p class="text-muted mb-0">اختر العميل ثم وزّع السداد على الفواتير المفتوحة. سيقوم النظام بإنشاء سند قبض واحد وتحديث حالة كل فاتورة تلقائيًا.</p>
                </div>
                <a href="credit.php" class="btn btn-outline-primary">الرجوع إلى تقرير الذمم</a>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-lg-6">
                    <label class="form-label">العميل</label>
                    <select name="customer_id" class="form-select" onchange="this.form.submit()">
                        <option value="0">اختر العميل</option>
                        <?php foreach ($customers as $customerOption): ?>
                            <option value="<?php echo (int) $customerOption['id']; ?>" <?php echo $customerId === (int) $customerOption['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($customerOption['name'] . ' - ' . $customerOption['phone']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-2">
                    <button type="submit" class="btn btn-primary w-100">عرض الذمم</button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($customer): ?>
        <div class="row g-3 mb-4">
            <div class="col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-muted mb-2">العميل</div>
                        <div class="fs-4 fw-bold"><?php echo htmlspecialchars($customer['name']); ?></div>
                        <div class="small text-muted mt-2"><?php echo htmlspecialchars($customer['phone']); ?></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-muted mb-2">عدد الفواتير المفتوحة</div>
                        <div class="fs-4 fw-bold"><?php echo (int) ($customerSummary['invoices_count'] ?? 0); ?></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-muted mb-2">إجمالي المديونية الحالية</div>
                        <div class="fs-4 fw-bold text-danger"><?php echo format_amount((float) ($customerSummary['total_due'] ?? 0)); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($openInvoices): ?>
            <form method="POST" class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">توزيع السداد على الفواتير المفتوحة</h5>
                </div>
                <div class="card-body">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="customer_id" value="<?php echo (int) $customerId; ?>">

                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <label class="form-label">تاريخ السداد</label>
                            <input type="date" class="form-control" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">طريقة السداد</label>
                            <select class="form-select" name="payment_method" required>
                                <option value="cash">كاش</option>
                                <option value="network">شبكة / بنك</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">إدخال مبلغ إجمالي للتوزيع</label>
                            <input type="number" class="form-control" id="bulkAmount" step="0.01" min="0" placeholder="مثال: 1500">
                        </div>
                        <div class="col-md-3 d-flex align-items-end gap-2">
                            <button type="button" class="btn btn-outline-primary w-100" onclick="autoAllocate()">توزيع تلقائي</button>
                            <button type="button" class="btn btn-outline-secondary w-100" onclick="clearAllocations()">مسح</button>
                        </div>
                        <div class="col-12">
                            <label class="form-label">ملاحظات السداد</label>
                            <input type="text" class="form-control" name="notes" placeholder="مثال: سداد مجمّع على عدة سيارات">
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>الفاتورة</th>
                                    <th>التاريخ</th>
                                    <th>السيارة</th>
                                    <th>الإجمالي</th>
                                    <th>المسدّد</th>
                                    <th>المتبقي</th>
                                    <th style="width: 180px;">مبلغ السداد الآن</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($openInvoices as $invoice): ?>
                                    <tr>
                                        <td class="fw-semibold"><?php echo htmlspecialchars($invoice['invoice_number']); ?></td>
                                        <td><?php echo htmlspecialchars(date('Y-m-d', strtotime($invoice['invoice_date']))); ?></td>
                                        <td><?php echo htmlspecialchars($invoice['plate_number'] ?: '-'); ?></td>
                                        <td><?php echo format_amount((float) $invoice['total_amount']); ?></td>
                                        <td><?php echo format_amount((float) $invoice['cash_paid'] + (float) $invoice['network_paid']); ?></td>
                                        <td class="text-danger fw-bold"><?php echo format_amount((float) $invoice['remaining_credit']); ?></td>
                                        <td>
                                            <input
                                                type="number"
                                                class="form-control allocation-input"
                                                name="allocations[<?php echo (int) $invoice['id']; ?>]"
                                                value=""
                                                step="0.01"
                                                min="0"
                                                max="<?php echo htmlspecialchars((string) $invoice['remaining_credit']); ?>"
                                                data-remaining="<?php echo htmlspecialchars((string) $invoice['remaining_credit']); ?>"
                                                data-invoice="<?php echo htmlspecialchars($invoice['invoice_number']); ?>"
                                                oninput="updateTotals()"
                                            >
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="5" class="text-start">إجمالي السداد المحدد</th>
                                    <th colspan="2"><span id="selectedTotal" class="fw-bold text-success"><?= format_amount(0) ?></span></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div class="text-muted">سيتم إنشاء سند قبض واحد وربط السداد داخليًا بالفواتير المحددة.</div>
                    <button type="submit" class="btn btn-success btn-lg">حفظ السداد المجمّع</button>
                </div>
            </form>
        <?php else: ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center text-success py-5">لا توجد فواتير مفتوحة على هذا العميل حاليًا.</div>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center text-muted py-5">اختر عميلًا لعرض الفواتير المفتوحة وإجراء السداد المجمّع.</div>
        </div>
    <?php endif; ?>
</div>

<script>
function updateTotals() {
    let total = 0;
    document.querySelectorAll('.allocation-input').forEach(function(input) {
        const value = parseFloat(input.value || '0');
        if (!Number.isNaN(value) && value > 0) {
            total += value;
        }
    });
    document.getElementById('selectedTotal').textContent = total.toFixed(2) + ' ' + <?= json_encode(currency_symbol()) ?>;
}

function clearAllocations() {
    document.querySelectorAll('.allocation-input').forEach(function(input) {
        input.value = '';
    });
    updateTotals();
}

function autoAllocate() {
    let remaining = parseFloat(document.getElementById('bulkAmount').value || '0');
    if (Number.isNaN(remaining) || remaining <= 0) {
        alert('أدخل مبلغًا صحيحًا للتوزيع التلقائي.');
        return;
    }

    document.querySelectorAll('.allocation-input').forEach(function(input) {
        const invoiceRemaining = parseFloat(input.dataset.remaining || '0');
        if (remaining <= 0) {
            input.value = '';
            return;
        }

        const allocated = Math.min(invoiceRemaining, remaining);
        input.value = allocated.toFixed(2);
        remaining -= allocated;
    });

    updateTotals();
}
</script>
<?php include '../../includes/footer.php'; ?>
