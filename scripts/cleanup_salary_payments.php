<?php
require_once dirname(__DIR__) . '/config/database.php';

$stmt = $pdo->query("SELECT COUNT(*) FROM employee_salary_payments WHERE tenant_id = 8");
echo "employee_salary_payments for tenant 8: " . $stmt->fetchColumn() . PHP_EOL;

$stmt = $pdo->query("SELECT payroll_number, tenant_id FROM employee_salary_payments WHERE tenant_id = 8 ORDER BY id DESC LIMIT 5");
echo "Recent salary payments:\n";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  - " . $row['payroll_number'] . " (tenant: " . $row['tenant_id'] . ")\n";
}

$pdo->exec("DELETE FROM employee_salary_payments WHERE tenant_id = 8");
echo "Deleted all employee_salary_payments for tenant 8\n";

$stmt = $pdo->query("SELECT COUNT(*) FROM employee_salary_payments WHERE tenant_id = 8");
echo "Remaining: " . $stmt->fetchColumn() . PHP_EOL;