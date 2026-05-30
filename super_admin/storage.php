<?php
$pageTitle = 'إدارة الملفات والتخزين';

$baseDir = str_replace('\\', '/', dirname(__DIR__));
require_once $baseDir . '/config/database.php';
require_once $baseDir . '/includes/super_admin_auth.php';
require_once $baseDir . '/includes/platform_tenants.php';
require_super_admin_login();

$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'cleanup_temp') {
    sa_require_valid_csrf();
    $tempDir = __DIR__ . '/../storage/temp';
    $count = 0; $size = 0;
    if (is_dir($tempDir)) {
        foreach (glob($tempDir . '/*') as $file) {
            if (is_file($file)) {
                $size += filesize($file);
                unlink($file);
                $count++;
            }
        }
    }
    $uploadTemp = __DIR__ . '/../uploads/tmp';
    if (is_dir($uploadTemp)) {
        foreach (glob($uploadTemp . '/*') as $file) {
            if (is_file($file) && time() - filemtime($file) > 86400) {
                $size += filesize($file);
                unlink($file);
                $count++;
            }
        }
    }
    log_super_admin_activity(get_super_admin_id(), 'cleanup_temp', 'storage', 0, '', "تنظيف {$count} ملف مؤقت بحجم " . number_format($size / 1024, 1) . ' KB');
    $_SESSION['sa_success'] = "تم حذف {$count} ملف مؤقت بحجم " . number_format($size / 1024, 1) . ' KB.';
    header('Location: storage.php');
    exit;
}

require_once __DIR__ . '/header.php';

$storageData = [];
try {
    $stmt = $pdo->query("
        SELECT t.id, t.name, t.max_storage_mb, t.data_size_bytes,
               (SELECT COUNT(*) FROM invoices WHERE tenant_id = t.id) as file_count
        FROM platform_tenants t
        ORDER BY t.data_size_bytes DESC
    ");
    $storageData = $stmt->fetchAll();
} catch (Throwable $e) {}

$totalUsage = array_sum(array_column($storageData, 'data_size_bytes'));

$backupsStmt = $pdo->query("SELECT COUNT(*) FROM system_backups")->fetchColumn();
$backupsSize = $pdo->query("SELECT COALESCE(SUM(file_size), 0) FROM system_backups")->fetchColumn();

$allTenants = $storageData;
$largestTenants = array_slice($storageData, 0, 5);
$maxStorage = max(array_column($storageData, 'data_size_bytes')) ?: 1;
?>

<div class="sa-header-bar">
    <h2><i class="bi bi-hdd-stack"></i>إدارة الملفات والتخزين</h2>
    <div class="sa-header-actions">
        <form method="POST" class="d-inline">
            <?= sa_csrf_input() ?><input type="hidden" name="action" value="cleanup_temp">
            <button type="submit" class="btn btn-warning text-dark" onclick="return confirm('تنظيف الملفات المؤقتة؟');"><i class="bi bi-trash me-1"></i>تنظيف الملفات المؤقتة</button>
        </form>
    </div>
</div>

<div class="sa-grid-4 mb-4">
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--primary"><i class="bi bi-hdd-stack"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= $totalUsage > 0 ? number_format($totalUsage / 1048576, 2) : '0' ?> MB</div>
            <div class="sa-stat-label">إجمالي استخدام قاعدة البيانات</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--info"><i class="bi bi-database"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= count($storageData) ?></div>
            <div class="sa-stat-label">عدد المؤسسات</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--warning"><i class="bi bi-archive"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= (int) ($backupsStmt ?? 0) ?></div>
            <div class="sa-stat-label">عدد النسخ الاحتياطية</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--success"><i class="bi bi-file-zip"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= ($backupsSize ?? 0) > 0 ? number_format((int) ($backupsSize ?? 0) / 1048576, 1) : '0' ?> MB</div>
            <div class="sa-stat-label">حجم النسخ الاحتياطية</div>
        </div>
    </div>
</div>

<div class="sa-card mb-4">
    <div class="sa-card-header">
        <h5><i class="bi bi-bar-chart me-1"></i>استخدام التخزين حسب المؤسسة</h5>
    </div>
    <div style="padding:16px;">
        <?php if ($largestTenants): ?>
            <div style="display:flex;flex-direction:column;gap:10px;">
                <?php foreach ($largestTenants as $lt):
                    $usage = (int) ($lt['data_size_bytes'] ?? 0);
                    $maxMb = (int) ($lt['max_storage_mb'] ?? 1024);
                    $usedMb = $usage > 0 ? round($usage / 1048576, 2) : 0;
                    $pct = $maxMb > 0 ? min(round(($usedMb / $maxMb) * 100), 100) : 0;
                    $barColor = $pct > 90 ? 'var(--sa-danger)' : ($pct > 70 ? 'var(--sa-warning)' : 'var(--sa-success)');
                ?>
                    <div>
                        <div style="display:flex;justify-content:space-between;font-size:0.85rem;margin-bottom:4px;">
                            <span><?= htmlspecialchars($lt['name']) ?></span>
                            <span><?= $usedMb ?> MB / <?= $maxMb ?> MB (<?= $pct ?>%)</span>
                        </div>
                        <div class="sa-progress">
                            <div class="sa-progress-bar" style="width:<?= max($pct, 2) ?>%;background:<?= $barColor ?>;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="sa-empty"><i class="bi bi-hdd-stack"></i><div>لا توجد بيانات تخزين.</div></div>
        <?php endif; ?>
    </div>
</div>

<div class="sa-card">
    <div class="sa-card-header">
        <h5><i class="bi bi-table me-1"></i>تفاصيل التخزين</h5>
    </div>
    <div style="padding:0;">
        <table class="sa-table">
            <thead>
                <tr>
                    <th>المؤسسة</th>
                    <th>حجم البيانات</th>
                    <th>الحد الأقصى</th>
                    <th>نسبة الاستخدام</th>
                    <th>عدد الملفات</th>
                    <th>حالة التخزين</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allTenants as $t):
                    $usage = (int) ($t['data_size_bytes'] ?? 0);
                    $maxMb = (int) ($t['max_storage_mb'] ?? 1024);
                    $usedMb = $usage > 0 ? round($usage / 1048576, 2) : 0;
                    $pct = $maxMb > 0 ? min(round(($usedMb / $maxMb) * 100), 100) : 0;
                    $status = $pct > 90 ? 'danger' : ($pct > 70 ? 'warning' : 'success');
                    $statusText = $pct > 90 ? 'حرج' : ($pct > 70 ? 'تحذير' : 'جيد');
                ?>
                    <tr>
                        <td class="fw-bold"><?= htmlspecialchars($t['name']) ?></td>
                        <td><?= $usedMb ?> MB</td>
                        <td><?= $maxMb ?> MB</td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <div class="sa-progress" style="flex:1;max-width:120px;">
                                    <div class="sa-progress-bar" style="width:<?= max($pct, 2) ?>%;background:<?= $status === 'danger' ? 'var(--sa-danger)' : ($status === 'warning' ? 'var(--sa-warning)' : 'var(--sa-success)') ?>;"></div>
                                </div>
                                <span><?= $pct ?>%</span>
                            </div>
                        </td>
                        <td><?= (int) ($t['file_count'] ?? 0) ?></td>
                        <td><span class="sa-badge sa-badge--<?= $status ?>"><?= $statusText ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$allTenants): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">لا توجد مؤسسات.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
