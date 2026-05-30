<?php
$scriptPath = str_replace('\\', '/', parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');
$currentRole = (string) ($_SESSION['user_role'] ?? '');
$isAdminLevel = in_array($currentRole, ['admin', 'super_admin'], true);
$isSuperAdminLevel = $currentRole === 'super_admin';

$tableExists = static function (string $tableName): bool {
    global $pdo;
    return isset($pdo) && $pdo instanceof PDO && function_exists('auth_table_exists') && auth_table_exists($pdo, $tableName);
};

$hasCustomers = $tableExists('customers');
$hasServices = $tableExists('services');
$hasProducts = $tableExists('products');
$hasSuppliers = $tableExists('suppliers');
$hasPurchases = $tableExists('purchases');
$hasEmployees = $tableExists('employees');
$hasExpenses = $tableExists('expenses');
$hasInvoices = $tableExists('invoices');
$hasPayments = $tableExists('payment_vouchers') || $tableExists('receipt_vouchers') || $tableExists('general_payment_vouchers') || $tableExists('general_receipt_vouchers');
$hasReports = $hasInvoices || $hasExpenses || $hasPurchases || $hasEmployees;
$hasFixedAssets = $tableExists('fixed_assets');
$hasUsers = $tableExists('users');
$hasInstitutionSettings = $tableExists('institution_settings');
$hasBackups = $tableExists('system_backups') || $hasInstitutionSettings;
$hasPlatform = $tableExists('tenants');

$canViewInvoices = $hasInvoices && has_permission('invoices');
$canViewCustomers = $hasCustomers && has_permission('customers');
$canViewServices = $hasServices && has_permission('services');
$canViewProducts = $hasProducts && has_permission('products');
$canViewInventoryIssues = $hasProducts && has_permission('inventory_issues');
$canViewPurchases = $hasPurchases && has_permission('purchases');
$canViewSuppliers = $hasSuppliers && has_permission('suppliers');
$canViewEmployees = $hasEmployees && has_permission('employees');
$canViewExpenses = $hasExpenses && has_permission('expenses');
$canViewReports = $hasReports && has_permission('reports');
$canViewFixedAssets = $hasFixedAssets && has_permission('reports');

$isDashboard = str_ends_with($scriptPath, '/car_detailing_system/index.php') || str_ends_with($scriptPath, '/car_detailing_system/');
$isPos = str_contains($scriptPath, '/modules/invoices/pos.php');
$isInvoices = str_contains($scriptPath, '/modules/invoices/');
$isCustomers = str_contains($scriptPath, '/modules/customers/');
$isServices = str_contains($scriptPath, '/modules/services/');
$isServiceDepartments = str_contains($scriptPath, '/modules/services/departments.php');
$isInventoryIssues = str_contains($scriptPath, '/modules/products/issues.php');
$isProducts = str_contains($scriptPath, '/modules/products/') && !$isInventoryIssues;
$isPurchases = str_contains($scriptPath, '/modules/purchases/');
$isSuppliers = str_contains($scriptPath, '/modules/suppliers/');
$isInventory = $isProducts || $isInventoryIssues || $isPurchases || $isSuppliers;
$isEmployees = str_contains($scriptPath, '/modules/employees/');
$isExpenses = str_contains($scriptPath, '/modules/expenses/');
$isPayments = str_contains($scriptPath, '/modules/payments/');
$isReports = str_contains($scriptPath, '/modules/reports/');
$isFixedAssets = str_contains($scriptPath, '/modules/fixed-assets/') || str_contains($scriptPath, '/modules/reports/fixed_assets.php');
$isUsers = str_contains($scriptPath, '/modules/users/');
$isSettings = str_contains($scriptPath, '/modules/settings/');
$isBackup = str_contains($scriptPath, '/modules/settings/backup.php') || str_contains($scriptPath, '/modules/settings/backup_download.php');
$isGuide = str_contains($scriptPath, '/modules/help/');
$isPlatform = str_contains($scriptPath, '/modules/platform/');
$isSystemInfo = $isSettings || $isBackup || $isGuide || $isPlatform;
$isOnPlatform = $isPlatform && $isSuperAdminLevel;
?>

<ul class="nav flex-column">
    <li class="nav-item">
        <a class="nav-link <?php echo $isDashboard ? 'active' : ''; ?>" href="/car_detailing_system/index.php">
            <i class="fas fa-home"></i>
            <span>الرئيسية</span>
        </a>
    </li>

    <?php if ($isSuperAdminLevel && $hasPlatform): ?>
    <li class="nav-item">
        <a class="nav-link <?php echo $isPlatform ? 'active' : ''; ?>" href="/car_detailing_system/super_admin/index.php">
            <i class="fas fa-tachometer-alt"></i>
            <span>لوحة التحكم</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo str_contains($scriptPath, '/super_admin/tenants.php') || (isset($_GET['page']) && $_GET['page'] === 'tenants') ? 'active' : ''; ?>" href="/car_detailing_system/super_admin/tenants.php">
            <i class="fas fa-building"></i>
            <span>المؤسسات</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo str_contains($scriptPath, '/super_admin/users.php') ? 'active' : ''; ?>" href="/car_detailing_system/super_admin/users.php">
            <i class="fas fa-users"></i>
            <span>المستخدمين</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo str_contains($scriptPath, '/super_admin/db_monitoring.php') ? 'active' : ''; ?>" href="/car_detailing_system/super_admin/db_monitoring.php">
            <i class="fas fa-database"></i>
            <span>قواعد البيانات</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo str_contains($scriptPath, '/super_admin/migrations.php') ? 'active' : ''; ?>" href="/car_detailing_system/super_admin/migrations.php">
            <i class="fas fa-arrow-up"></i>
            <span>التحديثات</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo str_contains($scriptPath, '/super_admin/logs.php') ? 'active' : ''; ?>" href="/car_detailing_system/super_admin/logs.php">
            <i class="fas fa-journal-text"></i>
            <span>السجلات</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo str_contains($scriptPath, '/super_admin/security.php') ? 'active' : ''; ?>" href="/car_detailing_system/super_admin/security.php">
            <i class="fas fa-shield-lock"></i>
            <span>الأمان</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo str_contains($scriptPath, '/super_admin/storage.php') ? 'active' : ''; ?>" href="/car_detailing_system/super_admin/storage.php">
            <i class="fas fa-hdd-stack"></i>
            <span>التخزين</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo str_contains($scriptPath, '/super_admin/notifications.php') ? 'active' : ''; ?>" href="/car_detailing_system/super_admin/notifications.php">
            <i class="fas fa-bell"></i>
            <span>الإشعارات</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo str_contains($scriptPath, '/super_admin/annual_closing.php') || str_contains($scriptPath, '/modules/platform/annual_closing') ? 'active' : ''; ?>" href="/car_detailing_system/super_admin/annual_closing.php">
            <i class="fas fa-file-contract"></i>
            <span>الإقفال السنوي</span>
        </a>
    </li>
    <?php endif; ?>

    <?php if (!$isOnPlatform && $canViewInvoices): ?>
    <li class="nav-item">
        <a class="nav-link <?php echo $isPos ? 'active' : ''; ?>" href="/car_detailing_system/modules/invoices/pos.php">
            <i class="fas fa-cash-register"></i>
            <span>نقطة البيع</span>
        </a>
    </li>

    <li class="nav-item">
        <a class="nav-link <?php echo $isInvoices && !$isPos ? 'active' : ''; ?>" href="/car_detailing_system/modules/invoices/index.php">
            <i class="fas fa-file-invoice"></i>
            <span>الفواتير</span>
        </a>
    </li>
    <?php endif; ?>

    <?php if (!$isOnPlatform && $canViewCustomers): ?>
    <li class="nav-item">
        <a class="nav-link <?php echo $isCustomers ? 'active' : ''; ?>" href="#customersSubmenu" data-bs-toggle="collapse" aria-expanded="<?php echo $isCustomers ? 'true' : 'false'; ?>">
            <i class="fas fa-users"></i>
            <span>العملاء</span>
            <i class="fas fa-chevron-down nav-caret"></i>
        </a>
        <ul class="collapse <?php echo $isCustomers ? 'show' : ''; ?>" id="customersSubmenu">
            <li class="nav-item">
                <a class="nav-link <?php echo $scriptPath === '/car_detailing_system/modules/customers/index.php' || $scriptPath === '/car_detailing_system/modules/customers/view.php' ? 'active' : ''; ?>" href="/car_detailing_system/modules/customers/index.php">
                    <i class="fas fa-address-book"></i>
                    <span>إدارة العملاء</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $scriptPath === '/car_detailing_system/modules/customers/credit.php' || $scriptPath === '/car_detailing_system/modules/customers/settlement.php' ? 'active' : ''; ?>" href="/car_detailing_system/modules/customers/credit.php">
                    <i class="fas fa-hand-holding-dollar"></i>
                    <span>الذمم</span>
                </a>
            </li>
            <?php if ($canViewReports): ?>
            <li class="nav-item">
                <a class="nav-link <?php echo $scriptPath === '/car_detailing_system/modules/customers/statements.php' ? 'active' : ''; ?>" href="/car_detailing_system/modules/customers/statements.php">
                    <i class="fas fa-file-lines"></i>
                    <span>كشوف الحساب</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </li>
    <?php endif; ?>

    <?php if (!$isOnPlatform && $canViewServices): ?>
    <li class="nav-item">
        <a class="nav-link <?php echo $scriptPath === '/car_detailing_system/modules/services/index.php' ? 'active' : ''; ?>" href="/car_detailing_system/modules/services/index.php">
            <i class="fas fa-concierge-bell"></i>
            <span>الخدمات</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $isServiceDepartments ? 'active' : ''; ?>" href="/car_detailing_system/modules/services/departments.php">
            <i class="fas fa-layer-group"></i>
            <span>أقسام الخدمات</span>
        </a>
    </li>
    <?php endif; ?>

    <?php if (!$isOnPlatform && ($canViewProducts || $canViewInventoryIssues || $canViewPurchases || $canViewSuppliers)): ?>
    <li class="nav-item">
        <a class="nav-link <?php echo $isInventory ? 'active' : ''; ?>" href="#inventorySubmenu" data-bs-toggle="collapse" aria-expanded="<?php echo $isInventory ? 'true' : 'false'; ?>">
            <i class="fas fa-boxes"></i>
            <span>المخزون والمشتريات</span>
            <i class="fas fa-chevron-down nav-caret"></i>
        </a>
        <ul class="collapse <?php echo $isInventory ? 'show' : ''; ?>" id="inventorySubmenu">
            <?php if ($canViewProducts): ?>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $isProducts ? 'active' : ''; ?>" href="/car_detailing_system/modules/products/index.php">
                    <i class="fas fa-box-open"></i>
                    <span>المنتجات</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if ($canViewInventoryIssues): ?>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $isInventoryIssues ? 'active' : ''; ?>" href="/car_detailing_system/modules/products/issues.php">
                    <i class="fas fa-right-left"></i>
                    <span>الصرف المخزني</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if ($canViewPurchases): ?>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $scriptPath === '/car_detailing_system/modules/purchases/index.php' ? 'active' : ''; ?>" href="/car_detailing_system/modules/purchases/index.php">
                    <i class="fas fa-cart-plus"></i>
                    <span>إضافة مشتريات</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $scriptPath === '/car_detailing_system/modules/purchases/list.php' || $scriptPath === '/car_detailing_system/modules/purchases/view.php' ? 'active' : ''; ?>" href="/car_detailing_system/modules/purchases/list.php">
                    <i class="fas fa-file-lines"></i>
                    <span>فواتير الشراء</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if ($canViewSuppliers): ?>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $isSuppliers ? 'active' : ''; ?>" href="/car_detailing_system/modules/suppliers/index.php">
                    <i class="fas fa-truck"></i>
                    <span>الموردون</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </li>
    <?php endif; ?>

    <?php if ($canViewEmployees): ?>
    <li class="nav-item">
        <a class="nav-link <?php echo $isEmployees ? 'active' : ''; ?>" href="#employeesSubmenu" data-bs-toggle="collapse" aria-expanded="<?php echo $isEmployees ? 'true' : 'false'; ?>">
            <i class="fas fa-user-tie"></i>
            <span>الموظفون</span>
            <i class="fas fa-chevron-down nav-caret"></i>
        </a>
        <ul class="collapse <?php echo $isEmployees ? 'show' : ''; ?>" id="employeesSubmenu">
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $scriptPath === '/car_detailing_system/modules/employees/index.php' ? 'active' : ''; ?>" href="/car_detailing_system/modules/employees/index.php">
                    <i class="fas fa-id-badge"></i>
                    <span>إدارة الموظفين</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $scriptPath === '/car_detailing_system/modules/employees/adjustments.php' ? 'active' : ''; ?>" href="/car_detailing_system/modules/employees/adjustments.php">
                    <i class="fas fa-list-check"></i>
                    <span>السلف والغرامات</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $scriptPath === '/car_detailing_system/modules/employees/payroll.php' ? 'active' : ''; ?>" href="/car_detailing_system/modules/employees/payroll.php">
                    <i class="fas fa-money-check-dollar"></i>
                    <span>صرف الرواتب</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $scriptPath === '/car_detailing_system/modules/employees/payroll_report.php' ? 'active' : ''; ?>" href="/car_detailing_system/modules/employees/payroll_report.php">
                    <i class="fas fa-chart-line"></i>
                    <span>تقارير الرواتب</span>
                </a>
            </li>
        </ul>
    </li>
    <?php endif; ?>

    <?php if ($isAdminLevel && $hasUsers): ?>
    <li class="nav-item">
        <a class="nav-link <?php echo $isUsers ? 'active' : ''; ?>" href="/car_detailing_system/modules/users/index.php">
            <i class="fas fa-user-shield"></i>
            <span>المستخدمون والصلاحيات</span>
        </a>
    </li>
    <?php endif; ?>

    <?php if (!$isOnPlatform && $isAdminLevel && $hasPayments): ?>
    <li class="nav-item">
        <a class="nav-link <?php echo $isPayments ? 'active' : ''; ?>" href="/car_detailing_system/modules/payments/index.php">
            <i class="fas fa-money-check-dollar"></i>
            <span>القبض والصرف</span>
        </a>
    </li>
    <?php endif; ?>

    <?php if (!$isOnPlatform && $canViewExpenses): ?>
    <li class="nav-item">
        <a class="nav-link <?php echo $isExpenses ? 'active' : ''; ?>" href="#expensesSubmenu" data-bs-toggle="collapse" aria-expanded="<?php echo $isExpenses ? 'true' : 'false'; ?>">
            <i class="fas fa-receipt"></i>
            <span>المصروفات</span>
            <i class="fas fa-chevron-down nav-caret"></i>
        </a>
        <ul class="collapse <?php echo $isExpenses ? 'show' : ''; ?>" id="expensesSubmenu">
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $scriptPath === '/car_detailing_system/modules/expenses/index.php' ? 'active' : ''; ?>" href="/car_detailing_system/modules/expenses/index.php">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <span>إدارة المصروفات</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $scriptPath === '/car_detailing_system/modules/expenses/transfers.php' ? 'active' : ''; ?>" href="/car_detailing_system/modules/expenses/transfers.php">
                    <i class="fas fa-money-bill-transfer"></i>
                    <span>توريد الكاش للشبكة</span>
                </a>
            </li>
        </ul>
    </li>
    <?php endif; ?>

    <?php if (!$isOnPlatform && $canViewReports): ?>
    <li class="nav-item">
        <a class="nav-link <?php echo $isReports ? 'active' : ''; ?>" href="#reportsSubmenu" data-bs-toggle="collapse" aria-expanded="<?php echo $isReports ? 'true' : 'false'; ?>">
            <i class="fas fa-chart-column"></i>
            <span>التقارير</span>
            <i class="fas fa-chevron-down nav-caret"></i>
        </a>
        <ul class="collapse <?php echo $isReports ? 'show' : ''; ?>" id="reportsSubmenu">
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $scriptPath === '/car_detailing_system/modules/reports/index.php' ? 'active' : ''; ?>" href="/car_detailing_system/modules/reports/index.php">
                    <i class="fas fa-gauge-high"></i>
                    <span>مركز التقارير</span>
                </a>
            </li>
            <?php if ($canViewInvoices): ?>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo str_contains($scriptPath, '/modules/reports/daily.php') ? 'active' : ''; ?>" href="/car_detailing_system/modules/reports/daily.php">
                    <i class="fas fa-calendar-day"></i>
                    <span>الإيرادات</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo str_contains($scriptPath, '/modules/reports/pnl.php') ? 'active' : ''; ?>" href="/car_detailing_system/modules/reports/pnl.php">
                    <i class="fas fa-sack-dollar"></i>
                    <span>الأرباح والخسائر</span>
                </a>
            </li>
            <?php endif; ?>
<?php if (!$isOnPlatform && $canViewEmployees): ?>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo str_contains($scriptPath, '/modules/reports/payroll.php') ? 'active' : ''; ?>" href="/car_detailing_system/modules/reports/payroll.php">
                    <i class="fas fa-money-check-dollar"></i>
                    <span>الرواتب والعمولات</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if ($canViewFixedAssets): ?>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $isFixedAssets ? 'active' : ''; ?>" href="/car_detailing_system/modules/fixed-assets/index.php">
                    <i class="fas fa-industry"></i>
                    <span>الأصول الثابتة</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if ($isAdminLevel && $hasInvoices): ?>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo str_contains($scriptPath, '/modules/reports/journal.php') ? 'active' : ''; ?>" href="/car_detailing_system/modules/reports/journal.php">
                    <i class="fas fa-book"></i>
                    <span>قيود اليومية</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo str_contains($scriptPath, '/modules/reports/ledger.php') ? 'active' : ''; ?>" href="/car_detailing_system/modules/reports/ledger.php">
                    <i class="fas fa-book-open"></i>
                    <span>دفتر الأستاذ</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo str_contains($scriptPath, '/modules/reports/trial_balance.php') ? 'active' : ''; ?>" href="/car_detailing_system/modules/reports/trial_balance.php">
                    <i class="fas fa-scale-balanced"></i>
                    <span>ميزان المراجعة</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo str_contains($scriptPath, '/modules/reports/chart_of_accounts.php') ? 'active' : ''; ?>" href="/car_detailing_system/modules/reports/chart_of_accounts.php">
                    <i class="fas fa-sitemap"></i>
                    <span>الشجرة المحاسبية</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo str_contains($scriptPath, '/modules/reports/balance_sheet.php') ? 'active' : ''; ?>" href="/car_detailing_system/modules/reports/balance_sheet.php">
                    <i class="fas fa-building-columns"></i>
                    <span>المركز المالي</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if ($hasInvoices || $hasExpenses): ?>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo str_contains($scriptPath, '/modules/reports/cash_flow.php') ? 'active' : ''; ?>" href="/car_detailing_system/modules/reports/cash_flow.php">
                    <i class="fas fa-money-bill-trend-up"></i>
                    <span>التدفقات النقدية</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </li>
    <?php endif; ?>

    <li class="nav-item">
        <a class="nav-link <?php echo $isSystemInfo ? 'active' : ''; ?>" href="#systemInfoSubmenu" data-bs-toggle="collapse" aria-expanded="<?php echo $isSystemInfo ? 'true' : 'false'; ?>">
            <i class="fas fa-sliders"></i>
            <span>الإعدادات والمساعدة</span>
            <i class="fas fa-chevron-down nav-caret"></i>
        </a>
        <ul class="collapse <?php echo $isSystemInfo ? 'show' : ''; ?>" id="systemInfoSubmenu">
            <?php if ($isAdminLevel && $hasInstitutionSettings): ?>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $scriptPath === '/car_detailing_system/modules/settings/institution.php' ? 'active' : ''; ?>" href="/car_detailing_system/modules/settings/institution.php">
                    <i class="fas fa-building"></i>
                    <span>بيانات المؤسسة</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $scriptPath === '/car_detailing_system/modules/settings/financial_periods.php' ? 'active' : ''; ?>" href="/car_detailing_system/modules/settings/financial_periods.php">
                    <i class="fas fa-calendar-days"></i>
                    <span>إعدادات السنة المالية والفترات</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if ($isAdminLevel && $hasBackups): ?>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $isBackup ? 'active' : ''; ?>" href="/car_detailing_system/modules/settings/backup.php">
                    <i class="fas fa-database"></i>
                    <span>النسخ الاحتياطي</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if ($isSuperAdminLevel && $hasPlatform): ?>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $isPlatform ? 'active' : ''; ?>" href="/car_detailing_system/modules/platform/tenants/index.php">
                    <i class="fas fa-building-circle-check"></i>
                    <span>إدارة المؤسسات</span>
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo $isGuide ? 'active' : ''; ?>" href="/car_detailing_system/modules/help/guide.php">
                    <i class="fas fa-circle-info"></i>
                    <span>دليل النظام</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link ps-4 <?php echo str_contains($scriptPath, '/modules/help/developer.php') ? 'active' : ''; ?>" href="/car_detailing_system/modules/help/developer.php">
                    <i class="fas fa-code"></i>
                    <span>معلومات المبرمج</span>
                </a>
            </li>
        </ul>
    </li>

    <li class="nav-item">
        <form method="POST" action="/car_detailing_system/logout.php" class="m-0">
            <?php echo csrf_input(); ?>
            <button type="submit" class="nav-link border-0 bg-transparent w-100 text-start" style="color:#E85C5C;">
                <i class="fas fa-sign-out-alt" style="color:#E85C5C;"></i>
                <span>تسجيل الخروج</span>
            </button>
        </form>
    </li>
</ul>

<div class="sidebar-divider"></div>

<div class="sidebar-user">
    <div class="sidebar-user-avatar">
        <i class="fas fa-user"></i>
    </div>
    <div class="sidebar-user-info">
        <strong><?php echo htmlspecialchars($fullName ?? $_SESSION['full_name'] ?? 'مستخدم', ENT_QUOTES, 'UTF-8'); ?></strong>
        <span><?php echo htmlspecialchars($currentRole ?? $_SESSION['user_role'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
    </div>
</div>


