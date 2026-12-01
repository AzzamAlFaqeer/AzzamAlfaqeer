<?php
require_once __DIR__ . '/../config/database.php';

if (!function_exists('log_super_admin_activity')) {
    function log_super_admin_activity(
        int $adminId,
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $targetName = null,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        // Fallback no-op when super-admin auth helpers are not loaded.
    }
}

function platform_tenants_table_exists(PDO $pdo): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = current_schema() AND table_name = 'platform_tenants'
    ");
    $stmt->execute();
    $cache = (int) $stmt->fetchColumn() > 0;
    return $cache;
}

function ensure_platform_tenants_table(PDO $pdo): void
{
    if (!platform_tenants_table_exists($pdo)) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS platform_tenants (
                id BIGSERIAL PRIMARY KEY,
                name VARCHAR(150) NOT NULL,
                slug VARCHAR(80) NOT NULL UNIQUE,
                email VARCHAR(150),
                phone VARCHAR(30),
                address TEXT,
                package VARCHAR(50) NOT NULL DEFAULT 'basic',
                subscription_start DATE,
                subscription_end DATE,
                status VARCHAR(30) NOT NULL DEFAULT 'active',
                max_users INTEGER NOT NULL DEFAULT 5,
                max_storage_mb INTEGER NOT NULL DEFAULT 1024,
                allow_api_access SMALLINT NOT NULL DEFAULT 0,
                settings JSONB,
                created_by_super_admin INTEGER,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        ");
    }
}

function create_platform_tenant(PDO $pdo, array $data, int $superAdminId): int
{
    ensure_platform_tenants_table($pdo);
    sync_platform_tenants_sequence($pdo);

    $slug = generate_tenant_slug($pdo, $data['name'] ?? 'tenant');
    $subscriptionStart = !empty($data['subscription_start']) ? $data['subscription_start'] : date('Y-m-d');
    $subscriptionEnd = !empty($data['subscription_end']) ? $data['subscription_end'] : date('Y-m-d', strtotime('+1 year'));

    $adminUsername = trim((string) ($data['admin_username'] ?? ''));
    $adminPassword = (string) ($data['admin_password'] ?? '');
    $adminFullName = trim((string) ($data['admin_full_name'] ?? ''));
    $adminEmail = trim((string) ($data['admin_email'] ?? ''));

    if ($adminUsername === '') {
        throw new InvalidArgumentException('يرجى إدخال اسم المستخدم للمدير.');
    }
    if (strlen($adminPassword) < 8) {
        throw new InvalidArgumentException('كلمة مرور المدير يجب ألا تقل عن 8 أحرف.');
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            INSERT INTO platform_tenants (name, slug, email, phone, address, package, subscription_start, subscription_end, status, max_users, max_storage_mb, allow_api_access, created_by_super_admin)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            RETURNING id
        ");
        $stmt->execute([
            $data['name'],
            $slug,
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $data['address'] ?? null,
            $data['package'] ?? 'basic',
            $subscriptionStart,
            $subscriptionEnd,
            $data['status'] ?? 'active',
            $data['max_users'] ?? 5,
            $data['max_storage_mb'] ?? 1024,
            !empty($data['allow_api_access']) ? 1 : 0,
            $superAdminId
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $tenantId = (int) ($result['id'] ?? 0);
        if ($tenantId <= 0) {
            throw new RuntimeException('Failed to create tenant record.');
        }

        $pdo->exec("
            INSERT INTO tenants (id, name, slug, status)
            VALUES ({$tenantId}, " . $pdo->quote($data['name']) . ", " . $pdo->quote($slug) . ", 'active')
            ON CONFLICT (id) DO UPDATE SET name = EXCLUDED.name, slug = EXCLUDED.slug
        ");

        initialize_platform_tenant_defaults($pdo, $tenantId, (string) ($data['name'] ?? ''));

        $stmt = $pdo->prepare('INSERT INTO users (tenant_id, username, password, full_name, email, role, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)');
        $stmt->execute([
            $tenantId,
            $adminUsername,
            password_hash($adminPassword, PASSWORD_DEFAULT),
            $adminFullName !== '' ? $adminFullName : 'مدير النظام',
            $adminEmail !== '' ? $adminEmail : null,
            'admin',
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    log_super_admin_activity(
        $superAdminId,
        'tenant_created',
        'tenant',
        $tenantId,
        $data['name'],
        'تم إنشاء مؤسسة جديدة مع مدير: ' . $adminUsername,
        null,
        $data
    );

    return $tenantId;
}

function sync_platform_tenants_sequence(PDO $pdo): void
{
    if (!platform_tenants_table_exists($pdo)) {
        return;
    }

    $stmt = $pdo->query("SELECT pg_get_serial_sequence('platform_tenants', 'id')");
    $sequenceName = (string) $stmt->fetchColumn();
    if ($sequenceName === '') {
        return;
    }

    $maxStmt = $pdo->query("SELECT COALESCE(MAX(id), 0) FROM platform_tenants");
    $maxId = (int) $maxStmt->fetchColumn();
    $nextValue = $maxId + 1;
    $pdo->exec("SELECT setval(" . $pdo->quote($sequenceName) . "::regclass, {$nextValue}, false)");
}

function generate_tenant_slug(PDO $pdo, string $name): string
{
    $slug = preg_replace('/[^a-zA-Z0-9_\-\p{Arabic}]/u', '-', $name);
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');
    $slug = mb_strtolower($slug, 'UTF-8');

    if (empty($slug)) {
        $slug = 'tenant-' . time();
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM platform_tenants WHERE slug = ?");
    $counter = 0;
    $originalSlug = $slug;

    while (true) {
        $stmt->execute([$slug]);
        $exists = (int) $stmt->fetchColumn() > 0;
        if (!$exists) {
            break;
        }
        $counter++;
        $slug = $originalSlug . '-' . $counter;
    }

    return $slug;
}

function initialize_platform_tenant_defaults(PDO $pdo, int $tenantId, string $tenantName = ''): void
{
    if ($tenantId <= 0) {
        return;
    }

    $tenantName = trim($tenantName);
    if ($tenantName === '') {
        $tenantName = 'مؤسسة جديدة';
    }

    if (platform_table_exists($pdo, 'institution_settings') && platform_column_exists($pdo, 'institution_settings', 'tenant_id')) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM institution_settings WHERE tenant_id = ?');
        $stmt->execute([$tenantId]);
        if ((int) $stmt->fetchColumn() === 0) {
            $insert = $pdo->prepare("
                INSERT INTO institution_settings
                    (tenant_id, shop_name_ar, shop_name_en, accounting_period_type, period_type, fiscal_year_start_month, allow_open_periods, require_period_closure)
                VALUES (?, ?, ?, 'monthly', 'monthly', 1, 0, 1)
            ");
            $insert->execute([$tenantId, $tenantName, $tenantName]);
        }
    }

    if (platform_table_exists($pdo, 'accounts') && platform_column_exists($pdo, 'accounts', 'tenant_id')) {
        $defaultAccounts = [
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
        $stmt = $pdo->prepare("
            INSERT INTO accounts (tenant_id, account_code, account_name, account_type, is_system)
            VALUES (?, ?, ?, ?, 1)
            ON CONFLICT (tenant_id, account_code) DO NOTHING
        ");
        foreach ($defaultAccounts as $account) {
            $stmt->execute([$tenantId, $account[0], $account[1], $account[2]]);
        }
    }

    if (platform_table_exists($pdo, 'expense_categories') && platform_column_exists($pdo, 'expense_categories', 'tenant_id')) {
        $defaultExpenseCategories = [
            ['إيجار', 'Rent', 'مصاريف الإيجار'],
            ['رواتب', 'Salaries', 'مصاريف الرواتب والأجور'],
            ['تشغيل', 'Operations', 'مصاريف تشغيلية عامة'],
            ['ط£ط®ط±ظ‰', 'Other', 'مصاريف أخرى متنوعة'],
        ];
        $stmt = $pdo->prepare("
            INSERT INTO expense_categories (tenant_id, name, name_en, description)
            VALUES (?, ?, ?, ?)
            ON CONFLICT DO NOTHING
        ");
        foreach ($defaultExpenseCategories as $category) {
            $stmt->execute([$tenantId, $category[0], $category[1], $category[2]]);
        }
    }

    if (platform_table_exists($pdo, 'departments') && platform_column_exists($pdo, 'departments', 'tenant_id')) {
        $stmt = $pdo->prepare("
            INSERT INTO departments (tenant_id, name, name_en, description)
            VALUES (?, 'الخدمات العامة', 'General Services', 'قسم افتراضي للخدمات')
            ON CONFLICT DO NOTHING
        ");
        $stmt->execute([$tenantId]);
    }

    ensure_platform_default_customer($pdo, $tenantId);
}

function ensure_platform_default_customer(PDO $pdo, int $tenantId): void
{
    if ($tenantId <= 0) {
        return;
    }

    if (!platform_table_exists($pdo, 'customers') || !platform_column_exists($pdo, 'customers', 'tenant_id')) {
        return;
    }

    $defaultCustomerName = 'عميل افتراضي';

    $check = $pdo->prepare("
        SELECT id
        FROM customers
        WHERE tenant_id = ?
          AND is_active = 1
          AND (
            name = ?
            OR LOWER(name) IN ('default customer', 'cash customer')
          )
        ORDER BY id ASC
        LIMIT 1
    ");
    $check->execute([$tenantId, $defaultCustomerName]);
    if ((int) $check->fetchColumn() > 0) {
        return;
    }

    $insert = $pdo->prepare("
        INSERT INTO customers (tenant_id, name, phone, customer_type, address, notes, total_credit, is_active)
        VALUES (?, ?, ?, 'regular', '', ?, 0, 1)
    ");
    $insert->execute([
        $tenantId,
        $defaultCustomerName,
        '0000000000',
        'تم إنشاؤه تلقائيًا عند فتح حساب المؤسسة',
    ]);
}

function platform_table_exists(PDO $pdo, string $tableName): bool
{
    static $cache = [];
    if (array_key_exists($tableName, $cache)) {
        return $cache[$tableName];
    }
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = current_schema() AND table_name = ?
    ");
    $stmt->execute([$tableName]);
    return $cache[$tableName] = ((int) $stmt->fetchColumn() > 0);
}

function platform_column_exists(PDO $pdo, string $tableName, string $columnName): bool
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

function get_all_platform_tenants(PDO $pdo, ?string $status = null, int $limit = 100, int $offset = 0): array
{
    ensure_platform_tenants_table($pdo);

    $sql = "SELECT * FROM platform_tenants";
    $params = [];

    if ($status !== null) {
        if ($status === 'expiring') {
            $sql .= " WHERE status = 'active' AND subscription_end IS NOT NULL AND subscription_end BETWEEN CURRENT_DATE AND (CURRENT_DATE + INTERVAL '30 days')";
        } else {
            $sql .= " WHERE status = ?";
            $params[] = $status;
        }
    }

    $sql .= " ORDER BY created_at DESC";
    if ($limit > 0) {
        $sql .= " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function get_platform_tenant_by_id(PDO $pdo, int $id): ?array
{
    ensure_platform_tenants_table($pdo);

    $stmt = $pdo->prepare("SELECT * FROM platform_tenants WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function update_platform_tenant(PDO $pdo, int $tenantId, array $data, int $superAdminId): bool
{
    ensure_platform_tenants_table($pdo);

    $oldTenant = get_platform_tenant_by_id($pdo, $tenantId);
    if (!$oldTenant) {
        return false;
    }

    $allowedFields = ['name', 'email', 'phone', 'address', 'package', 'subscription_start', 'subscription_end', 'status', 'max_users', 'max_storage_mb', 'allow_api_access'];
    $updates = [];
    $params = [];

    foreach ($allowedFields as $field) {
        if (array_key_exists($field, $data)) {
            $updates[] = "{$field} = ?";
            $params[] = $data[$field];
        }
    }

    if (empty($updates)) {
        return false;
    }

    $updates[] = "updated_at = CURRENT_TIMESTAMP";
    $params[] = $tenantId;

    $sql = "UPDATE platform_tenants SET " . implode(', ', $updates) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute($params);

    if ($result && isset($data['name'])) {
        $pdo->exec("UPDATE tenants SET name = " . $pdo->quote($data['name']) . " WHERE id = " . (int) $tenantId);
    }

    $newTenant = get_platform_tenant_by_id($pdo, $tenantId);

    log_super_admin_activity(
        $superAdminId,
        'tenant_updated',
        'tenant',
        $tenantId,
        $oldTenant['name'] ?? 'Unknown',
        'تم تحديث بيانات المؤسسة',
        $oldTenant,
        $newTenant
    );

    return $result;
}

function suspend_platform_tenant(PDO $pdo, int $tenantId, int $superAdminId, ?string $reason = null): bool
{
    return update_platform_tenant($pdo, $tenantId, ['status' => 'suspended'], $superAdminId);
}

function activate_platform_tenant(PDO $pdo, int $tenantId, int $superAdminId): bool
{
    return update_platform_tenant($pdo, $tenantId, ['status' => 'active'], $superAdminId);
}

function delete_platform_tenant(PDO $pdo, int $tenantId, int $superAdminId): bool
{
    ensure_platform_tenants_table($pdo);

    $tenant = get_platform_tenant_by_id($pdo, $tenantId);
    if (!$tenant) {
        return false;
    }

    $pdo->exec("DELETE FROM tenants WHERE id = {$tenantId}");

    $tablesToClean = [
        'users', 'institution_settings', 'customers', 'customer_cars', 'employees',
        'departments', 'services', 'products', 'invoices', 'invoice_items',
        'payments', 'expenses', 'suppliers', 'activity_log', 'system_backups'
    ];

    foreach ($tablesToClean as $table) {
        try {
            $pdo->exec("DELETE FROM {$table} WHERE tenant_id = {$tenantId}");
        } catch (Throwable $e) {
            error_log("Failed to clean table {$table}: " . $e->getMessage());
        }
    }

    $backupDir = dirname(__DIR__) . '/storage/backups/tenant_' . $tenantId;
    if (is_dir($backupDir)) {
        array_map('unlink', glob($backupDir . '/*'));
        @rmdir($backupDir);
    }

    $uploadDir = dirname(__DIR__) . '/uploads/tenants/' . $tenantId;
    if (is_dir($uploadDir)) {
        array_map('unlink', glob($uploadDir . '/*'));
        @rmdir($uploadDir);
    }

    $stmt = $pdo->prepare("DELETE FROM platform_tenants WHERE id = ?");
    $result = $stmt->execute([$tenantId]);

    log_super_admin_activity(
        $superAdminId,
        'tenant_deleted',
        'tenant',
        $tenantId,
        $tenant['name'],
        'تم حذف المؤسسة وجميع بياناتها',
        $tenant,
        null
    );

    return $result;
}

function get_tenant_statistics(PDO $pdo, int $tenantId): array
{
    $stats = [
        'users_count' => 0,
        'employees_count' => 0,
        'customers_count' => 0,
        'invoices_count' => 0,
        'total_invoices_amount' => 0,
    ];

    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE tenant_id = ?");
        $stmt->execute([$tenantId]);
        $stats['users_count'] = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {}

    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE tenant_id = ?");
        $stmt->execute([$tenantId]);
        $stats['employees_count'] = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {}

    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE tenant_id = ?");
        $stmt->execute([$tenantId]);
        $stats['customers_count'] = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {}

    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE tenant_id = ?");
        $stmt->execute([$tenantId]);
        $stats['invoices_count'] = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {}

    try {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE tenant_id = ?");
        $stmt->execute([$tenantId]);
        $stats['total_invoices_amount'] = (float) $stmt->fetchColumn();
    } catch (Throwable $e) {}

    return $stats;
}

function get_platform_statistics(PDO $pdo): array
{
    ensure_platform_tenants_table($pdo);

    $stats = [
        'total_tenants' => 0,
        'active_tenants' => 0,
        'suspended_tenants' => 0,
        'expired_tenants' => 0,
        'total_users' => 0,
        'total_invoices' => 0,
        'total_invoices_amount' => 0,
    ];

    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM platform_tenants");
        $stats['total_tenants'] = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {}

    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM platform_tenants WHERE status = 'active'");
        $stats['active_tenants'] = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {}

    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM platform_tenants WHERE status = 'suspended'");
        $stats['suspended_tenants'] = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {}

    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM platform_tenants WHERE subscription_end < CURRENT_DATE AND status != 'expired'");
        $stats['expired_tenants'] = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {}

    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1");
        $stats['total_users'] = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {}

    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM invoices");
        $stats['total_invoices'] = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {}

    try {
        $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM invoices");
        $stats['total_invoices_amount'] = (float) $stmt->fetchColumn();
    } catch (Throwable $e) {}

    return $stats;
}

function get_monthly_tenant_growth(PDO $pdo, int $months = 12): array
{
    ensure_platform_tenants_table($pdo);

    $data = [];
    for ($i = $months - 1; $i >= 0; $i--) {
        $date = date('Y-m', strtotime("-{$i} months"));
        $data[$date] = 0;
    }

    try {
        $stmt = $pdo->query("
            SELECT TO_CHAR(created_at, 'YYYY-MM') as month, COUNT(*) as count
            FROM platform_tenants
            WHERE created_at >= DATE_TRUNC('month', CURRENT_DATE - INTERVAL '12 months')
            GROUP BY month
            ORDER BY month
        ");

        while ($row = $stmt->fetch()) {
            if (isset($data[$row['month']])) {
                $data[$row['month']] = (int) $row['count'];
            }
        }
    } catch (Throwable $e) {}

    return $data;
}

function get_expiring_tenants(PDO $pdo, int $daysAhead = 30): array
{
    ensure_platform_tenants_table($pdo);

    $stmt = $pdo->prepare("
        SELECT * FROM platform_tenants
        WHERE subscription_end BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL '{$daysAhead} days'
        AND status = 'active'
        ORDER BY subscription_end ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function get_all_platform_users(PDO $pdo, ?int $tenantId = null): array
{
    $sql = "SELECT u.id, u.username, u.full_name, u.email, u.role, u.is_active, u.created_at, u.tenant_id, t.name as tenant_name
            FROM users u
            LEFT JOIN tenants t ON t.id = u.tenant_id";

    $params = [];
    if ($tenantId !== null) {
        $sql .= " WHERE u.tenant_id = ?";
        $params[] = $tenantId;
    }

    $sql .= " ORDER BY u.tenant_id, u.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function suspend_platform_user(PDO $pdo, int $userId, int $superAdminId): bool
{
    $stmt = $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
    $result = $stmt->execute([$userId]);

    if ($result) {
        $userStmt = $pdo->prepare("SELECT username, tenant_id FROM users WHERE id = ?");
        $userStmt->execute([$userId]);
        $user = $userStmt->fetch();

        if ($user) {
            log_super_admin_activity(
                $superAdminId,
                'user_suspended',
                'user',
                $userId,
                $user['username'],
                'تم تعليق المستخدم',
                ['is_active' => 1],
                ['is_active' => 0]
            );
        }
    }

    return $result;
}

function delete_platform_user(PDO $pdo, int $userId, int $superAdminId): bool
{
    $userStmt = $pdo->prepare("SELECT username, tenant_id FROM users WHERE id = ?");
    $userStmt->execute([$userId]);
    $user = $userStmt->fetch();

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $result = $stmt->execute([$userId]);

    if ($result && $user) {
        log_super_admin_activity(
            $superAdminId,
            'user_deleted',
            'user',
            $userId,
            $user['username'],
            'تم حذف المستخدم',
            $user,
            null
        );
    }

    return $result;
}

