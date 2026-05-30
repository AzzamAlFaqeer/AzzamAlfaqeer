<?php

require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';
require_once '../../includes/fixed_assets.php';

require_permission('reports');

function fixed_asset_categories_redirect(string $message, array $query = []): void
{
    $_SESSION['success_message'] = $message;
    $url = 'categories.php';
    if ($query) {
        $url .= '?' . http_build_query($query);
    }
    header('Location: ' . $url);
    exit;
}

$page_title = 'فئات الأصول الثابتة';
$tenantId = current_tenant_id();
$success_message = $_SESSION['success_message'] ?? '';
$error_message = '';
unset($_SESSION['success_message']);

$editCategory = null;
$categories = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $action = (string) ($_POST['action'] ?? '');
    $categoryId = (int) ($_POST['id'] ?? 0);

    try {
        if ($action === 'add' || $action === 'edit') {
            $name = sanitize($_POST['name'] ?? '');
            $nameEn = sanitize($_POST['name_en'] ?? '');
            $usefulLifeMonths = max(1, (int) ($_POST['useful_life_months'] ?? 60));
            $depreciationMethod = in_array(($_POST['depreciation_method'] ?? 'straight_line'), ['straight_line', 'declining_balance'], true)
                ? (string) $_POST['depreciation_method']
                : 'straight_line';
            $depreciationRate = $_POST['depreciation_rate'] !== '' && $_POST['depreciation_rate'] !== null
                ? max(0, (float) $_POST['depreciation_rate'])
                : null;
            $accountCode = sanitize($_POST['account_code'] ?? '1500');
            $accumulatedAccountCode = sanitize($_POST['accumulated_depreciation_account_code'] ?? '1200-AD');
            $expenseAccountCode = sanitize($_POST['depreciation_expense_account_code'] ?? '5200');

            if ($name === '') {
                throw new InvalidArgumentException('اسم الفئة مطلوب.');
            }

            if ($depreciationMethod === 'declining_balance' && ($depreciationRate === null || $depreciationRate <= 0)) {
                throw new InvalidArgumentException('نسبة الإهلاك مطلوبة عند اختيار الرصيد المتناقص.');
            }

            if ($action === 'add') {
                $sql = '
                    INSERT INTO fixed_asset_categories
                        (tenant_id, name, name_en, useful_life_months, depreciation_method, depreciation_rate, account_code, accumulated_depreciation_account_code, depreciation_expense_account_code, is_active, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())
                ';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $tenantId,
                    $name,
                    $nameEn ?: null,
                    $usefulLifeMonths,
                    $depreciationMethod,
                    $depreciationRate,
                    $accountCode !== '' ? $accountCode : '1500',
                    $accumulatedAccountCode !== '' ? $accumulatedAccountCode : '1200-AD',
                    $expenseAccountCode !== '' ? $expenseAccountCode : '5200',
                ]);

                fixed_asset_categories_redirect('تمت إضافة فئة الأصل بنجاح.');
            }

            $sql = '
                UPDATE fixed_asset_categories
                SET
                    name = ?,
                    name_en = ?,
                    useful_life_months = ?,
                    depreciation_method = ?,
                    depreciation_rate = ?,
                    account_code = ?,
                    accumulated_depreciation_account_code = ?,
                    depreciation_expense_account_code = ?
                WHERE id = ? AND tenant_id = ?
            ';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $name,
                $nameEn ?: null,
                $usefulLifeMonths,
                $depreciationMethod,
                $depreciationRate,
                $accountCode !== '' ? $accountCode : '1500',
                $accumulatedAccountCode !== '' ? $accumulatedAccountCode : '1200-AD',
                $expenseAccountCode !== '' ? $expenseAccountCode : '5200',
                $categoryId,
                $tenantId,
            ]);

            fixed_asset_categories_redirect('تم تحديث فئة الأصل بنجاح.');
        }

        if ($action === 'delete' && $categoryId > 0) {
            $stmt = $pdo->prepare('UPDATE fixed_asset_categories SET is_active = 0 WHERE id = ? AND tenant_id = ?');
            $stmt->execute([$categoryId, $tenantId]);
            fixed_asset_categories_redirect('تم إخفاء الفئة بنجاح.');
        }
    } catch (Throwable $e) {
        $error_message = $e->getMessage();
    }
}

try {
    if (!empty($_GET['edit'])) {
        $stmt = $pdo->prepare('SELECT * FROM fixed_asset_categories WHERE id = ? AND tenant_id = ? LIMIT 1');
        $stmt->execute([(int) $_GET['edit'], $tenantId]);
        $editCategory = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    $stmt = $pdo->prepare('
        SELECT fac.*,
               (
                   SELECT COUNT(*)
                   FROM fixed_assets fa
                   WHERE fa.category_id = fac.id
                     AND fa.is_active = 1
                     AND fa.tenant_id = fac.tenant_id
               ) AS asset_count
        FROM fixed_asset_categories fac
        WHERE fac.tenant_id = ?
          AND fac.is_active = 1
        ORDER BY fac.name ASC
    ');
    $stmt->execute([$tenantId]);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $error_message = $error_message !== '' ? $error_message : $e->getMessage();
}

$previewAmount = estimate_fixed_asset_monthly_depreciation(
    12000,
    1000,
    (int) ($editCategory['useful_life_months'] ?? 60),
    (string) ($editCategory['depreciation_method'] ?? 'straight_line'),
    isset($editCategory['depreciation_rate']) ? (float) $editCategory['depreciation_rate'] : null
);

include '../../includes/header.php';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="mb-1">فئات الأصول الثابتة</h2>
            <p class="text-muted mb-0">الفئة تحدد العمر الإنتاجي، طريقة الإهلاك، ونوعية الحسابات المحاسبية التي يعتمدها الأصل تلقائيًا.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-secondary" href="index.php"><i class="fas fa-arrow-right"></i> العودة للأصول</a>
        </div>
    </div>

    <?php if ($success_message): ?><div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div><?php endif; ?>
    <?php if ($error_message): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div><?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header"><?php echo $editCategory ? 'تعديل فئة' : 'إضافة فئة جديدة'; ?></div>
                <div class="card-body">
                    <form method="POST">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="action" value="<?php echo $editCategory ? 'edit' : 'add'; ?>">
                        <input type="hidden" name="id" value="<?php echo (int) ($editCategory['id'] ?? 0); ?>">

                        <div class="mb-3">
                            <label class="form-label">اسم الفئة</label>
                            <input type="text" class="form-control" name="name" required value="<?php echo htmlspecialchars($editCategory['name'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">الاسم الإنجليزي</label>
                            <input type="text" class="form-control" name="name_en" value="<?php echo htmlspecialchars($editCategory['name_en'] ?? ''); ?>">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">العمر الإنتاجي</label>
                                <input type="number" min="1" class="form-control" name="useful_life_months" value="<?php echo htmlspecialchars((string) ($editCategory['useful_life_months'] ?? '60')); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">طريقة الإهلاك</label>
                                <select class="form-select" name="depreciation_method">
                                    <option value="straight_line" <?php echo (($editCategory['depreciation_method'] ?? 'straight_line') === 'straight_line') ? 'selected' : ''; ?>>القسط الثابت</option>
                                    <option value="declining_balance" <?php echo (($editCategory['depreciation_method'] ?? '') === 'declining_balance') ? 'selected' : ''; ?>>الرصيد المتناقص</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">نسبة الإهلاك السنوية</label>
                            <input type="number" step="0.01" class="form-control" name="depreciation_rate" value="<?php echo htmlspecialchars((string) ($editCategory['depreciation_rate'] ?? '')); ?>">
                            <div class="form-text">تستخدم عادة مع الرصيد المتناقص. عند القسط الثابت يمكن تركها فارغة.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">حساب الأصل</label>
                            <input type="text" class="form-control" name="account_code" value="<?php echo htmlspecialchars((string) ($editCategory['account_code'] ?? '1500')); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">حساب مجمع الإهلاك</label>
                            <input type="text" class="form-control" name="accumulated_depreciation_account_code" value="<?php echo htmlspecialchars((string) ($editCategory['accumulated_depreciation_account_code'] ?? '1200-AD')); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">حساب مصروف الإهلاك</label>
                            <input type="text" class="form-control" name="depreciation_expense_account_code" value="<?php echo htmlspecialchars((string) ($editCategory['depreciation_expense_account_code'] ?? '5200')); ?>">
                        </div>
                        <div class="alert alert-info">
                            <div class="fw-bold mb-1">مثال توضيحي</div>
                            <div class="small">إذا كانت تكلفة الأصل 12,000 والقيمة التخريدية 1,000 فالقسط الشهري التقديري لهذه الفئة هو <strong><?php echo number_format($previewAmount, 2); ?></strong>.</div>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <button type="submit" class="btn btn-primary"><?php echo $editCategory ? 'حفظ التعديل' : 'إضافة الفئة'; ?></button>
                            <?php if ($editCategory): ?><a href="categories.php" class="btn btn-outline-secondary">إلغاء</a><?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span>الفئات الحالية</span>
                    <span class="badge bg-light text-dark"><?php echo count($categories); ?> فئة</span>
                </div>
                <div class="card-body">
                    <?php if ($categories): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>الفئة</th>
                                        <th>العمر</th>
                                        <th>الطريقة</th>
                                        <th>الحسابات</th>
                                        <th>الأصول</th>
                                        <th>العمليات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($categories as $category): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars((string) $category['name']); ?></strong>
                                                <?php if (!empty($category['name_en'])): ?>
                                                    <div class="text-muted small"><?php echo htmlspecialchars((string) $category['name_en']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo (int) $category['useful_life_months']; ?> شهر</td>
                                            <td>
                                                <?php echo htmlspecialchars(fixed_asset_method_label((string) ($category['depreciation_method'] ?? 'straight_line'))); ?>
                                                <?php if (!empty($category['depreciation_rate'])): ?>
                                                    <div class="text-muted small"><?php echo number_format((float) $category['depreciation_rate'], 2); ?>%</div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="small">الأصل: <?php echo htmlspecialchars((string) ($category['account_code'] ?? '1500')); ?></div>
                                                <div class="small">المجمع: <?php echo htmlspecialchars((string) ($category['accumulated_depreciation_account_code'] ?? '1200-AD')); ?></div>
                                                <div class="small">المصروف: <?php echo htmlspecialchars((string) ($category['depreciation_expense_account_code'] ?? '5200')); ?></div>
                                            </td>
                                            <td><?php echo (int) ($category['asset_count'] ?? 0); ?></td>
                                            <td class="d-flex gap-2 flex-wrap">
                                                <a class="btn btn-sm btn-outline-secondary" href="categories.php?edit=<?php echo (int) $category['id']; ?>">تعديل</a>
                                                <form method="POST" onsubmit="return confirm('هل تريد إخفاء هذه الفئة؟');">
                                                    <?php echo csrf_input(); ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?php echo (int) $category['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">إخفاء</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">لا توجد فئات أصول ثابتة بعد.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>
