<?php
require_once __DIR__ . '/../config/database.php';

echo "Finding and fixing duplicate accounts...\n";

$stmt = $pdo->query("
    SELECT account_code, COUNT(*) as cnt
    FROM accounts
    GROUP BY account_code
    HAVING COUNT(*) > 1
    ORDER BY account_code
");

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $code = $row['account_code'];
    echo "\nProcessing code: $code ({$row['cnt']} rows)\n";
    
    $stmt2 = $pdo->prepare("SELECT id, account_name FROM accounts WHERE account_code = ? ORDER BY id");
    $stmt2->execute([$code]);
    $accounts = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    
    $validId = null;
    $deleted = 0;
    
    foreach ($accounts as $acc) {
        $name = $acc['account_name'];
        $hasQuestion = strpos($name, '?') !== false;
        
        if ($hasQuestion) {
            echo "  Delete ID {$acc['id']} (corrupted): $name\n";
            $pdo->prepare("DELETE FROM accounts WHERE id = ?")->execute([$acc['id']]);
            $deleted++;
        } elseif ($validId === null) {
            echo "  Keep ID {$acc['id']} (valid): $name\n";
            $validId = $acc['id'];
        } else {
            echo "  Delete ID {$acc['id']} (duplicate): $name\n";
            $pdo->prepare("DELETE FROM accounts WHERE id = ?")->execute([$acc['id']]);
            $deleted++;
        }
    }
    
    echo "  Deleted: $deleted\n";
}

$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM accounts");
echo "\nTotal accounts remaining: " . $stmt->fetchColumn() . "\n";

echo "\nVerifying chart of accounts page...\n";
$pdo->exec("SET client_encoding TO 'UTF8'");
$stmt = $pdo->query("SELECT account_code, account_name FROM accounts WHERE account_name NOT LIKE '%?%' ORDER BY account_code LIMIT 10");
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  {$r['account_code']}: {$r['account_name']}\n";
}