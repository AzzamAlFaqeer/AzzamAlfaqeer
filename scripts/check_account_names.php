<?php
require_once __DIR__ . '/../config/database.php';
$stmt = $pdo->query("SELECT account_name, length(account_name) as len FROM accounts WHERE account_name IS NOT NULL LIMIT 10");
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $r['account_name'] . ' [' . $r['len'] . ']' . PHP_EOL;
}