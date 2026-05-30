<?php
$pageTitle = 'إدارة التحديثات والترقيات';

$baseDir = str_replace('\\', '/', dirname(__DIR__));
require_once $baseDir . '/config/database.php';
require_once $baseDir . '/includes/super_admin_auth.php';
require_once $baseDir . '/includes/platform_tenants.php';
require_super_admin_login();

$superAdminId = get_super_admin_id();
$action = $_POST['action'] ?? '';
$allowedFiles = ['database.sql'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sa_require_valid_csrf();
    if ($action === 'run_migration') {
        $migrationName = trim((string) ($_POST['migration_name'] ?? ''));
        $tenantId = (int) ($_POST['tenant_id'] ?? 0);
        if ($migrationName === '') {
            $_SESSION['sa_error'] = 'يرجى إدخال اسم التحديث.';
        } elseif (!in_array($migrationName, $allowedFiles, true)) {
            $_SESSION['sa_error'] = 'ملف التحديث غير مسموح به. الملفات المسموحة: ' . implode(', ', $allowedFiles);
        } else {
            try {
                $pdo->prepare("INSERT INTO migration_tracker (tenant_id, migration_name, status, executed_by, executed_at) VALUES (?, ?, 'running', ?, CURRENT_TIMESTAMP)")->execute([$tenantId ?: 1, $migrationName, $superAdminId]);
                $sqlFile = __DIR__ . '/../config/' . $migrationName;
                if (file_exists($sqlFile)) {
                    $sql = file_get_contents($sqlFile);
                    $pdo->exec($sql);
                    $pdo->prepare("UPDATE migration_tracker SET status = 'completed' WHERE migration_name = ? AND tenant_id = ? AND status = 'running'")->execute([$migrationName, $tenantId ?: 1]);
                    $_SESSION['sa_success'] = "تم تنفيذ التحديث {$migrationName} بنجاح.";
                } else {
                    $pdo->prepare("UPDATE migration_tracker SET status = 'failed', error_message = 'ملف SQL غير موجود' WHERE migration_name = ? AND tenant_id = ? AND status = 'running'")->execute([$migrationName, $tenantId ?: 1]);
                    $_SESSION['sa_error'] = "ملف التحديث {$migrationName} غير موجود.";
                }
                log_super_admin_activity($superAdminId, 'migration_run', 'migration', $tenantId ?: 0, $migrationName, 'تنفيذ تحديث');
            } catch (Throwable $e) {
                try { $pdo->prepare("UPDATE migration_tracker SET status = 'failed', error_message = ? WHERE migration_name = ? AND tenant_id = ? AND status = 'running'")->execute([$e->getMessage(), $migrationName, $tenantId ?: 1]); } catch (Throwable $e2) {}
                $_SESSION['sa_error'] = 'فشل التحديث: ' . $e->getMessage();
            }
        }
        header('Location: migrations.php');
        exit;
    }

    if ($action === 'run_all_migrations') {
        $migrationName = trim((string) ($_POST['migration_name'] ?? ''));
        if ($migrationName === '') {
            $_SESSION['sa_error'] = 'يرجى إدخال اسم التحديث.';
        } elseif (!in_array($migrationName, $allowedFiles, true)) {
            $_SESSION['sa_error'] = 'ملف التحديث غير مسموح به. الملفات المسموحة: ' . implode(', ', $allowedFiles);
        } else {
            $tenants = get_all_platform_tenants($pdo);
            $success = 0; $failed = 0;
            foreach ($tenants as $t) {
                $tid = (int) $t['id'];
                try {
                    $pdo->prepare("INSERT INTO migration_tracker (tenant_id, migration_name, status, executed_by, executed_at) VALUES (?, ?, 'running', ?, CURRENT_TIMESTAMP)")->execute([$tid, $migrationName, $superAdminId]);
                    $sqlFile = __DIR__ . '/../config/' . $migrationName;
                    if (file_exists($sqlFile)) {
                        $sql = file_get_contents($sqlFile);
                        $pdo->exec($sql);
                        $pdo->prepare("UPDATE migration_tracker SET status = 'completed' WHERE migration_name = ? AND tenant_id = ? AND status = 'running'")->execute([$migrationName, $tid]);
                        $success++;
                    } else {
                        $pdo->prepare("UPDATE migration_tracker SET status = 'failed', error_message = 'ملف SQL غير موجود' WHERE migration_name = ? AND tenant_id = ? AND status = 'running'")->execute([$migrationName, $tid]);
                        $failed++;
                    }
                } catch (Throwable $e) {
                    try { $pdo->prepare("UPDATE migration_tracker SET status = 'failed', error_message = ? WHERE migration_name = ? AND tenant_id = ? AND status = 'running'")->execute([$e->getMessage(), $migrationName, $tid]); } catch (Throwable $e2) {}
                    $failed++;
                }
            }
            log_super_admin_activity($superAdminId, 'migration_run_all', 'migration', 0, $migrationName, "تم تنفيذ التحديث على {$success} مؤسسة بنجاح، فشل {$failed}");
            $_SESSION['sa_success'] = "تم تنفيذ التحديث على {$success} مؤسسة بنجاح، فشل {$failed}.";
        }
        header('Location: migrations.php');
        exit;
    }
}

require_once __DIR__ . '/header.php';

$migrations = [];
try {
    $stmt = $pdo->query("
        SELECT mt.*, t.name as tenant_name 
        FROM migration_tracker mt 
        LEFT JOIN platform_tenants t ON t.id = mt.tenant_id 
        ORDER BY mt.created_at DESC 
        LIMIT 100
    ");
    $migrations = $stmt->fetchAll();
} catch (Throwable $e) {}

$failedMigrations = array_filter($migrations, fn($m) => $m['status'] === 'failed');

$allTenants = get_all_platform_tenants($pdo);
?>

<div class="sa-header-bar">
    <h2><i class="bi bi-arrow-up-circle"></i>إدارة التحديثات والترقيات</h2>
    <div class="sa-header-actions">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#runMigrationModal"><i class="bi bi-play-fill me-1"></i>تشغيل تحديث</button>
    </div>
</div>

<?php if ($failedMigrations): ?>
<div class="mb-4">
    <div class="sa-alert sa-alert--danger">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <span>يوجد <?= count($failedMigrations) ?> تحديث(ات) فاشلة. يرجى مراجعة الأخطاء.</span>
    </div>
</div>
<?php endif; ?>

<div class="sa-card">
    <div class="sa-card-header">
        <h5><i class="bi bi-clock-history me-1"></i>سجل التحديثات</h5>
        <span class="text-muted small">إجمالي: <?= count($migrations) ?> تحديث</span>
    </div>
    <div style="padding:0;">
        <table class="sa-table">
            <thead>
                <tr>
                    <th>المؤسسة</th>
                    <th>اسم التحديث</th>
                    <th>الحالة</th>
                    <th>تاريخ التنفيذ</th>
                    <th>ملاحظات الخطأ</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($migrations as $m): ?>
                    <tr>
                        <td><?= htmlspecialchars($m['tenant_name'] ?? 'مؤسسة #' . $m['tenant_id']) ?></td>
                        <td class="fw-bold" dir="ltr"><?= htmlspecialchars($m['migration_name']) ?></td>
                        <td>
                            <?php $ms = $m['status']; ?>
                            <span class="sa-badge sa-badge--<?= $ms === 'completed' ? 'success' : ($ms === 'failed' ? 'danger' : ($ms === 'running' ? 'warning' : 'info')) ?>">
                                <?= $ms === 'completed' ? 'مكتمل' : ($ms === 'failed' ? 'فاشل' : ($ms === 'running' ? 'قيد التشغيل' : $ms)) ?>
                            </span>
                        </td>
                        <td class="small text-muted"><?= date('Y-m-d H:i', strtotime($m['executed_at'] ?? $m['created_at'])) ?></td>
                        <td class="text-danger small"><?= htmlspecialchars($m['error_message'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$migrations): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">لا توجد تحديثات سابقة.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="runMigrationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">تشغيل تحديث (Migration)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <?= sa_csrf_input() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">اسم ملف التحديث (في مجلد config/)</label>
                        <input type="text" name="migration_name" class="form-control" dir="ltr" placeholder="database.sql" required>
                        <small class="text-muted">الملف المعتمد حاليًا: database.sql</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">تشغيل على</label>
                        <select name="mode" class="form-select" onchange="document.getElementById('tenantSelect').style.display=this.value==='single'?'block':'none';">
                            <option value="all">جميع المؤسسات</option>
                            <option value="single">مؤسسة محددة</option>
                        </select>
                    </div>
                    <div class="mb-3" id="tenantSelect" style="display:none;">
                        <label class="form-label">اختر المؤسسة</label>
                        <select name="tenant_id" class="form-select">
                            <?php foreach ($allTenants as $t): ?>
                                <option value="<?= (int) $t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" name="action" value="run_all_migrations" class="btn btn-primary" onclick="return confirm('تشغيل التحديث على جميع المؤسسات؟');">تشغيل على الجميع</button>
                    <button type="submit" name="action" value="run_migration" class="btn btn-warning text-dark">تشغيل على محددة</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
