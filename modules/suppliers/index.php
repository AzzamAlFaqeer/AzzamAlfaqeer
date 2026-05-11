<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';

require_permission('suppliers');
$page_title = 'إدارة الموردين';
$success_message = '';
$error_message = '';
$tenantId = current_tenant_id();
$suppliersHasTenant = table_has_tenant($pdo, 'suppliers');
$purchasesHasTenant = table_has_tenant($pdo, 'purchases');
$supplierPaymentsHasTenant = table_has_tenant($pdo, 'supplier_payments');

function suppliers_redirect_with_flash(string $message): void
{
    $_SESSION['success_message'] = $message;
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (in_array($action, ['add', 'edit'], true)) {
        $name = sanitize($_POST['name'] ?? '');
        $contactPerson = sanitize($_POST['contact_person'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $address = sanitize($_POST['address'] ?? '');
        $notes = sanitize($_POST['notes'] ?? '');

        if ($name === '') {
            $error_message = 'اسم المورد مطلوب.';
        } else {
            try {
                if ($action === 'add') {
                    if ($suppliersHasTenant) {
                        $stmt = $pdo->prepare("INSERT INTO suppliers (tenant_id, name, contact_person, phone, email, address, notes, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                        $stmt->execute([$tenantId, $name, $contactPerson ?: null, $phone ?: null, $email ?: null, $address ?: null, $notes ?: null]);
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, email, address, notes, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
                        $stmt->execute([$name, $contactPerson ?: null, $phone ?: null, $email ?: null, $address ?: null, $notes ?: null]);
                    }
                    log_activity($pdo, 'supplier_add', 'Supplier added: ' . $name, [
                        'module' => 'suppliers',
                        'entity_type' => 'supplier',
                        'entity_id' => (int) $pdo->lastInsertId(),
                        'reason' => 'create_supplier',
                        'before_data' => null,
                        'after_data' => [
                            'name' => $name,
                            'contact_person' => $contactPerson,
                            'phone' => $phone,
                        ],
                    ]);
                    suppliers_redirect_with_flash('تمت إضافة المورد بنجاح.');
                } else {
                    $supplierId = (int) ($_POST['id'] ?? 0);
                    $sql = "UPDATE suppliers SET name = ?, contact_person = ?, phone = ?, email = ?, address = ?, notes = ? WHERE id = ?";
                    $params = [$name, $contactPerson ?: null, $phone ?: null, $email ?: null, $address ?: null, $notes ?: null, $supplierId];
                    if ($suppliersHasTenant) {
                        $sql .= " AND tenant_id = ?";
                        $params[] = $tenantId;
                    }
                    $beforeSql = 'SELECT id, name, contact_person, phone, email, address, notes, is_active FROM suppliers WHERE id = ?';
                    $beforeParams = [$supplierId];
                    if ($suppliersHasTenant) {
                        $beforeSql .= ' AND tenant_id = ?';
                        $beforeParams[] = $tenantId;
                    }
                    $beforeStmt = $pdo->prepare($beforeSql);
                    $beforeStmt->execute($beforeParams);
                    $beforeSupplier = $beforeStmt->fetch() ?: null;
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    log_activity($pdo, 'supplier_edit', 'Supplier updated: ' . $name, [
                        'module' => 'suppliers',
                        'entity_type' => 'supplier',
                        'entity_id' => $supplierId,
                        'reason' => 'update_supplier',
                        'before_data' => $beforeSupplier,
                        'after_data' => [
                            'supplier_id' => $supplierId,
                            'name' => $name,
                            'contact_person' => $contactPerson,
                            'phone' => $phone,
                        ],
                    ]);
                    suppliers_redirect_with_flash('تم تعديل المورد بنجاح.');
                }
            } catch (PDOException $e) {
                $error_message = 'حدث خطأ أثناء الحفظ: ' . $e->getMessage();
            }
        }
    }

    if ($action === 'delete') {
        try {
            $supplierId = (int) ($_POST['id'] ?? 0);
            $beforeSql = 'SELECT id, name, contact_person, phone, email, address, notes, is_active FROM suppliers WHERE id = ?';
            $beforeParams = [$supplierId];
            if ($suppliersHasTenant) {
                $beforeSql .= ' AND tenant_id = ?';
                $beforeParams[] = $tenantId;
            }
            $beforeStmt = $pdo->prepare($beforeSql);
            $beforeStmt->execute($beforeParams);
            $beforeSupplier = $beforeStmt->fetch() ?: null;
            $sql = 'UPDATE suppliers SET is_active = 0 WHERE id = ?';
            $params = [$supplierId];
            if ($suppliersHasTenant) {
                $sql .= ' AND tenant_id = ?';
                $params[] = $tenantId;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            log_activity($pdo, 'supplier_delete', 'Supplier archived: ' . $supplierId, [
                'module' => 'suppliers',
                'entity_type' => 'supplier',
                'entity_id' => $supplierId,
                'reason' => 'archive_supplier',
                'before_data' => $beforeSupplier,
                'after_data' => [
                    'supplier_id' => $supplierId,
                    'is_active' => 0,
                ],
            ]);
            suppliers_redirect_with_flash('تم إخفاء المورد بنجاح من القائمة.');
        } catch (PDOException $e) {
            $error_message = 'حدث خطأ أثناء الحذف: ' . $e->getMessage();
        }
    }
}

$editSupplier = null;

try {
    if (!empty($_GET['edit'])) {
        $editSql = 'SELECT * FROM suppliers WHERE id = ?';
        $editParams = [(int) $_GET['edit']];
        if ($suppliersHasTenant) {
            $editSql .= ' AND tenant_id = ?';
            $editParams[] = $tenantId;
        }
        $stmt = $pdo->prepare($editSql);
        $stmt->execute($editParams);
        $editSupplier = $stmt->fetch();
    }

    $summarySql = "SELECT COUNT(*) AS total_suppliers, COALESCE(SUM(balance_summary.outstanding_amount), 0) AS total_outstanding, COALESCE(SUM(CASE WHEN balance_summary.outstanding_amount > 0 THEN 1 ELSE 0 END), 0) AS suppliers_with_dues FROM suppliers s LEFT JOIN (SELECT supplier_id, COALESCE(SUM(remaining_amount), 0) AS outstanding_amount FROM purchases";
    $summaryParams = [];
    if ($purchasesHasTenant) { $summarySql .= " WHERE tenant_id = ?"; $summaryParams[] = $tenantId; }
    $summarySql .= " GROUP BY supplier_id) AS balance_summary ON balance_summary.supplier_id = s.id WHERE s.is_active = 1";
    if ($suppliersHasTenant) { $summarySql .= " AND s.tenant_id = ?"; $summaryParams[] = $tenantId; }
    $summaryStmt = $pdo->prepare($summarySql);
    $summaryStmt->execute($summaryParams);
    $summary = $summaryStmt->fetch();

    $suppliersSql = "SELECT s.*, COALESCE(purchase_stats.total_purchases, 0) AS total_purchases, COALESCE(purchase_stats.total_paid, 0) AS total_paid, COALESCE(purchase_stats.outstanding_amount, 0) AS outstanding_amount, COALESCE(payment_stats.payments_count, 0) AS payments_count FROM suppliers s LEFT JOIN (SELECT supplier_id, SUM(total_amount) AS total_purchases, SUM(cash_paid + network_paid) AS total_paid, SUM(remaining_amount) AS outstanding_amount FROM purchases";
    $suppliersParams = [];
    if ($purchasesHasTenant) { $suppliersSql .= " WHERE tenant_id = ?"; $suppliersParams[] = $tenantId; }
    $suppliersSql .= " GROUP BY supplier_id) AS purchase_stats ON purchase_stats.supplier_id = s.id LEFT JOIN (SELECT supplier_id, COUNT(*) AS payments_count FROM supplier_payments";
    if ($supplierPaymentsHasTenant) { $suppliersSql .= " WHERE tenant_id = ?"; $suppliersParams[] = $tenantId; }
    $suppliersSql .= " GROUP BY supplier_id) AS payment_stats ON payment_stats.supplier_id = s.id WHERE s.is_active = 1";
    if ($suppliersHasTenant) { $suppliersSql .= " AND s.tenant_id = ?"; $suppliersParams[] = $tenantId; }
    $suppliersSql .= " ORDER BY outstanding_amount DESC, s.name ASC";
    $suppliersStmt = $pdo->prepare($suppliersSql);
    $suppliersStmt->execute($suppliersParams);
    $suppliers = $suppliersStmt->fetchAll();
} catch (PDOException $e) {
    $error_message = 'حدث خطأ أثناء تحميل الموردين: ' . $e->getMessage();
    $summary = ['total_suppliers' => 0, 'total_outstanding' => 0, 'suppliers_with_dues' => 0];
    $suppliers = [];
}

include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted mb-2">إجمالي الموردين</div>
                    <div class="h3 mb-0"><?php echo (int) ($summary['total_suppliers'] ?? 0); ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted mb-2">إجمالي المستحقات للموردين</div>
                    <div class="h3 mb-0 text-danger"><?php echo number_format((float) ($summary['total_outstanding'] ?? 0), 2); ?> ر.س</div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted mb-2">موردون عليهم أرصدة</div>
                    <div class="h3 mb-0 text-warning"><?php echo (int) ($summary['suppliers_with_dues'] ?? 0); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="card">
                <div class="card-header"><?php echo $editSupplier ? 'تعديل المورد' : 'إضافة مورد جديد'; ?></div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="<?php echo $editSupplier ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="id" value="<?php echo (int) ($editSupplier['id'] ?? 0); ?>">
                        <?php echo csrf_input(); ?>

                        <div class="mb-3">
                            <label class="form-label">اسم المورد</label>
                            <input type="text" class="form-control" name="name" required value="<?php echo htmlspecialchars($editSupplier['name'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">اسم المسؤول</label>
                            <input type="text" class="form-control" name="contact_person" value="<?php echo htmlspecialchars($editSupplier['contact_person'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">الجوال</label>
                            <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($editSupplier['phone'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">البريد الإلكتروني</label>
                            <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($editSupplier['email'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">العنوان</label>
                            <textarea class="form-control" name="address" rows="2"><?php echo htmlspecialchars($editSupplier['address'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">ملاحظات</label>
                            <textarea class="form-control" name="notes" rows="3"><?php echo htmlspecialchars($editSupplier['notes'] ?? ''); ?></textarea>
                        </div>
        <div class="d-flex gap-2 flex-wrap">
                            <button type="submit" class="btn btn-primary"><?php echo $editSupplier ? 'حفظ التعديل' : 'إضافة المورد'; ?></button>
                            <?php if ($editSupplier): ?>
                                <a href="index.php" class="btn btn-outline-secondary">إلغاء</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8 mb-4">
            <div class="card">
                <div class="card-header">قائمة الموردين</div>
                <div class="card-body">
                    <?php if ($suppliers): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>المورد</th>
                                        <th>الجوال</th>
                                        <th>إجمالي المشتريات</th>
                                        <th>المدفوع</th>
                                        <th>المتبقي</th>
                                        <th>العمليات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($suppliers as $supplier): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($supplier['name']); ?></strong>
                                                <?php if (!empty($supplier['contact_person'])): ?>
                                                    <div class="text-muted small"><?php echo htmlspecialchars($supplier['contact_person']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($supplier['phone'] ?: '-'); ?></td>
                                            <td><?php echo number_format((float) $supplier['total_purchases'], 2); ?> ر.س</td>
                                            <td><?php echo number_format((float) $supplier['total_paid'], 2); ?> ر.س</td>
                                            <td class="<?php echo (float) $supplier['outstanding_amount'] > 0 ? 'text-danger fw-bold' : 'text-success fw-bold'; ?>">
                                                <?php echo number_format((float) $supplier['outstanding_amount'], 2); ?> ر.س
                                            </td>
                                            <td>
                                                <div class="d-flex gap-2 flex-wrap">
                                                <a class="btn btn-sm btn-outline-primary" href="view.php?id=<?php echo (int) $supplier['id']; ?>">كشف الحساب</a>
                                                <a class="btn btn-sm btn-outline-secondary" href="index.php?edit=<?php echo (int) $supplier['id']; ?>">تعديل</a>
                                                <form method="POST" onsubmit="return confirm('هل تريد إخفاء هذا المورد؟');">
                                                    <?php echo csrf_input(); ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?php echo (int) $supplier['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">إخفاء</button>
                                                </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">لا يوجد موردون مضافون حتى الآن.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
