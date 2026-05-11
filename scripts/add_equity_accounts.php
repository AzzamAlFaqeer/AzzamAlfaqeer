<?php
require_once __DIR__ . '/../config/database.php';

$stmt = $pdo->prepare("
    INSERT INTO accounts (tenant_id, account_code, account_name, account_type, is_system)
    SELECT 1, '3000', 'الأرباح المبقاة', 'equity', 1
    WHERE NOT EXISTS (SELECT 1 FROM accounts WHERE account_code = '3000' AND tenant_id = 1)
");
$stmt->execute();

$stmt = $pdo->query("SELECT account_code, account_name, account_type FROM accounts WHERE account_code = '3000'");
echo "Account 3000 status:\n";
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
echo "\nDone - Retained Earnings account added.\n";