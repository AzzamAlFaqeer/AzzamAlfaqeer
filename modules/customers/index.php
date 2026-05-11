<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';

require_permission('customers');
$page_title = 'إدارة العملاء';
$success_message = '';
$error_message = '';
$error_message = '';
$tenantId = current_tenant_id();
$customersHasTenant = table_has_tenant($pdo, 'customers');
$carsHasTenant = table_has_tenant($pdo, 'customer_cars');
$invoicesHasTenant = table_has_tenant($pdo, 'invoices');

function customers_redirect_with_flash(string $message, array $query = []): void
{
    $_SESSION['success_message'] = $message;
    $url = 'index.php';
    if ($query) {
        $url .= '?' . http_build_query($query);
    }
    header('Location: ' . $url);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add' || $action === 'edit') {
            $name = clean_input($_POST['name'] ?? '');
            $phone = clean_input($_POST['phone'] ?? '');
            $altPhone = clean_input($_POST['alt_phone'] ?? '');
            $customerType = $_POST['customer_type'] ?? 'regular';
            $address = clean_input($_POST['address'] ?? '');
            $notes = clean_input($_POST['notes'] ?? '');

            if ($name === '' || $phone === '') {
                throw new InvalidArgumentException('يجب إدخال اسم العميل وجوال العميل.');
            }

            if ($action === 'add') {
                if ($customersHasTenant) {
                    $stmt = $pdo->prepare("INSERT INTO customers (tenant_id, name, phone, alt_phone, customer_type, address, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$tenantId, $name, $phone, $altPhone, $customerType, $address, $notes]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO customers (name, phone, alt_phone, customer_type, address, notes) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $phone, $altPhone, $customerType, $address, $notes]);
                }
                $newCustomerId = (int) $pdo->lastInsertId();
                log_activity($pdo, 'customer_add', 'Customer added: ' . $name, [
                    'module' => 'customers',
                    'entity_type' => 'customer',
                    'entity_id' => $newCustomerId,
                    'reason' => 'create_customer',
                    'before_data' => null,
                    'after_data' => [
                        'customer_id' => $newCustomerId,
                        'name' => $name,
                        'phone' => $phone,
                        'customer_type' => $customerType,
                    ],
                ]);
                customers_redirect_with_flash('تم إضافة العميل بنجاح.', array_filter([
                    'search' => $_GET['search'] ?? '',
                    'page' => $_GET['page'] ?? '',
                ], static fn ($value) => $value !== '' && $value !== null));
            } else {
                $id = (int) ($_POST['id'] ?? 0);
                $sql = "UPDATE customers SET name = ?, phone = ?, alt_phone = ?, customer_type = ?, address = ?, notes = ? WHERE id = ?";
                $params = [$name, $phone, $altPhone, $customerType, $address, $notes, $id];
                if ($customersHasTenant) {
                    $sql .= " AND tenant_id = ?";
                    $params[] = $tenantId;
                }
                $beforeSql = 'SELECT id, name, phone, alt_phone, customer_type, address, notes, is_active FROM customers WHERE id = ?';
                $beforeParams = [$id];
                if ($customersHasTenant) {
                    $beforeSql .= ' AND tenant_id = ?';
                    $beforeParams[] = $tenantId;
                }
                $beforeStmt = $pdo->prepare($beforeSql);
                $beforeStmt->execute($beforeParams);
                $beforeCustomer = $beforeStmt->fetch() ?: null;
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                log_activity($pdo, 'customer_edit', 'Customer updated: ' . $name, [
                    'module' => 'customers',
                    'entity_type' => 'customer',
                    'entity_id' => $id,
                    'reason' => 'update_customer',
                    'before_data' => $beforeCustomer,
                    'after_data' => [
                        'customer_id' => $id,
                        'name' => $name,
                        'phone' => $phone,
                        'customer_type' => $customerType,
                    ],
                ]);
                customers_redirect_with_flash('تم تحديث العميل بنجاح.', array_filter([
                    'search' => $_GET['search'] ?? '',
                    'page' => $_GET['page'] ?? '',
                ], static fn ($value) => $value !== '' && $value !== null));
            }
        }

        if ($action === 'add_car') {
            $customerId = (int) ($_POST['customer_id'] ?? 0);
            $plateNumber = clean_input($_POST['plate_number'] ?? '');
            $carName = clean_input($_POST['car_name'] ?? '');
            $carType = clean_input($_POST['car_type'] ?? '');
            $carModel = clean_input($_POST['car_model'] ?? '');
            $carColor = clean_input($_POST['car_color'] ?? '');
            $year = clean_input($_POST['year'] ?? '');
            $notes = clean_input($_POST['car_notes'] ?? '');

            if ($customerId <= 0 || $plateNumber === '' || $carType === '') {
                throw new InvalidArgumentException('يجب تحديد العميل ورقم اللوحة ونوع السيارة.');
            }
            if (!entity_belongs_to_tenant($pdo, 'customers', $customerId, $tenantId)) {
                throw new InvalidArgumentException('العميل المحدد لا ينتمي لهذا الفرع.');
            }

            if ($carsHasTenant) {
                $stmt = $pdo->prepare("INSERT INTO customer_cars (tenant_id, customer_id, plate_number, car_name, car_type, car_model, car_color, year, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$tenantId, $customerId, $plateNumber, $carName, $carType, $carModel, $carColor, $year, $notes]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO customer_cars (customer_id, plate_number, car_name, car_type, car_model, car_color, year, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$customerId, $plateNumber, $carName, $carType, $carModel, $carColor, $year, $notes]);
            }
            $newCarId = (int) $pdo->lastInsertId();
            log_activity($pdo, 'customer_car_add', 'Customer car added: ' . $plateNumber, [
                'module' => 'customers',
                'entity_type' => 'customer_car',
                'entity_id' => $newCarId,
                'reason' => 'create_customer_car',
                'before_data' => null,
                'after_data' => [
                    'car_id' => $newCarId,
                    'customer_id' => $customerId,
                    'plate_number' => $plateNumber,
                    'car_type' => $carType,
                ],
            ]);
            customers_redirect_with_flash('تم إضافة السيارة بنجاح.', array_filter([
                'search' => $_GET['search'] ?? '',
                'page' => $_GET['page'] ?? '',
            ], static fn ($value) => $value !== '' && $value !== null));
        }

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $beforeSql = 'SELECT id, name, phone, alt_phone, customer_type, address, notes, is_active FROM customers WHERE id = ?';
            $beforeParams = [$id];
            if ($customersHasTenant) {
                $beforeSql .= ' AND tenant_id = ?';
                $beforeParams[] = $tenantId;
            }
            $beforeStmt = $pdo->prepare($beforeSql);
            $beforeStmt->execute($beforeParams);
            $beforeCustomer = $beforeStmt->fetch() ?: null;
            $sql = 'UPDATE customers SET is_active = 0 WHERE id = ?';
            $params = [$id];
            if ($customersHasTenant) {
                $sql .= ' AND tenant_id = ?';
                $params[] = $tenantId;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            log_activity($pdo, 'customer_delete', 'Customer archived: ' . $id, [
                'module' => 'customers',
                'entity_type' => 'customer',
                'entity_id' => $id,
                'reason' => 'archive_customer',
                'before_data' => $beforeCustomer,
                'after_data' => [
                    'customer_id' => $id,
                    'is_active' => 0,
                ],
            ]);
            customers_redirect_with_flash('تم حذف العميل.', array_filter([
                'search' => $_GET['search'] ?? '',
                'page' => $_GET['page'] ?? '',
            ], static fn ($value) => $value !== '' && $value !== null));
        }
    } catch (Throwable $e) {
        $error_message = $e->getMessage();
    }
}

$search = trim($_GET['search'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$where = ['c.is_active = 1'];
$params = [];
if ($customersHasTenant) {
    $where[] = 'c.tenant_id = ?';
    $params[] = $tenantId;
}

if ($search !== '') {
    $like = '%' . $search . '%';
    $searchSql = 'c.name LIKE ? OR c.phone LIKE ? OR EXISTS (SELECT 1 FROM customer_cars cc WHERE cc.customer_id = c.id AND cc.is_active = 1';
    $searchParams = [$like, $like];
    if ($carsHasTenant) {
        $searchSql .= ' AND cc.tenant_id = ?';
        $searchParams[] = $tenantId;
    }
    $searchSql .= ' AND cc.plate_number LIKE ?)';
    $searchParams[] = $like;
    $where[] = '(' . $searchSql . ')';
    $params = array_merge($params, $searchParams);
}

$whereSql = implode(' AND ', $where);

try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM customers c WHERE {$whereSql}");
    $countStmt->execute($params);
    $totalRecords = (int) $countStmt->fetchColumn();

    $invoiceTenantCondition = $invoicesHasTenant ? ' AND i.tenant_id = c.tenant_id' : '';
    $carsTenantCondition = $carsHasTenant ? ' AND cc.tenant_id = c.tenant_id' : '';

    $stmt = $pdo->prepare("
        SELECT
            c.*,
            COALESCE((
                SELECT SUM(i.remaining_credit)
                FROM invoices i
                WHERE i.customer_id = c.id{$invoiceTenantCondition}
            ), 0) AS total_due,
            COALESCE((
                SELECT COUNT(*)
                FROM customer_cars cc
                WHERE cc.customer_id = c.id AND cc.is_active = 1{$carsTenantCondition}
            ), 0) AS cars_count,
            (
                SELECT STRING_AGG(cc.plate_number, ' / ' ORDER BY cc.plate_number)
                FROM customer_cars cc
                WHERE cc.customer_id = c.id AND cc.is_active = 1{$carsTenantCondition}
            ) AS plates
        FROM customers c
        WHERE {$whereSql}
        ORDER BY c.created_at DESC
        LIMIT {$perPage} OFFSET {$offset}
    ");
    $stmt->execute($params);
    $customers = $stmt->fetchAll();

    $allSql = 'SELECT id, name, phone FROM customers WHERE is_active = 1';
    $allParams = [];
    if ($customersHasTenant) {
        $allSql .= ' AND tenant_id = ?';
        $allParams[] = $tenantId;
    }
    $allSql .= ' ORDER BY name';
    $allStmt = $pdo->prepare($allSql);
    $allStmt->execute($allParams);
    $allCustomers = $allStmt->fetchAll();
} catch (PDOException $e) {
    $error_message = 'خطأ في قاعدة البيانات: ' . $e->getMessage();
    $customers = [];
    $allCustomers = [];
    $totalRecords = 0;
}

$editCustomer = null;
if (!empty($_GET['edit'])) {
    $editSql = 'SELECT * FROM customers WHERE id = ?';
    $editParams = [(int) $_GET['edit']];
    if ($customersHasTenant) {
        $editSql .= ' AND tenant_id = ?';
        $editParams[] = $tenantId;
    }
    $stmt = $pdo->prepare($editSql);
    $stmt->execute($editParams);
    $editCustomer = $stmt->fetch();
}

include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-6">
                            <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="بحث بالاسم أو الجوال أو رقم اللوحة">
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary w-100">بحث</button>
                        </div>
                        <div class="col-md-3 text-end">
                            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#customerModal" onclick="clearCustomerForm()">إضافة عميل</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header">العملاء (<?php echo $totalRecords; ?>)</div>
        <div class="card-body">
            <?php if ($customers): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>العميل</th>
                            <th>الجوال</th>
                            <th>السيارات</th>
                            <th>اللوحات</th>
                            <th>الذمة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customers as $index => $customer): ?>
                        <tr>
                            <td><?php echo $offset + $index + 1; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($customer['name']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars(get_status_name($customer['customer_type'])); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($customer['phone']); ?></td>
                            <td><span class="badge bg-info"><?php echo (int) $customer['cars_count']; ?></span></td>
                            <td><?php echo htmlspecialchars($customer['plates'] ?: '-'); ?></td>
                            <td class="<?php echo $customer['total_due'] > 0 ? 'text-danger fw-bold' : 'text-success'; ?>">
                                <?php echo number_format($customer['total_due'], 2); ?> ر.س
                            </td>
                            <td>
                                <div class="d-flex gap-2 flex-wrap">
                                    <button class="btn btn-sm btn-outline-primary" onclick="editCustomer(<?php echo $customer['id']; ?>)">تعديل</button>
                                    <button class="btn btn-sm btn-outline-info" onclick="viewCustomer(<?php echo $customer['id']; ?>)">عرض</button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteCustomer(<?php echo $customer['id']; ?>, '<?php echo htmlspecialchars($customer['name'], ENT_QUOTES); ?>')">حذف</button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php echo paginate($totalRecords, $perPage, $page, 'index.php?search=' . urlencode($search)); ?>
            <?php else: ?>
            <div class="text-center text-muted py-5">لا توجد بيانات عملاء حاليًا.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="customerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" id="customerFormAction" value="add">
                <input type="hidden" name="id" id="customerId">
                <?php echo csrf_input(); ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="customerModalTitle">إضافة عميل</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">اسم العميل</label>
                            <input type="text" class="form-control" name="name" id="customerName" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">الجوال</label>
                            <input type="text" class="form-control" name="phone" id="customerPhone" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">جوال بديل</label>
                            <input type="text" class="form-control" name="alt_phone" id="customerAltPhone">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">نوع العميل</label>
                            <select class="form-select" name="customer_type" id="customerType">
                                <option value="regular">عادي</option>
                                <option value="vip">VIP</option>
                            </select>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">العنوان</label>
                            <textarea class="form-control" name="address" id="customerAddress" rows="2"></textarea>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">ملاحظات</label>
                            <textarea class="form-control" name="notes" id="customerNotes" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary">حفظ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="carModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add_car">
                <?php echo csrf_input(); ?>
                <div class="modal-header">
                    <h5 class="modal-title">إضافة سيارة</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">العميل</label>
                        <select class="form-select" name="customer_id" required>
                            <option value="">اختر العميل...</option>
                            <?php foreach ($allCustomers as $customer): ?>
                            <option value="<?php echo $customer['id']; ?>">
                                <?php echo htmlspecialchars($customer['name'] . ' - ' . $customer['phone']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">رقم اللوحة</label>
                        <input type="text" class="form-control" name="plate_number" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">اسم السيارة</label>
                        <input type="text" class="form-control" name="car_name" placeholder="مثال: تويوتا">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">نوع السيارة</label>
                        <input type="text" class="form-control" name="car_type" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الموديل</label>
                        <input type="text" class="form-control" name="car_model">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">اللون</label>
                        <input type="text" class="form-control" name="car_color">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">السنة</label>
                        <input type="text" class="form-control" name="year">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ملاحظات</label>
                        <textarea class="form-control" name="car_notes" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary">حفظ السيارة</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="viewCustomerModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">تفاصيل العميل</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="customerDetails"></div>
        </div>
    </div>
</div>

<script>
function clearCustomerForm() {
    document.getElementById('customerFormAction').value = 'add';
    document.getElementById('customerId').value = '';
    document.getElementById('customerModalTitle').textContent = 'إضافة عميل';
    document.getElementById('customerName').value = '';
    document.getElementById('customerPhone').value = '';
    document.getElementById('customerAltPhone').value = '';
    document.getElementById('customerType').value = 'regular';
    document.getElementById('customerAddress').value = '';
    document.getElementById('customerNotes').value = '';
}

function editCustomer(id) {
    window.location.href = 'index.php?edit=' + id;
}

function viewCustomer(id) {
    fetch('view.php?id=' + id)
        .then(response => response.text())
        .then(html => {
            document.getElementById('customerDetails').innerHTML = html;
            new bootstrap.Modal(document.getElementById('viewCustomerModal')).show();
        });
}

function deleteCustomer(id, name) {
    if (!confirm('سيتم تعطيل العميل "' + name + '"، هل تريد المتابعة؟')) {
        return;
    }

    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' + id + '">';
    document.body.appendChild(form);
    form.submit();
}

<?php if ($editCustomer): ?>
document.getElementById('customerFormAction').value = 'edit';
document.getElementById('customerId').value = '<?php echo $editCustomer['id']; ?>';
document.getElementById('customerModalTitle').textContent = 'تعديل عميل';
document.getElementById('customerName').value = '<?php echo htmlspecialchars($editCustomer['name'], ENT_QUOTES); ?>';
document.getElementById('customerPhone').value = '<?php echo htmlspecialchars($editCustomer['phone'], ENT_QUOTES); ?>';
document.getElementById('customerAltPhone').value = '<?php echo htmlspecialchars($editCustomer['alt_phone'] ?? '', ENT_QUOTES); ?>';
document.getElementById('customerType').value = '<?php echo htmlspecialchars($editCustomer['customer_type'], ENT_QUOTES); ?>';
document.getElementById('customerAddress').value = '<?php echo htmlspecialchars($editCustomer['address'] ?? '', ENT_QUOTES); ?>';
document.getElementById('customerNotes').value = '<?php echo htmlspecialchars($editCustomer['notes'] ?? '', ENT_QUOTES); ?>';
new bootstrap.Modal(document.getElementById('customerModal')).show();
<?php endif; ?>
</script>

<?php include '../../includes/footer.php'; ?>
