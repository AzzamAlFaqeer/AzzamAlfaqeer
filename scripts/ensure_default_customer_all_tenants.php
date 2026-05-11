<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function table_exists(PDO $pdo, string $tableName): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = current_schema() AND table_name = ?
    ");
    $stmt->execute([$tableName]);
    return (int) $stmt->fetchColumn() > 0;
}

function column_exists(PDO $pdo, string $tableName, string $columnName): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.columns
        WHERE table_schema = current_schema() AND table_name = ? AND column_name = ?
    ");
    $stmt->execute([$tableName, $columnName]);
    return (int) $stmt->fetchColumn() > 0;
}

if (!table_exists($pdo, 'tenants') || !table_exists($pdo, 'customers')) {
    fwrite(STDERR, "Missing required tables (tenants/customers).\n");
    exit(1);
}

if (!column_exists($pdo, 'customers', 'tenant_id')) {
    fwrite(STDERR, "customers.tenant_id column is required.\n");
    exit(1);
}

$tenantStmt = $pdo->query("SELECT id, name FROM tenants ORDER BY id ASC");
$tenants = $tenantStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$checkStmt = $pdo->prepare("
    SELECT id
    FROM customers
    WHERE tenant_id = ?
      AND is_active = 1
      AND (
            name = ?
         OR name = ?
         OR LOWER(name) IN ('default customer', 'cash customer')
      )
    LIMIT 1
");

$insertStmt = $pdo->prepare("
    INSERT INTO customers (tenant_id, name, phone, customer_type, address, notes, total_credit, is_active)
    VALUES (?, ?, '0000000000', 'regular', '', ?, 0, 1)
");

$defaultName = 'عميل افتراضي';
$added = 0;
$already = 0;

$pdo->beginTransaction();
try {
    foreach ($tenants as $tenant) {
        $tenantId = (int) ($tenant['id'] ?? 0);
        if ($tenantId <= 0) {
            continue;
        }

        $checkStmt->execute([
            $tenantId,
            $defaultName,
            'عميل نقدي',
        ]);
        $exists = (int) $checkStmt->fetchColumn() > 0;

        if ($exists) {
            $already++;
            continue;
        }

        $insertStmt->execute([
            $tenantId,
            $defaultName,
            'تم إنشاؤه تلقائيًا كعميل افتراضي للمؤسسة',
        ]);
        $added++;
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

echo "Tenants checked: " . count($tenants) . PHP_EOL;
echo "Default customers added: {$added}" . PHP_EOL;
echo "Already had default customer: {$already}" . PHP_EOL;
