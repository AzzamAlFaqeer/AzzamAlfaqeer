<?php
require_once __DIR__ . '/../config/database.php';

echo "=== Checking New Features ===\n\n";

echo "1. Checking table: accounting_periods\n";
$stmt = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_name = 'accounting_periods'");
echo $stmt->fetchColumn() ? "   EXISTS\n" : "   MISSING\n";

echo "2. Checking column: journal_entries.period_id\n";
$stmt = $pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_name = 'journal_entries' AND column_name = 'period_id'");
echo $stmt->fetchColumn() ? "   EXISTS\n" : "   MISSING\n";

echo "3. Checking column: journal_entries.reversal_of_entry_id\n";
$stmt = $pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_name = 'journal_entries' AND column_name = 'reversal_of_entry_id'");
echo $stmt->fetchColumn() ? "   EXISTS\n" : "   MISSING\n";

echo "4. Checking sample accounts\n";
$stmt = $pdo->query("SELECT COUNT(*) FROM accounts WHERE is_active = 1");
echo "   Active accounts: " . $stmt->fetchColumn() . "\n";

echo "5. Checking invoices for AR test\n";
$stmt = $pdo->query("SELECT COUNT(*) FROM invoices WHERE status != 'paid' AND remaining_credit > 0");
echo "   Unpaid invoices: " . $stmt->fetchColumn() . "\n";

echo "6. Checking purchases for AP test\n";
$stmt = $pdo->query("SELECT COUNT(*) FROM purchases WHERE remaining_amount > 0");
echo "   Unpaid purchases: " . $stmt->fetchColumn() . "\n";

echo "\n=== Done ===\n";