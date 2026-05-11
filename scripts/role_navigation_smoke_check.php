<?php
require_once __DIR__ . '/../config/database.php';

$sessionDir = __DIR__ . '/.tmp_sessions';
if (!is_dir($sessionDir)) {
    mkdir($sessionDir, 0777, true);
}
session_save_path($sessionDir);

require_once __DIR__ . '/../includes/auth.php';

function pick_test_user(PDO $pdo, string $role): array
{
    $stmt = $pdo->prepare('SELECT id, tenant_id, username, full_name, role FROM users WHERE role = ? AND is_active = 1 ORDER BY id ASC LIMIT 1');
    $stmt->execute([$role]);
    $user = $stmt->fetch();

    if ($user) {
        return $user;
    }

    return [
        'id' => 900000 + crc32($role) % 10000,
        'tenant_id' => tenant_default_id(),
        'username' => 'synthetic_' . $role,
        'full_name' => 'Synthetic ' . $role,
        'role' => $role,
    ];
}

function activate_test_session(PDO $pdo, array $user): void
{
    $_SESSION = [];
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = (string) $user['username'];
    $_SESSION['user_role'] = (string) $user['role'];
    $_SESSION['full_name'] = (string) $user['full_name'];
    tenant_assign_session(tenant_resolve_row($pdo, (int) $user['tenant_id']));
}

function render_sidebar_snapshot(): array
{
    $_SERVER['REQUEST_URI'] = '/car_detailing_system/index.php';

    ob_start();
    include __DIR__ . '/../includes/sidebar.php';
    $html = ob_get_clean() ?: '';

    preg_match_all('~<a class="nav-link[^"]*"[^>]*href="([^"]+)"[^>]*>.*?<span>(.*?)</span>~su', $html, $matches, PREG_SET_ORDER);

    $links = [];
    foreach ($matches as $match) {
        $links[$match[1]] = trim(strip_tags($match[2]));
    }

    return $links;
}

function role_is_admin_level(string $role): bool
{
    return in_array($role, ['admin', 'super_admin'], true);
}

function visibility_expectations(string $role): array
{
    $isAdmin = role_is_admin_level($role);
    $isSuperAdmin = $role === 'super_admin';

    return [
        '/car_detailing_system/modules/invoices/pos.php' => has_permission('invoices'),
        '/car_detailing_system/modules/invoices/index.php' => has_permission('invoices'),
        '/car_detailing_system/modules/customers/index.php' => has_permission('customers'),
        '/car_detailing_system/modules/services/index.php' => has_permission('services'),
        '/car_detailing_system/modules/products/index.php' => has_permission('products'),
        '/car_detailing_system/modules/products/issues.php' => has_permission('inventory_issues'),
        '/car_detailing_system/modules/purchases/index.php' => has_permission('purchases'),
        '/car_detailing_system/modules/purchases/list.php' => has_permission('purchases'),
        '/car_detailing_system/modules/suppliers/index.php' => has_permission('suppliers'),
        '/car_detailing_system/modules/employees/index.php' => has_permission('employees'),
        '/car_detailing_system/modules/expenses/index.php' => has_permission('expenses'),
        '/car_detailing_system/modules/payments/index.php' => $isAdmin,
        '/car_detailing_system/modules/reports/index.php' => has_permission('reports'),
        '/car_detailing_system/modules/users/index.php' => $isAdmin,
        '/car_detailing_system/modules/settings/institution.php' => $isAdmin,
        '/car_detailing_system/modules/settings/backup.php' => $isAdmin,
        '/car_detailing_system/modules/platform/tenants/index.php' => $isSuperAdmin,
    ];
}

$roles = ['super_admin', 'admin', 'accountant', 'employee'];
$moduleKeys = ['invoices', 'payments', 'customers', 'services', 'products', 'purchases', 'suppliers', 'inventory_issues', 'employees', 'expenses', 'reports', 'users'];
$results = [];

foreach ($roles as $role) {
    $user = pick_test_user($pdo, $role);
    activate_test_session($pdo, $user);

    $permissions = [];
    foreach ($moduleKeys as $moduleKey) {
        $permissions[$moduleKey] = has_permission($moduleKey);
    }

    $links = render_sidebar_snapshot();
    $expectations = visibility_expectations($role);
    $anomalies = [];

    foreach ($expectations as $href => $shouldBeVisible) {
        $isVisible = array_key_exists($href, $links);
        if ($shouldBeVisible !== $isVisible) {
            $anomalies[] = [
                'href' => $href,
                'expected' => $shouldBeVisible,
                'actual' => $isVisible,
            ];
        }
    }

    $results[] = [
        'role' => $role,
        'user' => [
            'id' => (int) $user['id'],
            'tenant_id' => (int) $user['tenant_id'],
            'username' => (string) $user['username'],
            'synthetic' => str_starts_with((string) $user['username'], 'synthetic_'),
        ],
        'permissions' => $permissions,
        'visible_links' => array_keys($links),
        'anomalies' => $anomalies,
    ];
}

echo json_encode($results, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
