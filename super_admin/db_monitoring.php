<?php
$pageTitle = 'مراقبة قواعد البيانات';

$baseDir = str_replace('\\', '/', dirname(__DIR__));
require_once $baseDir . '/config/database.php';
require_once $baseDir . '/includes/super_admin_auth.php';
require_once $baseDir . '/includes/platform_tenants.php';
require_super_admin_login();

$action = $_POST['action'] ?? ($_GET['action'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sa_require_valid_csrf();
    if ($action === 'take_snapshot') {
        $tenants = get_all_platform_tenants($pdo);
        $count = 0;
        foreach ($tenants as $t) {
            $tid = (int) $t['id'];
            try {
                $tableStmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = current_schema() AND table_type = 'BASE TABLE'");
                $tableStmt->execute();
                $tableCount = (int) $tableStmt->fetchColumn();

                $recordStmt = $pdo->prepare("SELECT SUM(n_live_tup) FROM pg_stat_user_tables");
                $recordStmt->execute();
                $recordCount = (int) ($recordStmt->fetchColumn() ?: 0);

                $sizeStmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = current_schema()");
                $sizeStmt->execute();
                $allTables = $sizeStmt->fetchColumn();

                $pdo->prepare("INSERT INTO schema_snapshots (tenant_id, schema_name, table_count, record_count, size_bytes, snapshot_date) VALUES (?, ?, ?, ?, 0, CURRENT_DATE)")->execute([$tid, 'public', $tableCount, $recordCount]);
                $count++;
            } catch (Throwable $e) {}
        }
        $_SESSION['sa_success'] = "تم أخذ لقطة لـ {$count} قاعدة بيانات.";
        header('Location: db_monitoring.php');
        exit;
    }

    if ($action === 'vacuum') {
        $tid = (int) ($_POST['tenant_id'] ?? 0);
        try {
            $pdo->exec("VACUUM ANALYZE");
            $_SESSION['sa_success'] = 'تم تنفيذ Vacuum Analyze بنجاح.';
        } catch (Throwable $e) {
            $_SESSION['sa_error'] = 'فشل Vacuum: ' . $e->getMessage();
        }
        header('Location: db_monitoring.php');
        exit;
    }
}

require_once __DIR__ . '/header.php';

$snapshots = [];
try {
    $stmt = $pdo->query("
        SELECT s.*, t.name as tenant_name
        FROM schema_snapshots s
        LEFT JOIN platform_tenants t ON t.id = s.tenant_id
        ORDER BY s.snapshot_date DESC, s.size_bytes DESC
        LIMIT 50
    ");
    $snapshots = $stmt->fetchAll();
} catch (Throwable $e) {}

$latestByTenant = [];
foreach ($snapshots as $s) {
    $tid = (int) $s['tenant_id'];
    if (!isset($latestByTenant[$tid]) || $s['snapshot_date'] > $latestByTenant[$tid]['snapshot_date']) {
        $latestByTenant[$tid] = $s;
    }
}

$totalSize = 0;
foreach ($latestByTenant as $l) { $totalSize += (int) ($l['size_bytes'] ?? 0); }

$allTenants = get_all_platform_tenants($pdo);
?>

<div class="sa-header-bar">
    <h2><i class="bi bi-database"></i>مراقبة قواعد البيانات</h2>
    <div class="sa-header-actions">
        <form method="POST" class="d-inline">
            <?= sa_csrf_input() ?><input type="hidden" name="action" value="take_snapshot">
            <button type="submit" class="btn btn-primary"><i class="bi bi-camera me-1"></i>أخذ لقطة</button>
        </form>
    </div>
</div>

<div class="sa-grid-4 mb-4">
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--primary"><i class="bi bi-database"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= count($allTenants) ?></div>
            <div class="sa-stat-label">إجمالي قواعد البيانات</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--info"><i class="bi bi-hdd-stack"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= count($latestByTenant) ?></div>
            <div class="sa-stat-label">ممسوحة ضوئياً</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--warning"><i class="bi bi-table"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= array_sum(array_column($latestByTenant, 'table_count')) ?></div>
            <div class="sa-stat-label">إجمالي الجداول</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--success"><i class="bi bi-list-ul"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= number_format(array_sum(array_column($latestByTenant, 'record_count'))) ?></div>
            <div class="sa-stat-label">إجمالي السجلات</div>
        </div>
    </div>
</div>

<div class="sa-card mb-4">
    <div class="sa-card-header">
        <h5><i class="bi bi-bar-chart me-1"></i>حجم قواعد البيانات حسب المؤسسة</h5>
    </div>
    <div style="padding:16px;">
        <?php if ($latestByTenant): 
            $maxBytes = max(array_column($latestByTenant, 'size_bytes')) ?: 1;
        ?>
            <div style="display:flex;flex-direction:column;gap:10px;">
                <?php foreach ($latestByTenant as $lt): 
                    $pct = round(((int) ($lt['size_bytes'] ?? 0) / $maxBytes) * 100);
                ?>
                    <div>
                        <div style="display:flex;justify-content:space-between;font-size:0.85rem;margin-bottom:4px;">
                            <span><?= htmlspecialchars($lt['tenant_name'] ?? 'مؤسسة #' . $lt['tenant_id']) ?></span>
                            <span class="text-muted"><?= number_format((int) ($lt['size_bytes'] ?? 0)) ?> بايت</span>
                        </div>
                        <div class="sa-progress">
                            <div class="sa-progress-bar" style="width:<?= max($pct, 2) ?>%;background:linear-gradient(90deg,#6366f1,#4f46e5);"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="sa-empty"><i class="bi bi-database"></i><div>لم يتم أخذ لقطة بعد. اضغط على "أخذ لقطة".</div></div>
        <?php endif; ?>
    </div>
</div>

<div class="sa-card">
    <div class="sa-card-header">
        <h5><i class="bi bi-table me-1"></i>تفاصيل قواعد البيانات</h5>
        <div class="d-flex gap-2">
            <form method="POST" class="d-inline">
                <?= sa_csrf_input() ?><input type="hidden" name="action" value="vacuum">
                <button type="submit" class="btn btn-sm btn-outline-secondary" onclick="return confirm('تنفيذ Vacuum Analyze على جميع البيانات؟');"><i class="bi bi-droplet me-1"></i>Vacuum Analyze</button>
            </form>
        </div>
    </div>
    <div style="padding:0;">
        <table class="sa-table">
            <thead>
                <tr>
                    <th>المؤسسة</th>
                    <th>اسم Schema</th>
                    <th>الجداول</th>
                    <th>السجلات</th>
                    <th>الحجم</th>
                    <th>آخر فحص</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($latestByTenant as $lt): ?>
                    <tr>
                        <td class="fw-bold"><?= htmlspecialchars($lt['tenant_name'] ?? 'مؤسسة #' . $lt['tenant_id']) ?></td>
                        <td class="text-muted small" dir="ltr"><?= htmlspecialchars($lt['schema_name'] ?? 'public') ?></td>
                        <td><?= (int) ($lt['table_count'] ?? 0) ?></td>
                        <td><?= number_format((int) ($lt['record_count'] ?? 0)) ?></td>
                        <td><?= (int) ($lt['size_bytes'] ?? 0) > 0 ? number_format((int) ($lt['size_bytes'] ?? 0) / 1024, 1) . ' KB' : '-' ?></td>
                        <td class="small text-muted"><?= htmlspecialchars($lt['snapshot_date'] ?? '-') ?></td>
                        <td>
                            <div class="sa-action-group">
                                <form method="POST" class="d-inline">
                                    <?= sa_csrf_input() ?><input type="hidden" name="action" value="vacuum">
                                    <input type="hidden" name="tenant_id" value="<?= (int) $lt['tenant_id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Vacuum"><i class="bi bi-droplet"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php foreach ($allTenants as $t):
                    if (isset($latestByTenant[(int) $t['id']])) continue; ?>
                    <tr>
                        <td><?= htmlspecialchars($t['name']) ?></td>
                        <td class="text-muted">-</td>
                        <td>-</td>
                        <td>-</td>
                        <td>-</td>
                        <td>-</td>
                        <td>-</td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$allTenants): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">لا توجد مؤسسات.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
