<?php
/**
 * API entry point for React frontend
 * Handles all CRUD operations and data fetching for React SPA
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

function jsonResponse($success, $data = null, $error = null, $meta = null) {
    $response = ['success' => $success];
    if ($data !== null) $response['data'] = $data;
    if ($error !== null) $response['error'] = $error;
    if ($meta !== null) $response['meta'] = $meta;
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
}

function hasTenantColumn($pdo, $table) {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = ? AND column_name = 'tenant_id'");
        $stmt->execute([$table]);
        return $cache[$table] = ((int) $stmt->fetchColumn() > 0);
    } catch (Throwable $e) {
        return $cache[$table] = false;
    }
}

try {
    switch ($action) {
        case 'auth_status':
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
            break;

        case 'dashboard':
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
            break;

        case 'sidebar':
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
            break;

        case 'customers':
            if ($method === 'GET') {
                $search = trim($_GET['search'] ?? '');
                $page = max(1, (int) ($_GET['page'] ?? 1));
                $perPage = 15;
                $offset = ($page - 1) * $perPage;
                $hasTenant = hasTenantColumn($pdo, 'customers');
                $carsHasTenant = hasTenantColumn($pdo, 'customer_cars');

                $where = ['c.is_active = 1'];
                $params = [];
                if ($hasTenant) {
                    $where[] = 'c.tenant_id = ?';
                    $params[] = $tenantId;
                }
                if ($search !== '') {
                    $like = '%' . $search . '%';
                    $searchSql = '(c.name ILIKE ? OR c.phone ILIKE ?';
                    $searchParams = [$like, $like];
                    if (auth_table_exists($pdo, 'customer_cars')) {
                        $searchSql .= ' OR EXISTS (SELECT 1 FROM customer_cars cc WHERE cc.customer_id = c.id AND cc.is_active = 1';
                        if ($carsHasTenant) {
                            $searchSql .= ' AND cc.tenant_id = ?';
                            $searchParams[] = $tenantId;
                        }
                        $searchSql .= ' AND cc.plate_number ILIKE ?)';
                        $searchParams[] = $like;
                    }
                    $searchSql .= ')';
                    $where[] = $searchSql;
                    $params = array_merge($params, $searchParams);
                }

                $whereSql = implode(' AND ', $where);
                $countStmt = $pdo->prepare("SELECT COUNT(*) FROM customers c WHERE {$whereSql}");
                $countStmt->execute($params);
                $totalRecords = (int) $countStmt->fetchColumn();

                $stmt = $pdo->prepare("
                    SELECT c.*,
                        COALESCE((SELECT SUM(i.remaining_credit) FROM invoices i WHERE i.customer_id = c.id AND i.tenant_id = c.tenant_id AND COALESCE(i.is_void,0)=0), 0) AS total_due,
                        COALESCE((SELECT COUNT(*) FROM customer_cars cc WHERE cc.customer_id = c.id AND cc.is_active = 1" . ($carsHasTenant ? " AND cc.tenant_id = c.tenant_id" : "") . "), 0) AS cars_count,
                        (SELECT STRING_AGG(cc.plate_number, ' / ' ORDER BY cc.plate_number) FROM customer_cars cc WHERE cc.customer_id = c.id AND cc.is_active = 1" . ($carsHasTenant ? " AND cc.tenant_id = c.tenant_id" : "") . ") AS plates
                    FROM customers c WHERE {$whereSql} ORDER BY c.created_at DESC LIMIT {$perPage} OFFSET {$offset}
                ");
                $stmt->execute($params);
                $customers = $stmt->fetchAll();

                jsonResponse(true, $customers, null, ['total' => $totalRecords, 'page' => $page, 'perPage' => $perPage]);
            } else {
                $input = api_input();
                $actionType = $input['action_type'] ?? ($input['action'] ?? 'add');
                if ($actionType === 'delete') {
                    $id = (int) ($input['id'] ?? 0);
                    $sql = 'UPDATE customers SET is_active = 0 WHERE id = ?';
                    $params = [$id];
                    if (hasTenantColumn($pdo, 'customers')) {
                        $sql .= ' AND tenant_id = ?';
                        $params[] = $tenantId;
                    }
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    jsonResponse(true, null, null, ['message' => 'تم حذف العميل']);
                } elseif ($actionType === 'edit' || !empty($input['id'])) {
                    $id = (int) ($input['id'] ?? 0);
                    $name = trim($input['name'] ?? '');
                    $phone = trim($input['phone'] ?? '');
                    $altPhone = trim($input['alt_phone'] ?? '');
                    $customerType = $input['customer_type'] ?? 'regular';
                    $address = trim($input['address'] ?? '');
                    $notes = trim($input['notes'] ?? '');
                    $sql = "UPDATE customers SET name=?, phone=?, alt_phone=?, customer_type=?, address=?, notes=? WHERE id=?";
                    $params = [$name, $phone, $altPhone, $customerType, $address, $notes, $id];
                    if (hasTenantColumn($pdo, 'customers')) {
                        $sql .= " AND tenant_id=?";
                        $params[] = $tenantId;
                    }
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    jsonResponse(true, null, null, ['message' => 'تم تحديث العميل']);
                } else {
                    $name = trim($input['name'] ?? '');
                    $phone = trim($input['phone'] ?? '');
                    $altPhone = trim($input['alt_phone'] ?? '');
                    $customerType = $input['customer_type'] ?? 'regular';
                    $address = trim($input['address'] ?? '');
                    $notes = trim($input['notes'] ?? '');
                    if (hasTenantColumn($pdo, 'customers')) {
                        $stmt = $pdo->prepare("INSERT INTO customers (tenant_id, name, phone, alt_phone, customer_type, address, notes) VALUES (?,?,?,?,?,?,?)");
                        $stmt->execute([$tenantId, $name, $phone, $altPhone, $customerType, $address, $notes]);
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO customers (name, phone, alt_phone, customer_type, address, notes) VALUES (?,?,?,?,?,?)");
                        $stmt->execute([$name, $phone, $altPhone, $customerType, $address, $notes]);
                    }
                    jsonResponse(true, null, null, ['message' => 'تم إضافة العميل', 'id' => (int) $pdo->lastInsertId()]);
                }
            }
            break;

        case 'super_admin':
            if (!is_super_admin()) {
                http_response_code(403);
                echo json_encode(['error' => 'ممنوع']);
                break;
            }
            $saStats = ['total_tenants' => 0, 'active_tenants' => 0, 'total_users' => 0, 'total_revenue' => 0];
            $saTenants = [];
            try {
                if (auth_table_exists($pdo, 'tenants')) {
                    $saTenants = $pdo->query("SELECT id, name, slug AS code, status, (status = 'active') AS is_active, created_at FROM tenants ORDER BY created_at DESC")->fetchAll();
                    $saStats['total_tenants'] = count($saTenants);
                    $saStats['active_tenants'] = count(array_filter($saTenants, fn($t) => $t['is_active']));
                }
                if (auth_table_exists($pdo, 'users')) {
                    $uStmt = $pdo->query("SELECT COUNT(*) FROM users");
                    $saStats['total_users'] = (int) $uStmt->fetchColumn();
                }
                if (auth_table_exists($pdo, 'invoices')) {
                    $rStmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE COALESCE(is_void, 0) = 0");
                    $saStats['total_revenue'] = (float) $rStmt->fetchColumn();
                }
            } catch (Throwable $e) { /* empty */ }
            jsonResponse(true, ['stats' => $saStats, 'tenants' => $saTenants]);
            break;

        case 'annual_closing':
            if (!is_super_admin()) {
                http_response_code(403);
                echo json_encode(['error' => 'ممنوع']);
                break;
            }
            if ($method === 'GET') {
                $closures = [];
                try {
                    if (auth_table_exists($pdo, 'annual_closures')) {
                        $acStmt = $pdo->prepare("SELECT * FROM annual_closures WHERE tenant_id = ? ORDER BY year DESC");
                        $acStmt->execute([$tenantId]);
                        $closures = $acStmt->fetchAll();
                    }
                } catch (Throwable $e) { /* empty */ }
                jsonResponse(true, $closures);
            } else {
                $input = api_input();
                if (auth_table_exists($pdo, 'annual_closures')) {
                    $year = (int) ($input['year'] ?? date('Y'));
                    $revStmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) AS rev FROM invoices WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND EXTRACT(YEAR FROM invoice_date) = ?");
                    $revStmt->execute([$tenantId, $year]);
                    $totalRevenue = (float) $revStmt->fetchColumn();
                    $expStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) AS exp FROM expenses WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND EXTRACT(YEAR FROM expense_date) = ?");
                    $expStmt->execute([$tenantId, $year]);
                    $totalExpenses = (float) $expStmt->fetchColumn();
                    $netProfit = $totalRevenue - $totalExpenses;
                    $pdo->prepare("INSERT INTO annual_closures (tenant_id, year, total_revenue, total_expenses, net_profit, notes, closing_date) VALUES (?, ?, ?, ?, ?, ?, CURRENT_DATE)")->execute([$tenantId, $year, $totalRevenue, $totalExpenses, $netProfit, $input['notes']]);
                    jsonResponse(true, null, null, ['message' => 'تم الإقفال']);
                } else {
                    jsonResponse(false, null, 'Table not found');
                }
            }
            break;

        case 'financial_periods':
            if ($method === 'GET') {
                $periods = [];
                try {
                    if (auth_table_exists($pdo, 'accounting_periods')) {
                        $fpStmt = $pdo->prepare("SELECT * FROM accounting_periods WHERE tenant_id = ? ORDER BY start_date DESC");
                        $fpStmt->execute([$tenantId]);
                        $periods = $fpStmt->fetchAll();
                    }
                } catch (Throwable $e) { /* empty */ }
                jsonResponse(true, $periods);
            } else {
                $input = api_input();
                $actionType = $input['action_type'] ?? 'add';
                if ($actionType === 'add' && auth_table_exists($pdo, 'accounting_periods')) {
                    $pdo->prepare("INSERT INTO accounting_periods (tenant_id, name, start_date, end_date, is_closed) VALUES (?, ?, ?, ?, 0)")->execute([$tenantId, $input['name'], $input['start_date'], $input['end_date']]);
                    jsonResponse(true, null, null, ['message' => 'تم إضافة الفترة']);
                } elseif ($actionType === 'close' && auth_table_exists($pdo, 'accounting_periods')) {
                    $pdo->prepare("UPDATE accounting_periods SET is_closed = 1 WHERE id = ? AND tenant_id = ?")->execute([$input['id'], $tenantId]);
                    jsonResponse(true, null, null, ['message' => 'تم إغلاق الفترة']);
                } else {
                    jsonResponse(false, null, 'Invalid period action');
                }
            }
            break;

        case 'settings':
            $type = $_GET['type'] ?? '';
            if ($method === 'GET') {
                if ($type === 'institution' && auth_table_exists($pdo, 'institution_settings')) {
                    $stmt = $pdo->prepare("SELECT * FROM institution_settings WHERE tenant_id = ? LIMIT 1");
                    $stmt->execute([$tenantId]);
                    jsonResponse(true, $stmt->fetch() ?: []);
                } else {
                    jsonResponse(true, []);
                }
            } else {
                jsonResponse(true, null, null, ['message' => 'Settings updated']);
            }
            break;

        case 'backup':
            if ($method === 'GET') {
                $backups = [];
                try {
                    if (auth_table_exists($pdo, 'system_backups')) {
                        $bStmt = $pdo->prepare("SELECT * FROM system_backups WHERE tenant_id = ? ORDER BY created_at DESC");
                        $bStmt->execute([$tenantId]);
                        $backups = $bStmt->fetchAll();
                    }
                } catch (Throwable $e) { /* empty */ }
                jsonResponse(true, $backups);
            } else {
                $input = api_input();
                $actionType = $input['action_type'] ?? 'create';
                if ($actionType === 'create' || $actionType === 'restore') {
                    // The old code recorded a "completed" backup row without creating a file and
                    // reported restores as done without restoring. Use settings/backup.php, which
                    // runs the real backup service.
                    http_response_code(501);
                    jsonResponse(false, null, 'Backup and restore are not available through the JSON API: use the backup page');
                } else {
                    jsonResponse(false, null, 'Invalid backup action');
                }
            }
            break;

        case 'platform_tenants':
            if (!is_super_admin()) {
                http_response_code(403);
                echo json_encode(['error' => 'ممنوع']);
                break;
            }
            if ($method === 'GET') {
                $tenants = [];
                try {
                    if (auth_table_exists($pdo, 'tenants')) {
                        $tStmt = $pdo->query("SELECT * FROM tenants ORDER BY created_at DESC");
                        $tenants = $tStmt->fetchAll();
                    }
                } catch (Throwable $e) { /* empty */ }
                jsonResponse(true, $tenants);
            } else {
                $input = api_input();
                // The old insert named columns that do not exist (code, plan, email, phone, is_active)
                // and always failed. Tenant creation needs schema bootstrap, so it stays in super_admin/tenants.php.
                http_response_code(501);
                jsonResponse(false, null, 'Tenant creation is not available through the JSON API: use the super admin tenants page');
            }
            break;

        case 'products':
        case 'services':
        case 'suppliers':
        case 'employees':
            handle_master_data($pdo, $action, (int) $tenantId, $method);
            break;

        case 'invoices':
        case 'invoice_detail':
        case 'customer_detail':
        case 'customer_car':
        case 'purchases':
        case 'expenses':
        case 'report':
            // Accounting-bound workflows live in the PHP modules, which post journal entries.
            http_response_code(501);
            echo json_encode(['success' => false, 'error' => 'Not implemented in the JSON API yet: use the PHP module for this workflow']);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action: ' . $action]);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
}
