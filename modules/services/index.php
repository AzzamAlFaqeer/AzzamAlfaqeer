<?php
/**
 * إدارة الخدمات
 * Services Management
 */

// تضمين ملفات النظام
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// التحقق من الصلاحيات
require_permission('services');

$page_title = 'إدارة الخدمات';
$success_message = '';
$error_message = '';
$tenantId = current_tenant_id();

function services_redirect_with_flash(string $message): void
{
    $_SESSION['success_message'] = $message;
    header('Location: index.php');
    exit;
}

// معالجة الطلبات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $name = clean_input($_POST['name'] ?? '');
        $name_en = clean_input($_POST['name_en'] ?? '');
        $description = clean_input($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $is_fixed_price = isset($_POST['is_fixed_price']) ? 1 : 0;
        $duration_minutes = intval($_POST['duration_minutes'] ?? 60);
        $commission_percentage = floatval($_POST['commission_percentage'] ?? 0);
        
        if (empty($name)) {
            $error_message = 'الرجاء إدخال اسم الخدمة';
        } elseif ($price < 0) {
            $error_message = 'سعر الخدمة يجب أن يكون رقم موجب';
        } else {
            try {
                if ($action === 'add') {
                    $serviceColumns = ['name', 'name_en', 'description', 'price', 'is_fixed_price', 'duration_minutes', 'commission_percentage'];
                    $serviceValues = [$name, $name_en, $description, $price, $is_fixed_price, $duration_minutes, $commission_percentage];
                    if (table_has_tenant($pdo, 'services')) {
                        array_unshift($serviceColumns, 'tenant_id');
                        array_unshift($serviceValues, $tenantId);
                    }
                    $stmt = $pdo->prepare("
                        INSERT INTO services (" . implode(', ', $serviceColumns) . ")
                        VALUES (" . implode(', ', array_fill(0, count($serviceColumns), '?')) . ")
                    ");
                    $stmt->execute($serviceValues);
                    log_activity($pdo, 'service_add', 'Service added: ' . $name, [
                        'module' => 'services',
                        'entity_type' => 'service',
                        'entity_id' => (int) $pdo->lastInsertId(),
                        'reason' => 'create_service',
                        'before_data' => null,
                        'after_data' => [
                            'name' => $name,
                            'price' => $price,
                            'is_fixed_price' => $is_fixed_price,
                            'duration_minutes' => $duration_minutes,
                        ],
                    ]);
                    services_redirect_with_flash('تم إضافة الخدمة بنجاح');
                } else {
                    $id = $_POST['id'] ?? 0;
                    $updateSql = "
                        UPDATE services SET 
                            name = ?, name_en = ?, description = ?, price = ?, 
                            is_fixed_price = ?, duration_minutes = ?, commission_percentage = ?
                        WHERE id = ?
                    ";
                    $updateParams = [$name, $name_en, $description, $price, $is_fixed_price, $duration_minutes, $commission_percentage, $id];
                    if (table_has_tenant($pdo, 'services')) {
                        $updateSql .= " AND tenant_id = ?";
                        $updateParams[] = $tenantId;
                    }
                    $beforeSql = 'SELECT id, name, name_en, description, price, is_fixed_price, duration_minutes, commission_percentage, is_active FROM services WHERE id = ?';
                    $beforeParams = [$id];
                    if (table_has_tenant($pdo, 'services')) {
                        $beforeSql .= ' AND tenant_id = ?';
                        $beforeParams[] = $tenantId;
                    }
                    $beforeStmt = $pdo->prepare($beforeSql);
                    $beforeStmt->execute($beforeParams);
                    $beforeService = $beforeStmt->fetch() ?: null;
                    $stmt = $pdo->prepare($updateSql);
                    $stmt->execute($updateParams);
                    log_activity($pdo, 'service_edit', 'Service updated: ' . $name, [
                        'module' => 'services',
                        'entity_type' => 'service',
                        'entity_id' => (int) $id,
                        'reason' => 'update_service',
                        'before_data' => $beforeService,
                        'after_data' => [
                            'service_id' => (int) $id,
                            'name' => $name,
                            'price' => $price,
                            'is_fixed_price' => $is_fixed_price,
                        ],
                    ]);
                    services_redirect_with_flash('تم تعديل الخدمة بنجاح');
                }
            } catch (PDOException $e) {
                $error_message = 'حدث خطأ في حفظ البيانات: ' . $e->getMessage();
            }
        }
    }
    
    if ($action === 'delete') {
        $id = $_POST['id'] ?? 0;
        try {
            $beforeSql = 'SELECT id, name, name_en, description, price, is_fixed_price, duration_minutes, commission_percentage, is_active FROM services WHERE id = ?';
            $beforeParams = [$id];
            if (table_has_tenant($pdo, 'services')) {
                $beforeSql .= ' AND tenant_id = ?';
                $beforeParams[] = $tenantId;
            }
            $beforeStmt = $pdo->prepare($beforeSql);
            $beforeStmt->execute($beforeParams);
            $beforeService = $beforeStmt->fetch() ?: null;
            $deleteSql = "UPDATE services SET is_active = 0 WHERE id = ?";
            $deleteParams = [$id];
            if (table_has_tenant($pdo, 'services')) {
                $deleteSql .= " AND tenant_id = ?";
                $deleteParams[] = $tenantId;
            }
            $stmt = $pdo->prepare($deleteSql);
            $stmt->execute($deleteParams);
            log_activity($pdo, 'service_delete', 'Service archived: ' . $id, [
                'module' => 'services',
                'entity_type' => 'service',
                'entity_id' => (int) $id,
                'reason' => 'archive_service',
                'before_data' => $beforeService,
                'after_data' => [
                    'service_id' => (int) $id,
                    'is_active' => 0,
                ],
            ]);
            services_redirect_with_flash('تم حذف الخدمة بنجاح');
        } catch (PDOException $e) {
            $error_message = 'لا يمكن حذف الخدمة لوجود فواتير مرتبطة بها';
        }
    }
}

// البحث والفلترة
$search = $_GET['search'] ?? '';
$active_filter = $_GET['active'] ?? '';
$page = $_GET['page'] ?? 1;
$per_page = 15;
$offset = ($page - 1) * $per_page;

// الحصول على الأقسام
$departments = [];
if (tenant_table_exists($pdo, 'departments')) {
    $deptSql = 'SELECT id, name FROM departments WHERE is_active = 1';
    $deptParams = [];
    if (table_has_tenant($pdo, 'departments')) {
        $deptSql .= ' AND tenant_id = ?';
        $deptParams[] = $tenantId;
    }
    $deptSql .= ' ORDER BY name ASC';
    $stmt = $pdo->prepare($deptSql);
    $stmt->execute($deptParams);
    $departments = $stmt->fetchAll();
}

// الحصول على قائمة الخدمات
$where_clauses = ['s.is_active = 1'];
$params = [];
if (table_has_tenant($pdo, 'services')) {
    $where_clauses[] = 's.tenant_id = ?';
    $params[] = $tenantId;
}

if (!empty($search)) {
    $where_clauses[] = '(s.name LIKE ? OR s.name_en LIKE ? OR s.description LIKE ?)';
    $search_param = "%{$search}%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if ($active_filter !== '') {
    $where_clauses[] = 's.is_active = ?';
    $params[] = $active_filter;
}

$where_sql = implode(' AND ', $where_clauses);

try {
    $usageCountSql = "(SELECT COUNT(*) FROM invoice_items WHERE item_type = 'service' AND item_id = s.id";
    if (table_has_tenant($pdo, 'invoice_items')) {
        $usageCountSql .= " AND tenant_id = " . (int) $tenantId;
    }
    $usageCountSql .= ")";

    $serviceSelectJoin = '';
    $serviceDepartmentJoin = '';
    if (tenant_table_exists($pdo, 'departments')) {
        $serviceSelectJoin = ', d.name AS department_name';
        $serviceDepartmentJoin = ' LEFT JOIN departments d ON s.department_id = d.id';
    }

    // عدد السجلات الكلي
    $count_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM services s WHERE {$where_sql}");
    $count_stmt->execute($params);
    $total_records = $count_stmt->fetch()['total'];
    
    // جلب البيانات
    $stmt = $pdo->prepare("
        SELECT s.*{$serviceSelectJoin},
               {$usageCountSql} AS usage_count
        FROM services s 
        {$serviceDepartmentJoin}
        WHERE {$where_sql}
        ORDER BY s.is_active DESC, s.created_at DESC
        LIMIT {$per_page} OFFSET {$offset}
    ");
    $stmt->execute($params);
    $services = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error_message = "حدث خطأ في جلب البيانات: " . $e->getMessage();
}

// الحصول على خدمة للتحرير
$edit_service = null;
if (isset($_GET['edit']) && !empty($_GET['edit'])) {
    try {
        $serviceSql = "SELECT * FROM services WHERE id = ?";
        $serviceParams = [$_GET['edit']];
        if (table_has_tenant($pdo, 'services')) {
            $serviceSql .= " AND tenant_id = ?";
            $serviceParams[] = $tenantId;
        }
        $stmt = $pdo->prepare($serviceSql);
        $stmt->execute($serviceParams);
        $edit_service = $stmt->fetch();
    } catch (PDOException $e) {
        $error_message = "حدث خطأ في جلب بيانات الخدمة";
    }
}

// تضمين الهيدر
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <input type="text" class="form-control" name="search" 
                                   placeholder="البحث باسم الخدمة..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="active">
                                <option value="">الكل</option>
                                <option value="1" <?php echo $active_filter === '1' ? 'selected' : ''; ?>>نشط</option>
                                <option value="0" <?php echo $active_filter === '0' ? 'selected' : ''; ?>>غير نشط</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-1"></i>بحث
                            </button>
                        </div>
                        <div class="col-md-3 text-end d-flex justify-content-end flex-wrap">
                            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#serviceModal" onclick="clearForm()">
                                <i class="fas fa-plus me-1"></i>إضافة خدمة
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header">
                    <i class="fas fa-concierge-bell me-2"></i>
                    قائمة الخدمات (<?php echo $total_records; ?> خدمة)
                </div>
                <div class="card-body">
                    <?php if (count($services) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>اسم الخدمة</th>
                                    <th>القسم</th>
                                    <th>الوصف</th>
                                    <th>السعر</th>
                                    <th>السعر ثابت</th>
                                    <th>المدة (دقيقة)</th>
                                    <th>نسبة العمولة</th>
                                    <th>عدد المرات المستخدمة</th>
                                    <th>الحالة</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $i = $offset + 1; foreach ($services as $service): ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($service['name']); ?></strong>
                                        <?php if (!empty($service['name_en'])): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($service['name_en']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($service['department_name'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars(substr($service['description'] ?? '', 0, 50)) . '...'; ?></td>
                                    <td class="fw-bold text-primary"><?php echo format_amount((float) $service['price']); ?></td>
                                    <td>
                                        <?php if ($service['is_fixed_price']): ?>
                                            <span class="badge bg-success">ثابت</span>
                                        <?php else: ?>
                                            <span class="badge bg-info">قابل للتغيير</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $service['duration_minutes']; ?> دقيقة</td>
                                    <td><?php echo $service['commission_percentage']; ?>%</td>
                                    <td>
                                        <span class="badge bg-secondary"><?php echo $service['usage_count']; ?> مرة</span>
                                    </td>
                                    <td>
                                        <?php if ($service['is_active']): ?>
                                            <span class="badge bg-success">نشط</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">غير نشط</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="editService(<?php echo $service['id']; ?>)" title="تعديل">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($service['is_active']): ?>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteService(<?php echo $service['id']; ?>, '<?php echo htmlspecialchars($service['name']); ?>')" title="حذف">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php echo paginate($total_records, $per_page, $page, 'index.php?search=' . urlencode($search) . '&active=' . urlencode($active_filter)); ?>
                    
                    <?php else: ?>
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-concierge-bell fa-4x mb-3"></i>
                        <p>لا توجد خدمات لعرضها</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Add/Edit Service -->
<div class="modal fade" id="serviceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="serviceId" value="">
                <?php echo csrf_input(); ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">إضافة خدمة جديدة</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">اسم الخدمة <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" id="serviceName" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">اسم الخدمة (إنجليزي)</label>
                            <input type="text" class="form-control" name="name_en" id="serviceNameEn">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">قسم الخدمة</label>
                            <select class="form-select" name="department_id" id="departmentId">
                                <option value="">بدون قسم</option>
                                <?php foreach ($departments as $department): ?>
                                    <option value="<?php echo $department['id']; ?>"><?php echo htmlspecialchars($department['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">الوصف</label>
                            <textarea class="form-control" name="description" id="serviceDescription" rows="2"></textarea>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">السعر (<?php echo htmlspecialchars(currency_symbol()); ?>) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="price" id="servicePrice" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">نسبة العمولة (%)</label>
                            <input type="number" class="form-control" name="commission_percentage" id="serviceCommission" step="0.01" min="0" max="100" value="0">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">المدة المتوقعة (دقيقة)</label>
                            <input type="number" class="form-control" name="duration_minutes" id="serviceDuration" min="1" value="60">
                        </div>
                        <div class="col-md-12 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_fixed_price" id="serviceFixedPrice" checked>
                                <label class="form-check-label" for="serviceFixedPrice">
                                    السعر ثابت (لا يمكن تعديله عند إنشاء الفاتورة)
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>حفظ
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function clearForm() {
    document.getElementById('formAction').value = 'add';
    document.getElementById('serviceId').value = '';
    document.getElementById('modalTitle').textContent = 'إضافة خدمة جديدة';
    document.getElementById('serviceName').value = '';
    document.getElementById('serviceNameEn').value = '';
    document.getElementById('serviceDescription').value = '';
    document.getElementById('departmentId').value = '';
    document.getElementById('servicePrice').value = '';
    document.getElementById('serviceCommission').value = '0';
    document.getElementById('serviceDuration').value = '60';
    document.getElementById('serviceFixedPrice').checked = true;
}

function editService(id) {
    window.location.href = 'index.php?edit=' + id;
}

function deleteService(id, name) {
    if (confirm('هل أنت متأكد من حذف الخدمة "' + name + '"؟')) {
        // Create a form and submit
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        var actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete';
        form.appendChild(actionInput);
        
        var idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id';
        idInput.value = id;
        form.appendChild(idInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}

// Load edit data if editing
<?php if ($edit_service): ?>
document.getElementById('formAction').value = 'edit';
document.getElementById('serviceId').value = '<?php echo $edit_service['id']; ?>';
document.getElementById('modalTitle').textContent = 'تعديل الخدمة';
document.getElementById('serviceName').value = '<?php echo htmlspecialchars($edit_service['name']); ?>';
document.getElementById('serviceNameEn').value = '<?php echo htmlspecialchars($edit_service['name_en'] ?? ''); ?>';
document.getElementById('departmentId').value = '<?php echo $edit_service['department_id'] ?? ''; ?>';
document.getElementById('serviceDescription').value = '<?php echo htmlspecialchars($edit_service['description'] ?? ''); ?>';
document.getElementById('servicePrice').value = '<?php echo $edit_service['price']; ?>';
document.getElementById('serviceCommission').value = '<?php echo $edit_service['commission_percentage']; ?>';
document.getElementById('serviceDuration').value = '<?php echo $edit_service['duration_minutes']; ?>';
document.getElementById('serviceFixedPrice').checked = <?php echo $edit_service['is_fixed_price'] ? 'true' : 'false'; ?>;
new bootstrap.Modal(document.getElementById('serviceModal')).show();
<?php endif; ?>
</script>

<?php include '../../includes/footer.php'; ?>
