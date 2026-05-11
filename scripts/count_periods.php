<?php
require_once __DIR__ . '/../config/database.php';
$count = $pdo->query("SELECT COUNT(*) FROM accounting_periods")->fetchColumn();
echo "Periods count: $count\n";