<?php
require_once __DIR__ . '/../config/database.php';
$stmt = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_name = 'accounting_periods'");
$result = $stmt->fetch();
echo $result ? "exists" : "NA";
echo "\n";