<?php
$pageTitle = 'الإشعارات والإعلانات';

$baseDir = str_replace('\\', '/', dirname(__DIR__));
require_once $baseDir . '/config/database.php';
require_once $baseDir . '/includes/super_admin_auth.php';
require_once $baseDir . '/includes/platform_tenants.php';
require_super_admin_login();

$superAdminId = get_super_admin_id();
$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sa_require_valid_csrf();
    if ($action === 'send_notification') {
        $type = app_normalize_utf8((string) ($_POST['type'] ?? 'info'));
        $title = app_normalize_utf8(trim((string) ($_POST['title'] ?? '')));
        $message = app_normalize_utf8(trim((string) ($_POST['message'] ?? '')));
        $notifType = app_normalize_utf8((string) ($_POST['notification_type'] ?? 'general'));
        $actionUrl = app_normalize_utf8(trim((string) ($_POST['action_url'] ?? '')));
        $targetTenant = (int) ($_POST['target_tenant'] ?? 0);

        if ($title === '' || $message === '') {
            $_SESSION['sa_error'] = 'يرجى إدخال عنوان ورسالة الإشعار.';
        } else {
            try {
                if ($targetTenant > 0) {
                    $pdo->prepare("INSERT INTO platform_notifications (tenant_id, type, title, message, notification_type, action_url, created_by, sent_at) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)")->execute([$targetTenant, $type, $title, $message, $notifType, $actionUrl, $superAdminId]);
                } else {
                    $tenants = get_all_platform_tenants($pdo);
                    foreach ($tenants as $t) {
                        $pdo->prepare("INSERT INTO platform_notifications (tenant_id, type, title, message, notification_type, action_url, created_by, sent_at) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)")->execute([(int) $t['id'], $type, $title, $message, $notifType, $actionUrl, $superAdminId]);
                    }
                }
                log_super_admin_activity($superAdminId, 'notification_sent', 'notification', 0, $title, 'إرسال إشعار: ' . $title);
                $_SESSION['sa_success'] = 'تم إرسال الإشعار بنجاح.' . ($targetTenant > 0 ? '' : ' (لجميع المؤسسات)');
            } catch (Throwable $e) {
                $_SESSION['sa_error'] = 'فشل إرسال الإشعار: ' . $e->getMessage();
            }
        }
        header('Location: notifications.php');
        exit;
    }

    if ($action === 'delete') {
        $nid = (int) ($_POST['notification_id'] ?? 0);
        if ($nid > 0) {
            $pdo->prepare("DELETE FROM platform_notifications WHERE id = ?")->execute([$nid]);
            $_SESSION['sa_success'] = 'تم حذف الإشعار.';
        }
        header('Location: notifications.php');
        exit;
    }
}

require_once __DIR__ . '/header.php';

$notifications = [];
try {
    $notifStmt = $pdo->query("
        SELECT pn.*, sa.username as creator_name, t.name as tenant_name
        FROM platform_notifications pn
        LEFT JOIN super_admins sa ON sa.id = pn.created_by
        LEFT JOIN platform_tenants t ON t.id = pn.tenant_id
        ORDER BY pn.created_at DESC
        LIMIT 50
    ");
    $notifications = $notifStmt->fetchAll();
} catch (Throwable $e) {}

$notifications = app_normalize_utf8($notifications);
$allTenants = app_normalize_utf8(get_all_platform_tenants($pdo));
$notifTypes = ['info' => 'معلومات', 'warning' => 'تحذير', 'success' => 'نجاح', 'danger' => 'خطأ'];
$notifCategories = ['general' => 'عام', 'maintenance' => 'صيانة', 'update' => 'تحديث', 'alert' => 'تنبيه'];
?>

<div class="sa-header-bar">
    <h2><i class="bi bi-bell"></i>الإشعارات والإعلانات العامة</h2>
    <div class="sa-header-actions">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#sendNotifModal"><i class="bi bi-send me-1"></i>إرسال إشعار</button>
    </div>
</div>

<div class="sa-grid-3 mb-4">
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--primary"><i class="bi bi-bell"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= count($notifications) ?></div>
            <div class="sa-stat-label">إجمالي الإشعارات</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--info"><i class="bi bi-send"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= count($allTenants) ?></div>
            <div class="sa-stat-label">عدد المؤسسات المستهدفة</div>
        </div>
    </div>
    <div class="sa-stat">
        <div class="sa-stat-icon sa-stat-icon--success"><i class="bi bi-check-circle"></i></div>
        <div class="sa-stat-body">
            <div class="sa-stat-value"><?= count(array_filter($notifications, fn($n) => (int) ($n['is_read'] ?? 0))) ?></div>
            <div class="sa-stat-label">تم القراءة</div>
        </div>
    </div>
</div>

<div class="sa-card">
    <div class="sa-card-header">
        <h5><i class="bi bi-list me-1"></i>الإشعارات المرسلة</h5>
    </div>
    <div style="padding:0;">
        <table class="sa-table">
            <thead>
                <tr>
                    <th>النوع</th>
                    <th>العنوان</th>
                    <th>الرسالة</th>
                    <th>المستهدف</th>
                    <th>التصنيف</th>
                    <th>المرسل</th>
                    <th>التاريخ</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($notifications as $n):
                    $nt = $n['type'] ?? 'info';
                ?>
                    <tr>
                        <td><span class="sa-badge sa-badge--<?= $nt === 'danger' ? 'danger' : ($nt === 'warning' ? 'warning' : ($nt === 'success' ? 'success' : 'info')) ?>"><?= htmlspecialchars($notifTypes[$nt] ?? $nt, ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td class="fw-bold"><?= htmlspecialchars(mb_substr((string) ($n['title'] ?? ''), 0, 40), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="small text-muted"><?= htmlspecialchars(mb_substr((string) ($n['message'] ?? ''), 0, 60), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($n['tenant_name'] ?? 'جميع المؤسسات'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="sa-badge sa-badge--info"><?= htmlspecialchars((string) ($notifCategories[$n['notification_type'] ?? 'general'] ?? ($n['notification_type'] ?? 'general')), ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td class="small"><?= htmlspecialchars((string) ($n['creator_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="small text-muted"><?= date('Y-m-d H:i', strtotime($n['created_at'])) ?></td>
                        <td>
                            <form method="POST" class="d-inline">
                                <?= sa_csrf_input() ?><input type="hidden" name="action" value="delete">
                                <input type="hidden" name="notification_id" value="<?= (int) $n['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('حذف هذا الإشعار؟');"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$notifications): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">لا توجد إشعارات مرسلة.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="sendNotifModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="bi bi-send me-1"></i>إرسال إشعار جديد</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <?= sa_csrf_input() ?>
                <div class="modal-body">
                    <input type="hidden" name="action" value="send_notification">
                    <div class="mb-3">
                        <label class="form-label">إلى</label>
                        <select name="target_tenant" class="form-select">
                            <option value="0">جميع المؤسسات</option>
                            <?php foreach ($allTenants as $t): ?>
                                <option value="<?= (int) $t['id'] ?>"><?= htmlspecialchars((string) $t['name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">نوع الإشعار</label>
                            <select name="type" class="form-select">
                                <option value="info">معلومات</option>
                                <option value="warning">تحذير</option>
                                <option value="success">نجاح</option>
                                <option value="danger">خطأ</option>
                            </select>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">التصنيف</label>
                            <select name="notification_type" class="form-select">
                                <option value="general">عام</option>
                                <option value="maintenance">صيانة</option>
                                <option value="update">تحديث</option>
                                <option value="alert">تنبيه</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">العنوان *</label>
                        <input type="text" name="title" class="form-control" required maxlength="200">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الرسالة *</label>
                        <textarea name="message" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">رابط الإجراء (اختياري)</label>
                        <input type="url" name="action_url" class="form-control" dir="ltr" placeholder="https://...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>إرسال</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
