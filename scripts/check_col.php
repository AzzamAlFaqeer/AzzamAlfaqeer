<?php
require_once __DIR__ . '/../config/database.php';
$stmt = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_name = 'journal_entries' AND column_name = 'reversal_of_entry_id'");
$result = $stmt->fetch();
echo $result ? "exists" : "NA";
echo "\n";