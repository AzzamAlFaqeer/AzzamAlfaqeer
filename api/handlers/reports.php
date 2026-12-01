<?php
/**
 * Report endpoints, all read-only and computed from the journal so they always agree
 * with the books: chart of accounts, trial balance, balance sheet, P&L, journal, ledger,
 * daily summary, cash flow and customer credit.
 */

function api_report_account_balance(string $type, float $debit, float $credit): float
{
    // Assets and expenses are debit-normal; liabilities, equity and revenue are credit-normal.
    return in_array($type, ['asset', 'expense'], true) ? round($debit - $credit, 2) : round($credit - $debit, 2);
}

function api_report(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('reports');
    if ($method !== 'GET') {
        throw new ApiHttpException(405, 'Method not allowed');
    }

    $type = (string) ($query['type'] ?? '');
    $from = api_date($query, 'date_from', date('Y-m-01'));
    $to = api_date($query, 'date_to', date('Y-m-d'));
    if ($from > $to) {
        throw new ApiHttpException(422, 'تاريخ البداية بعد تاريخ النهاية.');
    }

    switch ($type) {
        case 'chart_of_accounts':
        case 'ledger_accounts':
            $stmt = $pdo->prepare('SELECT id, account_code, account_name, account_type FROM accounts WHERE tenant_id = ? AND COALESCE(is_active, 1) = 1 ORDER BY account_code');
            $stmt->execute([$tenantId]);
            return api_ok($stmt->fetchAll(PDO::FETCH_ASSOC));

        case 'trial_balance':
            return api_ok(api_report_trial_balance($pdo, $tenantId, $to));

        case 'balance_sheet':
            return api_ok(api_report_balance_sheet($pdo, $tenantId, $to));

        case 'pnl':
            return api_ok(api_report_pnl($pdo, $tenantId, $from, $to));

        case 'journal':
            return api_report_journal($pdo, $tenantId, $from, $to, $query);

        case 'ledger':
            return api_ok(api_report_ledger($pdo, $tenantId, (int) ($query['account_id'] ?? 0), $from, $to));

        case 'daily':
            return api_ok(api_report_daily($pdo, $tenantId, $from, $to));

        case 'cash_flow':
            return api_ok(api_report_cash_flow($pdo, $tenantId, $from, $to));

        case 'customer_credit':
            return api_ok(api_report_customer_credit($pdo, $tenantId));
    }

    throw new ApiHttpException(400, 'نوع التقرير غير صالح: ' . $type);
}

/** Per-account debit/credit totals up to and including $to (all time when $from is null). */
function api_report_account_totals(PDO $pdo, int $tenantId, ?string $from, string $to): array
{
    $sql = 'SELECT a.id, a.account_code, a.account_name, a.account_type, COALESCE(SUM(jel.debit), 0) AS debit, COALESCE(SUM(jel.credit), 0) AS credit FROM accounts a LEFT JOIN journal_entry_lines jel ON jel.account_id = a.id AND jel.tenant_id = a.tenant_id LEFT JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.tenant_id = a.tenant_id WHERE a.tenant_id = ? AND (je.id IS NULL OR (je.entry_date::date <= ?';
    $params = [$tenantId, $to];
    if ($from !== null) {
        $sql .= ' AND je.entry_date::date >= ?';
        $params[] = $from;
    }
    $sql .= ')) GROUP BY a.id, a.account_code, a.account_name, a.account_type ORDER BY a.account_code';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function api_report_trial_balance(PDO $pdo, int $tenantId, string $to): array
{
    $rows = [];
    $totalDebit = 0.0;
    $totalCredit = 0.0;
    foreach (api_report_account_totals($pdo, $tenantId, null, $to) as $row) {
        $debit = (float) $row['debit'];
        $credit = (float) $row['credit'];
        if ($debit == 0.0 && $credit == 0.0) {
            continue;
        }
        $net = round($debit - $credit, 2);
        $rows[] = [
            'account_code' => $row['account_code'],
            'account_name' => $row['account_name'],
            'account_type' => $row['account_type'],
            'debit' => round($debit, 2),
            'credit' => round($credit, 2),
            'balance_debit' => $net > 0 ? $net : 0.0,
            'balance_credit' => $net < 0 ? -$net : 0.0,
        ];
        $totalDebit += $debit;
        $totalCredit += $credit;
    }
    $totalDebit = round($totalDebit, 2);
    $totalCredit = round($totalCredit, 2);
    return ['rows' => $rows, 'total_debit' => $totalDebit, 'total_credit' => $totalCredit, 'balanced' => $totalDebit === $totalCredit];
}

function api_report_balance_sheet(PDO $pdo, int $tenantId, string $to): array
{
    $sections = ['asset' => [], 'liability' => [], 'equity' => []];
    $totals = ['asset' => 0.0, 'liability' => 0.0, 'equity' => 0.0, 'revenue' => 0.0, 'expense' => 0.0];
    foreach (api_report_account_totals($pdo, $tenantId, null, $to) as $row) {
        $type = (string) $row['account_type'];
        $balance = api_report_account_balance($type, (float) $row['debit'], (float) $row['credit']);
        if (isset($totals[$type])) {
            $totals[$type] += $balance;
        }
        if (isset($sections[$type]) && $balance != 0.0) {
            $sections[$type][] = ['account_code' => $row['account_code'], 'account_name' => $row['account_name'], 'balance' => $balance];
        }
    }
    // Revenue less expenses not yet closed to equity is shown as current earnings.
    $currentEarnings = round($totals['revenue'] - $totals['expense'], 2);
    $assets = round($totals['asset'], 2);
    $liabilities = round($totals['liability'], 2);
    $equity = round($totals['equity'] + $currentEarnings, 2);

    return [
        'as_of' => $to,
        'assets' => $sections['asset'],
        'liabilities' => $sections['liability'],
        'equity' => $sections['equity'],
        'current_earnings' => $currentEarnings,
        'total_assets' => $assets,
        'total_liabilities' => $liabilities,
        'total_equity' => $equity,
        'balanced' => round($assets - $liabilities - $equity, 2) === 0.0,
    ];
}

function api_report_pnl(PDO $pdo, int $tenantId, string $from, string $to): array
{
    $byCode = [];
    foreach (api_report_account_totals($pdo, $tenantId, $from, $to) as $row) {
        $byCode[$row['account_code']] = api_report_account_balance((string) $row['account_type'], (float) $row['debit'], (float) $row['credit']);
    }
    $serviceRevenue = $byCode['4000'] ?? 0.0;
    $productRevenue = $byCode['4010'] ?? 0.0;
    $materialCost = $byCode['5000'] ?? 0.0;
    $payrollCost = $byCode['5100'] ?? 0.0;
    $operating = $byCode['5200'] ?? 0.0;
    $revenue = round($serviceRevenue + $productRevenue, 2);
    $expenses = round($materialCost + $payrollCost + $operating, 2);

    return [
        'date_from' => $from,
        'date_to' => $to,
        'service_revenue' => $serviceRevenue,
        'product_revenue' => $productRevenue,
        'total_revenue' => $revenue,
        'material_cost' => $materialCost,
        'payroll_cost' => $payrollCost,
        'operating_expenses' => $operating,
        'total_expenses' => $expenses,
        'net_profit' => round($revenue - $expenses, 2),
    ];
}

function api_report_journal(PDO $pdo, int $tenantId, string $from, string $to, array $query): array
{
    $where = 'je.tenant_id = ? AND je.entry_date::date BETWEEN ? AND ?';
    $params = [$tenantId, $from, $to];

    $count = $pdo->prepare("SELECT COUNT(*) FROM journal_entries je WHERE {$where}");
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    [$page, $perPage, $offset] = api_page($query, 25);
    $stmt = $pdo->prepare("SELECT je.id, je.entry_date, je.reference_type, je.reference_id, je.description, je.total_debit, je.total_credit, je.reversal_of_entry_id FROM journal_entries je WHERE {$where} ORDER BY je.entry_date DESC, je.id DESC LIMIT {$perPage} OFFSET {$offset}");
    $stmt->execute($params);
    $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($entries) {
        $ids = array_map(static fn ($e) => (int) $e['id'], $entries);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $lines = $pdo->prepare("SELECT jel.journal_entry_id, a.account_code, a.account_name, jel.debit, jel.credit, jel.line_description FROM journal_entry_lines jel JOIN accounts a ON a.id = jel.account_id WHERE jel.tenant_id = ? AND jel.journal_entry_id IN ({$placeholders}) ORDER BY jel.id");
        $lines->execute(array_merge([$tenantId], $ids));
        $grouped = [];
        foreach ($lines->fetchAll(PDO::FETCH_ASSOC) as $line) {
            $grouped[(int) $line['journal_entry_id']][] = $line;
        }
        foreach ($entries as &$entry) {
            $entry['lines'] = $grouped[(int) $entry['id']] ?? [];
        }
        unset($entry);
    }

    return api_ok($entries, ['total' => $total, 'page' => $page, 'perPage' => $perPage]);
}

function api_report_ledger(PDO $pdo, int $tenantId, int $accountId, string $from, string $to): array
{
    $acc = $pdo->prepare('SELECT id, account_code, account_name, account_type FROM accounts WHERE id = ? AND tenant_id = ?');
    $acc->execute([$accountId, $tenantId]);
    $account = $acc->fetch(PDO::FETCH_ASSOC);
    if (!$account) {
        throw new ApiHttpException(404, 'الحساب غير موجود.');
    }

    $open = $pdo->prepare('SELECT COALESCE(SUM(jel.debit), 0) AS d, COALESCE(SUM(jel.credit), 0) AS c FROM journal_entry_lines jel JOIN journal_entries je ON je.id = jel.journal_entry_id WHERE jel.tenant_id = ? AND jel.account_id = ? AND je.entry_date::date < ?');
    $open->execute([$tenantId, $accountId, $from]);
    $o = $open->fetch(PDO::FETCH_ASSOC);
    $running = api_report_account_balance((string) $account['account_type'], (float) $o['d'], (float) $o['c']);
    $opening = $running;

    $stmt = $pdo->prepare('SELECT je.id AS entry_id, je.entry_date, je.description, jel.debit, jel.credit FROM journal_entry_lines jel JOIN journal_entries je ON je.id = jel.journal_entry_id WHERE jel.tenant_id = ? AND jel.account_id = ? AND je.entry_date::date BETWEEN ? AND ? ORDER BY je.entry_date, je.id, jel.id');
    $stmt->execute([$tenantId, $accountId, $from, $to]);
    $lines = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $line) {
        $running = round($running + api_report_account_balance((string) $account['account_type'], (float) $line['debit'], (float) $line['credit']), 2);
        $line['balance'] = $running;
        $lines[] = $line;
    }

    return ['account' => $account, 'opening_balance' => $opening, 'lines' => $lines, 'closing_balance' => $running];
}

function api_report_daily(PDO $pdo, int $tenantId, string $from, string $to): array
{
    $inv = $pdo->prepare('SELECT COUNT(*) AS invoices_count, COALESCE(SUM(total_amount - vat_amount), 0) AS revenue_net, COALESCE(SUM(vat_amount), 0) AS vat, COALESCE(SUM(total_amount), 0) AS total, COALESCE(SUM(cash_paid), 0) AS cash, COALESCE(SUM(network_paid), 0) AS network, COALESCE(SUM(remaining_credit), 0) AS credit FROM invoices WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND DATE(invoice_date) BETWEEN ? AND ?');
    $inv->execute([$tenantId, $from, $to]);

    $pay = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END), 0) AS cash, COALESCE(SUM(CASE WHEN payment_method = 'network' THEN amount ELSE 0 END), 0) AS network FROM customer_payments WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND DATE(payment_date) BETWEEN ? AND ?");
    $pay->execute([$tenantId, $from, $to]);

    $exp = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND expense_date BETWEEN ? AND ?');
    $exp->execute([$tenantId, $from, $to]);

    return [
        'date_from' => $from,
        'date_to' => $to,
        'invoices' => $inv->fetch(PDO::FETCH_ASSOC),
        'later_collections' => $pay->fetch(PDO::FETCH_ASSOC),
        'expenses_total' => (float) $exp->fetchColumn(),
    ];
}

function api_report_cash_flow(PDO $pdo, int $tenantId, string $from, string $to): array
{
    $rows = [];
    $in = 0.0;
    $out = 0.0;
    foreach (api_report_account_totals($pdo, $tenantId, $from, $to) as $row) {
        if (!in_array($row['account_code'], ['1000', '1010'], true)) {
            continue;
        }
        $rows[] = ['account_code' => $row['account_code'], 'account_name' => $row['account_name'], 'inflow' => round((float) $row['debit'], 2), 'outflow' => round((float) $row['credit'], 2)];
        $in += (float) $row['debit'];
        $out += (float) $row['credit'];
    }
    return ['date_from' => $from, 'date_to' => $to, 'accounts' => $rows, 'total_inflow' => round($in, 2), 'total_outflow' => round($out, 2), 'net' => round($in - $out, 2)];
}

function api_report_customer_credit(PDO $pdo, int $tenantId): array
{
    $stmt = $pdo->prepare('SELECT c.id, c.name, c.phone, COALESCE(SUM(i.remaining_credit), 0) AS total_due, COUNT(i.id) AS open_invoices FROM customers c JOIN invoices i ON i.customer_id = c.id AND i.tenant_id = c.tenant_id AND COALESCE(i.is_void, 0) = 0 AND i.remaining_credit > 0 WHERE c.tenant_id = ? GROUP BY c.id, c.name, c.phone ORDER BY total_due DESC');
    $stmt->execute([$tenantId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
