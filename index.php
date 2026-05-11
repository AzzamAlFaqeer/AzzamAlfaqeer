<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/backup_service.php';

if (!is_logged_in()) {
    include 'login.php';
    return;
}

require_tenant();

$page_title = 'لوحة التحكم التنفيذية';
$currentRole = (string) ($_SESSION['user_role'] ?? '');
$isAdminLevel = in_array($currentRole, ['admin', 'super_admin'], true);
$availableTables = [];
foreach ([
    'tenants',
    'users',
    'customers',
    'services',
    'products',
    'suppliers',
    'purchases',
    'invoices',
    'expenses',
    'employees',
    'institution_settings',
    'system_backups',
] as $tableName) {
    $availableTables[$tableName] = auth_table_exists($pdo, $tableName);
}

$setupMode = !$availableTables['invoices']
    || !$availableTables['services']
    || !$availableTables['products']
    || !$availableTables['suppliers']
    || !$availableTables['purchases']
    || !$availableTables['expenses']
    || !$availableTables['employees'];

if ($setupMode) {
    $page_title = 'لوحة التهيئة والتشغيل';
    $setupCounts = [
        'tenants' => $availableTables['tenants'] ? (int) $pdo->query("SELECT COUNT(*) FROM tenants")->fetchColumn() : 0,
        'users' => $availableTables['users'] ? (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() : 0,
        'customers' => $availableTables['customers'] ? (int) $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn() : 0,
    ];

    include 'includes/header.php';
    ?>
    <div class="container-fluid">
        <section class="dashboard-hero card dashboard-hero--executive">
            <div class="dashboard-hero__content">
                <span class="dashboard-chip">وضع التهيئة</span>
                <h2>الواجهة تعمل، لكن قاعدة البيانات التشغيلية ما زالت غير مكتملة</h2>
                <p>تم تفعيل بنية تعدد المؤسسات بنجاح، لكن هذه البيئة لا تحتوي بعد كل الجداول التشغيلية اللازمة لوحدات الفواتير والمشتريات والمخزون والتقارير. لذلك تم تحويل الصفحة الرئيسية إلى لوحة تهيئة بدل عرض واجهات تبدو معطلة.</p>
                <div class="dashboard-hero__metrics dashboard-hero__metrics--4col">
                    <div class="hero-metric"><span>المؤسسات</span><strong><?php echo $setupCounts['tenants']; ?></strong></div>
                    <div class="hero-metric"><span>المستخدمون</span><strong><?php echo $setupCounts['users']; ?></strong></div>
                    <div class="hero-metric"><span>العملاء</span><strong><?php echo $setupCounts['customers']; ?></strong></div>
                    <div class="hero-metric"><span>الجداول التشغيلية</span><strong><?php echo count(array_filter($availableTables)); ?></strong></div>
                </div>
            </div>
            <div class="dashboard-hero__actions dashboard-hero__actions--executive">
                <?php if ($currentRole === 'super_admin'): ?>
                    <a href="modules/platform/tenants/index.php" class="btn btn-light dashboard-hero__btn"><i class="fas fa-building"></i><span>إدارة المؤسسات</span></a>
                <?php endif; ?>
                <?php if ($isAdminLevel && $availableTables['institution_settings']): ?>
                    <a href="modules/settings/institution.php" class="btn btn-outline-light dashboard-hero__btn"><i class="fas fa-sliders"></i><span>بيانات المؤسسة</span></a>
                <?php endif; ?>
                <?php if ($isAdminLevel && $availableTables['system_backups']): ?>
                    <a href="modules/settings/backup.php" class="btn btn-outline-light dashboard-hero__btn"><i class="fas fa-database"></i><span>النسخ الاحتياطي</span></a>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="section-heading">
                <div>
                    <h3>حالة الجداول الأساسية</h3>
                    <p>هذه القائمة توضح ما هو جاهز فعليًا في قاعدة العمل الحالية، ولذلك ستظهر في القائمة فقط الوحدات المرتبطة بالجداول المتاحة.</p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover dashboard-table">
                    <thead>
                        <tr>
                            <th>الجدول</th>
                            <th>الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($availableTables as $tableName => $exists): ?>
                            <tr>
                                <td><code><?php echo htmlspecialchars($tableName); ?></code></td>
                                <td>
                                    <span class="badge <?php echo $exists ? 'bg-success' : 'bg-secondary'; ?>">
                                        <?php echo $exists ? 'موجود' : 'غير موجود'; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <?php
    include 'includes/footer.php';
    return;
}

function dashboard_status_badge(string $status): array
{
    $map = [
        'paid' => ['مدفوعة', 'bg-success'],
        'partial' => ['جزئية', 'bg-warning text-dark'],
        'unpaid' => ['آجلة', 'bg-danger'],
    ];

    return $map[$status] ?? [$status, 'bg-secondary'];
}

function dashboard_growth(float $current, float $previous): array
{
    if ($current === 0.0 && $previous === 0.0) {
        return ['label' => 'بدون تغير', 'class' => 'neutral', 'value' => 0.0];
    }

    if ($previous == 0.0) {
        return ['label' => 'نشاط جديد', 'class' => 'up', 'value' => 100.0];
    }

    $change = (($current - $previous) / abs($previous)) * 100;

    if ($change > 0.01) {
        return ['label' => 'ارتفاع', 'class' => 'up', 'value' => $change];
    }

    if ($change < -0.01) {
        return ['label' => 'انخفاض', 'class' => 'down', 'value' => abs($change)];
    }

    return ['label' => 'ثابت', 'class' => 'neutral', 'value' => 0.0];
}

$todayStats = ['total_cash' => 0, 'total_network' => 0, 'total_credit' => 0, 'total_revenue' => 0, 'invoice_count' => 0];
$currentMonthStats = ['revenue' => 0, 'cash_collected' => 0, 'network_collected' => 0, 'credit_created' => 0, 'invoice_count' => 0];
$previousMonthStats = ['revenue' => 0, 'invoice_count' => 0];
$creditTotals = ['total_credit' => 0];
$customersCount = ['count' => 0];
$employeesCount = ['count' => 0];
$lowStockCount = ['count' => 0];
$todayExpenses = ['total' => 0];
$monthlyExpenses = ['total' => 0];
$monthlyTransfers = ['total' => 0];
$monthlyPayroll = ['total' => 0, 'remaining' => 0];
$recentInvoices = [];
$creditInvoices = [];
$lowStockAlerts = [];
$supplierBalances = [];
$todayCollections = ['customer_payments_cash' => 0, 'customer_payments_network' => 0];
$monthCollections = ['customer_payments_cash' => 0, 'customer_payments_network' => 0];

$today = date('Y-m-d');
$currentMonthStart = date('Y-m-01');
$currentMonthEnd = date('Y-m-t');
$previousMonthStart = date('Y-m-01', strtotime('first day of last month'));
$previousMonthEnd = date('Y-m-t', strtotime('last day of last month'));
$tenantId = current_tenant_id();

try {
$dashboardData = cache_remember(
        tenant_cache_key('dashboard:' . sha1(implode('|', [$today, $currentMonthStart, $currentMonthEnd, $previousMonthStart, $previousMonthEnd]))),
        5,
        static function () use ($pdo, $tenantId, $today, $currentMonthStart, $currentMonthEnd, $previousMonthStart, $previousMonthEnd, $todayStats, $currentMonthStats, $previousMonthStats, $creditTotals, $customersCount, $employeesCount, $lowStockCount, $todayExpenses, $monthlyExpenses, $monthlyTransfers, $monthlyPayroll, $todayCollections, $monthCollections) {
            $data = [
                'todayStats' => $todayStats,
                'currentMonthStats' => $currentMonthStats,
                'previousMonthStats' => $previousMonthStats,
                'creditTotals' => $creditTotals,
                'customersCount' => $customersCount,
                'employeesCount' => $employeesCount,
                'lowStockCount' => $lowStockCount,
                'todayExpenses' => $todayExpenses,
                'monthlyExpenses' => $monthlyExpenses,
                'monthlyTransfers' => $monthlyTransfers,
                'monthlyPayroll' => $monthlyPayroll,
                'todayCollections' => $todayCollections,
                'monthCollections' => $monthCollections,
                'recentInvoices' => [],
                'creditInvoices' => [],
                'lowStockAlerts' => [],
                'supplierBalances' => [],
            ];

            $stmt = $pdo->prepare("SELECT COUNT(*) AS invoice_count, COALESCE(SUM(cash_paid), 0) AS total_cash, COALESCE(SUM(network_paid), 0) AS total_network, COALESCE(SUM(credit_amount), 0) AS total_credit, COALESCE(SUM(total_amount), 0) AS total_revenue FROM invoices WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND DATE(invoice_date) = ?");
            $stmt->execute([$tenantId, $today]);
            $data['todayStats'] = $stmt->fetch() ?: $data['todayStats'];

            $stmt = $pdo->prepare("SELECT COUNT(*) AS invoice_count, COALESCE(SUM(total_amount), 0) AS revenue, COALESCE(SUM(cash_paid), 0) AS cash_collected, COALESCE(SUM(network_paid), 0) AS network_collected, COALESCE(SUM(credit_amount), 0) AS credit_created FROM invoices WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND DATE(invoice_date) BETWEEN ? AND ?");
            $stmt->execute([$tenantId, $currentMonthStart, $currentMonthEnd]);
            $data['currentMonthStats'] = $stmt->fetch() ?: $data['currentMonthStats'];

            $stmt->execute([$tenantId, $previousMonthStart, $previousMonthEnd]);
            $data['previousMonthStats'] = $stmt->fetch() ?: $data['previousMonthStats'];

            $stmt = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END), 0) AS customer_payments_cash, COALESCE(SUM(CASE WHEN payment_method = 'network' THEN amount ELSE 0 END), 0) AS customer_payments_network FROM customer_payments WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND DATE(payment_date) = ?");
            $stmt->execute([$tenantId, $today]);
            $data['todayCollections'] = $stmt->fetch() ?: $data['todayCollections'];

            $stmt = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END), 0) AS customer_payments_cash, COALESCE(SUM(CASE WHEN payment_method = 'network' THEN amount ELSE 0 END), 0) AS customer_payments_network FROM customer_payments WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND DATE(payment_date) BETWEEN ? AND ?");
            $stmt->execute([$tenantId, $currentMonthStart, $currentMonthEnd]);
            $data['monthCollections'] = $stmt->fetch() ?: $data['monthCollections'];

            $stmt = $pdo->prepare("SELECT COALESCE(SUM(remaining_credit), 0) AS total_credit FROM invoices WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND remaining_credit > 0");
            $stmt->execute([$tenantId]);
            $data['creditTotals'] = $stmt->fetch() ?: $data['creditTotals'];
            $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM customers WHERE tenant_id = ? AND is_active = 1");
            $stmt->execute([$tenantId]);
            $data['customersCount'] = $stmt->fetch() ?: $data['customersCount'];
            $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM employees WHERE tenant_id = ? AND is_active = 1");
            $stmt->execute([$tenantId]);
            $data['employeesCount'] = $stmt->fetch() ?: $data['employeesCount'];
            $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM products WHERE tenant_id = ? AND is_active = 1 AND current_stock <= min_stock");
            $stmt->execute([$tenantId]);
            $data['lowStockCount'] = $stmt->fetch() ?: $data['lowStockCount'];

            $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) AS total FROM expenses WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND expense_date = ?");
            $stmt->execute([$tenantId, $today]);
            $data['todayExpenses'] = $stmt->fetch() ?: $data['todayExpenses'];

            $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) AS total FROM expenses WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND expense_date BETWEEN ? AND ?");
            $stmt->execute([$tenantId, $currentMonthStart, $currentMonthEnd]);
            $data['monthlyExpenses'] = $stmt->fetch() ?: $data['monthlyExpenses'];

            if (auth_table_exists($pdo, 'cash_network_transfers')) {
                $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) AS total FROM cash_network_transfers WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND transfer_date BETWEEN ? AND ?");
                $stmt->execute([$tenantId, $currentMonthStart, $currentMonthEnd]);
                $data['monthlyTransfers'] = $stmt->fetch() ?: $data['monthlyTransfers'];
            }

            if (auth_table_exists($pdo, 'employee_salary_payments')) {
                $stmt = $pdo->prepare("SELECT COALESCE(SUM(actual_paid_amount), 0) AS total, COALESCE(SUM(remaining_amount), 0) AS remaining FROM employee_salary_payments WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND period_end BETWEEN ? AND ?");
                $stmt->execute([$tenantId, $currentMonthStart, $currentMonthEnd]);
                $data['monthlyPayroll'] = $stmt->fetch() ?: $data['monthlyPayroll'];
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

            return $data;
        }
    );

    $todayStats = $dashboardData['todayStats'];
    $currentMonthStats = $dashboardData['currentMonthStats'];
    $previousMonthStats = $dashboardData['previousMonthStats'];
    $creditTotals = $dashboardData['creditTotals'];
    $customersCount = $dashboardData['customersCount'];
    $employeesCount = $dashboardData['employeesCount'];
    $lowStockCount = $dashboardData['lowStockCount'];
    $todayExpenses = $dashboardData['todayExpenses'];
    $monthlyExpenses = $dashboardData['monthlyExpenses'];
    $monthlyTransfers = $dashboardData['monthlyTransfers'];
    $monthlyPayroll = $dashboardData['monthlyPayroll'];
    $recentInvoices = $dashboardData['recentInvoices'];
    $creditInvoices = $dashboardData['creditInvoices'];
    $lowStockAlerts = $dashboardData['lowStockAlerts'];
    $supplierBalances = $dashboardData['supplierBalances'];
    $todayCollections = $dashboardData['todayCollections'];
    $monthCollections = $dashboardData['monthCollections'];
} catch (PDOException $e) {
    $error_message = 'تعذر تحميل بيانات لوحة التحكم: ' . $e->getMessage();
}

$todayCollectedTotal = (float) $todayStats['total_cash'] + (float) $todayStats['total_network'] + (float) $todayCollections['customer_payments_cash'] + (float) $todayCollections['customer_payments_network'];
$monthCollectedTotal = (float) $currentMonthStats['cash_collected'] + (float) $currentMonthStats['network_collected'] + (float) $monthCollections['customer_payments_cash'] + (float) $monthCollections['customer_payments_network'];
$monthProfitPreview = (float) $currentMonthStats['revenue'] - (float) $monthlyExpenses['total'] - (float) $monthlyPayroll['total'];
$backupSummary = get_backup_summary($pdo);
$previousMonthProfitPreview = (float) $previousMonthStats['revenue'];
$revenueGrowth = dashboard_growth((float) $currentMonthStats['revenue'], (float) $previousMonthStats['revenue']);
$collectionGrowth = dashboard_growth($monthCollectedTotal, (float) $previousMonthStats['revenue']);
$profitGrowth = dashboard_growth($monthProfitPreview, $previousMonthProfitPreview);


$attentionItems = [
    ['label' => 'ذمم العملاء المفتوحة', 'value' => (float) ($creditTotals['total_credit'] ?? 0), 'unit' => 'ر.س', 'href' => 'modules/customers/credit.php', 'tone' => ((float) ($creditTotals['total_credit'] ?? 0) > 0 ? 'warning' : 'good')],
    ['label' => 'مستحقات الموردين', 'value' => array_reduce($supplierBalances, static fn($sum, $row) => $sum + (float) $row['remaining_amount'], 0.0), 'unit' => 'ر.س', 'href' => 'modules/suppliers/index.php', 'tone' => (!empty($supplierBalances) ? 'danger' : 'good')],
    ['label' => 'رواتب غير مسلمة', 'value' => (float) ($monthlyPayroll['remaining'] ?? 0), 'unit' => 'ر.س', 'href' => 'modules/employees/payroll.php', 'tone' => ((float) ($monthlyPayroll['remaining'] ?? 0) > 0 ? 'warning' : 'good')],
    ['label' => 'تنبيهات المخزون', 'value' => (int) ($lowStockCount['count'] ?? 0), 'unit' => 'منتج', 'href' => 'modules/products/index.php', 'tone' => ((int) ($lowStockCount['count'] ?? 0) > 0 ? 'danger' : 'good')],
];

include 'includes/header.php';
?>
<div class="container-fluid dashboard-home">
    <?php if (!empty($backupSummary['alert']) && in_array((string) ($_SESSION['user_role'] ?? ''), ['admin', 'super_admin'], true)): ?>
        <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <strong>تنبيه النسخ الاحتياطي:</strong>
                <span><?= htmlspecialchars($backupSummary['alert']) ?></span>
            </div>
            <a href="modules/settings/backup.php" class="btn btn-sm btn-outline-dark">إدارة النسخ</a>
        </div>
    <?php endif; ?>
    <section class="dashboard-hero card dashboard-hero--executive">
        <div class="dashboard-hero__content">
            <span class="dashboard-chip">لوحة التقارير والتحكم</span>
            <h2>مركز التقارير والمعلومات الإدارية</h2>
            <p>هذه اللوحة توفر لك الوصول السريع لجميع التقارير المالية والتشغيلية والمالية.</p>
            <div class="dashboard-hero__metrics dashboard-hero__metrics--4col">
                <div class="hero-metric"><span>إيراد اليوم</span><strong><?php echo number_format((float) ($todayStats['total_revenue'] ?? 0), 2); ?> ر.س</strong></div>
                <div class="hero-metric"><span>المحصل اليوم</span><strong><?php echo number_format($todayCollectedTotal, 2); ?> ر.س</strong></div>
                <div class="hero-metric"><span>صافي أولي للشهر</span><strong><?php echo number_format($monthProfitPreview, 2); ?> ر.س</strong></div>
                <div class="hero-metric"><span>فواتير اليوم</span><strong><?php echo (int) ($todayStats['invoice_count'] ?? 0); ?> فاتورة</strong></div>
            </div>
        </div>
        <div class="dashboard-hero__actions dashboard-hero__actions--executive">
            <a href="modules/reports/daily.php" class="btn btn-light dashboard-hero__btn"><i class="fas fa-chart-column"></i><span>تقرير الإيرادات</span></a>
            <a href="modules/reports/pnl.php" class="btn btn-outline-light dashboard-hero__btn"><i class="fas fa-sack-dollar"></i><span>الأرباح والخسائر</span></a>
            <a href="modules/reports/credit.php" class="btn btn-outline-light dashboard-hero__btn"><i class="fas fa-hand-holding-dollar"></i><span>تقرير الذمم</span></a>
            <a href="modules/reports/index.php" class="btn btn-outline-light dashboard-hero__btn"><i class="fas fa-chart-line"></i><span>جميع التقارير</span></a>
            <?php if (in_array((string) ($_SESSION['user_role'] ?? ''), ['admin', 'super_admin'], true)): ?>
                <a href="modules/settings/backup.php" class="btn btn-outline-light dashboard-hero__btn"><i class="fas fa-database"></i><span>النسخ الاحتياطي</span></a>
            <?php endif; ?>
        </div>
    </section>

    <section class="dashboard-stats-grid dashboard-stats-grid--executive">
        <article class="dashboard-stat dashboard-stat--primary"><div class="dashboard-stat__icon"><i class="fas fa-sack-dollar"></i></div><div class="dashboard-stat__body"><span>إيراد الشهر</span><strong><?php echo number_format((float) ($currentMonthStats['revenue'] ?? 0), 2); ?> ر.س</strong><small class="dashboard-trend dashboard-trend--<?php echo $revenueGrowth['class']; ?>"><?php echo $revenueGrowth['label']; ?> <?php echo number_format((float) $revenueGrowth['value'], 1); ?>% مقارنة بالشهر السابق</small><div class="sparkline sparkline--up mt-2" style="color:rgba(255,255,255,0.5)"><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span></div></div></article>
        <article class="dashboard-stat dashboard-stat--success"><div class="dashboard-stat__icon"><i class="fas fa-wallet"></i></div><div class="dashboard-stat__body"><span>إجمالي التحصيل الشهري</span><strong><?php echo number_format($monthCollectedTotal, 2); ?> ر.س</strong><small class="dashboard-trend dashboard-trend--<?php echo $collectionGrowth['class']; ?>">كاش <?php echo number_format((float) ($currentMonthStats['cash_collected'] + $monthCollections['customer_payments_cash']), 2); ?> | شبكة <?php echo number_format((float) ($currentMonthStats['network_collected'] + $monthCollections['customer_payments_network']), 2); ?></small><div class="sparkline mt-2" style="color:rgba(255,255,255,0.5)"><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span></div></div></article>
        <article class="dashboard-stat dashboard-stat--warning"><div class="dashboard-stat__icon"><i class="fas fa-credit-card"></i></div><div class="dashboard-stat__body"><span>الذمم الحالية</span><strong><?php echo number_format((float) ($creditTotals['total_credit'] ?? 0), 2); ?> ر.س</strong><small><?php echo count($creditInvoices); ?> فواتير تحتاج متابعة | <?php echo (int) ($customersCount['count'] ?? 0); ?> عميل نشط</small><div class="sparkline mt-2" style="color:rgba(255,255,255,0.5)"><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span></div></div></article>
        <article class="dashboard-stat dashboard-stat--info"><div class="dashboard-stat__icon"><i class="fas fa-briefcase"></i></div><div class="dashboard-stat__body"><span>المصروفات والرواتب</span><strong><?php echo number_format((float) ($monthlyExpenses['total'] ?? 0) + (float) ($monthlyPayroll['total'] ?? 0), 2); ?> ر.س</strong><small class="dashboard-trend dashboard-trend--<?php echo $profitGrowth['class']; ?>">مصروفات <?php echo number_format((float) ($monthlyExpenses['total'] ?? 0), 2); ?> | رواتب <?php echo number_format((float) ($monthlyPayroll['total'] ?? 0), 2); ?></small><div class="sparkline mt-2" style="color:rgba(255,255,255,0.5)"><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span><span class="sparkline__bar"></span></div></div></article>
    </section>

    

    <section class="dashboard-actions card">
        <div class="section-heading"><div><h3>روابط سريعة</h3><p>الوصول السريع لوحدات النظام.</p></div></div>
        <div class="quick-actions-grid">
            <a class="quick-action-card" href="modules/reports/index.php"><i class="fas fa-chart-line"></i><strong>مركز التقارير</strong><span>جميع التقارير المالية والتشغيلية.</span></a>
            <a class="quick-action-card" href="modules/reports/daily.php"><i class="fas fa-chart-column"></i><strong>تقرير الإيرادات</strong><span>متابعة الفواتير والمقبوضات.</span></a>
            <a class="quick-action-card" href="modules/reports/pnl.php"><i class="fas fa-sack-dollar"></i><strong>الأرباح والخسائر</strong><span>الملخص المالي الشهري.</span></a>
            <a class="quick-action-card" href="modules/reports/credit.php"><i class="fas fa-hand-holding-dollar"></i><strong>تقرير الذمم</strong><span>العملاء المدينين.</span></a>
            <a class="quick-action-card" href="modules/reports/balance_sheet.php"><i class="fas fa-building-columns"></i><strong>المركز المالي</strong><span>��لأصول والخصوم.</span></a>
            <a class="quick-action-card" href="modules/reports/audit.php"><i class="fas fa-user-shield"></i><strong>سجل التدقيق</strong><span>مراجعة العمليات.</span></a>
            <?php if (in_array((string) ($_SESSION['user_role'] ?? ''), ['admin', 'super_admin'], true)): ?>
                <a class="quick-action-card" href="modules/settings/backup.php"><i class="fas fa-database"></i><strong>النسخ الاحتياطي</strong><span>النسخ والاستعادة.</span></a>
            <?php endif; ?>
        </div>
    </section>

    <section class="dashboard-main-grid dashboard-main-grid--executive">
        <div class="dashboard-column dashboard-column--wide">
            <div class="card">
                <div class="section-heading section-heading--inline"><div><h3>آخر الفواتير</h3><p>أحدث العمليات التي دخلت النظام ويمكن الرجوع إليها بسرعة.</p></div><a href="modules/invoices/index.php" class="btn btn-outline-primary btn-sm">عرض الكل</a></div>
                <div class="table-responsive">
                    <table class="table table-enhanced">
                        <thead><tr><th class="sortable">رقم الفاتورة</th><th class="sortable">العميل</th><th class="sortable">الإجمالي</th><th class="sortable">المدفوع</th><th class="sortable">المتبقي</th><th class="sortable">الحالة</th><th class="sortable">التاريخ</th></tr></thead>
                        <tbody>
                            <?php if (!empty($recentInvoices)): ?>
                                <?php foreach ($recentInvoices as $invoice): ?>
                                    <?php [$statusLabel, $statusClass] = dashboard_status_badge((string) $invoice['status']); ?>
                                    <?php
                                        $statusIcon = match((string) $invoice['status']) {
                                            'paid' => 'fa-check-circle text-success',
                                            'partial' => 'fa-clock text-warning',
                                            'unpaid' => 'fa-hourglass-end text-danger',
                                            default => 'fa-circle text-secondary',
                                        };
                                        $iconClass = match((string) $invoice['status']) {
                                            'paid' => 'cell-icon--success',
                                            'partial' => 'cell-icon--warning',
                                            'unpaid' => 'cell-icon--danger',
                                            default => 'cell-icon--info',
                                        };
                                    ?>
                                    <tr>
                                        <td><span class="fw-bold"><?php echo htmlspecialchars($invoice['invoice_number']); ?></span></td>
                                        <td><?php echo htmlspecialchars($invoice['customer_name'] ?? 'عميل غير محدد'); ?></td>
                                        <td class="fw-bold"><?php echo number_format((float) $invoice['total_amount'], 2); ?> ر.س</td>
                                        <td><?php echo number_format((float) $invoice['cash_paid'] + (float) $invoice['network_paid'], 2); ?> ر.س</td>
                                        <td class="fw-bold <?php echo (float) $invoice['remaining_credit'] > 0 ? 'text-danger' : 'text-success'; ?>"><?php echo number_format((float) $invoice['remaining_credit'], 2); ?> ر.س</td>
                                        <td><span class="cell-icon <?php echo $iconClass; ?>"><i class="fas <?php echo $statusIcon; ?>"></i></span> <span class="badge-modern badge-modern--<?php echo $statusClass === 'bg-success' ? 'success' : ($statusClass === 'bg-warning text-dark' ? 'warning' : ($statusClass === 'bg-danger' ? 'danger' : 'info')); ?>"><?php echo $statusLabel; ?></span></td>
                                        <td class="text-secondary"><?php echo date('Y-m-d', strtotime((string) $invoice['invoice_date'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="text-center text-muted py-4">لا توجد فواتير مسجلة بعد.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <div class="dashboard-column">
            <div class="card">
                <div class="section-heading section-heading--inline"><div><h3>ذمم العملاء</h3><p>أكبر الفواتير المفتوحة التي تحتاج تحصيل.</p></div><a href="modules/customers/credit.php" class="btn btn-outline-warning btn-sm">المزيد</a></div>
                <div class="stack-list">
                    <?php if (!empty($creditInvoices)): ?>
                        <?php foreach ($creditInvoices as $invoice): ?>
                            <div class="stack-list__item"><div><strong><?php echo htmlspecialchars($invoice['customer_name'] ?? 'عميل'); ?></strong><span><?php echo htmlspecialchars($invoice['invoice_number']); ?></span></div><div class="text-start"><strong class="text-danger"><?php echo number_format((float) $invoice['remaining_credit'], 2); ?> ر.س</strong><span><?php echo date('Y-m-d', strtotime((string) $invoice['invoice_date'])); ?></span></div></div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state-inline">لا توجد فواتير آجلة حاليًا.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="section-heading section-heading--inline"><div><h3>مستحقات الموردين</h3><p>فواتير شراء ما زالت عليها مبالغ مفتوحة.</p></div><a href="modules/suppliers/index.php" class="btn btn-outline-danger btn-sm">المزيد</a></div>
                <div class="stack-list">
                    <?php if (!empty($supplierBalances)): ?>
                        <?php foreach ($supplierBalances as $purchase): ?>
                            <div class="stack-list__item"><div><strong><?php echo htmlspecialchars($purchase['supplier_name']); ?></strong><span><?php echo htmlspecialchars($purchase['purchase_number']); ?></span></div><div class="text-start"><strong class="text-danger"><?php echo number_format((float) $purchase['remaining_amount'], 2); ?> ر.س</strong><span><?php echo htmlspecialchars($purchase['purchase_date']); ?></span></div></div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state-inline">لا توجد ذمم موردين مفتوحة حاليًا.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="section-heading section-heading--inline"><div><h3>تنبيهات المخزون</h3><p>المنتجات التي وصلت إلى الحد الأدنى أو أقل.</p></div><a href="modules/products/index.php" class="btn btn-outline-danger btn-sm">فتح المخزون</a></div>
                <div class="stack-list">
                    <?php if (!empty($lowStockAlerts)): ?>
                        <?php foreach ($lowStockAlerts as $product): ?>
                            <div class="stack-list__item"><div><strong><?php echo htmlspecialchars($product['name']); ?></strong><span>الحد الأدنى: <?php echo number_format((float) $product['min_stock'], 3); ?> <?php echo htmlspecialchars($product['unit']); ?></span></div><div class="text-start"><strong class="text-danger"><?php echo number_format((float) $product['current_stock'], 3); ?> <?php echo htmlspecialchars($product['unit']); ?></strong><span>مخزون حالي</span></div></div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state-inline">المخزون في وضع جيد حاليًا.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="dashboard-reports-grid card">
        <div class="section-heading">
            <div>
                <h3>مركز التقارير الشامل</h3>
                <p>جميع التقارير المالية والتشغيلية في مكان واحد مع وصول سريع.</p>
            </div>
        </div>
        <div class="reports-grid">
            <a class="report-card report-card--revenue" href="modules/reports/daily.php">
                <div class="report-card__icon"><i class="fas fa-chart-line"></i></div>
                <div class="report-card__content">
                    <h4>تقرير الإيرادات</h4>
                    <p>متابعة الفواتير والمقبوضات وصافي التشغيل</p>
                </div>
                <div class="report-card__badge">تشغيلي</div>
            </a>
            <a class="report-card report-card--profit" href="modules/reports/pnl.php">
                <div class="report-card__icon"><i class="fas fa-sack-dollar"></i></div>
                <div class="report-card__content">
                    <h4>الأرباح والخسائر</h4>
                    <p>ال إيرادات والتكاليف والمصروفات وصافي الربح</p>
                </div>
                <div class="report-card__badge">مالي</div>
            </a>
            <a class="report-card report-card--credit" href="modules/reports/credit.php">
                <div class="report-card__icon"><i class="fas fa-hand-holding-dollar"></i></div>
                <div class="report-card__content">
                    <h4>تقرير الذمم</h4>
                    <p>العملاء المدينين والفواتير الآجلة وأعمار الذمم</p>
                </div>
                <div class="report-card__badge">تحصيل</div>
            </a>
            <a class="report-card report-card--ar" href="modules/reports/ar_ledger.php">
                <div class="report-card__icon"><i class="fas fa-users"></i></div>
                <div class="report-card__content">
                    <h4>دفتر تحصيل العملاء</h4>
                    <p>تقرير ageing للعملاء مع تصنيف الأيام</p>
                </div>
                <div class="report-card__badge">تحصيل</div>
            </a>
            <a class="report-card report-card--ap" href="modules/reports/ap_ledger.php">
                <div class="report-card__icon"><i class="fas fa-truck"></i></div>
                <div class="report-card__content">
                    <h4>دفتر ذمم الموردين</h4>
                    <p>تقرير ذمم الموردين مع أعمار الذمم</p>
                </div>
                <div class="report-card__badge">تحصيل</div>
            </a>
            <a class="report-card report-card--statement" href="modules/reports/statements.php">
                <div class="report-card__icon"><i class="fas fa-file-lines"></i></div>
                <div class="report-card__content">
                    <h4>كشف الحساب</h4>
                    <p>كشف تفصيلي لحركة العملاء والموردين</p>
                </div>
                <div class="report-card__badge">تحليلي</div>
            </a>
            <a class="report-card report-card--journal" href="modules/reports/journal.php">
                <div class="report-card__icon"><i class="fas fa-book"></i></div>
                <div class="report-card__content">
                    <h4>قيود اليومية</h4>
                    <p>القيود المحاسبية الأصلية والعكسية</p>
                </div>
                <div class="report-card__badge">محاسبي</div>
            </a>
            <a class="report-card report-card--manual" href="modules/reports/manual_entry.php">
                <div class="report-card__icon"><i class="fas fa-pen-to-square"></i></div>
                <div class="report-card__content">
                    <h4>قيد يدوي</h4>
                    <p>إدخال قيد يومية يدوي وترحيله</p>
                </div>
                <div class="report-card__badge">محاسبي</div>
            </a>
            <a class="report-card report-card--ledger" href="modules/reports/ledger.php">
                <div class="report-card__icon"><i class="fas fa-book-open"></i></div>
                <div class="report-card__content">
                    <h4>دفتر الأستاذ</h4>
                    <p>حركة كل حساب مع الرصيد الافتتاحي والجارٍ</p>
                </div>
                <div class="report-card__badge">أستاذ</div>
            </a>
            <a class="report-card report-card--gl" href="modules/reports/general_ledger.php">
                <div class="report-card__icon"><i class="fas fa-books"></i></div>
                <div class="report-card__content">
                    <h4>دفتر الأستاذ العام</h4>
                    <p>جميع الحسابات في صفحة واحدة مع أرصدتها</p>
                </div>
                <div class="report-card__badge">محاسبي</div>
            </a>
            <a class="report-card report-card--trial" href="modules/reports/trial_balance.php">
                <div class="report-card__icon"><i class="fas fa-scale-balanced"></i></div>
                <div class="report-card__content">
                    <h4>ميزان المراجعة</h4>
                    <p>الأرصدة الافتتاحية والحركة والفروقات</p>
                </div>
                <div class="report-card__badge">مراجعة</div>
            </a>
            <a class="report-card report-card--coa" href="modules/reports/chart_of_accounts.php">
                <div class="report-card__icon"><i class="fas fa-sitemap"></i></div>
                <div class="report-card__content">
                    <h4>شجرة الحسابات</h4>
                    <p>دليل الحسابات مرتب حسب طبيعة الحساب</p>
                </div>
                <div class="report-card__badge">دليل</div>
            </a>
            <a class="report-card report-card--balance" href="modules/reports/balance_sheet.php">
                <div class="report-card__icon"><i class="fas fa-building-columns"></i></div>
                <div class="report-card__content">
                    <h4>قائمة المركز المالي</h4>
                    <p>الأصول والخصوم وحقوق الملكية</p>
                </div>
                <div class="report-card__badge">مالي</div>
            </a>
            <a class="report-card report-card--periods" href="modules/reports/periods.php">
                <div class="report-card__icon"><i class="fas fa-calendar"></i></div>
                <div class="report-card__content">
                    <h4>الفترات المحاسبية</h4>
                    <p>إدارة الفترات وإقفال نهاية الشهر</p>
                </div>
                <div class="report-card__badge">محاسبي</div>
            </a>
            <a class="report-card report-card--cashflow" href="modules/reports/cash_flow.php">
                <div class="report-card__icon"><i class="fas fa-money-bill-trend-up"></i></div>
                <div class="report-card__content">
                    <h4>قائمة التدفقات النقدية</h4>
                    <p>الرصيد الافتتاحي والتدفقات وصافي الحركة</p>
                </div>
                <div class="report-card__badge">تدفقات</div>
            </a>
            <a class="report-card report-card--payroll" href="modules/reports/payroll.php">
                <div class="report-card__icon"><i class="fas fa-money-check-dollar"></i></div>
                <div class="report-card__content">
                    <h4>الرواتب والعمولات</h4>
                    <p>مستحقات الموظفين والعمولات والسلف</p>
                </div>
                <div class="report-card__badge">موظفون</div>
            </a>
            <a class="report-card report-card--audit" href="modules/reports/audit.php">
                <div class="report-card__icon"><i class="fas fa-user-shield"></i></div>
                <div class="report-card__content">
                    <h4>سجل التدقيق</h4>
                    <p>مراجعة شاملة لكل العمليات</p>
                </div>
                <div class="report-card__badge">مراجعة</div>
            </a>
            <a class="report-card report-card--assets" href="modules/reports/fixed_assets.php">
                <div class="report-card__icon"><i class="fas fa-chart-column"></i></div>
                <div class="report-card__content">
                    <h4>تقرير الأصول الثابتة</h4>
                    <p>التكلفة ومجمع الإهلاك والرصد الدفتري</p>
                </div>
                <div class="report-card__badge">أصول</div>
            </a>
        </div>
    </section>

    <section class="dashboard-alerts-grid">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header bg-transparent border-0 pt-4">
                        <h5 class="mb-0"><i class="fas fa-exclamation-triangle text-warning me-2"></i>تنبيهات تحتاج انتباه</h5>
                    </div>
                    <div class="card-body pt-0">
                        <?php $alertCount = 0; ?>
                        <?php if ((float) ($creditTotals['total_credit'] ?? 0) > 0): ?>
                            <div class="alert-item alert-item--warning">
                                <div class="alert-item__icon"><i class="fas fa-hand-holding-dollar"></i></div>
                                <div class="alert-item__content">
                                    <strong>ذمم عملاء مفتوحة</strong>
                                    <span><?php echo number_format((float) ($creditTotals['total_credit'] ?? 0), 2); ?> ر.س</span>
                                </div>
                                <a href="modules/customers/credit.php" class="alert-item__action">عرض</a>
                            </div>
                            <?php $alertCount++; ?>
                        <?php endif; ?>
                        <?php if (!empty($supplierBalances)): ?>
                            <div class="alert-item alert-item--danger">
                                <div class="alert-item__icon"><i class="fas fa-truck"></i></div>
                                <div class="alert-item__content">
                                    <strong>مستحقات موردين</strong>
                                    <span><?php echo number_format(array_reduce($supplierBalances, static fn($sum, $row) => $sum + (float) $row['remaining_amount'], 0.0), 2); ?> ر.س</span>
                                </div>
                                <a href="modules/suppliers/index.php" class="alert-item__action">عرض</a>
                            </div>
                            <?php $alertCount++; ?>
                        <?php endif; ?>
                        <?php if ((float) ($monthlyPayroll['remaining'] ?? 0) > 0): ?>
                            <div class="alert-item alert-item--info">
                                <div class="alert-item__icon"><i class="fas fa-money-check-dollar"></i></div>
                                <div class="alert-item__content">
                                    <strong>رواتب غير مسلمة</strong>
                                    <span><?php echo number_format((float) ($monthlyPayroll['remaining'] ?? 0), 2); ?> ر.س</span>
                                </div>
                                <a href="modules/employees/payroll.php" class="alert-item__action">عرض</a>
                            </div>
                            <?php $alertCount++; ?>
                        <?php endif; ?>
                        <?php if ((int) ($lowStockCount['count'] ?? 0) > 0): ?>
                            <div class="alert-item alert-item--danger">
                                <div class="alert-item__icon"><i class="fas fa-box-open"></i></div>
                                <div class="alert-item__content">
                                    <strong>تنبيهات المخزون</strong>
                                    <span><?php echo (int) ($lowStockCount['count'] ?? 0); ?> منتجات</span>
                                </div>
                                <a href="modules/products/index.php" class="alert-item__action">عرض</a>
                            </div>
                            <?php $alertCount++; ?>
                        <?php endif; ?>
                        <?php if ($alertCount === 0): ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-check-circle text-success fs-1 mb-3"></i>
                                <p>لا توجد تنبيهات حالياً</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header bg-transparent border-0 pt-4">
                        <h5 class="mb-0"><i class="fas fa-chart-pie text-primary me-2"></i>ملخص مالي سريع</h5>
                    </div>
                    <div class="card-body pt-0">
                        <div class="finance-summary">
                            <div class="finance-summary__item">
                                <span class="finance-summary__label">إجمالي الإيرادات</span>
                                <span class="finance-summary__value finance-summary__value--success"><?php echo number_format((float) ($currentMonthStats['revenue'] ?? 0), 2); ?> ر.س</span>
                            </div>
                            <div class="finance-summary__item">
                                <span class="finance-summary__label">إجمالي المصروفات</span>
                                <span class="finance-summary__value finance-summary__value--danger"><?php echo number_format((float) ($monthlyExpenses['total'] ?? 0), 2); ?> ر.س</span>
                            </div>
                            <div class="finance-summary__item">
                                <span class="finance-summary__label">إجمالي الرواتب</span>
                                <span class="finance-summary__value finance-summary__value--warning"><?php echo number_format((float) ($monthlyPayroll['total'] ?? 0), 2); ?> ر.س</span>
                            </div>
                            <div class="finance-summary__divider"></div>
                            <div class="finance-summary__item finance-summary__item--highlight">
                                <span class="finance-summary__label">صافي التشغيل</span>
                                <span class="finance-summary__value <?php echo $monthProfitPreview >= 0 ? 'finance-summary__value--success' : 'finance-summary__value--danger'; ?>"><?php echo number_format($monthProfitPreview, 2); ?> ر.س</span>
                            </div>
                            <div class="finance-summary__item">
                                <span class="finance-summary__label">الذمم المدينة</span>
                                <span class="finance-summary__value finance-summary__value--info"><?php echo number_format((float) ($creditTotals['total_credit'] ?? 0), 2); ?> ر.س</span>
                            </div>
                            <div class="finance-summary__item">
                                <span class="finance-summary__label">الذمم الدائنة</span>
                                <span class="finance-summary__value finance-summary__value--danger"><?php echo number_format(array_reduce($supplierBalances, static fn($sum, $row) => $sum + (float) $row['remaining_amount'], 0.0), 2); ?> ر.س</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header bg-transparent border-0 pt-4">
                        <h5 class="mb-0"><i class="fas fa-bolt text-info me-2"></i>روابط سريعة</h5>
                    </div>
                    <div class="card-body pt-0">
                        <div class="quick-links">
                            <a href="modules/reports/index.php" class="quick-link">
                                <div class="quick-link__icon quick-link__icon--primary"><i class="fas fa-chart-line"></i></div>
                                <div class="quick-link__text">
                                    <strong>مركز التقارير</strong>
                                    <span>جميع التقارير</span>
                                </div>
                            </a>
                            <a href="modules/reports/daily.php" class="quick-link">
                                <div class="quick-link__icon quick-link__icon--success"><i class="fas fa-chart-column"></i></div>
                                <div class="quick-link__text">
                                    <strong>تقرير الإيرادات</strong>
                                    <span>الفواتير والمقبوضات</span>
                                </div>
                            </a>
                            <a href="modules/reports/credit.php" class="quick-link">
                                <div class="quick-link__icon quick-link__icon--warning"><i class="fas fa-hand-holding-dollar"></i></div>
                                <div class="quick-link__text">
                                    <strong>تقرير الذمم</strong>
                                    <span>العملاء المدينين</span>
                                </div>
                            </a>
                            <a href="modules/reports/balance_sheet.php" class="quick-link">
                                <div class="quick-link__icon quick-link__icon--info"><i class="fas fa-building-columns"></i></div>
                                <div class="quick-link__text">
                                    <strong>المركز المالي</strong>
                                    <span>الأصول والخصوم</span>
                                </div>
                            </a>
                            <a href="modules/reports/trial_balance.php" class="quick-link">
                                <div class="quick-link__icon quick-link__icon--purple"><i class="fas fa-scale-balanced"></i></div>
                                <div class="quick-link__text">
                                    <strong>ميزان المراجعة</strong>
                                    <span>أرصدة الحسابات</span>
                                </div>
                            </a>
                            <a href="modules/reports/audit.php" class="quick-link">
                                <div class="quick-link__icon quick-link__icon--dark"><i class="fas fa-user-shield"></i></div>
                                <div class="quick-link__text">
                                    <strong>سجل التدقيق</strong>
                                    <span>مراجعة العمليات</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>



<?php include 'includes/footer.php'; ?>


