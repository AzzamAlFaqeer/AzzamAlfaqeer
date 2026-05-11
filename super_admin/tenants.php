<?php
$pageTitle = 'ط¥ط¯ط§ط±ط© ط§ظ„ظ…ط¤ط³ط³ط§طھ';
require_once __DIR__ . '/header.php';

$action = $_GET['action'] ?? 'list';
$superAdminId = get_super_admin_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? $action);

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
            'status' => 'active',
            'admin_username' => trim((string) ($_POST['admin_username'] ?? '')),
            'admin_password' => (string) ($_POST['admin_password'] ?? ''),
            'admin_full_name' => trim((string) ($_POST['admin_full_name'] ?? '')),
            'admin_email' => trim((string) ($_POST['admin_email'] ?? '')),
        ];

        try {
            if ($data['name'] === '') {
                throw new InvalidArgumentException('ظٹط±ط¬ظ‰ ط¥ط¯ط®ط§ظ„ ط§ط³ظ… ط§ظ„ظ…ط¤ط³ط³ط©.');
            }
            if ($data['admin_username'] === '') {
                throw new InvalidArgumentException('ظٹط±ط¬ظ‰ ط¥ط¯ط®ط§ظ„ ط§ط³ظ… ط§ظ„ظ…ط³طھط®ط¯ظ… ظ„ظ„ظ…ط¯ظٹط±.');
            }
            if (strlen($data['admin_password']) < 8) {
                throw new InvalidArgumentException('ظƒظ„ظ…ط© ظ…ط±ظˆط± ط§ظ„ظ…ط¯ظٹط± ظٹط¬ط¨ ط£ظ„ط§ طھظ‚ظ„ ط¹ظ† 8 ط£ط­ط±ظپ.');
            }
            create_platform_tenant($pdo, $data, $superAdminId);
            $_SESSION['sa_success'] = 'طھظ… ط¥ظ†ط´ط§ط، ط§ظ„ظ…ط¤ط³ط³ط© ظˆطھظ‡ظٹط¦ط© ط¨ظٹط§ظ†ط§طھ ط§ظ„ظ…ط¯ظٹط± ط¨ظ†ط¬ط§ط­.';
        } catch (Throwable $e) {
            $_SESSION['sa_error'] = 'ظپط´ظ„ ط¥ظ†ط´ط§ط، ط§ظ„ظ…ط¤ط³ط³ط©: ' . $e->getMessage();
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

        try {
            if ($tenantId <= 0 || $data['name'] === '') {
                throw new InvalidArgumentException('ط¨ظٹط§ظ†ط§طھ ط§ظ„طھط¹ط¯ظٹظ„ ط؛ظٹط± ظ…ظƒطھظ…ظ„ط©.');
            }
            update_platform_tenant($pdo, $tenantId, $data, $superAdminId);
            $_SESSION['sa_success'] = 'طھظ… طھط­ط¯ظٹط« ط¨ظٹط§ظ†ط§طھ ط§ظ„ظ…ط¤ط³ط³ط© ط¨ظ†ط¬ط§ط­.';
        } catch (Throwable $e) {
            $_SESSION['sa_error'] = 'ظپط´ظ„ طھط­ط¯ظٹط« ط§ظ„ظ…ط¤ط³ط³ط©: ' . $e->getMessage();
        }

        header('Location: tenants.php?action=view&id=' . $tenantId);
        exit;
    }

    if ($action === 'suspend') {
        $tenantId = (int) ($_POST['tenant_id'] ?? 0);
        try {
            if ($tenantId <= 0) {
                throw new InvalidArgumentException('ظ…ط¹ط±ظپ ط§ظ„ظ…ط¤ط³ط³ط© ط؛ظٹط± طµط§ظ„ط­.');
            }
            suspend_platform_tenant($pdo, $tenantId, $superAdminId);
            $_SESSION['sa_success'] = 'طھظ… طھط¹ظ„ظٹظ‚ ط§ظ„ظ…ط¤ط³ط³ط© ط¨ظ†ط¬ط§ط­.';
        } catch (Throwable $e) {
            $_SESSION['sa_error'] = 'ظپط´ظ„ طھط¹ظ„ظٹظ‚ ط§ظ„ظ…ط¤ط³ط³ط©: ' . $e->getMessage();
        }
        header('Location: tenants.php');
        exit;
    }

    if ($action === 'activate') {
        $tenantId = (int) ($_POST['tenant_id'] ?? 0);
        try {
            if ($tenantId <= 0) {
                throw new InvalidArgumentException('ظ…ط¹ط±ظپ ط§ظ„ظ…ط¤ط³ط³ط© ط؛ظٹط± طµط§ظ„ط­.');
            }
            activate_platform_tenant($pdo, $tenantId, $superAdminId);
            $_SESSION['sa_success'] = 'طھظ… طھظپط¹ظٹظ„ ط§ظ„ظ…ط¤ط³ط³ط© ط¨ظ†ط¬ط§ط­.';
        } catch (Throwable $e) {
            $_SESSION['sa_error'] = 'ظپط´ظ„ طھظپط¹ظٹظ„ ط§ظ„ظ…ط¤ط³ط³ط©: ' . $e->getMessage();
        }
        header('Location: tenants.php');
        exit;
    }

    if ($action === 'delete') {
        $tenantId = (int) ($_POST['tenant_id'] ?? 0);
        try {
            if ($tenantId <= 0) {
                throw new InvalidArgumentException('ظ…ط¹ط±ظپ ط§ظ„ظ…ط¤ط³ط³ط© ط؛ظٹط± طµط§ظ„ط­.');
            }
            delete_platform_tenant($pdo, $tenantId, $superAdminId);
            $_SESSION['sa_success'] = 'طھظ… ط­ط°ظپ ط§ظ„ظ…ط¤ط³ط³ط© ظˆط¬ظ…ظٹط¹ ط¨ظٹط§ظ†ط§طھظ‡ط§.';
        } catch (Throwable $e) {
            $_SESSION['sa_error'] = 'ظپط´ظ„ ط­ط°ظپ ط§ظ„ظ…ط¤ط³ط³ط©: ' . $e->getMessage();
        }
        header('Location: tenants.php');
        exit;
    }
}

$filter = (string) ($_GET['filter'] ?? 'all');
$statusFilter = null;
if ($filter === 'active') {
    $statusFilter = 'active';
} elseif ($filter === 'suspended') {
    $statusFilter = 'suspended';
}

$tenants = $statusFilter ? get_all_platform_tenants($pdo, $statusFilter) : get_all_platform_tenants($pdo);
$viewTenant = null;
if ($action === 'view') {
    $viewTenant = get_platform_tenant_by_id($pdo, (int) ($_GET['id'] ?? 0));
    if ($viewTenant) {
        $viewTenant['stats'] = get_tenant_statistics($pdo, (int) $viewTenant['id']);
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0"><i class="bi bi-building me-2"></i>ط¥ط¯ط§ط±ط© ط§ظ„ظ…ط¤ط³ط³ط§طھ</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTenantModal">
        <i class="bi bi-plus-lg me-1"></i>ط¥ط¶ط§ظپط© ظ…ط¤ط³ط³ط©
    </button>
</div>

<div class="mb-4">
    <div class="btn-group" role="group">
        <a href="tenants.php" class="btn btn-outline-secondary <?= $filter === 'all' ? 'active' : '' ?>">ط§ظ„ظƒظ„</a>
        <a href="tenants.php?filter=active" class="btn btn-outline-success <?= $filter === 'active' ? 'active' : '' ?>">ط§ظ„ظ†ط´ط·ط©</a>
        <a href="tenants.php?filter=suspended" class="btn btn-outline-warning <?= $filter === 'suspended' ? 'active' : '' ?>">ط§ظ„ظ…ط¹ظ„ظ‚ط©</a>
    </div>
</div>

<?php if ($action === 'view' && $viewTenant): ?>
    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><?= htmlspecialchars((string) $viewTenant['name']) ?></h5>
                    <div class="d-flex gap-2">
                        <?php if (($viewTenant['status'] ?? '') === 'active'): ?>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="suspend">
                                <input type="hidden" name="tenant_id" value="<?= (int) $viewTenant['id'] ?>">
                                <button type="submit" class="btn btn-warning btn-sm" onclick="return confirm('طھط¹ظ„ظٹظ‚ ظ‡ط°ظ‡ ط§ظ„ظ…ط¤ط³ط³ط©طں');">
                                    <i class="bi bi-pause-fill"></i> طھط¹ظ„ظٹظ‚
                                </button>
                            </form>
                        <?php else: ?>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="activate">
                                <input type="hidden" name="tenant_id" value="<?= (int) $viewTenant['id'] ?>">
                                <button type="submit" class="btn btn-success btn-sm">
                                    <i class="bi bi-play-fill"></i> طھظپط¹ظٹظ„
                                </button>
                            </form>
                        <?php endif; ?>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editTenantModal">
                            <i class="bi bi-pencil"></i> طھط¹ط¯ظٹظ„
                        </button>
                        <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteTenantModal">
                            <i class="bi bi-trash"></i> ط­ط°ظپ
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>ط§ظ„ط¨ط±ظٹط¯:</strong> <?= htmlspecialchars((string) ($viewTenant['email'] ?? '-')) ?></p>
                            <p><strong>ط§ظ„ظ‡ط§طھظپ:</strong> <?= htmlspecialchars((string) ($viewTenant['phone'] ?? '-')) ?></p>
                            <p><strong>ط§ظ„ط¹ظ†ظˆط§ظ†:</strong> <?= htmlspecialchars((string) ($viewTenant['address'] ?? '-')) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>ط§ظ„ط¨ط§ظ‚ط©:</strong> <span class="badge bg-info"><?= htmlspecialchars((string) ($viewTenant['package'] ?? 'basic')) ?></span></p>
                            <p><strong>ط§ظ„ط§ط´طھط±ط§ظƒ:</strong> <?= htmlspecialchars((string) ($viewTenant['subscription_start'] ?? '-')) ?> ط¥ظ„ظ‰ <?= htmlspecialchars((string) ($viewTenant['subscription_end'] ?? '-')) ?></p>
                            <p><strong>ط§ظ„ط­ط§ظ„ط©:</strong>
                                <span class="badge <?= ($viewTenant['status'] ?? '') === 'active' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                    <?= ($viewTenant['status'] ?? '') === 'active' ? 'ظ†ط´ط·' : 'ظ…ط¹ظ„ظ‚' ?>
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><h5 class="mb-0">ط¥ط­طµط§ط¦ظٹط§طھ ط§ظ„ظ…ط¤ط³ط³ط©</h5></div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-3"><div class="h4"><?= (int) ($viewTenant['stats']['users_count'] ?? 0) ?></div><small class="text-muted">ط§ظ„ظ…ط³طھط®ط¯ظ…ظˆظ†</small></div>
                        <div class="col-3"><div class="h4"><?= (int) ($viewTenant['stats']['employees_count'] ?? 0) ?></div><small class="text-muted">ط§ظ„ظ…ظˆط¸ظپظˆظ†</small></div>
                        <div class="col-3"><div class="h4"><?= (int) ($viewTenant['stats']['customers_count'] ?? 0) ?></div><small class="text-muted">ط§ظ„ط¹ظ…ظ„ط§ط،</small></div>
                        <div class="col-3"><div class="h4"><?= (int) ($viewTenant['stats']['invoices_count'] ?? 0) ?></div><small class="text-muted">ط§ظ„ظپظˆط§طھظٹط±</small></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white"><h6 class="mb-0">ط§ظ„ط­ط¯ظˆط¯</h6></div>
                <div class="card-body">
                    <p><strong>ط§ظ„ط­ط¯ ط§ظ„ط£ظ‚طµظ‰ ظ„ظ„ظ…ط³طھط®ط¯ظ…ظٹظ†:</strong> <?= (int) ($viewTenant['max_users'] ?? 0) ?></p>
                    <p><strong>ظ…ط³ط§ط­ط© ط§ظ„طھط®ط²ظٹظ†:</strong> <?= (int) ($viewTenant['max_storage_mb'] ?? 0) ?> MB</p>
                    <p><strong>API:</strong> <?= !empty($viewTenant['allow_api_access']) ? 'ظ…ظپط¹ظ‘ظ„' : 'ط؛ظٹط± ظ…ظپط¹ظ‘ظ„' ?></p>
                </div>
            </div>
            <a href="tenants.php" class="btn btn-outline-secondary w-100"><i class="bi bi-arrow-right"></i> ط§ظ„ط¹ظˆط¯ط© ظ„ظ„ظ‚ط§ط¦ظ…ط©</a>
        </div>
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ط§ظ„ط§ط³ظ…</th>
                        <th>ط§ظ„ط¨ط§ظ‚ط©</th>
                        <th>ط§ظ„ط­ط§ظ„ط©</th>
                        <th>ط§ظ„ظ…ط³طھط®ط¯ظ…ظˆظ†</th>
                        <th>ط§ظ„ظپظˆط§طھظٹط±</th>
                        <th>طھط§ط±ظٹط® ط§ظ„ط¥ظ†ط´ط§ط،</th>
                        <th>ط¥ط¬ط±ط§ط،ط§طھ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tenants as $tenant): ?>
                        <?php $tenantStats = get_tenant_statistics($pdo, (int) $tenant['id']); ?>
                        <tr>
                            <td><a href="tenants.php?action=view&id=<?= (int) $tenant['id'] ?>"><?= htmlspecialchars((string) $tenant['name']) ?></a></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars((string) ($tenant['package'] ?? 'basic')) ?></span></td>
                            <td>
                                <span class="badge <?= ($tenant['status'] ?? '') === 'active' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                    <?= ($tenant['status'] ?? '') === 'active' ? 'ظ†ط´ط·' : 'ظ…ط¹ظ„ظ‚' ?>
                                </span>
                            </td>
                            <td><?= (int) $tenantStats['users_count'] ?></td>
                            <td><?= (int) $tenantStats['invoices_count'] ?></td>
                            <td><?= htmlspecialchars((string) ($tenant['created_at'] ?? '-')) ?></td>
                            <td>
                                <a href="tenants.php?action=view&id=<?= (int) $tenant['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$tenants): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">ظ„ط§ طھظˆط¬ط¯ ظ…ط¤ط³ط³ط§طھ ط­ط§ظ„ظٹط§ظ‹.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="modal fade" id="addTenantModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">ط¥ط¶ط§ظپط© ظ…ط¤ط³ط³ط© ط¬ط¯ظٹط¯ط©</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">
                    <h6 class="mb-3 text-primary border-bottom pb-2">ط¨ظٹط§ظ†ط§طھ ط§ظ„ظ…ط¤ط³ط³ط©</h6>
                    <div class="mb-3">
                        <label class="form-label">ط§ط³ظ… ط§ظ„ظ…ط¤ط³ط³ط© *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">ط§ظ„ط¨ط±ظٹط¯ ط§ظ„ط¥ظ„ظƒطھط±ظˆظ†ظٹ</label><input type="email" name="email" class="form-control"></div>
                        <div class="col-md-6 mb-3"><label class="form-label">ط§ظ„ظ‡ط§طھظپ</label><input type="text" name="phone" class="form-control"></div>
                    </div>
                    <div class="mb-3"><label class="form-label">ط§ظ„ط¹ظ†ظˆط§ظ†</label><textarea name="address" class="form-control" rows="2"></textarea></div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">ط§ظ„ط¨ط§ظ‚ط©</label>
                            <select name="package" class="form-select">
                                <option value="basic">ط£ط³ط§ط³ظٹط©</option>
                                <option value="standard">ظ‚ظٹط§ط³ظٹط©</option>
                                <option value="premium">ظ…ظ…ظٹط²ط©</option>
                                <option value="enterprise">ظ…ط¤ط³ط³ظٹط©</option>
                            </select>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">ط­ط¯ ط§ظ„ظ…ط³طھط®ط¯ظ…ظٹظ†</label>
                            <input type="number" name="max_users" class="form-control" value="5" min="1">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3"><label class="form-label">ط¨ط¯ط§ظٹط© ط§ظ„ط§ط´طھط±ط§ظƒ</label><input type="date" name="subscription_start" class="form-control" value="<?= date('Y-m-d') ?>"></div>
                        <div class="col-6 mb-3"><label class="form-label">ظ†ظ‡ط§ظٹط© ط§ظ„ط§ط´طھط±ط§ظƒ</label><input type="date" name="subscription_end" class="form-control" value="<?= date('Y-m-d', strtotime('+1 year')) ?>"></div>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="allow_api_access" value="1">
                        <label class="form-check-label">تفعيل API (Power Automate)</label>
                    </div>
                    
                    <h6 class="mb-3 text-primary border-bottom pb-2 mt-4">ط¨ظٹط§ظ†ط§طھ ظ…ط¯ظٹط± ط§ظ„ظ…ط¤ط³ط³ط©</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">ط§ط³ظ… ط§ظ„ظ…ط³طھط®ط¯ظ… ظ„ظ„ظ…ط¯ظٹط± *</label>
                            <input type="text" name="admin_username" class="form-control" required dir="ltr" placeholder="admin">
                            <small class="text-muted">ظٹظڈط³طھط®ط¯ظ… ظ„طھط³ط¬ظٹظ„ ط§ظ„ط¯ط®ظˆظ„</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">ط§ظ„ط§ط³ظ… ط§ظ„ظƒط§ظ…ظ„</label>
                            <input type="text" name="admin_full_name" class="form-control" dir="ltr" placeholder="ظ…ط¯ظٹط± ط§ظ„ظ†ط¸ط§ظ…">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">ط¨ط±ظٹط¯ ط§ظ„ظ…ط¯ظٹط± ط§ظ„ط¥ظ„ظƒطھط±ظˆظ†ظٹ</label>
                            <input type="email" name="admin_email" class="form-control" dir="ltr">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">ظƒظ„ظ…ط© ط§ظ„ظ…ط±ظˆط± *</label>
                            <input type="password" name="admin_password" class="form-control" required minlength="8" dir="ltr">
                            <small class="text-muted">8 ط£ط­ط±ظپ ط¹ظ„ظ‰ ط§ظ„ط£ظ‚ظ„</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ط¥ظ„ط؛ط§ط،</button>
                    <button type="submit" class="btn btn-primary">ط¥ظ†ط´ط§ط، ط§ظ„ظ…ط¤ط³ط³ط©</button>
                </div>
            </form>
        </div>
    </div>
</div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">
                    <div class="mb-3">
                        <label class="form-label">ط§ط³ظ… ط§ظ„ظ…ط¤ط³ط³ط© *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3"><label class="form-label">ط§ظ„ط¨ط±ظٹط¯ ط§ظ„ط¥ظ„ظƒطھط±ظˆظ†ظٹ</label><input type="email" name="email" class="form-control"></div>
                    <div class="mb-3"><label class="form-label">ط§ظ„ظ‡ط§طھظپ</label><input type="text" name="phone" class="form-control"></div>
                    <div class="mb-3"><label class="form-label">ط§ظ„ط¹ظ†ظˆط§ظ†</label><textarea name="address" class="form-control" rows="2"></textarea></div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">ط§ظ„ط¨ط§ظ‚ط©</label>
                            <select name="package" class="form-select">
                                <option value="basic">ط£ط³ط§ط³ظٹط©</option>
                                <option value="standard">ظ‚ظٹط§ط³ظٹط©</option>
                                <option value="premium">ظ…ظ…ظٹط²ط©</option>
                                <option value="enterprise">ظ…ط¤ط³ط³ظٹط©</option>
                            </select>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">ط­ط¯ ط§ظ„ظ…ط³طھط®ط¯ظ…ظٹظ†</label>
                            <input type="number" name="max_users" class="form-control" value="5" min="1">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3"><label class="form-label">ط¨ط¯ط§ظٹط© ط§ظ„ط§ط´طھط±ط§ظƒ</label><input type="date" name="subscription_start" class="form-control" value="<?= date('Y-m-d') ?>"></div>
                        <div class="col-6 mb-3"><label class="form-label">ظ†ظ‡ط§ظٹط© ط§ظ„ط§ط´طھط±ط§ظƒ</label><input type="date" name="subscription_end" class="form-control" value="<?= date('Y-m-d', strtotime('+1 year')) ?>"></div>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="allow_api_access" value="1">
                        <label class="form-check-label">تفعيل API (Power Automate)</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ط¥ظ„ط؛ط§ط،</button>
                    <button type="submit" class="btn btn-primary">ط¥ظ†ط´ط§ط،</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($action === 'view' && $viewTenant): ?>
<div class="modal fade" id="editTenantModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">طھط¹ط¯ظٹظ„ ط§ظ„ظ…ط¤ط³ط³ط©</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="tenant_id" value="<?= (int) $viewTenant['id'] ?>">
                    <div class="mb-3"><label class="form-label">ط§ط³ظ… ط§ظ„ظ…ط¤ط³ط³ط© *</label><input type="text" name="name" class="form-control" value="<?= htmlspecialchars((string) $viewTenant['name']) ?>" required></div>
                    <div class="mb-3"><label class="form-label">ط§ظ„ط¨ط±ظٹط¯ ط§ظ„ط¥ظ„ظƒطھط±ظˆظ†ظٹ</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars((string) ($viewTenant['email'] ?? '')) ?>"></div>
                    <div class="mb-3"><label class="form-label">ط§ظ„ظ‡ط§طھظپ</label><input type="text" name="phone" class="form-control" value="<?= htmlspecialchars((string) ($viewTenant['phone'] ?? '')) ?>"></div>
                    <div class="mb-3"><label class="form-label">ط§ظ„ط¹ظ†ظˆط§ظ†</label><textarea name="address" class="form-control" rows="2"><?= htmlspecialchars((string) ($viewTenant['address'] ?? '')) ?></textarea></div>
                    <div class="mb-3">
                        <label class="form-label">ط§ظ„ط­ط§ظ„ط©</label>
                        <select name="status" class="form-select">
                            <option value="active" <?= ($viewTenant['status'] ?? '') === 'active' ? 'selected' : '' ?>>ظ†ط´ط·</option>
                            <option value="suspended" <?= ($viewTenant['status'] ?? '') === 'suspended' ? 'selected' : '' ?>>ظ…ط¹ظ„ظ‚</option>
                        </select>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="allow_api_access" value="1" <?= !empty($viewTenant['allow_api_access']) ? 'checked' : '' ?>>
                        <label class="form-check-label">تفعيل API (Power Automate)</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ط¥ظ„ط؛ط§ط،</button>
                    <button type="submit" class="btn btn-primary">ط­ظپط¸</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteTenantModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-danger">ط­ط°ظپ ط§ظ„ظ…ط¤ط³ط³ط©</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-danger mb-0">ط³ظٹطھظ… ط­ط°ظپ ط§ظ„ظ…ط¤ط³ط³ط© ظˆط¬ظ…ظٹط¹ ط¨ظٹط§ظ†ط§طھظ‡ط§ ط¨ط´ظƒظ„ ظ†ظ‡ط§ط¦ظٹ.</p>
            </div>
            <form method="POST">
                <div class="modal-footer">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="tenant_id" value="<?= (int) $viewTenant['id'] ?>">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ط¥ظ„ط؛ط§ط،</button>
                    <button type="submit" class="btn btn-danger" onclick="return confirm('طھط£ظƒظٹط¯ ط­ط°ظپ ط§ظ„ظ…ط¤ط³ط³ط©طں');">ط­ط°ظپ ظ†ظ‡ط§ط¦ظٹ</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>

