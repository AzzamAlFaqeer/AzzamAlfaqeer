<?php
/**
 * Invoice endpoints: list, detail, create, customer payments, payment reversal and void.
 * All writes go through the business_logic transactions so journal entries stay balanced.
 */

function api_invoices(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('invoices');

    if ($method === 'GET') {
        return api_invoices_list($pdo, $tenantId, $query);
    }

    $type = (string) ($input['action_type'] ?? ($query['action_type'] ?? 'add'));
    $userId = api_session_user_id();
    $id = (int) ($input['id'] ?? ($query['id'] ?? 0));

    switch ($type) {
        case 'add':
            if ($id > 0) {
                throw new ApiHttpException(405, 'الفواتير لا تعدل بعد إصدارها: ألغ الفاتورة وأصدر فاتورة جديدة.');
            }
            $payload = [
                'tenant_id' => $tenantId,
                'customer_id' => (int) ($input['customer_id'] ?? 0),
                'customer_car_id' => $input['customer_car_id'] ?? null,
                'employee_id' => $input['employee_id'] ?? null,
                'car' => is_array($input['car'] ?? null) ? $input['car'] : [],
                'items' => is_array($input['items'] ?? null) ? $input['items'] : [],
                'discount' => $input['discount'] ?? 0,
                'cash_paid' => $input['cash_paid'] ?? 0,
                'network_paid' => $input['network_paid'] ?? 0,
                'notes' => $input['notes'] ?? '',
                'invoice_date' => $input['invoice_date'] ?? date('Y-m-d'),
                'created_by' => $userId,
            ];
            $result = create_invoice_transaction($pdo, $payload);
            return api_ok($result, ['message' => 'تم إنشاء الفاتورة'], 201);

        case 'payment':
            $invoiceId = (int) ($input['invoice_id'] ?? $id);
            $result = record_customer_payment($pdo, [
                'tenant_id' => $tenantId,
                'invoice_id' => $invoiceId,
                'amount' => $input['amount'] ?? 0,
                'payment_method' => $input['payment_method'] ?? 'cash',
                'notes' => $input['notes'] ?? '',
                'received_by' => $userId,
            ]);
            return api_ok($result, ['message' => 'تم تسجيل الدفعة'], 201);

        case 'reverse_payment':
            $paymentId = (int) ($input['payment_id'] ?? $id);
            $result = reverse_customer_payment_transaction($pdo, $paymentId, api_reason($input, 'عكس دفعة عبر الواجهة'), $userId, $tenantId);
            return api_ok($result, ['message' => 'تم عكس الدفعة']);

        case 'void':
        case 'delete':
            if ($id <= 0) {
                throw new ApiHttpException(422, 'رقم الفاتورة مطلوب.');
            }
            $result = void_invoice_transaction($pdo, $id, api_reason($input, 'إلغاء عبر الواجهة'), $userId, $tenantId);
            return api_ok($result, ['message' => 'تم إلغاء الفاتورة']);
    }

    throw new ApiHttpException(400, 'إجراء غير صالح: ' . $type);
}

function api_invoices_list(PDO $pdo, int $tenantId, array $query): array
{
    $where = ['i.tenant_id = ?'];
    $params = [$tenantId];

    $search = trim((string) ($query['search'] ?? ''));
    if ($search !== '') {
        $where[] = '(i.invoice_number ILIKE ? OR c.name ILIKE ? OR c.phone ILIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like);
    }

    $status = trim((string) ($query['status'] ?? ''));
    if ($status !== '') {
        if (!in_array($status, ['paid', 'partial', 'unpaid'], true)) {
            throw new ApiHttpException(422, 'حالة غير صالحة.');
        }
        $where[] = 'i.status = ?';
        $params[] = $status;
    }

    if (trim((string) ($query['date_from'] ?? '')) !== '') {
        $where[] = 'DATE(i.invoice_date) >= ?';
        $params[] = api_date($query, 'date_from', '');
    }
    if (trim((string) ($query['date_to'] ?? '')) !== '') {
        $where[] = 'DATE(i.invoice_date) <= ?';
        $params[] = api_date($query, 'date_to', '');
    }
    if (empty($query['include_void'])) {
        $where[] = 'COALESCE(i.is_void, 0) = 0';
    }
    if ((int) ($query['customer_id'] ?? 0) > 0) {
        $where[] = 'i.customer_id = ?';
        $params[] = (int) $query['customer_id'];
    }

    $whereSql = implode(' AND ', $where);
    $from = 'FROM invoices i LEFT JOIN customers c ON c.id = i.customer_id AND c.tenant_id = i.tenant_id';

    $count = $pdo->prepare("SELECT COUNT(*) {$from} WHERE {$whereSql}");
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    [$page, $perPage, $offset] = api_page($query);
    $stmt = $pdo->prepare("SELECT i.id, i.invoice_number, i.invoice_date, i.subtotal, i.discount, i.vat_rate, i.vat_amount, i.total_amount, i.cash_paid, i.network_paid, i.remaining_credit, i.status, i.is_void, i.customer_id, c.name AS customer_name, c.phone AS customer_phone {$from} WHERE {$whereSql} ORDER BY i.invoice_date DESC, i.id DESC LIMIT {$perPage} OFFSET {$offset}");
    $stmt->execute($params);

    return api_ok($stmt->fetchAll(PDO::FETCH_ASSOC), ['total' => $total, 'page' => $page, 'perPage' => $perPage]);
}

function api_invoice_detail(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('invoices');
    if ($method !== 'GET') {
        throw new ApiHttpException(405, 'Method not allowed');
    }

    $id = (int) ($query['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT i.*, c.name AS customer_name, c.phone AS customer_phone, cc.plate_number, cc.car_name, cc.car_type, cc.car_model FROM invoices i LEFT JOIN customers c ON c.id = i.customer_id AND c.tenant_id = i.tenant_id LEFT JOIN customer_cars cc ON cc.id = i.customer_car_id AND cc.tenant_id = i.tenant_id WHERE i.id = ? AND i.tenant_id = ?");
    $stmt->execute([$id, $tenantId]);
    $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$invoice) {
        throw new ApiHttpException(404, 'الفاتورة غير موجودة.');
    }

    $items = $pdo->prepare('SELECT id, item_type, item_id, item_name, car_plate, quantity, unit_price, total_price FROM invoice_items WHERE invoice_id = ? AND tenant_id = ? ORDER BY id');
    $items->execute([$id, $tenantId]);

    $payments = $pdo->prepare('SELECT id, amount, payment_method, payment_date, notes, is_void FROM customer_payments WHERE invoice_id = ? AND tenant_id = ? ORDER BY id');
    $payments->execute([$id, $tenantId]);

    return api_ok([
        'invoice' => $invoice,
        'items' => $items->fetchAll(PDO::FETCH_ASSOC),
        'payments' => $payments->fetchAll(PDO::FETCH_ASSOC),
    ]);
}
