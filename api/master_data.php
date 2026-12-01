<?php
/**
 * Master-data endpoints for the React client: products, services, suppliers, employees.
 *
 * Each entity maps the field names the client uses to real columns. Lists are
 * tenant-scoped, searchable (case-insensitive) and paged. Delete is a soft delete.
 */

function api_input(): array
{
    $body = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($body)) {
        $body = $_POST;
    }
    // The client sends id and action_type in the query string.
    foreach (['id', 'action_type'] as $key) {
        if (!isset($body[$key]) && isset($_GET[$key])) {
            $body[$key] = $_GET[$key];
        }
    }
    return $body;
}

function master_data_entities(): array
{
    // client field => [column, type]. Types: s string, n number, i integer.
    return [
        'products' => [
            'table' => 'products',
            'permission' => 'products',
            'search' => ['name', 'sku'],
            'fields' => [
                'name' => ['name', 's'], 'sku' => ['sku', 's'], 'unit' => ['unit', 's'],
                'cost_price' => ['avg_cost', 'n'], 'sell_price' => ['selling_price', 'n'],
                'min_stock' => ['min_stock', 'n'], 'current_stock' => ['current_stock', 'n'],
                'notes' => ['description', 's'],
            ],
        ],
        'services' => [
            'table' => 'services',
            'permission' => 'services',
            'search' => ['name'],
            'fields' => [
                'name' => ['name', 's'], 'price' => ['price', 'n'],
                'duration_minutes' => ['duration_minutes', 'i'], 'department_id' => ['department_id', 'i'],
                'notes' => ['description', 's'],
            ],
        ],
        'suppliers' => [
            'table' => 'suppliers',
            'permission' => 'suppliers',
            'search' => ['name', 'phone'],
            'fields' => [
                'name' => ['name', 's'], 'phone' => ['phone', 's'], 'email' => ['email', 's'],
                'address' => ['address', 's'], 'notes' => ['notes', 's'],
            ],
            'extra_select' => "COALESCE((SELECT SUM(p.remaining_amount) FROM purchases p WHERE p.supplier_id = t.id AND p.tenant_id = t.tenant_id AND COALESCE(p.is_void, 0) = 0), 0) AS total_due",
        ],
        'employees' => [
            'table' => 'employees',
            'permission' => 'employees',
            'search' => ['name', 'phone'],
            'fields' => [
                'name' => ['name', 's'], 'phone' => ['phone', 's'], 'position' => ['position', 's'],
                'base_salary' => ['base_salary', 'n'], 'commission_rate' => ['commission_percentage', 'n'],
                'notes' => ['notes', 's'],
            ],
        ],
    ];
}

function master_data_quote(string $column): string
{
    return '"' . str_replace('"', '""', $column) . '"';
}

function master_data_value(string $type, $value)
{
    if ($type === 'n') {
        return ($value === '' || $value === null) ? 0 : (float) $value;
    }
    if ($type === 'i') {
        return ($value === '' || $value === null) ? null : (int) $value;
    }
    return trim((string) ($value ?? ''));
}

/** Returns true when it handled the request. */
function handle_master_data(PDO $pdo, string $entity, int $tenantId, string $method): bool
{
    $entities = master_data_entities();
    if (!isset($entities[$entity])) {
        return false;
    }
    $cfg = $entities[$entity];
    $table = $cfg['table'];

    if (!has_permission($cfg['permission'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'ليس لديك صلاحية']);
        return true;
    }

    if ($method === 'GET') {
        $select = ['t.id'];
        foreach ($cfg['fields'] as $clientField => [$column]) {
            $select[] = 't.' . master_data_quote($column) . ($column === $clientField ? '' : ' AS ' . master_data_quote($clientField));
        }
        if (!empty($cfg['extra_select'])) {
            $select[] = $cfg['extra_select'];
        }

        $where = ['t.tenant_id = ?', 't.is_active = 1'];
        $params = [$tenantId];
        $search = trim((string) ($_GET['search'] ?? ''));
        if ($search !== '') {
            $like = [];
            foreach ($cfg['search'] as $column) {
                $like[] = 't.' . master_data_quote($column) . ' ILIKE ?';
                $params[] = '%' . $search . '%';
            }
            $where[] = '(' . implode(' OR ', $like) . ')';
        }
        $whereSql = implode(' AND ', $where);

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 15;
        $offset = ($page - 1) * $perPage;

        $count = $pdo->prepare("SELECT COUNT(*) FROM {$table} t WHERE {$whereSql}");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $pdo->prepare('SELECT ' . implode(', ', $select) . " FROM {$table} t WHERE {$whereSql} ORDER BY t.id DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);
        jsonResponse(true, $stmt->fetchAll(), null, ['total' => $total, 'page' => $page, 'perPage' => $perPage]);
        return true;
    }

    $input = api_input();
    $id = (int) ($input['id'] ?? 0);

    if (($input['action_type'] ?? '') === 'delete') {
        $stmt = $pdo->prepare("UPDATE {$table} SET is_active = 0, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND tenant_id = ?");
        $stmt->execute([$id, $tenantId]);
        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            jsonResponse(false, null, 'السجل غير موجود');
            return true;
        }
        jsonResponse(true, null, null, ['message' => 'تم الحذف']);
        return true;
    }

    $columns = [];
    $values = [];
    foreach ($cfg['fields'] as $clientField => [$column, $type]) {
        if (!array_key_exists($clientField, $input)) {
            continue;
        }
        $columns[$column] = master_data_value($type, $input[$clientField]);
    }

    if ($id === 0 && (!isset($columns['name']) || $columns['name'] === '')) {
        http_response_code(422);
        jsonResponse(false, null, 'الاسم مطلوب');
        return true;
    }
    if (isset($columns['name']) && $columns['name'] === '') {
        http_response_code(422);
        jsonResponse(false, null, 'الاسم مطلوب');
        return true;
    }
    if ($entity === 'employees' && $id === 0 && trim((string) ($columns['phone'] ?? '')) === '') {
        http_response_code(422);
        jsonResponse(false, null, 'الجوال مطلوب');
        return true;
    }

    if ($id > 0) {
        if (!$columns) {
            jsonResponse(true, null, null, ['message' => 'لا تغييرات']);
            return true;
        }
        $sets = [];
        foreach ($columns as $column => $value) {
            $sets[] = master_data_quote($column) . ' = ?';
            $values[] = $value;
        }
        $values[] = $id;
        $values[] = $tenantId;
        $stmt = $pdo->prepare("UPDATE {$table} SET " . implode(', ', $sets) . ", updated_at = CURRENT_TIMESTAMP WHERE id = ? AND tenant_id = ? AND is_active = 1");
        $stmt->execute($values);
        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            jsonResponse(false, null, 'السجل غير موجود');
            return true;
        }
        jsonResponse(true, null, null, ['message' => 'تم التحديث', 'id' => $id]);
        return true;
    }

    $columns['tenant_id'] = $tenantId;
    $names = array_map('master_data_quote', array_keys($columns));
    $stmt = $pdo->prepare("INSERT INTO {$table} (" . implode(', ', $names) . ') VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ') RETURNING id');
    $stmt->execute(array_values($columns));
    jsonResponse(true, null, null, ['message' => 'تمت الإضافة', 'id' => (int) $stmt->fetchColumn()]);
    return true;
}
