<?php
$pageTitle = 'إدارة المستخدمين';
require_once __DIR__ . '/header.php';

$superAdminId = get_super_admin_id();
$action = $_GET['action'] ?? '';
$userId = (int) ($_GET['user_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    $targetUserId = (int) ($_POST['user_id'] ?? 0);

    if ($postAction === 'suspend' && $targetUserId > 0) {
        suspend_platform_user($pdo, $targetUserId, $superAdminId);
        $_SESSION['sa_success'] = 'تم تعليق المستخدم بنجاح.';
        header('Location: users.php');
        exit;
    }

    if ($postAction === 'delete' && $targetUserId > 0) {
        delete_platform_user($pdo, $targetUserId, $superAdminId);
        $_SESSION['sa_success'] = 'تم حذف المستخدم بنجاح.';
        header('Location: users.php');
        exit;
    }
}

$filterTenant = $_GET['tenant'] ?? null;
$filterTenantId = $filterTenant ? (int) $filterTenant : null;

$users = get_all_platform_users($pdo, $filterTenantId);
$tenants = get_all_platform_tenants($pdo);

$userDetails = null;
if ($action === 'view' && $userId > 0) {
    $stmt = $pdo->prepare("
        SELECT u.*, t.name as tenant_name
        FROM users u
        LEFT JOIN tenants t ON t.id = u.tenant_id
        WHERE u.id = ?
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $userDetails = $stmt->fetch();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0"><i class="bi bi-people me-2"></i>إدارة المستخدمين</h2>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white">
        <div class="row align-items-center">
            <div class="col-md-4">
                <select class="form-select" onchange="if(this.value) window.location='users.php?tenant=' + this.value">
                    <option value="">جميع المؤسسات</option>
                    <?php foreach ($tenants as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $filterTenantId == $t['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($t['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-8 text-muted small">
                إجمالي: <?= count($users) ?> مستخدم
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>اسم المستخدم</th>
                        <th>الاسم الكامل</th>
                        <th>الدور</th>
                        <th>المؤسسة</th>
                        <th>الحالة</th>
                        <th>تاريخ التسجيل</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['username']) ?></td>
                            <td><?= htmlspecialchars($user['full_name'] ?? '-') ?></td>
                            <td>
                                <?php
                                $roleLabels = [
                                    'admin' => 'مدير',
                                    'super_admin' => 'سوبر أدمن',
                                    'accountant' => 'محاسب',
                                    'employee' => 'موظف'
                                ];
                                ?>
                                <span class="badge bg-secondary"><?= $roleLabels[$user['role']] ?? $user['role'] ?></span>
                            </td>
                            <td><?= htmlspecialchars($user['tenant_name'] ?? '-') ?></td>
                            <td>
                                <span class="badge <?= $user['is_active'] ? 'bg-success' : 'bg-danger' ?>">
                                    <?= $user['is_active'] ? 'نشط' : 'معلق' ?>
                                </span>
                            </td>
                            <td><?= $user['created_at'] ?></td>
                            <td>
                                <?php if ($user['role'] !== 'super_admin'): ?>
                                    <?php if ($user['is_active']): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="suspend">
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-warning" onclick="return confirm('تعليق هذا المستخدم؟')">
                                                <i class="bi bi-pause-fill"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('حذف هذا المستخدم؟')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">محمي</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>