<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/business_logic.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must run in CLI.\n");
    exit(1);
}

$options = getopt('', ['tenant:', 'from::', 'to::', 'limit::', 'rebuild']);
$tenantId = (int) ($options['tenant'] ?? 0);
$fromDate = (string) ($options['from'] ?? '');
$toDate = (string) ($options['to'] ?? '');
$limit = max(1, (int) ($options['limit'] ?? 10000));

if ($tenantId <= 0) {
    fwrite(STDERR, "Usage: php scripts/backfill_invoice_journal_entries.php --tenant=8 [--from=2026-04-01] [--to=2026-04-30] [--limit=1000]\n");
    exit(1);
}

$forceRebuild = array_key_exists('rebuild', $options);

$where = [
    'i.tenant_id = ?',
    'COALESCE(i.is_void, 0) = 0',
];
$params = [$tenantId];

if ($fromDate !== '') {
    $where[] = 'DATE(i.invoice_date) >= ?';
    $params[] = $fromDate;
}
if ($toDate !== '') {
    $where[] = 'DATE(i.invoice_date) <= ?';
    $params[] = $toDate;
}

if (!$forceRebuild) {
    $where[] = "NOT EXISTS (
        SELECT 1
        FROM journal_entries je
        WHERE je.tenant_id = i.tenant_id
          AND je.reference_type = 'invoice'
          AND je.reference_id = i.id
    )";
}

$sql = "
    SELECT i.id, i.invoice_number, i.invoice_date, i.total_amount, i.cash_paid, i.network_paid, i.remaining_credit, i.created_by
    FROM invoices i
    WHERE " . implode(' AND ', $where) . "
    ORDER BY i.id ASC
    LIMIT " . (int) $limit;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

$result = [
    'tenant_id' => $tenantId,
    'rebuild' => $forceRebuild,
    'candidate_invoices' => count($invoices),
    'created_entries' => 0,
    'skipped' => 0,
    'errors' => [],
];

if ($forceRebuild && $invoices !== []) {
    $invoiceIds = array_map(static fn(array $row): int => (int) $row['id'], $invoices);
    $placeholder = implode(',', array_fill(0, count($invoiceIds), '?'));

    $deleteLines = $pdo->prepare("
        DELETE FROM journal_entry_lines
        WHERE tenant_id = ?
          AND journal_entry_id IN (
              SELECT id FROM journal_entries
              WHERE tenant_id = ?
                AND reference_type = 'invoice'
                AND reference_id IN ({$placeholder})
          )
    ");
    $deleteEntries = $pdo->prepare("
        DELETE FROM journal_entries
        WHERE tenant_id = ?
          AND reference_type = 'invoice'
          AND reference_id IN ({$placeholder})
    ");

    $deleteParams = array_merge([$tenantId, $tenantId], $invoiceIds);
    $deleteLines->execute($deleteParams);
    $deleteEntries->execute(array_merge([$tenantId], $invoiceIds));
}

foreach ($invoices as $invoice) {
    $invoiceId = (int) $invoice['id'];
    $invoiceNo = (string) ($invoice['invoice_number'] ?? ('INV#' . $invoiceId));
    $invoiceDate = (string) ($invoice['invoice_date'] ?? date('Y-m-d H:i:s'));
    $createdBy = (int) ($invoice['created_by'] ?? 0);

    $itemsStmt = $pdo->prepare("
        SELECT item_type, COALESCE(SUM(total_price), 0) AS total
        FROM invoice_items
        WHERE tenant_id = ? AND invoice_id = ?
        GROUP BY item_type
    ");
    $itemsStmt->execute([$tenantId, $invoiceId]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    $serviceRevenue = 0.0;
    $productRevenue = 0.0;
    foreach ($items as $item) {
        $type = (string) ($item['item_type'] ?? '');
        $amount = round((float) ($item['total'] ?? 0), 2);
        if ($type === 'service') {
            $serviceRevenue += $amount;
        } elseif ($type === 'product') {
            $productRevenue += $amount;
        }
    }

    $invoiceTotal = round((float) ($invoice['total_amount'] ?? 0), 2);
    $revenueTotal = round($serviceRevenue + $productRevenue, 2);
    if ($revenueTotal === 0.0 && $invoiceTotal > 0) {
        $serviceRevenue = $invoiceTotal;
        $revenueTotal = $invoiceTotal;
    }

    $diff = round($invoiceTotal - $revenueTotal, 2);
    if (abs($diff) >= 0.01) {
        $serviceRevenue = round($serviceRevenue + $diff, 2);
        $revenueTotal = round($serviceRevenue + $productRevenue, 2);
    }

    $cashPaid = round((float) ($invoice['cash_paid'] ?? 0), 2);
    $networkPaid = round((float) ($invoice['network_paid'] ?? 0), 2);
    $remainingCredit = round((float) ($invoice['remaining_credit'] ?? 0), 2);
    $debitTotal = round($cashPaid + $networkPaid + $remainingCredit, 2);

    if ($invoiceTotal <= 0 || abs($debitTotal - $revenueTotal) >= 0.01) {
        $result['skipped']++;
        $result['errors'][] = "Invoice {$invoiceNo}: totals mismatch (debit={$debitTotal}, revenue={$revenueTotal}).";
        continue;
    }

    try {
        $entryId = create_journal_entry($pdo, [
            'tenant_id' => $tenantId,
            'entry_date' => $invoiceDate,
            'reference_type' => 'invoice',
            'reference_id' => $invoiceId,
            'description' => 'Backfill invoice journal ' . $invoiceNo,
            'created_by' => $createdBy > 0 ? $createdBy : null,
        ], [
            ['account_code' => '1000', 'debit' => $cashPaid, 'credit' => 0, 'description' => 'Cash collected'],
            ['account_code' => '1010', 'debit' => $networkPaid, 'credit' => 0, 'description' => 'Network collected'],
            ['account_code' => '1100', 'debit' => $remainingCredit, 'credit' => 0, 'description' => 'Customer receivable'],
            ['account_code' => '4000', 'debit' => 0, 'credit' => $serviceRevenue, 'description' => 'Service revenue'],
            ['account_code' => '4010', 'debit' => 0, 'credit' => $productRevenue, 'description' => 'Product revenue'],
        ]);

        if ($entryId) {
            $result['created_entries']++;
        } else {
            $result['skipped']++;
            $result['errors'][] = "Invoice {$invoiceNo}: create_journal_entry returned null.";
        }
    } catch (Throwable $e) {
        $result['skipped']++;
        $result['errors'][] = "Invoice {$invoiceNo}: " . $e->getMessage();
    }
}

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . PHP_EOL;
