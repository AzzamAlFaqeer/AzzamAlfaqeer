<?php
/**
 * Customer list and CRUD.
 * Moved out of api/index.php unchanged; each function echoes its JSON response.
 */

function api_legacy_customers(PDO $pdo, int $tenantId, string $method, string $action): void
{
    if ($method === 'GET') {
        $search = trim($_GET['search'] ?? '');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 15;
        $offset = ($page - 1) * $perPage;
        $hasTenant = hasTenantColumn($pdo, 'customers');
        $carsHasTenant = hasTenantColumn($pdo, 'customer_cars');

        $where = ['c.is_active = 1'];
        $params = [];
        if ($hasTenant) {
            $where[] = 'c.tenant_id = ?';
            $params[] = $tenantId;
        }
        if ($search !== '') {
            $like = '%' . $search . '%';
            $searchSql = '(c.name ILIKE ? OR c.phone ILIKE ?';
            $searchParams = [$like, $like];
            if (auth_table_exists($pdo, 'customer_cars')) {
                $searchSql .= ' OR EXISTS (SELECT 1 FROM customer_cars cc WHERE cc.customer_id = c.id AND cc.is_active = 1';
                if ($carsHasTenant) {
                    $searchSql .= ' AND cc.tenant_id = ?';
                    $searchParams[] = $tenantId;
                }
                $searchSql .= ' AND cc.plate_number ILIKE ?)';
                $searchParams[] = $like;
            }
            $searchSql .= ')';
            $where[] = $searchSql;
            $params = array_merge($params, $searchParams);
        }

        $whereSql = implode(' AND ', $where);
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM customers c WHERE {$whereSql}");
        $countStmt->execute($params);
        $totalRecords = (int) $countStmt->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT c.*,
                COALESCE((SELECT SUM(i.remaining_credit) FROM invoices i WHERE i.customer_id = c.id AND i.tenant_id = c.tenant_id AND COALESCE(i.is_void,0)=0), 0) AS total_due,
                COALESCE((SELECT COUNT(*) FROM customer_cars cc WHERE cc.customer_id = c.id AND cc.is_active = 1" . ($carsHasTenant ? " AND cc.tenant_id = c.tenant_id" : "") . "), 0) AS cars_count,
                (SELECT STRING_AGG(cc.plate_number, ' / ' ORDER BY cc.plate_number) FROM customer_cars cc WHERE cc.customer_id = c.id AND cc.is_active = 1" . ($carsHasTenant ? " AND cc.tenant_id = c.tenant_id" : "") . ") AS plates
            FROM customers c WHERE {$whereSql} ORDER BY c.created_at DESC LIMIT {$perPage} OFFSET {$offset}
        ");
        $stmt->execute($params);
        $customers = $stmt->fetchAll();

        jsonResponse(true, $customers, null, ['total' => $totalRecords, 'page' => $page, 'perPage' => $perPage]);
    } else {
        $input = api_input();
        $actionType = $input['action_type'] ?? ($input['action'] ?? 'add');
        if ($actionType === 'delete') {
            $id = (int) ($input['id'] ?? 0);
            $sql = 'UPDATE customers SET is_active = 0 WHERE id = ?';
            $params = [$id];
            if (hasTenantColumn($pdo, 'customers')) {
                $sql .= ' AND tenant_id = ?';
                $params[] = $tenantId;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            jsonResponse(true, null, null, ['message' => 'تم حذف العميل']);
        } elseif ($actionType === 'edit' || !empty($input['id'])) {
            $id = (int) ($input['id'] ?? 0);
            $name = trim($input['name'] ?? '');
            $phone = trim($input['phone'] ?? '');
            $altPhone = trim($input['alt_phone'] ?? '');
            $customerType = $input['customer_type'] ?? 'regular';
            $address = trim($input['address'] ?? '');
            $notes = trim($input['notes'] ?? '');
            $sql = "UPDATE customers SET name=?, phone=?, alt_phone=?, customer_type=?, address=?, notes=? WHERE id=?";
            $params = [$name, $phone, $altPhone, $customerType, $address, $notes, $id];
            if (hasTenantColumn($pdo, 'customers')) {
                $sql .= " AND tenant_id=?";
                $params[] = $tenantId;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            jsonResponse(true, null, null, ['message' => 'تم تحديث العميل']);
        } else {
            $name = trim($input['name'] ?? '');
            $phone = trim($input['phone'] ?? '');
            $altPhone = trim($input['alt_phone'] ?? '');
            $customerType = $input['customer_type'] ?? 'regular';
            $address = trim($input['address'] ?? '');
            $notes = trim($input['notes'] ?? '');
            if (hasTenantColumn($pdo, 'customers')) {
                $stmt = $pdo->prepare("INSERT INTO customers (tenant_id, name, phone, alt_phone, customer_type, address, notes) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$tenantId, $name, $phone, $altPhone, $customerType, $address, $notes]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO customers (name, phone, alt_phone, customer_type, address, notes) VALUES (?,?,?,?,?,?)");
                $stmt->execute([$name, $phone, $altPhone, $customerType, $address, $notes]);
            }
            jsonResponse(true, null, null, ['message' => 'تم إضافة العميل', 'id' => (int) $pdo->lastInsertId()]);
        }
    }
    return;
}
