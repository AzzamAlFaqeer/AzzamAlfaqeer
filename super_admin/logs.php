<?php
$pageTitle = 'سجل العمليات';
require_once __DIR__ . '/header.php';

$limit = (int) ($_GET['limit'] ?? 50);
$actionFilter = $_GET['action'] ?? '';

$whereClause = '';
$params = [];

if (!empty($actionFilter)) {
    $whereClause = "WHERE action LIKE ?";
    $params[] = '%' . $actionFilter . '%';
}

$stmt = $pdo->prepare("
    SELECT pl.*, sa.username as admin_username, sa.full_name as admin_full_name
    FROM platform_logs pl
    LEFT JOIN super_admins sa ON sa.id = pl.super_admin_id
    {$whereClause}
    ORDER BY pl.created_at DESC
    LIMIT ?
");
$params[] = $limit;
$stmt->execute($params);
$logs = $stmt->fetchAll();

$actionCounts = $pdo->query("
    SELECT action, COUNT(*) as count
    FROM platform_logs
    GROUP BY action
    ORDER BY count DESC
    LIMIT 10
")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0"><i class="bi bi-journal-text me-2"></i>سجل العمليات</h2>
    <div>
        <select class="form-select form-select-sm d-inline-block w-auto" onchange="window.location='logs.php?limit=' + this.value">
            <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
            <option value="100" <?= $limit == 100 ? 'selected' : '' ?>>100</option>
            <option value="200" <?= $limit == 200 ? 'selected' : '' ?>>200</option>
        </select>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center">
                <div class="h2 mb-0"><?= count($logs) ?></div>
                <small class="text-muted">السجلات المعروضة</small>
            </div>
        </div>
    </div>
    <div class="col-md-9">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h6 class="mb-0">أكثر الإجراءات شيوعاً</h6>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($actionCounts as $ac): ?>
                        <span class="badge bg-light text-dark">
                            <?= htmlspecialchars($ac['action']) ?>
                            <span class="text-muted">(<?= $ac['count'] ?>)</span>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>التاريخ والوقت</th>
                        <th>المسؤول</th>
                        <th>الإجراء</th>
                        <th>الهدف</th>
                        <th>الوصف</th>
                        <th>عنوان IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td>
                                <small><?= $log['created_at'] ?></small>
                            </td>
                            <td>
                                <?= htmlspecialchars($log['admin_full_name'] ?? $log['admin_username'] ?? 'غير معروف') ?>
                            </td>
                            <td>
                                <?php
                                $actionColors = [
                                    'login_success' => 'bg-success',
                                    'login_failed' => 'bg-danger',
                                    'tenant_created' => 'bg-primary',
                                    'tenant_updated' => 'bg-info',
                                    'tenant_deleted' => 'bg-danger',
                                    'user_suspended' => 'bg-warning',
                                    'user_deleted' => 'bg-danger',
                                ];
                                $badgeClass = $actionColors[$log['action']] ?? 'bg-secondary';
                                ?>
                                <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($log['action']) ?></span>
                            </td>
                            <td>
                                <?php if ($log['target_name']): ?>
                                    <span class="text-primary"><?= htmlspecialchars($log['target_name']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small><?= htmlspecialchars($log['description'] ?? '-') ?></small>
                            </td>
                            <td>
                                <small class="text-muted"><?= htmlspecialchars($log['ip_address'] ?? '-') ?></small>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>