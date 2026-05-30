<?php

declare(strict_types=1);

require_once __DIR__ . '/business_logic.php';

function generate_fixed_asset_code(PDO $pdo): string
{
    if (!table_exists($pdo, 'fixed_assets')) {
        return 'FA-0001';
    }

    $tenantId = tenant_runtime_id();
    $sql = 'SELECT asset_code FROM fixed_assets';
    $params = [];
    if (table_has_tenant($pdo, 'fixed_assets')) {
        $sql .= ' WHERE tenant_id = ?';
        $params[] = $tenantId;
        $sql .= " AND asset_code LIKE 'FA-%'";
    } else {
        $sql .= " WHERE asset_code LIKE 'FA-%'";
    }
    $sql .= ' ORDER BY id DESC LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $lastCode = (string) ($stmt->fetchColumn() ?: '');

    if ($lastCode !== '' && preg_match('/FA-(\d+)/', $lastCode, $matches) === 1) {
        return 'FA-' . str_pad((string) ((int) $matches[1] + 1), 4, '0', STR_PAD_LEFT);
    }

    return 'FA-0001';
}

function fixed_asset_method_label(string $method): string
{
    return match (trim($method)) {
        'declining_balance' => 'الرصيد المتناقص',
        default => 'القسط الثابت',
    };
}

function estimate_fixed_asset_monthly_depreciation(
    float $purchaseCost,
    float $salvageValue,
    int $usefulLifeMonths,
    string $method = 'straight_line',
    ?float $depreciationRate = null
): float {
    $purchaseCost = round(max(0, $purchaseCost), 2);
    $salvageValue = round(max(0, $salvageValue), 2);
    $usefulLifeMonths = max(1, $usefulLifeMonths);
    $method = trim($method);

    if ($salvageValue > $purchaseCost) {
        return 0.0;
    }

    if ($method === 'declining_balance') {
        $rate = $depreciationRate !== null ? max(0, $depreciationRate) : ((100 / $usefulLifeMonths) * 2);
        $amount = ($purchaseCost * ($rate / 100)) / 12;
        $maxMonthly = max(0, $purchaseCost - $salvageValue);
        return round(min($amount, $maxMonthly), 2);
    }

    return round(($purchaseCost - $salvageValue) / $usefulLifeMonths, 2);
}

function calculate_monthly_depreciation(PDO $pdo, int $assetId, string $entryMonth): ?array
{
    if (!table_exists($pdo, 'fixed_assets') || !table_exists($pdo, 'depreciation_entries')) {
        return null;
    }

    if (!preg_match('/^\d{4}-\d{2}$/', $entryMonth)) {
        throw new InvalidArgumentException('Invalid depreciation month format.');
    }

    $tenantId = tenant_runtime_id();
    $sql = "
        SELECT
            fa.*,
            fac.name AS category_name,
            fac.depreciation_method AS category_method,
            fac.depreciation_rate AS category_rate,
            fac.useful_life_months AS category_life,
            fac.account_code,
            fac.accumulated_depreciation_account_code,
            fac.depreciation_expense_account_code
        FROM fixed_assets fa
        LEFT JOIN fixed_asset_categories fac ON fa.category_id = fac.id
            AND (fac.tenant_id = fa.tenant_id OR fac.tenant_id = 1)
        WHERE fa.id = ?
    ";
    $params = [$assetId];
    if (table_has_tenant($pdo, 'fixed_assets')) {
        $sql .= ' AND fa.tenant_id = ?';
        $params[] = $tenantId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $asset = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$asset || (int) ($asset['is_active'] ?? 0) !== 1 || (int) ($asset['disposed'] ?? 0) === 1) {
        return null;
    }

    $existingStmt = $pdo->prepare('SELECT COUNT(*) FROM depreciation_entries WHERE asset_id = ? AND entry_month = ?');
    $existingStmt->execute([$assetId, $entryMonth]);
    if ((int) $existingStmt->fetchColumn() > 0) {
        return null;
    }

    $purchaseCost = round((float) ($asset['purchase_cost'] ?? 0), 2);
    $salvageValue = round((float) ($asset['salvage_value'] ?? 0), 2);
    $accumulatedDepreciation = round((float) ($asset['accumulated_depreciation'] ?? 0), 2);
    $usefulLifeMonths = max(1, (int) ($asset['category_life'] ?? $asset['useful_life_months'] ?? 60));
    $method = trim((string) ($asset['category_method'] ?? $asset['depreciation_method'] ?? 'straight_line'));
    $depreciableAmount = max(0, $purchaseCost - $salvageValue - $accumulatedDepreciation);

    if ($depreciableAmount <= 0) {
        return null;
    }

    if ($method === 'declining_balance') {
        $rate = (float) ($asset['depreciation_rate'] ?? $asset['category_rate'] ?? ((100 / $usefulLifeMonths) * 2));
        $netBookValue = $purchaseCost - $accumulatedDepreciation;
        $depreciationAmount = $netBookValue * ($rate / 100) / 12;
        $maxMonthly = max(0, $netBookValue - $salvageValue);
        if ($depreciationAmount > $maxMonthly) {
            $depreciationAmount = $maxMonthly;
        }
    } else {
        $depreciationAmount = ($purchaseCost - $salvageValue) / $usefulLifeMonths;
    }

    $depreciationAmount = round(max(0, min($depreciationAmount, $depreciableAmount)), 2);
    if ($depreciationAmount <= 0) {
        return null;
    }

    $newAccumulatedDepreciation = round($accumulatedDepreciation + $depreciationAmount, 2);
    $newNetBookValue = round(max($salvageValue, $purchaseCost - $newAccumulatedDepreciation), 2);

    return [
        'asset_id' => $assetId,
        'entry_month' => $entryMonth,
        'depreciation_amount' => $depreciationAmount,
        'accumulated_depreciation' => $newAccumulatedDepreciation,
        'net_book_value' => $newNetBookValue,
        'account_code' => (string) ($asset['account_code'] ?? '1500'),
        'accumulated_depreciation_account_code' => (string) ($asset['accumulated_depreciation_account_code'] ?? '1200-AD'),
        'depreciation_expense_account_code' => (string) ($asset['depreciation_expense_account_code'] ?? '5200'),
    ];
}

function post_depreciation_entry(PDO $pdo, array $depreciationData, int $createdBy): ?int
{
    if (!table_exists($pdo, 'fixed_assets') || !table_exists($pdo, 'depreciation_entries')) {
        return null;
    }

    $assetId = (int) ($depreciationData['asset_id'] ?? 0);
    $entryMonth = trim((string) ($depreciationData['entry_month'] ?? ''));
    $depreciationAmount = round((float) ($depreciationData['depreciation_amount'] ?? 0), 2);
    $accumulatedDepreciation = round((float) ($depreciationData['accumulated_depreciation'] ?? 0), 2);
    $netBookValue = round((float) ($depreciationData['net_book_value'] ?? 0), 2);
    $expenseAccountCode = trim((string) ($depreciationData['depreciation_expense_account_code'] ?? '5200'));
    $accumulatedAccountCode = trim((string) ($depreciationData['accumulated_depreciation_account_code'] ?? '1200-AD'));

    if ($assetId <= 0 || $entryMonth === '' || $depreciationAmount <= 0) {
        return null;
    }

    $pdo->beginTransaction();

    try {
        $entryId = create_journal_entry($pdo, [
            'tenant_id' => tenant_runtime_id(),
            'entry_date' => $entryMonth . '-01 12:00:00',
            'reference_type' => 'depreciation',
            'reference_id' => $assetId,
            'description' => 'Depreciation for asset #' . $assetId . ' month ' . $entryMonth,
            'created_by' => $createdBy,
        ], [
            ['account_code' => $expenseAccountCode, 'debit' => $depreciationAmount, 'credit' => 0, 'description' => 'مصروف إهلاك'],
            ['account_code' => $accumulatedAccountCode, 'debit' => 0, 'credit' => $depreciationAmount, 'description' => 'مجمع الإهلاك'],
        ]);

        if ($entryId === null) {
            $pdo->rollBack();
            return null;
        }

        if (table_has_tenant($pdo, 'depreciation_entries')) {
            $stmt = $pdo->prepare("
                INSERT INTO depreciation_entries
                    (tenant_id, asset_id, entry_month, depreciation_amount, accumulated_depreciation, net_book_value, journal_entry_id, is_posted, posted_at, posted_by)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, 1, NOW(), ?)
            ");
            $stmt->execute([
                tenant_runtime_id(),
                $assetId,
                $entryMonth,
                $depreciationAmount,
                $accumulatedDepreciation,
                $netBookValue,
                $entryId,
                $createdBy,
            ]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO depreciation_entries
                    (asset_id, entry_month, depreciation_amount, accumulated_depreciation, net_book_value, journal_entry_id, is_posted, posted_at, posted_by)
                VALUES
                    (?, ?, ?, ?, ?, ?, 1, NOW(), ?)
            ");
            $stmt->execute([
                $assetId,
                $entryMonth,
                $depreciationAmount,
                $accumulatedDepreciation,
                $netBookValue,
                $entryId,
                $createdBy,
            ]);
        }

        $depreciationEntryId = (int) $pdo->lastInsertId();

        $updateStmt = $pdo->prepare("
            UPDATE fixed_assets
            SET accumulated_depreciation = ?, net_book_value = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $updateStmt->execute([
            $accumulatedDepreciation,
            $netBookValue,
            $assetId,
        ]);

        $pdo->commit();
        return $depreciationEntryId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
