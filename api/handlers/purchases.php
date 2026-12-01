<?php
/**
 * Purchase endpoints: list, detail, create, void, supplier payments and their reversal.
 */

function api_purchases(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('purchases');

    if ($method === 'GET') {
        if ((int) ($query['id'] ?? 0) > 0) {
            return api_purchase_detail($pdo, $tenantId, (int) $query['id']);
        }
        return api_purchases_list($pdo, $tenantId, $query);
    }

    $type = (string) ($input['action_type'] ?? ($query['action_type'] ?? 'add'));
    $userId = api_session_user_id();
    $id = (int) ($input['id'] ?? ($query['id'] ?? 0));

    switch ($type) {
        case 'add':
            if ($id > 0) {
                throw new ApiHttpException(405, 'فواتير الشراء لا تعدل بعد إصدارها: ألغها وأدخل فاتورة جديدة.');
            }
            $items = [];
            foreach ((is_array($input['items'] ?? null) ? $input['items'] : []) as $item) {
                $items[] = [
                    'product_id' => $item['product_id'] ?? 0,
                    'item_name' => $item['item_name'] ?? ($item['name'] ?? ''),
                    'quantity' => $item['quantity'] ?? 0,
                    'unit_cost' => $item['unit_cost'] ?? 0,
                    'notes' => $item['notes'] ?? null,
                ];
            }
            $result = record_purchase($pdo, [
                'tenant_id' => $tenantId,
                'supplier_id' => $input['supplier_id'] ?? null,
                'paper_invoice_number' => $input['paper_invoice_number'] ?? '',
                'purchase_date' => $input['purchase_date'] ?? date('Y-m-d'),
                'received_date' => $input['received_date'] ?? null,
                'payment_method' => $input['payment_method'] ?? 'cash',
                'cash_paid' => $input['cash_paid'] ?? 0,
                'network_paid' => $input['network_paid'] ?? 0,
                'notes' => $input['notes'] ?? '',
                'items' => $items,
                'created_by' => $userId,
            ]);
            return api_ok($result, ['message' => 'تم حفظ فاتورة الشراء'], 201);

        case 'payment':
            $result = record_supplier_payment($pdo, [
                'tenant_id' => $tenantId,
                'supplier_id' => $input['supplier_id'] ?? null,
                'purchase_id' => (int) ($input['purchase_id'] ?? $id),
                'amount' => $input['amount'] ?? 0,
                'payment_method' => $input['payment_method'] ?? 'cash',
                'notes' => $input['notes'] ?? '',
                'paid_by' => $userId,
            ]);
            return api_ok($result, ['message' => 'تم تسجيل السداد'], 201);

        case 'reverse_payment':
            $paymentId = (int) ($input['payment_id'] ?? $id);
            $result = reverse_supplier_payment_transaction($pdo, $paymentId, api_reason($input, 'عكس سداد عبر الواجهة'), $userId);
            return api_ok($result, ['message' => 'تم عكس السداد']);

        case 'void':
        case 'delete':
            if ($id <= 0) {
                throw new ApiHttpException(422, 'رقم فاتورة الشراء مطلوب.');
            }
            $result = void_purchase_transaction($pdo, $id, api_reason($input, 'إلغاء عبر الواجهة'), $userId);
            return api_ok($result, ['message' => 'تم إلغاء فاتورة الشراء']);
    }

    throw new ApiHttpException(400, 'إجراء غير صالح: ' . $type);
}

function api_purchases_list(PDO $pdo, int $tenantId, array $query): array
{
    $where = ['p.tenant_id = ?'];
    $params = [$tenantId];

    $search = trim((string) ($query['search'] ?? ''));
    if ($search !== '') {
        $where[] = '(p.purchase_number ILIKE ? OR p.paper_invoice_number ILIKE ? OR s.name ILIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like);
    }
    if ((int) ($query['supplier_id'] ?? 0) > 0) {
        $where[] = 'p.supplier_id = ?';
        $params[] = (int) $query['supplier_id'];
    }
    if (trim((string) ($query['date_from'] ?? '')) !== '') {
        $where[] = 'p.purchase_date >= ?';
        $params[] = api_date($query, 'date_from', '');
    }
    if (trim((string) ($query['date_to'] ?? '')) !== '') {
        $where[] = 'p.purchase_date <= ?';
        $params[] = api_date($query, 'date_to', '');
    }
    if (empty($query['include_void'])) {
        $where[] = 'COALESCE(p.is_void, 0) = 0';
    }

    $whereSql = implode(' AND ', $where);
    $from = 'FROM purchases p LEFT JOIN suppliers s ON s.id = p.supplier_id AND s.tenant_id = p.tenant_id';

    $count = $pdo->prepare("SELECT COUNT(*) {$from} WHERE {$whereSql}");
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    [$page, $perPage, $offset] = api_page($query);
    $stmt = $pdo->prepare("SELECT p.id, p.purchase_number, p.paper_invoice_number, p.purchase_date, p.vat_rate, p.vat_amount, p.total_amount, p.cash_paid, p.network_paid, p.remaining_amount, p.is_void, p.supplier_id, s.name AS supplier_name {$from} WHERE {$whereSql} ORDER BY p.purchase_date DESC, p.id DESC LIMIT {$perPage} OFFSET {$offset}");
    $stmt->execute($params);

    // The React purchases page reads data.purchases.
    return api_ok(['purchases' => $stmt->fetchAll(PDO::FETCH_ASSOC)], ['total' => $total, 'page' => $page, 'perPage' => $perPage]);
}

function api_purchase_detail(PDO $pdo, int $tenantId, int $id): array
{
    $stmt = $pdo->prepare('SELECT p.*, s.name AS supplier_name FROM purchases p LEFT JOIN suppliers s ON s.id = p.supplier_id AND s.tenant_id = p.tenant_id WHERE p.id = ? AND p.tenant_id = ?');
    $stmt->execute([$id, $tenantId]);
    $purchase = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$purchase) {
        throw new ApiHttpException(404, 'فاتورة الشراء غير موجودة.');
    }

    $items = $pdo->prepare('SELECT id, product_id, item_name, quantity, unit_cost, total_cost FROM purchase_items WHERE purchase_id = ? AND tenant_id = ? ORDER BY id');
    $items->execute([$id, $tenantId]);

    $payments = $pdo->prepare('SELECT id, amount, payment_method, is_void FROM supplier_payments WHERE purchase_id = ? AND tenant_id = ? ORDER BY id');
    $payments->execute([$id, $tenantId]);

    return api_ok([
        'purchase' => $purchase,
        'items' => $items->fetchAll(PDO::FETCH_ASSOC),
        'payments' => $payments->fetchAll(PDO::FETCH_ASSOC),
    ]);
}
