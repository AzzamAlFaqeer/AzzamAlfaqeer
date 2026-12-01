<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';

require_permission('users');

function ar_users(string $text): string
{
    // Decode Unicode escape sequences like \u0627\u0644\u0628\u0631\u064a\u062f
    $decoded = json_decode('"' . $text . '"', true);
    return $decoded !== null ? $decoded : $text;
}

function manageable_modules(): array
{
    return [
        'invoices' => 'الفواتير',
        'payments' => 'القبض والصرف',
        'customers' => 'العملاء',
        'services' => 'الخدمات',
        'products' => 'المنتجات',
        'purchases' => 'المشتريات',
        'suppliers' => 'الموردون',
        'inventory_issues' => 'الصرف المخزني',
        'employees' => 'الموظفون',
        'expenses' => 'المصروفات',
        'reports' => 'التقارير',
        'users' => 'المستخدمون والصلاحيات',
    ];
}

function normalize_inventory_permissions(array $permissions): array
{
    if (($permissions['products'] ?? false) !== true) {
        return $permissions;
    }

    foreach (['purchases', 'suppliers', 'inventory_issues'] as $moduleKey) {
        if (!array_key_exists($moduleKey, $permissions)) {
            $permissions[$moduleKey] = true;
        }
    }

    return $permissions;
}

function assignable_roles(): array
{
    $roles = [
        'admin' => 'مدير',
        'accountant' => 'محاسب',
        'employee' => 'موظف',
    ];

    if (is_super_admin()) {
        $roles = ['super_admin' => 'مدير المنصة'] + $roles;
    }
    return $roles;
}

function users_success_redirect(string $message): void
{
    $_SESSION['success_message'] = $message;
    header('Location: index.php');
    exit;
}

function fetch_scoped_user(PDO $pdo, int $userId, bool $usersHasTenant, int $tenantId): ?array
{
    $sql = 'SELECT id, username, full_name, role, is_active FROM users WHERE id = ?';
    $params = [$userId];

    if ($usersHasTenant) {
        $sql .= ' AND tenant_id = ?';
        $params[] = $tenantId;
    }

    $sql .= ' LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $user = $stmt->fetch();
    return $user ?: null;
}

function fetch_user_permission_state(PDO $pdo, int $userId, bool $permissionsHasTenant, int $tenantId): array
{
    if (!auth_table_exists($pdo, 'user_permissions')) {
        return [];
    }

    $sql = 'SELECT module_key FROM user_permissions WHERE user_id = ? AND is_allowed = 1';
    $params = [$userId];
    if ($permissionsHasTenant) {
        $sql .= ' AND tenant_id = ?';
        $params[] = $tenantId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $allowedModules = [];
    foreach ($stmt->fetchAll() as $row) {
        $allowedModules[] = $row['module_key'];
    }

    return $allowedModules;
}

$page_title = 'المستخدمون والصلاحيات';
$error_message = '';
$moduleLabels = manageable_modules();
$roleOptions = assignable_roles();
$users = [];
$employees = [];
$permissionsMap = [];
$permissionAudit = [];
$accountAudit = [];
$tenantId = current_tenant_id();
$employeeHasTenant = auth_table_exists($pdo, 'employees') && tenant_column_exists($pdo, 'employees', 'tenant_id');
$canManageSuperAdminUsers = is_super_admin();
$usersHasTenant = auth_table_exists($pdo, 'users') && tenant_column_exists($pdo, 'users', 'tenant_id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create_user') {
            $username = clean_input($_POST['username'] ?? '');
            $fullName = clean_input($_POST['full_name'] ?? '');
            $email = clean_input($_POST['email'] ?? '');
            $employeeId = !empty($_POST['employee_id']) ? (int) $_POST['employee_id'] : null;
            $role = $_POST['role'] ?? 'employee';
            $password = $_POST['password'] ?? '';
            $isActive = isset($_POST['is_active']) ? 1 : 0;

            if ($username === '' || $fullName === '' || $password === '') {
                throw new RuntimeException('يجب إدخال اسم المستخدم والاسم الكامل وكلمة المرور.');
            }

            if (!array_key_exists($role, $roleOptions)) {
                throw new RuntimeException('الدور المحدد غير صحيح.');
            }

            if ($usersHasTenant) {
                $stmt = $pdo->prepare("
                INSERT INTO users (tenant_id, username, password, full_name, email, employee_id, role, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $tenantId,
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    $fullName,
                    $email !== '' ? $email : null,
                    $employeeId,
                    $role,
                    $isActive,
                ]);
            } else {
                $stmt = $pdo->prepare("
                INSERT INTO users (username, password, full_name, email, employee_id, role, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    $fullName,
                    $email !== '' ? $email : null,
                    $employeeId,
                    $role,
                    $isActive,
                ]);
            }

            $newUserId = (int) $pdo->lastInsertId();
            log_activity($pdo, 'user_create', 'تم إنشاء مستخدم جديد: ' . $username . ' #' . $newUserId, [
                'module' => 'users',
                'entity_type' => 'user',
                'entity_id' => $newUserId,
                'reason' => 'إنشاء حساب مستخدم',
                'before_data' => null,
                'after_data' => [
                    'user_id' => $newUserId,
                    'username' => $username,
                    'full_name' => $fullName,
                    'role' => $role,
                    'is_active' => $isActive,
                ],
            ]);
            users_success_redirect('تم إنشاء المستخدم بنجاح.');
        }

        if ($action === 'update_user') {
            $userId = (int) ($_POST['user_id'] ?? 0);
            $username = clean_input($_POST['username'] ?? '');
            $fullName = clean_input($_POST['full_name'] ?? '');
            $email = clean_input($_POST['email'] ?? '');
            $employeeId = !empty($_POST['employee_id']) ? (int) $_POST['employee_id'] : null;
            $role = $_POST['role'] ?? 'employee';
            $isActive = isset($_POST['is_active']) ? 1 : 0;

            if ($userId <= 0) {
                throw new RuntimeException('يجب تحديد المستخدم.');
            }

            if ($username === '' || $fullName === '') {
                throw new RuntimeException('اسم المستخدم والاسم الكامل مطلوبان.');
            }

            if (!array_key_exists($role, $roleOptions)) {
                throw new RuntimeException('الدور المحدد غير صحيح.');
            }

            if ($userId === (int) $_SESSION['user_id'] && $isActive === 0) {
                throw new RuntimeException('لا يمكنك تعطيل حسابك الخاص.');
            }

            $existingUser = fetch_scoped_user($pdo, $userId, $usersHasTenant, $tenantId);

            if (!$existingUser) {
                throw new RuntimeException('المستخدم غير موجود.');
            }

            if (!$canManageSuperAdminUsers && $existingUser['role'] === 'super_admin') {
                throw new RuntimeException('لا يمكنك تعديل حساب مدير المنصة من هذه الشاشة.');
            }

            if ($employeeId && $employeeHasTenant && !entity_belongs_to_tenant($pdo, 'employees', $employeeId, $tenantId)) {
                throw new RuntimeException('الموظف المحدد لا ينتمي إلى هذا الفرع.');
            }

            $updateSql = "
                UPDATE users
                SET username = ?, full_name = ?, email = ?, employee_id = ?, role = ?, is_active = ?
            ";
            $updateParams = [
                $username,
                $fullName,
                $email !== '' ? $email : null,
                $employeeId,
                $role,
                $isActive,
            ];
            $updateSql .= ' WHERE id = ?';
            $updateParams[] = $userId;
            if ($usersHasTenant) {
                $updateSql .= ' AND tenant_id = ?';
                $updateParams[] = $tenantId;
            }

            $stmt = $pdo->prepare($updateSql);
            $stmt->execute($updateParams);

            if (auth_table_exists($pdo, 'user_account_audit')) {
                $auditStmt = $pdo->prepare('INSERT INTO user_account_audit (target_user_id, changed_by_user_id, action_type, old_value, new_value, notes) VALUES (?, ?, ?, ?, ?, ?)');
                $auditStmt->execute([
                    $userId,
                    (int) $_SESSION['user_id'],
                    'account_status_change',
                    (int) $existingUser['is_active'] === 1 ? 'نشط' : 'غير نشط',
                    $isActive === 1 ? 'نشط' : 'غير نشط',
                    'تم تغيير حالة الحساب من خلال واجهة إدارة المستخدمين',
                ]);
            }

            log_activity($pdo, 'user_update', 'تم تحديث المستخدم: ' . $username . ' #' . $userId, [
                'module' => 'users',
                'entity_type' => 'user',
                'entity_id' => $userId,
                'reason' => 'تحديث بيانات المستخدم',
                'before_data' => $existingUser,
                'after_data' => [
                    'user_id' => $userId,
                    'username' => $username,
                    'full_name' => $fullName,
                    'role' => $role,
                    'is_active' => $isActive,
                ],
            ]);
            users_success_redirect('تم تحديث المستخدم بنجاح.');
        }

        if ($action === 'reset_password') {
            $userId = (int) ($_POST['user_id'] ?? 0);
            $newPassword = $_POST['new_password'] ?? '';

            if ($userId <= 0 || trim($newPassword) === '') {
                throw new RuntimeException('يجب تحديد المستخدم وكلمة المرور الجديدة.');
            }

            $targetUser = fetch_scoped_user($pdo, $userId, $usersHasTenant, $tenantId);
            if (!$targetUser) {
                throw new RuntimeException('المستخدم غير موجود.');
            }

            if (!$canManageSuperAdminUsers && $targetUser['role'] === 'super_admin') {
                throw new RuntimeException('لا يمكنك إعادة تعيين كلمة مرور مدير المنصة من هذه الشاشة.');
            }

            $passwordSql = "UPDATE users SET password = ?";
            $passwordParams = [password_hash($newPassword, PASSWORD_DEFAULT)];
            $passwordSql .= ' WHERE id = ?';
            $passwordParams[] = $userId;

            $stmt = $pdo->prepare($passwordSql);
            $stmt->execute($passwordParams);

            if (auth_table_exists($pdo, 'user_account_audit')) {
                $auditStmt = $pdo->prepare('INSERT INTO user_account_audit (target_user_id, changed_by_user_id, action_type, old_value, new_value, notes) VALUES (?, ?, ?, ?, ?, ?)');
                $auditStmt->execute([
                    $userId,
                    (int) $_SESSION['user_id'],
                    'password_reset',
                    null,
                    null,
                    'تمت إعادة تعيين كلمة المرور من خلال واجهة إدارة المستخدمين',
                ]);
            }

            log_activity($pdo, 'user_password_reset', 'تمت إعادة تعيين كلمة مرور #' . $userId, [
                'module' => 'users',
                'entity_type' => 'user',
                'entity_id' => $userId,
                'reason' => 'إعادة تعيين كلمة المرور',
                'before_data' => $targetUser,
                'after_data' => [
                    'user_id' => $userId,
                    'password_reset' => true,
                ],
            ]);
            users_success_redirect('تمت إعادة تعيين كلمة المرور بنجاح.');
        }

        if ($action === 'save_permissions') {
            $userId = (int) ($_POST['user_id'] ?? 0);
            if ($userId <= 0) {
                throw new RuntimeException('يجب تحديد المستخدم.');
            }

            $targetUser = fetch_scoped_user($pdo, $userId, $usersHasTenant, $tenantId);
            if (!$targetUser) {
                throw new RuntimeException('المستخدم غير موجود.');
            }

            if (!$canManageSuperAdminUsers && $targetUser['role'] === 'super_admin') {
                throw new RuntimeException('صلاحيات مدير المنصة كاملة دائمًا ولا تُدار من هذه الشاشة.');
            }

            $allowedModules = [];
            $beforeModules = fetch_user_permission_state($pdo, $userId, $permissionsHasTenant, $tenantId);

            $deleteSql = 'DELETE FROM user_permissions WHERE user_id = ?';
            $deleteParams = [$userId];
            if (auth_table_exists($pdo, 'user_permissions') && tenant_column_exists($pdo, 'user_permissions', 'tenant_id')) {
                $deleteSql .= ' AND tenant_id = ?';
                $deleteParams[] = $tenantId;
            }
            $stmt = $pdo->prepare($deleteSql);
            $stmt->execute($deleteParams);

            $permissions = $_POST['permissions'] ?? [];
            $insertStmt = null;
            foreach ($moduleLabels as $moduleKey => $moduleLabel) {
                $isAllowed = isset($permissions[$moduleKey]) ? 1 : 0;
                if ($isAllowed) {
                    $allowedModules[] = $moduleKey;
                }
                if (!auth_table_exists($pdo, 'user_permissions')) {
                    continue;
                }
                if (!$insertStmt) {
                    $insertSql = 'INSERT INTO user_permissions (user_id, module_key, is_allowed';
                    $insertParams = [];
                    if (tenant_column_exists($pdo, 'user_permissions', 'tenant_id')) {
                        $insertSql .= ', tenant_id';
                        $insertParams[] = $tenantId;
                    }
                    $insertSql .= ') VALUES (?, ?, ?';
                    $insertParams[] = $userId;
                    $insertParams[] = $moduleKey;
                    $insertParams[] = $isAllowed;
                    if (tenant_column_exists($pdo, 'user_permissions', 'tenant_id')) {
                        $insertSql .= ', ?';
                        $insertParams[] = $tenantId;
                    }
                    $insertSql .= ')';
                    $insertStmt = $pdo->prepare($insertSql);
                }
                $insertStmt->execute(tenant_column_exists($pdo, 'user_permissions', 'tenant_id')
                    ? [$userId, $moduleKey, $isAllowed, $tenantId]
                    : [$userId, $moduleKey, $isAllowed]);
            }

            if (auth_table_exists($pdo, 'user_permission_audit')) {
                $auditStmt = $pdo->prepare('INSERT INTO user_permission_audit (target_user_id, changed_by_user_id, allowed_modules_json, notes) VALUES (?, ?, ?, ?)');
                $auditStmt->execute([
                    $userId,
                    (int) $_SESSION['user_id'],
                    json_encode($allowedModules, JSON_UNESCAPED_UNICODE),
                    'تم تحديث الصلاحيات من خلال واجهة إدارة المستخدمين',
                ]);
            }

            log_activity($pdo, 'user_permissions_update', 'تم تحديث صلاحيات المستخدم #' . $userId, [
                'module' => 'users',
                'entity_type' => 'user',
                'entity_id' => $userId,
                'reason' => 'تحديث صلاحيات المستخدم',
                'before_data' => [
                    'allowed_modules' => $beforeModules,
                ],
                'after_data' => [
                    'allowed_modules' => $allowedModules,
                ],
            ]);
            users_success_redirect('تم تحديث صلاحيات المستخدم بنجاح.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = $e->getMessage();
    }
}

try {
    $employeeSql = 'SELECT id, name FROM employees WHERE is_active = 1';
    if ($employeeHasTenant) {
        $employeeSql .= ' AND tenant_id = ' . (int) $tenantId;
    }
    $employeeSql .= ' ORDER BY name ASC';
    $employees = $pdo->query($employeeSql)->fetchAll();

    $usersSql = "
        SELECT u.id, u.username, u.full_name, u.email, u.employee_id, u.role, u.is_active, u.created_at, e.name AS employee_name
        FROM users u
        LEFT JOIN employees e ON e.id = u.employee_id
        WHERE 1=1
    ";
    $userConditions = [];
    $usersParams = [];
    if ($usersHasTenant) {
        $userConditions[] = 'u.tenant_id = ?';
        $usersParams[] = $tenantId;
    }
    if (!$canManageSuperAdminUsers) {
        $userConditions[] = "u.role <> 'super_admin'";
    }
    if ($userConditions) {
        $usersSql .= ' AND ' . implode(' AND ', $userConditions);
    }
    $usersSql .= ' ORDER BY u.created_at DESC';

    $usersStmt = $pdo->prepare($usersSql);
    $usersStmt->execute($usersParams);
    $users = $usersStmt->fetchAll();

    foreach ($users as $user) {
        $userId = (int) $user['id'];
        $permissionsMap[$userId] = fetch_user_permission_state($pdo, $userId, auth_table_exists($pdo, 'user_permissions') && tenant_column_exists($pdo, 'user_permissions', 'tenant_id'), $tenantId);
    }

    foreach ($permissionsMap as $userId => $userPermissions) {
        $permissionsMap[$userId] = normalize_inventory_permissions($userPermissions);
    }

    if (auth_table_exists($pdo, 'user_permission_audit')) {
        $auditStmt = $pdo->query("
            SELECT a.*, target.username AS target_username, target.full_name AS target_full_name,
                   changer.username AS changer_username, changer.full_name AS changer_full_name
            FROM user_permission_audit a
            LEFT JOIN users target ON target.id = a.target_user_id
            LEFT JOIN users changer ON changer.id = a.changed_by_user_id
            ORDER BY a.changed_at DESC, a.id DESC
            LIMIT 50
        ");
        $permissionAudit = $auditStmt->fetchAll();
    }

    if (auth_table_exists($pdo, 'user_account_audit')) {
        $accountAuditStmt = $pdo->query("
            SELECT a.*, target.username AS target_username, target.full_name AS target_full_name,
                   changer.username AS changer_username, changer.full_name AS changer_full_name
            FROM user_account_audit a
            LEFT JOIN users target ON target.id = a.target_user_id
            LEFT JOIN users changer ON changer.id = a.changed_by_user_id
            ORDER BY a.created_at DESC, a.id DESC
            LIMIT 50
        ");
        $accountAudit = $accountAuditStmt->fetchAll();
    }
} catch (Throwable $e) {
    $error_message = $e->getMessage();
}

include '../../includes/header.php';
?>
<div class="container-fluid">
    <?php if (isset($_SESSION['success_message']) && $_SESSION['success_message'] !== ''): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($_SESSION['success_message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>
    <?php if ($error_message !== ''): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($error_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <div class="card mb-4">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h5 class="mb-1"><?= ar_users('\u0625\u062f\u0627\u0631\u0629 \u0627\u0644\u0645\u0633\u062a\u062e\u062f\u0645\u064a\u0646') ?></h5>
                <div class="text-muted"><?= ar_users('\u0625\u0646\u0634\u0627\u0621 \u0627\u0644\u062d\u0633\u0627\u0628\u0627\u062a \u0648\u062a\u062e\u0635\u064a\u0635 \u0627\u0644\u0635\u0644\u0627\u062d\u064a\u0627\u062a \u0648\u0625\u062f\u0627\u0631\u0629 \u0627\u0644\u0645\u0648\u0638\u0641\u064a\u0646 \u0627\u0644\u0645\u0631\u062a\u0628\u0637\u064a\u0646.') ?></div>
            </div>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" onclick="openCreateUserModal()">
                <i class="fas fa-user-plus"></i>
                <span><?= ar_users('\u0625\u0636\u0627\u0641\u0629 \u0645\u0633\u062a\u062e\u062f\u0645') ?></span>
            </button>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><?= ar_users('\u0642\u0627\u0626\u0645\u0629 \u0627\u0644\u0645\u0633\u062a\u062e\u062f\u0645\u064a\u0646') ?></div>
        <div class="card-body">
            <?php if ($users): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th><?= ar_users('\u0627\u0633\u0645 \u0627\u0644\u0645\u0633\u062a\u062e\u062f\u0645') ?></th>
                                <th><?= ar_users('\u0627\u0644\u0627\u0633\u0645 \u0627\u0644\u0643\u0627\u0645\u0644') ?></th>
                                <th><?= ar_users('\u0627\u0644\u0645\u0648\u0638\u0641 \u0627\u0644\u0645\u0631\u062a\u0628\u0637') ?></th>
                                <th><?= ar_users('\u0627\u0644\u062f\u0648\u0631') ?></th>
                                <th><?= ar_users('\u0627\u0644\u062d\u0627\u0644\u0629') ?></th>
                                <th><?= ar_users('\u062a\u0627\u0631\u064a\u062e \u0627\u0644\u0625\u0646\u0634\u0627\u0621') ?></th>
                                <th><?= ar_users('\u0627\u0644\u0625\u062c\u0631\u0627\u0621\u0627\u062a') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $index => $user): ?>
                                <?php
                                $userId = (int) $user['id'];
                                $isPlatformUser = ($user['role'] ?? '') === 'super_admin';
                                $userPayload = htmlspecialchars(json_encode($user, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                $permissionPayload = htmlspecialchars(json_encode($permissionsMap[$userId] ?? [], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td class="fw-semibold"><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['employee_name'] ?: '-'); ?></td>
                                    <td><?php echo htmlspecialchars(get_role_name($user['role'])); ?></td>
                                    <td>
                                        <?php if ((int) $user['is_active'] === 1): ?>
                                            <span class="badge bg-success"><?= ar_users('\u0646\u0634\u0637') ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><?= ar_users('\u0645\u0639\u0637\u0644') ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-user='<?php echo $userPayload; ?>' onclick="openEditUserModal(this)"><?= ar_users('\u062a\u0639\u062f\u064a\u0644') ?></button>
                                            <button type="button" class="btn btn-sm btn-outline-warning" data-user='<?php echo $userPayload; ?>' onclick="openResetPasswordModal(this)"><?= ar_users('\u0643\u0644\u0645\u0629 \u0645\u0631\u0648\u0631') ?></button>
                                            <?php if (!$isPlatformUser): ?>
                                                <button type="button" class="btn btn-sm btn-outline-dark" data-user='<?php echo $userPayload; ?>' data-permissions='<?php echo $permissionPayload; ?>' onclick="openPermissionsModal(this)"><?= ar_users('\u0627\u0644\u0635\u0644\u0627\u062d\u064a\u0627\u062a') ?></button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-5"><?= ar_users('\u0644\u0627 \u062a\u0648\u062c\u062f \u062d\u0633\u0627\u0628\u0627\u062a \u0645\u0633\u062a\u062e\u062f\u0645\u064a\u0646 \u062d\u0627\u0644\u064a\u0627\u064b.') ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="action" id="user_form_action" value="create_user">
                <input type="hidden" name="user_id" id="user_id">
                <div class="modal-header">
                    <h5 class="modal-title" id="user_modal_title"><?= ar_users('\u0625\u0636\u0627\u0641\u0629 \u0645\u0633\u062a\u062e\u062f\u0645') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label"><?= ar_users('\u0627\u0633\u0645 \u0627\u0644\u0645\u0633\u062a\u062e\u062f\u0645') ?></label><input type="text" class="form-control" name="username" id="user_username" required></div>
                    <div class="mb-3"><label class="form-label"><?= ar_users('\u0627\u0644\u0627\u0633\u0645 \u0627\u0644\u0643\u0627\u0645\u0644') ?></label><input type="text" class="form-control" name="full_name" id="user_full_name" required></div>
                    <div class="mb-3"><label class="form-label"><?= ar_users('\u0627\u0644\u0628\u0631\u064a\u062f \u0627\u0644\u0625\u0644\u0643\u062a\u0631\u0648\u0646\u064a') ?></label><input type="email" class="form-control" name="email" id="user_email"></div>
                    <div class="mb-3"><label class="form-label"><?= ar_users('\u0627\u0644\u0645\u0648\u0638\u0641 \u0627\u0644\u0645\u0631\u062a\u0628\u0637') ?></label><select class="form-select" name="employee_id" id="user_employee_id"><option value=""><?= ar_users('\u0628\u062f\u0648\u0646 \u0631\u0628\u0637 \u0645\u0628\u0627\u0634\u0631') ?></option><?php foreach ($employees as $employee): ?><option value="<?php echo (int) $employee['id']; ?>"><?php echo htmlspecialchars($employee['name']); ?></option><?php endforeach; ?></select></div>
                    <div class="mb-3" id="user_password_wrapper"><label class="form-label"><?= ar_users('\u0643\u0644\u0645\u0629 \u0645\u0631\u0648\u0631') ?></label><input type="password" class="form-control" name="password" id="user_password"></div>
                    <div class="mb-3"><label class="form-label"><?= ar_users('\u0627\u0644\u062f\u0648\u0631') ?></label><select class="form-select" name="role" id="user_role" required><?php foreach ($roleOptions as $roleValue => $roleLabel): ?><option value="<?php echo htmlspecialchars($roleValue); ?>"><?php echo htmlspecialchars($roleLabel); ?></option><?php endforeach; ?></select></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" id="user_is_active" checked><label class="form-check-label" for="user_is_active"><?= ar_users('\u0627\u0644\u062d\u0633\u0627\u0628 \u0646\u0634\u0637') ?></label></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= ar_users('\u0625\u0644\u063a\u0627\u0621') ?></button><button type="submit" class="btn btn-primary"><?= ar_users('\u062d\u0641\u0638') ?></button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="reset_user_id">
                <div class="modal-header"><h5 class="modal-title"><?= ar_users('\u0625\u0639\u0627\u062f\u0629 \u062a\u0639\u064a\u064a\u0646 \u0643\u0644\u0645\u0629 \u0627\u0644\u0645\u0631\u0648\u0631') ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label"><?= ar_users('\u0627\u0644\u0645\u0633\u062a\u062e\u062f\u0645') ?></label><input type="text" class="form-control" id="reset_username" readonly></div>
                    <div class="mb-3"><label class="form-label"><?= ar_users('\u0643\u0644\u0645\u0629 \u0627\u0644\u0645\u0631\u0648\u0631 \u0627\u0644\u062c\u062f\u064a\u062f\u0629') ?></label><input type="password" class="form-control" name="new_password" required minlength="4"></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= ar_users('\u0625\u0644\u063a\u0627\u0621') ?></button><button type="submit" class="btn btn-warning"><?= ar_users('\u062a\u062d\u062f\u064a\u062b') ?></button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="permissionsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="action" value="save_permissions">
                <input type="hidden" name="user_id" id="permissions_user_id">
                <div class="modal-header"><h5 class="modal-title"><?= ar_users('\u062a\u062e\u0635\u064a\u0635 \u0627\u0644\u0635\u0644\u0627\u062d\u064a\u0627\u062a') ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="alert alert-light border small"><?= ar_users('\u064a\u0645\u0643\u0646\u0643 \u062a\u062d\u062f\u064a\u062f \u0627\u0644\u0648\u062d\u062f\u0627\u062a \u0627\u0644\u0645\u0633\u0645\u0648\u062d \u0644\u0644\u0645\u0633\u062a\u062e\u062f\u0645 \u0627\u0644\u0648\u0635\u0648\u0644 \u0625\u0644\u064a\u0647\u0627.') ?></div>
                    <div class="mb-3"><label class="form-label"><?= ar_users('\u0627\u0644\u0645\u0633\u062a\u062e\u062f\u0645') ?></label><input type="text" class="form-control" id="permissions_username" readonly></div>
                    <div class="row g-3"><?php foreach ($moduleLabels as $moduleKey => $moduleLabel): ?><div class="col-md-4"><div class="form-check border rounded p-3 h-100"><input class="form-check-input permission-checkbox" type="checkbox" name="permissions[<?php echo htmlspecialchars($moduleKey); ?>]" id="perm_<?php echo htmlspecialchars($moduleKey); ?>" value="1"><label class="form-check-label" for="perm_<?php echo htmlspecialchars($moduleKey); ?>"><?php echo htmlspecialchars($moduleLabel); ?></label></div></div><?php endforeach; ?></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= ar_users('\u0625\u0644\u063a\u0627\u0621') ?></button><button type="submit" class="btn btn-dark"><?= ar_users('\u062d\u0641\u0638 \u0627\u0644\u0635\u0644\u0627\u062d\u064a\u0627\u062a') ?></button></div>
            </form>
        </div>
    </div>
</div>

<script>
function openCreateUserModal() {
    document.getElementById('user_modal_title').textContent = <?= json_encode(ar_users('\u0625\u0636\u0627\u0641\u0629 \u0645\u0633\u062a\u062e\u062f\u0645')) ?>;
    document.getElementById('user_form_action').value = 'create_user';
    document.getElementById('user_id').value = '';
    document.getElementById('user_username').value = '';
    document.getElementById('user_full_name').value = '';
    document.getElementById('user_email').value = '';
    document.getElementById('user_employee_id').value = '';
    document.getElementById('user_password').value = '';
    document.getElementById('user_password').setAttribute('required', 'required');
    document.getElementById('user_password_wrapper').style.display = '';
    document.getElementById('user_role').value = 'employee';
    document.getElementById('user_is_active').checked = true;
}

function openEditUserModal(button) {
    var user = JSON.parse(button.getAttribute('data-user'));
    document.getElementById('user_modal_title').textContent = <?= json_encode(ar_users('\u062a\u0639\u062f\u064a\u0644 \u0645\u0633\u062a\u062e\u062f\u0645')) ?>;
    document.getElementById('user_form_action').value = 'update_user';
    document.getElementById('user_id').value = user.id || '';
    document.getElementById('user_username').value = user.username || '';
    document.getElementById('user_full_name').value = user.full_name || '';
    document.getElementById('user_email').value = user.email || '';
    document.getElementById('user_employee_id').value = user.employee_id || '';
    document.getElementById('user_role').value = user.role || 'employee';
    document.getElementById('user_is_active').checked = parseInt(user.is_active) === 1;
    document.getElementById('user_password').value = '';
    document.getElementById('user_password').removeAttribute('required');
    document.getElementById('user_password_wrapper').style.display = 'none';
    new bootstrap.Modal(document.getElementById('userModal')).show();
}

function openResetPasswordModal(button) {
    var user = JSON.parse(button.getAttribute('data-user'));
    document.getElementById('reset_user_id').value = user.id || '';
    document.getElementById('reset_username').value = (user.full_name || '') + ' (' + (user.username || '') + ')';
    new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
}

function openPermissionsModal(button) {
    var user = JSON.parse(button.getAttribute('data-user'));
    var permissions = JSON.parse(button.getAttribute('data-permissions') || '{}');
    document.getElementById('permissions_user_id').value = user.id || '';
    document.getElementById('permissions_username').value = (user.full_name || '') + ' (' + (user.username || '') + ')';
    document.querySelectorAll('.permission-checkbox').forEach(function (checkbox) {
        var moduleKey = checkbox.name.replace('permissions[', '').replace(']', '');
        checkbox.checked = permissions[moduleKey] === true || permissions[moduleKey] === 1;
    });
    new bootstrap.Modal(document.getElementById('permissionsModal')).show();
}
</script>

<?php include '../../includes/footer.php'; ?>