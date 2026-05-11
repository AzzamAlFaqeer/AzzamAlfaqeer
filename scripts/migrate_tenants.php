<?php
require_once dirname(__DIR__) . '/config/database.php';

echo "Migrating existing tenants to platform_tenants...\n";

$stmt = $pdo->query("SELECT id, name, slug, status, created_at FROM tenants");
$tenants = $stmt->fetchAll();

foreach ($tenants as $tenant) {
    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM platform_tenants WHERE id = ?");
    $checkStmt->execute([$tenant['id']]);
    
    if ((int) $checkStmt->fetchColumn() === 0) {
        $insertStmt = $pdo->prepare("
            INSERT INTO platform_tenants (id, name, slug, status, package, subscription_start, subscription_end, created_at, updated_at)
            VALUES (?, ?, ?, ?, 'basic', CURRENT_DATE, CURRENT_DATE + INTERVAL '1 year', ?, ?)
        ");
        $insertStmt->execute([
            $tenant['id'],
            $tenant['name'],
            $tenant['slug'],
            $tenant['status'],
            $tenant['created_at'],
            $tenant['created_at']
        ]);
        echo "Migrated tenant: {$tenant['name']} (ID: {$tenant['id']})\n";
    } else {
        echo "Tenant already exists: {$tenant['name']}\n";
    }
}

$countStmt = $pdo->query("SELECT COUNT(*) FROM platform_tenants");
echo "\nTotal tenants in platform_tenants: " . $countStmt->fetchColumn() . "\n";