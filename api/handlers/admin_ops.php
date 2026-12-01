<?php
/**
 * Departments, users and fixed assets. Users is admin only: creating accounts and
 * granting permissions must never be reachable through a delegated permission.
 */

function api_departments(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('services');

    if ($method === 'GET') {
        $stmt = $pdo->prepare('SELECT id, name, name_en, description, is_active FROM departments WHERE tenant_id = ? ORDER BY is_active DESC, name');
        $stmt->execute([$tenantId]);
        return api_ok($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    $type = (string) ($input['action_type'] ?? 'add');
    $id = (int) ($input['id'] ?? 0);

    if ($type === 'add' || $type === 'edit') {
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            throw new ApiHttpException(422, 'الرجاء إدخال اسم القسم');
        }
        $nameEn = trim((string) ($input['name_en'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $active = !empty($input['is_active']) ? 1 : 0;

        if ($type === 'add') {
            $stmt = $pdo->prepare('INSERT INTO departments (tenant_id, name, name_en, description, is_active) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$tenantId, $name, $nameEn !== '' ? $nameEn : null, $description !== '' ? $description : null, $active]);
            return api_ok(['id' => (int) $pdo->lastInsertId()], ['message' => 'تم إضافة القسم'], 201);
        }
        if ($id <= 0) {
            throw new ApiHttpException(422, 'رقم القسم مطلوب.');
        }
        $stmt = $pdo->prepare('UPDATE departments SET name = ?, name_en = ?, description = ?, is_active = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?');
        $stmt->execute([$name, $nameEn !== '' ? $nameEn : null, $description !== '' ? $description : null, $active, $id, $tenantId]);
        if ($stmt->rowCount() === 0) {
            throw new ApiHttpException(404, 'القسم غير موجود.');
        }
        return api_ok(null, ['message' => 'تم تعديل القسم']);
    }

    if ($type === 'delete') {
        // Departments are archived, never removed: services keep pointing at them.
        $stmt = $pdo->prepare('UPDATE departments SET is_active = 0, updated_at = NOW() WHERE id = ? AND tenant_id = ?');
        $stmt->execute([$id, $tenantId]);
        if ($stmt->rowCount() === 0) {
            throw new ApiHttpException(404, 'القسم غير موجود.');
        }
        return api_ok(null, ['message' => 'تم حذف القسم']);
    }

    throw new ApiHttpException(400, 'إجراء غير صالح: ' . $type);
}

function api_user_modules(): array
{
    return ['invoices', 'payments', 'customers', 'services', 'products', 'purchases', 'suppliers', 'inventory_issues', 'employees', 'expenses', 'reports', 'users'];
}

function api_user_assignable_roles(): array
{
    $roles = ['admin', 'accountant', 'employee'];
    if (($_SESSION['user_role'] ?? '') === 'super_admin') {
        array_unshift($roles, 'super_admin');
    }
    return $roles;
}

function api_user_load(PDO $pdo, int $tenantId, int $id): array
{
    $stmt = $pdo->prepare('SELECT id, username, full_name, email, employee_id, role, is_active FROM users WHERE id = ? AND tenant_id = ?');
    $stmt->execute([$id, $tenantId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        throw new ApiHttpException(404, 'المستخدم غير موجود.');
    }
    if ($user['role'] === 'super_admin' && ($_SESSION['user_role'] ?? '') !== 'super_admin') {
        throw new ApiHttpException(403, 'لا يمكنك إدارة حساب مدير المنصة من هنا.');
    }
    return $user;
}

function api_user_audit(PDO $pdo, int $tenantId, int $targetId, string $action, ?string $old, ?string $new, string $notes): void
{
    if (!table_exists($pdo, 'user_account_audit')) {
        return;
    }
    $stmt = $pdo->prepare('INSERT INTO user_account_audit (tenant_id, target_user_id, changed_by_user_id, action_type, old_value, new_value, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$tenantId, $targetId, api_session_user_id(), $action, $old, $new, $notes]);
}

function api_user_password(array $input): string
{
    $password = (string) ($input['password'] ?? '');
    if (strlen($password) < 8) {
        throw new ApiHttpException(422, 'كلمة المرور يجب ألا تقل عن 8 أحرف.');
    }
    return $password;
}

function api_user_employee(PDO $pdo, int $tenantId, array $input): ?int
{
    $employeeId = (int) ($input['employee_id'] ?? ($input['linked_employee_id'] ?? 0));
    if ($employeeId <= 0) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT 1 FROM employees WHERE id = ? AND tenant_id = ?');
    $stmt->execute([$employeeId, $tenantId]);
    if (!$stmt->fetchColumn()) {
        throw new ApiHttpException(422, 'الموظف المحدد لا ينتمي إلى هذه المؤسسة.');
    }
    return $employeeId;
}

function api_users(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_admin();
    $self = api_session_user_id();

    if ($method === 'GET') {
        if (($query['type'] ?? '') === 'permissions') {
            $user = api_user_load($pdo, $tenantId, (int) ($query['user_id'] ?? 0));
            $stmt = $pdo->prepare('SELECT module_key FROM user_permissions WHERE user_id = ? AND tenant_id = ? AND is_allowed = 1 ORDER BY module_key');
            $stmt->execute([$user['id'], $tenantId]);
            return api_ok(['permissions' => $stmt->fetchAll(PDO::FETCH_COLUMN)]);
        }
        $sql = 'SELECT id, username, full_name, email, employee_id, role, is_active FROM users WHERE tenant_id = ?';
        if (($_SESSION['user_role'] ?? '') !== 'super_admin') {
            $sql .= " AND role <> 'super_admin'";
        }
        $users = $pdo->prepare($sql . ' ORDER BY username');
        $users->execute([$tenantId]);
        $employees = $pdo->prepare('SELECT id, name FROM employees WHERE tenant_id = ? AND is_active = 1 ORDER BY name');
        $employees->execute([$tenantId]);
        return api_ok(['users' => $users->fetchAll(PDO::FETCH_ASSOC), 'employees' => $employees->fetchAll(PDO::FETCH_ASSOC)]);
    }

    $type = (string) ($input['action_type'] ?? 'add');
    $id = (int) ($input['id'] ?? ($input['user_id'] ?? 0));

    if ($type === 'add') {
        $username = trim((string) ($input['username'] ?? ''));
        $fullName = trim((string) ($input['full_name'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));
        $role = (string) ($input['role'] ?? 'employee');
        if ($username === '' || $fullName === '') {
            throw new ApiHttpException(422, 'يجب إدخال اسم المستخدم والاسم الكامل.');
        }
        if (!in_array($role, api_user_assignable_roles(), true)) {
            throw new ApiHttpException(422, 'الدور المحدد غير صحيح.');
        }
        $password = api_user_password($input);
        $employeeId = api_user_employee($pdo, $tenantId, $input);
        $exists = $pdo->prepare('SELECT 1 FROM users WHERE tenant_id = ? AND username = ?');
        $exists->execute([$tenantId, $username]);
        if ($exists->fetchColumn()) {
            throw new ApiHttpException(409, 'اسم المستخدم مستخدم مسبقاً.');
        }
        $stmt = $pdo->prepare('INSERT INTO users (tenant_id, username, password, full_name, email, employee_id, role, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$tenantId, $username, password_hash($password, PASSWORD_DEFAULT), $fullName, $email !== '' ? $email : null, $employeeId, $role, array_key_exists('is_active', $input) && empty($input['is_active']) ? 0 : 1]);
        $newId = (int) $pdo->lastInsertId();
        api_user_audit($pdo, $tenantId, $newId, 'user_create', null, $role, 'إنشاء مستخدم عبر الواجهة');
        return api_ok(['id' => $newId], ['message' => 'تم إضافة المستخدم'], 201);
    }

    if ($id <= 0) {
        throw new ApiHttpException(422, 'رقم المستخدم مطلوب.');
    }
    $user = api_user_load($pdo, $tenantId, $id);

    switch ($type) {
        case 'edit':
            $username = trim((string) ($input['username'] ?? ''));
            $fullName = trim((string) ($input['full_name'] ?? ''));
            $email = trim((string) ($input['email'] ?? ''));
            $role = (string) ($input['role'] ?? $user['role']);
            $active = array_key_exists('is_active', $input) && empty($input['is_active']) ? 0 : 1;
            if ($username === '' || $fullName === '') {
                throw new ApiHttpException(422, 'اسم المستخدم والاسم الكامل مطلوبان.');
            }
            if (!in_array($role, api_user_assignable_roles(), true) && $role !== $user['role']) {
                throw new ApiHttpException(422, 'الدور المحدد غير صحيح.');
            }
            if ($id === $self && ($active === 0 || $role !== $user['role'])) {
                throw new ApiHttpException(409, 'لا يمكنك تعطيل حسابك أو تغيير دورك.');
            }
            $dup = $pdo->prepare('SELECT 1 FROM users WHERE tenant_id = ? AND username = ? AND id <> ?');
            $dup->execute([$tenantId, $username, $id]);
            if ($dup->fetchColumn()) {
                throw new ApiHttpException(409, 'اسم المستخدم مستخدم مسبقاً.');
            }
            $employeeId = api_user_employee($pdo, $tenantId, $input);
            $stmt = $pdo->prepare('UPDATE users SET username = ?, full_name = ?, email = ?, employee_id = ?, role = ?, is_active = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?');
            $stmt->execute([$username, $fullName, $email !== '' ? $email : null, $employeeId, $role, $active, $id, $tenantId]);
            if (trim((string) ($input['password'] ?? '')) !== '') {
                $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ? AND tenant_id = ?');
                $stmt->execute([password_hash(api_user_password($input), PASSWORD_DEFAULT), $id, $tenantId]);
                api_user_audit($pdo, $tenantId, $id, 'password_reset', null, null, 'إعادة تعيين كلمة المرور عبر الواجهة');
            }
            if ((int) $user['is_active'] !== $active) {
                api_user_audit($pdo, $tenantId, $id, 'account_status_change', $user['is_active'] ? 'نشط' : 'غير نشط', $active ? 'نشط' : 'غير نشط', 'تغيير الحالة عبر الواجهة');
            }
            return api_ok(null, ['message' => 'تم تحديث المستخدم']);

        case 'toggle_active':
        case 'delete':
            if ($id === $self) {
                throw new ApiHttpException(409, 'لا يمكنك تعطيل حسابك الخاص.');
            }
            // Users are deactivated, never removed: audit rows and records point at them.
            $newState = $type === 'delete' ? 0 : ((int) $user['is_active'] === 1 ? 0 : 1);
            $stmt = $pdo->prepare('UPDATE users SET is_active = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?');
            $stmt->execute([$newState, $id, $tenantId]);
            api_user_audit($pdo, $tenantId, $id, 'account_status_change', $user['is_active'] ? 'نشط' : 'غير نشط', $newState ? 'نشط' : 'غير نشط', 'تغيير الحالة عبر الواجهة');
            return api_ok(['is_active' => $newState], ['message' => 'تم تحديث حالة المستخدم']);

        case 'save_permissions':
            $requested = is_array($input['permissions'] ?? null) ? $input['permissions'] : [];
            $allowed = array_values(array_intersect(api_user_modules(), array_map('strval', $requested)));
            $pdo->beginTransaction();
            try {
                $pdo->prepare('DELETE FROM user_permissions WHERE user_id = ? AND tenant_id = ?')->execute([$id, $tenantId]);
                $insert = $pdo->prepare('INSERT INTO user_permissions (tenant_id, user_id, module_key, is_allowed) VALUES (?, ?, ?, ?)');
                foreach (api_user_modules() as $module) {
                    $insert->execute([$tenantId, $id, $module, in_array($module, $allowed, true) ? 1 : 0]);
                }
                if (table_exists($pdo, 'user_permission_audit')) {
                    $pdo->prepare('INSERT INTO user_permission_audit (tenant_id, target_user_id, changed_by_user_id, allowed_modules_json, notes) VALUES (?, ?, ?, ?, ?)')
                        ->execute([$tenantId, $id, $self, json_encode($allowed), 'تحديث الصلاحيات عبر الواجهة']);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            return api_ok(['permissions' => $allowed], ['message' => 'تم حفظ الصلاحيات']);
    }

    throw new ApiHttpException(400, 'إجراء غير صالح: ' . $type);
}

function api_fixed_asset_category_ok(PDO $pdo, int $tenantId, int $categoryId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM fixed_asset_categories WHERE id = ? AND is_active = 1 AND (tenant_id = ? OR tenant_id = 1)');
    $stmt->execute([$categoryId, $tenantId]);
    return (bool) $stmt->fetchColumn();
}

function api_fixed_assets(PDO $pdo, int $tenantId, string $method, array $query, array $input): array
{
    api_require_permission('reports');

    if ($method === 'GET') {
        $assets = $pdo->prepare('SELECT * FROM fixed_assets WHERE tenant_id = ? AND is_active = 1 ORDER BY purchase_date DESC, id DESC');
        $assets->execute([$tenantId]);
        $categories = $pdo->prepare('SELECT id, name, useful_life_months, depreciation_method, depreciation_rate, account_code FROM fixed_asset_categories WHERE is_active = 1 AND (tenant_id = ? OR tenant_id = 1) ORDER BY CASE WHEN tenant_id = ? THEN 0 ELSE 1 END, name');
        $categories->execute([$tenantId, $tenantId]);
        $employees = $pdo->prepare('SELECT id, name FROM employees WHERE tenant_id = ? AND is_active = 1 ORDER BY name');
        $employees->execute([$tenantId]);
        return api_ok(['assets' => $assets->fetchAll(PDO::FETCH_ASSOC), 'categories' => $categories->fetchAll(PDO::FETCH_ASSOC), 'employees' => $employees->fetchAll(PDO::FETCH_ASSOC)]);
    }

    $type = (string) ($input['action_type'] ?? 'add');
    $id = (int) ($input['id'] ?? 0);
    $userId = api_session_user_id();

    if ($type === 'add' || $type === 'edit') {
        $name = trim((string) ($input['asset_name'] ?? ''));
        $assetType = trim((string) ($input['asset_type'] ?? ''));
        $purchaseDate = trim((string) ($input['purchase_date'] ?? ''));
        $cost = round((float) ($input['purchase_cost'] ?? 0), 2);
        $salvage = round((float) ($input['salvage_value'] ?? 0), 2);
        $life = max(1, (int) ($input['useful_life_months'] ?? 60));
        $depMethod = in_array(($input['depreciation_method'] ?? ''), ['straight_line', 'declining_balance'], true) ? $input['depreciation_method'] : 'straight_line';
        $rate = isset($input['depreciation_rate']) && $input['depreciation_rate'] !== '' ? (float) $input['depreciation_rate'] : null;
        $categoryId = (int) ($input['category_id'] ?? 0);
        $custodian = (int) ($input['custodian_id'] ?? 0);

        if ($name === '' || $assetType === '' || $purchaseDate === '') {
            throw new ApiHttpException(422, 'الاسم، النوع، وتاريخ الشراء مطلوبة.');
        }
        $parsed = DateTime::createFromFormat('Y-m-d', $purchaseDate);
        if (!$parsed || $parsed->format('Y-m-d') !== $purchaseDate) {
            throw new ApiHttpException(422, 'تاريخ الشراء غير صالح.');
        }
        if ($cost < 0 || $salvage < 0 || $salvage > $cost) {
            throw new ApiHttpException(422, 'قيم التكلفة والقيمة التخريدية غير صالحة.');
        }
        if (!api_fixed_asset_category_ok($pdo, $tenantId, $categoryId)) {
            throw new ApiHttpException(422, 'الفئة المحددة غير صالحة.');
        }
        if ($custodian > 0) {
            $check = $pdo->prepare('SELECT 1 FROM employees WHERE id = ? AND tenant_id = ?');
            $check->execute([$custodian, $tenantId]);
            if (!$check->fetchColumn()) {
                throw new ApiHttpException(422, 'المسؤول المحدد غير تابع للمؤسسة الحالية.');
            }
        }
        $values = [
            trim((string) ($input['serial_number'] ?? '')) ?: null,
            trim((string) ($input['manufacturer'] ?? '')) ?: null,
            trim((string) ($input['model'] ?? '')) ?: null,
            trim((string) ($input['location'] ?? '')) ?: null,
            trim((string) ($input['notes'] ?? '')) ?: null,
        ];

        if ($type === 'add') {
            $code = trim((string) ($input['asset_code'] ?? ''));
            if ($code === '') {
                $code = generate_fixed_asset_code($pdo);
            }
            $stmt = $pdo->prepare('INSERT INTO fixed_assets (tenant_id, asset_code, asset_name, asset_type, category_id, serial_number, manufacturer, model, location, notes, purchase_date, purchase_cost, salvage_value, useful_life_months, depreciation_method, depreciation_rate, accumulated_depreciation, net_book_value, custodian_id, is_active, disposed, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, 1, 0, ?)');
            $stmt->execute(array_merge([$tenantId, $code, $name, $assetType, $categoryId], $values, [$purchaseDate, $cost, $salvage, $life, $depMethod, $rate, $cost, $custodian > 0 ? $custodian : null, $userId]));
            return api_ok(['id' => (int) $pdo->lastInsertId(), 'asset_code' => $code], ['message' => 'تمت إضافة الأصل'], 201);
        }

        if ($id <= 0) {
            throw new ApiHttpException(422, 'رقم الأصل مطلوب.');
        }
        $current = $pdo->prepare('SELECT * FROM fixed_assets WHERE id = ? AND tenant_id = ?');
        $current->execute([$id, $tenantId]);
        $asset = $current->fetch(PDO::FETCH_ASSOC);
        if (!$asset) {
            throw new ApiHttpException(404, 'الأصل غير موجود.');
        }
        if ((float) $asset['accumulated_depreciation'] > 0 && (round((float) $asset['purchase_cost'], 2) !== $cost || round((float) $asset['salvage_value'], 2) !== $salvage)) {
            throw new ApiHttpException(409, 'لا يمكن تغيير التكلفة أو القيمة التخريدية بعد ترحيل استهلاك.');
        }
        $net = max($salvage, round($cost - (float) $asset['accumulated_depreciation'], 2));
        $code = trim((string) ($input['asset_code'] ?? '')) ?: $asset['asset_code'];
        $stmt = $pdo->prepare('UPDATE fixed_assets SET asset_code = ?, asset_name = ?, asset_type = ?, category_id = ?, serial_number = ?, manufacturer = ?, model = ?, location = ?, notes = ?, purchase_date = ?, purchase_cost = ?, salvage_value = ?, useful_life_months = ?, depreciation_method = ?, depreciation_rate = ?, net_book_value = ?, custodian_id = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?');
        $stmt->execute(array_merge([$code, $name, $assetType, $categoryId], $values, [$purchaseDate, $cost, $salvage, $life, $depMethod, $rate, $net, $custodian > 0 ? $custodian : null, $id, $tenantId]));
        return api_ok(null, ['message' => 'تم تحديث الأصل']);
    }

    if ($id <= 0) {
        throw new ApiHttpException(422, 'رقم الأصل مطلوب.');
    }
    $find = $pdo->prepare('SELECT id, disposed FROM fixed_assets WHERE id = ? AND tenant_id = ? AND is_active = 1');
    $find->execute([$id, $tenantId]);
    $asset = $find->fetch(PDO::FETCH_ASSOC);
    if (!$asset) {
        throw new ApiHttpException(404, 'الأصل غير موجود.');
    }

    if ($type === 'depreciate') {
        $month = trim((string) ($input['month'] ?? date('Y-m')));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            throw new ApiHttpException(422, 'صيغة الشهر غير صحيحة.');
        }
        $data = calculate_monthly_depreciation($pdo, $id, $month);
        if ($data === null) {
            throw new ApiHttpException(409, 'لا يوجد استهلاك مستحق لهذا الأصل في هذا الشهر (مرحّل مسبقاً أو مستهلك بالكامل أو متصرف فيه).');
        }
        $entryId = post_depreciation_entry($pdo, $data, $userId);
        if ($entryId === null) {
            throw new ApiHttpException(409, 'تعذر ترحيل قيد الاستهلاك.');
        }
        return api_ok([
            'depreciation_entry_id' => $entryId,
            'depreciation_amount' => $data['depreciation_amount'],
            'accumulated_depreciation' => $data['accumulated_depreciation'],
            'net_book_value' => $data['net_book_value'],
        ], ['message' => 'تم ترحيل الاستهلاك'], 201);
    }

    if ($type === 'dispose') {
        if ((int) $asset['disposed'] === 1) {
            throw new ApiHttpException(409, 'تم التصرف في هذا الأصل مسبقاً.');
        }
        $stmt = $pdo->prepare('UPDATE fixed_assets SET disposed = 1, disposed_date = ?, disposal_reason = ?, disposal_proceeds = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?');
        $stmt->execute([api_date($input, 'disposed_date', date('Y-m-d')), trim((string) ($input['reason'] ?? '')) ?: null, round((float) ($input['proceeds'] ?? 0), 2), $id, $tenantId]);
        return api_ok(null, ['message' => 'تم التصرف في الأصل']);
    }

    throw new ApiHttpException(400, 'إجراء غير صالح: ' . $type);
}
