<?php
require_once dirname(__DIR__) . '/config/database.php';


$sql = file_get_contents(dirname(__DIR__) . '/migrations/008_super_admin_system.sql');

try {
    $pdo->exec($sql);
    echo "Migration completed successfully.\n";
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM super_admins");
    echo "Super Admins count: " . $stmt->fetchColumn() . "\n";
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM platform_tenants");
    echo "Platform Tenants count: " . $stmt->fetchColumn() . "\n";
} catch (Throwable $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}