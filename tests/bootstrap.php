<?php

declare(strict_types=1);

if (function_exists('sapi_windows_cp_set')) {
    @sapi_windows_cp_set(65001);
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/business_logic.php';
require_once __DIR__ . '/../includes/fixed_assets.php';
require_once __DIR__ . '/PHPUnitStub.php';

/**
 * Shared test bootstrap for PHPUnit-based and ad-hoc smoke tests.
 *
 * The test suite is intentionally kept lightweight so it can grow with the
 * project without depending on extra scaffolding in the application runtime.
 */

function getTestDbConnection(): PDO
{
    global $pdo;
    return $pdo;
}

function getTestAdminUser(PDO $pdo): array
{
    $stmt = $pdo->prepare('SELECT id, tenant_id, username, full_name, role FROM users WHERE role = ? AND is_active = 1 ORDER BY id ASC LIMIT 1');
    $stmt->execute(['admin']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        throw new RuntimeException('No active admin user available for tests.');
    }

    return $user;
}

function activateTestSession(PDO $pdo, ?array $user = null): array
{
    $user = $user ?? getTestAdminUser($pdo);
    $_SESSION = [];
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = (string) $user['username'];
    $_SESSION['user_role'] = (string) $user['role'];
    $_SESSION['full_name'] = (string) ($user['full_name'] ?? '');
    tenant_assign_session(tenant_resolve_row($pdo, (int) $user['tenant_id']));
    return $user;
}

function withTestTransaction(PDO $pdo, callable $callback): mixed
{
    $pdo->beginTransaction();
    try {
        $result = $callback();
        return $result;
    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}
