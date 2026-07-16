<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';

require_permission('purchases');

$page_title = 'إضافة فاتورة شراء';
$success_message = '';
$error_message = '';
$tenantId = current_tenant_id();

function purchases_redirect_with_flash(string $message): void
{
    $_SESSION['success_message'] = $message;
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_purchase') {
    require_valid_csrf();

    try {
        $items = json_decode($_POST['items_json'] ?? '[]', true, 512, JSON_THROW_ON_ERROR);

        $result = record_purchase($pdo, [
            'supplier_id' => $_POST['supplier_id'] ?? null,
            'paper_invoice_number' => $_POST['paper_invoice_number'] ?? '',
            'purchase_date' => $_POST['purchase_date'] ?? date('Y-m-d'),
            'received_date' => $_POST['received_date'] ?? date('Y-m-d'),
            'payment_method' => $_POST['payment_method'] ?? 'cash',
            'cash_paid' => $_POST['cash_paid'] ?? 0,
            'network_paid' => $_POST['network_paid'] ?? 0,
            'notes' => $_POST['notes'] ?? '',
            'paper_invoice_pdf' => $_FILES['paper_invoice_pdf'] ?? null,
            'items' => $items,
            'created_by' => $_SESSION['user_id'],
            'tenant_id' => $tenantId,
        ]);

        log_activity($pdo, 'purchase_add', 'Purchase added: ' . $result['purchase_number'], [
            'module' => 'purchases',
            'entity_type' => 'purchase',
            'entity_id' => $result['purchase_id'],
            'before_data' => [
                'supplier_id' => (int) ($_POST['supplier_id'] ?? 0),
                'paper_invoice_number' => trim((string) ($_POST['paper_invoice_number'] ?? '')),
                'purchase_date' => trim((string) ($_POST['purchase_date'] ?? date('Y-m-d'))),
                'received_date' => trim((string) ($_POST['received_date'] ?? date('Y-m-d'))),
                'payment_method' => (string) ($_POST['payment_method'] ?? 'cash'),
                'items_count' => is_array($items) ? count($items) : 0,
            ],
            'after_data' => $result,
        ]);

        purchases_redirect_with_flash('تم حفظ فاتورة الشراء بنجاح: ' . $result['purchase_number']);
    } catch (Throwable $e) {
        $error_message = $e->getMessage();
    }
}

try {
    $suppliersSql = "SELECT id, name FROM suppliers WHERE is_active = 1";
    $suppliersParams = [];
    if (table_has_tenant($pdo, 'suppliers')) {
        $suppliersSql .= " AND tenant_id = ?";
        $suppliersParams[] = $tenantId;
    }
    $suppliersSql .= " ORDER BY name";
    $suppliersStmt = $pdo->prepare($suppliersSql);
    $suppliersStmt->execute($suppliersParams);
    $suppliers = $suppliersStmt->fetchAll();

    $productsSql = "SELECT p.*, (SELECT pi.unit_cost FROM purchase_items pi WHERE pi.product_id = p.id";
    if (table_has_tenant($pdo, 'purchase_items') && table_has_tenant($pdo, 'products')) {
        $productsSql .= " AND pi.tenant_id = p.tenant_id";
    }
    $productsSql .= " ORDER BY pi.id DESC LIMIT 1) AS last_price FROM products p WHERE p.is_active = 1";

    $productsParams = [];
    if (table_has_tenant($pdo, 'products')) {
        $productsSql .= " AND p.tenant_id = ?";
        $productsParams[] = $tenantId;
    }
    $productsSql .= " ORDER BY p.name";

    $productsStmt = $pdo->prepare($productsSql);
    $productsStmt->execute($productsParams);
    $products = $productsStmt->fetchAll();
} catch (PDOException $e) {
    $error_message = $e->getMessage();
    $suppliers = [];
    $products = [];
}

include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-1">إضافة فاتورة شراء جديدة</h2>
            <p class="text-muted mb-0">سجّل المشتريات وربطها بالمورد وبالشاشة من مكان واحد.</p>
        </div>
        <a href="list.php" class="btn btn-outline-primary">
            <i class="fas fa-list"></i>
            <span>عرض فواتير الشراء</span>
        </a>
    </div>

    <div class="card">
        <div class="card-header">بيانات فاتورة الشراء</div>
        <div class="card-body">
            <form method="POST" id="purchaseForm" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_purchase">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="items_json" id="purchaseItemsJson" value="[]">

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">المورد</label>
                        <select class="form-select" name="supplier_id">
                            <option value="">بدون تحديد</option>
                            <?php foreach ($suppliers as $supplier): ?>
                                <option value="<?php echo $supplier['id']; ?>"><?php echo htmlspecialchars($supplier['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">تاريخ الشراء</label>
                        <input type="date" class="form-control" name="purchase_date" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">تاريخ الاستلام</label>
                        <input type="date" class="form-control" name="received_date" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">رقم فاتورة الشراء الورقية <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="paper_invoice_number" placeholder="أدخل الرقم" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">رفع الفاتورة PDF</label>
                        <input type="file" class="form-control" name="paper_invoice_pdf" accept="application/pdf">
                        <small class="text-muted">اختياري - يسمح برفع نسخة PDF من الفاتورة الورقية</small>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-5">
                        <select class="form-select" id="purchaseProductSelect">
                            <option value="">اختر منتج...</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?php echo $product['id']; ?>" data-name="<?php echo htmlspecialchars($product['name']); ?>" data-last-price="<?php echo (float) ($product['last_price'] ?? $product['avg_cost']); ?>">
                                    <?php echo htmlspecialchars($product['name']); ?> - آخر سعر <?php echo format_amount((float) ($product['last_price'] ?? $product['avg_cost'])); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="number" class="form-control" id="purchaseQty" min="0.001" step="0.001" value="1" placeholder="الكمية">
                    </div>
                    <div class="col-md-3">
                        <input type="number" class="form-control" id="purchaseCost" min="0" step="0.01" placeholder="سعر الشراء">
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-outline-primary w-100" onclick="addPurchaseItem()">إضافة</button>
                    </div>
                </div>

                <div class="table-responsive mb-3">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>المنتج</th>
                                <th>الكمية</th>
                                <th>السعر</th>
                                <th>الإجمالي</th>
                                <th>حذف</th>
                            </tr>
                        </thead>
                        <tbody id="purchaseItemsBody"></tbody>
                    </table>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">طريقة الدفع</label>
                        <select class="form-select" name="payment_method">
                            <option value="cash">كاش</option>
                            <option value="network">شبكة</option>
                            <option value="credit">آجل</option>
                            <option value="mixed">مختلط</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">مدفوع كاش</label>
                        <input type="number" class="form-control" name="cash_paid" id="purchaseCashPaid" value="0" min="0" step="0.01">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">مدفوع شبكة</label>
                        <input type="number" class="form-control" name="network_paid" id="purchaseNetworkPaid" value="0" min="0" step="0.01">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">ملاحظات</label>
                    <textarea class="form-control" name="notes" rows="2"></textarea>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <div>الإجمالي: <strong id="purchaseTotal">0.00</strong> <?= htmlspecialchars(currency_symbol()) ?></div>
                        <div>المتبقي: <strong class="text-danger" id="purchaseRemaining">0.00</strong> <?= htmlspecialchars(currency_symbol()) ?></div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="list.php" class="btn btn-outline-secondary">عرض الفواتير</a>
                        <button type="submit" class="btn btn-primary">حفظ فاتورة الشراء</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let purchaseItems = [];

function syncPurchaseItems() {
    document.getElementById('purchaseItemsJson').value = JSON.stringify(purchaseItems);
}

function updatePurchaseTotals() {
    const total = purchaseItems.reduce((sum, item) => sum + Number(item.total_cost), 0);
    const paid = Number(document.getElementById('purchaseCashPaid').value || 0) + Number(document.getElementById('purchaseNetworkPaid').value || 0);
    const remaining = Math.max(0, total - paid);
    document.getElementById('purchaseTotal').textContent = total.toFixed(2);
    document.getElementById('purchaseRemaining').textContent = remaining.toFixed(2);
    syncPurchaseItems();
}

function addPurchaseItem() {
    const select = document.getElementById('purchaseProductSelect');
    const option = select.options[select.selectedIndex];

    if (!option.value) {
        alert('اختر منتجًا أولاً');
        return;
    }

    const quantity = parseFloat(document.getElementById('purchaseQty').value || '0');
    const unitCost = parseFloat(document.getElementById('purchaseCost').value || option.dataset.lastPrice || '0');

    if (quantity <= 0 || unitCost < 0) {
        alert('تحقق من الكمية وسعر الشراء');
        return;
    }

    purchaseItems.push({
        product_id: option.value,
        item_name: option.dataset.name,
        quantity,
        unit_cost: unitCost,
        total_cost: quantity * unitCost
    });

    renderPurchaseItems();
    select.selectedIndex = 0;
    document.getElementById('purchaseQty').value = 1;
    document.getElementById('purchaseCost').value = '';
}

function removePurchaseItem(index) {
    purchaseItems.splice(index, 1);
    renderPurchaseItems();
}

function renderPurchaseItems() {
    const body = document.getElementById('purchaseItemsBody');
    body.innerHTML = '';

    purchaseItems.forEach((item, index) => {
        body.innerHTML += `
            <tr>
                <td>${item.item_name}</td>
                <td>${Number(item.quantity).toFixed(3)}</td>
                <td>${Number(item.unit_cost).toFixed(2)}</td>
                <td>${Number(item.total_cost).toFixed(2)}</td>
                <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removePurchaseItem(${index})">حذف</button></td>
            </tr>
        `;
    });

    updatePurchaseTotals();
}

document.getElementById('purchaseProductSelect').addEventListener('change', function () {
    const option = this.options[this.selectedIndex];
    document.getElementById('purchaseCost').value = option.value ? option.dataset.lastPrice : '';
});

document.getElementById('purchaseCashPaid').addEventListener('input', updatePurchaseTotals);
document.getElementById('purchaseNetworkPaid').addEventListener('input', updatePurchaseTotals);

document.getElementById('purchaseForm').addEventListener('submit', function (event) {
    syncPurchaseItems();

    if (purchaseItems.length === 0) {
        event.preventDefault();
        alert('أضف منتجًا واحدًا على الأقل');
        return;
    }

    const paperInvoiceNumber = document.querySelector('input[name="paper_invoice_number"]').value.trim();
    if (!paperInvoiceNumber) {
        event.preventDefault();
        alert('رقم الفاتورة الورقية مطلوب');
        return;
    }

    const fileInput = document.querySelector('input[name="paper_invoice_pdf"]');
    if (fileInput.files.length > 0) {
        const file = fileInput.files[0];
        const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
        if (!isPdf) {
            event.preventDefault();
            alert('يسمح برفع ملف PDF فقط');
        }
    }
});

renderPurchaseItems();
</script>

<?php include '../../includes/footer.php'; ?>
