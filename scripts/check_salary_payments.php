<?php
require_once dirname(__DIR__) . '/config/database.php';

echo "All employee_salary_payments:\n";
$stmt = $pdo->query("SELECT id, payroll_number, tenant_id, employee_id FROM employee_salary_payments ORDER BY id DESC LIMIT 20");
$count = 0;
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  ID: {$row['id']}, Number: {$row['payroll_number']}, Tenant: {$row['tenant_id']}, Employee: {$row['employee_id']}\n";
    $count++;
}
echo "Total: $count records\n";

echo "\nAll tenants:\n";
$stmt = $pdo->query("SELECT id, name FROM tenants ORDER BY id DESC LIMIT 10");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  Tenant {$row['id']}: {$row['name']}\n";
}