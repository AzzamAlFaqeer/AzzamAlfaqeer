<?php
$pageTitle = 'لوحة تحكم السوпер أدمن';
require_once __DIR__ . '/header.php';

$stats = get_platform_statistics($pdo);
$expiringTenants = get_expiring_tenants($pdo, 30);
$recentTenants = get_all_platform_tenants($pdo, null, 5);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">لوحة التحكم</h2>
    <div class="d-flex align-items-center gap-2">
        <a href="tenants.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-building me-1"></i>إدارة المؤسسات</a>
        <a href="annual_closing.php" class="btn btn-primary btn-sm"><i class="bi bi-file-earmark-lock2 me-1"></i>الإقفال السنوي</a>
        <span class="text-muted"><?= date('Y-m-d H:i') ?></span>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-primary text-white me-3">
                    <i class="bi bi-building"></i>
                </div>
                <div>
                    <div class="text-muted small">إجمالي المؤسسات</div>
                    <div class="h3 mb-0"><?= $stats['total_tenants'] ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-success text-white me-3">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div>
                    <div class="text-muted small">المؤسسات النشطة</div>
                    <div class="h3 mb-0"><?= $stats['active_tenants'] ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-warning text-white me-3">
                    <i class="bi bi-people"></i>
                </div>
                <div>
                    <div class="text-muted small">المستخدمين النشطين</div>
                    <div class="h3 mb-0"><?= $stats['total_users'] ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-info text-white me-3">
                    <i class="bi bi-receipt"></i>
                </div>
                <div>
                    <div class="text-muted small">إجمالي الفواتير</div>
                    <div class="h3 mb-0"><?= number_format($stats['total_invoices']) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0">
                <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>نمو المؤسسات الشهري</h5>
            </div>
            <div class="card-body">
                <?php
                $growth = get_monthly_tenant_growth($pdo, 6);
                $maxValue = max(array_values($growth)) ?: 1;
                ?>
                <div class="d-flex align-items-end" style="height: 200px;">
                    <?php foreach ($growth as $month => $count): ?>
                        <div class="flex-fill text-center mx-1">
                            <div class="bg-primary rounded" style="height: <?= ($count / $maxValue) * 180 ?>px; min-height: 4px;"></div>
                            <div class="small text-muted mt-2"><?= mb_substr($month, 5, 2) ?></div>
                            <div class="small fw-bold"><?= $count ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i>اشتراكات قريبة الانتهاء</h5>
                <a href="tenants.php?filter=expiring" class="btn btn-sm btn-outline-primary">عرض الكل</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($expiringTenants)): ?>
                    <div class="text-center text-muted py-4">لا توجد اشتراكات قريبة الانتهاء</div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($expiringTenants as $tenant): ?>
                            <?php
                            $daysLeft = (strtotime($tenant['subscription_end']) - time()) / 86400;
                            $badgeClass = $daysLeft <= 7 ? 'bg-danger' : ($daysLeft <= 14 ? 'bg-warning' : 'bg-info');
                            ?>
                            <a href="tenants.php?action=view&id=<?= $tenant['id'] ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold"><?= htmlspecialchars($tenant['name']) ?></div>
                                    <small class="text-muted">ينتهي: <?= $tenant['subscription_end'] ?></small>
                                </div>
                                <span class="badge <?= $badgeClass ?>"><?= floor($daysLeft) ?> يوم</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mt-2">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0">
                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>أحدث المؤسسات المسجلة</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>الاسم</th>
                                <th>الباقة</th>
                                <th>الاشتراك</th>
                                <th>الحالة</th>
                                <th>تاريخ التسجيل</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentTenants as $tenant): ?>
                                <tr>
                                    <td><a href="tenants.php?action=view&id=<?= $tenant['id'] ?>"><?= htmlspecialchars($tenant['name']) ?></a></td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($tenant['package']) ?></span></td>
                                    <td><?= $tenant['subscription_end'] ?></td>
                                    <td>
                                        <?php
                                        $statusClass = ['active' => 'bg-success', 'suspended' => 'bg-warning', 'expired' => 'bg-danger'];
                                        ?>
                                        <span class="badge <?= $statusClass[$tenant['status']] ?? 'bg-secondary' ?>"><?= $tenant['status'] ?></span>
                                    </td>
                                    <td><?= $tenant['created_at'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
