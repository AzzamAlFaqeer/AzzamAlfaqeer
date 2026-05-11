<?php
require_once __DIR__ . '/../config/database.php';
echo "Cleaning up test entry...\n";
$pdo->exec("DELETE FROM journal_entry_lines WHERE journal_entry_id = 14");
$pdo->exec("DELETE FROM journal_entries WHERE id = 14");
echo "Done!\n";