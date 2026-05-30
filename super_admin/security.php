<?php
$pageTitle = 'المراقبة الأمنية';

$baseDir = str_replace('\\', '/', dirname(__DIR__));
require_once $baseDir . '/config/database.php';
require_once $baseDir . '/includes/super_admin_auth.php';
require_once $baseDir . '/includes/platform_tenants.php';
require_super_admin_login();

$superAdminId = get_super_admin_id();
$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'resolve' && isset($_POST['event_id'])) {
    sa_require_valid_csrf();
    $eid = (int) $_POST['event_id'];
    $pdo->prepare("UPDATE security_events SET is_resolved = 1, resolved_by = ?, resolved_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$superAdminId, $eid]);
    $_SESSION['sa_success'] = 'تم تأكيد حل المشكلة.';
    header('Location: security.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'clear_all') {
    sa_require_valid_csrf();
    $pdo->prepare("UPDATE security_events SET is_resolved = 1, resolved_by = ?, resolved_at = CURRENT_TIMESTAMP WHERE is_resolved = 0")->execute([$superAdminId]);
    $_SESSION['sa_success'] = 'تم تأكيد حل جميع المشكلات.';
    header('Location: security.php');
    exit;
}

require_once __DIR__ . '/header.php';

$failedLogins = [];
try {
    $stmt = $pdo->query("
        SELECT COUNT(*) as attempts, ip_address, MAX(created_at) as last_attempt,
               STRING_AGG(DISTINCT COALESCE(username, '-'), ', ') as usernames
        FROM platform_logs
        WHERE action = 'login_failed'
        GROUP BY ip_address
        ORDER BY attempts DESC
        LIMIT 20
    ");
    $failedLogins = $stmt->fetchAll();
} catch (Throwable $e) {}

$securityEvents = [];
try {
    $eventsStmt = $pdo->query("
        SELECT se.*, sa.username as resolver_name
        FROM security_events se
        LEFT JOIN super_admins sa ON sa.id = se.resolved_by
        ORDER BY se.created_at DESC
        LIMIT 50
    ");
    $securityEvents = $eventsStmt->fetchAll();
} catch (Throwable $e) {}

$activeSessions = [];
try {
    $sessStmt = $pdo->query("
        SELECT ss.*, t.name as tenant_name
        FROM super_admin_sessions ss
        LEFT JOIN platform_tenants t ON t.id = ss.tenant_id
        WHERE ss.is_forced_logout = 0 AND ss.last_activity_at > CURRENT_TIMESTAMP - INTERVAL '24 hours'
        ORDER BY ss.last_activity_at DESC
        LIMIT 50
    ");
    $activeSessions = $sessStmt->fetchAll();
} catch (Throwable $e) {}

$openEventCount = count(array_filter($securityEvents, fn($e) => !(int) ($e['is_resolved'] ?? 0)));
?>

<div class="sa-header-bar">
    <h2><i class="bi bi-shield-lock"></i>المراقبة الأمنية</h2>
    <div class="sa-header-actions">
        <form method="POST" class="d-inline">
            <?= sa_csrf_input() ?><input type="hidden" name="action" value="clear_all">
            <button type="submit" class="btn btn-sm btn-outline-success" onclick="return confirm('تأكيد حل جميع المشكلات الأمنية؟');"><i class="bi bi-check-all me-1"></i>تأكيد حل الكل</button>
        </form>
    </div>
</div>

<div class="sa-grid-4 mb-4">
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--danger"><i class="bi bi-shield-exclamation"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= $openEventCount ?></div>
            <div class="sa-stat-label">مشكلات أمنية مفتوحة</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--warning"><i class="bi bi-x-circle"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= count($failedLogins) ?></div>
            <div class="sa-stat-label">عنوان IP بمحاولات فاشلة</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--info"><i class="bi bi-people"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= count($activeSessions) ?></div>
            <div class="sa-stat-label">جلسات نشطة (24 ساعة)</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--primary"><i class="bi bi-shield-check"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= count($securityEvents) - $openEventCount ?></div>
            <div class="sa-stat-label">تم الحل</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="sa-card mb-4">
            <div class="sa-card-header">
                <h5><i class="bi bi-x-circle me-1"></i>محاولات تسجيل الدخول الفاشلة</h5>
            </div>
            <div style="padding:0;">
                <table class="sa-table">
                    <thead><tr><th>عنوان IP</th><th>المحاولات</th><th>آخر محاولة</th><th>أسماء المستخدمين</th></tr></thead>
                    <tbody>
                        <?php foreach ($failedLogins as $fl): ?>
                            <tr>
                                <td class="text-danger fw-bold" dir="ltr"><?= htmlspecialchars($fl['ip_address'] ?? '-') ?></td>
                                <td><span class="sa-badge sa-badge--danger"><?= (int) $fl['attempts'] ?></span></td>
                                <td class="small text-muted"><?= date('Y-m-d H:i', strtotime($fl['last_attempt'])) ?></td>
                                <td class="small"><?= htmlspecialchars($fl['usernames'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$failedLogins): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">لا توجد محاولات فاشلة.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="sa-card mb-4">
            <div class="sa-card-header">
                <h5><i class="bi bi-people me-1"></i>الجلسات النشطة</h5>
            </div>
            <div style="padding:0;">
                <table class="sa-table">
                    <thead><tr><th>المستخدم</th><th>المؤسسة</th><th>IP</th><th>آخر نشاط</th></tr></thead>
                    <tbody>
                        <?php foreach ($activeSessions as $s): ?>
                            <tr>
                                <td class="fw-bold"><?= htmlspecialchars($s['username'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($s['tenant_name'] ?? '-') ?></td>
                                <td class="small text-muted" dir="ltr"><?= htmlspecialchars($s['ip_address'] ?? '-') ?></td>
                                <td class="small text-muted"><?= date('Y-m-d H:i', strtotime($s['last_activity_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$activeSessions): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">لا توجد جلسات نشطة.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="sa-card">
    <div class="sa-card-header">
        <h5><i class="bi bi-shield-exclamation me-1"></i>الأحداث الأمنية</h5>
        <span class="text-muted small"><?= count($securityEvents) ?> حدث</span>
    </div>
    <div style="padding:0;">
        <table class="sa-table">
            <thead>
                <tr>
                    <th>النوع</th>
                    <th>الوصف</th>
                    <th>عنوان IP</th>
                    <th>التاريخ</th>
                    <th>الحالة</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($securityEvents as $ev): ?>
                    <tr>
                        <td><span class="sa-badge sa-badge--<?= $ev['severity'] === 'error' ? 'danger' : ($ev['severity'] === 'warning' ? 'warning' : 'info') ?>"><?= htmlspecialchars($ev['event_type']) ?></span></td>
                        <td class="small"><?= htmlspecialchars(mb_substr($ev['description'] ?? '-', 0, 60)) ?></td>
                        <td class="small text-muted" dir="ltr"><?= htmlspecialchars($ev['ip_address'] ?? '-') ?></td>
                        <td class="small text-muted"><?= date('Y-m-d H:i', strtotime($ev['created_at'])) ?></td>
                        <td>
                            <?php if ((int) ($ev['is_resolved'] ?? 0)): ?>
                                <span class="sa-badge sa-badge--success">تم الحل</span>
                            <?php else: ?>
                                <span class="sa-badge sa-badge--danger">مفتوح</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!(int) ($ev['is_resolved'] ?? 0)): ?>
                                <form method="POST" class="d-inline">
                                    <?= sa_csrf_input() ?><input type="hidden" name="action" value="resolve">
                                    <input type="hidden" name="event_id" value="<?= (int) $ev['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-success" title="تأكيد الحل"><i class="bi bi-check-lg"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$securityEvents): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">لا توجد أحداث أمنية.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
