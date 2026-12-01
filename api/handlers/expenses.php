<?php
/**
 * Expense endpoints: list, create and reversal. Expenses are never edited in place;
 * a reversal posts the opposite journal entry and marks the expense void.
 */

function api_expense_category_id(PDO $pdo, int $tenantId, array $input): int
{
    $categoryId = (int) ($input['category_id'] ?? 0);
    if ($categoryId > 0) {
        return $categoryId;
    }

    // The React form sends a category name or slug instead of an id.
    $name = trim((string) ($input['category'] ?? ''));
    if ($name === '') {
        return 0;
    }
    $find = $pdo->prepare('SELECT id FROM expense_categories WHERE tenant_id = ? AND (name = ? OR name_en = ?) ORDER BY id LIMIT 1');
    $find->execute([$tenantId, $name, $name]);
    $found = $find->fetchColumn();
    if ($found) {
        return (int) $found;
    }

    $insert = $pdo->prepare('INSERT INTO expense_categories (tenant_id, name, name_en) VALUES (?, ?, ?)');
    $insert->execute([$tenantId, $name, $name]);
    return (int) $pdo->lastInsertId();
}

function api_expenses(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('expenses');

    if ($method === 'GET') {
        return api_expenses_list($pdo, $tenantId, $query);
    }

    $type = (string) ($input['action_type'] ?? ($query['action_type'] ?? 'add'));
    $userId = api_session_user_id();
    $id = (int) ($input['id'] ?? ($query['id'] ?? 0));

    switch ($type) {
        case 'add':
            if ($id > 0) {
                throw new ApiHttpException(405, 'المصروفات لا تعدل بعد تسجيلها: اعكس المصروف وسجل مصروفًا جديدًا.');
            }
            $result = record_expense_transaction($pdo, [
                'tenant_id' => $tenantId,
                'category_id' => api_expense_category_id($pdo, $tenantId, $input),
                'amount' => $input['amount'] ?? 0,
                'expense_date' => $input['expense_date'] ?? date('Y-m-d'),
                'description' => $input['description'] ?? '',
                'reference_number' => $input['reference_number'] ?? '',
                'payment_method' => $input['payment_method'] ?? 'cash',
                'paid_by' => $userId,
                'created_by' => $userId,
            ]);
            return api_ok($result, ['message' => 'تم إضافة المصروف'], 201);

        case 'delete':
        case 'reverse':
            if ($id <= 0) {
                throw new ApiHttpException(422, 'رقم المصروف مطلوب.');
            }
            $result = reverse_expense_transaction($pdo, $id, api_reason($input, 'عكس عبر الواجهة'), $userId);
            return api_ok($result, ['message' => 'تم عكس المصروف']);
    }

    throw new ApiHttpException(400, 'إجراء غير صالح: ' . $type);
}

function api_expenses_list(PDO $pdo, int $tenantId, array $query): array
{
    $where = ['e.tenant_id = ?'];
    $params = [$tenantId];

    $search = trim((string) ($query['search'] ?? ''));
    if ($search !== '') {
        $where[] = '(e.description ILIKE ? OR ec.name ILIKE ? OR e.reference_number ILIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like);
    }
    if (trim((string) ($query['date_from'] ?? '')) !== '') {
        $where[] = 'e.expense_date >= ?';
        $params[] = api_date($query, 'date_from', '');
    }
    if (trim((string) ($query['date_to'] ?? '')) !== '') {
        $where[] = 'e.expense_date <= ?';
        $params[] = api_date($query, 'date_to', '');
    }
    if (empty($query['include_void'])) {
        $where[] = 'COALESCE(e.is_void, 0) = 0';
    }

    $whereSql = implode(' AND ', $where);
    $from = 'FROM expenses e LEFT JOIN expense_categories ec ON ec.id = e.category_id AND ec.tenant_id = e.tenant_id';

    $count = $pdo->prepare("SELECT COUNT(*) {$from} WHERE {$whereSql}");
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    $sum = $pdo->prepare("SELECT COALESCE(SUM(e.amount), 0) {$from} WHERE {$whereSql}");
    $sum->execute($params);
    $sumAmount = (float) $sum->fetchColumn();

    [$page, $perPage, $offset] = api_page($query);
    $stmt = $pdo->prepare("SELECT e.id, e.category_id, ec.name AS category, e.description, e.amount, e.expense_date, e.payment_method, e.reference_number, e.is_void {$from} WHERE {$whereSql} ORDER BY e.expense_date DESC, e.id DESC LIMIT {$perPage} OFFSET {$offset}");
    $stmt->execute($params);

    return api_ok($stmt->fetchAll(PDO::FETCH_ASSOC), ['total' => $total, 'page' => $page, 'perPage' => $perPage, 'sum' => number_format($sumAmount, 2, '.', '')]);
}
