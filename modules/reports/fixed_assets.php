<?php

require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/report_print.php';

require_permission('reports');

$page_title = 'تقرير الأصول الثابتة';
$tenantId = current_tenant_id();
$isPrintMode = is_report_print_mode();
$dateTo = $_GET['date_to'] ?? date('Y-m-d');

$summary = [
    'total_assets' => 0,
    'purchase_cost' => 0.0,
    'accumulated_depreciation' => 0.0,
    'net_book_value' => 0.0,
    'disposed_assets' => 0,
];
$assets = [];

try {
    $summarySql = "
        SELECT
            COUNT(*) AS total_assets,
            COALESCE(SUM(purchase_cost), 0) AS purchase_cost,
            COALESCE(SUM(accumulated_depreciation), 0) AS accumulated_depreciation,
            COALESCE(SUM(net_book_value), 0) AS net_book_value,
            COALESCE(SUM(CASE WHEN disposed = 1 THEN 1 ELSE 0 END), 0) AS disposed_assets
        FROM fixed_assets
        WHERE is_active = 1
    ";
    $summaryParams = [];
    if (table_has_tenant($pdo, 'fixed_assets')) {
        $summarySql .= ' AND tenant_id = ?';
        $summaryParams[] = $tenantId;
    }
    $summaryStmt = $pdo->prepare($summarySql);
    $summaryStmt->execute($summaryParams);
    $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC) ?: $summary;

    $categoryJoin = 'LEFT JOIN fixed_asset_categories fac ON fac.id = fa.category_id';
    if (table_has_tenant($pdo, 'fixed_asset_categories') && table_has_tenant($pdo, 'fixed_assets')) {
        $categoryJoin .= ' AND (fac.tenant_id = fa.tenant_id OR fac.tenant_id = 1)';
    }
    $employeeJoin = 'LEFT JOIN employees emp ON emp.id = fa.custodian_id';
    if (table_has_tenant($pdo, 'employees') && table_has_tenant($pdo, 'fixed_assets')) {
        $employeeJoin .= ' AND (emp.tenant_id = fa.tenant_id OR emp.tenant_id = 1)';
    }
    $assetsSql = "
        SELECT fa.*, fac.name AS category_name, emp.name AS custodian_name
        FROM fixed_assets fa
        {$categoryJoin}
        {$employeeJoin}
        WHERE fa.is_active = 1
    ";
    $assetsParams = [];
    if (table_has_tenant($pdo, 'fixed_assets')) {
        $assetsSql .= ' AND fa.tenant_id = ?';
        $assetsParams[] = $tenantId;
    }
    $assetsSql .= ' ORDER BY fa.asset_code ASC';
    $assetsStmt = $pdo->prepare($assetsSql);
    $assetsStmt->execute($assetsParams);
    $assets = $assetsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $error_message = $e->getMessage();
}

$printSubtitle = 'حتى تاريخ ' . $dateTo;
if ($isPrintMode) {
    render_report_print_header($page_title, $printSubtitle, [
        'compact' => true,
        'page_margin' => '5mm',
        'show_toolbar' => false,
        'pdf_filename' => 'fixed-assets-' . date('Ymd-His') . '.pdf',
    ]);
} else {
    include '../../includes/header.php';
}
?>
<?php if (!$isPrintMode): ?>
<div class="container-fluid">
    <div class="card mb-4">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-1">تقرير الأصول الثابتة</h5>
                <div class="text-muted">ملخص سريع للتكلفة، الإهلاك، والقيمة الدفترية الحالية.</div>
            </div>
            <a class="btn btn-outline-success" href="?print=1" target="_blank">طباعة</a>
        </div>
    </div>
<?php endif; ?>

<?php if (!empty($error_message)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars((string) $error_message); ?></div>
<?php endif; ?>

<div class="<?php echo $isPrintMode ? 'report-pro' : ''; ?>">
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body"><div class="text-muted">عدد الأصول</div><div class="h3 mb-0"><?php echo (int) ($summary['total_assets'] ?? 0); ?></div></div></div>
        </div>
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body"><div class="text-muted">إجمالي التكلفة</div><div class="h3 mb-0"><?php echo number_format((float) ($summary['purchase_cost'] ?? 0), 2); ?></div></div></div>
        </div>
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body"><div class="text-muted">مجمع الإهلاك</div><div class="h3 mb-0"><?php echo number_format((float) ($summary['accumulated_depreciation'] ?? 0), 2); ?></div></div></div>
        </div>
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body"><div class="text-muted">الرصيد الدفتري</div><div class="h3 mb-0"><?php echo number_format((float) ($summary['net_book_value'] ?? 0), 2); ?></div></div></div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">سجل الأصول</div>
        <div class="card-body">
            <?php if ($assets): ?>
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>الكود</th>
                                <th>الأصل</th>
                                <th>الفئة</th>
                                <th>التكلفة</th>
                                <th>مجمع الإهلاك</th>
                                <th>الرصيد الدفتري</th>
                                <th>المسؤول</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assets as $asset): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars((string) $asset['asset_code']); ?></td>
                                    <td><?php echo htmlspecialchars((string) $asset['asset_name']); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($asset['category_name'] ?? '-')); ?></td>
                                    <td><?php echo number_format((float) $asset['purchase_cost'], 2); ?></td>
                                    <td><?php echo number_format((float) $asset['accumulated_depreciation'], 2); ?></td>
                                    <td><?php echo number_format((float) $asset['net_book_value'], 2); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($asset['custodian_name'] ?? '-')); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-muted">لا توجد أصول ثابتة ضمن البيانات الحالية.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php if (!$isPrintMode): ?></div><?php endif; ?>
<?php if ($isPrintMode): render_report_print_footer(); else: include '../../includes/footer.php'; endif; ?>
