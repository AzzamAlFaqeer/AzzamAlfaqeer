<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

require_permission('invoices');

$page_title = 'إدارة الفواتير';
$success_message = '';
$error_message = '';

$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');
$customer_filter = (int) ($_GET['customer'] ?? 0);
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$per_page = 15;
$offset = ($page - 1) * $per_page;
$tenantId = current_tenant_id();

$where_clauses = ['COALESCE(i.is_void, 0) = 0'];
$params = [];
if (tenant_column_exists($pdo, 'invoices', 'tenant_id')) {
    $where_clauses[] = 'i.tenant_id = ?';
    $params[] = $tenantId;
}

if ($search !== '') {
    $where_clauses[] = '(i.invoice_number LIKE ? OR c.name LIKE ?)';
    $search_param = '%' . $search . '%';
    $params[] = $search_param;
    $params[] = $search_param;
}

if ($status_filter !== '') {
    $where_clauses[] = 'i.status = ?';
    $params[] = $status_filter;
}

if ($customer_filter > 0) {
    $where_clauses[] = 'i.customer_id = ?';
    $params[] = $customer_filter;
}

if ($date_from !== '') {
    $where_clauses[] = 'DATE(i.invoice_date) >= ?';
    $params[] = $date_from;
}

if ($date_to !== '') {
    $where_clauses[] = 'DATE(i.invoice_date) <= ?';
    $params[] = $date_to;
}

$where_sql = implode(' AND ', $where_clauses);
$invoices = [];
$customers_list = [];
$total_records = 0;

try {
    $count_stmt = $pdo->prepare("
        SELECT COUNT(*) AS total
        FROM invoices i
        LEFT JOIN customers c ON i.customer_id = c.id
        WHERE {$where_sql}
    ");
    $count_stmt->execute($params);
    $total_records = (int) $count_stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT
            i.*,
            c.name AS customer_name,
            c.phone AS customer_phone,
            u.full_name AS created_by_name,
            (i.cash_paid + i.network_paid) AS total_paid
        FROM invoices i
        LEFT JOIN customers c ON i.customer_id = c.id
        LEFT JOIN users u ON i.created_by = u.id
        WHERE {$where_sql}
        ORDER BY i.created_at DESC
        LIMIT {$per_page} OFFSET {$offset}
    ");
    $stmt->execute($params);
    $invoices = $stmt->fetchAll();

    if (tenant_column_exists($pdo, 'customers', 'tenant_id')) {
        $customers_stmt = $pdo->prepare("
        SELECT id, name
        FROM customers
        WHERE is_active = 1 AND tenant_id = ?
        ORDER BY name
    ");
        $customers_stmt->execute([$tenantId]);
        $customers_list = $customers_stmt->fetchAll();
    } else {
        $customers_stmt = $pdo->query("
        SELECT id, name
        FROM customers
        WHERE is_active = 1
        ORDER BY name
    ");
        $customers_list = $customers_stmt->fetchAll();
    }
} catch (PDOException $e) {
    $error_message = 'حدث خطأ أثناء تحميل الفواتير: ' . $e->getMessage();
}

$status_class = [
    'paid' => 'bg-success',
    'partial' => 'bg-warning text-dark',
    'unpaid' => 'bg-danger',
];

$status_name = [
    'paid' => 'مدفوعة',
    'partial' => 'مدفوعة جزئيًا',
    'unpaid' => 'غير مدفوعة',
];

include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label">بحث</label>
                            <input
                                type="text"
                                class="form-control"
                                name="search"
                                value="<?php echo htmlspecialchars($search); ?>"
                                placeholder="برقم الفاتورة أو اسم العميل"
                            >
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">الحالة</label>
                            <select class="form-select" name="status">
                                <option value="">جميع الحالات</option>
                                <option value="paid" <?php echo $status_filter === 'paid' ? 'selected' : ''; ?>>مدفوعة</option>
                                <option value="partial" <?php echo $status_filter === 'partial' ? 'selected' : ''; ?>>مدفوعة جزئيًا</option>
                                <option value="unpaid" <?php echo $status_filter === 'unpaid' ? 'selected' : ''; ?>>غير مدفوعة</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">العميل</label>
                            <select class="form-select" name="customer">
                                <option value="">جميع العملاء</option>
                                <?php foreach ($customers_list as $cust): ?>
                                    <option value="<?php echo (int) $cust['id']; ?>" <?php echo $customer_filter === (int) $cust['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cust['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">من تاريخ</label>
                            <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">إلى تاريخ</label>
                            <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                        <div class="col-md-1 d-grid">
                            <button type="submit" class="btn btn-primary" title="بحث">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span><i class="fas fa-file-invoice me-2"></i>قائمة الفواتير (<?php echo $total_records; ?>)</span>
                    <a href="pos.php" class="btn btn-sm btn-success">
                        <i class="fas fa-plus me-1"></i>فاتورة جديدة
                    </a>
                </div>
                <div class="card-body">
                    <?php if ($invoices): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>رقم الفاتورة</th>
                                        <th>العميل</th>
                                        <th>التاريخ</th>
                                        <th>الإجمالي</th>
                                        <th>كاش</th>
                                        <th>شبكة</th>
                                        <th>المتبقي</th>
                                        <th>الحالة</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($invoices as $invoice): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($invoice['invoice_number']); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($invoice['customer_name'] ?: '-'); ?>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($invoice['customer_phone'] ?? ''); ?></small>
                                            </td>
                                            <td><?php echo date('Y-m-d H:i', strtotime($invoice['invoice_date'])); ?></td>
                                            <td class="fw-bold"><?php echo number_format((float) $invoice['total_amount'], 2); ?> ر.س</td>
                                            <td class="text-success"><?php echo number_format((float) $invoice['cash_paid'], 2); ?></td>
                                            <td class="text-info"><?php echo number_format((float) $invoice['network_paid'], 2); ?></td>
                                            <td class="<?php echo (float) $invoice['remaining_credit'] > 0 ? 'text-danger fw-bold' : 'text-success'; ?>">
                                                <?php echo number_format((float) $invoice['remaining_credit'], 2); ?> ر.س
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $status_class[$invoice['status']] ?? 'bg-secondary'; ?>">
                                                    <?php echo $status_name[$invoice['status']] ?? htmlspecialchars((string) $invoice['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex gap-1 flex-wrap">
                                                    <button class="btn btn-sm btn-outline-primary" onclick="viewInvoice(<?php echo (int) $invoice['id']; ?>)" title="عرض">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <a
                                                        class="btn btn-sm btn-primary"
                                                        href="<?php echo $baseUrl; ?>/modules/reports/jasper_report.php?type=invoice&invoice_id=<?php echo (int) $invoice['id']; ?>"
                                                        target="_blank"
                                                        rel="noopener"
                                                        title="طباعة Jasper (افتراضي)"
                                                    >
                                                        <i class="fas fa-file-pdf"></i>
                                                    </a>
                                                    <a
                                                        class="btn btn-sm btn-outline-secondary"
                                                        href="<?php echo $baseUrl; ?>/modules/invoices/print.php?id=<?php echo (int) $invoice['id']; ?>&pdf=1"
                                                        target="_blank"
                                                        rel="noopener"
                                                        title="طباعة تقليدي (PDF)"
                                                    >
                                                        <i class="fas fa-print"></i>
                                                    </a>
                                                    <?php if ((float) $invoice['remaining_credit'] > 0): ?>
                                                        <button class="btn btn-sm btn-outline-success" onclick="addPayment(<?php echo (int) $invoice['id']; ?>)" title="إضافة دفعة">
                                                            <i class="fas fa-money-bill"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php
                        $pagination_params = http_build_query([
                            'search' => $search,
                            'status' => $status_filter,
                            'customer' => $customer_filter > 0 ? $customer_filter : '',
                            'date_from' => $date_from,
                            'date_to' => $date_to,
                        ]);
                        echo paginate($total_records, $per_page, $page, 'index.php?' . $pagination_params);
                        ?>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-file-invoice fa-4x mb-3"></i>
                            <p class="mb-0">لا توجد فواتير مطابقة لعرضها.</p>
                            <a href="pos.php" class="btn btn-primary mt-3">
                                <i class="fas fa-plus me-1"></i>إنشاء فاتورة جديدة
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="viewInvoiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">تفاصيل الفاتورة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="modal-body" id="invoiceDetails"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                <button type="button" class="btn btn-primary" onclick="printInvoiceFromModal()">
                    <i class="fas fa-print me-1"></i>طباعة
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="payment.php">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="redirect_to" value="index.php">
                <input type="hidden" name="invoice_id" id="paymentInvoiceId">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة دفعة</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">المبلغ المتبقي</label>
                        <div class="h5 text-danger" id="remainingAmount">0.00 ر.س</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">مبلغ الدفعة <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" name="amount" id="paymentAmount" step="0.01" min="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">طريقة الدفع <span class="text-danger">*</span></label>
                        <select class="form-select" name="payment_method" required>
                            <option value="cash">كاش</option>
                            <option value="network">شبكة</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ملاحظات</label>
                        <textarea class="form-control" name="notes" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save me-1"></i>حفظ الدفعة
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let currentInvoiceId = null;

function viewInvoice(id) {
    currentInvoiceId = id;
    fetch('view.php?id=' + id)
        .then(response => response.text())
        .then(data => {
            document.getElementById('invoiceDetails').innerHTML = data;
            new bootstrap.Modal(document.getElementById('viewInvoiceModal')).show();
        });
}

function printInvoice(id) {
    const printUrl = <?= json_encode(($baseUrl ?? '/car_detailing_system') . '/modules/reports/jasper_report.php') ?>;
    window.open(printUrl + '?type=invoice&invoice_id=' + id, '_blank', 'width=900,height=700');
}

function printInvoiceFromModal() {
    if (currentInvoiceId) {
        printInvoice(currentInvoiceId);
    }
}

function addPayment(id) {
    fetch('get_remaining.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            document.getElementById('paymentInvoiceId').value = id;
            document.getElementById('remainingAmount').textContent = data.remaining + ' ر.س';
            document.getElementById('paymentAmount').value = data.remaining;
            new bootstrap.Modal(document.getElementById('paymentModal')).show();
        });
}
</script>

<?php include '../../includes/footer.php'; ?>
