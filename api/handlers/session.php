<?php
/**
 * Session, sidebar and dashboard endpoints.
 * Moved out of api/index.php unchanged; each function echoes its JSON response.
 */

function api_legacy_auth_status(PDO $pdo, int $tenantId, string $method, string $action): void
{
    echo json_encode([
        'authenticated' => true,
        'user' => [
            'id' => (int) $_SESSION['user_id'],
            'username' => (string) $_SESSION['username'],
            'full_name' => (string) $_SESSION['full_name'],
            'role' => (string) $_SESSION['user_role'],
            'tenant_name' => function_exists('current_tenant_name') ? current_tenant_name() : '',
        ],
        'csrf_token' => generate_csrf_token(),
    ]);
    return;
}

function api_legacy_dashboard(PDO $pdo, int $tenantId, string $method, string $action): void
{
    $today = date('Y-m-d');
    $currentMonthStart = date('Y-m-01');
    $currentMonthEnd = date('Y-m-t');
    $previousMonthStart = date('Y-m-01', strtotime('first day of last month'));
    $previousMonthEnd = date('Y-m-t', strtotime('last day of last month'));
    $data = [];

    $stmt = $pdo->prepare("SELECT COUNT(*) AS invoice_count, COALESCE(SUM(cash_paid), 0) AS total_cash, COALESCE(SUM(network_paid), 0) AS total_network, COALESCE(SUM(credit_amount), 0) AS total_credit, COALESCE(SUM(total_amount), 0) AS total_revenue FROM invoices WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND DATE(invoice_date) = ?");
    $stmt->execute([$tenantId, $today]);
    $data['todayStats'] = $stmt->fetch() ?: ['invoice_count' => 0, 'total_cash' => 0, 'total_network' => 0, 'total_credit' => 0, 'total_revenue' => 0];

    $stmt = $pdo->prepare("SELECT COUNT(*) AS invoice_count, COALESCE(SUM(total_amount), 0) AS revenue, COALESCE(SUM(cash_paid), 0) AS cash_collected, COALESCE(SUM(network_paid), 0) AS network_collected, COALESCE(SUM(credit_amount), 0) AS credit_created FROM invoices WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND DATE(invoice_date) BETWEEN ? AND ?");
    $stmt->execute([$tenantId, $currentMonthStart, $currentMonthEnd]);
    $data['currentMonthStats'] = $stmt->fetch() ?: ['invoice_count' => 0, 'revenue' => 0, 'cash_collected' => 0, 'network_collected' => 0, 'credit_created' => 0];

    $stmt->execute([$tenantId, $previousMonthStart, $previousMonthEnd]);
    $data['previousMonthStats'] = $stmt->fetch() ?: ['invoice_count' => 0, 'revenue' => 0];

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END), 0) AS customer_payments_cash, COALESCE(SUM(CASE WHEN payment_method = 'network' THEN amount ELSE 0 END), 0) AS customer_payments_network FROM customer_payments WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND DATE(payment_date) = ?");
    $stmt->execute([$tenantId, $today]);
    $data['todayCollections'] = $stmt->fetch() ?: ['customer_payments_cash' => 0, 'customer_payments_network' => 0];

    $stmt->execute([$tenantId, $currentMonthStart, $currentMonthEnd]);
    $data['monthCollections'] = $stmt->fetch() ?: ['customer_payments_cash' => 0, 'customer_payments_network' => 0];

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(remaining_credit), 0) AS total_credit FROM invoices WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND remaining_credit > 0");
    $stmt->execute([$tenantId]);
    $data['creditTotals'] = $stmt->fetch() ?: ['total_credit' => 0];

    $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM customers WHERE tenant_id = ? AND is_active = 1");
    $stmt->execute([$tenantId]);
    $data['customersCount'] = $stmt->fetch() ?: ['count' => 0];

    $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM employees WHERE tenant_id = ? AND is_active = 1");
    $stmt->execute([$tenantId]);
    $data['employeesCount'] = $stmt->fetch() ?: ['count' => 0];

    $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM products WHERE tenant_id = ? AND is_active = 1 AND current_stock <= min_stock");
    $stmt->execute([$tenantId]);
    $data['lowStockCount'] = $stmt->fetch() ?: ['count' => 0];

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) AS total FROM expenses WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND expense_date = ?");
    $stmt->execute([$tenantId, $today]);
    $data['todayExpenses'] = $stmt->fetch() ?: ['total' => 0];

    $stmt->execute([$tenantId, $currentMonthStart, $currentMonthEnd]);
    $data['monthlyExpenses'] = $stmt->fetch() ?: ['total' => 0];

    if (auth_table_exists($pdo, 'employee_salary_payments')) {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(actual_paid_amount), 0) AS total, COALESCE(SUM(remaining_amount), 0) AS remaining FROM employee_salary_payments WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND period_end BETWEEN ? AND ?");
        $stmt->execute([$tenantId, $currentMonthStart, $currentMonthEnd]);
        $data['monthlyPayroll'] = $stmt->fetch() ?: ['total' => 0, 'remaining' => 0];
    } else {
        $data['monthlyPayroll'] = ['total' => 0, 'remaining' => 0];
    }

    $stmt = $pdo->prepare("SELECT i.invoice_number, i.invoice_date, i.total_amount, i.cash_paid, i.network_paid, i.remaining_credit, i.status, c.name AS customer_name FROM invoices i LEFT JOIN customers c ON i.customer_id = c.id AND c.tenant_id = i.tenant_id WHERE i.tenant_id = ? AND COALESCE(i.is_void, 0) = 0 ORDER BY i.created_at DESC LIMIT 8");
    $stmt->execute([$tenantId]);
    $data['recentInvoices'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT i.invoice_number, i.invoice_date, i.remaining_credit, c.name AS customer_name FROM invoices i LEFT JOIN customers c ON i.customer_id = c.id AND c.tenant_id = i.tenant_id WHERE i.tenant_id = ? AND COALESCE(i.is_void, 0) = 0 AND i.remaining_credit > 0 ORDER BY i.remaining_credit DESC, i.invoice_date DESC LIMIT 6");
    $stmt->execute([$tenantId]);
    $data['creditInvoices'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT name, current_stock, min_stock, unit FROM products WHERE tenant_id = ? AND is_active = 1 AND current_stock <= min_stock ORDER BY current_stock ASC, name ASC LIMIT 6");
    $stmt->execute([$tenantId]);
    $data['lowStockAlerts'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT p.purchase_number, p.purchase_date, p.remaining_amount, COALESCE(s.name, 'مورد') AS supplier_name FROM purchases p LEFT JOIN suppliers s ON s.id = p.supplier_id AND s.tenant_id = p.tenant_id WHERE p.tenant_id = ? AND COALESCE(p.is_void, 0) = 0 AND p.remaining_amount > 0 ORDER BY p.remaining_amount DESC, p.purchase_date DESC LIMIT 6");
    $stmt->execute([$tenantId]);
    $data['supplierBalances'] = $stmt->fetchAll();

    jsonResponse(true, $data);
    return;
}

function api_legacy_sidebar(PDO $pdo, int $tenantId, string $method, string $action): void
{
    $currentRole = (string) ($_SESSION['user_role'] ?? '');
    $isAdminLevel = in_array($currentRole, ['admin', 'super_admin'], true);
    $isSuperAdminLevel = $currentRole === 'super_admin';
    $tableExists = static function (string $tableName) use ($pdo): bool {
        return isset($pdo) && function_exists('auth_table_exists') && auth_table_exists($pdo, $tableName);
    };
    jsonResponse(true, [
        'role' => $currentRole,
        'is_admin' => $isAdminLevel,
        'is_super_admin' => $isSuperAdminLevel,
        'has_customers' => $tableExists('customers'),
        'has_services' => $tableExists('services'),
        'has_products' => $tableExists('products'),
        'has_suppliers' => $tableExists('suppliers'),
        'has_purchases' => $tableExists('purchases'),
        'has_employees' => $tableExists('employees'),
        'has_expenses' => $tableExists('expenses'),
        'has_invoices' => $tableExists('invoices'),
        'has_payments' => $tableExists('payment_vouchers') || $tableExists('receipt_vouchers'),
        'has_fixed_assets' => $tableExists('fixed_assets'),
        'has_users' => $tableExists('users'),
        'has_institution_settings' => $tableExists('institution_settings'),
        'has_backups' => $tableExists('system_backups'),
        'has_platform' => $tableExists('tenants'),
    ]);
    return;
}
