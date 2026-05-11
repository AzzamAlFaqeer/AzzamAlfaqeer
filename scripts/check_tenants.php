<?php
require_once __DIR__ . '/../config/database.php';
$stmt = $pdo->query("SELECT id, name, slug FROM tenants ORDER BY id");
$tenants = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Current Tenants:\n";
print_r($tenants);

$stmt = $pdo->query("SELECT id, username, role FROM users WHERE tenant_id = 1");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "\nUsers in tenant 1:\n";
print_r($users);