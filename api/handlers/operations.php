<?php
/**
 * Point of sale, cash transfers, customer statement and payroll report endpoints.
 * All handlers return ['status', 'body'] like the other accounting handlers.
 */

/** POS checkout: maps the cart sent by the React page onto create_invoice_transaction. */
function api_pos_checkout(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('invoices');
    if ($method !== 'POST') {
        throw new ApiHttpException(405, 'Method not allowed');
    }

    $items = [];
    foreach ((is_array($input['items'] ?? null) ? $input['items'] : []) as $line) {
        if (!is_array($line)) {
            continue;
        }
        $items[] = [
            'type' => 'service',
            'id' => (int) ($line['service_id'] ?? ($line['id'] ?? 0)),
            'name' => $line['name'] ?? '',
            'quantity' => $line['qty'] ?? ($line['quantity'] ?? 1),
            'price' => $line['price'] ?? 0,
        ];
    }

    $plate = trim((string) ($input['plate_number'] ?? ''));
    $car = [];
    if ($plate !== '') {
        $car = [
            'plate_number' => $plate,
            'car_name' => $input['car_name'] ?? '',
            'car_type' => $input['car_type'] ?? '',
            'car_model' => $input['car_model'] ?? '',
        ];
    }

    $result = create_invoice_transaction($pdo, [
        'tenant_id' => $tenantId,
        'customer_id' => $input['customer_id'] ?? 0,
        'customer_car_id' => $input['customer_car_id'] ?? null,
        'employee_id' => $input['employee_id'] ?? null,
        'invoice_date' => $input['invoice_date'] ?? date('Y-m-d'),
        'discount' => $input['discount'] ?? 0,
        'cash_paid' => $input['cash_paid'] ?? 0,
        'network_paid' => $input['network_paid'] ?? 0,
        'notes' => $input['notes'] ?? '',
        'car' => $car,
        'items' => $items,
        'created_by' => api_session_user_id(),
    ]);

    return api_ok($result, ['message' => 'تم حفظ الفاتورة'], 201);
}

/** Cash-to-network transfers (the "توريد الكاش" page). */
function api_expense_transfers(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('expenses');

    if ($method === 'GET') {
        $stmt = $pdo->prepare('SELECT id, transfer_number, transfer_date, amount, received_by_name, notes, is_void, void_reason FROM cash_network_transfers WHERE tenant_id = ? ORDER BY transfer_date DESC, id DESC LIMIT 200');
        $stmt->execute([$tenantId]);
        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['status'] = (int) $row['is_void'] === 1 ? 'cancelled' : 'completed';
            $rows[] = $row;
        }
        return api_ok($rows);
    }

    $type = (string) ($input['action_type'] ?? ($query['action_type'] ?? 'add'));
    $userId = api_session_user_id();

    if ($type === 'add') {
        $receiver = trim((string) ($input['received_by_name'] ?? ''));
        if ($receiver === '') {
            // Older form versions sent the receiver as "to_branch".
            $receiver = trim((string) ($input['to_branch'] ?? ''));
        }
        $result = record_cash_to_network_transfer($pdo, [
            'tenant_id' => $tenantId,
            'transfer_date' => api_date($input, 'transfer_date', date('Y-m-d')),
            'amount' => $input['amount'] ?? 0,
            'received_by_name' => $receiver,
            'notes' => $input['notes'] ?? '',
            'created_by' => $userId,
        ]);
        return api_ok($result, ['message' => 'تم إضافة التحويل'], 201);
    }

    if ($type === 'reverse' || $type === 'delete') {
        $id = (int) ($input['id'] ?? ($query['id'] ?? 0));
        if ($id <= 0) {
            throw new ApiHttpException(422, 'رقم التحويل مطلوب.');
        }
        $result = reverse_cash_to_network_transfer($pdo, $id, api_reason($input, 'عكس عبر الواجهة'), $userId);
        return api_ok($result, ['message' => 'تم عكس التحويل']);
    }

    throw new ApiHttpException(400, 'إجراء غير صالح: ' . $type);
}

/** Customer statement: open invoices and payments in a date range. */
function api_customer_statement(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('customers');
    if ($method !== 'GET') {
        throw new ApiHttpException(405, 'Method not allowed');
    }

    $id = (int) ($query['id'] ?? 0);
    $from = api_date($query, 'date_from', date('Y-m-01'));
    $to = api_date($query, 'date_to', date('Y-m-d'));

    $customerStmt = $pdo->prepare('SELECT id, name, phone FROM customers WHERE id = ? AND tenant_id = ?');
    $customerStmt->execute([$id, $tenantId]);
    $customer = $customerStmt->fetch(PDO::FETCH_ASSOC);
    if (!$customer) {
        throw new ApiHttpException(404, 'العميل غير موجود.');
    }

    $due = $pdo->prepare('SELECT COALESCE(SUM(remaining_credit), 0) FROM invoices WHERE customer_id = ? AND tenant_id = ? AND COALESCE(is_void, 0) = 0');
    $due->execute([$id, $tenantId]);
    $customer['total_due'] = round((float) $due->fetchColumn(), 2);

    $invoices = $pdo->prepare('SELECT id, invoice_number, invoice_date, total_amount, cash_paid, network_paid, remaining_credit FROM invoices WHERE customer_id = ? AND tenant_id = ? AND COALESCE(is_void, 0) = 0 AND invoice_date BETWEEN ? AND ? ORDER BY invoice_date, id');
    $invoices->execute([$id, $tenantId, $from, $to]);

    $payments = $pdo->prepare("SELECT id, invoice_id, payment_date, amount, payment_method, notes FROM customer_payments WHERE customer_id = ? AND tenant_id = ? AND COALESCE(is_void, 0) = 0 AND payment_date >= ? AND payment_date < (?::date + 1) ORDER BY payment_date, id");
    $payments->execute([$id, $tenantId, $from, $to]);

    return api_ok([
        'customer' => $customer,
        'period' => ['from' => $from, 'to' => $to],
        'invoices' => $invoices->fetchAll(PDO::FETCH_ASSOC),
        'payments' => $payments->fetchAll(PDO::FETCH_ASSOC),
    ]);
}

/** Payroll report for one month, one row per employee, from posted salary payments. */
function api_payroll_report(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('employees');
    if ($method !== 'GET') {
        throw new ApiHttpException(405, 'Method not allowed');
    }

    $month = trim((string) ($query['month'] ?? date('Y-m')));
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
        throw new ApiHttpException(422, 'صيغة الشهر غير صحيحة.');
    }
    if (!table_exists($pdo, 'employee_salary_payments')) {
        return api_ok([]);
    }

    if (column_exists($pdo, 'employee_salary_payments', 'penalties_deducted')) {
        $penalties = 'sp.penalties_deducted';
    } elseif (table_exists($pdo, 'employee_salary_penalty_settlements')) {
        // The payment row has no penalty column; the settlements table records what was deducted.
        $penalties = '(SELECT COALESCE(SUM(ps.amount), 0) FROM employee_salary_penalty_settlements ps WHERE ps.salary_payment_id = sp.id AND ps.tenant_id = sp.tenant_id)';
    } else {
        $penalties = '0';
    }
    $stmt = $pdo->prepare("
        SELECT e.id AS employee_id, e.name AS employee_name,
               COALESCE(SUM(sp.base_salary_amount), 0) AS base_salary,
               COALESCE(SUM(sp.commission_amount), 0) AS commissions,
               COALESCE(SUM(sp.advances_deducted), 0) AS advances,
               COALESCE(SUM({$penalties}), 0) AS penalties,
               COALESCE(SUM(sp.net_amount), 0) AS net_salary,
               COALESCE(SUM(sp.actual_paid_amount), 0) AS actual_paid
        FROM employee_salary_payments sp
        JOIN employees e ON e.id = sp.employee_id AND e.tenant_id = sp.tenant_id
        WHERE sp.tenant_id = ? AND sp.payroll_month = ? AND COALESCE(sp.is_void, 0) = 0
        GROUP BY e.id, e.name
        ORDER BY e.name");
    $stmt->execute([$tenantId, $month]);

    return api_ok($stmt->fetchAll(PDO::FETCH_ASSOC), ['month' => $month]);
}
