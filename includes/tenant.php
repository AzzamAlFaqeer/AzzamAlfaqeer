<?php

function tenant_default_id(): int
{
    return 1;
}

function tenant_default_name(): string
{
    return 'المؤسسة الافتراضية';
}

function tenant_table_exists(PDO $pdo, string $tableName): bool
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

function tenant_column_exists(PDO $pdo, string $tableName, string $columnName): bool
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

function tenant_bootstrap(PDO $pdo): void
{
    if (!tenant_table_exists($pdo, 'tenants')) {
        return;
    }

    try {
        $existsStmt = $pdo->prepare("SELECT COUNT(*) FROM tenants WHERE id = ?");
        $existsStmt->execute([tenant_default_id()]);
        if ((int) $existsStmt->fetchColumn() > 0) {
            $updateStmt = $pdo->prepare("UPDATE tenants SET name = ?, slug = ?, status = 'active' WHERE id = ?");
            $updateStmt->execute([tenant_default_name(), 'default', tenant_default_id()]);
        } else {
            $insertStmt = $pdo->prepare("INSERT INTO tenants (id, name, slug, status) VALUES (?, ?, ?, 'active')");
            $insertStmt->execute([tenant_default_id(), tenant_default_name(), 'default']);
        }
    } catch (Throwable $e) {
        // تجاهل فشل التهيئة حتى لا يتعطل النظام قبل اكتمال التحويل.
    }
}

function tenant_resolve_row(PDO $pdo, ?int $tenantId = null): array
{
    $tenantId = $tenantId ?: tenant_default_id();
    $fallback = [
        'id' => $tenantId,
        'name' => tenant_default_name(),
        'slug' => 'default',
        'status' => 'active',
    ];

    if (!tenant_table_exists($pdo, 'tenants')) {
        return $fallback;
    }

    tenant_bootstrap($pdo);

    try {
        $stmt = $pdo->prepare("SELECT id, name, slug, status FROM tenants WHERE id = ? LIMIT 1");
        $stmt->execute([$tenantId]);
        $tenant = $stmt->fetch();

        return $tenant ?: $fallback;
    } catch (Throwable $e) {
        return $fallback;
    }
}

function tenant_assign_session(array $tenant): void
{
    $_SESSION['tenant_id'] = (int) ($tenant['id'] ?? tenant_default_id());
    $_SESSION['tenant_name'] = (string) ($tenant['name'] ?? tenant_default_name());
    $_SESSION['tenant_slug'] = (string) ($tenant['slug'] ?? 'default');
}

function tenant_resolve_user_id(PDO $pdo, int $userId): int
{
    if ($userId <= 0 || !tenant_table_exists($pdo, 'users') || !tenant_column_exists($pdo, 'users', 'tenant_id')) {
        return tenant_default_id();
    }

    try {
        $stmt = $pdo->prepare("SELECT tenant_id FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $tenantId = (int) $stmt->fetchColumn();

        return $tenantId > 0 ? $tenantId : tenant_default_id();
    } catch (Throwable $e) {
        return tenant_default_id();
    }
}

function current_tenant_id(): int
{
    $tenantId = (int) ($_SESSION['tenant_id'] ?? 0);
    return $tenantId > 0 ? $tenantId : tenant_default_id();
}

function current_tenant_name(): string
{
    $name = trim((string) ($_SESSION['tenant_name'] ?? ''));
    return $name !== '' ? $name : tenant_default_name();
}

function require_tenant(): void
{
    if (!isset($_SESSION)) {
        return;
    }

    $tenantId = (int) ($_SESSION['tenant_id'] ?? 0);
    if ($tenantId > 0) {
        return;
    }

    global $pdo;
    if (isset($pdo) && $pdo instanceof PDO && !empty($_SESSION['user_id'])) {
        $tenant = tenant_resolve_row($pdo, tenant_resolve_user_id($pdo, (int) $_SESSION['user_id']));
        tenant_assign_session($tenant);
        return;
    }

    tenant_assign_session([
        'id' => tenant_default_id(),
        'name' => tenant_default_name(),
        'slug' => 'default',
    ]);
}

function tenant_cache_key(string $key, ?int $tenantId = null): string
{
    $tenantId = $tenantId ?: current_tenant_id();
    return 'tenant:' . $tenantId . ':' . ltrim($key, ':');
}

function tenant_scope_column(string $alias = ''): string
{
    return $alias !== '' ? $alias . '.tenant_id' : 'tenant_id';
}


if (!function_exists('table_has_tenant')) {
    function table_has_tenant(PDO $pdo, string $tableName): bool
    {
        return tenant_table_exists($pdo, $tableName) && tenant_column_exists($pdo, $tableName, 'tenant_id');
    }
}

if (!function_exists('entity_belongs_to_tenant')) {
    function entity_belongs_to_tenant(PDO $pdo, string $tableName, int $entityId, ?int $tenantId = null): bool
    {
        if ($entityId <= 0 || !tenant_table_exists($pdo, $tableName)) {
            return false;
        }

        if (!table_has_tenant($pdo, $tableName)) {
            return true;
        }

        $tenantId = $tenantId ?: current_tenant_id();
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$tableName} WHERE id = ? AND tenant_id = ?");
            $stmt->execute([$entityId, $tenantId]);
            return (int) $stmt->fetchColumn() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}

