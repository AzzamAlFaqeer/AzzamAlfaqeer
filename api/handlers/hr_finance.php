<?php
/**
 * General vouchers, customer credit, employee adjustments, payroll and inventory issues.
 * Every write goes through the same business_logic transaction the PHP modules use.
 */

function api_require_admin(): void
{
    if (!in_array((string) ($_SESSION['user_role'] ?? ''), ['admin', 'super_admin'], true)) {
        throw new ApiHttpException(403, 'ليس لديك صلاحية');
    }
}

/** Receipt and payment vouchers (the "القبض والصرف" page). Admin only, like the PHP module. */
function api_payments(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_admin();

    if ($method === 'GET') {
        ensure_default_accounts($pdo);
        $receipts = $pdo->prepare('SELECT r.id, r.receipt_number, r.receipt_date, r.amount, r.payment_method, r.received_from_name, r.reference_number, r.notes, r.is_void, a.account_name FROM general_receipt_vouchers r LEFT JOIN accounts a ON a.id = r.account_id AND a.tenant_id = r.tenant_id WHERE r.tenant_id = ? ORDER BY r.receipt_date DESC, r.id DESC LIMIT 200');
        $receipts->execute([$tenantId]);
        $payments = $pdo->prepare('SELECT p.id, p.voucher_number, p.payment_date, p.amount, p.payment_method, p.paid_to_name, p.reference_number, p.notes, p.is_void, a.account_name FROM general_payment_vouchers p LEFT JOIN accounts a ON a.id = p.account_id AND a.tenant_id = p.tenant_id WHERE p.tenant_id = ? ORDER BY p.payment_date DESC, p.id DESC LIMIT 200');
        $payments->execute([$tenantId]);
        $accounts = $pdo->prepare("SELECT id, account_code, account_name, account_type FROM accounts WHERE tenant_id = ? AND is_active = 1 AND account_code NOT IN ('1000', '1010') ORDER BY account_code");
        $accounts->execute([$tenantId]);
        return api_ok([
            'receipts' => $receipts->fetchAll(PDO::FETCH_ASSOC),
            'payments' => $payments->fetchAll(PDO::FETCH_ASSOC),
            'accounts' => $accounts->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }

    $action = (string) ($input['action'] ?? ($input['action_type'] ?? ''));
    $userId = api_session_user_id();
    $date = api_date($input, 'date', date('Y-m-d'));
    $person = trim((string) ($input['person_name'] ?? ''));

    switch ($action) {
        case 'add_receipt':
            $result = record_general_receipt_voucher($pdo, [
                'tenant_id' => $tenantId,
                'account_id' => $input['account_id'] ?? 0,
                'amount' => $input['amount'] ?? 0,
                'receipt_date' => $date,
                'payment_method' => $input['payment_method'] ?? 'cash',
                'received_from_name' => $person,
                'reference_number' => $input['reference_number'] ?? '',
                'notes' => $input['notes'] ?? '',
                'received_by' => $userId,
            ]);
            return api_ok($result, ['message' => 'تم إنشاء سند القبض'], 201);

        case 'add_payment':
            $result = record_general_payment_voucher($pdo, [
                'tenant_id' => $tenantId,
                'account_id' => $input['account_id'] ?? 0,
                'amount' => $input['amount'] ?? 0,
                'payment_date' => $date,
                'payment_method' => $input['payment_method'] ?? 'cash',
                'paid_to_name' => $person,
                'reference_number' => $input['reference_number'] ?? '',
                'notes' => $input['notes'] ?? '',
                'paid_by' => $userId,
            ]);
            return api_ok($result, ['message' => 'تم إنشاء سند الصرف'], 201);

        case 'reverse_receipt':
        case 'reverse_payment':
            $voucherId = (int) ($input['voucher_id'] ?? 0);
            if ($voucherId <= 0) {
                throw new ApiHttpException(422, 'رقم السند مطلوب.');
            }
            $reason = api_reason($input, 'عكس عبر الواجهة');
            $result = $action === 'reverse_receipt'
                ? reverse_general_receipt_voucher($pdo, $voucherId, $reason, $userId)
                : reverse_general_payment_voucher($pdo, $voucherId, $reason, $userId);
            return api_ok($result, ['message' => 'تم عكس السند']);
    }

    throw new ApiHttpException(400, 'إجراء غير صالح: ' . $action);
}

/** Customer credit page: customers with open balances and their open invoices. */
function api_customer_credit(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('reports');
    if ($method !== 'GET') {
        throw new ApiHttpException(405, 'Method not allowed');
    }
    $from = api_date($query, 'date_from', '1900-01-01');
    $to = api_date($query, 'date_to', '2999-12-31');

    $invoices = $pdo->prepare('SELECT i.id, i.invoice_number, i.invoice_date, i.total_amount, i.remaining_credit, i.customer_id, c.name AS customer_name, cc.car_name, cc.plate_number FROM invoices i JOIN customers c ON c.id = i.customer_id AND c.tenant_id = i.tenant_id LEFT JOIN customer_cars cc ON cc.id = i.customer_car_id AND cc.tenant_id = i.tenant_id WHERE i.tenant_id = ? AND COALESCE(i.is_void, 0) = 0 AND i.remaining_credit > 0 AND i.invoice_date BETWEEN ? AND ? ORDER BY i.invoice_date, i.id');
    $invoices->execute([$tenantId, $from, $to]);
    $invoiceRows = $invoices->fetchAll(PDO::FETCH_ASSOC);

    $customers = [];
    $total = 0.0;
    foreach ($invoiceRows as $row) {
        $cid = (int) $row['customer_id'];
        if (!isset($customers[$cid])) {
            $customers[$cid] = ['id' => $cid, 'name' => $row['customer_name'], 'phone' => '', 'plates' => [], 'total_due' => 0.0, 'invoices_count' => 0];
        }
        $customers[$cid]['total_due'] = round($customers[$cid]['total_due'] + (float) $row['remaining_credit'], 2);
        $customers[$cid]['invoices_count']++;
        if (!empty($row['plate_number']) && !in_array($row['plate_number'], $customers[$cid]['plates'], true)) {
            $customers[$cid]['plates'][] = $row['plate_number'];
        }
        $total += (float) $row['remaining_credit'];
    }
    if ($customers) {
        $phones = $pdo->prepare('SELECT id, phone FROM customers WHERE tenant_id = ? AND id = ANY(?::int[])');
        $phones->execute([$tenantId, '{' . implode(',', array_keys($customers)) . '}']);
        foreach ($phones->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $customers[(int) $p['id']]['phone'] = $p['phone'];
        }
    }
    foreach ($customers as &$c) {
        $c['plates'] = implode('، ', $c['plates']);
    }
    unset($c);
    usort($customers, static fn ($a, $b) => $b['total_due'] <=> $a['total_due']);

    return api_ok(['customers' => $customers, 'invoices' => $invoiceRows, 'total_credit' => round($total, 2)]);
}

/** Employee advances and penalties. */
function api_employee_adjustments(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('employees');

    if ($method === 'GET') {
        $employees = $pdo->prepare('SELECT id, name FROM employees WHERE tenant_id = ? AND is_active = 1 ORDER BY name');
        $employees->execute([$tenantId]);
        $rows = $pdo->prepare("
            SELECT * FROM (
                SELECT 'advance' AS adjustment_type, 'a' || a.id AS row_key, a.id, e.name AS employee_name, a.amount, a.advance_date AS adjustment_date, a.notes, a.is_void, a.created_at
                FROM employee_advances a JOIN employees e ON e.id = a.employee_id AND e.tenant_id = a.tenant_id WHERE a.tenant_id = ?
                UNION ALL
                SELECT 'penalty', 'p' || p.id, p.id, e.name, p.amount, p.penalty_date, COALESCE(p.reason, '') || CASE WHEN p.notes IS NULL OR p.notes = '' THEN '' ELSE ' - ' || p.notes END, p.is_void, p.created_at
                FROM employee_penalties p JOIN employees e ON e.id = p.employee_id AND e.tenant_id = p.tenant_id WHERE p.tenant_id = ?
            ) x WHERE COALESCE(x.is_void, 0) = 0 ORDER BY adjustment_date DESC, created_at DESC LIMIT 200");
        $rows->execute([$tenantId, $tenantId]);
        return api_ok(['adjustments' => $rows->fetchAll(PDO::FETCH_ASSOC), 'employees' => $employees->fetchAll(PDO::FETCH_ASSOC)]);
    }

    $type = (string) ($input['action_type'] ?? 'add');
    $userId = api_session_user_id();

    if ($type === 'reverse_advance') {
        $result = reverse_employee_advance_transaction($pdo, (int) ($input['id'] ?? 0), api_reason($input, 'عكس عبر الواجهة'), $userId);
        return api_ok($result, ['message' => 'تم عكس السلفة']);
    }
    if ($type !== 'add') {
        throw new ApiHttpException(400, 'إجراء غير صالح: ' . $type);
    }

    $kind = (string) ($input['adjustment_type'] ?? 'advance');
    $date = api_date($input, 'date', date('Y-m-d'));
    $employeeId = (int) ($input['employee_id'] ?? 0);

    if ($kind === 'advance') {
        $result = record_employee_advance_transaction($pdo, [
            'tenant_id' => $tenantId,
            'employee_id' => $employeeId,
            'amount' => $input['amount'] ?? 0,
            'advance_date' => $date,
            'payment_method' => $input['payment_method'] ?? 'cash',
            'notes' => $input['notes'] ?? '',
            'paid_by' => $userId,
            'created_by' => $userId,
        ]);
        return api_ok($result, ['message' => 'تم تسجيل السلفة'], 201);
    }
    if ($kind === 'penalty') {
        $reason = trim((string) ($input['reason'] ?? ''));
        $result = record_employee_penalty($pdo, [
            'tenant_id' => $tenantId,
            'employee_id' => $employeeId,
            'penalty_date' => $date,
            'penalty_type' => $input['penalty_type'] ?? 'other',
            'amount' => $input['amount'] ?? 0,
            'reason' => $reason !== '' ? $reason : (trim((string) ($input['notes'] ?? '')) ?: 'غرامة'),
            'notes' => $input['notes'] ?? '',
            'created_by' => $userId,
        ]);
        return api_ok($result, ['message' => 'تم تسجيل الغرامة'], 201);
    }

    throw new ApiHttpException(422, 'نوع التعديل غير صالح.');
}

/** Salary payments: employee cards with the computed amounts, plus the month's history. */
function api_payroll(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('employees');
    $userId = api_session_user_id();

    if ($method === 'GET') {
        $month = trim((string) ($query['month'] ?? date('Y-m')));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            throw new ApiHttpException(422, 'صيغة الشهر غير صحيحة.');
        }
        $list = $pdo->prepare('SELECT id FROM employees WHERE tenant_id = ? AND is_active = 1 ORDER BY name');
        $list->execute([$tenantId]);
        $cards = [];
        foreach ($list->fetchAll(PDO::FETCH_COLUMN) as $employeeId) {
            $calc = calculate_employee_payroll($pdo, (int) $employeeId, $month, $tenantId);
            $cards[] = [
                'id' => (int) $employeeId,
                'name' => $calc['employee']['name'],
                'base_salary' => $calc['base_salary'],
                'total_commissions' => $calc['commission'],
                'total_adjustments' => $calc['total_deductions'],
                'net_salary' => $calc['net_amount'],
            ];
        }
        $history = $pdo->prepare('SELECT sp.id, sp.payroll_number, e.name AS employee_name, sp.payroll_month AS month, sp.base_salary_amount AS base_salary, sp.commission_amount AS commissions, sp.advances_deducted AS adjustments, sp.net_amount AS net_salary, sp.actual_paid_amount, sp.payment_method, sp.is_void FROM employee_salary_payments sp JOIN employees e ON e.id = sp.employee_id AND e.tenant_id = sp.tenant_id WHERE sp.tenant_id = ? AND sp.payroll_month = ? ORDER BY sp.id DESC');
        $history->execute([$tenantId, $month]);
        return api_ok(['employees' => $cards, 'history' => $history->fetchAll(PDO::FETCH_ASSOC)], ['month' => $month]);
    }

    $type = (string) ($input['action_type'] ?? '');
    if ($type === 'pay_salary') {
        $result = record_employee_salary_payment($pdo, [
            'tenant_id' => $tenantId,
            'employee_id' => $input['employee_id'] ?? 0,
            'month' => $input['month'] ?? '',
            'gross_amount_override' => $input['gross_amount_override'] ?? null,
            'actual_paid_amount' => $input['actual_paid_amount'] ?? null,
            'payment_method' => $input['payment_method'] ?? 'cash',
            'notes' => $input['notes'] ?? '',
            'paid_by' => $userId,
            'created_by' => $userId,
        ]);
        return api_ok($result, ['message' => 'تم صرف الراتب'], 201);
    }
    if ($type === 'reverse_salary') {
        $id = (int) ($input['salary_payment_id'] ?? 0);
        if ($id <= 0) {
            throw new ApiHttpException(422, 'رقم الراتب مطلوب.');
        }
        $result = reverse_employee_salary_payment($pdo, $id, api_reason($input, 'عكس عبر الواجهة'), $userId);
        return api_ok($result, ['message' => 'تم عكس الراتب']);
    }

    throw new ApiHttpException(400, 'إجراء غير صالح: ' . $type);
}

/** Inventory issues: stock moves from the main store to consumption stock. */
function api_inventory_issues(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('inventory_issues');

    if ($method === 'GET') {
        $products = $pdo->prepare('SELECT id, name, unit, current_stock, consumption_stock, avg_cost FROM products WHERE tenant_id = ? AND is_active = 1 ORDER BY name');
        $products->execute([$tenantId]);
        $issues = $pdo->prepare('SELECT i.id, i.issue_number, i.issue_date, i.notes, u.full_name AS created_by_name, COUNT(it.id) AS items_count, COALESCE(SUM(it.total_cost), 0) AS total_cost FROM inventory_issues i LEFT JOIN inventory_issue_items it ON it.issue_id = i.id AND it.tenant_id = i.tenant_id LEFT JOIN users u ON u.id = i.created_by WHERE i.tenant_id = ? GROUP BY i.id, i.issue_number, i.issue_date, i.notes, u.full_name ORDER BY i.issue_date DESC, i.id DESC LIMIT 100');
        $issues->execute([$tenantId]);
        $summary = $pdo->prepare('SELECT p.id, p.name, p.unit, COALESCE(SUM(it.quantity), 0) AS issued_qty, COALESCE(SUM(it.total_cost), 0) AS issued_cost FROM inventory_issue_items it JOIN products p ON p.id = it.product_id AND p.tenant_id = it.tenant_id WHERE it.tenant_id = ? GROUP BY p.id, p.name, p.unit ORDER BY issued_cost DESC');
        $summary->execute([$tenantId]);
        $stats = $pdo->prepare('SELECT COALESCE(SUM(current_stock * avg_cost), 0) AS main_value, COALESCE(SUM(consumption_stock * avg_cost), 0) AS consumption_value, COALESCE(SUM(CASE WHEN current_stock <= min_stock THEN 1 ELSE 0 END), 0) AS low_stock_count FROM products WHERE tenant_id = ? AND is_active = 1');
        $stats->execute([$tenantId]);
        return api_ok([
            'products' => $products->fetchAll(PDO::FETCH_ASSOC),
            'issues' => $issues->fetchAll(PDO::FETCH_ASSOC),
            'summary' => $summary->fetchAll(PDO::FETCH_ASSOC),
            'stats' => $stats->fetch(PDO::FETCH_ASSOC),
        ]);
    }

    $type = (string) ($input['action_type'] ?? 'add');
    if ($type !== 'add') {
        throw new ApiHttpException(400, 'إجراء غير صالح: ' . $type);
    }
    $result = record_inventory_issue($pdo, [
        'tenant_id' => $tenantId,
        'issue_date' => api_date($input, 'issue_date', date('Y-m-d')),
        'notes' => $input['notes'] ?? '',
        'items' => is_array($input['items'] ?? null) ? $input['items'] : [],
        'created_by' => api_session_user_id(),
    ]);
    return api_ok($result, ['message' => 'تم حفظ أمر الصرف'], 201);
}
