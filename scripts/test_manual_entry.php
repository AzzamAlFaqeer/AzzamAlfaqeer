<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/business_logic.php';

echo "Testing manual journal entry...\n";

$tenantId = 1;
$userId = 1;

// Get first account
$stmt = $pdo->query("SELECT id, account_code FROM accounts WHERE is_active = 1 LIMIT 2");
$accounts = $stmt->fetchAll();

if (count($accounts) < 2) {
    echo "ERROR: Not enough accounts\n";
    exit(1);
}

$lines = [
    ['account_code' => $accounts[0]['account_code'], 'debit' => 100, 'credit' => 0, 'description' => 'Test debit'],
    ['account_code' => $accounts[1]['account_code'], 'debit' => 0, 'credit' => 100, 'description' => 'Test credit'],
];

$entryId = create_journal_entry($pdo, [
    'tenant_id' => $tenantId,
    'entry_date' => date('Y-m-d H:i:s'),
    'description' => 'Test manual entry',
    'reference_type' => 'manual',
    'created_by' => $userId,
], $lines);

if ($entryId) {
    echo "SUCCESS: Created journal entry ID $entryId\n";
    
    // Verify
    $stmt = $pdo->prepare("SELECT * FROM journal_entries WHERE id = ?");
    $stmt->execute([$entryId]);
    $entry = $stmt->fetch();
    echo "   Reference type: " . $entry['reference_type'] . "\n";
    echo "   Total debit: " . $entry['total_debit'] . "\n";
    echo "   Total credit: " . $entry['total_credit'] . "\n";
} else {
    echo "ERROR: Failed to create entry\n";
}
echo "Done!\n";