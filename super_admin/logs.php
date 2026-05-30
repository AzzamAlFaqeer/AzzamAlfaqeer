<?php
$pageTitle = 'مركز السجلات';
require_once __DIR__ . '/header.php';

$limit = (int) ($_GET['limit'] ?? 50);
$actionFilter = $_GET['action'] ?? '';
$searchFilter = trim((string) ($_GET['search'] ?? ''));
$severityFilter = $_GET['severity'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

$where = [];
$params = [];

if (!empty($actionFilter)) {
    $where[] = "pl.action LIKE ?";
    $params[] = '%' . $actionFilter . '%';
}
if (!empty($searchFilter)) {
    $where[] = "(pl.description ILIKE ? OR pl.target_name ILIKE ? OR sa.username ILIKE ?)";
    $like = '%' . $searchFilter . '%';
    $params[] = $like; $params[] = $like; $params[] = $like;
}
if (!empty($severityFilter)) {
    $where[] = "pl.severity = ?";
    $params[] = $severityFilter;
}
if (!empty($dateFrom)) {
    $where[] = "pl.created_at >= ?";
    $params[] = $dateFrom . ' 00:00:00';
}
if (!empty($dateTo)) {
    $where[] = "pl.created_at <= ?";
    $params[] = $dateTo . ' 23:59:59';
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

try {
    $countStmt = $pdo->query("SELECT COUNT(*) FROM platform_logs");
    $totalLogs = (int) $countStmt->fetchColumn();
} catch (Throwable $e) { $totalLogs = 0; }

try {
    $stmt = $pdo->prepare("
        SELECT pl.*, sa.username as admin_username, sa.full_name as admin_full_name
        FROM platform_logs pl
        LEFT JOIN super_admins sa ON sa.id = pl.super_admin_id
        {$whereClause}
        ORDER BY pl.created_at DESC
        LIMIT ?
    ");
    $params[] = min($limit, 500);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
} catch (Throwable $e) {
    $logs = [];
    $_SESSION['sa_error'] = 'خطأ في تحميل السجلات: ' . $e->getMessage();
}

$actionCounts = [];
try {
    $acStmt = $pdo->query("SELECT action, COUNT(*) as count FROM platform_logs GROUP BY action ORDER BY count DESC LIMIT 15");
    $actionCounts = $acStmt->fetchAll();
} catch (Throwable $e) {}

$actionColors = [
    'login_success' => 'success', 'login_failed' => 'danger',
    'tenant_created' => 'primary', 'tenant_updated' => 'info', 'tenant_deleted' => 'danger',
    'tenant_suspended' => 'warning', 'tenant_activated' => 'success', 'tenant_export' => 'info',
    'user_suspended' => 'warning', 'user_deleted' => 'danger', 'user_activated' => 'success',
    'password_changed' => 'info', 'password_reset' => 'warning', 'force_logout' => 'danger',
    'migration_run' => 'primary', 'migration_run_all' => 'info',
    'notification_sent' => 'success',
    'login_as' => 'info', 'logout' => 'secondary',
];

function sa_log_badge(string $action): string {
    global $actionColors;
    $color = $actionColors[$action] ?? 'secondary';
    $label = str_replace('_', ' ', $action);
    return "<span class=\"sa-badge sa-badge--{$color}\">" . htmlspecialchars($label) . "</span>";
}
?>

<div class="sa-header-bar">
    <h2><i class="bi bi-journal-text"></i>مركز السجلات</h2>
    <div class="sa-header-actions">
        <select class="form-select form-select-sm" style="width:auto;" onchange="window.location='logs.php?limit='+this.value+'&action=<?= urlencode($actionFilter) ?>&search=<?= urlencode($searchFilter) ?>&severity=<?= urlencode($severityFilter) ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>'">
            <option value="25" <?= $limit == 25 ? 'selected' : '' ?>>25</option>
            <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
            <option value="100" <?= $limit == 100 ? 'selected' : '' ?>>100</option>
            <option value="200" <?= $limit == 200 ? 'selected' : '' ?>>200</option>
        </select>
        <a href="logs.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
    </div>
</div>

<div class="sa-card mb-4">
    <div class="sa-card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small">بحث</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="وصف، هدف، مسؤول..." value="<?= htmlspecialchars($searchFilter) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small">الإجراء</label>
                <select name="action" class="form-select form-select-sm">
                    <option value="">الكل</option>
                    <?php foreach ($actionCounts as $ac): ?>
                        <option value="<?= htmlspecialchars($ac['action']) ?>" <?= $actionFilter === $ac['action'] ? 'selected' : '' ?>><?= htmlspecialchars($ac['action']) ?> (<?= $ac['count'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">من تاريخ</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars($dateFrom) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small">إلى تاريخ</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars($dateTo) ?>">
            </div>
            <div class="col-md-1">
                <label class="form-label small">&nbsp;</label>
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel"></i></button>
            </div>
            <div class="col-md-2 text-muted small d-flex align-items-end" style="padding-bottom:4px;">
                عرض <?= count($logs) ?> من <?= $totalLogs ?> سجل
            </div>
        </form>
    </div>
</div>

<div class="sa-grid-4 mb-4">
    <div class="sa-stat" style="padding:12px 16px;">
        <div class="sa-stat-icon sa-stat-icon--primary" style="width:36px;height:36px;font-size:0.9rem;"><i class="bi bi-journal-text"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value" style="font-size:1rem;"><?= $totalLogs ?></div>
            <div class="sa-stat-label" style="font-size:0.75rem;">إجمالي السجلات</div>
        </div>
    </div>
    <div class="sa-stat" style="padding:12px 16px;">
        <div class="sa-stat-icon sa-stat-icon--success" style="width:36px;height:36px;font-size:0.9rem;"><i class="bi bi-check-circle"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value" style="font-size:1rem;"><?= count($logs) ?></div>
            <div class="sa-stat-label" style="font-size:0.75rem;">المعروضة</div>
        </div>
    </div>
    <div class="sa-stat" style="padding:12px 16px;">
        <div class="sa-stat-icon sa-stat-icon--warning" style="width:36px;height:36px;font-size:0.9rem;"><i class="bi bi-tag"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value" style="font-size:1rem;"><?= count($actionCounts) ?></div>
            <div class="sa-stat-label" style="font-size:0.75rem;">نوع الإجراء</div>
        </div>
    </div>
    <div class="sa-stat" style="padding:12px 16px;">
        <div class="sa-stat-icon sa-stat-icon--danger" style="width:36px;height:36px;font-size:0.9rem;"><i class="bi bi-exclamation-triangle"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value" style="font-size:1rem;">
                <?= array_sum(array_column(array_filter($actionCounts, fn($a) => in_array($a['action'], ['login_failed', 'tenant_deleted', 'user_deleted'])), 'count')) ?>
            </div>
            <div class="sa-stat-label" style="font-size:0.75rem;">عمليات حساسة</div>
        </div>
    </div>
</div>

<div class="sa-card">
    <div class="sa-card-header">
        <h5><i class="bi bi-list me-1"></i>السجلات</h5>
    </div>
    <div style="padding:0;">
        <div style="overflow-x:auto;">
            <table class="sa-table" style="min-width:900px;">
                <thead>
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
                            <td class="small text-muted"><?= date('Y-m-d H:i', strtotime($log['created_at'])) ?></td>
                            <td><?= htmlspecialchars($log['admin_full_name'] ?? $log['admin_username'] ?? 'غير معروف') ?></td>
                            <td><?= sa_log_badge($log['action']) ?></td>
                            <td class="text-primary small"><?= htmlspecialchars($log['target_name'] ?? '-') ?></td>
                            <td class="small"><?= htmlspecialchars(mb_substr($log['description'] ?? '-', 0, 80)) ?></td>
                            <td class="small text-muted" dir="ltr"><?= htmlspecialchars($log['ip_address'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$logs): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">لا توجد سجلات.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
