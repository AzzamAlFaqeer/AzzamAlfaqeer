<?php
header('Location: /car_detailing_system/super_admin/index.php');
exit;

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

require_super_admin();

function platform_super_admin_cache_key(string $key): string
{
    return 'platform_super_admin:' . sha1($key);
}

function platform_cache_remember(string $key, int $ttlMinutes, callable $callback)
{
    static $cache = [];
    $cacheKey = $key;
    if (array_key_exists($cacheKey, $cache)) {
        return $cache[$cacheKey];
    }

    if (function_exists('cache_get') && function_exists('cache_set')) {
        $cached = cache_get($key);
        if ($cached !== null) {
            return $cache[$cacheKey] = $cached;
        }
    }

    $result = $callback();
    if (function_exists('cache_set')) {
        cache_set($key, $result, $ttlMinutes);
    }
    return $cache[$cacheKey] = $result;
}

function platform_get_tenant_stats(PDO $pdo, int $tenantId): array
{
    $stats = [
        'users_count' => 0,
        'invoices_today' => 0,
        'revenue_today' => 0,
        'invoices_month' => 0,
        'revenue_month' => 0,
        'expenses_month' => 0,
    ];

    $tablesExist = static function (string $tableName) use ($pdo): bool {
        return auth_table_exists($pdo, $tableName);
    };

    if ($tablesExist('users')) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE tenant_id = ? AND is_active = 1');
        $stmt->execute([$tenantId]);
        $stats['users_count'] = (int) $stmt->fetchColumn();
    }

    $today = date('Y-m-d');
    $monthStart = date('Y-m-01');
    $monthEnd = date('Y-m-t');

    if ($tablesExist('invoices')) {
        $stmt = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(total_amount), 0) FROM invoices WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND DATE(invoice_date) = ?");
        $stmt->execute([$tenantId, $today]);
        $row = $stmt->fetch();
        $stats['invoices_today'] = (int) $row[0];
        $stats['revenue_today'] = (float) $row[1];

        $stmt = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(total_amount), 0) FROM invoices WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND DATE(invoice_date) BETWEEN ? AND ?");
        $stmt->execute([$tenantId, $monthStart, $monthEnd]);
        $row = $stmt->fetch();
        $stats['invoices_month'] = (int) $row[0];
        $stats['revenue_month'] = (float) $row[1];
    }

    if ($tablesExist('expenses')) {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE tenant_id = ? AND COALESCE(is_void, 0) = 0 AND expense_date BETWEEN ? AND ?");
        $stmt->execute([$tenantId, $monthStart, $monthEnd]);
        $stats['expenses_month'] = (float) $stmt->fetchColumn();
    }

    return $stats;
}

$page_title = 'لوحة تحكم المنصة';
$success_message = '';
$error_message = '';

try {
    $platformData = platform_cache_remember(
        platform_super_admin_cache_key('dashboard'),
        5,
        static function () use ($pdo) {
            $data = [
                'tenants' => [],
                'stats' => [
                    'total_tenants' => 0,
                    'active_tenants' => 0,
                    'inactive_tenants' => 0,
                    'total_users' => 0,
                    'invoices_today' => 0,
                    'revenue_today' => 0,
                    'invoices_month' => 0,
                    'revenue_month' => 0,
                    'expenses_month' => 0,
                ],
                'top_institutions' => [],
                'alerts' => [],
            ];

            if (!auth_table_exists($pdo, 'tenants')) {
                return $data;
            }

            $tenants = $pdo->query('SELECT * FROM tenants ORDER BY id ASC')->fetchAll() ?: [];
            $data['stats']['total_tenants'] = count($tenants);

            foreach ($tenants as $tenant) {
                $tenantId = (int) $tenant['id'];
                $status = $tenant['status'] ?? 'active';

                if ($status === 'active') {
                    $data['stats']['active_tenants']++;
                } else {
                    $data['stats']['inactive_tenants']++;
                }

                $tenantStats = platform_get_tenant_stats($pdo, $tenantId);
                $tenant['stats'] = $tenantStats;

                $data['stats']['total_users'] += $tenantStats['users_count'];
                $data['stats']['invoices_today'] += $tenantStats['invoices_today'];
                $data['stats']['revenue_today'] += $tenantStats['revenue_today'];
                $data['stats']['invoices_month'] += $tenantStats['invoices_month'];
                $data['stats']['revenue_month'] += $tenantStats['revenue_month'];
                $data['stats']['expenses_month'] += $tenantStats['expenses_month'];

                $data['tenants'][] = $tenant;
            }

            usort($data['tenants'], static function ($a, $b) {
                return ((float) ($b['stats']['revenue_month'] ?? 0)) <=> ((float) ($a['stats']['revenue_month'] ?? 0));
            });

            $data['top_institutions'] = array_slice($data['tenants'], 0, 5);

            if ($data['stats']['inactive_tenants'] > 0) {
                $data['alerts'][] = [
                    'type' => 'warning',
                    'icon' => 'fa-building',
                    'message' => 'يوجد ' . $data['stats']['inactive_tenants'] . ' مؤسسات معطلة',
                    'href' => 'tenants/index.php',
                ];
            }

            if ($data['stats']['total_tenants'] === 0) {
                $data['alerts'][] = [
                    'type' => 'info',
                    'icon' => 'fa-plus-circle',
                    'message' => 'قم بإضافة أول مؤسسة لك للبدء',
                    'href' => 'tenants/index.php',
                ];
            }

            return $data;
        }
    );

    $tenants = $platformData['tenants'];
    $stats = $platformData['stats'];
    $topInstitutions = $platformData['top_institutions'];
    $alerts = $platformData['alerts'];
} catch (PDOException $e) {
    $error_message = 'تعذر تحميل بيانات لوحة التحكم: ' . $e->getMessage();
}

include __DIR__ . '/../../includes/header.php';
?>
<style>
.platform-dashboard {
    --platform-primary: #4f46e5;
    --platform-success: #10b981;
    --platform-warning: #f59e0b;
    --platform-danger: #ef4444;
    --platform-info: #06b6d4;
}
.platform-hero {
    background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
    border-radius: 16px;
    padding: 24px;
    color: white;
    margin-bottom: 24px;
}
.platform-hero__title {
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 4px;
}
.platform-hero__subtitle {
    opacity: 0.9;
    font-size: 0.95rem;
    margin-bottom: 20px;
}
.platform-hero__metrics {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
}
@media (max-width: 768px) {
    .platform-hero__metrics {
        grid-template-columns: repeat(2, 1fr);
    }
}
.platform-hero__metric {
    background: rgba(255,255,255,0.15);
    border-radius: 12px;
    padding: 16px;
    text-align: center;
}
.platform-hero__metric-value {
    font-size: 1.75rem;
    font-weight: 800;
    line-height: 1.2;
}
.platform-hero__metric-label {
    font-size: 0.8rem;
    opacity: 0.85;
    margin-top: 4px;
}
.platform-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 24px;
}
@media (max-width: 992px) {
    .platform-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 576px) {
    .platform-stats-grid {
        grid-template-columns: 1fr;
    }
}
.platform-stat {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    display: flex;
    align-items: center;
    gap: 16px;
}
.platform-stat--primary { border-right: 4px solid var(--platform-primary); }
.platform-stat--success { border-right: 4px solid var(--platform-success); }
.platform-stat--warning { border-right: 4px solid var(--platform-warning); }
.platform-stat--danger { border-right: 4px solid var(--platform-danger); }
.platform-stat__icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
}
.platform-stat--primary .platform-stat__icon { background: #eef2ff; color: var(--platform-primary); }
.platform-stat--success .platform-stat__icon { background: #ecfdf5; color: var(--platform-success); }
.platform-stat--warning .platform-stat__icon { background: #fffbeb; color: var(--platform-warning); }
.platform-stat--danger .platform-stat__icon { background: #fef2f2; color: var(--platform-danger); }
.platform-stat__body {
    flex: 1;
}
.platform-stat__value {
    font-size: 1.5rem;
    font-weight: 700;
    line-height: 1.2;
}
.platform-stat__label {
    font-size: 0.85rem;
    color: #6b7280;
    margin-top: 2px;
}
.platform-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 24px;
}
.platform-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    overflow: hidden;
}
.platform-card__header {
    padding: 16px 20px;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.platform-card__title {
    font-size: 1rem;
    font-weight: 600;
    margin: 0;
}
.platform-card__body {
    padding: 0;
}
.platform-table {
    width: 100%;
    border-collapse: collapse;
}
.platform-table th,
.platform-table td {
    padding: 12px 16px;
    text-align: right;
    border-bottom: 1px solid #f3f4f6;
}
.platform-table th {
    background: #f9fafb;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    color: #6b7280;
}
.platform-table tr:last-child td {
    border-bottom: none;
}
.platform-table tr:hover {
    background: #f9fafb;
}
.platform-badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 600;
}
.platform-badge--active { background: #d1fae5; color: #065f46; }
.platform-badge--inactive { background: #fee2e2; color: #991b1b; }
.platform-alert {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 12px;
}
.platform-alert:last-child {
    margin-bottom: 0;
}
.platform-alert--info { background: #eff6ff; color: #1e40af; }
.platform-alert--warning { background: #fffbeb; color: #92400e; }
.platform-alert--danger { background: #fef2f2; color: #991b1b; }
.platform-alert__icon {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.platform-alert--info .platform-alert__icon { background: #dbeafe; }
.platform-alert--warning .platform-alert__icon { background: #fef3c7; }
.platform-alert--danger .platform-alert__icon { background: #fecaca; }
.platform-alert__message {
    flex: 1;
    font-size: 0.9rem;
}
.platform-alert__action {
    flex-shrink: 0;
}
.empty-state {
    padding: 40px 20px;
    text-align: center;
    color: #6b7280;
}
.empty-state i {
    font-size: 2rem;
    margin-bottom: 12px;
    opacity: 0.5;
}
.platform-actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 16px;
    padding: 20px;
}
.platform-action {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px;
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    text-decoration: none;
    transition: all 0.25s ease;
}
.platform-action:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(99, 102, 241, 0.12);
    border-color: #6366f1;
}
.platform-action__icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    background: linear-gradient(135deg, #6366f1, #4f46e5);
    color: white;
    flex-shrink: 0;
}
.platform-action__content h4 {
    font-size: 0.9rem;
    font-weight: 600;
    color: #1e293b;
    margin: 0 0 3px;
}
.platform-action__content p {
    font-size: 0.75rem;
    color: #64748b;
    margin: 0;
}
</style>

<div class="container-fluid platform-dashboard">
    <?php if ($error_message): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <section class="platform-hero">
        <div class="platform-hero__title">لوحة تحكم المنصة</div>
        <div class="platform-hero__subtitle">إدارة جميع المؤسسات والمنصة</div>
        <div class="platform-hero__metrics">
            <div class="platform-hero__metric">
                <div class="platform-hero__metric-value"><?php echo (int) $stats['total_tenants']; ?></div>
                <div class="platform-hero__metric-label">إجمالي المؤسسات</div>
            </div>
            <div class="platform-hero__metric">
                <div class="platform-hero__metric-value"><?php echo (int) $stats['active_tenants']; ?></div>
                <div class="platform-hero__metric-label">مؤسسات نشطة</div>
            </div>
            <div class="platform-hero__metric">
                <div class="platform-hero__metric-value"><?php echo number_format((float) $stats['revenue_today'], 0); ?></div>
                <div class="platform-hero__metric-label">إيراد اليوم</div>
            </div>
            <div class="platform-hero__metric">
                <div class="platform-hero__metric-value"><?php echo number_format((float) $stats['revenue_month'], 0); ?></div>
                <div class="platform-hero__metric-label">إيراد الشهر</div>
            </div>
        </div>
    </section>

    <section class="platform-stats-grid">
        <article class="platform-stat platform-stat--primary">
            <div class="platform-stat__icon"><i class="fas fa-users"></i></div>
            <div class="platform-stat__body">
                <div class="platform-stat__value"><?php echo (int) $stats['total_users']; ?></div>
                <div class="platform-stat__label">إجمالي المستخدمين</div>
            </div>
        </article>
        <article class="platform-stat platform-stat--success">
            <div class="platform-stat__icon"><i class="fas fa-file-invoice"></i></div>
            <div class="platform-stat__body">
                <div class="platform-stat__value"><?php echo (int) $stats['invoices_month']; ?></div>
                <div class="platform-stat__label">فواتير الشهر</div>
            </div>
        </article>
        <article class="platform-stat platform-stat--warning">
            <div class="platform-stat__icon"><i class="fas fa-money-bill-wave"></i></div>
            <div class="platform-stat__body">
                <div class="platform-stat__value"><?php echo number_format((float) $stats['expenses_month'], 0); ?> ر.س</div>
                <div class="platform-stat__label">مصروفات الشهر</div>
            </div>
        </article>
        <article class="platform-stat platform-stat--danger">
            <div class="platform-stat__icon"><i class="fas fa-building"></i></div>
            <div class="platform-stat__body">
                <div class="platform-stat__value"><?php echo (int) $stats['inactive_tenants']; ?></div>
                <div class="platform-stat__label">مؤسسات معطلة</div>
            </div>
        </article>
    </section>

    <section class="platform-grid">
        <div class="platform-card">
            <div class="platform-card__header">
                <h3 class="platform-card__title">إجراءات المنصة</h3>
            </div>
            <div class="platform-actions-grid">
                <a class="platform-action" href="tenants/index.php">
                    <div class="platform-action__icon"><i class="fas fa-building"></i></div>
                    <div class="platform-action__content">
                        <h4>إدارة المؤسسات</h4>
                        <p>إضافة وتعديل المؤسسات</p>
                    </div>
                </a>
                <a class="platform-action" href="../reports/index.php" target="_blank">
                    <div class="platform-action__icon" style="background: linear-gradient(135deg, #10b981, #059669);"><i class="fas fa-chart-line"></i></div>
                    <div class="platform-action__content">
                        <h4>التقارير</h4>
                        <p>التقارير المالية</p>
                    </div>
                </a>
                <a class="platform-action" href="../settings/backup.php" target="_blank">
                    <div class="platform-action__icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);"><i class="fas fa-database"></i></div>
                    <div class="platform-action__content">
                        <h4>النسخ الاحتياطي</h4>
                        <p>إدارة النسخ</p>
                    </div>
                </a>
                <a class="platform-action" href="../help/guide.php" target="_blank">
                    <div class="platform-action__icon" style="background: linear-gradient(135deg, #5A6DB5, #895F91);"><i class="fas fa-circle-info"></i></div>
                    <div class="platform-action__content">
                        <h4>دليل النظام</h4>
                        <p>المساعدة والتوثيق</p>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <section class="platform-grid mt-4">
        <div class="platform-card">
            <div class="platform-card__header">
                <h3 class="platform-card__title">المؤسسات</h3>
                <a href="tenants/index.php" class="btn btn-sm btn-outline-primary">إدارة المؤسسات</a>
            </div>
            <div class="platform-card__body">
                <?php if ($tenants): ?>
                    <div class="table-responsive">
                        <table class="platform-table">
                            <thead>
                                <tr>
                                    <th>المؤسسة</th>
                                    <th>الحالة</th>
                                    <th>المستخدمون</th>
                                    <th>فواتير الشهر</th>
                                    <th>إيراد الشهر</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tenants as $tenant): ?>
                                    <?php $tenantStats = $tenant['stats'] ?? []; ?>
                                    <?php $tenantStatus = $tenant['status'] ?? 'active'; ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($tenant['name'] ?? '-'); ?></strong>
                                            <div class="text-muted small" dir="ltr"><?php echo htmlspecialchars($tenant['slug'] ?? '-'); ?></div>
                                        </td>
                                        <td>
                                            <span class="platform-badge <?php echo $tenantStatus === 'active' ? 'platform-badge--active' : 'platform-badge--inactive'; ?>">
                                                <?php echo $tenantStatus === 'active' ? 'نشطة' : 'معطلة'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo (int) ($tenantStats['users_count'] ?? 0); ?></td>
                                        <td><?php echo (int) ($tenantStats['invoices_month'] ?? 0); ?></td>
                                        <td><strong><?php echo number_format((float) ($tenantStats['revenue_month'] ?? 0), 0); ?> ر.س</strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-building"></i>
                        <div>لا توجد مؤسسات مضافة حتى الآن</div>
                        <a href="tenants/index.php" class="btn btn-primary btn-sm mt-3">إضافة مؤسسة</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php if ($alerts): ?>
    <section class="platform-grid mt-4">
        <div class="platform-card">
            <div class="platform-card__header">
                <h3 class="platform-card__title">التنبيهات</h3>
            </div>
            <div class="platform-card__body" style="padding: 16px 20px;">
                <?php foreach ($alerts as $alert): ?>
                    <div class="platform-alert platform-alert--<?php echo $alert['type']; ?>">
                        <div class="platform-alert__icon"><i class="fas <?php echo $alert['icon']; ?>"></i></div>
                        <div class="platform-alert__message"><?php echo htmlspecialchars($alert['message']); ?></div>
                        <div class="platform-alert__action">
                            <a href="<?php echo htmlspecialchars($alert['href']); ?>" class="btn btn-sm btn-outline-dark">عرض</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
