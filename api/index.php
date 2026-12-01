<?php
/**
 * API entry point for the React frontend.
 *
 * This file only authenticates the request and routes ?action= to a handler in
 * api/handlers/. Accounting handlers return ['status', 'body'] (see handlers/common.php).
 */
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');

$allowedOrigin = trim((string) (function_exists('app_env') ? app_env('APP_ALLOWED_ORIGIN', '') : getenv('APP_ALLOWED_ORIGIN')));
$requestOrigin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
if ($allowedOrigin !== '' && $requestOrigin !== '' && strcasecmp($allowedOrigin, $requestOrigin) === 0) {
    header('Access-Control-Allow-Origin: ' . $allowedOrigin);
    header('Vary: Origin');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/master_data.php';
require_once __DIR__ . '/handlers/common.php';
require_once __DIR__ . '/handlers/session.php';
require_once __DIR__ . '/handlers/customers.php';
require_once __DIR__ . '/handlers/admin.php';
require_once __DIR__ . '/handlers/customer_detail.php';
require_once __DIR__ . '/handlers/invoices.php';
require_once __DIR__ . '/handlers/purchases.php';
require_once __DIR__ . '/handlers/expenses.php';
require_once __DIR__ . '/handlers/reports.php';
require_once __DIR__ . '/handlers/operations.php';
require_once __DIR__ . '/handlers/hr_finance.php';
require_once __DIR__ . '/handlers/admin_ops.php';
require_once __DIR__ . '/../includes/fixed_assets.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_tenant();
$tenantId = current_tenant_id();
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// Every state-changing request must carry the session CSRF token (X-CSRF-Token header).
if ($method !== 'GET' && $method !== 'HEAD' && !verify_csrf_token($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid or missing CSRF token']);
    exit;
}

// Handlers that echo their own response.
$legacyHandlers = [
    'auth_status' => 'api_legacy_auth_status',
    'dashboard' => 'api_legacy_dashboard',
    'sidebar' => 'api_legacy_sidebar',
    'customers' => 'api_legacy_customers',
    'super_admin' => 'api_legacy_super_admin',
    'annual_closing' => 'api_legacy_annual_closing',
    'financial_periods' => 'api_legacy_financial_periods',
    'settings' => 'api_legacy_settings',
    'backup' => 'api_legacy_backup',
    'platform_tenants' => 'api_legacy_platform_tenants',
];

// Handlers that return ['status', 'body'].
$accountingHandlers = [
    'invoices' => 'api_invoices',
    'invoice_detail' => 'api_invoice_detail',
    'customer_detail' => 'api_customer_detail',
    'customer_car' => 'api_customer_car',
    'purchases' => 'api_purchases',
    'expenses' => 'api_expenses',
    'report' => 'api_report',
    'pos_checkout' => 'api_pos_checkout',
    'expense_transfers' => 'api_expense_transfers',
    'customer_statement' => 'api_customer_statement',
    'payroll_report' => 'api_payroll_report',
    'payments' => 'api_payments',
    'customer_credit' => 'api_customer_credit',
    'employee_adjustments' => 'api_employee_adjustments',
    'payroll' => 'api_payroll',
    'inventory_issues' => 'api_inventory_issues',
    'departments' => 'api_departments',
    'users' => 'api_users',
    'fixed_assets' => 'api_fixed_assets',
];

try {
    if (isset($legacyHandlers[$action])) {
        $legacyHandlers[$action]($pdo, (int) $tenantId, $method, $action);
    } elseif (in_array($action, ['products', 'services', 'suppliers', 'employees'], true)) {
        handle_master_data($pdo, $action, (int) $tenantId, $method);
    } elseif (isset($accountingHandlers[$action])) {
        $handler = $accountingHandlers[$action];
        $input = $method === 'GET' ? [] : api_input();
        api_emit(api_dispatch(static fn () => $handler($pdo, (int) $tenantId, $method, $_GET, $input)));
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action: ' . $action]);
    }
} catch (Throwable $e) {
    error_log('API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
