<?php
require_once __DIR__ . '/../config/database.php';

echo "Asset-related accounts:\n";
$stmt = $pdo->query("SELECT account_code, account_name, account_type FROM accounts WHERE account_code IN ('1500', '1200-AD', '5200') OR account_name LIKE '%إهلاك%' OR account_name LIKE '%ثابت%' ORDER BY account_code");
while ($row = $stmt->fetch()) {
    echo "  {$row['account_code']}: {$row['account_name']} ({$row['account_type']})\n";
}