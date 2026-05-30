<?php
$pageTitle = 'إدارة المستخدمين';

$baseDir = str_replace('\\', '/', dirname(__DIR__));
require_once $baseDir . '/config/database.php';
require_once $baseDir . '/includes/super_admin_auth.php';
require_once $baseDir . '/includes/platform_tenants.php';
require_super_admin_login();

$superAdminId = get_super_admin_id();
$postAction = $_POST['action'] ?? '';
$targetUserId = (int) ($_POST['user_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sa_require_valid_csrf();
    if ($postAction === 'suspend' && $targetUserId > 0) {
        suspend_platform_user($pdo, $targetUserId, $superAdminId);
        $_SESSION['sa_success'] = 'تم تعليق المستخدم بنجاح.';
        header('Location: users.php');
        exit;
    }
    if ($postAction === 'activate_user' && $targetUserId > 0) {
        $stmt = $pdo->prepare("UPDATE users SET is_active = 1 WHERE id = ?");
        $stmt->execute([$targetUserId]);
        log_super_admin_activity($superAdminId, 'user_activated', 'user', $targetUserId, '', 'تم تفعيل المستخدم');
        $_SESSION['sa_success'] = 'تم تفعيل المستخدم بنجاح.';
        header('Location: users.php');
        exit;
    }
    if ($postAction === 'delete' && $targetUserId > 0) {
        delete_platform_user($pdo, $targetUserId, $superAdminId);
        $_SESSION['sa_success'] = 'تم حذف المستخدم بنجاح.';
        header('Location: users.php');
        exit;
    }
    if ($postAction === 'reset_password' && $targetUserId > 0) {
        $newPass = $_POST['new_password'] ?? '';
        if (strlen($newPass) >= 6) {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hash, $targetUserId]);
            log_super_admin_activity($superAdminId, 'password_reset', 'user', $targetUserId, '', 'تم إعادة تعيين كلمة المرور');
            $_SESSION['sa_success'] = 'تم إعادة تعيين كلمة المرور بنجاح.';
        } else {
            $_SESSION['sa_error'] = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل.';
        }
        header('Location: users.php');
        exit;
    }
    if ($postAction === 'force_logout' && $targetUserId > 0) {
        $stmt = $pdo->prepare("UPDATE super_admin_sessions SET is_forced_logout = 1, forced_logout_at = CURRENT_TIMESTAMP, forced_by = ? WHERE user_id = ? AND is_forced_logout = 0");
        $stmt->execute([$superAdminId, $targetUserId]);
        log_super_admin_activity($superAdminId, 'force_logout', 'user', $targetUserId, '', 'تم فرض تسجيل خروج');
        $_SESSION['sa_success'] = 'تم فرض تسجيل الخروج على المستخدم.';
        header('Location: users.php');
        exit;
    }
}

require_once __DIR__ . '/header.php';

$search = trim((string) ($_GET['search'] ?? ''));
$filterTenant = $_GET['tenant'] ?? null;
$filterTenantId = $filterTenant ? (int) $filterTenant : null;

if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt = $pdo->prepare("SELECT u.*, t.name as tenant_name FROM users u LEFT JOIN tenants t ON t.id = u.tenant_id WHERE u.username ILIKE ? OR u.full_name ILIKE ? OR u.email ILIKE ? ORDER BY u.tenant_id, u.created_at DESC");
    $stmt->execute([$like, $like, $like]);
    $users = $stmt->fetchAll();
} elseif ($filterTenantId) {
    $users = get_all_platform_users($pdo, $filterTenantId);
} else {
    $users = get_all_platform_users($pdo);
}

$tenants = get_all_platform_tenants($pdo);

$roleLabels = ['admin' => 'مدير', 'super_admin' => 'سوبر أدمن', 'accountant' => 'محاسب', 'employee' => 'موظف'];
?>

<div class="sa-header-bar">
    <h2><i class="bi bi-people"></i>إدارة المستخدمين</h2>
    <div class="sa-header-actions">
        <div class="sa-search-box" style="width:250px;">
            <i class="bi bi-search"></i>
            <input type="text" placeholder="بحث عن مستخدم..." value="<?= htmlspecialchars($search) ?>" onkeydown="if(event.key==='Enter')window.location='users.php?search='+encodeURIComponent(this.value)">
        </div>
    </div>
</div>

<div class="sa-card">
    <div class="sa-card-header">
        <div class="d-flex flex-wrap align-items-center gap-3 w-100">
            <select class="form-select form-select-sm" style="width:auto;" onchange="if(this.value)window.location='users.php?tenant='+this.value;else window.location='users.php';">
                <option value="">جميع المؤسسات</option>
                <?php foreach ($tenants as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= $filterTenantId == $t['id'] ? 'selected' : '' ?>><?= htmlspecialchars($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="text-muted small">إجمالي: <?= count($users) ?> مستخدم</span>
        </div>
    </div>
    <div style="padding:0;">
        <table class="sa-table">
            <thead>
                <tr>
                    <th>اسم المستخدم</th>
                    <th>الاسم الكامل</th>
                    <th>الدور</th>
                    <th>المؤسسة</th>
                    <th>البريد</th>
                    <th>الحالة</th>
                    <th>تاريخ التسجيل</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td class="fw-bold"><?= htmlspecialchars($user['username']) ?></td>
                        <td><?= htmlspecialchars($user['full_name'] ?? '-') ?></td>
                        <td><span class="sa-badge sa-badge--info"><?= htmlspecialchars($roleLabels[$user['role']] ?? $user['role']) ?></span></td>
                        <td><?= htmlspecialchars($user['tenant_name'] ?? '-') ?></td>
                        <td class="small text-muted"><?= htmlspecialchars($user['email'] ?? '-') ?></td>
                        <td>
                            <span class="sa-badge sa-badge--<?= (int) ($user['is_active'] ?? 0) ? 'active' : 'danger' ?>">
                                <?= (int) ($user['is_active'] ?? 0) ? 'نشط' : 'معلق' ?>
                            </span>
                        </td>
                        <td class="small text-muted"><?= date('Y-m-d', strtotime($user['created_at'])) ?></td>
                        <td>
                            <div class="sa-action-group">
                                <?php if ($user['role'] !== 'super_admin'): ?>
                                    <?php if ((int) ($user['is_active'] ?? 0)): ?>
                                        <form method="POST" class="d-inline">
                                            <?= sa_csrf_input() ?><input type="hidden" name="action" value="suspend"><input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="تعليق" onclick="return confirm('تعليق هذا المستخدم؟');"><i class="bi bi-pause-fill"></i></button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" class="d-inline">
                                            <?= sa_csrf_input() ?><input type="hidden" name="action" value="activate_user"><input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="تفعيل"><i class="bi bi-play-fill"></i></button>
                                        </form>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-outline-secondary" title="إعادة تعيين كلمة المرور" onclick="resetPassword(<?= (int) $user['id'] ?>, '<?= htmlspecialchars($user['username'], ENT_QUOTES) ?>');"><i class="bi bi-key"></i></button>
                                    <form method="POST" class="d-inline">
                                        <?= sa_csrf_input() ?><input type="hidden" name="action" value="force_logout"><input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="فرض تسجيل خروج" onclick="return confirm('فرض تسجيل خروج لهذا المستخدم؟');"><i class="bi bi-box-arrow-left"></i></button>
                                    </form>
                                    <form method="POST" class="d-inline">
                                        <?= sa_csrf_input() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف" onclick="return confirm('حذف هذا المستخدم؟');"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">محمي</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php if ($user['role'] !== 'super_admin'): ?>
                    <tr id="pwdRow<?= (int) $user['id'] ?>" style="display:none;">
                        <td colspan="8" style="padding:10px 14px;">
                            <form method="POST" class="row g-2 align-items-center">
                                <?= sa_csrf_input() ?>
                                <input type="hidden" name="action" value="reset_password">
                                <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                <div class="col-auto"><strong>إعادة تعيين كلمة المرور لـ <?= htmlspecialchars($user['username']) ?>:</strong></div>
                                <div class="col-auto"><input type="password" name="new_password" class="form-control form-control-sm" required minlength="6" placeholder="كلمة المرور الجديدة" style="width:200px;"></div>
                                <div class="col-auto"><button type="submit" class="btn btn-sm btn-primary">حفظ</button></div>
                                <div class="col-auto"><button type="button" class="btn btn-sm btn-secondary" onclick="document.getElementById('pwdRow<?= (int) $user['id'] ?>').style.display='none';">إلغاء</button></div>
                            </form>
                        </td>
                    </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php if (!$users): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">لا يوجد مستخدمون.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function resetPassword(userId, username) {
    var row = document.getElementById('pwdRow' + userId);
    if (row) row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
}
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
