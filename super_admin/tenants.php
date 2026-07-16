<?php
$pageTitle = 'إدارة المؤسسات';
$baseUrl = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');

$baseDir = str_replace('\\', '/', dirname(__DIR__));
require_once $baseDir . '/config/database.php';
require_once $baseDir . '/includes/super_admin_auth.php';
require_once $baseDir . '/includes/platform_tenants.php';
require_super_admin_login();

$action = $_POST['action'] ?? ($_GET['action'] ?? 'list');
$superAdminId = get_super_admin_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sa_require_valid_csrf();
    if ($action === 'create') {
        $data = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
            'package' => (string) ($_POST['package'] ?? 'basic'),
            'subscription_start' => (string) ($_POST['subscription_start'] ?? date('Y-m-d')),
            'subscription_end' => (string) ($_POST['subscription_end'] ?? date('Y-m-d', strtotime('+1 year'))),
            'max_users' => (int) ($_POST['max_users'] ?? 5),
            'max_storage_mb' => (int) ($_POST['max_storage_mb'] ?? 1024),
            'allow_api_access' => isset($_POST['allow_api_access']) ? 1 : 0,
            'status' => (string) ($_POST['status'] ?? 'active'),
            'admin_username' => trim((string) ($_POST['admin_username'] ?? '')),
            'admin_password' => (string) ($_POST['admin_password'] ?? ''),
            'admin_full_name' => trim((string) ($_POST['admin_full_name'] ?? '')),
            'admin_email' => trim((string) ($_POST['admin_email'] ?? '')),
            'domain' => trim((string) ($_POST['domain'] ?? '')),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
        ];
        try {
            if ($data['name'] === '') throw new InvalidArgumentException('يرجى إدخال اسم المؤسسة.');
            if ($data['admin_username'] === '') throw new InvalidArgumentException('يرجى إدخال اسم المستخدم للمدير.');
            if (strlen($data['admin_password']) < 8) throw new InvalidArgumentException('كلمة مرور المدير يجب ألا تقل عن 8 أحرف.');
            $tenantId = create_platform_tenant($pdo, $data, $superAdminId);
            if (!empty($data['domain'])) {
                $pdo->prepare("UPDATE platform_tenants SET domain = ?, notes = ? WHERE id = ?")->execute([$data['domain'], $data['notes'], $tenantId]);
            }
            $_SESSION['sa_success'] = 'تم إنشاء المؤسسة وتجهيز بيانات المدير بنجاح.';
        } catch (Throwable $e) {
            $_SESSION['sa_error'] = 'فشل إنشاء المؤسسة: ' . $e->getMessage();
        }
        header('Location: tenants.php');
        exit;
    }

    if ($action === 'update') {
        $tenantId = (int) ($_POST['tenant_id'] ?? 0);
        $data = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
            'package' => (string) ($_POST['package'] ?? 'basic'),
            'subscription_start' => $_POST['subscription_start'] ?? null,
            'subscription_end' => $_POST['subscription_end'] ?? null,
            'max_users' => (int) ($_POST['max_users'] ?? 5),
            'max_storage_mb' => (int) ($_POST['max_storage_mb'] ?? 1024),
            'allow_api_access' => isset($_POST['allow_api_access']) ? 1 : 0,
            'status' => (string) ($_POST['status'] ?? 'active'),
        ];
        $domain = trim((string) ($_POST['domain'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));
        try {
            if ($tenantId <= 0 || $data['name'] === '') throw new InvalidArgumentException('بيانات التعديل غير مكتملة.');
            update_platform_tenant($pdo, $tenantId, $data, $superAdminId);
            $pdo->prepare("UPDATE platform_tenants SET domain = ?, notes = ? WHERE id = ?")->execute([$domain, $notes, $tenantId]);
            $_SESSION['sa_success'] = 'تم تحديث بيانات المؤسسة بنجاح.';
        } catch (Throwable $e) {
            $_SESSION['sa_error'] = 'فشل تحديث المؤسسة: ' . $e->getMessage();
        }
        header('Location: tenants.php?action=view&id=' . $tenantId);
        exit;
    }

    if ($action === 'suspend') {
        $tenantId = (int) ($_POST['tenant_id'] ?? 0);
        try {
            if ($tenantId <= 0) throw new InvalidArgumentException('معرف المؤسسة غير صالح.');
            suspend_platform_tenant($pdo, $tenantId, $superAdminId);
            $_SESSION['sa_success'] = 'تم تعليق المؤسسة بنجاح.';
        } catch (Throwable $e) { $_SESSION['sa_error'] = $e->getMessage(); }
        header('Location: tenants.php');
        exit;
    }

    if ($action === 'activate') {
        $tenantId = (int) ($_POST['tenant_id'] ?? 0);
        try {
            if ($tenantId <= 0) throw new InvalidArgumentException('معرف المؤسسة غير صالح.');
            activate_platform_tenant($pdo, $tenantId, $superAdminId);
            $_SESSION['sa_success'] = 'تم تفعيل المؤسسة بنجاح.';
        } catch (Throwable $e) { $_SESSION['sa_error'] = $e->getMessage(); }
        header('Location: tenants.php');
        exit;
    }

    if ($action === 'delete') {
        $tenantId = (int) ($_POST['tenant_id'] ?? 0);
        try {
            if ($tenantId <= 0) throw new InvalidArgumentException('معرف المؤسسة غير صالح.');
            delete_platform_tenant($pdo, $tenantId, $superAdminId);
            $_SESSION['sa_success'] = 'تم حذف المؤسسة وجميع بياناتها.';
        } catch (Throwable $e) { $_SESSION['sa_error'] = $e->getMessage(); }
        header('Location: tenants.php');
        exit;
    }

    if ($action === 'login_as') {
        $tenantId = (int) ($_POST['tenant_id'] ?? 0);
        try {
            if ($tenantId <= 0) throw new InvalidArgumentException('معرف المؤسسة غير صالح.');
            $adminStmt = $pdo->prepare("SELECT id, username, role FROM users WHERE tenant_id = ? AND role = 'admin' AND is_active = 1 LIMIT 1");
            $adminStmt->execute([$tenantId]);
            $adminUser = $adminStmt->fetch();
            if (!$adminUser) throw new RuntimeException('لا يوجد مدير نشط في هذه المؤسسة.');
            $_SESSION['super_admin_original_id'] = $superAdminId;
            $_SESSION['super_admin_original_username'] = get_super_admin_username();
            $_SESSION['user_id'] = (int) $adminUser['id'];
            $_SESSION['username'] = $adminUser['username'];
            $_SESSION['user_role'] = 'admin';
            $_SESSION['full_name'] = 'منوب عن السوبر أدمن';
            $_SESSION['login_time'] = time();
            $_SESSION['tenant_id'] = $tenantId;
            log_super_admin_activity($superAdminId, 'login_as', 'tenant', $tenantId, $adminUser['username'], 'دخول كمشرف للمؤسسة');
            header('Location: ' . $baseUrl . '/index.php');
            exit;
        } catch (Throwable $e) { $_SESSION['sa_error'] = $e->getMessage(); }
        header('Location: tenants.php');
        exit;
    }

    if ($action === 'export_csv') {
        $tenantId = (int) ($_POST['tenant_id'] ?? 0);
        try {
            if ($tenantId <= 0) throw new InvalidArgumentException('معرف المؤسسة غير صالح.');
            $tenant = get_platform_tenant_by_id($pdo, $tenantId);
            if (!$tenant) throw new RuntimeException('المؤسسة غير موجودة.');
            $stats = get_tenant_statistics($pdo, $tenantId);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="tenant_' . $tenantId . '_data.csv"');
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['الحقل', 'القيمة']);
            fputcsv($output, ['اسم المؤسسة', $tenant['name']]);
            fputcsv($output, ['البريد', $tenant['email'] ?? '']);
            fputcsv($output, ['الهاتف', $tenant['phone'] ?? '']);
            fputcsv($output, ['الباقة', $tenant['package'] ?? '']);
            fputcsv($output, ['الحالة', $tenant['status'] ?? '']);
            fputcsv($output, ['تاريخ الاشتراك', $tenant['subscription_start'] ?? '']);
            fputcsv($output, ['نهاية الاشتراك', $tenant['subscription_end'] ?? '']);
            fputcsv($output, ['عدد المستخدمين', $stats['users_count']]);
            fputcsv($output, ['عدد الموظفين', $stats['employees_count']]);
            fputcsv($output, ['عدد العملاء', $stats['customers_count']]);
            fputcsv($output, ['عدد الفواتير', $stats['invoices_count']]);
            fputcsv($output, ['إجمالي الفواتير', $stats['total_invoices_amount']]);
            fclose($output);
            log_super_admin_activity($superAdminId, 'tenant_export', 'tenant', $tenantId, $tenant['name'], 'تصدير بيانات المؤسسة');
            exit;
        } catch (Throwable $e) {
            $_SESSION['sa_error'] = $e->getMessage();
            header('Location: tenants.php');
            exit;
        }
    }
}

require_once __DIR__ . '/header.php';

$filter = (string) ($_GET['filter'] ?? 'all');
$search = trim((string) ($_GET['search'] ?? ''));
$statusFilter = null;
if ($filter === 'active') $statusFilter = 'active';
elseif ($filter === 'suspended') $statusFilter = 'suspended';
elseif ($filter === 'expired') $statusFilter = 'expired';
elseif ($filter === 'trial') $statusFilter = 'trial';
elseif ($filter === 'expiring') $statusFilter = 'expiring';

if ($search !== '') {
    $stmt = $pdo->prepare("SELECT * FROM platform_tenants WHERE name ILIKE ? OR email ILIKE ? OR domain ILIKE ? ORDER BY created_at DESC LIMIT 100");
    $like = '%' . $search . '%';
    $stmt->execute([$like, $like, $like]);
    $tenants = $stmt->fetchAll();
} elseif ($statusFilter) {
    $tenants = get_all_platform_tenants($pdo, $statusFilter);
} else {
    $tenants = get_all_platform_tenants($pdo);
}

$viewTenant = null;
if ($action === 'view') {
    $viewTenant = get_platform_tenant_by_id($pdo, (int) ($_GET['id'] ?? 0));
    if ($viewTenant) {
        $viewTenant['stats'] = get_tenant_statistics($pdo, (int) $viewTenant['id']);
    }
}

$packages = ['basic' => 'أساسية', 'standard' => 'قياسية', 'premium' => 'مميزة', 'enterprise' => 'مؤسسية'];
$statuses = ['active' => 'نشطة', 'suspended' => 'موقوفة', 'expired' => 'منتهية', 'trial' => 'تجريبية'];
?>

<div class="sa-header-bar">
    <h2><i class="bi bi-building"></i>إدارة المؤسسات</h2>
    <div class="sa-header-actions">
        <div class="sa-search-box" style="width:220px;">
            <i class="bi bi-search"></i>
            <input type="text" placeholder="بحث عن مؤسسة..." value="<?= htmlspecialchars($search) ?>" onkeydown="if(event.key==='Enter')window.location='tenants.php?search='+encodeURIComponent(this.value)">
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTenantModal">
            <i class="bi bi-plus-lg me-1"></i>إضافة مؤسسة
        </button>
    </div>
</div>

<div class="mb-4 d-flex flex-wrap gap-2">
    <a href="tenants.php" class="btn btn-sm <?= $filter === 'all' && $search === '' ? 'btn-primary' : 'btn-outline-secondary' ?>">الكل</a>
    <a href="tenants.php?filter=active" class="btn btn-sm <?= $filter === 'active' ? 'btn-success' : 'btn-outline-success' ?>">النشطة</a>
    <a href="tenants.php?filter=suspended" class="btn btn-sm <?= $filter === 'suspended' ? 'btn-warning' : 'btn-outline-warning' ?>">الموقوفة</a>
    <a href="tenants.php?filter=expired" class="btn btn-sm <?= $filter === 'expired' ? 'btn-danger' : 'btn-outline-danger' ?>">المنتهية</a>
    <a href="tenants.php?filter=trial" class="btn btn-sm <?= $filter === 'trial' ? 'btn-info' : 'btn-outline-info' ?>">التجريبية</a>
    <a href="tenants.php?filter=expiring" class="btn btn-sm <?= $filter === 'expiring' ? 'btn-dark' : 'btn-outline-dark' ?>">وشيكة الانتهاء</a>
</div>

<?php if ($action === 'view' && $viewTenant): ?>
    <?php $vt = $viewTenant; ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="sa-card mb-4">
                <div class="sa-card-header">
                    <h5><i class="bi bi-info-circle me-1"></i><?= htmlspecialchars($vt['name'] ?? '') ?></h5>
                    <div class="sa-action-group">
                        <?php if (($vt['status'] ?? '') === 'active' || ($vt['status'] ?? '') === 'trial'): ?>
                            <form method="POST" class="d-inline">
                                <?= sa_csrf_input() ?><input type="hidden" name="action" value="suspend"><input type="hidden" name="tenant_id" value="<?= (int) $vt['id'] ?>">
                                <button type="submit" class="btn btn-warning btn-sm" onclick="return confirm('تعليق هذه المؤسسة؟');"><i class="bi bi-pause-fill"></i> تعليق</button>
                            </form>
                        <?php else: ?>
                            <form method="POST" class="d-inline">
                                <?= sa_csrf_input() ?><input type="hidden" name="action" value="activate"><input type="hidden" name="tenant_id" value="<?= (int) $vt['id'] ?>">
                                <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-play-fill"></i> تفعيل</button>
                            </form>
                        <?php endif; ?>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editTenantModal"><i class="bi bi-pencil"></i> تعديل</button>
                        <form method="POST" class="d-inline">
                            <?= sa_csrf_input() ?><input type="hidden" name="action" value="login_as"><input type="hidden" name="tenant_id" value="<?= (int) $vt['id'] ?>">
                            <button type="submit" class="btn btn-info btn-sm text-white" onclick="return confirm('الدخول كمشرف لهذه المؤسسة؟ سيتم تحويلك للوحة التحكم الخاصة بها.');"><i class="bi bi-box-arrow-in-right"></i> دخول كمشرف</button>
                        </form>
                        <form method="POST" class="d-inline">
                            <?= sa_csrf_input() ?><input type="hidden" name="action" value="export_csv"><input type="hidden" name="tenant_id" value="<?= (int) $vt['id'] ?>">
                            <button type="submit" class="btn btn-secondary btn-sm"><i class="bi bi-download"></i> تصدير</button>
                        </form>
                        <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteTenantModal"><i class="bi bi-trash"></i> حذف</button>
                    </div>
                </div>
                <div class="sa-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div style="margin-bottom:10px;"><strong>البريد الإلكتروني:</strong> <?= htmlspecialchars($vt['email'] ?? '-') ?></div>
                            <div style="margin-bottom:10px;"><strong>الهاتف:</strong> <?= htmlspecialchars($vt['phone'] ?? '-') ?></div>
                            <div style="margin-bottom:10px;"><strong>العنوان:</strong> <?= htmlspecialchars($vt['address'] ?? '-') ?></div>
                            <div style="margin-bottom:10px;"><strong>الدومين:</strong> <?= htmlspecialchars($vt['domain'] ?? '-') ?></div>
                            <div style="margin-bottom:10px;"><strong>ملاحظات:</strong> <?= htmlspecialchars($vt['notes'] ?? '-') ?></div>
                        </div>
                        <div class="col-md-6">
                            <div style="margin-bottom:10px;">
                                <strong>الباقة:</strong>
                                <span class="sa-badge sa-badge--info"><?= htmlspecialchars($vt['package'] ?? 'basic') ?></span>
                            </div>
                            <div style="margin-bottom:10px;"><strong>الاشتراك:</strong> <?= htmlspecialchars($vt['subscription_start'] ?? '-') ?> إلى <?= htmlspecialchars($vt['subscription_end'] ?? '-') ?></div>
                            <div style="margin-bottom:10px;">
                                <strong>الحالة:</strong>
                                <span class="sa-badge sa-badge--<?= ($vt['status'] ?? 'active') === 'active' ? 'active' : (($vt['status'] ?? '') === 'suspended' ? 'suspended' : (($vt['status'] ?? '') === 'expired' ? 'expired' : 'info')) ?>">
                                    <?= htmlspecialchars($statuses[$vt['status'] ?? 'active'] ?? $vt['status']) ?>
                                </span>
                            </div>
                            <div style="margin-bottom:10px;"><strong>الحد الأقصى للمستخدمين:</strong> <?= (int) ($vt['max_users'] ?? 0) ?></div>
                            <div style="margin-bottom:10px;"><strong>مساحة التخزين:</strong> <?= (int) ($vt['max_storage_mb'] ?? 0) ?> MB</div>
                            <div style="margin-bottom:10px;"><strong>API:</strong> <?= !empty($vt['allow_api_access']) ? 'مفعل' : 'غير مفعل' ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="sa-card">
                <div class="sa-card-header">
                    <h5><i class="bi bi-bar-chart me-1"></i>إحصائيات المؤسسة</h5>
                </div>
                <div class="sa-card-body">
                    <div class="sa-grid-4">
                        <div class="sa-stat" style="border:none;padding:10px;">
                            <div class="sa-stat-icon sa-stat-icon--primary" style="width:40px;height:40px;font-size:1rem;"><i class="bi bi-people"></i></div>
                            <div class="sa-stat-body"><div class="sa-stat-value" style="font-size:1.2rem;"><?= (int) ($vt['stats']['users_count'] ?? 0) ?></div><div class="sa-stat-label">المستخدمون</div></div>
                        </div>
                        <div class="sa-stat" style="border:none;padding:10px;">
                            <div class="sa-stat-icon sa-stat-icon--success" style="width:40px;height:40px;font-size:1rem;"><i class="bi bi-person-badge"></i></div>
                            <div class="sa-stat-body"><div class="sa-stat-value" style="font-size:1.2rem;"><?= (int) ($vt['stats']['employees_count'] ?? 0) ?></div><div class="sa-stat-label">الموظفون</div></div>
                        </div>
                        <div class="sa-stat" style="border:none;padding:10px;">
                            <div class="sa-stat-icon sa-stat-icon--info" style="width:40px;height:40px;font-size:1rem;"><i class="bi bi-people-fill"></i></div>
                            <div class="sa-stat-body"><div class="sa-stat-value" style="font-size:1.2rem;"><?= (int) ($vt['stats']['customers_count'] ?? 0) ?></div><div class="sa-stat-label">العملاء</div></div>
                        </div>
                        <div class="sa-stat" style="border:none;padding:10px;">
                            <div class="sa-stat-icon sa-stat-icon--warning" style="width:40px;height:40px;font-size:1rem;"><i class="bi bi-receipt"></i></div>
                            <div class="sa-stat-body"><div class="sa-stat-value" style="font-size:1.2rem;"><?= (int) ($vt['stats']['invoices_count'] ?? 0) ?></div><div class="sa-stat-label">الفواتير</div></div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <strong>إجمالي الفواتير:</strong>
                        <span class="fw-bold text-primary"><?= format_amount_for_tenant((float) ($vt['stats']['total_invoices_amount'] ?? 0), (int) $vt['id']) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="sa-card mb-3">
                <div class="sa-card-header"><h6><i class="bi bi-sliders me-1"></i>الحدود والإعدادات</h6></div>
                <div style="padding:16px;">
                    <p class="mb-2"><strong class="text-muted">المستخدمين:</strong> <?= (int) ($vt['max_users'] ?? 0) ?></p>
                    <p class="mb-2"><strong class="text-muted">مساحة التخزين:</strong> <?= (int) ($vt['max_storage_mb'] ?? 0) ?> MB</p>
                    <p class="mb-2"><strong class="text-muted">API:</strong> <?= !empty($vt['allow_api_access']) ? 'مفعل' : 'غير مفعل' ?></p>
                    <p class="mb-0"><strong class="text-muted">الدومين:</strong> <?= htmlspecialchars($vt['domain'] ?? '-') ?></p>
                </div>
            </div>

            <div class="sa-card">
                <div class="sa-card-header"><h6><i class="bi bi-people me-1"></i>مستخدمي المؤسسة</h6></div>
                <div style="padding:0;">
                    <?php
                    $usersStmt = $pdo->prepare("SELECT id, username, full_name, role, is_active FROM users WHERE tenant_id = ? LIMIT 10");
                    $usersStmt->execute([(int) $vt['id']]);
                    $tenantUsers = $usersStmt->fetchAll();
                    ?>
                    <?php if ($tenantUsers): ?>
                        <div style="padding:8px 0;">
                        <?php foreach ($tenantUsers as $tu): ?>
                            <div style="padding:8px 16px;border-bottom:1px solid #f0f1f4;display:flex;justify-content:space-between;align-items:center;">
                                <div>
                                    <div class="fw-bold small"><?= htmlspecialchars($tu['full_name'] ?: $tu['username']) ?></div>
                                    <span class="text-muted" style="font-size:0.75rem;"><?= htmlspecialchars($tu['username']) ?> | <?= htmlspecialchars($tu['role']) ?></span>
                                </div>
                                <span class="sa-badge sa-badge--<?= (int) $tu['is_active'] ? 'active' : 'danger' ?>" style="font-size:0.7rem;"><?= (int) $tu['is_active'] ? 'نشط' : 'معلق' ?></span>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="sa-empty"><i class="bi bi-people"></i><div>لا يوجد مستخدمون</div></div>
                    <?php endif; ?>
                </div>
            </div>

            <a href="tenants.php" class="btn btn-outline-secondary w-100 mt-3"><i class="bi bi-arrow-right me-1"></i>العودة للقائمة</a>
        </div>
    </div>

    <div class="modal fade" id="editTenantModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">تعديل المؤسسة</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST">
                    <?= sa_csrf_input() ?>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update"><input type="hidden" name="tenant_id" value="<?= (int) $vt['id'] ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label">اسم المؤسسة *</label><input type="text" name="name" class="form-control" value="<?= htmlspecialchars($vt['name'] ?? '') ?>" required></div>
                            <div class="col-md-6 mb-3"><label class="form-label">الدومين</label><input type="text" name="domain" class="form-control" value="<?= htmlspecialchars($vt['domain'] ?? '') ?>" dir="ltr"></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label">البريد الإلكتروني</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($vt['email'] ?? '') ?>"></div>
                            <div class="col-md-6 mb-3"><label class="form-label">الهاتف</label><input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($vt['phone'] ?? '') ?>"></div>
                        </div>
                        <div class="mb-3"><label class="form-label">العنوان</label><textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($vt['address'] ?? '') ?></textarea></div>
                        <div class="row">
                            <div class="col-4 mb-3">
                                <label class="form-label">الحالة</label>
                                <select name="status" class="form-select">
                                    <?php foreach ($statuses as $k => $v): ?>
                                        <option value="<?= $k ?>" <?= ($vt['status'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-4 mb-3">
                                <label class="form-label">الباقة</label>
                                <select name="package" class="form-select">
                                    <?php foreach ($packages as $k => $v): ?>
                                        <option value="<?= $k ?>" <?= ($vt['package'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-4 mb-3"><label class="form-label">حد المستخدمين</label><input type="number" name="max_users" class="form-control" value="<?= (int) ($vt['max_users'] ?? 5) ?>" min="1"></div>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3"><label class="form-label">بداية الاشتراك</label><input type="date" name="subscription_start" class="form-control" value="<?= htmlspecialchars($vt['subscription_start'] ?? date('Y-m-d')) ?>"></div>
                            <div class="col-6 mb-3"><label class="form-label">نهاية الاشتراك</label><input type="date" name="subscription_end" class="form-control" value="<?= htmlspecialchars($vt['subscription_end'] ?? date('Y-m-d', strtotime('+1 year'))) ?>"></div>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="allow_api_access" value="1" <?= !empty($vt['allow_api_access']) ? 'checked' : '' ?>>
                            <label class="form-check-label">تفعيل API (Power Automate)</label>
                        </div>
                        <div class="mb-3"><label class="form-label">ملاحظات</label><textarea name="notes" class="form-control" rows="2"><?= htmlspecialchars($vt['notes'] ?? '') ?></textarea></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">حفظ التغييرات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deleteTenantModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title text-danger">حذف المؤسسة</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="sa-alert sa-alert--danger"><i class="bi bi-exclamation-triangle-fill"></i> سيتم حذف المؤسسة وجميع بياناتها بشكل نهائي. هذا الإجراء لا يمكن التراجع عنه.</div>
                </div>
                <form method="POST">
                    <?= sa_csrf_input() ?>
                    <div class="modal-footer">
                        <input type="hidden" name="action" value="delete"><input type="hidden" name="tenant_id" value="<?= (int) $vt['id'] ?>">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-danger" onclick="return confirm('تأكيد حذف المؤسسة؟');">حذف نهائي</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php else: ?>
    <div class="sa-card">
        <div style="padding:0;">
            <table class="sa-table">
                <thead>
                    <tr>
                        <th>الاسم</th>
                        <th>الدومين</th>
                        <th>الباقة</th>
                        <th>الحالة</th>
                        <th>المستخدمون</th>
                        <th>الفواتير</th>
                        <th>الاشتراك</th>
                        <th>تاريخ الإنشاء</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tenants as $tenant):
                        $tenantStats = get_tenant_statistics($pdo, (int) $tenant['id']);
                        $sc = $tenant['status'] ?? 'active';
                    ?>
                        <tr>
                            <td>
                                <a href="tenants.php?action=view&id=<?= (int) $tenant['id'] ?>" class="fw-bold" style="text-decoration:none;"><?= htmlspecialchars($tenant['name'] ?? '') ?></a>
                                <div class="text-muted" style="font-size:0.75rem;direction:ltr;"><?= htmlspecialchars($tenant['slug'] ?? '') ?></div>
                            </td>
                            <td class="text-muted small"><?= htmlspecialchars($tenant['domain'] ?? '-') ?></td>
                            <td><span class="sa-badge sa-badge--info"><?= htmlspecialchars($tenant['package'] ?? 'basic') ?></span></td>
                            <td>
                                <span class="sa-badge sa-badge--<?= $sc === 'active' ? 'active' : ($sc === 'suspended' ? 'suspended' : ($sc === 'expired' ? 'expired' : 'info')) ?>">
                                    <?= htmlspecialchars($statuses[$sc] ?? $sc) ?>
                                </span>
                            </td>
                            <td><?= (int) ($tenantStats['users_count'] ?? 0) ?></td>
                            <td><?= (int) ($tenantStats['invoices_count'] ?? 0) ?></td>
                            <td class="small"><?= htmlspecialchars($tenant['subscription_end'] ?? '-') ?></td>
                            <td class="small text-muted"><?= date('Y-m-d', strtotime($tenant['created_at'])) ?></td>
                            <td>
                                <div class="sa-action-group">
                                    <a href="tenants.php?action=view&id=<?= (int) $tenant['id'] ?>" class="btn btn-sm btn-outline-primary" title="عرض"><i class="bi bi-eye"></i></a>
                                    <form method="POST" class="d-inline">
                                        <?= sa_csrf_input() ?><input type="hidden" name="action" value="login_as"><input type="hidden" name="tenant_id" value="<?= (int) $tenant['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-info" title="دخول كمشرف" onclick="return confirm('الدخول كمشرف لهذه المؤسسة؟');"><i class="bi bi-box-arrow-in-right"></i></button>
                                    </form>
                                    <?php if ($sc === 'active' || $sc === 'trial'): ?>
                                    <form method="POST" class="d-inline">
                                        <?= sa_csrf_input() ?><input type="hidden" name="action" value="suspend"><input type="hidden" name="tenant_id" value="<?= (int) $tenant['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-warning" title="تعليق" onclick="return confirm('تعليق هذه المؤسسة؟');"><i class="bi bi-pause-fill"></i></button>
                                    </form>
                                    <?php else: ?>
                                    <form method="POST" class="d-inline">
                                        <?= sa_csrf_input() ?><input type="hidden" name="action" value="activate"><input type="hidden" name="tenant_id" value="<?= (int) $tenant['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="تفعيل"><i class="bi bi-play-fill"></i></button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$tenants): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">لا توجد مؤسسات حالياً.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="modal fade" id="addTenantModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="bi bi-plus-circle me-1"></i>إضافة مؤسسة جديدة</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <?= sa_csrf_input() ?>
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">
                    <h6 class="mb-3 text-primary border-bottom pb-2">بيانات المؤسسة</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">اسم المؤسسة *</label><input type="text" name="name" class="form-control" required></div>
                        <div class="col-md-6 mb-3"><label class="form-label">الدومين (اختياري)</label><input type="text" name="domain" class="form-control" dir="ltr" placeholder="example.com"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">البريد الإلكتروني</label><input type="email" name="email" class="form-control"></div>
                        <div class="col-md-6 mb-3"><label class="form-label">الهاتف</label><input type="text" name="phone" class="form-control"></div>
                    </div>
                    <div class="mb-3"><label class="form-label">العنوان</label><textarea name="address" class="form-control" rows="2"></textarea></div>
                    <div class="mb-3"><label class="form-label">ملاحظات</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
                    <div class="row">
                        <div class="col-4 mb-3">
                            <label class="form-label">الحالة</label>
                            <select name="status" class="form-select">
                                <option value="active">نشطة</option>
                                <option value="trial">تجريبية</option>
                                <option value="suspended">موقوفة</option>
                            </select>
                        </div>
                        <div class="col-4 mb-3">
                            <label class="form-label">الباقة</label>
                            <select name="package" class="form-select">
                                <?php foreach ($packages as $k => $v): ?>
                                    <option value="<?= $k ?>" <?= $k === 'basic' ? 'selected' : '' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-4 mb-3"><label class="form-label">حد المستخدمين</label><input type="number" name="max_users" class="form-control" value="5" min="1"></div>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3"><label class="form-label">بداية الاشتراك</label><input type="date" name="subscription_start" class="form-control" value="<?= date('Y-m-d') ?>"></div>
                        <div class="col-6 mb-3"><label class="form-label">نهاية الاشتراك</label><input type="date" name="subscription_end" class="form-control" value="<?= date('Y-m-d', strtotime('+1 year')) ?>"></div>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="allow_api_access" value="1">
                        <label class="form-check-label">تفعيل API (Power Automate)</label>
                    </div>

                    <h6 class="mb-3 text-primary border-bottom pb-2 mt-4">بيانات مدير المؤسسة</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">اسم المستخدم للمدير *</label><input type="text" name="admin_username" class="form-control" required dir="ltr" placeholder="admin"><small class="text-muted">يُستخدم لتسجيل الدخول</small></div>
                        <div class="col-md-6 mb-3"><label class="form-label">الاسم الكامل</label><input type="text" name="admin_full_name" class="form-control" placeholder="مدير النظام"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">بريد المدير الإلكتروني</label><input type="email" name="admin_email" class="form-control" dir="ltr"></div>
                        <div class="col-md-6 mb-3"><label class="form-label">كلمة المرور *</label><input type="password" name="admin_password" class="form-control" required minlength="8" dir="ltr"><small class="text-muted">8 أحرف على الأقل</small></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary">إنشاء المؤسسة</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
