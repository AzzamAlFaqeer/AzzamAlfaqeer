<?php
/**
 * Platform administration, closing, periods, settings and backup endpoints.
 * Moved out of api/index.php unchanged; each function echoes its JSON response.
 */

function api_legacy_super_admin(PDO $pdo, int $tenantId, string $method, string $action): void
{
    if (!is_super_admin()) {
        http_response_code(403);
        echo json_encode(['error' => 'ممنوع']);
        return;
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
    return;
}

function api_legacy_annual_closing(PDO $pdo, int $tenantId, string $method, string $action): void
{
    if (!is_super_admin()) {
        http_response_code(403);
        echo json_encode(['error' => 'ممنوع']);
        return;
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
    return;
}

function api_legacy_financial_periods(PDO $pdo, int $tenantId, string $method, string $action): void
{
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
    return;
}

function api_legacy_settings(PDO $pdo, int $tenantId, string $method, string $action): void
{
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
    return;
}

function api_legacy_backup(PDO $pdo, int $tenantId, string $method, string $action): void
{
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
    return;
}

function api_legacy_platform_tenants(PDO $pdo, int $tenantId, string $method, string $action): void
{
    if (!is_super_admin()) {
        http_response_code(403);
        echo json_encode(['error' => 'ممنوع']);
        return;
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
    return;
}
