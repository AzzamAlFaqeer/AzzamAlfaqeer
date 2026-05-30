<?php
$pageTitle = 'لوحة التحكم';
require_once __DIR__ . '/header.php';

$stats = get_platform_statistics($pdo);
$expiringTenants = get_expiring_tenants($pdo, 30);
$recentTenants = get_all_platform_tenants($pdo, null, 5);
$growth = get_monthly_tenant_growth($pdo, 12);

$maxGrowth = max(array_values($growth)) ?: 1;

$totalTenants = (int) ($stats['total_tenants'] ?? 0);
$activeTenants = (int) ($stats['active_tenants'] ?? 0);
$suspendedTenants = (int) ($stats['suspended_tenants'] ?? 0);
$expiredTenants = (int) ($stats['expired_tenants'] ?? 0);
$totalUsers = (int) ($stats['total_users'] ?? 0);
$totalInvoices = (int) ($stats['total_invoices'] ?? 0);
$totalRevenue = (float) ($stats['total_invoices_amount'] ?? 0);

$overdueCount = $pdo->prepare("SELECT COUNT(*) FROM platform_tenants WHERE subscription_end < CURRENT_DATE AND status != 'expired'");
$overdueCount->execute();
$overdueTenants = (int) $overdueCount->fetchColumn();

$expiredStmt = $pdo->prepare("SELECT COUNT(*) FROM platform_tenants WHERE status = 'expired'");
$expiredStmt->execute();
$expiredTenantCount = (int) $expiredStmt->fetchColumn();

try {
    $tenantList = $pdo->query("SELECT id, name, status FROM platform_tenants ORDER BY name")->fetchAll();
} catch (Throwable $e) {
    $tenantList = [];
}

$topTenants = [];
foreach ($tenantList as $t) {
    $tid = (int) $t['id'];
    try {
        $invCount = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE tenant_id = ?");
        $invCount->execute([$tid]);
        $count = (int) $invCount->fetchColumn();
        $topTenants[] = ['name' => $t['name'], 'invoices' => $count, 'id' => $tid];
    } catch (Throwable $e) {}
}
usort($topTenants, fn($a, $b) => $b['invoices'] <=> $a['invoices']);
$topTenants = array_slice($topTenants, 0, 5);

$latestLogs = [];
try {
    $logStmt = $pdo->prepare("SELECT pl.*, sa.username as admin_username FROM platform_logs pl LEFT JOIN super_admins sa ON sa.id = pl.super_admin_id ORDER BY pl.created_at DESC LIMIT 8");
    $logStmt->execute();
    $latestLogs = $logStmt->fetchAll();
} catch (Throwable $e) {}

$errorLogs = [];
try {
    $errStmt = $pdo->prepare("SELECT * FROM platform_logs WHERE action LIKE '%error%' OR action LIKE '%fail%' OR severity = 'error' ORDER BY created_at DESC LIMIT 5");
    $errStmt->execute();
    $errorLogs = $errStmt->fetchAll();
} catch (Throwable $e) {}

$schemaSizes = [];
try {
    $schemaStmt = $pdo->query("
        SELECT tenant_id, SUM(size_bytes) as total_bytes, MAX(snapshot_date) as last_check
        FROM schema_snapshots
        GROUP BY tenant_id
        ORDER BY total_bytes DESC
        LIMIT 5
    ");
    $schemaSizes = $schemaStmt->fetchAll();
} catch (Throwable $e) {}

$totalDbSize = 0;
foreach ($schemaSizes as $s) { $totalDbSize += (int) ($s['total_bytes'] ?? 0); }

$statusCounts = [
    'active' => $activeTenants,
    'suspended' => $suspendedTenants,
    'expired' => $expiredTenantCount,
    'trial' => 0,
];
try {
    $trialCount = $pdo->prepare("SELECT COUNT(*) FROM platform_tenants WHERE status = 'trial'");
    $trialCount->execute();
    $statusCounts['trial'] = (int) $trialCount->fetchColumn();
} catch (Throwable $e) {}
?>

<div class="sa-grid-4 mb-4">
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--primary"><i class="bi bi-building"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= $totalTenants ?></div>
            <div class="sa-stat-label">إجمالي المؤسسات</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--success"><i class="bi bi-check-circle"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= $activeTenants ?></div>
            <div class="sa-stat-label">مؤسسات نشطة</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--warning"><i class="bi bi-people"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= $totalUsers ?></div>
            <div class="sa-stat-label">إجمالي المستخدمين</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--danger"><i class="bi bi-receipt"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= number_format($totalRevenue) ?> ر.س</div>
            <div class="sa-stat-label">إجمالي الفواتير</div>
        </div>
    </div>
</div>

<div class="sa-grid-4 mb-4">
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--danger"><i class="bi bi-exclamation-triangle"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= $overdueTenants + $expiredTenantCount ?></div>
            <div class="sa-stat-label">منتهية / وشيكة الانتهاء</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--info"><i class="bi bi-hdd-stack"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= $totalDbSize > 0 ? number_format($totalDbSize / 1048576, 1) : '0' ?> MB</div>
            <div class="sa-stat-label">حجم قاعدة البيانات</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--warning"><i class="bi bi-building-slash"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= $suspendedTenants ?></div>
            <div class="sa-stat-label">مؤسسات موقوفة</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--primary"><i class="bi bi-activity"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= $totalInvoices ?></div>
            <div class="sa-stat-label">إجمالي الفواتير</div>
        </div>
    </div>
</div>

<div class="sa-grid-2 mb-4">
    <div class="sa-card">
        <div class="sa-card-header">
            <h5><i class="bi bi-graph-up me-1"></i>نمو المؤسسات (آخر 12 شهر)</h5>
        </div>
        <div class="sa-card-body">
            <div class="sa-chart-bar">
                <?php foreach ($growth as $month => $count): ?>
                    <div class="sa-chart-bar__item">
                        <div class="sa-chart-bar__value"><?= $count ?></div>
                        <div class="sa-chart-bar__bar" style="height: <?= ($count / $maxGrowth) * 160 ?>px;"></div>
                        <div class="sa-chart-bar__label"><?= mb_substr($month, 5, 2) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="sa-card">
        <div class="sa-card-header">
            <h5><i class="bi bi-pie-chart me-1"></i>حالة المؤسسات</h5>
        </div>
        <div class="sa-card-body">
            <div style="display:flex;flex-direction:column;gap:12px;">
                <?php
                $chartTotal = array_sum($statusCounts) ?: 1;
                $colors = ['active' => '#10b981', 'suspended' => '#f59e0b', 'expired' => '#ef4444', 'trial' => '#3b82f6'];
                $labels = ['active' => 'نشطة', 'suspended' => 'موقوفة', 'expired' => 'منتهية', 'trial' => 'تجريبية'];
                foreach ($statusCounts as $key => $val):
                    $pct = round(($val / $chartTotal) * 100);
                ?>
                <div>
                    <div style="display:flex;justify-content:space-between;font-size:0.85rem;margin-bottom:4px;">
                        <span><?= $labels[$key] ?></span>
                        <span><strong><?= $val ?></strong> (<?= $pct ?>%)</span>
                    </div>
                    <div class="sa-progress">
                        <div class="sa-progress-bar" style="width:<?= $pct ?>%;background:<?= $colors[$key] ?>;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div class="sa-grid-3 mb-4">
    <div class="sa-card">
        <div class="sa-card-header">
            <h5><i class="bi bi-trophy me-1"></i>أكثر المؤسسات استخداماً</h5>
        </div>
        <div class="sa-card-body" style="padding:0;">
            <?php if ($topTenants): ?>
                <table class="sa-table">
                    <thead><tr><th>#</th><th>المؤسسة</th><th>الفواتير</th></tr></thead>
                    <tbody>
                        <?php $i = 1; foreach ($topTenants as $tt): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><a href="tenants.php?action=view&id=<?= $tt['id'] ?>"><?= htmlspecialchars($tt['name']) ?></a></td>
                            <td><strong><?= $tt['invoices'] ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="sa-empty"><i class="bi bi-building"></i><div>لا توجد بيانات</div></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="sa-card">
        <div class="sa-card-header">
            <h5><i class="bi bi-exclamation-triangle me-1"></i>اشتراكات وشيكة الانتهاء</h5>
            <a href="tenants.php?filter=expiring" class="btn btn-sm btn-outline-primary">عرض</a>
        </div>
        <div class="sa-card-body" style="padding:0;">
            <?php if ($expiringTenants): ?>
                <div style="padding:8px 0;">
                <?php foreach ($expiringTenants as $et):
                    $daysLeft = (strtotime($et['subscription_end']) - time()) / 86400;
                    $badgeClass = $daysLeft <= 7 ? 'bg-danger' : ($daysLeft <= 14 ? 'bg-warning' : 'bg-info');
                ?>
                    <div style="padding:10px 16px;border-bottom:1px solid #f0f1f4;display:flex;justify-content:space-between;align-items:center;">
                        <div>
                            <a href="tenants.php?action=view&id=<?= (int) $et['id'] ?>" class="fw-bold" style="text-decoration:none;"><?= htmlspecialchars($et['name']) ?></a>
                            <div class="text-muted small"><?= $et['subscription_end'] ?></div>
                        </div>
                        <span class="badge <?= $badgeClass ?>"><?= floor($daysLeft) ?> يوم</span>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sa-empty"><i class="bi bi-check-circle" style="color:var(--sa-success);opacity:1;"></i><div>لا توجد اشتراكات قريبة الانتهاء</div></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="sa-card">
        <div class="sa-card-header">
            <h5><i class="bi bi-clock-history me-1"></i>آخر العمليات</h5>
            <a href="logs.php" class="btn btn-sm btn-outline-primary">عرض</a>
        </div>
        <div class="sa-card-body" style="padding:0;">
            <?php if ($latestLogs): ?>
                <div style="padding:4px 0;">
                <?php foreach ($latestLogs as $log): ?>
                    <div style="padding:8px 16px;border-bottom:1px solid #f0f1f4;font-size:0.82rem;">
                        <div style="display:flex;justify-content:space-between;">
                            <span class="text-muted small"><?= htmlspecialchars($log['admin_username'] ?? '') ?></span>
                            <span class="text-muted small"><?= date('H:i', strtotime($log['created_at'])) ?></span>
                        </div>
                        <div><?= htmlspecialchars($log['description'] ?? $log['action']) ?></div>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sa-empty"><i class="bi bi-journal-text"></i><div>لا توجد عمليات</div></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="sa-grid-2 mb-4">
    <div class="sa-card">
        <div class="sa-card-header">
            <h5><i class="bi bi-x-circle me-1"></i>أخطاء النظام الأخيرة</h5>
        </div>
        <div class="sa-card-body" style="padding:0;">
            <?php if ($errorLogs): ?>
                <table class="sa-table">
                    <thead><tr><th>الإجراء</th><th>الوصف</th><th>التاريخ</th></tr></thead>
                    <tbody>
                        <?php foreach ($errorLogs as $el): ?>
                        <tr>
                            <td><span class="sa-badge sa-badge--danger"><?= htmlspecialchars($el['action']) ?></span></td>
                            <td class="text-truncate-custom"><?= htmlspecialchars($el['description'] ?? '-') ?></td>
                            <td class="text-muted small"><?= date('Y-m-d H:i', strtotime($el['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="sa-empty"><i class="bi bi-check-circle" style="color:var(--sa-success);opacity:1;"></i><div>لا توجد أخطاء حديثة</div></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="sa-card">
        <div class="sa-card-header">
            <h5><i class="bi bi-building me-1"></i>أحدث المؤسسات المسجلة</h5>
            <a href="tenants.php" class="btn btn-sm btn-outline-primary">عرض الكل</a>
        </div>
        <div class="sa-card-body" style="padding:0;">
            <table class="sa-table">
                <thead><tr><th>الاسم</th><th>الباقة</th><th>الحالة</th><th>التاريخ</th></tr></thead>
                <tbody>
                    <?php foreach ($recentTenants as $rt): ?>
                    <tr>
                        <td><a href="tenants.php?action=view&id=<?= (int) $rt['id'] ?>"><?= htmlspecialchars($rt['name'] ?? '-') ?></a></td>
                        <td><span class="sa-badge sa-badge--info"><?= htmlspecialchars($rt['package'] ?? 'basic') ?></span></td>
                        <td>
                            <?php $sc = $rt['status'] ?? 'active'; ?>
                            <span class="sa-badge sa-badge--<?= $sc === 'active' ? 'active' : ($sc === 'suspended' ? 'suspended' : 'expired') ?>">
                                <?= $sc === 'active' ? 'نشطة' : ($sc === 'suspended' ? 'موقوفة' : 'منتهية') ?>
                            </span>
                        </td>
                        <td class="text-muted small"><?= date('Y-m-d', strtotime($rt['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$recentTenants): ?>
                    <tr><td colspan="4" class="text-center text-muted py-3">لا توجد مؤسسات</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="sa-card mb-4">
    <div class="sa-card-header">
        <h5><i class="bi bi-lightning me-1"></i>إجراءات سريعة</h5>
    </div>
    <div class="sa-card-body">
        <div style="display:flex;flex-wrap:wrap;gap:10px;">
            <a href="tenants.php" class="btn btn-primary"><i class="bi bi-building me-1"></i>إدارة المؤسسات</a>
            <a href="tenants.php?action=create" class="btn btn-success"><i class="bi bi-plus-lg me-1"></i>إضافة مؤسسة</a>
            <a href="users.php" class="btn btn-info text-white"><i class="bi bi-people me-1"></i>إدارة المستخدمين</a>
            <a href="db_monitoring.php" class="btn btn-secondary"><i class="bi bi-database me-1"></i>مراقبة قواعد البيانات</a>
            <a href="migrations.php" class="btn btn-warning text-dark"><i class="bi bi-arrow-up-circle me-1"></i>التحديثات والترقيات</a>
            <a href="security.php" class="btn btn-danger"><i class="bi bi-shield-lock me-1"></i>المراقبة الأمنية</a>
            <a href="logs.php" class="btn btn-outline-secondary"><i class="bi bi-journal-text me-1"></i>السجلات</a>
            <a href="notifications.php" class="btn btn-outline-primary"><i class="bi bi-bell me-1"></i>الإشعارات</a>
            <a href="annual_closing.php" class="btn btn-outline-dark"><i class="bi bi-file-earmark-lock2 me-1"></i>الإقفال السنوي</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
