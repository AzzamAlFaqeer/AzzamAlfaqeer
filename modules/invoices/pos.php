<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';

require_permission('invoices');

$page_title = 'نقطة البيع';
$success_message = '';
$error_message = '';
$tenantId = current_tenant_id();
$selectedCustomerId = 0;
$requireEmployeeForInvoice = false;
$employeeIdValue = '';
$carNameValue = '';
$carTypeValue = '';
$carModelValue = '';
$plateNumberValue = '';
$notesValue = '';
$discountValue = '0';
$cashPaidValue = '0';
$networkPaidValue = '0';
$vatRateValue = function_exists('tenant_vat_rate') ? tenant_vat_rate($pdo) : 15.0;
$initialItems = [];
$centerNoticeType = '';
$centerNoticeMessage = '';

try {
    if (tenant_column_exists($pdo, 'customers', 'tenant_id')) {
        $customersStmt = $pdo->prepare("
            SELECT id, name, phone, total_credit
            FROM customers
            WHERE is_active = 1 AND tenant_id = ?
            ORDER BY name
        ");
        $customersStmt->execute([$tenantId]);
        $customers = $customersStmt->fetchAll();
    } else {
        $customers = $pdo->query("
            SELECT id, name, phone, total_credit
            FROM customers
            WHERE is_active = 1
            ORDER BY name
        ")->fetchAll();
    }

    if (tenant_column_exists($pdo, 'services', 'tenant_id')) {
        $servicesStmt = $pdo->prepare("
            SELECT id, name, price, commission_percentage, is_fixed_price
            FROM services
            WHERE is_active = 1 AND tenant_id = ?
            ORDER BY name
        ");
        $servicesStmt->execute([$tenantId]);
        $services = $servicesStmt->fetchAll();
    } else {
        $services = $pdo->query("
            SELECT id, name, price, commission_percentage, is_fixed_price
            FROM services
            WHERE is_active = 1
            ORDER BY name
        ")->fetchAll();
    }

    if (tenant_column_exists($pdo, 'employees', 'tenant_id')) {
        $employees = $pdo->query("
            SELECT id, name, salary_type, commission_percentage
            FROM employees
            WHERE is_active = 1 AND tenant_id = " . (int) $tenantId . "
            ORDER BY name
        ")->fetchAll();
    } else {
        $employees = $pdo->query("
            SELECT id, name, salary_type, commission_percentage
            FROM employees
            WHERE is_active = 1
            ORDER BY name
        ")->fetchAll();
    }

    $new_invoice_number = generate_invoice_number($pdo);
    $requireEmployeeForInvoice = tenant_requires_employee_for_invoice($pdo, $tenantId);

    if (!empty($customers)) {
        $preferredNames = ['عميل افتراضي', 'العميل الافتراضي', 'default customer', 'عميل نقدي', 'العميل النقدي', 'cash customer'];
        foreach ($customers as $candidate) {
            $candidateName = mb_strtolower(trim((string) ($candidate['name'] ?? '')), 'UTF-8');
            foreach ($preferredNames as $preferred) {
                if ($candidateName === mb_strtolower($preferred, 'UTF-8')) {
                    $selectedCustomerId = (int) ($candidate['id'] ?? 0);
                    break 2;
                }
            }
        }

        if ($selectedCustomerId <= 0) {
            $selectedCustomerId = (int) ($customers[0]['id'] ?? 0);
        }
    }
} catch (PDOException $e) {
    $error_message = 'تعذر تحميل بيانات نقطة البيع: ' . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedCustomerId = (int) ($_POST['customer_id'] ?? 0);
    $employeeIdValue = trim((string) ($_POST['employee_id'] ?? ''));
    $carNameValue = trim((string) ($_POST['car_name'] ?? ''));
    $carTypeValue = trim((string) ($_POST['car_type'] ?? ''));
    $carModelValue = trim((string) ($_POST['car_model'] ?? ''));
    $plateNumberValue = trim((string) ($_POST['plate_number'] ?? ''));
    $notesValue = trim((string) ($_POST['notes'] ?? ''));
    $discountValue = trim((string) ($_POST['discount'] ?? '0'));
    $cashPaidValue = trim((string) ($_POST['cash_paid'] ?? '0'));
    $networkPaidValue = trim((string) ($_POST['network_paid'] ?? '0'));

    try {
        $items = json_decode($_POST['items_json'] ?? '[]', true, 512, JSON_THROW_ON_ERROR);
        $initialItems = is_array($items) ? $items : [];

        $result = create_invoice_transaction($pdo, [
            'customer_id' => $_POST['customer_id'] ?? 0,
            'employee_id' => $_POST['employee_id'] ?? null,
            'discount' => $_POST['discount'] ?? 0,
            'cash_paid' => $_POST['cash_paid'] ?? 0,
            'network_paid' => $_POST['network_paid'] ?? 0,
            'notes' => $_POST['notes'] ?? '',
            'car' => [
                'plate_number' => $_POST['plate_number'] ?? '',
                'car_name' => $_POST['car_name'] ?? '',
                'car_type' => $_POST['car_type'] ?? '',
                'car_model' => $_POST['car_model'] ?? '',
            ],
            'items' => $items,
            'created_by' => $_SESSION['user_id'],
            'tenant_id' => $tenantId,
        ]);

        log_activity($pdo, 'invoice_create', 'Invoice created: ' . $result['invoice_number'], [
            'module' => 'invoices',
            'entity_type' => 'invoice',
            'entity_id' => $result['invoice_id'],
            'before_data' => [
                'customer_id' => (int) ($_POST['customer_id'] ?? 0),
                'employee_id' => (int) ($_POST['employee_id'] ?? 0),
                'discount' => (float) ($_POST['discount'] ?? 0),
                'cash_paid' => (float) ($_POST['cash_paid'] ?? 0),
                'network_paid' => (float) ($_POST['network_paid'] ?? 0),
                'items_count' => is_array($items) ? count($items) : 0,
            ],
            'after_data' => $result,
        ]);

        $success_message = 'تم حفظ الفاتورة بنجاح: ' . $result['invoice_number'];
        $centerNoticeType = 'success';
        $centerNoticeMessage = $success_message;
        $new_invoice_number = generate_invoice_number($pdo);
        $employeeIdValue = '';
        $carNameValue = '';
        $carTypeValue = '';
        $carModelValue = '';
        $plateNumberValue = '';
        $notesValue = '';
        $discountValue = '0';
        $cashPaidValue = '0';
        $networkPaidValue = '0';
        $initialItems = [];
    } catch (Throwable $e) {
        $error_message = $e->getMessage();
        if (empty($initialItems)) {
            try {
                $decodedItems = json_decode($_POST['items_json'] ?? '[]', true, 512, JSON_THROW_ON_ERROR);
                $initialItems = is_array($decodedItems) ? $decodedItems : [];
            } catch (Throwable $ignored) {
                $initialItems = [];
            }
        }
        $centerNoticeType = 'error';
        $centerNoticeMessage = $error_message;
    }
}

include '../../includes/header.php';
?>

<div class="container-fluid">
    <?php if ($centerNoticeMessage !== ''): ?>
        <div class="pos-center-notice-overlay" id="posCenterNotice" role="status" aria-live="assertive">
            <div class="pos-center-notice-card pos-center-notice-card--<?php echo htmlspecialchars($centerNoticeType ?: 'info'); ?>">
                <div class="pos-center-notice-icon">
                    <i class="fas <?php echo $centerNoticeType === 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation'; ?>"></i>
                </div>
                <h4><?php echo $centerNoticeType === 'success' ? 'تم التنفيذ بنجاح' : 'تعذر حفظ الفاتورة'; ?></h4>
                <p><?php echo htmlspecialchars($centerNoticeMessage); ?></p>
                <button type="button" class="btn btn-dark btn-sm" onclick="closeCenterNotice()">موافق</button>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" id="invoiceForm">
        <input type="hidden" name="items_json" id="itemsJson" value="<?php echo htmlspecialchars(json_encode($initialItems, JSON_UNESCAPED_UNICODE) ?: '[]'); ?>">
        <?php echo csrf_input(); ?>

        <div class="pos-workflow mb-4">
            <div class="pos-workflow__intro">
                <h2>مسار فاتورة نقطة البيع</h2>
                <p>نفس تسلسل أنظمة SaaS: اختر العميل ثم أضف الخدمات ثم راجع الدفع واحفظ.</p>
            </div>
            <div class="pos-workflow__steps">
                <div class="pos-step is-active" id="stepCustomer"><span>1</span> بيانات العميل والسيارة</div>
                <div class="pos-step" id="stepItems"><span>2</span> الخدمات</div>
                <div class="pos-step" id="stepPayment"><span>3</span> الدفع والخصم</div>
                <div class="pos-step" id="stepSave"><span>4</span> حفظ الفاتورة</div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>بيانات الفاتورة</span>
                        <span class="badge bg-primary"><?php echo htmlspecialchars($new_invoice_number); ?></span>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">العميل <span class="text-danger">*</span></label>
                                <select class="form-select" name="customer_id" id="customerSelect" required>
                                    <option value="">اختر العميل...</option>
                                    <?php foreach ($customers as $customer): ?>
                                    <option value="<?php echo $customer['id']; ?>" data-credit="<?php echo (float) $customer['total_credit']; ?>" <?php echo ((int) $customer['id'] === $selectedCustomerId) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($customer['name'] . ' - ' . $customer['phone']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted" id="customerCreditHint">الذمة الحالية: 0.00 <?= currency_symbol() ?></small>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">الموظف المنفذ <?php if ($requireEmployeeForInvoice): ?><span class="text-danger">*</span><?php endif; ?></label>
                                <select class="form-select" name="employee_id" id="employeeSelect" <?php echo $requireEmployeeForInvoice ? 'required' : ''; ?>>
                                    <option value="">اختر الموظف...</option>
                                    <?php foreach ($employees as $employee): ?>
                                    <option value="<?php echo $employee['id']; ?>" <?php echo ((string) $employee['id'] === $employeeIdValue) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($employee['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($requireEmployeeForInvoice): ?>
                                    <small class="text-danger">حسب إعدادات المؤسسة: لا يمكن حفظ الفاتورة بدون موظف منفذ.</small>
                                <?php else: ?>
                                    <small class="text-muted">اختياري ويمكن تفعيله من إعدادات المؤسسة.</small>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label class="form-label">اسم السيارة</label>
                                <input type="text" class="form-control" name="car_name" id="carNameInput" placeholder="مثال: تويوتا" value="<?php echo htmlspecialchars($carNameValue); ?>">
                            </div>

                            <div class="col-md-3 mb-3">
                                <label class="form-label">نوع السيارة</label>
                                <input type="text" class="form-control" name="car_type" id="carTypeInput" placeholder="مثال: سيدان" value="<?php echo htmlspecialchars($carTypeValue); ?>">
                            </div>

                            <div class="col-md-3 mb-3">
                                <label class="form-label">الموديل</label>
                                <input type="text" class="form-control" name="car_model" id="carModelInput" placeholder="مثال: كامري 2020" value="<?php echo htmlspecialchars($carModelValue); ?>">
                            </div>

                            <div class="col-md-3 mb-3">
                                <label class="form-label">رقم اللوحة</label>
                                <input type="text" class="form-control" name="plate_number" id="carPlateInput" placeholder="1234 ABC" required value="<?php echo htmlspecialchars($plateNumberValue); ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header">إضافة الخدمات</div>
                    <div class="card-body">
                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <select class="form-select" id="serviceSelect">
                                    <option value="">اختر خدمة...</option>
                                    <?php foreach ($services as $service): ?>
                                    <option
                                        value="<?php echo $service['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($service['name']); ?>"
                                        data-price="<?php echo (float) $service['price']; ?>"
                                    >
                                        <?php echo htmlspecialchars($service['name']); ?> - <?php echo format_amount($service['price']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="number" class="form-control" id="serviceQty" min="1" step="1" value="1" placeholder="الكمية">
                            </div>
                            <div class="col-md-3">
                                <input type="number" class="form-control" id="servicePrice" min="0" step="0.01" placeholder="السعر المتفق">
                            </div>
                            <div class="col-md-3">
                                <button type="button" class="btn btn-outline-primary w-100" onclick="addService()">إضافة خدمة</button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle table-enhanced">
                                <thead>
                                    <tr>
                                        <th>النوع</th>
                                        <th>الاسم</th>
                                        <th>اللوحة</th>
                                        <th>الكمية</th>
                                        <th>السعر</th>
                                        <th>الإجمالي</th>
                                        <th>حذف</th>
                                    </tr>
                                </thead>
                                <tbody id="itemsBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header">ملاحظات</div>
                    <div class="card-body">
                        <textarea class="form-control" name="notes" rows="3" placeholder="أي ملاحظات تخص السيارة أو الاتفاق أو السداد"><?php echo htmlspecialchars($notesValue); ?></textarea>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="pos-side-panel">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header">مؤشرات سريعة</div>
                        <div class="card-body">
                            <div class="pos-kpi">
                                <span>عدد الخدمات</span>
                                <strong id="kpiItemsCount">0</strong>
                            </div>
                            <div class="pos-kpi">
                                <span>رقم الفاتورة</span>
                                <strong><?php echo htmlspecialchars($new_invoice_number); ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">الملخص</div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">الإجمالي قبل الخصم</label>
                                <div class="h5" id="displaySubtotal">0.00 <?= currency_symbol() ?></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">الخصم</label>
                                <input type="number" class="form-control" name="discount" id="discount" min="0" step="0.01" value="<?php echo htmlspecialchars($discountValue); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">ضريبة القيمة المضافة (<span id="displayVatRate"><?php echo number_format($vatRateValue, 2); ?></span>%)</label>
                                <div class="h5" id="displayVat">0.00 <?= currency_symbol() ?></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">إجمالي الفاتورة</label>
                                <div class="h4 text-primary" id="displayTotal">0.00 <?= currency_symbol() ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-success text-white">الدفع</div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">مدفوع كاش</label>
                                <input type="number" class="form-control" name="cash_paid" id="cashPaid" min="0" step="0.01" value="<?php echo htmlspecialchars($cashPaidValue); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">مدفوع شبكة</label>
                                <input type="number" class="form-control" name="network_paid" id="networkPaid" min="0" step="0.01" value="<?php echo htmlspecialchars($networkPaidValue); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">إجمالي المدفوع</label>
                                <div class="h5 text-success" id="displayPaid">0.00 <?= currency_symbol() ?></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">الأجل المتبقي</label>
                                <div class="h5 text-danger" id="displayCredit">0.00 <?= currency_symbol() ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" name="save_invoice" class="btn btn-primary btn-lg ripple" id="saveInvoiceBtn">حفظ الفاتورة</button>
                        <button type="button" class="btn btn-outline-secondary btn-lg" onclick="resetInvoiceForm()">فاتورة جديدة</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
let items = <?php echo json_encode($initialItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?> || [];
const requireEmployeeForInvoice = <?php echo $requireEmployeeForInvoice ? 'true' : 'false'; ?>;
const currencySymbol = <?php echo json_encode(currency_symbol(), JSON_UNESCAPED_UNICODE); ?>;
const vatRate = <?php echo json_encode((float) $vatRateValue); ?>;

function closeCenterNotice() {
    const notice = document.getElementById('posCenterNotice');
    if (!notice) {
        return;
    }
    notice.classList.add('is-closing');
    setTimeout(function () {
        notice.remove();
    }, 220);
}

function syncItems() {
    document.getElementById('itemsJson').value = JSON.stringify(items);
}

function activeCarPlate() {
    return document.getElementById('carPlateInput').value.trim();
}

function addService() {
    const select = document.getElementById('serviceSelect');
    const option = select.options[select.selectedIndex];

    if (!option.value) {
        notify('اختر خدمة أولاً', 'warning');
        return;
    }

    const quantity = parseFloat(document.getElementById('serviceQty').value || '1');
    const customPrice = parseFloat(document.getElementById('servicePrice').value || option.dataset.price || '0');

    if (quantity <= 0 || customPrice < 0) {
        notify('تحقق من الكمية والسعر', 'error');
        return;
    }

    items.push({
        type: 'service',
        id: option.value,
        name: option.dataset.name,
        quantity,
        price: customPrice,
        total: quantity * customPrice,
        car_plate: activeCarPlate()
    });

    select.selectedIndex = 0;
    document.getElementById('serviceQty').value = 1;
    document.getElementById('servicePrice').value = '';
    renderItems();
    notify('تمت إضافة الخدمة إلى الفاتورة', 'success', 1800);
}

function removeItem(index) {
    items.splice(index, 1);
    renderItems();
}

function renderItems() {
    const body = document.getElementById('itemsBody');
    body.innerHTML = '';
    let subtotal = 0;

    items.forEach((item, index) => {
        subtotal += item.total;
        body.innerHTML += `
            <tr>
                <td>خدمة</td>
                <td>${item.name}</td>
                <td>${item.car_plate || '-'}</td>
                <td>${item.quantity}</td>
                <td>${Number(item.price).toFixed(2)}</td>
                <td class="fw-bold">${Number(item.total).toFixed(2)} ${currencySymbol}</td>
                <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeItem(${index})">حذف</button></td>
            </tr>
        `;
    });

    document.getElementById('displaySubtotal').textContent = subtotal.toFixed(2) + ' ' + currencySymbol;
    document.getElementById('kpiItemsCount').textContent = items.length.toString();
    syncItems();
    updateWorkflowSteps();
    calculateTotals();
}

function calculateTotals() {
    const subtotal = items.reduce((sum, item) => sum + Number(item.total), 0);
    const discount = parseFloat(document.getElementById('discount').value || '0');
    const net = Math.max(0, subtotal - discount);
    const vat = Math.round(net * (vatRate / 100) * 100) / 100;
    const total = Math.round((net + vat) * 100) / 100;
    const cash = parseFloat(document.getElementById('cashPaid').value || '0');
    const network = parseFloat(document.getElementById('networkPaid').value || '0');
    const paid = cash + network;
    const credit = Math.max(0, total - paid);

    document.getElementById('displaySubtotal').textContent = subtotal.toFixed(2) + ' ' + currencySymbol;
    document.getElementById('displayVat').textContent = vat.toFixed(2) + ' ' + currencySymbol;
    document.getElementById('displayTotal').textContent = total.toFixed(2) + ' ' + currencySymbol;
    document.getElementById('displayPaid').textContent = paid.toFixed(2) + ' ' + currencySymbol;
    document.getElementById('displayCredit').textContent = credit.toFixed(2) + ' ' + currencySymbol;
}

function resetInvoiceForm() {
    const doReset = () => {
        window.__posSubmitting = false;
        items = [];
        document.getElementById('invoiceForm').reset();
        document.getElementById('customerCreditHint').textContent = 'الذمة الحالية: 0.00 ' + currencySymbol;
        renderItems();
        notify('تمت تهيئة فاتورة جديدة', 'info');
    };

    if (typeof window.confirmAction === 'function') {
        window.confirmAction({
            title: 'بدء فاتورة جديدة',
            message: 'سيتم مسح الخدمات والبيانات المدخلة الحالية.',
            icon: 'warning',
            confirmText: 'نعم، ابدأ من جديد',
            cancelText: 'إلغاء',
            confirmClass: 'btn-warning'
        }).then(function (confirmed) {
            if (confirmed) {
                doReset();
            }
        });
        return;
    }

    if (confirm('هل تريد مسح الفاتورة الحالية والبدء من جديد؟')) {
        doReset();
    }
}

function notify(message, type, duration) {
    if (typeof window.showToast === 'function') {
        window.showToast(message, type || 'info', duration || 2200);
        return;
    }
    alert(message);
}

function setStepStatus(stepId, isActive, isDone) {
    const el = document.getElementById(stepId);
    if (!el) {
        return;
    }

    el.classList.toggle('is-active', !!isActive);
    el.classList.toggle('is-done', !!isDone);
}

function updateWorkflowSteps() {
    const customerReady = !!document.getElementById('customerSelect').value;
    const hasItems = items.length > 0;
    const paymentReady = hasItems && (parseFloat(document.getElementById('cashPaid').value || '0') + parseFloat(document.getElementById('networkPaid').value || '0')) >= 0;

    setStepStatus('stepCustomer', !customerReady, customerReady);
    setStepStatus('stepItems', customerReady && !hasItems, hasItems);
    setStepStatus('stepPayment', customerReady && hasItems && !paymentReady, paymentReady);
    setStepStatus('stepSave', customerReady && hasItems && paymentReady, false);
}

document.getElementById('discount').addEventListener('input', calculateTotals);
document.getElementById('cashPaid').addEventListener('input', calculateTotals);
document.getElementById('networkPaid').addEventListener('input', calculateTotals);

document.getElementById('serviceSelect').addEventListener('change', function () {
    const option = this.options[this.selectedIndex];
    document.getElementById('servicePrice').value = option.value ? option.dataset.price : '';
});

document.getElementById('customerSelect').addEventListener('change', function () {
    const option = this.options[this.selectedIndex];
    const currentCredit = option.value ? parseFloat(option.dataset.credit || '0') : 0;
    document.getElementById('customerCreditHint').textContent = 'الذمة الحالية: ' + currentCredit.toFixed(2) + ' ' + currencySymbol;
    updateWorkflowSteps();
});

document.getElementById('invoiceForm').addEventListener('submit', function (event) {
    syncItems();

    if (items.length === 0) {
        event.preventDefault();
        notify('أضف خدمة واحدة على الأقل', 'warning');
        return;
    }

    if (!document.getElementById('carPlateInput').value.trim() || !document.getElementById('carTypeInput').value.trim()) {
        event.preventDefault();
        notify('أدخل بيانات السيارة الأساسية: نوع السيارة ورقم اللوحة', 'warning');
        return;
    }

    if (requireEmployeeForInvoice && !document.getElementById('employeeSelect').value) {
        event.preventDefault();
        notify('يجب اختيار الموظف المنفذ قبل حفظ الفاتورة', 'warning');
        return;
    }

    if (window.__posSubmitting) {
        event.preventDefault();
        return;
    }
    window.__posSubmitting = true;

    const saveBtn = document.getElementById('saveInvoiceBtn');
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الحفظ...';
});

renderItems();
updateWorkflowSteps();
document.getElementById('customerSelect').dispatchEvent(new Event('change'));

<?php if ($centerNoticeMessage !== ''): ?>
setTimeout(function () {
    const notice = document.getElementById('posCenterNotice');
    if (notice) {
        notice.classList.add('is-visible');
    }
}, 40);
<?php endif; ?>
</script>

<?php include '../../includes/footer.php'; ?>
