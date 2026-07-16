<?php

require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';
require_once '../../includes/fixed_assets.php';

require_permission('reports');

function fixed_assets_redirect_with_flash(string $message, array $query = []): void
{
    $_SESSION['success_message'] = $message;
    $url = 'index.php';
    if ($query) {
        $url .= '?' . http_build_query($query);
    }
    header('Location: ' . $url);
    exit;
}

function fixed_asset_category_is_available(PDO $pdo, int $categoryId, int $tenantId): bool
{
    if ($categoryId <= 0 || !tenant_table_exists($pdo, 'fixed_asset_categories')) {
        return false;
    }

    if (!table_has_tenant($pdo, 'fixed_asset_categories')) {
        return true;
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM fixed_asset_categories WHERE id = ? AND is_active = 1 AND (tenant_id = ? OR tenant_id = 1)');
    $stmt->execute([$categoryId, $tenantId]);
    return (int) $stmt->fetchColumn() > 0;
}

$page_title = 'إدارة الأصول الثابتة';
$tenantId = current_tenant_id();
$userId = (int) ($_SESSION['user_id'] ?? 0);
$success_message = $_SESSION['success_message'] ?? '';
$error_message = '';
unset($_SESSION['success_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    try {
        if ($action === 'add' || $action === 'edit') {
            $assetCode = sanitize($_POST['asset_code'] ?? '');
            $assetName = sanitize($_POST['asset_name'] ?? '');
            $assetType = sanitize($_POST['asset_type'] ?? '');
            $categoryId = (int) ($_POST['category_id'] ?? 0);
            $serialNumber = sanitize($_POST['serial_number'] ?? '');
            $manufacturer = sanitize($_POST['manufacturer'] ?? '');
            $model = sanitize($_POST['model'] ?? '');
            $purchaseDate = sanitize($_POST['purchase_date'] ?? '');
            $purchaseCost = (float) ($_POST['purchase_cost'] ?? 0);
            $salvageValue = (float) ($_POST['salvage_value'] ?? 0);
            $usefulLifeMonths = max(1, (int) ($_POST['useful_life_months'] ?? 60));
            $depreciationMethod = in_array(($_POST['depreciation_method'] ?? 'straight_line'), ['straight_line', 'declining_balance'], true)
                ? (string) $_POST['depreciation_method']
                : 'straight_line';
            $depreciationRate = $_POST['depreciation_rate'] !== '' && $_POST['depreciation_rate'] !== null
                ? (float) $_POST['depreciation_rate']
                : null;
            $location = sanitize($_POST['location'] ?? '');
            $custodianId = !empty($_POST['custodian_id']) ? (int) $_POST['custodian_id'] : null;
            $notes = sanitize($_POST['notes'] ?? '');

            if ($assetName === '' || $assetType === '' || $purchaseDate === '') {
                throw new InvalidArgumentException('الاسم، النوع، وتاريخ الشراء مطلوبة.');
            }
            if ($purchaseCost < 0 || $salvageValue < 0) {
                throw new InvalidArgumentException('قيم التكلفة والقيمة التخريدية يجب أن تكون موجبة.');
            }
            if ($salvageValue > $purchaseCost) {
                throw new InvalidArgumentException('القيمة التخريدية لا يمكن أن تكون أكبر من تكلفة الشراء.');
            }
            if (!fixed_asset_category_is_available($pdo, $categoryId, $tenantId)) {
                throw new InvalidArgumentException('الفئة المحددة غير صالحة.');
            }
            if ($custodianId && !entity_belongs_to_tenant($pdo, 'employees', $custodianId, $tenantId)) {
                throw new InvalidArgumentException('المسؤول المحدد غير تابع للمؤسسة الحالية.');
            }

            $netBookValue = max(0, round($purchaseCost - 0, 2));
            $assetCode = $assetCode !== '' ? $assetCode : generate_fixed_asset_code($pdo);

            if ($action === 'add') {
                if (table_has_tenant($pdo, 'fixed_assets')) {
                    $stmt = $pdo->prepare("
                        INSERT INTO fixed_assets (
                            tenant_id, asset_code, asset_name, asset_type, category_id, serial_number, manufacturer, model,
                            purchase_date, purchase_cost, salvage_value, useful_life_months, depreciation_method,
                            depreciation_rate, accumulated_depreciation, net_book_value, location, custodian_id, notes,
                            is_active, disposed, created_by
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0.00, ?, ?, ?, ?, 1, 0, ?)
                    ");
                    $stmt->execute([
                        $tenantId,
                        $assetCode,
                        $assetName,
                        $assetType,
                        $categoryId,
                        $serialNumber ?: null,
                        $manufacturer ?: null,
                        $model ?: null,
                        $purchaseDate,
                        $purchaseCost,
                        $salvageValue,
                        $usefulLifeMonths,
                        $depreciationMethod,
                        $depreciationRate,
                        max($salvageValue, $netBookValue),
                        $location ?: null,
                        $custodianId,
                        $notes ?: null,
                        $userId,
                    ]);
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO fixed_assets (
                            asset_code, asset_name, asset_type, category_id, serial_number, manufacturer, model,
                            purchase_date, purchase_cost, salvage_value, useful_life_months, depreciation_method,
                            depreciation_rate, accumulated_depreciation, net_book_value, location, custodian_id, notes,
                            is_active, disposed, created_by
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0.00, ?, ?, ?, ?, 1, 0, ?)
                    ");
                    $stmt->execute([
                        $assetCode,
                        $assetName,
                        $assetType,
                        $categoryId,
                        $serialNumber ?: null,
                        $manufacturer ?: null,
                        $model ?: null,
                        $purchaseDate,
                        $purchaseCost,
                        $salvageValue,
                        $usefulLifeMonths,
                        $depreciationMethod,
                        $depreciationRate,
                        max($salvageValue, $netBookValue),
                        $location ?: null,
                        $custodianId,
                        $notes ?: null,
                        $userId,
                    ]);
                }

                fixed_assets_redirect_with_flash('تمت إضافة الأصل الثابت بنجاح.');
            }

            $sql = "
                UPDATE fixed_assets SET
                    asset_code = ?,
                    asset_name = ?,
                    asset_type = ?,
                    category_id = ?,
                    serial_number = ?,
                    manufacturer = ?,
                    model = ?,
                    purchase_date = ?,
                    purchase_cost = ?,
                    salvage_value = ?,
                    useful_life_months = ?,
                    depreciation_method = ?,
                    depreciation_rate = ?,
                    location = ?,
                    custodian_id = ?,
                    notes = ?,
                    updated_at = NOW()
                WHERE id = ?
            ";
            $params = [
                $assetCode,
                $assetName,
                $assetType,
                $categoryId,
                $serialNumber ?: null,
                $manufacturer ?: null,
                $model ?: null,
                $purchaseDate,
                $purchaseCost,
                $salvageValue,
                $usefulLifeMonths,
                $depreciationMethod,
                $depreciationRate,
                $location ?: null,
                $custodianId,
                $notes ?: null,
                $id,
            ];
            if (table_has_tenant($pdo, 'fixed_assets')) {
                $sql .= ' AND tenant_id = ?';
                $params[] = $tenantId;
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            fixed_assets_redirect_with_flash('تم تحديث الأصل الثابت بنجاح.');
        }

        if ($action === 'delete' && $id > 0) {
            $sql = 'UPDATE fixed_assets SET is_active = 0 WHERE id = ?';
            $params = [$id];
            if (table_has_tenant($pdo, 'fixed_assets')) {
                $sql .= ' AND tenant_id = ?';
                $params[] = $tenantId;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            fixed_assets_redirect_with_flash('تم إخفاء الأصل الثابت.');
        }
    } catch (Throwable $e) {
        $error_message = $e->getMessage();
    }
}

$editAsset = null;
$assets = [];
$categories = [];
$employees = [];

try {
    if (!empty($_GET['edit'])) {
        $editSql = 'SELECT * FROM fixed_assets WHERE id = ?';
        $editParams = [(int) $_GET['edit']];
        if (table_has_tenant($pdo, 'fixed_assets')) {
            $editSql .= ' AND tenant_id = ?';
            $editParams[] = $tenantId;
        }
        $editStmt = $pdo->prepare($editSql);
        $editStmt->execute($editParams);
        $editAsset = $editStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    $categoriesSql = '
        SELECT id, name, useful_life_months, depreciation_method, depreciation_rate,
               account_code, accumulated_depreciation_account_code, depreciation_expense_account_code
        FROM fixed_asset_categories
        WHERE is_active = 1
    ';
    $categoriesParams = [];
    if (table_has_tenant($pdo, 'fixed_asset_categories')) {
        $categoriesSql .= ' AND (tenant_id = ? OR tenant_id = 1)';
        $categoriesParams[] = $tenantId;
    }
    $categoriesSql .= ' ORDER BY CASE WHEN tenant_id = ? THEN 0 ELSE 1 END, name ASC';
    $categoriesParams[] = $tenantId;
    $categoriesStmt = $pdo->prepare($categoriesSql);
    $categoriesStmt->execute($categoriesParams);
    $categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);

    $employeesSql = 'SELECT id, name FROM employees WHERE is_active = 1';
    $employeesParams = [];
    if (table_has_tenant($pdo, 'employees')) {
        $employeesSql .= ' AND tenant_id = ?';
        $employeesParams[] = $tenantId;
    }
    $employeesSql .= ' ORDER BY name ASC';
    $employeesStmt = $pdo->prepare($employeesSql);
    $employeesStmt->execute($employeesParams);
    $employees = $employeesStmt->fetchAll(PDO::FETCH_ASSOC);

    $categoryJoin = 'LEFT JOIN fixed_asset_categories fac ON fac.id = fa.category_id';
    if (table_has_tenant($pdo, 'fixed_asset_categories') && table_has_tenant($pdo, 'fixed_assets')) {
        $categoryJoin .= ' AND (fac.tenant_id = fa.tenant_id OR fac.tenant_id = 1)';
    }
    $employeeJoin = 'LEFT JOIN employees emp ON emp.id = fa.custodian_id';
    if (table_has_tenant($pdo, 'employees') && table_has_tenant($pdo, 'fixed_assets')) {
        $employeeJoin .= ' AND (emp.tenant_id = fa.tenant_id OR emp.tenant_id = 1)';
    }
    $assetsSql = "
        SELECT fa.*, fac.name AS category_name, emp.name AS custodian_name
        FROM fixed_assets fa
        {$categoryJoin}
        {$employeeJoin}
    ";
    $assetsParams = [];
    $conditions = ['fa.is_active = 1'];
    if (table_has_tenant($pdo, 'fixed_assets')) {
        $conditions[] = 'fa.tenant_id = ?';
        $assetsParams[] = $tenantId;
    }
    $assetsSql .= ' WHERE ' . implode(' AND ', $conditions) . ' ORDER BY fa.id DESC';
    $assetsStmt = $pdo->prepare($assetsSql);
    $assetsStmt->execute($assetsParams);
    $assets = $assetsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $error_message = $error_message !== '' ? $error_message : $e->getMessage();
}

$monthlyPreview = estimate_fixed_asset_monthly_depreciation(
    (float) ($editAsset['purchase_cost'] ?? 0),
    (float) ($editAsset['salvage_value'] ?? 0),
    (int) ($editAsset['useful_life_months'] ?? 60),
    (string) ($editAsset['depreciation_method'] ?? 'straight_line'),
    isset($editAsset['depreciation_rate']) && $editAsset['depreciation_rate'] !== '' ? (float) $editAsset['depreciation_rate'] : null
);

include '../../includes/header.php';
?>
<style>
    .fixed-assets-page {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .fixed-assets-form-card {
        border: 0;
        box-shadow: var(--shadow-sm);
    }

    .fixed-assets-form-card .card-header,
    .fixed-assets-list-card .card-header {
        background: linear-gradient(180deg, var(--surface) 0%, var(--surface-alt) 100%);
        border-bottom: 1px solid var(--line-soft);
        font-weight: 800;
    }

    .fixed-assets-form-scroll {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .fixed-assets-form-actions {
        position: sticky;
        bottom: 0;
        z-index: 2;
        padding-top: 0.85rem;
        margin-top: 0.5rem;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0) 0%, var(--surface) 18%);
    }

    .fixed-assets-list-card {
        border: 0;
        box-shadow: var(--shadow-sm);
    }

    @media (min-width: 992px) {
        .fixed-assets-layout {
            align-items: flex-start;
        }

        .fixed-assets-form-col {
            position: sticky;
            top: 1rem;
        }

        .fixed-assets-form-card {
            max-height: calc(100vh - 130px);
            overflow: hidden;
        }

        .fixed-assets-form-card .card-body {
            overflow-y: auto;
            padding-bottom: 1.2rem;
        }

        .fixed-assets-form-card .card-body::-webkit-scrollbar {
            width: 7px;
        }

        .fixed-assets-form-card .card-body::-webkit-scrollbar-thumb {
            background: rgba(90, 109, 181, 0.35);
            border-radius: 999px;
        }
    }
</style>
<div class="container-fluid">
    <div class="fixed-assets-page">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="mb-1">إدارة الأصول الثابتة</h2>
            <p class="text-muted mb-0">إضافة الأصول، تعديلها، ومتابعة الإهلاك والرصيد الدفتري من شاشة واحدة.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-primary" href="../reports/fixed_assets.php"><i class="fas fa-chart-column"></i> تقرير الأصول</a>
            <a class="btn btn-outline-secondary" href="categories.php"><i class="fas fa-layer-group"></i> فئات الأصول</a>
        </div>
    </div>

    <?php if ($success_message): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div><?php endif; ?>
    <?php if ($error_message): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div><?php endif; ?>

    <div class="row fixed-assets-layout">
        <div class="col-lg-4 mb-4 fixed-assets-form-col">
            <div class="card h-100 fixed-assets-form-card">
                <div class="card-header"><?php echo $editAsset ? 'تعديل أصل ثابت' : 'إضافة أصل ثابت جديد'; ?></div>
                <div class="card-body">
                    <form method="POST" class="fixed-assets-form-scroll">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="action" value="<?php echo $editAsset ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="id" value="<?php echo (int) ($editAsset['id'] ?? 0); ?>">
                        <div class="mb-3">
                            <label class="form-label">كود الأصل</label>
                            <input type="text" class="form-control" name="asset_code" value="<?php echo htmlspecialchars($editAsset['asset_code'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">اسم الأصل</label>
                            <input type="text" class="form-control" name="asset_name" required value="<?php echo htmlspecialchars($editAsset['asset_name'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">النوع</label>
                            <input type="text" class="form-control" name="asset_type" required value="<?php echo htmlspecialchars($editAsset['asset_type'] ?? 'equipment'); ?>">
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2 flex-wrap">
                                <label class="form-label mb-0">الفئة</label>
                                <a class="btn btn-sm btn-outline-secondary" href="categories.php">
                                    <i class="fas fa-plus"></i>
                                    <span>إدارة الفئات</span>
                                </a>
                            </div>
                            <select class="form-select" name="category_id" required>
                                <option value="">اختر الفئة</option>
                                <?php foreach ($categories as $category): ?>
                                    <option
                                        value="<?php echo (int) $category['id']; ?>"
                                        data-life="<?php echo (int) ($category['useful_life_months'] ?? 60); ?>"
                                        data-method="<?php echo htmlspecialchars((string) ($category['depreciation_method'] ?? 'straight_line')); ?>"
                                        data-rate="<?php echo htmlspecialchars((string) ($category['depreciation_rate'] ?? '')); ?>"
                                        <?php echo (int) ($editAsset['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : ''; ?>
                                    >
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">الفئة تحدد افتراضيًا العمر الإنتاجي وطريقة الإهلاك والحسابات المحاسبية المرتبطة بالأصل.</div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">تاريخ الشراء</label>
                                <input type="date" class="form-control" name="purchase_date" required value="<?php echo htmlspecialchars($editAsset['purchase_date'] ?? date('Y-m-d')); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">التكلفة</label>
                                <input type="number" step="0.01" class="form-control" name="purchase_cost" value="<?php echo htmlspecialchars((string) ($editAsset['purchase_cost'] ?? '0')); ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">القيمة التخريدية</label>
                                <input type="number" step="0.01" class="form-control" name="salvage_value" value="<?php echo htmlspecialchars((string) ($editAsset['salvage_value'] ?? '0')); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">العمر الإنتاجي بالأشهر</label>
                                <input type="number" min="1" class="form-control" name="useful_life_months" value="<?php echo htmlspecialchars((string) ($editAsset['useful_life_months'] ?? '60')); ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">طريقة الإهلاك</label>
                                <select class="form-select" name="depreciation_method">
                                    <option value="straight_line" <?php echo (($editAsset['depreciation_method'] ?? 'straight_line') === 'straight_line') ? 'selected' : ''; ?>>القسط الثابت</option>
                                    <option value="declining_balance" <?php echo (($editAsset['depreciation_method'] ?? '') === 'declining_balance') ? 'selected' : ''; ?>>الرصيد المتناقص</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">نسبة الإهلاك</label>
                                <input type="number" step="0.01" class="form-control" name="depreciation_rate" value="<?php echo htmlspecialchars((string) ($editAsset['depreciation_rate'] ?? '')); ?>">
                                <div class="form-text">تستخدم عادة مع طريقة الرصيد المتناقص، ويمكن تركها فارغة مع القسط الثابت.</div>
                            </div>
                        </div>
                        <div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <div class="fw-bold mb-1">معاينة القسط الشهري</div>
                                <div class="small text-muted">حساب تقديري حسب التكلفة والقيمة التخريدية والعمر الإنتاجي وطريقة الإهلاك الحالية.</div>
                            </div>
                            <div class="fs-5 fw-bold" id="monthlyDepreciationPreview"><?php echo format_amount((float) $monthlyPreview); ?></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">الرقم التسلسلي</label>
                                <input type="text" class="form-control" name="serial_number" value="<?php echo htmlspecialchars($editAsset['serial_number'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">الشركة المصنعة</label>
                                <input type="text" class="form-control" name="manufacturer" value="<?php echo htmlspecialchars($editAsset['manufacturer'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">الموديل</label>
                                <input type="text" class="form-control" name="model" value="<?php echo htmlspecialchars($editAsset['model'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">الموقع</label>
                                <input type="text" class="form-control" name="location" value="<?php echo htmlspecialchars($editAsset['location'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">المسؤول</label>
                            <select class="form-select" name="custodian_id">
                                <option value="">بدون تحديد</option>
                                <?php foreach ($employees as $employee): ?>
                                    <option value="<?php echo (int) $employee['id']; ?>" <?php echo (int) ($editAsset['custodian_id'] ?? 0) === (int) $employee['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($employee['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">ملاحظات</label>
                            <textarea class="form-control" name="notes" rows="3"><?php echo htmlspecialchars($editAsset['notes'] ?? ''); ?></textarea>
                        </div>
                        <div class="d-flex gap-2 flex-wrap fixed-assets-form-actions">
                            <button type="submit" class="btn btn-primary"><?php echo $editAsset ? 'حفظ التعديل' : 'إضافة الأصل'; ?></button>
                            <?php if ($editAsset): ?><a href="index.php" class="btn btn-outline-secondary">إلغاء</a><?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8 mb-4">
            <div class="card fixed-assets-list-card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span>قائمة الأصول الثابتة</span>
                    <span class="badge bg-light text-dark"><?php echo count($assets); ?> أصل</span>
                </div>
                <div class="card-body">
                    <?php if ($assets): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>كود</th>
                                        <th>الأصل</th>
                                        <th>الفئة</th>
                                        <th>التكلفة</th>
                                        <th>مجمع الإهلاك</th>
                                        <th>الرصيد الدفتري</th>
                                        <th>الحالة</th>
                                        <th>العمليات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($assets as $asset): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($asset['asset_code']); ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($asset['asset_name']); ?></strong>
                                                <div class="text-muted small"><?php echo htmlspecialchars((string) ($asset['asset_type'] ?? '-')); ?></div>
                                            </td>
                                            <td><?php echo htmlspecialchars((string) ($asset['category_name'] ?? '-')); ?></td>
                                            <td><?php echo format_amount((float) ($asset['purchase_cost'] ?? 0)); ?></td>
                                            <td><?php echo format_amount((float) ($asset['accumulated_depreciation'] ?? 0)); ?></td>
                                            <td><?php echo format_amount((float) ($asset['net_book_value'] ?? 0)); ?></td>
                                            <td><?php echo ((int) ($asset['disposed'] ?? 0) === 1) ? 'مستبعد' : 'نشط'; ?></td>
                                            <td class="d-flex gap-2 flex-wrap">
                                                <a class="btn btn-sm btn-outline-primary" href="view.php?id=<?php echo (int) $asset['id']; ?>">عرض</a>
                                                <a class="btn btn-sm btn-outline-secondary" href="index.php?edit=<?php echo (int) $asset['id']; ?>">تعديل</a>
                                                <form method="POST" onsubmit="return confirm('هل تريد إخفاء هذا الأصل؟');">
                                                    <?php echo csrf_input(); ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?php echo (int) $asset['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">إخفاء</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">لا توجد أصول ثابتة بعد.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const categoryInput = document.querySelector('select[name="category_id"]');
    const costInput = document.querySelector('input[name="purchase_cost"]');
    const salvageInput = document.querySelector('input[name="salvage_value"]');
    const lifeInput = document.querySelector('input[name="useful_life_months"]');
    const methodInput = document.querySelector('select[name="depreciation_method"]');
    const rateInput = document.querySelector('input[name="depreciation_rate"]');
    const preview = document.getElementById('monthlyDepreciationPreview');
    let categoryDefaultsApplied = <?php echo $editAsset ? 'true' : 'false'; ?>;

    if (!categoryInput || !costInput || !salvageInput || !lifeInput || !methodInput || !rateInput || !preview) {
        return;
    }

    const applyCategoryDefaults = function (force) {
        const selectedOption = categoryInput.options[categoryInput.selectedIndex];
        if (!selectedOption || !selectedOption.value) {
            return;
        }

        if (categoryDefaultsApplied && !force) {
            return;
        }

        if (selectedOption.dataset.life) {
            lifeInput.value = selectedOption.dataset.life;
        }
        if (selectedOption.dataset.method) {
            methodInput.value = selectedOption.dataset.method;
        }
        rateInput.value = selectedOption.dataset.rate || '';
        categoryDefaultsApplied = true;
    };

    const updatePreview = function () {
        const purchaseCost = Math.max(0, parseFloat(costInput.value || '0'));
        const salvageValue = Math.max(0, parseFloat(salvageInput.value || '0'));
        const usefulLifeMonths = Math.max(1, parseInt(lifeInput.value || '60', 10));
        const method = methodInput.value || 'straight_line';
        const rate = Math.max(0, parseFloat(rateInput.value || '0'));

        let result = 0;

        if (salvageValue <= purchaseCost) {
            if (method === 'declining_balance') {
                const effectiveRate = rate > 0 ? rate : ((100 / usefulLifeMonths) * 2);
                result = (purchaseCost * (effectiveRate / 100)) / 12;
                result = Math.min(result, Math.max(0, purchaseCost - salvageValue));
            } else {
                result = (purchaseCost - salvageValue) / usefulLifeMonths;
            }
        }

        preview.textContent = Number.isFinite(result) ? result.toFixed(2) : '0.00';
    };

    categoryInput.addEventListener('change', function () {
        applyCategoryDefaults(true);
        updatePreview();
    });

    [costInput, salvageInput, lifeInput, methodInput, rateInput].forEach(function (element) {
        element.addEventListener('input', updatePreview);
        element.addEventListener('change', updatePreview);
    });

    applyCategoryDefaults(false);
    updatePreview();
});
</script>
<?php include '../../includes/footer.php'; ?>
