<?php
header('Location: /car_detailing_system/super_admin/tenants.php');
exit;

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/functions.php';

require_super_admin();

function platform_table_exists(PDO $pdo, string $tableName): bool
{
    return auth_table_exists($pdo, $tableName);
}

function platform_column_exists(PDO $pdo, string $tableName, string $columnName): bool
{
    return function_exists('tenant_column_exists') && tenant_column_exists($pdo, $tableName, $columnName);
}

function platform_view_exists(PDO $pdo, string $viewName): bool
{
    static $cache = [];
    $cacheKey = $viewName;
    if (array_key_exists($cacheKey, $cache)) {
        return $cache[$cacheKey];
    }

    $databaseName = (string) $pdo->query('SELECT current_schema()')->fetchColumn();
    if ($databaseName === '') {
        return $cache[$cacheKey] = false;
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.VIEWS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
    $stmt->execute([$databaseName, $viewName]);
    return $cache[$cacheKey] = ((int) $stmt->fetchColumn() > 0);
}

function platform_schema_sql(): string
{
    static $schemaSql = null;
    if ($schemaSql !== null) {
        return $schemaSql;
    }

    $path = __DIR__ . '/../../../config/database.sql';
    if (!is_file($path)) {
        throw new RuntimeException('ظ…ظ„ظپ database.sql ط؛ظٹط± ظ…ظˆط¬ظˆط¯طŒ ظˆظ„ط§ ظٹظ…ظƒظ† ط¥ظƒظ…ط§ظ„ ط§ظ„طھظ‡ظٹط¦ط© ط§ظ„طھظ„ظ‚ط§ط¦ظٹط©.');
    }

    $schemaSql = (string) file_get_contents($path);
    if ($schemaSql === '') {
        throw new RuntimeException('ظ…ظ„ظپ database.sql ظپط§ط±ط؛ ط£ظˆ ط؛ظٹط± ظ‚ط§ط¨ظ„ ظ„ظ„ظ‚ط±ط§ط،ط©.');
    }

    return $schemaSql;
}

function platform_extract_create_table_sql(string $schemaSql, string $tableName): ?string
{
    $pattern = '/CREATE\s+TABLE\s+`?' . preg_quote($tableName, '/') . '`?\s*\(.*?\)\s*;?/si';
    if (preg_match($pattern, $schemaSql, $matches)) {
        return $matches[0];
    }

    return null;
}

function platform_extract_create_view_sql(string $schemaSql, string $viewName): ?string
{
    $pattern = '/CREATE\s+VIEW\s+`?' . preg_quote($viewName, '/') . '`?\s+AS\s+.*?;/si';
    if (preg_match($pattern, $schemaSql, $matches)) {
        return $matches[0];
    }

    return null;
}

function platform_fallback_create_table_sql(string $tableName): ?string
{
    $fallbackTables = [
        'system_backups' => "
            CREATE TABLE system_backups (
                id BIGSERIAL NOT NULL,
                tenant_id INTEGER DEFAULT NULL,
                backup_name VARCHAR(255) NOT NULL,
                backup_type VARCHAR(16) NOT NULL DEFAULT 'manual',
                file_path VARCHAR(255) NOT NULL,
                file_size BIGINT NOT NULL DEFAULT 0,
                checksum_sha1 CHAR(40) DEFAULT NULL,
                includes_uploads SMALLINT NOT NULL DEFAULT 1,
                status VARCHAR(30) NOT NULL DEFAULT 'ready',
                notes VARCHAR(255) DEFAULT NULL,
                created_by INTEGER DEFAULT NULL,
                restored_by INTEGER DEFAULT NULL,
                restored_at TIMESTAMP DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            )
        ",
        'employee_salary_advance_settlements' => "
            CREATE TABLE employee_salary_advance_settlements (
                id BIGSERIAL NOT NULL,
                tenant_id INTEGER NOT NULL DEFAULT 1,
                salary_payment_id INTEGER NOT NULL,
                advance_id INTEGER NOT NULL,
                amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            )
        ",
        'employee_salary_penalty_settlements' => "
            CREATE TABLE employee_salary_penalty_settlements (
                id BIGSERIAL NOT NULL,
                tenant_id INTEGER NOT NULL DEFAULT 1,
                salary_payment_id INTEGER NOT NULL,
                penalty_id INTEGER NOT NULL,
                amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            )
        ",
    ];

    if (!array_key_exists($tableName, $fallbackTables)) {
        return null;
    }

    return trim($fallbackTables[$tableName]);
}

function platform_required_tables(): array
{
    return [
        'customer_cars',
        'employees',
        'suppliers',
        'services',
        'products',
        'expense_categories',
        'accounts',
        'invoices',
        'invoice_items',
        'stock_movements',
        'inventory_issues',
        'inventory_issue_items',
        'customer_payments',
        'receipt_vouchers',
        'purchases',
        'purchase_items',
        'supplier_payments',
        'payment_vouchers',
        'expenses',
        'general_receipt_vouchers',
        'general_payment_vouchers',
        'user_permissions',
        'user_permission_audit',
        'cash_network_transfers',
        'employee_commissions',
        'employee_advances',
        'employee_salary_payments',
        'employee_penalties',
        'journal_entries',
        'journal_entry_lines',
        'activity_log',
        'user_account_audit',
        'institution_settings',
        'system_backups',
        'employee_salary_advance_settlements',
        'employee_salary_penalty_settlements',
    ];
}

function platform_required_views(): array
{
    return [
        'customer_reports' => ['customers', 'invoices'],
        'customer_payment_tracking' => ['customers', 'customer_payments'],
    ];
}

function ensure_platform_operational_schema(PDO $pdo): array
{
    $schemaSql = platform_schema_sql();
    $createdTables = [];
    $createdViews = [];
    $skippedTables = [];

    foreach (platform_required_tables() as $tableName) {
        if (platform_table_exists($pdo, $tableName)) {
            continue;
        }

        $createSql = platform_extract_create_table_sql($schemaSql, $tableName);
        if ($createSql === null) {
            $createSql = platform_fallback_create_table_sql($tableName);
        }

        if ($createSql === null) {
            $skippedTables[] = $tableName;
            continue;
        }

        $pdo->exec($createSql);
        $createdTables[] = $tableName;
    }

    foreach (platform_required_views() as $viewName => $dependencies) {
        if (platform_view_exists($pdo, $viewName)) {
            continue;
        }

        $ready = true;
        foreach ($dependencies as $tableName) {
            if (!platform_table_exists($pdo, $tableName)) {
                $ready = false;
                break;
            }
        }
        if (!$ready) {
            continue;
        }

        $createSql = platform_extract_create_view_sql($schemaSql, $viewName);
        if ($createSql === null) {
            continue;
        }

        $pdo->exec($createSql);
        $createdViews[] = $viewName;
    }

    return [
        'tables' => $createdTables,
        'views' => $createdViews,
        'skipped_tables' => $skippedTables,
    ];
}

function seed_tenant_reference_data(PDO $pdo, int $tenantId): array
{
    $seeded = [
        'accounts' => 0,
        'expense_categories' => 0,
    ];

    if (platform_table_exists($pdo, 'expense_categories') && platform_column_exists($pdo, 'expense_categories', 'tenant_id')) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM expense_categories WHERE tenant_id = ?');
        $stmt->execute([$tenantId]);
        if ((int) $stmt->fetchColumn() === 0) {
            $categories = [
                ['ط¥ظٹط¬ط§ط±ط§طھ', 'Rent', 'ظ…طµط§ط±ظٹظپ ط§ظ„ط¥ظٹط¬ط§ط±'],
                ['ظƒظ‡ط±ط¨ط§ط،', 'Electricity', 'ظ…طµط§ط±ظٹظپ ط§ظ„ظƒظ‡ط±ط¨ط§ط،'],
                ['ظ…ظٹط§ظ‡', 'Water', 'ظ…طµط§ط±ظٹظپ ط§ظ„ظ…ظٹط§ظ‡'],
                ['ط¥ظ†طھط±ظ†طھ', 'Internet', 'ظ…طµط§ط±ظٹظپ ط§ظ„ط¥ظ†طھط±ظ†طھ'],
                ['ط±ظˆط§طھط¨', 'Salaries', 'ط±ظˆط§طھط¨ ط§ظ„ظ…ظˆط¸ظپظٹظ† ط§ظ„ط£ط³ط§ط³ظٹط©'],
                ['طµظٹط§ظ†ط©', 'Maintenance', 'طµظٹط§ظ†ط© ط§ظ„ظ…ط¹ط¯ط§طھ ظˆط§ظ„طھط¬ظ‡ظٹط²ط§طھ'],
                ['ظ…ظˆط§ط¯ طھط´ط؛ظٹظ„ظٹط©', 'Operating Supplies', 'ظ…ظˆط§ط¯ ط§ظ„طھط´ط؛ظٹظ„ ظˆط§ظ„ط§ط³طھظ‡ظ„ط§ظƒ'],
                ['ظ†ظ‚ظ„ ظˆظ…ظˆط§طµظ„ط§طھ', 'Transportation', 'ظ†ظپظ‚ط§طھ ط§ظ„ظ†ظ‚ظ„ ظˆط§ظ„ظ…ظˆط§طµظ„ط§طھ'],
                ['ط£ط®ط±ظ‰', 'Others', 'ظ…طµط±ظˆظپط§طھ ظ…طھظ†ظˆط¹ط©'],
            ];
            $insertCategory = $pdo->prepare('INSERT INTO expense_categories (tenant_id, name, name_en, description, is_active) VALUES (?, ?, ?, ?, 1)');
            foreach ($categories as $category) {
                $insertCategory->execute([$tenantId, $category[0], $category[1], $category[2]]);
                $seeded['expense_categories']++;
            }
        }
    }

    if (platform_table_exists($pdo, 'accounts') && platform_column_exists($pdo, 'accounts', 'tenant_id')) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM accounts WHERE tenant_id = ?');
        $stmt->execute([$tenantId]);
        if ((int) $stmt->fetchColumn() === 0) {
            $accounts = [
                ['1000', 'الصندوق', 'asset'],
                ['1010', 'البنك / الشبكة', 'asset'],
                ['1100', 'ذمم العملاء', 'asset'],
                ['1200', 'المخزون', 'asset'],
                ['1200-AD', 'مجمع الإهلاك', 'asset'],
                ['1300', 'سلف الموظفين', 'asset'],
                ['1500', 'الأصول الثابتة', 'asset'],
                ['2100', 'ذمم الموردين', 'liability'],
                ['2200', 'مستحقات الرواتب', 'liability'],
                ['3000', 'حقوق الملكية', 'equity'],
                ['4000', 'إيرادات الخدمات', 'revenue'],
                ['4010', 'إيرادات المنتجات', 'revenue'],
                ['5000', 'تكلفة المواد المستهلكة', 'expense'],
                ['5100', 'مصروفات الرواتب', 'expense'],
                ['5200', 'مصروفات تشغيلية', 'expense'],
            ];
            $insertAccount = $pdo->prepare('INSERT INTO accounts (tenant_id, account_code, account_name, account_type, is_system, is_active) VALUES (?, ?, ?, ?, 1, 1)');
            foreach ($accounts as $account) {
                $insertAccount->execute([$tenantId, $account[0], $account[1], $account[2]]);
                $seeded['accounts']++;
            }
        }
    }

    return $seeded;
}

function platform_missing_table_count(PDO $pdo): int
{
    $count = 0;
    foreach (platform_required_tables() as $tableName) {
        if (!platform_table_exists($pdo, $tableName)) {
            $count++;
        }
    }
    return $count;
}

function create_tenant_bundle(PDO $pdo, array $payload): array
{
    if (!platform_table_exists($pdo, 'tenants')) {
        throw new RuntimeException('ط¬ط¯ظˆظ„ ط§ظ„ظ…ط¤ط³ط³ط§طھ ط؛ظٹط± ظ…ظˆط¬ظˆط¯. ظ†ظپط° ظ…ظ„ظپ ظ‚ط§ط¹ط¯ط© ط§ظ„ط¨ظٹط§ظ†ط§طھ ط§ظ„ظ…ط­ط¯ط« ط£ظˆظ„ظ‹ط§.');
    }

    if (!platform_table_exists($pdo, 'users')) {
        throw new RuntimeException('ط¬ط¯ظˆظ„ ط§ظ„ظ…ط³طھط®ط¯ظ…ظٹظ† ط؛ظٹط± ظ…ظˆط¬ظˆط¯. ظ„ط§ ظٹظ…ظƒظ† ظ…طھط§ط¨ط¹ط© طھظ‡ظٹط¦ط© ط§ظ„ظ…ط¤ط³ط³ط©.');
    }

    if (!platform_table_exists($pdo, 'customers')) {
        throw new RuntimeException('ط¬ط¯ظˆظ„ ط§ظ„ط¹ظ…ظ„ط§ط، ط؛ظٹط± ظ…ظˆط¬ظˆط¯. ظ„ط§ ظٹظ…ظƒظ† طھظ‡ظٹط¦ط© ط§ظ„ط¨ظٹط§ظ†ط§طھ ط§ظ„ط§ظپطھط±ط§ط¶ظٹط©.');
    }

    $schemaProvision = ensure_platform_operational_schema($pdo);

    $tenantName = trim((string) ($payload['tenant_name'] ?? ''));
    $tenantSlug = strtolower(trim((string) ($payload['tenant_slug'] ?? '')));
    $tenantStatus = in_array(($payload['tenant_status'] ?? 'active'), ['active', 'inactive'], true) ? $payload['tenant_status'] : 'active';

    $adminFullName = trim((string) ($payload['admin_full_name'] ?? ''));
    $adminUsername = trim((string) ($payload['admin_username'] ?? ''));
    $adminEmail = trim((string) ($payload['admin_email'] ?? ''));
    $adminPassword = (string) ($payload['admin_password'] ?? '');

    if ($tenantName === '') {
        throw new InvalidArgumentException('ط§ط³ظ… ط§ظ„ظ…ط¤ط³ط³ط© ظ…ط·ظ„ظˆط¨.');
    }
    if ($tenantSlug === '') {
        throw new InvalidArgumentException('ظ…ط¹ط±ظپ ط±ط§ط¨ط· ط§ظ„ظ…ط¤ط³ط³ط© ظ…ط·ظ„ظˆط¨.');
    }
    if (!preg_match('/^[a-z0-9][a-z0-9\-]{1,48}[a-z0-9]$/', $tenantSlug)) {
        throw new InvalidArgumentException('ظ…ط¹ط±ظپ ط§ظ„ط±ط§ط¨ط· ظٹط¬ط¨ ط£ظ† ظٹظƒظˆظ† ط¨ط­ط±ظˆظپ ط¥ظ†ط¬ظ„ظٹط²ظٹط© طµط؛ظٹط±ط© ظˆط£ط±ظ‚ط§ظ… ظˆط´ط±ط·ط© ظپظ‚ط·.');
    }
    if ($adminFullName === '') {
        throw new InvalidArgumentException('ط§ط³ظ… ظ…ط¯ظٹط± ط§ظ„ظ…ط¤ط³ط³ط© ظ…ط·ظ„ظˆط¨.');
    }
    if ($adminUsername === '') {
        throw new InvalidArgumentException('ط§ط³ظ… ظ…ط³طھط®ط¯ظ… ط§ظ„ظ…ط¯ظٹط± ظ…ط·ظ„ظˆط¨.');
    }
    if ($adminPassword === '' || strlen($adminPassword) < 8) {
        throw new InvalidArgumentException('ظƒظ„ظ…ط© ظ…ط±ظˆط± ط§ظ„ظ…ط¯ظٹط± ظٹط¬ط¨ ط£ظ„ط§ طھظ‚ظ„ ط¹ظ† 8 ط£ط­ط±ظپ.');
    }

    $stmt = $pdo->prepare('SELECT id FROM tenants WHERE slug = ? LIMIT 1');
    $stmt->execute([$tenantSlug]);
    if ($stmt->fetchColumn()) {
        throw new RuntimeException('ظ…ط¹ط±ظپ ط§ظ„ط±ط§ط¨ط· ظ…ط³طھط®ط¯ظ… ظ…ط³ط¨ظ‚ظ‹ط§ ظ„ظ…ط¤ط³ط³ط© ط£ط®ط±ظ‰.');
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO tenants (name, slug, status, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())');
        $stmt->execute([$tenantName, $tenantSlug, $tenantStatus]);
        $tenantId = (int) $pdo->lastInsertId();

        if (platform_table_exists($pdo, 'institution_settings') && platform_column_exists($pdo, 'institution_settings', 'tenant_id')) {
            $stmt = $pdo->prepare('INSERT INTO institution_settings (tenant_id, shop_name_ar, shop_name_en, address_ar, address_en) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$tenantId, $tenantName, $tenantName, '', '']);
        }

        $referenceSeed = seed_tenant_reference_data($pdo, $tenantId);

        $defaultCustomerName = 'ط¹ظ…ظٹظ„ ط§ظپطھط±ط§ط¶ظٹ';
        $defaultCustomerPhone = '0000000000';
        $stmt = $pdo->prepare('INSERT INTO customers (tenant_id, name, phone, customer_type, address, notes, total_credit, is_active) VALUES (?, ?, ?, ?, ?, ?, 0, 1)');
        $stmt->execute([$tenantId, $defaultCustomerName, $defaultCustomerPhone, 'regular', '', 'طھظ… ط¥ظ†ط´ط§ط¤ظ‡ طھظ„ظ‚ط§ط¦ظٹظ‹ط§ ط£ط«ظ†ط§ط، طھظ‡ظٹط¦ط© ط§ظ„ظ…ط¤ط³ط³ط©']);

        $defaultServiceName = 'ط®ط¯ظ…ط© ط§ظپطھط±ط§ط¶ظٹط©';
        $stmt = $pdo->prepare('INSERT INTO services (tenant_id, name, name_en, description, price, is_fixed_price, duration_minutes, commission_percentage, is_active) VALUES (?, ?, ?, ?, ?, 1, 60, 0, 1)');
        $stmt->execute([$tenantId, $defaultServiceName, 'Default Service', 'طھظ… ط¥ظ†ط´ط§ط¤ظ‡ط§ طھظ„ظ‚ط§ط¦ظٹظ‹ط§ ط£ط«ظ†ط§ط، طھظ‡ظٹط¦ط© ط§ظ„ظ…ط¤ط³ط³ط©', 0]);

        $stmt = $pdo->prepare('INSERT INTO users (tenant_id, username, password, full_name, email, employee_id, role, is_active) VALUES (?, ?, ?, ?, ?, NULL, ?, 1)');
        $stmt->execute([
            $tenantId,
            $adminUsername,
            password_hash($adminPassword, PASSWORD_DEFAULT),
            $adminFullName,
            $adminEmail !== '' ? $adminEmail : null,
            'admin',
        ]);

        $pdo->commit();

        return [
            'tenant_id' => $tenantId,
            'tenant_name' => $tenantName,
            'admin_username' => $adminUsername,
            'default_customer' => $defaultCustomerName,
            'default_service' => $defaultServiceName,
            'schema_tables_created' => $schemaProvision['tables'],
            'schema_views_created' => $schemaProvision['views'],
            'schema_tables_skipped' => $schemaProvision['skipped_tables'],
            'seeded_accounts' => $referenceSeed['accounts'],
            'seeded_categories' => $referenceSeed['expense_categories'],
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

$page_title = 'ط¥ط¯ط§ط±ط© ط§ظ„ظ…ط¤ط³ط³ط§طھ';
$success_message = '';
$error_message = '';
$schema_missing_count = platform_missing_table_count($pdo);

if (!platform_table_exists($pdo, 'tenants')) {
    $error_message = 'ط¬ط¯ظˆظ„ ط§ظ„ظ…ط¤ط³ط³ط§طھ ط؛ظٹط± ظ…ظˆط¬ظˆط¯ ط­ط§ظ„ظٹظ‹ط§. ظ†ظپط° ظ…ظ„ظپ ظ‚ط§ط¹ط¯ط© ط§ظ„ط¨ظٹط§ظ†ط§طھ ط§ظ„ظ…ط­ط¯ط« ط£ظˆظ„ظ‹ط§.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error_message === '') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'provision_schema') {
            $provision = ensure_platform_operational_schema($pdo);
            $notes = [];
            if (!empty($provision['tables'])) {
                $notes[] = count($provision['tables']) . ' ط¬ط¯ظˆظ„ظ‹ط§';
            }
            if (!empty($provision['views'])) {
                $notes[] = count($provision['views']) . ' ط¹ط±ط¶ظ‹ط§';
            }
            if (!empty($provision['skipped_tables'])) {
                $notes[] = 'طھظ… طھط®ط·ظٹ ' . count($provision['skipped_tables']) . ' ط¬ط¯ظˆظ„ظ‹ط§ ط؛ظٹط± ظ…طھظˆظپط± ظپظٹ database.sql';
            }
            $success_message = $notes
                ? 'طھظ… طھط¬ظ‡ظٹط² ط§ظ„ط¨ظ†ظٹط© ط§ظ„طھط´ط؛ظٹظ„ظٹط©. ' . implode('طŒ ', $notes) . '.'
                : 'طھظ… طھط¬ظ‡ظٹط² ط§ظ„ط¨ظ†ظٹط© ط§ظ„طھط´ط؛ظٹظ„ظٹط© ط¨ط§ظ„ظƒط§ظ…ظ„ ط¨ط¯ظˆظ† ط£ظٹ ط¥ط¶ط§ظپط§طھ.';
            $schema_missing_count = platform_missing_table_count($pdo);
        } elseif ($action === 'create_tenant_bundle') {
            $result = create_tenant_bundle($pdo, $_POST);
            $schemaNotes = [];
            if (!empty($result['schema_tables_created'])) {
                $schemaNotes[] = 'طھظ… ط§ط³طھظƒظ…ط§ظ„ ' . count($result['schema_tables_created']) . ' ط¬ط¯ظˆظ„ طھط´ط؛ظٹظ„ظٹ ظ†ط§ظ‚طµ';
            }
            if (!empty($result['schema_views_created'])) {
                $schemaNotes[] = 'ظˆط¥ظ†ط´ط§ط، ' . count($result['schema_views_created']) . ' ط¹ط±ط¶ طھظ‚ط±ظٹط±ظٹ';
            }
            if (!empty($result['schema_tables_skipped'])) {
                $schemaNotes[] = 'ظ…ط¹ طھط®ط·ظٹ ' . count($result['schema_tables_skipped']) . ' ط¬ط¯ظˆظ„ ط؛ظٹط± ظ…طھظˆظپط± ظپظٹ database.sql';
            }
            if ((int) $result['seeded_accounts'] > 0) {
                $schemaNotes[] = 'ظˆط¥ط¶ط§ظپط© ' . (int) $result['seeded_accounts'] . ' ط­ط³ط§ط¨ظ‹ط§ ظ…ط­ط§ط³ط¨ظٹظ‹ط§ ط§ظپطھط±ط§ط¶ظٹظ‹ط§';
            }
            if ((int) $result['seeded_categories'] > 0) {
                $schemaNotes[] = 'ظˆ' . (int) $result['seeded_categories'] . ' ظپط¦ط§طھ ظ…طµط±ظˆظپط§طھ';
            }
            $success_message = 'طھظ… ط¥ظ†ط´ط§ط، ط§ظ„ظ…ط¤ط³ط³ط© ظˆطھظ‡ظٹط¦طھظ‡ط§ ط¨ظ†ط¬ط§ط­طŒ ظ…ط¹ ط¥ظ†ط´ط§ط، ظ…ط¯ظٹط± ط§ظ„ظ…ط¤ط³ط³ط© ظˆط§ظ„ط¨ظٹط§ظ†ط§طھ ط§ظ„ط§ظپطھط±ط§ط¶ظٹط©. ط§ط³ظ… ظ…ط³طھط®ط¯ظ… ط§ظ„ظ…ط¯ظٹط±: ' . $result['admin_username'];
            if ($schemaNotes) {
                $success_message .= 'طŒ ظƒظ…ط§ طھظ… ' . implode(' ', $schemaNotes) . '.';
            }
            $schema_missing_count = platform_missing_table_count($pdo);
        } elseif ($action === 'update_tenant') {
            $tenantId = (int) ($_POST['tenant_id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $slug = strtolower(trim((string) ($_POST['slug'] ?? '')));
            $status = in_array(($_POST['status'] ?? 'active'), ['active', 'inactive'], true) ? $_POST['status'] : 'active';

            if ($tenantId <= 0) {
                throw new InvalidArgumentException('ظ…ط¹ط±ظپ ط§ظ„ظ…ط¤ط³ط³ط© ط؛ظٹط± طµط§ظ„ط­.');
            }
            if ($name === '' || $slug === '') {
                throw new InvalidArgumentException('ط§ط³ظ… ط§ظ„ظ…ط¤ط³ط³ط© ظˆظ…ط¹ط±ظپ ط§ظ„ط±ط§ط¨ط· ظ…ط·ظ„ظˆط¨ط§ظ†.');
            }
            if (!preg_match('/^[a-z0-9][a-z0-9\-]{1,48}[a-z0-9]$/', $slug)) {
                throw new InvalidArgumentException('ظ…ط¹ط±ظپ ط§ظ„ط±ط§ط¨ط· ظٹط¬ط¨ ط£ظ† ظٹظƒظˆظ† ط¨ط­ط±ظˆظپ ط¥ظ†ط¬ظ„ظٹط²ظٹط© طµط؛ظٹط±ط© ظˆط£ط±ظ‚ط§ظ… ظˆط´ط±ط·ط© ظپظ‚ط·.');
            }

            $stmt = $pdo->prepare('SELECT id FROM tenants WHERE slug = ? AND id <> ? LIMIT 1');
            $stmt->execute([$slug, $tenantId]);
            if ($stmt->fetchColumn()) {
                throw new RuntimeException('ظ…ط¹ط±ظپ ط§ظ„ط±ط§ط¨ط· ظ…ط³طھط®ط¯ظ… ط¨ط§ظ„ظپط¹ظ„ ظ…ظ† ظ…ط¤ط³ط³ط© ط£ط®ط±ظ‰.');
            }

            $stmt = $pdo->prepare('UPDATE tenants SET name = ?, slug = ?, status = ?, updated_at = NOW() WHERE id = ?');
            $stmt->execute([$name, $slug, $status, $tenantId]);
            $success_message = 'طھظ… طھط­ط¯ظٹط« ط¨ظٹط§ظ†ط§طھ ط§ظ„ظ…ط¤ط³ط³ط© ط¨ظ†ط¬ط§ط­.';
        }
    } catch (Throwable $e) {
        $error_message = $e->getMessage();
    }
}

$tenants = [];
$tenantStats = [
    'count' => 0,
    'active_count' => 0,
    'inactive_count' => 0,
    'users_count' => 0,
];

if ($error_message === '' && platform_table_exists($pdo, 'tenants')) {
    $tenants = $pdo->query('SELECT * FROM tenants ORDER BY id ASC')->fetchAll() ?: [];
    $tenantStats['count'] = count($tenants);
    foreach ($tenants as $tenant) {
        if (($tenant['status'] ?? 'active') === 'active') {
            $tenantStats['active_count']++;
        } else {
            $tenantStats['inactive_count']++;
        }
    }

    if (platform_table_exists($pdo, 'users') && platform_column_exists($pdo, 'users', 'tenant_id')) {
        $tenantStats['users_count'] = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $userCounts = $pdo->query('SELECT tenant_id, COUNT(*) AS total_users FROM users GROUP BY tenant_id')->fetchAll() ?: [];
        $userCountMap = [];
        foreach ($userCounts as $row) {
            $userCountMap[(int) $row['tenant_id']] = (int) $row['total_users'];
        }
        foreach ($tenants as &$tenant) {
            $tenant['users_count'] = $userCountMap[(int) $tenant['id']] ?? 0;
        }
        unset($tenant);
    }
}

include __DIR__ . '/../../../includes/header.php';
?>
<div class="container-fluid">
    <?php if ($success_message !== ''): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>

    <?php if ($error_message !== ''): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <?php if ($schema_missing_count > 0): ?>
        <div class="alert alert-warning">
            ط§ظ„ط¨ظٹط¦ط© ط§ظ„ط­ط§ظ„ظٹط© ظ…ط§ ط²ط§ظ„ ظٹظ†ظ‚طµظ‡ط§ <?php echo (int) $schema_missing_count; ?> ط¬ط¯ظˆظ„ظ‹ط§ طھط´ط؛ظٹظ„ظٹظ‹ط§ ط£ط³ط§ط³ظٹظ‹ط§. ط¹ظ†ط¯ ط¥ظ†ط´ط§ط، ط£ظˆظ„ ظ…ط¤ط³ط³ط© ط¬ط¯ظٹط¯ط© ط³ظٹط¬ط±ظٹ ط§ط³طھظƒظ…ط§ظ„ ظ‡ط°ظ‡ ط§ظ„ط¬ط¯ط§ظˆظ„ طھظ„ظ‚ط§ط¦ظٹظ‹ط§ ظ…ظ† ظ…ظ„ظپ ظ‚ط§ط¹ط¯ط© ط§ظ„ط¨ظٹط§ظ†ط§طھ.
        </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">ط¥ط¬ظ…ط§ظ„ظٹ ط§ظ„ظ…ط¤ط³ط³ط§طھ</div><div class="fs-3 fw-bold"><?php echo (int) $tenantStats['count']; ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">ط§ظ„ظ…ط¤ط³ط³ط§طھ ط§ظ„ظ†ط´ط·ط©</div><div class="fs-3 fw-bold text-success"><?php echo (int) $tenantStats['active_count']; ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">ط§ظ„ظ…ط¤ط³ط³ط§طھ ط§ظ„ظ…ط¹ط·ظ„ط©</div><div class="fs-3 fw-bold text-danger"><?php echo (int) $tenantStats['inactive_count']; ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">ط¥ط¬ظ…ط§ظ„ظٹ ط§ظ„ظ…ط³طھط®ط¯ظ…ظٹظ†</div><div class="fs-3 fw-bold"><?php echo (int) $tenantStats['users_count']; ?></div></div></div></div>
    </div>

    <div class="row g-4">
        <div class="col-xl-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header">ط¥ظ†ط´ط§ط، ظ…ط¤ط³ط³ط© ط¬ط¯ظٹط¯ط©</div>
                <div class="card-body">
                    <form method="POST" class="row g-3">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="action" value="create_tenant_bundle">

                        <div class="col-12">
                            <label class="form-label">ط§ط³ظ… ط§ظ„ظ…ط¤ط³ط³ط©</label>
                            <input type="text" name="tenant_name" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">ظ…ط¹ط±ظپ ط±ط§ط¨ط· ط§ظ„ظ…ط¤ط³ط³ط©</label>
                            <input type="text" name="tenant_slug" class="form-control" dir="ltr" placeholder="example-company" required>
                            <div class="form-text">ظٹط³طھط®ط¯ظ… ظ‡ط°ط§ ط§ظ„ظ…ط¹ط±ظپ ط¯ط§ط®ظ„ظٹظ‹ط§ ظ„طھظ…ظٹظٹط² ط§ظ„ظ…ط¤ط³ط³ط© ظˆظٹط¬ط¨ ط£ظ† ظٹظƒظˆظ† ط¨ط§ظ„ط¥ظ†ط¬ظ„ظٹط²ظٹط© ط§ظ„طµط؛ظٹط±ط©.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">ط­ط§ظ„ط© ط§ظ„ظ…ط¤ط³ط³ط©</label>
                            <select name="tenant_status" class="form-select">
                                <option value="active">ظ†ط´ط·ط©</option>
                                <option value="inactive">ظ…ط¹ط·ظ„ط©</option>
                            </select>
                        </div>

                        <hr class="my-2">

                        <div class="col-12">
                            <h6 class="mb-0">ط¨ظٹط§ظ†ط§طھ ط£ظˆظ„ ظ…ط¯ظٹط± ظ„ظ„ظ…ط¤ط³ط³ط©</h6>
                            <div class="form-text">ط³ظٹطھظ… ط¥ظ†ط´ط§ط، ظ‡ط°ط§ ط§ظ„ظ…ط³طھط®ط¯ظ… طھظ„ظ‚ط§ط¦ظٹظ‹ط§ ظ„ظٹط¨ط¯ط£ ط§ظ„ط¹ظ…ظٹظ„ ط¨ط§ط³طھط®ط¯ط§ظ… ط§ظ„ظ†ط¸ط§ظ… ظ…ط¨ط§ط´ط±ط©.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">ط§ظ„ط§ط³ظ… ط§ظ„ظƒط§ظ…ظ„</label>
                            <input type="text" name="admin_full_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">ط§ط³ظ… ط§ظ„ظ…ط³طھط®ط¯ظ…</label>
                            <input type="text" name="admin_username" class="form-control" dir="ltr" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">ط§ظ„ط¨ط±ظٹط¯ ط§ظ„ط¥ظ„ظƒطھط±ظˆظ†ظٹ</label>
                            <input type="email" name="admin_email" class="form-control" dir="ltr">
                        </div>
                        <div class="col-12">
                            <label class="form-label">ظƒظ„ظ…ط© ط§ظ„ظ…ط±ظˆط±</label>
                            <input type="text" name="admin_password" class="form-control" dir="ltr" minlength="8" required>
                        </div>

                        <div class="col-12">
                            <div class="alert alert-info mb-0">
                                ط³ظٹطھظ… طھظ„ظ‚ط§ط¦ظٹظ‹ط§ ط¥ظ†ط´ط§ط،:
                                <strong>ط¹ظ…ظٹظ„ ط§ظپطھط±ط§ط¶ظٹ</strong>
                                ظˆ
                                <strong>ط®ط¯ظ…ط© ط§ظپطھط±ط§ط¶ظٹط©</strong>
                                ظˆط§ظ„ط­ط³ط§ط¨ط§طھ ط§ظ„ظ…ط­ط§ط³ط¨ظٹط© ط§ظ„ط£ط³ط§ط³ظٹط© ظˆظپط¦ط§طھ ط§ظ„ظ…طµط±ظˆظپط§طھطŒ ظ…ط¹ ط§ط³طھظƒظ…ط§ظ„ ط§ظ„ط¬ط¯ط§ظˆظ„ ط§ظ„طھط´ط؛ظٹظ„ظٹط© ط§ظ„ظ†ط§ظ‚طµط© ط¥ط°ط§ ظƒط§ظ†طھ ط§ظ„ط¨ظٹط¦ط© ط؛ظٹط± ظ…ظƒطھظ…ظ„ط©.
                            </div>
                        </div>

                        <div class="col-12 d-grid">
                            <button type="submit" class="btn btn-primary">ط¥ظ†ط´ط§ط، ط§ظ„ظ…ط¤ط³ط³ط© ظˆطھظ‡ظٹط¦طھظ‡ط§</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header">ط§ظ„ظ…ط¤ط³ط³ط§طھ ط§ظ„ط­ط§ظ„ظٹط©</div>
                <div class="card-body">
                    <?php if ($tenants): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>ط§ط³ظ… ط§ظ„ظ…ط¤ط³ط³ط©</th>
                                        <th>ط§ظ„ظ…ط¹ط±ظپ</th>
                                        <th>ط§ظ„ط­ط§ظ„ط©</th>
                                        <th>ط§ظ„ظ…ط³طھط®ط¯ظ…ظˆظ†</th>
                                        <th>طھط­ط¯ظٹط« ط³ط±ظٹط¹</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tenants as $tenant): ?>
                                        <tr>
                                            <td><?php echo (int) $tenant['id']; ?></td>
                                            <td><?php echo htmlspecialchars($tenant['name'] ?? '-'); ?></td>
                                            <td dir="ltr"><?php echo htmlspecialchars($tenant['slug'] ?? '-'); ?></td>
                                            <td>
                                                <span class="badge <?php echo ($tenant['status'] ?? 'active') === 'active' ? 'bg-success' : 'bg-secondary'; ?>">
                                                    <?php echo ($tenant['status'] ?? 'active') === 'active' ? 'ظ†ط´ط·ط©' : 'ظ…ط¹ط·ظ„ط©'; ?>
                                                </span>
                                            </td>
                                            <td><?php echo (int) ($tenant['users_count'] ?? 0); ?></td>
                                            <td>
                                                <form method="POST" class="row g-2">
                                                    <?php echo csrf_input(); ?>
                                                    <input type="hidden" name="action" value="update_tenant">
                                                    <input type="hidden" name="tenant_id" value="<?php echo (int) $tenant['id']; ?>">
                                                    <div class="col-md-4"><input type="text" class="form-control form-control-sm" name="name" value="<?php echo htmlspecialchars($tenant['name'] ?? ''); ?>" required></div>
                                                    <div class="col-md-3"><input type="text" class="form-control form-control-sm" name="slug" dir="ltr" value="<?php echo htmlspecialchars($tenant['slug'] ?? ''); ?>" required></div>
                                                    <div class="col-md-3">
                                                        <select class="form-select form-select-sm" name="status">
                                                            <option value="active" <?php echo ($tenant['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>ظ†ط´ط·ط©</option>
                                                            <option value="inactive" <?php echo ($tenant['status'] ?? 'active') === 'inactive' ? 'selected' : ''; ?>>ظ…ط¹ط·ظ„ط©</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-2 d-grid"><button type="submit" class="btn btn-sm btn-outline-primary">ط­ظپط¸</button></div>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">ظ„ط§ طھظˆط¬ط¯ ظ…ط¤ط³ط³ط§طھ ظ…ط¶ط§ظپط© ط­طھظ‰ ط§ظ„ط¢ظ†.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../../includes/footer.php'; ?>

