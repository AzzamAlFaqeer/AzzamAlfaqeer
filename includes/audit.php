<?php

require_once __DIR__ . '/tenant.php';

function current_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function audit_request_id(): string
{
    static $requestId = null;

    if (is_string($requestId) && $requestId !== '') {
        return $requestId;
    }

    $candidate = trim((string) ($_SERVER['HTTP_X_REQUEST_ID'] ?? ''));
    if ($candidate !== '') {
        $candidate = preg_replace('/[^A-Za-z0-9_.:-]/', '', $candidate) ?? '';
    }

    if ($candidate === '') {
        try {
            $candidate = bin2hex(random_bytes(16));
        } catch (Throwable $e) {
            $candidate = uniqid('req_', true);
        }
    }

    $requestId = $candidate;
    return $requestId;
}

function audit_context(array $overrides = []): array
{
    $base = [
        'tenant_id' => current_tenant_id(),
        'user_id' => current_user_id(),
        'request_id' => audit_request_id(),
        'module' => trim((string) ($_SERVER['REQUEST_URI'] ?? '')),
        'action' => trim((string) ($_SERVER['REQUEST_METHOD'] ?? '')),
        'ip_address' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        'user_agent' => (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
        'reason' => '',
        'entity_type' => '',
        'entity_id' => null,
        'related_entity_type' => '',
        'related_entity_id' => null,
        'reversal_reason' => '',
        'before_data' => null,
        'after_data' => null,
    ];

    return array_merge($base, $overrides);
}

function audit_column_exists(PDO $pdo, string $tableName, string $columnName): bool
{
    static $cache = [];
    $key = $tableName . '.' . $columnName;

    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.columns
        WHERE table_schema = current_schema() AND table_name = ? AND column_name = ?
    ");
    $stmt->execute([$tableName, $columnName]);

    return $cache[$key] = ((int) $stmt->fetchColumn() > 0);
}

function audit_activity_log_table(PDO $pdo): string
{
    static $table = null;

    if (is_string($table) && $table !== '') {
        return $table;
    }

    $table = 'activity_log';
    try {
        $stmt = $pdo->query("SELECT to_regclass('activity_logs')");
        if ($stmt && (string) $stmt->fetchColumn() !== '') {
            $table = 'activity_logs';
        }
    } catch (Throwable $e) {
        $table = 'activity_log';
    }

    return $table;
}

function audit_encode_value(mixed $value): ?string
{
    if ($value === null) {
        return null;
    }

    $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encoded === false && is_scalar($value)) {
        $encoded = json_encode((string) $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    return $encoded === false ? null : $encoded;
}

function audit_event(PDO $pdo, string $action, string $details = '', array $context = []): void
{
    if (trim($action) === '') {
        return;
    }

    $context = audit_context($context);
    if (empty($context['before_data']) && !empty($context['after_data']) && is_array($context['after_data'])) {
        $snapshotFields = [
            'general_receipt_voucher_add' => ['customer_id', 'customer_name', 'total_amount', 'invoices_count'],
            'general_payment_voucher_add' => ['account_id', 'account_name', 'payee_name', 'amount', 'payment_method'],
            'cash_network_transfer_add' => ['transfer_date', 'amount', 'received_by_name'],
            'employee_penalty_add' => ['employee_id', 'employee_name', 'penalty_date', 'penalty_type', 'amount'],
            'employee_advance_add' => ['employee_id', 'employee_name', 'advance_date', 'amount', 'payment_method'],
            'employee_salary_pay' => ['employee_id', 'employee_name', 'month', 'gross_amount', 'net_amount', 'open_advances'],
            'expense_add' => ['category_id', 'category_name', 'amount', 'expense_date', 'payment_method'],
        ];

        if (array_key_exists($action, $snapshotFields)) {
            $derived = [];
            foreach ($snapshotFields[$action] as $field) {
                if (array_key_exists($field, $context['after_data'])) {
                    $derived[$field] = $context['after_data'][$field];
                }
            }
            if ($derived !== []) {
                $context['before_data'] = $derived;
            }
        }
    }

    $userId = (int) ($context['user_id'] ?? 0);
    if ($userId <= 0) {
        return;
    }

    $tenantId = (int) ($context['tenant_id'] ?? current_tenant_id());
    if ($tenantId <= 0) {
        $tenantId = tenant_default_id();
    }

    $table = audit_activity_log_table($pdo);
    $ipAddress = (string) ($context['ip_address'] ?? '');
    $userAgent = (string) ($context['user_agent'] ?? '');
    $requestId = trim((string) ($context['request_id'] ?? audit_request_id()));
    $module = trim((string) ($context['module'] ?? ''));
    $entityType = trim((string) ($context['entity_type'] ?? ''));
    $entityId = $context['entity_id'] ?? null;
    $reason = trim((string) ($context['reason'] ?? ''));
    if (trim((string) ($context['related_entity_type'] ?? '')) === '' && preg_match('/_(reverse|void)$/', $action) === 1) {
        if ($entityType !== '') {
            $context['related_entity_type'] = $entityType;
        }
        if ($entityId !== null && $entityId !== '') {
            $context['related_entity_id'] = (int) $entityId;
        }
        if ($reason !== '') {
            $context['reversal_reason'] = $reason;
        }
    }
    $relatedEntityType = trim((string) ($context['related_entity_type'] ?? ''));
    $relatedEntityId = $context['related_entity_id'] ?? null;
    $reversalReason = trim((string) ($context['reversal_reason'] ?? ''));
    $beforeData = audit_encode_value($context['before_data'] ?? null);
    $afterData = audit_encode_value($context['after_data'] ?? null);

    $description = trim($details);
    if ($description === '') {
        $description = $action;
        if ($entityType !== '') {
            $description .= ' | ' . $entityType;
        }
        if ($reason !== '') {
            $description .= ' | ' . $reason;
        }
    }

    try {
        $columns = [];
        $values = [];

        $columns[] = 'tenant_id';
        $values[] = $tenantId;
        $columns[] = 'user_id';
        $values[] = $userId;
        $columns[] = 'action';
        $values[] = $action;
        $columns[] = 'description';
        $values[] = $description;
        $columns[] = 'ip_address';
        $values[] = $ipAddress;
        $columns[] = 'user_agent';
        $values[] = $userAgent;

        if (audit_column_exists($pdo, $table, 'request_id')) {
            $columns[] = 'request_id';
            $values[] = $requestId;
        }

        if (audit_column_exists($pdo, $table, 'module')) {
            $columns[] = 'module';
            $values[] = $module !== '' ? $module : null;
        }

        if (audit_column_exists($pdo, $table, 'entity_type')) {
            $columns[] = 'entity_type';
            $values[] = $entityType !== '' ? $entityType : null;
        }

        if (audit_column_exists($pdo, $table, 'entity_id')) {
            $columns[] = 'entity_id';
            $values[] = $entityId !== null && $entityId !== '' ? (int) $entityId : null;
        }

        if (audit_column_exists($pdo, $table, 'reason')) {
            $columns[] = 'reason';
            $values[] = $reason !== '' ? $reason : null;
        }

        if (audit_column_exists($pdo, $table, 'related_entity_type')) {
            $columns[] = 'related_entity_type';
            $values[] = $relatedEntityType !== '' ? $relatedEntityType : null;
        }

        if (audit_column_exists($pdo, $table, 'related_entity_id')) {
            $columns[] = 'related_entity_id';
            $values[] = $relatedEntityId !== null && $relatedEntityId !== '' ? (int) $relatedEntityId : null;
        }

        if (audit_column_exists($pdo, $table, 'reversal_reason')) {
            $columns[] = 'reversal_reason';
            $values[] = $reversalReason !== '' ? $reversalReason : null;
        }

        if (audit_column_exists($pdo, $table, 'before_data')) {
            $columns[] = 'before_data';
            $values[] = $beforeData;
        }

        if (audit_column_exists($pdo, $table, 'after_data')) {
            $columns[] = 'after_data';
            $values[] = $afterData;
        }

        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $sql = "INSERT INTO {$table} (" . implode(', ', $columns) . ") VALUES ({$placeholders})";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
    } catch (Throwable $e) {
        // Audit must never block the business flow.
    }
}

function audit_entity_change(PDO $pdo, string $entityType, int $entityId, string $action, array $before = [], array $after = [], string $details = '', array $context = []): void
{
    $context['entity_type'] = $entityType;
    $context['entity_id'] = $entityId;
    $context['before_data'] = $before;
    $context['after_data'] = $after;
    audit_event($pdo, $action, $details, $context);
}
