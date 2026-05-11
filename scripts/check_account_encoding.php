<?php
require_once __DIR__ . '/../config/database.php';
echo "Checking accounts table encoding...\n";
$stmt = $pdo->query("SHOW client_encoding");
echo "Client encoding: " . $stmt->fetchColumn() . "\n";

$stmt = $pdo->query("
    SELECT column_name, data_type, character_set_name 
    FROM information_schema.columns 
    WHERE table_name = 'accounts' AND character_set_name IS NOT NULL
");
echo "\nColumns with charset:\n";
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
    print_r($r);
}

$stmt = $pdo->query("SELECT id, account_name FROM accounts WHERE account_name ILIKE '%كاش%' OR account_name ILIKE '%نقد%' LIMIT 5");
echo "\nTrying to find cash accounts:\n";
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $r['id'] . ': ' . $r['account_name'] . "\n";
}