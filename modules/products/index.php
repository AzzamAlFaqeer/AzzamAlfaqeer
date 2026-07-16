<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

require_permission('products');

function ar_text(string $value): string
{
    return json_decode('"' . $value . '"') ?? $value;
}

function products_redirect_with_flash(string $message): void
{
    $_SESSION['success_message'] = $message;
    header('Location: index.php');
    exit;
}

$page_title = ar_text('\u0625\u062f\u0627\u0631\u0629 \u0627\u0644\u0645\u0646\u062a\u062c\u0627\u062a');
$success_message = '';
$error_message = '';
$defaultUnit = ar_text('\u0642\u0637\u0639\u0629');
$tenantId = current_tenant_id();
$canManagePurchases = has_permission('purchases');
$canManageInventoryIssues = has_permission('inventory_issues');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $name = sanitize($_POST['name'] ?? '');
    $nameEn = sanitize($_POST['name_en'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $unit = sanitize($_POST['unit'] ?? $defaultUnit);
    $minStock = (float) ($_POST['min_stock'] ?? 0);
    $avgCost = (float) ($_POST['avg_cost'] ?? 0);
    $sellingPrice = (float) ($_POST['selling_price'] ?? 0);
    $supplierId = !empty($_POST['supplier_id']) ? (int) $_POST['supplier_id'] : null;

    if (in_array($action, ['add', 'edit'], true)) {
        if ($name === '') {
            $error_message = ar_text('\u0627\u0633\u0645 \u0627\u0644\u0645\u0646\u062a\u062c \u0645\u0637\u0644\u0648\u0628.');
        } else {
            try {
                if ($action === 'add') {
                    if ($supplierId && !entity_belongs_to_tenant($pdo, 'suppliers', $supplierId, $tenantId)) { throw new InvalidArgumentException(ar_text('\u0627\u0644\u0645\u0648\u0631\u062f \u0627\u0644\u0645\u062d\u062f\u062f \u0644\u0627 \u064a\u062a\u0628\u0639 \u0627\u0644\u0645\u0624\u0633\u0633\u0629 \u0627\u0644\u062d\u0627\u0644\u064a\u0629.')); }
                    if (table_has_tenant($pdo, 'products')) {
                        $stmt = $pdo->prepare("INSERT INTO products (tenant_id, name, name_en, description, unit, current_stock, consumption_stock, min_stock, avg_cost, selling_price, supplier_id) VALUES (?, ?, ?, ?, ?, 0, 0, ?, ?, ?, ?)");
                        $stmt->execute([$tenantId, $name, $nameEn ?: null, $description ?: null, $unit, $minStock, $avgCost, $sellingPrice, $supplierId]);
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO products (name, name_en, description, unit, current_stock, consumption_stock, min_stock, avg_cost, selling_price, supplier_id) VALUES (?, ?, ?, ?, 0, 0, ?, ?, ?, ?)");
                        $stmt->execute([$name, $nameEn ?: null, $description ?: null, $unit, $minStock, $avgCost, $sellingPrice, $supplierId]);
                    }
                    $newProductId = (int) $pdo->lastInsertId();
                    log_activity($pdo, 'product_add', ar_text('\u0625\u0636\u0627\u0641\u0629 \u0645\u0646\u062a\u062c: ') . $name, [
                        'module' => 'products',
                        'entity_type' => 'product',
                        'entity_id' => $newProductId,
                        'reason' => 'create_product',
                        'before_data' => null,
                        'after_data' => [
                            'product_id' => $newProductId,
                            'name' => $name,
                            'name_en' => $nameEn,
                            'unit' => $unit,
                            'min_stock' => $minStock,
                            'avg_cost' => $avgCost,
                            'selling_price' => $sellingPrice,
                            'supplier_id' => $supplierId,
                        ],
                    ]);
                    products_redirect_with_flash(ar_text('\u062a\u0645\u062a \u0625\u0636\u0627\u0641\u0629 \u0627\u0644\u0645\u0646\u062a\u062c \u0628\u0646\u062c\u0627\u062d.'));
                } else {
                    if ($supplierId && !entity_belongs_to_tenant($pdo, 'suppliers', $supplierId, $tenantId)) { throw new InvalidArgumentException(ar_text('\u0627\u0644\u0645\u0648\u0631\u062f \u0627\u0644\u0645\u062d\u062f\u062f \u0644\u0627 \u064a\u062a\u0628\u0639 \u0627\u0644\u0645\u0624\u0633\u0633\u0629 \u0627\u0644\u062d\u0627\u0644\u064a\u0629.')); }
                    $sql = "UPDATE products SET name = ?, name_en = ?, description = ?, unit = ?, min_stock = ?, avg_cost = ?, selling_price = ?, supplier_id = ? WHERE id = ?";
                    $params = [$name, $nameEn ?: null, $description ?: null, $unit, $minStock, $avgCost, $sellingPrice, $supplierId, $id];
                    if (table_has_tenant($pdo, 'products')) { $sql .= " AND tenant_id = ?"; $params[] = $tenantId; }
                    $beforeSql = "SELECT id, name, name_en, description, unit, current_stock, consumption_stock, min_stock, avg_cost, selling_price, supplier_id, is_active FROM products WHERE id = ?";
                    $beforeParams = [$id];
                    if (table_has_tenant($pdo, 'products')) { $beforeSql .= " AND tenant_id = ?"; $beforeParams[] = $tenantId; }
                    $beforeStmt = $pdo->prepare($beforeSql);
                    $beforeStmt->execute($beforeParams);
                    $beforeProduct = $beforeStmt->fetch() ?: null;
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    log_activity($pdo, 'product_edit', ar_text('\u062a\u0639\u062f\u064a\u0644 \u0645\u0646\u062a\u062c: ') . $name, [
                        'module' => 'products',
                        'entity_type' => 'product',
                        'entity_id' => $id,
                        'reason' => 'update_product',
                        'before_data' => $beforeProduct,
                        'after_data' => [
                            'product_id' => $id,
                            'name' => $name,
                            'name_en' => $nameEn,
                            'unit' => $unit,
                            'min_stock' => $minStock,
                            'avg_cost' => $avgCost,
                            'selling_price' => $sellingPrice,
                            'supplier_id' => $supplierId,
                        ],
                    ]);
                    products_redirect_with_flash(ar_text('\u062a\u0645 \u062a\u0639\u062f\u064a\u0644 \u0627\u0644\u0645\u0646\u062a\u062c \u0628\u0646\u062c\u0627\u062d.'));
                }
            } catch (PDOException $e) {
                $error_message = ar_text('\u062a\u0639\u0630\u0631 \u062d\u0641\u0638 \u0627\u0644\u0645\u0646\u062a\u062c: ') . $e->getMessage();
            }
        }
    }

    if ($action === 'delete' && $id > 0) {
        try {
            $beforeSql = "SELECT id, name, name_en, description, unit, current_stock, consumption_stock, min_stock, avg_cost, selling_price, supplier_id, is_active FROM products WHERE id = ?";
            $beforeParams = [$id];
            if (table_has_tenant($pdo, 'products')) { $beforeSql .= " AND tenant_id = ?"; $beforeParams[] = $tenantId; }
            $beforeStmt = $pdo->prepare($beforeSql);
            $beforeStmt->execute($beforeParams);
            $beforeProduct = $beforeStmt->fetch() ?: null;
            $sql = "UPDATE products SET is_active = 0 WHERE id = ?";
            $params = [$id];
            if (table_has_tenant($pdo, 'products')) { $sql .= " AND tenant_id = ?"; $params[] = $tenantId; }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            log_activity($pdo, 'product_delete', ar_text('\u0625\u062e\u0641\u0627\u0621 \u0645\u0646\u062a\u062c \u0631\u0642\u0645: ') . $id, [
                'module' => 'products',
                'entity_type' => 'product',
                'entity_id' => $id,
                'reason' => 'archive_product',
                'before_data' => $beforeProduct,
                'after_data' => [
                    'product_id' => $id,
                    'is_active' => 0,
                ],
            ]);
            products_redirect_with_flash(ar_text('\u062a\u0645 \u0625\u062e\u0641\u0627\u0621 \u0627\u0644\u0645\u0646\u062a\u062c \u0645\u0646 \u0627\u0644\u0642\u0627\u0626\u0645\u0629.'));
        } catch (PDOException $e) {
            $error_message = ar_text('\u062a\u0639\u0630\u0631 \u062d\u0630\u0641 \u0627\u0644\u0645\u0646\u062a\u062c: ') . $e->getMessage();
        }
    }
}

$search = trim((string) ($_GET['search'] ?? ''));
$editProduct = null;

try {
    if (!empty($_GET['edit'])) {
        $editSql = "SELECT * FROM products WHERE id = ?";
        $editParams = [(int) $_GET['edit']];
        if (table_has_tenant($pdo, 'products')) { $editSql .= " AND tenant_id = ?"; $editParams[] = $tenantId; }
        $stmt = $pdo->prepare($editSql);
        $stmt->execute($editParams);
        $editProduct = $stmt->fetch();
    }

    $where = ['p.is_active = 1'];
    $params = [];
    if (table_has_tenant($pdo, 'products')) { $where[] = 'p.tenant_id = ?'; $params[] = $tenantId; }
    if ($search !== '') {
        $where[] = '(p.name LIKE ? OR p.name_en LIKE ? OR p.description LIKE ?)';
        $searchLike = '%' . $search . '%';
        $params[] = $searchLike;
        $params[] = $searchLike;
        $params[] = $searchLike;
    }

    $whereSql = implode(' AND ', $where);
    $statsSql = "SELECT COUNT(*) AS total_products, COALESCE(SUM(CASE WHEN current_stock <= min_stock THEN 1 ELSE 0 END), 0) AS low_stock_count, COALESCE(SUM(current_stock * avg_cost), 0) AS main_inventory_value, COALESCE(SUM(consumption_stock * avg_cost), 0) AS consumption_inventory_value FROM products WHERE is_active = 1";
    $statsParams = [];
    if (table_has_tenant($pdo, 'products')) { $statsSql .= " AND tenant_id = ?"; $statsParams[] = $tenantId; }
    $statsStmt = $pdo->prepare($statsSql);
    $statsStmt->execute($statsParams);
    $stats = $statsStmt->fetch();
    $suppliersSql = "SELECT id, name FROM suppliers WHERE is_active = 1";
    $suppliersParams = [];
    if (table_has_tenant($pdo, 'suppliers')) { $suppliersSql .= " AND tenant_id = ?"; $suppliersParams[] = $tenantId; }
    $suppliersSql .= " ORDER BY name";
    $suppliersStmt = $pdo->prepare($suppliersSql);
    $suppliersStmt->execute($suppliersParams);
    $suppliers = $suppliersStmt->fetchAll();
    $sql = "SELECT p.*, s.name AS supplier_name FROM products p LEFT JOIN suppliers s ON s.id = p.supplier_id";
    if (table_has_tenant($pdo, 'suppliers') && table_has_tenant($pdo, 'products')) { $sql .= " AND s.tenant_id = p.tenant_id"; }
    $sql .= " WHERE {$whereSql} ORDER BY p.name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = ar_text('\u062a\u0639\u0630\u0631 \u062a\u062d\u0645\u064a\u0644 \u0627\u0644\u0645\u0646\u062a\u062c\u0627\u062a: ') . $e->getMessage();
    $stats = ['total_products' => 0, 'low_stock_count' => 0, 'main_inventory_value' => 0, 'consumption_inventory_value' => 0];
    $suppliers = [];
    $products = [];
}

$units = [ar_text('\u0642\u0637\u0639\u0629'), ar_text('\u0644\u062a\u0631'), ar_text('\u0639\u0644\u0628\u0629'), ar_text('\u0643\u062c\u0645'), ar_text('\u062c\u0627\u0644\u0648\u0646')];

include '../../includes/header.php';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-1"><?= ar_text('\u0627\u0644\u0645\u0646\u062a\u062c\u0627\u062a \u0648\u0627\u0644\u0645\u062e\u0632\u0648\u0646') ?></h2>
            <p class="text-muted mb-0"><?= ar_text('\u0627\u0644\u0634\u0631\u0627\u0621 \u064a\u0636\u064a\u0641 \u0627\u0644\u0643\u0645\u064a\u0627\u062a \u0625\u0644\u0649 \u0627\u0644\u0645\u062e\u0632\u0646 \u0627\u0644\u0631\u0626\u064a\u0633\u064a\u060c \u0648\u0627\u0644\u0635\u0631\u0641 \u0627\u0644\u0645\u062e\u0632\u0646\u064a \u064a\u0646\u0642\u0644\u0647\u0627 \u0625\u0644\u0649 \u0645\u062e\u0632\u0646 \u0627\u0644\u0627\u0633\u062a\u0647\u0644\u0627\u0643.') ?></p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?php if ($canManagePurchases): ?>
            <a href="../purchases/index.php" class="btn btn-outline-primary"><i class="fas fa-cart-plus"></i> <?= ar_text('\u0625\u0636\u0627\u0641\u0629 \u0634\u0631\u0627\u0621') ?></a>
            <?php endif; ?>
            <?php if ($canManageInventoryIssues): ?>
            <a href="issues.php" class="btn btn-primary"><i class="fas fa-right-left"></i> <?= ar_text('\u0627\u0644\u0635\u0631\u0641 \u0627\u0644\u0645\u062e\u0632\u0646\u064a') ?></a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body"><div class="text-muted mb-2"><?= ar_text('\u0639\u062f\u062f \u0627\u0644\u0645\u0646\u062a\u062c\u0627\u062a') ?></div><div class="h3 mb-0"><?= (int) $stats['total_products'] ?></div></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body"><div class="text-muted mb-2"><?= ar_text('\u062a\u0646\u0628\u064a\u0647 \u0627\u0644\u0645\u062e\u0632\u0646 \u0627\u0644\u0631\u0626\u064a\u0633\u064a') ?></div><div class="h3 mb-0 text-warning"><?= (int) $stats['low_stock_count'] ?></div></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body"><div class="text-muted mb-2"><?= ar_text('\u0642\u064a\u0645\u0629 \u0627\u0644\u0645\u062e\u0632\u0646 \u0627\u0644\u0631\u0626\u064a\u0633\u064a') ?></div><div class="h3 mb-0"><?= format_amount((float) $stats['main_inventory_value']) ?></div></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body"><div class="text-muted mb-2"><?= ar_text('\u0642\u064a\u0645\u0629 \u0645\u062e\u0632\u0646 \u0627\u0644\u0627\u0633\u062a\u0647\u0644\u0627\u0643') ?></div><div class="h3 mb-0 text-info"><?= format_amount((float) $stats['consumption_inventory_value']) ?></div></div></div></div>
    </div>

    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="card"><div class="card-header"><?= $editProduct ? ar_text('\u062a\u0639\u062f\u064a\u0644 \u0627\u0644\u0645\u0646\u062a\u062c') : ar_text('\u0625\u0636\u0627\u0641\u0629 \u0645\u0646\u062a\u062c \u062c\u062f\u064a\u062f') ?></div><div class="card-body">
                <form method="POST">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="<?= $editProduct ? 'edit' : 'add' ?>">
                    <input type="hidden" name="id" value="<?= (int) ($editProduct['id'] ?? 0) ?>">
                    <div class="mb-3"><label class="form-label"><?= ar_text('\u0627\u0633\u0645 \u0627\u0644\u0645\u0646\u062a\u062c') ?></label><input type="text" class="form-control" name="name" required value="<?= htmlspecialchars($editProduct['name'] ?? '') ?>"></div>
                    <div class="mb-3"><label class="form-label"><?= ar_text('\u0627\u0644\u0627\u0633\u0645 \u0627\u0644\u0625\u0646\u062c\u0644\u064a\u0632\u064a') ?></label><input type="text" class="form-control" name="name_en" value="<?= htmlspecialchars($editProduct['name_en'] ?? '') ?>"></div>
                    <div class="mb-3"><label class="form-label"><?= ar_text('\u0627\u0644\u0648\u0635\u0641') ?></label><textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea></div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label"><?= ar_text('\u0627\u0644\u0648\u062d\u062f\u0629') ?></label><select class="form-select" name="unit"><?php foreach ($units as $unitOption): ?><option value="<?= htmlspecialchars($unitOption) ?>" <?= (($editProduct['unit'] ?? $defaultUnit) === $unitOption) ? 'selected' : '' ?>><?= htmlspecialchars($unitOption) ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-6 mb-3"><label class="form-label"><?= ar_text('\u062d\u062f \u0627\u0644\u062a\u0646\u0628\u064a\u0647') ?></label><input type="number" class="form-control" name="min_stock" step="0.001" value="<?= htmlspecialchars((string) ($editProduct['min_stock'] ?? '0')) ?>"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label"><?= ar_text('\u0645\u062a\u0648\u0633\u0637 \u0627\u0644\u062a\u0643\u0644\u0641\u0629') ?></label><input type="number" class="form-control" name="avg_cost" step="0.01" value="<?= htmlspecialchars((string) ($editProduct['avg_cost'] ?? '0')) ?>"></div>
                        <div class="col-md-6 mb-3"><label class="form-label"><?= ar_text('\u0633\u0639\u0631 \u0627\u0644\u0628\u064a\u0639') ?></label><input type="number" class="form-control" name="selling_price" step="0.01" value="<?= htmlspecialchars((string) ($editProduct['selling_price'] ?? '0')) ?>"></div>
                    </div>
                    <div class="mb-3"><label class="form-label"><?= ar_text('\u0627\u0644\u0645\u0648\u0631\u062f \u0627\u0644\u0627\u0641\u062a\u0631\u0627\u0636\u064a') ?></label><select class="form-select" name="supplier_id"><option value=""><?= ar_text('\u0628\u062f\u0648\u0646 \u062a\u062d\u062f\u064a\u062f') ?></option><?php foreach ($suppliers as $supplier): ?><option value="<?= (int) $supplier['id'] ?>" <?= ((int) ($editProduct['supplier_id'] ?? 0) === (int) $supplier['id']) ? 'selected' : '' ?>><?= htmlspecialchars($supplier['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="d-flex gap-2"><button type="submit" class="btn btn-primary"><?= $editProduct ? ar_text('\u062d\u0641\u0638 \u0627\u0644\u062a\u0639\u062f\u064a\u0644') : ar_text('\u0625\u0636\u0627\u0641\u0629 \u0627\u0644\u0645\u0646\u062a\u062c') ?></button><?php if ($editProduct): ?><a href="index.php" class="btn btn-outline-secondary"><?= ar_text('\u0625\u0644\u063a\u0627\u0621') ?></a><?php endif; ?></div>
                </form>
            </div></div>
        </div>
        <div class="col-lg-8 mb-4">
            <div class="card"><div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2"><span><?= ar_text('\u0642\u0627\u0626\u0645\u0629 \u0627\u0644\u0645\u0646\u062a\u062c\u0627\u062a') ?></span><?php if ($canManageInventoryIssues): ?><a href="issues.php" class="btn btn-sm btn-outline-primary"><?= ar_text('\u0623\u0648\u0627\u0645\u0631 \u0627\u0644\u0635\u0631\u0641 \u0627\u0644\u0645\u062e\u0632\u0646\u064a') ?></a><?php endif; ?></div><div class="card-body">
                <form method="GET" class="row g-3 mb-3"><div class="col-md-9"><input type="text" class="form-control" name="search" placeholder="<?= ar_text('\u0627\u0628\u062d\u062b \u0628\u0627\u0633\u0645 \u0627\u0644\u0645\u0646\u062a\u062c \u0623\u0648 \u0627\u0644\u0648\u0635\u0641') ?>" value="<?= htmlspecialchars($search) ?>"></div><div class="col-md-3"><button type="submit" class="btn btn-outline-primary w-100"><?= ar_text('\u0628\u062d\u062b') ?></button></div></form>
                <?php if ($products): ?><div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th><?= ar_text('\u0627\u0644\u0645\u0646\u062a\u062c') ?></th><th><?= ar_text('\u0627\u0644\u0648\u062d\u062f\u0629') ?></th><th><?= ar_text('\u0627\u0644\u0645\u062e\u0632\u0646 \u0627\u0644\u0631\u0626\u064a\u0633\u064a') ?></th><th><?= ar_text('\u0645\u062e\u0632\u0646 \u0627\u0644\u0627\u0633\u062a\u0647\u0644\u0627\u0643') ?></th><th><?= ar_text('\u0645\u062a\u0648\u0633\u0637 \u0627\u0644\u062a\u0643\u0644\u0641\u0629') ?></th><th><?= ar_text('\u0627\u0644\u0645\u0648\u0631\u062f') ?></th><th><?= ar_text('\u0627\u0644\u062d\u0627\u0644\u0629') ?></th><th><?= ar_text('\u0627\u0644\u0639\u0645\u0644\u064a\u0627\u062a') ?></th></tr></thead><tbody><?php foreach ($products as $product): ?><tr><td><strong><?= htmlspecialchars($product['name']) ?></strong><?php if (!empty($product['description'])): ?><div class="text-muted small"><?= htmlspecialchars($product['description']) ?></div><?php endif; ?></td><td><?= htmlspecialchars($product['unit']) ?></td><td class="<?= (float) $product['current_stock'] <= (float) $product['min_stock'] ? 'text-danger fw-bold' : 'text-success fw-bold' ?>"><?= number_format((float) $product['current_stock'], 3) ?></td><td class="text-info fw-bold"><?= number_format((float) ($product['consumption_stock'] ?? 0), 3) ?></td><td><?= format_amount((float) $product['avg_cost']) ?></td><td><?= htmlspecialchars($product['supplier_name'] ?: '-') ?></td><td><?php if ((float) $product['current_stock'] <= 0): ?><span class="badge bg-danger"><?= ar_text('\u0646\u0627\u0641\u062f \u0645\u0646 \u0627\u0644\u0631\u0626\u064a\u0633\u064a') ?></span><?php elseif ((float) $product['current_stock'] <= (float) $product['min_stock']): ?><span class="badge bg-warning text-dark"><?= ar_text('\u062a\u0646\u0628\u064a\u0647 \u0634\u0631\u0627\u0621') ?></span><?php else: ?><span class="badge bg-success"><?= ar_text('\u0645\u062a\u0648\u0641\u0631') ?></span><?php endif; ?></td><td class="d-flex gap-2 flex-wrap"><a class="btn btn-sm btn-outline-primary" href="index.php?edit=<?= (int) $product['id'] ?>"><?= ar_text('\u062a\u0639\u062f\u064a\u0644') ?></a><?php if ($canManageInventoryIssues): ?><a class="btn btn-sm btn-outline-info" href="issues.php?product_id=<?= (int) $product['id'] ?>"><?= ar_text('\u062d\u0631\u0643\u0629 \u0627\u0644\u0635\u0631\u0641') ?></a><?php endif; ?><form method="POST" onsubmit="return confirm('<?= ar_text('\u0647\u0644 \u062a\u0631\u064a\u062f \u0625\u062e\u0641\u0627\u0621 \u0647\u0630\u0627 \u0627\u0644\u0645\u0646\u062a\u062c\u061f') ?>');"><?= csrf_input() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $product['id'] ?>"><button type="submit" class="btn btn-sm btn-outline-danger"><?= ar_text('\u0625\u062e\u0641\u0627\u0621') ?></button></form></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="text-center text-muted py-4"><?= ar_text('\u0644\u0627 \u062a\u0648\u062c\u062f \u0645\u0646\u062a\u062c\u0627\u062a \u0645\u0637\u0627\u0628\u0642\u0629 \u0644\u0644\u0628\u062d\u062b.') ?></div><?php endif; ?>
            </div></div>
        </div>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>
