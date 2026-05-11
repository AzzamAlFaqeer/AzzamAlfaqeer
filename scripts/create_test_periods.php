<?php
require_once __DIR__ . '/../config/database.php';

$tenantId = 1;
$year = date('Y');

echo "Creating periods for $year...\n";

for ($m = 1; $m <= 12; $m++) {
    $startDate = sprintf('%04d-%02d-01', $year, $m);
    $endDate = date('Y-m-t', strtotime($startDate));
    $periodName = date('F', strtotime($startDate)) . ' ' . $year;
    
    $stmt = $pdo->prepare("
        INSERT INTO accounting_periods (tenant_id, fiscal_year, period_name, period_type, period_value, start_date, end_date, status)
        VALUES (?, ?, ?, 'monthly', ?, ?, ?, 'open')
        ON CONFLICT (tenant_id, fiscal_year, period_type, period_value) DO NOTHING
    ");
    $stmt->execute([$tenantId, $year, $periodName, $m, $startDate, $endDate]);
    echo "Created: $periodName\n";
}

echo "Done!\n";