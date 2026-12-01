<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Repairs broken account names (e.g. "????") for system chart-of-accounts codes.
 *
 * Usage:
 *   php scripts/fix_account_names_encoding.php           # dry run
 *   php scripts/fix_account_names_encoding.php --apply   # apply updates
 */

$apply = in_array('--apply', $argv ?? [], true);

$canonicalNames = [
    '1000' => 'الصندوق',
    '1010' => 'البنك / الشبكة',
    '1100' => 'ذمم العملاء',
    '1200' => 'المخزون',
    '1200-AD' => 'مجمع الإهلاك',
    '1300' => 'سلف الموظفين',
    '1500' => 'الأصول الثابتة',
    '2100' => 'ذمم الموردين',
    '2200' => 'مستحقات الرواتب',
    '3000' => 'حقوق الملكية',
    '4000' => 'إيرادات الخدمات',
    '4010' => 'إيرادات المنتجات',
    '5000' => 'تكلفة المواد المستهلكة',
    '5100' => 'مصروفات الرواتب',
    '5200' => 'مصروفات تشغيلية',
];

$legacyNames = [
    'Fixed Assets',
    'Accumulated Depreciation',
    'الأرباح المبقاة',
];

// Build a list of candidates that look corrupted or legacy placeholders.
$codes = array_keys($canonicalNames);
$codePlaceholders = implode(', ', array_fill(0, count($codes), '?'));
$legacyPlaceholders = implode(', ', array_fill(0, count($legacyNames), '?'));

$selectSql = "
    SELECT id, tenant_id, account_code, account_name
    FROM accounts
    WHERE account_code IN ($codePlaceholders)
      AND (
            account_name LIKE '%?%'
         OR account_name IN ($legacyPlaceholders)
      )
    ORDER BY tenant_id, account_code
";
$selectStmt = $pdo->prepare($selectSql);
$selectStmt->execute(array_merge($codes, $legacyNames));
$candidates = $selectStmt->fetchAll(PDO::FETCH_ASSOC);

if (!$candidates) {
    echo "No broken/legacy account names found." . PHP_EOL;
    exit(0);
}

echo "Found " . count($candidates) . " candidate rows." . PHP_EOL;
foreach ($candidates as $row) {
    $newName = $canonicalNames[$row['account_code']] ?? null;
    if (!$newName) {
        continue;
    }
    echo sprintf(
        "tenant=%s code=%s old=%s new=%s",
        (string) $row['tenant_id'],
        (string) $row['account_code'],
        (string) $row['account_name'],
        $newName
    ) . PHP_EOL;
}

if (!$apply) {
    echo PHP_EOL . "Dry run only. Re-run with --apply to persist changes." . PHP_EOL;
    exit(0);
}

$pdo->beginTransaction();
try {
    $updateStmt = $pdo->prepare("UPDATE accounts SET account_name = ? WHERE id = ?");
    $updated = 0;
    foreach ($candidates as $row) {
        $newName = $canonicalNames[$row['account_code']] ?? null;
        if (!$newName) {
            continue;
        }
        if ((string) $row['account_name'] === $newName) {
            continue;
        }
        $updateStmt->execute([$newName, (int) $row['id']]);
        $updated += $updateStmt->rowCount();
    }
    $pdo->commit();
    echo PHP_EOL . "Applied successfully. Updated rows: {$updated}" . PHP_EOL;
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, "Failed to apply updates: " . $e->getMessage() . PHP_EOL);
    exit(1);
}

