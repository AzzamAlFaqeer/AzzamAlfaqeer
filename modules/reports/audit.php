<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/audit.php';
require_once __DIR__ . '/../../includes/report_print.php';

require_permission('reports');

function audit_report_label(string $value): string
{
    static $map = [
        'invoice_create' => 'إنشاء فاتورة',
        'customer_payment_add' => 'إضافة قبض',
        'customer_payment_reverse' => 'إلغاء قبض',
        'invoice_void' => 'إلغاء فاتورة',
        'purchase_add' => 'إضافة مشتريات',
        'purchase_void' => 'إلغاء مشتريات',
        'supplier_payment_add' => 'إضافة دفع',
        'supplier_payment_reverse' => 'إلغاء دفع',
        'expense_add' => 'إضافة مصروف',
        'expense_reverse' => 'إلغاء مصروف',
        'general_receipt_voucher_add' => 'إضافة سند قبض عام',
        'general_receipt_voucher_reverse' => 'إلغاء سند قبض عام',
        'general_payment_voucher_add' => 'إضافة سند دفع عام',
        'general_payment_voucher_reverse' => 'إلغاء سند دفع عام',
        'cash_network_transfer_add' => 'إضافة تحويل شبكات',
        'cash_network_transfer_reverse' => 'إلغاء تحويل شبكات',
        'employee_salary_pay' => 'دفع راتب',
        'employee_salary_reverse' => 'إلغاء راتب',
        'employee_advance_add' => 'إضافة سلفة',
        'employee_advance_reverse' => 'إلغاء سلفة',
        'employee_penalty_add' => 'إضافة خصم',
        'inventory_issue_add' => 'إضافة صرف مخزني',
        'purchase_payment_add' => 'إضافة دفع لمورد',
        'purchase_payment_reverse' => 'إلغاء دفع لمورد',
        'customer_batch_payment_add' => 'إضافة قبض مجمع',
        'supplier_add' => 'إضافة مورد',
        'supplier_update' => 'تعديل مورد',
        'customer_add' => 'إضافة عميل',
        'customer_update' => 'تعديل عميل',
        'customer_archive' => 'أرشفة عميل',
        'product_add' => 'إضافة منتج',
        'product_update' => 'تعديل منتج',
        'service_add' => 'إضافة خدمة',
        'service_update' => 'تعديل خدمة',
        'department_add' => 'إضافة قسم',
        'department_update' => 'تعديل قسم',
        'user_add' => 'إضافة مستخدم',
        'user_update' => 'تعديل مستخدم',
        'user_delete' => 'حذف مستخدم',
        'user_create' => 'إنشاء مستخدم',
        'user_password_reset' => 'إعادة تعيين كلمة مرور',
        'user_permissions_update' => 'تحديث صلاحيات',
    ];

    return $map[$value] ?? ($value !== '' ? $value : '-');
}

function audit_report_json_value(mixed $value): string
{
    if ($value === null || $value === '') {
        return '-';
    }

    if (is_string($value)) {
        $decoded = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: $value;
        }

        return $value;
    }

    return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '-';
}

function audit_report_text(string $escaped): string
{
    $decoded = json_decode('"' . $escaped . '"');
    return is_string($decoded) ? $decoded : $escaped;
}

function audit_report_json_decode_array(mixed $value): array
{
    if (!is_string($value) || trim($value) === '') {
        return [];
    }

    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : [];
}

function audit_report_excerpt(string $value, int $limit = 180): string
{
    $value = trim($value);
    if ($value === '') {
        return '-';
    }

    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($value, 'UTF-8') <= $limit) {
            return $value;
        }

        return mb_substr($value, 0, $limit, 'UTF-8') . '...';
    }

    if (strlen($value) <= $limit) {
        return $value;
    }

    return substr($value, 0, $limit) . '...';
}

function audit_report_date_sql(string $column): string
{
    return "DATE({$column})";
}

function audit_report_filters_url(array $filters, array $overrides = []): string
{
    $query = [
        'date_from' => $filters['date_from'],
        'date_to' => $filters['date_to'],
        'user_id' => $filters['user_id'] > 0 ? $filters['user_id'] : '',
        'action' => $filters['action'],
        'module' => $filters['module'],
        'entity_type' => $filters['entity_type'],
        'entity_id' => $filters['entity_id'] > 0 ? $filters['entity_id'] : '',
        'request_id' => $filters['request_id'],
        'search' => $filters['search'],
        'has_details' => $filters['has_details'] > 0 ? 1 : '',
        'no_details' => $filters['no_details'] > 0 ? 1 : '',
        'sort' => $filters['sort'],
        'per_page' => $filters['per_page'],
    ];

    foreach ($overrides as $key => $value) {
        $query[$key] = $value;
    }

    return 'audit.php?' . http_build_query($query);
}

function audit_report_entity_url(string $entityType, mixed $entityId): ?string
{
    $entityId = (int) $entityId;
    if ($entityId <= 0) {
        return null;
    }

    return match ($entityType) {
        'invoice' => '../invoices/view.php?id=' . $entityId,
        'purchase' => '../purchases/view.php?id=' . $entityId,
        'customer' => '../customers/index.php?edit=' . $entityId,
        'supplier' => '../suppliers/view.php?id=' . $entityId,
        'product' => '../products/index.php?edit=' . $entityId,
        'service' => '../services/index.php?edit=' . $entityId,
        'department' => '../services/departments.php?edit=' . $entityId,
        'employee' => '../employees/index.php?edit=' . $entityId,
        'user' => '../users/index.php?edit=' . $entityId,
        default => null,
    };
}

function audit_report_entity_url_from_row(array $row, string $entityType, mixed $entityId): ?string
{
    $directUrl = audit_report_entity_url($entityType, $entityId);
    if ($directUrl !== null) {
        return $directUrl;
    }

    $afterData = audit_report_json_decode_array($row['after_data'] ?? null);
    $beforeData = audit_report_json_decode_array($row['before_data'] ?? null);
    $data = $afterData !== [] ? $afterData : $beforeData;

    return match ($entityType) {
        'customer_payment' => !empty($data['invoice_id']) ? '../invoices/view.php?id=' . (int) $data['invoice_id'] : null,
        'supplier_payment' => !empty($data['supplier_id']) ? '../suppliers/view.php?id=' . (int) $data['supplier_id'] : null,
        'employee_advance', 'employee_penalty', 'employee_salary_payment' => !empty($data['employee_id']) ? '../employees/payroll.php?employee_id=' . (int) $data['employee_id'] : null,
        'cash_network_transfer' => '../expenses/transfers.php',
        'inventory_issue' => !empty($data['issue_id']) ? '../products/issues.php?issue_id=' . (int) $data['issue_id'] : '../products/issues.php',
        'purchase_payment' => !empty($data['purchase_id']) ? '../purchases/view.php?id=' . (int) $data['purchase_id'] : null,
        default => null,
    };
}

$pageTitle = 'سجل التدقيق';
$tenantId = current_tenant_id();
$auditTable = audit_activity_log_table($pdo);
$isPrintMode = is_report_print_mode();
$exportMode = trim((string) ($_GET['export'] ?? ''));
$isCsvExport = $exportMode === 'csv';
$isExcelExport = $exportMode === 'excel';

$filters = [
    'user_id' => max(0, (int) ($_GET['user_id'] ?? 0)),
    'action' => trim((string) ($_GET['action'] ?? '')),
    'module' => trim((string) ($_GET['module'] ?? '')),
    'entity_type' => trim((string) ($_GET['entity_type'] ?? '')),
    'entity_id' => max(0, (int) ($_GET['entity_id'] ?? 0)),
    'request_id' => trim((string) ($_GET['request_id'] ?? '')),
    'search' => trim((string) ($_GET['search'] ?? '')),
    'has_details' => isset($_GET['has_details']) && (string) $_GET['has_details'] !== '' ? 1 : 0,
    'no_details' => isset($_GET['no_details']) && (string) $_GET['no_details'] !== '' ? 1 : 0,
    'sort' => trim((string) ($_GET['sort'] ?? 'newest')),
    'per_page' => max(25, (int) ($_GET['per_page'] ?? 50)),
    'date_from' => trim((string) ($_GET['date_from'] ?? date('Y-m-01'))),
    'date_to' => trim((string) ($_GET['date_to'] ?? date('Y-m-d'))),
];

if ($filters['has_details'] > 0 && $filters['no_details'] > 0) {
    $filters['no_details'] = 0;
}

if (!in_array($filters['sort'], ['newest', 'oldest', 'user_asc', 'user_desc', 'action_asc', 'action_desc', 'module_asc', 'module_desc', 'entity_asc', 'entity_desc', 'request_asc', 'request_desc', 'ip_asc', 'ip_desc', 'description_asc', 'description_desc'], true)) {
    $filters['sort'] = 'newest';
}

if (!in_array($filters['per_page'], [25, 50, 100, 200], true)) {
    $filters['per_page'] = 50;
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = $isPrintMode ? 200 : $filters['per_page'];
$offset = ($page - 1) * $perPage;

$activeFiltersCount = 0;
$activeFiltersLabels = [];
$activeFilterResetValue = static function (string $key): int|string {
    return in_array($key, ['user_id', 'entity_id', 'has_details', 'no_details'], true) ? 0 : '';
};
foreach ([
    'user_id' => $filters['user_id'] > 0 ? audit_report_text('\u0627\u0644\u0645\u0633\u062a\u062e\u062f\u0645') : null,
    'action' => $filters['action'] !== '' ? audit_report_text('\u0627\u0644\u0639\u0645\u0644\u064a\u0629') : null,
    'module' => $filters['module'] !== '' ? audit_report_text('\u0627\u0644\u0648\u062d\u062f\u0629') : null,
    'entity_type' => $filters['entity_type'] !== '' ? audit_report_text('\u0646\u0648\u0639 \u0627\u0644\u0645\u0631\u062c\u0639') : null,
    'entity_id' => $filters['entity_id'] > 0 ? audit_report_text('\u0631\u0642\u0645 \u0627\u0644\u0645\u0631\u062c\u0639') : null,
    'request_id' => $filters['request_id'] !== '' ? audit_report_text('\u0631\u0642\u0645 \u0627\u0644\u0637\u0644\u0628') : null,
    'search' => $filters['search'] !== '' ? audit_report_text('\u0627\u0644\u0628\u062d\u062b') : null,
    'has_details' => $filters['has_details'] > 0 ? audit_report_text('\u0645\u0639 \u062a\u0641\u0627\u0635\u064a\u0644 \u0641\u0642\u0637') : null,
    'no_details' => $filters['no_details'] > 0 ? audit_report_text('\u0628\u062f\u0648\u0646 \u062a\u0641\u0627\u0635\u064a\u0644') : null,
    'date_from' => $filters['date_from'] !== '' ? audit_report_text('\u0645\u0646 \u0627\u0644\u062a\u0627\u0631\u064a\u062e') : null,
    'date_to' => $filters['date_to'] !== '' ? audit_report_text('\u0625\u0644\u0649 \u0627\u0644\u062a\u0627\u0631\u064a\u062e') : null,
] as $filterKey => $label) {
    if ($label !== null) {
        $activeFiltersLabels[$filterKey] = $label;
        $activeFiltersCount++;
    }
}

$users = [];
$rows = [];
$totalRows = 0;
$summary = [
    'events' => 0,
    'users' => 0,
    'actions' => 0,
];
$topModules = [];
$topActions = [];
$topUsers = [];
$topEntityTypes = [];
$visibleRowsCount = 0;
$fromSql = ' FROM ' . $auditTable . ' al LEFT JOIN users u ON u.id = al.user_id';
$whereSql = '';
$orderBySql = ' ORDER BY al.created_at DESC, al.id DESC';
$params = [];
$columnExists = static function (string $column) use ($pdo, $auditTable): bool {
    return audit_column_exists($pdo, $auditTable, $column);
};

try {
    if (tenant_table_exists($pdo, 'users')) {
        $usersSql = 'SELECT id, full_name, username FROM users';
        $usersParams = [];
        if (table_has_tenant($pdo, 'users')) {
            $usersSql .= ' WHERE tenant_id = ?';
            $usersParams[] = $tenantId;
        }
        $usersSql .= ' ORDER BY full_name ASC, id ASC';
        $usersStmt = $pdo->prepare($usersSql);
        $usersStmt->execute($usersParams);
        $users = $usersStmt->fetchAll();
    }

    $selectColumns = [
        'al.id',
        'al.tenant_id',
        'al.user_id',
        'al.action',
        'al.description',
        'al.ip_address',
        'al.user_agent',
        'al.created_at',
        'u.full_name AS full_name',
        'u.username AS username',
    ];

    foreach (['request_id', 'module', 'entity_type', 'entity_id', 'reason', 'before_data', 'after_data'] as $column) {
        if ($columnExists($column)) {
            $selectColumns[] = 'al.' . $column;
        }
    }

    $where = [];

    if ($columnExists('tenant_id')) {
        $where[] = 'al.tenant_id = ?';
        $params[] = $tenantId;
    }

    if ($filters['user_id'] > 0) {
        $where[] = 'al.user_id = ?';
        $params[] = $filters['user_id'];
    }

    if ($filters['action'] !== '') {
        $where[] = 'al.action LIKE ?';
        $params[] = '%' . $filters['action'] . '%';
    }

    if ($filters['module'] !== '' && $columnExists('module')) {
        $where[] = "COALESCE(al.module, '') LIKE ?";
        $params[] = '%' . $filters['module'] . '%';
    }

    if ($filters['entity_type'] !== '' && $columnExists('entity_type')) {
        $where[] = "COALESCE(al.entity_type, '') LIKE ?";
        $params[] = '%' . $filters['entity_type'] . '%';
    }

    if ($filters['entity_id'] > 0 && $columnExists('entity_id')) {
        $where[] = 'al.entity_id = ?';
        $params[] = $filters['entity_id'];
    }

    if ($filters['request_id'] !== '' && $columnExists('request_id')) {
        $where[] = "COALESCE(al.request_id, '') LIKE ?";
        $params[] = '%' . $filters['request_id'] . '%';
    }

    if ($filters['has_details'] > 0) {
        $detailsClauses = [];
        if ($columnExists('before_data')) {
            $detailsClauses[] = 'al.before_data IS NOT NULL';
        }
        if ($columnExists('after_data')) {
            $detailsClauses[] = 'al.after_data IS NOT NULL';
        }
        if ($columnExists('reason')) {
            $detailsClauses[] = "COALESCE(al.reason, '') <> ''";
        }
        if ($detailsClauses !== []) {
            $where[] = '(' . implode(' OR ', $detailsClauses) . ')';
        }
    }

    if ($filters['no_details'] > 0) {
        $noDetailsClauses = [];
        if ($columnExists('before_data')) {
            $noDetailsClauses[] = 'al.before_data IS NOT NULL';
        }
        if ($columnExists('after_data')) {
            $noDetailsClauses[] = 'al.after_data IS NOT NULL';
        }
        if ($columnExists('reason')) {
            $noDetailsClauses[] = "COALESCE(al.reason, '') <> ''";
        }
        if ($noDetailsClauses !== []) {
            $where[] = 'NOT (' . implode(' OR ', $noDetailsClauses) . ')';
        }
    }

    if ($filters['search'] !== '') {
        $searchExpr = implode(' || \' \' || ', array_filter([
            "COALESCE(al.action, '')",
            "COALESCE(al.description, '')",
            "COALESCE(al.ip_address, '')",
            "COALESCE(al.user_agent, '')",
            "COALESCE(u.full_name, '')",
            "COALESCE(u.username, '')",
            $columnExists('request_id') ? "COALESCE(al.request_id, '')" : null,
            $columnExists('module') ? "COALESCE(al.module, '')" : null,
            $columnExists('entity_type') ? "COALESCE(al.entity_type, '')" : null,
            $columnExists('reason') ? "COALESCE(al.reason, '')" : null,
            $columnExists('before_data') ? "COALESCE(CAST(al.before_data AS CHAR), '')" : null,
            $columnExists('after_data') ? "COALESCE(CAST(al.after_data AS CHAR), '')" : null,
        ]));
        if ($searchExpr !== '') {
            $where[] = '(' . $searchExpr . ') LIKE ?';
            $params[] = '%' . $filters['search'] . '%';
        }
    }

    if ($filters['date_from'] !== '' && $filters['date_to'] !== '' && $columnExists('created_at')) {
        $where[] = 'DATE(al.created_at) BETWEEN ? AND ?';
        $params[] = $filters['date_from'];
        $params[] = $filters['date_to'];
    }

    $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

    $countSql = 'SELECT COUNT(*)' . $fromSql . $whereSql;
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalRows = (int) $countStmt->fetchColumn();

    $orderBySql = match ($filters['sort']) {
        'oldest' => ' ORDER BY al.created_at ASC, al.id ASC',
        'user_asc' => ' ORDER BY COALESCE(u.full_name, u.username) ASC, al.created_at DESC, al.id DESC',
        'user_desc' => ' ORDER BY COALESCE(u.full_name, u.username) DESC, al.created_at DESC, al.id DESC',
        'action_asc' => ' ORDER BY al.action ASC, al.created_at DESC, al.id DESC',
        'action_desc' => ' ORDER BY al.action DESC, al.created_at DESC, al.id DESC',
        'module_asc' => " ORDER BY COALESCE(al.module, '') ASC, al.created_at DESC, al.id DESC",
        'module_desc' => " ORDER BY COALESCE(al.module, '') DESC, al.created_at DESC, al.id DESC",
        'entity_asc' => " ORDER BY COALESCE(al.entity_type, '') ASC, COALESCE(al.entity_id, 0) ASC, al.created_at DESC, al.id DESC",
        'entity_desc' => " ORDER BY COALESCE(al.entity_type, '') DESC, COALESCE(al.entity_id, 0) DESC, al.created_at DESC, al.id DESC",
        'request_asc' => " ORDER BY COALESCE(al.request_id, '') ASC, al.created_at DESC, al.id DESC",
        'request_desc' => " ORDER BY COALESCE(al.request_id, '') DESC, al.created_at DESC, al.id DESC",
        'ip_asc' => " ORDER BY COALESCE(al.ip_address, '') ASC, al.created_at DESC, al.id DESC",
        'ip_desc' => " ORDER BY COALESCE(al.ip_address, '') DESC, al.created_at DESC, al.id DESC",
        'description_asc' => " ORDER BY COALESCE(al.description, '') ASC, al.created_at DESC, al.id DESC",
        'description_desc' => " ORDER BY COALESCE(al.description, '') DESC, al.created_at DESC, al.id DESC",
        default => ' ORDER BY al.created_at DESC, al.id DESC',
    };

    $listSql = 'SELECT ' . implode(', ', $selectColumns) . $fromSql . $whereSql . $orderBySql . ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset;
    $listStmt = $pdo->prepare($listSql);
    $listStmt->execute($params);
    $rows = $listStmt->fetchAll();
    $visibleRowsCount = count($rows);

    $summaryStmt = $pdo->prepare('SELECT COUNT(*) AS events, COUNT(DISTINCT user_id) AS users, COUNT(DISTINCT action) AS actions' . $fromSql . $whereSql);
    $summaryStmt->execute($params);
    $summary = $summaryStmt->fetch() ?: $summary;

    if ($columnExists('module')) {
        $moduleSummarySql = "SELECT COALESCE(NULLIF(al.module, ''), '-') AS label, COUNT(*) AS total" . $fromSql . $whereSql . " GROUP BY COALESCE(NULLIF(al.module, ''), '-') ORDER BY total DESC, label ASC LIMIT 5";
        $moduleSummaryStmt = $pdo->prepare($moduleSummarySql);
        $moduleSummaryStmt->execute($params);
        $topModules = $moduleSummaryStmt->fetchAll();
    }

    $actionSummarySql = 'SELECT al.action AS label, COUNT(*) AS total' . $fromSql . $whereSql . ' GROUP BY al.action ORDER BY total DESC, label ASC LIMIT 5';
    $actionSummaryStmt = $pdo->prepare($actionSummarySql);
    $actionSummaryStmt->execute($params);
    $topActions = $actionSummaryStmt->fetchAll();

    $topUsersSql = "SELECT al.user_id, COALESCE(NULLIF(u.full_name, ''), NULLIF(u.username, ''), CONCAT('\u0645\u0633\u062a\u062e\u062f\u0645 #', al.user_id)) AS label, COUNT(*) AS total" . $fromSql . $whereSql . " GROUP BY al.user_id, COALESCE(NULLIF(u.full_name, ''), NULLIF(u.username, ''), CONCAT('\u0645\u0633\u062a\u062e\u062f\u0645 #', al.user_id)) ORDER BY total DESC, label ASC LIMIT 5";
    $topUsersStmt = $pdo->prepare($topUsersSql);
    $topUsersStmt->execute($params);
    $topUsers = $topUsersStmt->fetchAll();

    if ($columnExists('entity_type')) {
        $entityTypeSummarySql = "SELECT COALESCE(NULLIF(al.entity_type, ''), '-') AS label, COUNT(*) AS total" . $fromSql . $whereSql . " GROUP BY COALESCE(NULLIF(al.entity_type, ''), '-') ORDER BY total DESC, label ASC LIMIT 5";
        $entityTypeSummaryStmt = $pdo->prepare($entityTypeSummarySql);
        $entityTypeSummaryStmt->execute($params);
        $topEntityTypes = $entityTypeSummaryStmt->fetchAll();
    }
} catch (PDOException $e) {
    $error_message = $e->getMessage();
}

if ($isCsvExport || $isExcelExport) {
    $exportSelectColumns = [
        'al.created_at',
        'u.full_name AS user_name',
        'u.username',
        'al.action',
        'al.description',
        'al.ip_address',
        'al.user_agent',
    ];
    foreach (['request_id', 'module', 'entity_type', 'entity_id', 'reason', 'before_data', 'after_data'] as $column) {
        if ($columnExists($column)) {
            $exportSelectColumns[] = 'al.' . $column;
        }
    }

    $exportSql = 'SELECT ' . implode(', ', $exportSelectColumns) . $fromSql . $whereSql . $orderBySql;
    $exportStmt = $pdo->prepare($exportSql);
    $exportStmt->execute($params);
    $exportRows = $exportStmt->fetchAll();

    if (!headers_sent()) {
        if ($isExcelExport) {
            header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
            header('Content-Disposition: attachment; filename="audit-log-' . date('Ymd-His') . '.xls"');
        } else {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="audit-log-' . date('Ymd-His') . '.csv"');
        }
    }

    $out = fopen('php://output', 'wb');
    if ($out !== false) {
        $exportHeaders = ['created_at', 'user_name', 'username', 'action', 'action_label', 'description', 'module', 'entity_type', 'entity_id', 'request_id', 'reason', 'ip_address', 'user_agent', 'before_data', 'after_data'];
        if ($isExcelExport) {
            fwrite($out, implode("\t", $exportHeaders) . "\n");
        } else {
            fputcsv($out, $exportHeaders);
        }
        foreach ($exportRows as $row) {
            $userName = trim((string) ($row['user_name'] ?? ''));
            $username = trim((string) ($row['username'] ?? ''));
            $exportRow = [
                (string) ($row['created_at'] ?? ''),
                $userName,
                $username,
                (string) ($row['action'] ?? ''),
                audit_report_label((string) ($row['action'] ?? '')),
                (string) ($row['description'] ?? ''),
                (string) ($row['module'] ?? ''),
                (string) ($row['entity_type'] ?? ''),
                (string) ($row['entity_id'] ?? ''),
                (string) ($row['request_id'] ?? ''),
                (string) ($row['reason'] ?? ''),
                (string) ($row['ip_address'] ?? ''),
                (string) ($row['user_agent'] ?? ''),
                audit_report_json_value($row['before_data'] ?? null),
                audit_report_json_value($row['after_data'] ?? null),
            ];
            if ($isExcelExport) {
                $escaped = array_map(static function (string $value): string {
                    return str_replace(["\t", "\r", "\n"], [' ', ' ', ' '], $value);
                }, $exportRow);
                fwrite($out, implode("\t", $escaped) . "\n");
            } else {
                fputcsv($out, $exportRow);
            }
        }
        fclose($out);
    }
    exit;
}

$selectedUserLabel = $filters['user_id'] > 0 ? (string) $filters['user_id'] : '';
if ($selectedUserLabel !== '' && $users !== []) {
    foreach ($users as $user) {
        if ((int) $user['id'] === $filters['user_id']) {
            $selectedUserLabel = trim((string) $user['full_name']) !== ''
                ? (string) $user['full_name']
                : (string) ($user['username'] ?? $user['id']);
            break;
        }
    }
}

$printSubtitleParts = [];
if ($filters['date_from'] !== '' || $filters['date_to'] !== '') {
    $printSubtitleParts[] = trim($filters['date_from'] . ' - ' . $filters['date_to'], ' -');
}
if ($filters['has_details'] > 0) {
    $printSubtitleParts[] = audit_report_text('\u0645\u0639 \u062a\u0641\u0627\u0635\u064a\u0644 \u0641\u0642\u0637');
}
if ($filters['no_details'] > 0) {
    $printSubtitleParts[] = audit_report_text('\u0628\u062f\u0648\u0646 \u062a\u0641\u0627\u0635\u064a\u0644');
}
if ($filters['sort'] !== 'newest') {
    $printSubtitleParts[] = audit_report_text('\u0627\u0644\u062a\u0631\u062a\u064a\u0628') . ': ' . match ($filters['sort']) {
        'oldest' => audit_report_text('\u0627\u0644\u0623\u0642\u062f\u0645 \u0623\u0648\u0644\u064b\u0627'),
        'user_asc' => audit_report_text('\u0627\u0644\u0645\u0633\u062a\u062e\u062f\u0645\u0648\u0646') . ': ' . audit_report_text('\u062a\u0635\u0627\u0639\u062f\u064a'),
        'user_desc' => audit_report_text('\u0627\u0644\u0645\u0633\u062a\u062e\u062f\u0645\u0648\u0646') . ': ' . audit_report_text('\u062a\u0646\u0627\u0632\u0644\u064a'),
        'action_asc' => audit_report_text('\u0627\u0644\u0639\u0645\u0644\u064a\u0627\u062a') . ': ' . audit_report_text('\u062a\u0635\u0627\u0639\u062f\u064a'),
        'action_desc' => audit_report_text('\u0627\u0644\u0639\u0645\u0644\u064a\u0627\u062a') . ': ' . audit_report_text('\u062a\u0646\u0627\u0632\u0644\u064a'),
        'module_asc' => audit_report_text('\u0627\u0644\u0648\u062d\u062f\u0627\u062a') . ': ' . audit_report_text('\u062a\u0635\u0627\u0639\u062f\u064a'),
        'module_desc' => audit_report_text('\u0627\u0644\u0648\u062d\u062f\u0627\u062a') . ': ' . audit_report_text('\u062a\u0646\u0627\u0632\u0644\u064a'),
        'entity_asc' => audit_report_text('\u0627\u0644\u0645\u0631\u062c\u0639') . ': ' . audit_report_text('\u062a\u0635\u0627\u0639\u062f\u064a'),
        'entity_desc' => audit_report_text('\u0627\u0644\u0645\u0631\u062c\u0639') . ': ' . audit_report_text('\u062a\u0646\u0627\u0632\u0644\u064a'),
        'request_asc' => audit_report_text('\u0631\u0642\u0645 \u0627\u0644\u0637\u0644\u0628') . ': ' . audit_report_text('\u062a\u0635\u0627\u0639\u062f\u064a'),
        'request_desc' => audit_report_text('\u0631\u0642\u0645 \u0627\u0644\u0637\u0644\u0628') . ': ' . audit_report_text('\u062a\u0646\u0627\u0632\u0644\u064a'),
        'ip_asc' => 'IP: ' . audit_report_text('\u062a\u0635\u0627\u0639\u062f\u064a'),
        'ip_desc' => 'IP: ' . audit_report_text('\u062a\u0646\u0627\u0632\u0644\u064a'),
        'description_asc' => audit_report_text('\u0627\u0644\u0648\u0635\u0641') . ': ' . audit_report_text('\u062a\u0635\u0627\u0639\u062f\u064a'),
        'description_desc' => audit_report_text('\u0627\u0644\u0648\u0635\u0641') . ': ' . audit_report_text('\u062a\u0646\u0627\u0632\u0644\u064a'),
        default => audit_report_text('\u0627\u0644\u0623\u062d\u062f\u062b \u0623\u0648\u0644\u064b\u0627'),
    };
}
if ($filters['per_page'] !== 50) {
    $printSubtitleParts[] = audit_report_text('\u0644\u0643\u0644 \u0635\u0641\u062d\u0629') . ': ' . (int) $filters['per_page'];
}
if ($totalRows > 0) {
    $printSubtitleParts[] = audit_report_text('\u0627\u0644\u0633\u062c\u0644\u0627\u062a \u0627\u0644\u0645\u0639\u0631\u0648\u0636\u0629') . ': ' . (int) $visibleRowsCount . ' ' . audit_report_text('\u0645\u0646') . ' ' . (int) $totalRows;
}
if ($filters['user_id'] > 0) {
    $printSubtitleParts[] = audit_report_text('\u0627\u0644\u0645\u0633\u062a\u062e\u062f\u0645 \u0627\u0644\u0645\u062d\u062f\u062f') . ': ' . $selectedUserLabel;
}
if ($filters['action'] !== '') {
    $printSubtitleParts[] = audit_report_text('\u0627\u0644\u0641\u0644\u0627\u062a\u0631 \u0627\u0644\u0646\u0634\u0637\u0629') . ': ' . (int) $activeFiltersCount;
    $printSubtitleParts[] = audit_report_text('\u0627\u0644\u0639\u0645\u0644\u064a\u0629') . ': ' . $filters['action'];
}
$printSubtitle = $printSubtitleParts !== [] ? implode(' | ', $printSubtitleParts) : audit_report_text('\u0633\u062c\u0644 \u0627\u0644\u062a\u062f\u0642\u064a\u0642');

if ($isPrintMode) {
    render_report_print_header($pageTitle, $printSubtitle, [
        'compact' => true,
        'page_margin' => '5mm',
        'show_toolbar' => false,
        'pdf_filename' => 'audit-log-' . date('Ymd-His') . '.pdf',
    ]);
} else {
    include __DIR__ . '/../../includes/header.php';
}
include __DIR__ . '/audit_view.php';
include __DIR__ . '/../../includes/footer.php';
?>
