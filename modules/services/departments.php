<?php
/**
 * إدارة أقسام الخدمات
 */

require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

require_permission('services');

$page_title = 'أقسام الخدمات';
$success_message = '';
$error_message = '';
$tenantId = current_tenant_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $name = clean_input($_POST['name'] ?? '');
        $name_en = clean_input($_POST['name_en'] ?? '');
        $description = clean_input($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if (empty($name)) {
            $error_message = 'الرجاء إدخال اسم القسم';
        } else {
            try {
                $beforeDepartment = null;
                if ($action === 'edit') {
                    $id = intval($_POST['id'] ?? 0);
                    $beforeSql = 'SELECT * FROM departments WHERE id = ?';
                    $beforeParams = [$id];
                    if (table_has_tenant($pdo, 'departments')) {
                        $beforeSql .= ' AND tenant_id = ?';
                        $beforeParams[] = $tenantId;
                    }
                    $beforeStmt = $pdo->prepare($beforeSql);
                    $beforeStmt->execute($beforeParams);
                    $beforeDepartment = $beforeStmt->fetch(PDO::FETCH_ASSOC) ?: null;
                }
                if ($action === 'add') {
                    $columns = ['name', 'name_en', 'description', 'is_active'];
                    $values = [$name, $name_en, $description, $is_active];
                    if (table_has_tenant($pdo, 'departments')) {
                        array_unshift($columns, 'tenant_id');
                        array_unshift($values, $tenantId);
                    }
                    $stmt = $pdo->prepare(
                        'INSERT INTO departments (' . implode(', ', $columns) . ') VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')'
                    );
                    $stmt->execute($values);
                    $success_message = 'تم إضافة القسم بنجاح';
                    log_activity($pdo, 'department_add', 'Department added: ' . $name, [
                        'module' => 'services',
                        'entity_type' => 'department',
                        'entity_id' => (int) $pdo->lastInsertId(),
                        'before_data' => null,
                        'after_data' => [
                            'name' => $name,
                            'is_active' => $is_active,
                        ],
                    ]);
                } else {
                    $id = intval($_POST['id'] ?? 0);
                    $updateSql = 'UPDATE departments SET name = ?, name_en = ?, description = ?, is_active = ? WHERE id = ?';
                    $updateParams = [$name, $name_en, $description, $is_active, $id];
                    if (table_has_tenant($pdo, 'departments')) {
                        $updateSql .= ' AND tenant_id = ?';
                        $updateParams[] = $tenantId;
                    }
                    $stmt = $pdo->prepare($updateSql);
                    $stmt->execute($updateParams);
                    $success_message = 'تم تعديل القسم بنجاح';
                    log_activity($pdo, 'department_edit', 'Department updated: ' . $name, [
                        'module' => 'services',
                        'entity_type' => 'department',
                        'entity_id' => (int) $id,
                        'before_data' => $beforeDepartment ? [
                            'department_id' => (int) ($beforeDepartment['id'] ?? $id),
                            'name' => $beforeDepartment['name'] ?? '',
                            'name_en' => $beforeDepartment['name_en'] ?? '',
                            'description' => $beforeDepartment['description'] ?? '',
                            'is_active' => isset($beforeDepartment['is_active']) ? (int) $beforeDepartment['is_active'] : 0,
                        ] : null,
                        'after_data' => [
                            'department_id' => (int) $id,
                            'name' => $name,
                            'is_active' => $is_active,
                        ],
                    ]);
                }
            } catch (PDOException $e) {
                $error_message = 'حدث خطأ في حفظ القسم: ' . $e->getMessage();
            }
        }
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        try {
            $deleteSql = 'UPDATE departments SET is_active = 0 WHERE id = ?';
            $deleteParams = [$id];
            if (table_has_tenant($pdo, 'departments')) {
                $deleteSql .= ' AND tenant_id = ?';
                $deleteParams[] = $tenantId;
            }
            $stmt = $pdo->prepare($deleteSql);
            $stmt->execute($deleteParams);
            $success_message = 'تم حذف القسم بنجاح';
            log_activity($pdo, 'department_delete', 'Department archived: ' . $id, [
                'module' => 'services',
                'entity_type' => 'department',
                'entity_id' => (int) $id,
                'before_data' => [
                    'department_id' => (int) $id,
                    'was_active' => 1,
                ],
                'after_data' => [
                    'department_id' => (int) $id,
                    'is_active' => 0,
                ],
            ]);
        } catch (PDOException $e) {
            $error_message = 'لم يتم حذف القسم: ' . $e->getMessage();
        }
    }
}

$search = $_GET['search'] ?? '';
$active_filter = $_GET['active'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 15;
$offset = ($page - 1) * $per_page;
$where_clauses = ['d.is_active = 1'];
$params = [];

if (table_has_tenant($pdo, 'departments')) {
    $where_clauses[] = 'd.tenant_id = ?';
    $params[] = $tenantId;
}

if (!empty($search)) {
    $where_clauses[] = '(d.name LIKE ? OR d.name_en LIKE ? OR d.description LIKE ?)';
    $search_param = "%{$search}%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if ($active_filter !== '') {
    $where_clauses[] = 'd.is_active = ?';
    $params[] = $active_filter;
}

$where_sql = implode(' AND ', $where_clauses);

try {
    $count_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM departments d WHERE {$where_sql}");
    $count_stmt->execute($params);
    $total_records = $count_stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT d.* FROM departments d WHERE {$where_sql} ORDER BY d.is_active DESC, d.name ASC LIMIT {$per_page} OFFSET {$offset}");
    $stmt->execute($params);
    $departments = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = 'حدث خطأ في جلب الأقسام: ' . $e->getMessage();
    $departments = [];
    $total_records = 0;
}

$edit_department = null;
if (isset($_GET['edit']) && !empty($_GET['edit'])) {
    try {
        $sql = 'SELECT * FROM departments WHERE id = ?';
        $params = [intval($_GET['edit'])];
        if (table_has_tenant($pdo, 'departments')) {
            $sql .= ' AND tenant_id = ?';
            $params[] = $tenantId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $edit_department = $stmt->fetch();
    } catch (PDOException $e) {
        $error_message = 'حدث خطأ في جلب بيانات القسم';
    }
}

include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <input type="text" class="form-control" name="search" placeholder="البحث باسم القسم..." value="<?php echo htmlspecialchars($search); ?>">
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
                        <div class="col-md-3 text-end">
                            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#departmentModal" onclick="clearDepartmentForm()">
                                <i class="fas fa-plus me-1"></i>إضافة قسم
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
                    <i class="fas fa-layer-group me-2"></i>
                    قائمة الأقسام (<?php echo $total_records; ?> قسم)
                </div>
                <div class="card-body">
                    <?php if (count($departments) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>القسم</th>
                                    <th>الوصف</th>
                                    <th>الحالة</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $i = $offset + 1; foreach ($departments as $department): ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($department['name']); ?></strong>
                                        <?php if (!empty($department['name_en'])): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($department['name_en']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars(substr($department['description'] ?? '', 0, 50)); ?></td>
                                    <td>
                                        <?php if ($department['is_active']): ?>
                                            <span class="badge bg-success">نشط</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">غير نشط</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="editDepartment(<?php echo $department['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($department['is_active']): ?>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteDepartment(<?php echo $department['id']; ?>, '<?php echo htmlspecialchars($department['name']); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php echo paginate($total_records, $per_page, $page, 'departments.php?search=' . urlencode($search) . '&active=' . urlencode($active_filter)); ?>
                    <?php else: ?>
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-layer-group fa-4x mb-3"></i>
                        <p>لا توجد أقسام لعرضها</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="departmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="action" id="departmentAction" value="add">
                <input type="hidden" name="id" id="departmentIdField" value="">
                <?php echo csrf_input(); ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="departmentModalTitle">إضافة قسم جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">اسم القسم <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" id="departmentName" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">اسم القسم (إنجليزي)</label>
                            <input type="text" class="form-control" name="name_en" id="departmentNameEn">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">الوصف</label>
                            <textarea class="form-control" name="description" id="departmentDescription" rows="3"></textarea>
                        </div>
                        <div class="col-md-12 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" id="departmentActive" checked>
                                <label class="form-check-label" for="departmentActive">
                                    تفعيل القسم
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
function clearDepartmentForm() {
    document.getElementById('departmentAction').value = 'add';
    document.getElementById('departmentIdField').value = '';
    document.getElementById('departmentModalTitle').textContent = 'إضافة قسم جديد';
    document.getElementById('departmentName').value = '';
    document.getElementById('departmentNameEn').value = '';
    document.getElementById('departmentDescription').value = '';
    document.getElementById('departmentActive').checked = true;
}

function editDepartment(id) {
    window.location.href = 'departments.php?edit=' + id;
}

function deleteDepartment(id, name) {
    if (confirm('هل أنت متأكد من حذف القسم "' + name + '"؟')) {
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

<?php if ($edit_department): ?>
document.getElementById('departmentAction').value = 'edit';
document.getElementById('departmentIdField').value = '<?php echo $edit_department['id']; ?>';
document.getElementById('departmentModalTitle').textContent = 'تعديل القسم';
document.getElementById('departmentName').value = '<?php echo htmlspecialchars($edit_department['name']); ?>';
document.getElementById('departmentNameEn').value = '<?php echo htmlspecialchars($edit_department['name_en'] ?? ''); ?>';
document.getElementById('departmentDescription').value = '<?php echo htmlspecialchars($edit_department['description'] ?? ''); ?>';
document.getElementById('departmentActive').checked = <?php echo $edit_department['is_active'] ? 'true' : 'false'; ?>;
new bootstrap.Modal(document.getElementById('departmentModal')).show();
<?php endif; ?>
</script>

<?php include '../../includes/footer.php'; ?>
