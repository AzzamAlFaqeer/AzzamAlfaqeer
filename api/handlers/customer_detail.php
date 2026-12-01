<?php
/**
 * Customer detail and vehicle endpoints.
 */

function api_customer_detail(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('customers');
    if ($method !== 'GET') {
        throw new ApiHttpException(405, 'Method not allowed');
    }

    $id = (int) ($query['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ? AND tenant_id = ?');
    $stmt->execute([$id, $tenantId]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$customer) {
        throw new ApiHttpException(404, 'العميل غير موجود.');
    }

    $cars = $pdo->prepare('SELECT id, plate_number, car_name, car_type, car_model, car_color, year, vin, notes FROM customer_cars WHERE customer_id = ? AND tenant_id = ? AND is_active = 1 ORDER BY id');
    $cars->execute([$id, $tenantId]);

    $invoices = $pdo->prepare('SELECT id, invoice_number, invoice_date, total_amount, cash_paid, network_paid, remaining_credit, status FROM invoices WHERE customer_id = ? AND tenant_id = ? AND COALESCE(is_void, 0) = 0 ORDER BY invoice_date DESC, id DESC LIMIT 50');
    $invoices->execute([$id, $tenantId]);

    $totals = $pdo->prepare('SELECT COUNT(*) AS invoices_count, COALESCE(SUM(total_amount), 0) AS total_billed, COALESCE(SUM(remaining_credit), 0) AS total_due FROM invoices WHERE customer_id = ? AND tenant_id = ? AND COALESCE(is_void, 0) = 0');
    $totals->execute([$id, $tenantId]);

    return api_ok([
        'customer' => $customer,
        'cars' => $cars->fetchAll(PDO::FETCH_ASSOC),
        'invoices' => $invoices->fetchAll(PDO::FETCH_ASSOC),
        'totals' => $totals->fetch(PDO::FETCH_ASSOC),
    ]);
}

function api_customer_car(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('customers');
    if ($method === 'GET') {
        $customerId = (int) ($query['customer_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT id, customer_id, plate_number, car_name, car_type, car_model, car_color, year, vin, notes FROM customer_cars WHERE customer_id = ? AND tenant_id = ? AND is_active = 1 ORDER BY id');
        $stmt->execute([$customerId, $tenantId]);
        return api_ok($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    $type = (string) ($input['action_type'] ?? ($query['action_type'] ?? 'add'));
    $id = (int) ($input['id'] ?? ($query['id'] ?? 0));

    if ($type === 'delete') {
        $stmt = $pdo->prepare('UPDATE customer_cars SET is_active = 0, updated_at = NOW() WHERE id = ? AND tenant_id = ?');
        $stmt->execute([$id, $tenantId]);
        if ($stmt->rowCount() === 0) {
            throw new ApiHttpException(404, 'السيارة غير موجودة.');
        }
        return api_ok(null, ['message' => 'تم حذف السيارة']);
    }

    $plate = trim((string) ($input['plate_number'] ?? ''));
    $carType = trim((string) ($input['car_type'] ?? ''));
    if ($plate === '' || $carType === '') {
        throw new ApiHttpException(422, 'رقم اللوحة ونوع السيارة مطلوبان.');
    }
    $fields = [
        'car_name' => trim((string) ($input['car_name'] ?? '')) ?: null,
        'car_model' => trim((string) ($input['car_model'] ?? '')) ?: null,
        'car_color' => trim((string) ($input['car_color'] ?? '')) ?: null,
        'year' => trim((string) ($input['year'] ?? '')) ?: null,
        'vin' => trim((string) ($input['vin'] ?? '')) ?: null,
        'notes' => trim((string) ($input['notes'] ?? '')) ?: null,
    ];

    if ($type === 'edit' || $id > 0) {
        $stmt = $pdo->prepare('UPDATE customer_cars SET plate_number = ?, car_type = ?, car_name = ?, car_model = ?, car_color = ?, year = ?, vin = ?, notes = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?');
        $stmt->execute(array_merge([$plate, $carType], array_values($fields), [$id, $tenantId]));
        if ($stmt->rowCount() === 0) {
            throw new ApiHttpException(404, 'السيارة غير موجودة.');
        }
        return api_ok(['id' => $id], ['message' => 'تم تحديث السيارة']);
    }

    $customerId = (int) ($input['customer_id'] ?? 0);
    $own = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE id = ? AND tenant_id = ?');
    $own->execute([$customerId, $tenantId]);
    if ((int) $own->fetchColumn() === 0) {
        throw new ApiHttpException(404, 'العميل غير موجود.');
    }

    $dup = $pdo->prepare('SELECT id FROM customer_cars WHERE customer_id = ? AND tenant_id = ? AND plate_number = ? LIMIT 1');
    $dup->execute([$customerId, $tenantId, $plate]);
    $existing = $dup->fetchColumn();
    if ($existing) {
        $stmt = $pdo->prepare('UPDATE customer_cars SET car_type = ?, car_name = ?, car_model = ?, car_color = ?, year = ?, vin = ?, notes = ?, is_active = 1, updated_at = NOW() WHERE id = ? AND tenant_id = ?');
        $stmt->execute(array_merge([$carType], array_values($fields), [(int) $existing, $tenantId]));
        return api_ok(['id' => (int) $existing], ['message' => 'تم تحديث السيارة']);
    }

    $stmt = $pdo->prepare('INSERT INTO customer_cars (tenant_id, customer_id, plate_number, car_type, car_name, car_model, car_color, year, vin, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute(array_merge([$tenantId, $customerId, $plate, $carType], array_values($fields)));
    return api_ok(['id' => (int) $pdo->lastInsertId()], ['message' => 'تم إضافة السيارة'], 201);
}
