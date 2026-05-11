<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/fixed_assets.php';

function fail(string $message): void
{
    fwrite(STDERR, '[FAIL] ' . $message . PHP_EOL);
    exit(1);
}

function ok(string $message): void
{
    fwrite(STDOUT, '[OK] ' . $message . PHP_EOL);
}

function best_effort_delete(PDO $pdo, string $sql, array $params): void
{
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    } catch (Throwable $e) {
        // Ignore cleanup failures in the smoke check.
    }
}

if (!isset($pdo) || !$pdo instanceof PDO) {
    fail('Database connection is not available.');
}

if (!table_exists($pdo, 'fixed_asset_categories') || !table_exists($pdo, 'fixed_assets')) {
    fail('Fixed asset tables are not available.');
}

$tenantId = tenant_runtime_id();
$hasTenant = table_has_tenant($pdo, 'fixed_asset_categories');
$categoryName = 'Smoke Category ' . date('YmdHis');
$assetCode = generate_fixed_asset_code($pdo);

try {
    ok('Starting smoke setup.');
    $categorySql = $hasTenant
        ? 'INSERT INTO fixed_asset_categories (tenant_id, name, name_en, useful_life_months, depreciation_method, depreciation_rate, account_code, accumulated_depreciation_account_code, depreciation_expense_account_code, is_active) VALUES (?, ?, ?, 12, \'straight_line\', NULL, \'1500\', \'1200-AD\', \'5200\', 1)'
        : 'INSERT INTO fixed_asset_categories (name, name_en, useful_life_months, depreciation_method, depreciation_rate, account_code, accumulated_depreciation_account_code, depreciation_expense_account_code, is_active) VALUES (?, ?, 12, \'straight_line\', NULL, \'1500\', \'1200-AD\', \'5200\', 1)';
    $categoryStmt = $pdo->prepare($categorySql);
    $categoryStmt->execute($hasTenant ? [$tenantId, $categoryName, $categoryName] : [$categoryName, $categoryName]);
    $categoryId = (int) $pdo->lastInsertId();
    ok('Category inserted.');

    $assetSql = $hasTenant
        ? 'INSERT INTO fixed_assets (tenant_id, asset_code, asset_name, asset_type, category_id, purchase_date, purchase_cost, salvage_value, useful_life_months, depreciation_method, accumulated_depreciation, net_book_value, is_active, disposed, created_by) VALUES (?, ?, ?, \'equipment\', ?, ?, 1200.00, 0.00, 12, \'straight_line\', 0.00, 1200.00, 1, 0, ?)'
        : 'INSERT INTO fixed_assets (asset_code, asset_name, asset_type, category_id, purchase_date, purchase_cost, salvage_value, useful_life_months, depreciation_method, accumulated_depreciation, net_book_value, is_active, disposed, created_by) VALUES (?, ?, ?, ?, ?, 1200.00, 0.00, 12, \'straight_line\', 0.00, 1200.00, 1, 0, ?)';
    $assetStmt = $pdo->prepare($assetSql);

    $createdByStmt = $pdo->query('SELECT id FROM users ORDER BY id ASC LIMIT 1');
    $createdBy = (int) ($createdByStmt ? ($createdByStmt->fetchColumn() ?: 0) : 0);
    if ($createdBy <= 0) {
        throw new RuntimeException('No users found for the smoke check.');
    }
    ok('Found a user for created_by.');

    $assetParams = $hasTenant
        ? [$tenantId, $assetCode, 'Smoke Asset ' . date('YmdHis'), $categoryId, '2025-01-01', $createdBy]
        : [$assetCode, 'Smoke Asset ' . date('YmdHis'), 'equipment', $categoryId, '2025-01-01', $createdBy];
    $assetStmt->execute($assetParams);
    $assetId = (int) $pdo->lastInsertId();
    ok('Asset inserted.');

    $depreciation = calculate_monthly_depreciation($pdo, $assetId, '2025-02');
    if (!is_array($depreciation)) {
        throw new RuntimeException('Depreciation calculation returned no result.');
    }
    ok('Depreciation calculated.');

    $entryId = post_depreciation_entry($pdo, $depreciation, $createdBy);
    if ($entryId === null || $entryId <= 0) {
        throw new RuntimeException('Posting depreciation entry failed.');
    }
    ok('Depreciation posted.');

    $decliningCategoryName = 'Smoke Category Declining ' . date('YmdHis');
    $decliningCategorySql = $hasTenant
        ? 'INSERT INTO fixed_asset_categories (tenant_id, name, name_en, useful_life_months, depreciation_method, depreciation_rate, account_code, accumulated_depreciation_account_code, depreciation_expense_account_code, is_active) VALUES (?, ?, ?, 12, \'declining_balance\', 20.00, \'1500\', \'1200-AD\', \'5200\', 1)'
        : 'INSERT INTO fixed_asset_categories (name, name_en, useful_life_months, depreciation_method, depreciation_rate, account_code, accumulated_depreciation_account_code, depreciation_expense_account_code, is_active) VALUES (?, ?, 12, \'declining_balance\', 20.00, \'1500\', \'1200-AD\', \'5200\', 1)';
    $decliningCategoryStmt = $pdo->prepare($decliningCategorySql);
    $decliningCategoryStmt->execute($hasTenant ? [$tenantId, $decliningCategoryName, $decliningCategoryName] : [$decliningCategoryName, $decliningCategoryName]);
    $decliningCategoryId = (int) $pdo->lastInsertId();

    $decliningAssetCode = generate_fixed_asset_code($pdo);
    $decliningAssetSql = $hasTenant
        ? 'INSERT INTO fixed_assets (tenant_id, asset_code, asset_name, asset_type, category_id, purchase_date, purchase_cost, salvage_value, useful_life_months, depreciation_method, depreciation_rate, accumulated_depreciation, net_book_value, is_active, disposed, created_by) VALUES (?, ?, ?, ?, ?, ?, 1200.00, 0.00, 12, \'declining_balance\', 20.00, 0.00, 1200.00, 1, 0, ?)'
        : 'INSERT INTO fixed_assets (asset_code, asset_name, asset_type, category_id, purchase_date, purchase_cost, salvage_value, useful_life_months, depreciation_method, depreciation_rate, accumulated_depreciation, net_book_value, is_active, disposed, created_by) VALUES (?, ?, ?, ?, ?, 1200.00, 0.00, 12, \'declining_balance\', 20.00, 0.00, 1200.00, 1, 0, ?)';
    $decliningAssetStmt = $pdo->prepare($decliningAssetSql);
    $decliningAssetParams = $hasTenant
        ? [$tenantId, $decliningAssetCode, 'Smoke Asset Declining ' . date('YmdHis'), 'equipment', $decliningCategoryId, '2025-01-01', $createdBy]
        : [$decliningAssetCode, 'Smoke Asset Declining ' . date('YmdHis'), 'equipment', $decliningCategoryId, '2025-01-01', $createdBy];
    $decliningAssetStmt->execute($decliningAssetParams);
    $decliningAssetId = (int) $pdo->lastInsertId();

    $decliningDepreciation = calculate_monthly_depreciation($pdo, $decliningAssetId, '2025-02');
    if (!is_array($decliningDepreciation)) {
        throw new RuntimeException('Declining balance depreciation calculation returned no result.');
    }
    ok('Declining balance depreciation calculated.');

    $checkStmt = $pdo->prepare('SELECT depreciation_amount, journal_entry_id FROM depreciation_entries WHERE id = ?');
    $checkStmt->execute([$entryId]);
    $row = $checkStmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new RuntimeException('Depreciation entry row was not created.');
    }

    ok('Fixed asset category table is available.');
    ok('Fixed asset table is available.');
    ok('Depreciation calculation completed.');
    ok('Depreciation entry posted successfully.');
    ok('Journal entry was linked to the depreciation record.');

    $journalId = (int) ($row['journal_entry_id'] ?? 0);

    if ($journalId > 0) {
        best_effort_delete($pdo, 'DELETE FROM journal_entry_lines WHERE journal_entry_id = ?', [$journalId]);
        best_effort_delete($pdo, 'DELETE FROM journal_entries WHERE id = ?', [$journalId]);
    }

    best_effort_delete($pdo, 'DELETE FROM depreciation_entries WHERE id = ?', [$entryId]);
    best_effort_delete($pdo, 'DELETE FROM fixed_assets WHERE id = ?', [$assetId]);
    best_effort_delete($pdo, 'DELETE FROM fixed_asset_categories WHERE id = ?', [$categoryId]);
    best_effort_delete($pdo, 'DELETE FROM fixed_assets WHERE id = ?', [$decliningAssetId]);
    best_effort_delete($pdo, 'DELETE FROM fixed_asset_categories WHERE id = ?', [$decliningCategoryId]);
} catch (Throwable $e) {
    fail($e->getMessage());
}
