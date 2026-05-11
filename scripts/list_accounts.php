<?php
require_once __DIR__ . '/../config/database.php';
$stmt = $pdo->query("SELECT id, account_code, account_name, account_type FROM accounts ORDER BY account_code LIMIT 20");
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
    printf("%s | %s | %s | %s\n", $r['account_code'], $r['account_name'], $r['account_type'], bin2hex($r['account_name']));
}