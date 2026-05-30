<?php
$pageTitle = 'إعدادات السوبر أدمن';

$baseDir = str_replace('\\', '/', dirname(__DIR__));
require_once $baseDir . '/config/database.php';
require_once $baseDir . '/includes/super_admin_auth.php';
require_once $baseDir . '/includes/platform_tenants.php';
require_super_admin_login();

$superAdminId = get_super_admin_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sa_require_valid_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (!empty($fullName) && !empty($email)) {
            $stmt = $pdo->prepare("UPDATE super_admins SET full_name = ?, email = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$fullName, $email, $superAdminId]);
            $_SESSION['super_admin_full_name'] = $fullName;
            $_SESSION['sa_success'] = 'تم تحديث البيانات الشخصية بنجاح.';
        } else {
            $_SESSION['sa_error'] = 'يرجى إدخال جميع الحقول المطلوبة.';
        }
        header('Location: settings.php');
        exit;
    }

    if ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $stmt = $pdo->prepare("SELECT password_hash FROM super_admins WHERE id = ?");
        $stmt->execute([$superAdminId]);
        $admin = $stmt->fetch();

        if (!password_verify($currentPassword, $admin['password_hash'])) {
            $_SESSION['sa_error'] = 'كلمة المرور الحالية غير صحيحة.';
        } elseif (strlen($newPassword) < 6) {
            $_SESSION['sa_error'] = 'كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل.';
        } elseif ($newPassword !== $confirmPassword) {
            $_SESSION['sa_error'] = 'كلمات المرور غير متطابقة.';
        } else {
            update_super_admin_password($pdo, $superAdminId, $newPassword);
            log_super_admin_activity($superAdminId, 'password_changed', 'super_admin', $superAdminId, get_super_admin_username(), 'تم تغيير كلمة المرور');
            $_SESSION['sa_success'] = 'تم تغيير كلمة المرور بنجاح.';
        }
        header('Location: settings.php');
        exit;
    }
}

require_once __DIR__ . '/header.php';

$admin = get_super_admin_by_id($pdo, $superAdminId);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0"><i class="bi bi-gear me-2"></i>إعدادات الحساب</h2>
</div>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0">البيانات الشخصية</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <?= sa_csrf_input() ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="mb-3">
                        <label class="form-label">اسم المستخدم</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($admin['username']) ?>" disabled>
                        <div class="form-text">لا يمكن تغيير اسم المستخدم</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الاسم الكامل</label>
                        <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($admin['full_name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">البريد الإلكتروني</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($admin['email']) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary">حفظ التغييرات</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0">تغيير كلمة المرور</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <?= sa_csrf_input() ?>
                    <input type="hidden" name="action" value="change_password">
                    <div class="mb-3">
                        <label class="form-label">كلمة المرور الحالية</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">كلمة المرور الجديدة</label>
                        <input type="password" name="new_password" class="form-control" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">تأكيد كلمة المرور</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-warning">تغيير كلمة المرور</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mt-2">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0">معلومات الحساب</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>آخر تسجيل دخول:</strong> <?= htmlspecialchars($admin['last_login_at'] ?? 'لم يسجل دخول بعد') ?></p>
                        <p><strong>عنوان IP الأخير:</strong> <?= htmlspecialchars($admin['last_login_ip'] ?? '-') ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>تاريخ إنشاء الحساب:</strong> <?= htmlspecialchars($admin['created_at'] ?? '-') ?></p>
                        <p><strong>آخر تغيير لكلمة المرور:</strong> <?= htmlspecialchars($admin['password_changed_at'] ?? 'لم تُغير بعد') ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>