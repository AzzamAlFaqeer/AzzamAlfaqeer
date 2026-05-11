<?php

require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';
require_once '../../includes/fixed_assets.php';

require_permission('reports');

$page_title = 'عرض الأصل الثابت';
$tenantId = current_tenant_id();
$userId = (int) ($_SESSION['user_id'] ?? 0);
$success_message = '';
$error_message = '';
$assetId = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'post_depreciation') {
            $entryMonth = trim((string) ($_POST['entry_month'] ?? date('Y-m')));
            $depreciation = calculate_monthly_depreciation($pdo, $assetId, $entryMonth);
            if (!$depreciation) {
                throw new RuntimeException('تعذر احتساب الإهلاك لهذا الشهر.');
            }
            $entryId = post_depreciation_entry($pdo, $depreciation, $userId);
            if ($entryId === null) {
                throw new RuntimeException('تعذر ترحيل قيد الإهلاك.');
            }
            $_SESSION['success_message'] = 'تم ترحيل قيد الإهلاك بنجاح.';
            header('Location: view.php?id=' . $assetId);
            exit;
        }
    } catch (Throwable $e) {
        $error_message = $e->getMessage();
    }
}

$asset = null;
$movements = [];
$depreciationEntries = [];

try {
    if ($assetId > 0) {
        $categoryJoin = 'LEFT JOIN fixed_asset_categories fac ON fac.id = fa.category_id';
        if (table_has_tenant($pdo, 'fixed_asset_categories') && table_has_tenant($pdo, 'fixed_assets')) {
            $categoryJoin .= ' AND (fac.tenant_id = fa.tenant_id OR fac.tenant_id = 1)';
        }
        $employeeJoin = 'LEFT JOIN employees emp ON emp.id = fa.custodian_id';
        if (table_has_tenant($pdo, 'employees') && table_has_tenant($pdo, 'fixed_assets')) {
            $employeeJoin .= ' AND (emp.tenant_id = fa.tenant_id OR emp.tenant_id = 1)';
        }
        $assetSql = "
            SELECT fa.*, fac.name AS category_name, emp.name AS custodian_name
            FROM fixed_assets fa
            {$categoryJoin}
            {$employeeJoin}
            WHERE fa.id = ?
        ";
        $params = [$assetId];
        if (table_has_tenant($pdo, 'fixed_assets')) {
            $assetSql .= ' AND fa.tenant_id = ?';
            $params[] = $tenantId;
        }
        $assetSql .= ' LIMIT 1';
        $assetStmt = $pdo->prepare($assetSql);
        $assetStmt->execute($params);
        $asset = $assetStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    if ($asset) {
        $depSql = 'SELECT * FROM depreciation_entries WHERE asset_id = ?';
        $depParams = [$assetId];
        if (table_has_tenant($pdo, 'depreciation_entries')) {
            $depSql .= ' AND tenant_id = ?';
            $depParams[] = $tenantId;
        }
        $depSql .= ' ORDER BY entry_month DESC, id DESC';
        $depStmt = $pdo->prepare($depSql);
        $depStmt->execute($depParams);
        $depreciationEntries = $depStmt->fetchAll(PDO::FETCH_ASSOC);

        $movementSql = 'SELECT * FROM fixed_asset_movements WHERE asset_id = ?';
        $movementParams = [$assetId];
        if (table_has_tenant($pdo, 'fixed_asset_movements')) {
            $movementSql .= ' AND tenant_id = ?';
            $movementParams[] = $tenantId;
        }
        $movementSql .= ' ORDER BY movement_date DESC, id DESC';
        $movementStmt = $pdo->prepare($movementSql);
        $movementStmt->execute($movementParams);
        $movements = $movementStmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    $error_message = $error_message !== '' ? $error_message : $e->getMessage();
}

include '../../includes/header.php';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="mb-1">عرض الأصل الثابت</h2>
            <p class="text-muted mb-0">تفاصيل الأصل، الإهلاك، والحركات المرتبطة به.</p>
        </div>
        <a class="btn btn-outline-secondary" href="index.php">العودة إلى القائمة</a>
    </div>

    <?php if ($success_message): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div><?php endif; ?>
    <?php if ($error_message): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div><?php endif; ?>

    <?php if (!$asset): ?>
        <div class="alert alert-warning">لم يتم العثور على الأصل المطلوب.</div>
    <?php else: ?>
        <div class="row mb-4">
            <div class="col-lg-8 mb-4">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span><?php echo htmlspecialchars($asset['asset_name']); ?></span>
                        <span class="badge bg-light text-dark"><?php echo htmlspecialchars($asset['asset_code']); ?></span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4"><div class="text-muted small">الفئة</div><div class="fw-bold"><?php echo htmlspecialchars((string) ($asset['category_name'] ?? '-')); ?></div></div>
                            <div class="col-md-4"><div class="text-muted small">النوع</div><div class="fw-bold"><?php echo htmlspecialchars((string) ($asset['asset_type'] ?? '-')); ?></div></div>
                            <div class="col-md-4"><div class="text-muted small">المسؤول</div><div class="fw-bold"><?php echo htmlspecialchars((string) ($asset['custodian_name'] ?? '-')); ?></div></div>
                            <div class="col-md-4"><div class="text-muted small">التكلفة</div><div class="fw-bold"><?php echo number_format((float) ($asset['purchase_cost'] ?? 0), 2); ?></div></div>
                            <div class="col-md-4"><div class="text-muted small">مجمع الإهلاك</div><div class="fw-bold"><?php echo number_format((float) ($asset['accumulated_depreciation'] ?? 0), 2); ?></div></div>
                            <div class="col-md-4"><div class="text-muted small">الرصيد الدفتري</div><div class="fw-bold"><?php echo number_format((float) ($asset['net_book_value'] ?? 0), 2); ?></div></div>
                            <div class="col-md-4"><div class="text-muted small">طريقة الإهلاك</div><div class="fw-bold"><?php echo htmlspecialchars((string) ($asset['depreciation_method'] ?? 'straight_line')); ?></div></div>
                            <div class="col-md-4"><div class="text-muted small">العمر الإنتاجي</div><div class="fw-bold"><?php echo (int) ($asset['useful_life_months'] ?? 0); ?> شهر</div></div>
                            <div class="col-md-4"><div class="text-muted small">الحالة</div><div class="fw-bold"><?php echo ((int) ($asset['disposed'] ?? 0) === 1) ? 'مستبعد' : 'نشط'; ?></div></div>
                            <div class="col-12"><div class="text-muted small">الموقع</div><div class="fw-bold"><?php echo htmlspecialchars((string) ($asset['location'] ?? '-')); ?></div></div>
                            <div class="col-12"><div class="text-muted small">ملاحظات</div><div><?php echo nl2br(htmlspecialchars((string) ($asset['notes'] ?? '-'))); ?></div></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 mb-4">
                <div class="card mb-3">
                    <div class="card-header">ترحيل إهلاك</div>
                    <div class="card-body">
                        <form method="POST">
                            <?php echo csrf_input(); ?>
                            <input type="hidden" name="action" value="post_depreciation">
                            <div class="mb-3">
                                <label class="form-label">شهر الترحيل</label>
                                <input type="month" class="form-control" name="entry_month" value="<?php echo htmlspecialchars(date('Y-m')); ?>">
                            </div>
                            <button type="submit" class="btn btn-primary w-100">ترحيل قيد الإهلاك</button>
                        </form>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">أحدث الحركات</div>
                    <div class="card-body">
                        <?php if ($movements): ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($movements as $movement): ?>
                                    <li class="list-group-item px-0">
                                        <div class="d-flex justify-content-between">
                                            <strong><?php echo htmlspecialchars((string) ($movement['movement_type'] ?? '-')); ?></strong>
                                            <span><?php echo htmlspecialchars((string) ($movement['movement_date'] ?? '-')); ?></span>
                                        </div>
                                        <div class="text-muted small"><?php echo htmlspecialchars((string) ($movement['reason'] ?? '')); ?></div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div class="text-muted">لا توجد حركات مسجلة.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">سجل الإهلاك</div>
            <div class="card-body">
                <?php if ($depreciationEntries): ?>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>الشهر</th>
                                    <th>قيمة الإهلاك</th>
                                    <th>مجمع الإهلاك</th>
                                    <th>الرصيد الدفتري</th>
                                    <th>حالة الترحيل</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($depreciationEntries as $entry): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars((string) $entry['entry_month']); ?></td>
                                        <td><?php echo number_format((float) $entry['depreciation_amount'], 2); ?></td>
                                        <td><?php echo number_format((float) $entry['accumulated_depreciation'], 2); ?></td>
                                        <td><?php echo number_format((float) $entry['net_book_value'], 2); ?></td>
                                        <td><?php echo ((int) ($entry['is_posted'] ?? 0) === 1) ? 'مرحل' : 'غير مرحل'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-muted">لا توجد قيود إهلاك بعد.</div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php include '../../includes/footer.php'; ?>
