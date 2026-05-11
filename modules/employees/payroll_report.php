<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';
require_once '../../includes/report_print.php';

require_permission('employees');

$page_title = 'تقارير رواتب الموظفين';
$fromMonth = trim((string) ($_GET['from_month'] ?? date('Y-m', strtotime('first day of january this year'))));
$toMonth = trim((string) ($_GET['to_month'] ?? date('Y-m')));
$selectedEmployeeId = (int) ($_GET['employee_id'] ?? 0);
$tenantId = current_tenant_id();
$isPrintMode = is_report_print_mode();
$isCompact = isset($_GET['compact']) && $_GET['compact'] === '1';

if (!preg_match('/^\d{4}-\d{2}$/', $fromMonth)) {
    $fromMonth = date('Y-m', strtotime('first day of january this year'));
}
if (!preg_match('/^\d{4}-\d{2}$/', $toMonth)) {
    $toMonth = date('Y-m');
}
if ($fromMonth > $toMonth) {
    [$fromMonth, $toMonth] = [$toMonth, $fromMonth];
}

$employees = [];
$monthlyRows = [];
$detailsRows = [];
$totals = [
    'base_salary_amount' => 0.0,
    'commission_amount' => 0.0,
    'manual_adjustment_amount' => 0.0,
    'advances_deducted' => 0.0,
    'penalties_deducted' => 0.0,
    'gross_amount' => 0.0,
    'actual_paid_amount' => 0.0,
    'remaining_amount' => 0.0,
    'employees_count' => 0,
    'payments_count' => 0,
];

try {
    if (!table_exists($pdo, 'employee_salary_payments')) {
        throw new RuntimeException('يلزم تنفيذ تحديث قاعدة البيانات الخاص بالرواتب أولاً.');
    }

    $employeeSql = 'SELECT id, name FROM employees';
    if (table_has_tenant($pdo, 'employees')) {
        $employeeSql .= ' WHERE tenant_id = ' . (int) $tenantId;
    }
    $employeeSql .= ' ORDER BY name';
    $employees = $pdo->query($employeeSql)->fetchAll();

    $penaltiesExpr = column_exists($pdo, 'employee_salary_payments', 'penalties_deducted') ? 'sp.penalties_deducted' : '0';
    $actualPaidExpr = column_exists($pdo, 'employee_salary_payments', 'actual_paid_amount') ? 'sp.actual_paid_amount' : 'sp.net_amount';
    $remainingExpr = column_exists($pdo, 'employee_salary_payments', 'remaining_amount') ? 'sp.remaining_amount' : '0';
    $manualAdjustmentExpr = column_exists($pdo, 'employee_salary_payments', 'manual_adjustment_amount') ? 'sp.manual_adjustment_amount' : '0';

    $filterSql = " FROM employee_salary_payments sp
        INNER JOIN employees e ON e.id = sp.employee_id";
    if (table_has_tenant($pdo, 'employees')) {
        $filterSql .= ' AND e.tenant_id = ' . (int) $tenantId;
    }
    $filterSql .= "
        WHERE COALESCE(sp.is_void, 0) = 0
          AND sp.payroll_month BETWEEN ? AND ?";
    if (table_has_tenant($pdo, 'employee_salary_payments')) {
        $filterSql .= ' AND sp.tenant_id = ' . (int) $tenantId;
    }
    $filterParams = [$fromMonth, $toMonth];

    if ($selectedEmployeeId > 0) {
        $filterSql .= ' AND sp.employee_id = ?';
        $filterParams[] = $selectedEmployeeId;
    }

    $monthlyStmt = $pdo->prepare("
        SELECT
            sp.payroll_month,
            COUNT(*) AS payments_count,
            COUNT(DISTINCT sp.employee_id) AS employees_count,
            COALESCE(SUM(sp.base_salary_amount), 0) AS base_salary_amount,
            COALESCE(SUM(sp.commission_amount), 0) AS commission_amount,
            COALESCE(SUM({$manualAdjustmentExpr}), 0) AS manual_adjustment_amount,
            COALESCE(SUM(sp.advances_deducted), 0) AS advances_deducted,
            COALESCE(SUM({$penaltiesExpr}), 0) AS penalties_deducted,
            COALESCE(SUM(sp.gross_amount), 0) AS gross_amount,
            COALESCE(SUM({$actualPaidExpr}), 0) AS actual_paid_amount,
            COALESCE(SUM({$remainingExpr}), 0) AS remaining_amount
        {$filterSql}
        GROUP BY sp.payroll_month
        ORDER BY sp.payroll_month DESC
    ");
    $monthlyStmt->execute($filterParams);
    $monthlyRows = $monthlyStmt->fetchAll() ?: [];

    $detailsStmt = $pdo->prepare("
        SELECT
            sp.payroll_month,
            sp.payroll_number,
            e.name AS employee_name,
            sp.base_salary_amount,
            sp.commission_amount,
            {$manualAdjustmentExpr} AS manual_adjustment_amount,
            sp.advances_deducted,
            {$penaltiesExpr} AS penalties_deducted,
            sp.gross_amount,
            {$actualPaidExpr} AS actual_paid_amount,
            {$remainingExpr} AS remaining_amount,
            sp.created_at
        {$filterSql}
        ORDER BY sp.payroll_month DESC, e.name ASC, sp.created_at DESC
    ");
    $detailsStmt->execute($filterParams);
    $detailsRows = $detailsStmt->fetchAll() ?: [];

    foreach ($monthlyRows as $row) {
        $totals['base_salary_amount'] += (float) $row['base_salary_amount'];
        $totals['commission_amount'] += (float) $row['commission_amount'];
        $totals['manual_adjustment_amount'] += (float) $row['manual_adjustment_amount'];
        $totals['advances_deducted'] += (float) $row['advances_deducted'];
        $totals['penalties_deducted'] += (float) $row['penalties_deducted'];
        $totals['gross_amount'] += (float) $row['gross_amount'];
        $totals['actual_paid_amount'] += (float) $row['actual_paid_amount'];
        $totals['remaining_amount'] += (float) $row['remaining_amount'];
        $totals['employees_count'] = max($totals['employees_count'], (int) $row['employees_count']);
        $totals['payments_count'] += (int) $row['payments_count'];
    }
} catch (Throwable $e) {
    $error_message = $e->getMessage();
}

$employeeNameMap = [];
foreach ($employees as $employee) {
    $employeeNameMap[(int) $employee['id']] = $employee['name'];
}

$reportSubtitle = 'الفترة من ' . $fromMonth . ' إلى ' . $toMonth . ($selectedEmployeeId > 0 && isset($employeeNameMap[$selectedEmployeeId]) ? ' | الموظف: ' . $employeeNameMap[$selectedEmployeeId] : ' | جميع الموظفين');

if ($isPrintMode) {
    render_report_print_header($page_title, $reportSubtitle, ['compact' => $isCompact]);
} else {
    include '../../includes/header.php';
}
?>
<?php if ($isPrintMode): ?>
<div class="report-pro">
    <?php if (!$isCompact): ?>
    <section class="report-pro__hero">
        <div class="report-pro__hero-inner">
            <div class="report-pro__hero-main">
                <div class="report-pro__eyebrow">ملخص شهري</div>
                <h2 class="report-pro__hero-title">تقارير رواتب الموظفين</h2>
                <p class="report-pro__hero-copy">تقرير مجمع يوضح عن كل شهر إجمالي الرواتب الأساسية والعمولات والتعديلات والخصومات والمدفوع والمتبقي.</p>
            </div>
            <div class="report-pro__hero-side">
                <div class="report-pro__side-card"><div class="report-pro__side-label">من شهر</div><div class="report-pro__side-value" style="font-size:16px;"><?= htmlspecialchars($fromMonth) ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">إلى شهر</div><div class="report-pro__side-value" style="font-size:16px;"><?= htmlspecialchars($toMonth) ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">إجمالي المدفوع</div><div class="report-pro__side-value" style="font-size:16px;"><?= number_format($totals['actual_paid_amount'], 2) ?> ر.س</div></div>
            </div>
        </div>
    </section>
    <section class="report-pro__stats">
        <div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي الأساسي</div><div class="report-pro__stat-value"><?= number_format($totals['base_salary_amount'], 2) ?> ر.س</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي العمولات</div><div class="report-pro__stat-value"><?= number_format($totals['commission_amount'], 2) ?> ر.س</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي الخصومات</div><div class="report-pro__stat-value report-pro__stat-value--danger"><?= number_format($totals['advances_deducted'] + $totals['penalties_deducted'], 2) ?> ر.س</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">المتبقي غير المسلم</div><div class="report-pro__stat-value"><?= number_format($totals['remaining_amount'], 2) ?> ر.س</div></div>
    </section>
    <?php endif; ?>
    <section class="report-pro__section">
        <div class="report-pro__section-head"><h3 class="report-pro__section-title">الملخص الشهري</h3><div class="report-pro__section-hint">إجماليات كل شهر</div></div>
        <div class="report-pro__table-wrap">
            <?php if ($monthlyRows): ?>
                <table class="report-pro__table">
                    <thead><tr><th>الشهر</th><th>عدد الموظفين</th><th>عدد عمليات الصرف</th><th>الرواتب الأساسية</th><th>العمولات</th><th>التعديلات</th><th>خصم السلف</th><th>خصم الغرامات</th><th>إجمالي المستحق</th><th>المدفوع</th><th>المتبقي</th></tr></thead>
                    <tbody>
                        <?php foreach ($monthlyRows as $row): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['payroll_month']) ?></strong></td>
                                <td><?= (int) $row['employees_count'] ?></td>
                                <td><?= (int) $row['payments_count'] ?></td>
                                <td><?= number_format((float) $row['base_salary_amount'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['commission_amount'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['manual_adjustment_amount'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['advances_deducted'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['penalties_deducted'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['gross_amount'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['actual_paid_amount'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['remaining_amount'], 2) ?> ر.س</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="report-pro__note">لا توجد رواتب مصروفة في الفترة المحددة.</div>
            <?php endif; ?>
        </div>
    </section>
    
    <?php if ($detailsRows && !$isCompact): ?>
    <section class="report-pro__section">
        <div class="report-pro__section-head"><h3 class="report-pro__section-title">تفاصيل صرف الرواتب</h3><div class="report-pro__section-hint">تفاصيل كل عملية صرف</div></div>
        <div class="report-pro__table-wrap">
            <?php if ($detailsRows): ?>
                <table class="report-pro__table">
                    <thead><tr><th>الشهر</th><th>رقم الصرف</th><th>الموظف</th><th>الأساسي</th><th>العمولة</th><th>التعديل</th><th>خصم السلف</th><th>خصم الغرامات</th><th>المستحق</th><th>المدفوع</th><th>المتبقي</th></tr></thead>
                    <tbody>
                        <?php foreach ($detailsRows as $row): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['payroll_month']) ?></strong></td>
                                <td><?= htmlspecialchars($row['payroll_number']) ?></td>
                                <td><?= htmlspecialchars($row['employee_name']) ?></td>
                                <td><?= number_format((float) $row['base_salary_amount'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['commission_amount'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['manual_adjustment_amount'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['advances_deducted'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['penalties_deducted'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['gross_amount'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['actual_paid_amount'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['remaining_amount'], 2) ?> ر.س</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="container-fluid">
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">من شهر</label>
                    <input type="month" class="form-control" name="from_month" value="<?= htmlspecialchars($fromMonth) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">إلى شهر</label>
                    <input type="month" class="form-control" name="to_month" value="<?= htmlspecialchars($toMonth) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">الموظف</label>
                    <select class="form-select" name="employee_id">
                        <option value="">جميع الموظفين</option>
                        <?php foreach ($employees as $employee): ?>
                            <option value="<?= (int) $employee['id'] ?>" <?= $selectedEmployeeId === (int) $employee['id'] ? 'selected' : '' ?>><?= htmlspecialchars($employee['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-primary">تحديث</button>
                </div>
                <div class="col-md-2 d-grid">
                    <a class="btn btn-outline-success" href="<?= htmlspecialchars(report_print_url(['compact' => '1'])) ?>" target="_blank">طباعة (مضغوط)</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="h3"><?= number_format($totals['gross_amount'], 2) ?></div><small>إجمالي المستحق</small></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="h3 text-warning"><?= number_format($totals['commission_amount'], 2) ?></div><small>إجمالي العمولات</small></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="h3 text-danger"><?= number_format($totals['advances_deducted'] + $totals['penalties_deducted'], 2) ?></div><small>إجمالي الخصومات</small></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="h3 text-success"><?= number_format($totals['actual_paid_amount'], 2) ?></div><small>إجمالي المدفوع فعليًا</small></div></div></div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>الملخص الشهري للرواتب</span>
            <small class="text-muted">يعرض نتائج كل شهر على حدة</small>
        </div>
        <div class="card-body">
            <?php if ($monthlyRows): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>الشهر</th>
                                <th>عدد الموظفين</th>
                                <th>عدد عمليات الصرف</th>
                                <th>الرواتب الأساسية</th>
                                <th>العمولات</th>
                                <th>التعديلات</th>
                                <th>خصم السلف</th>
                                <th>خصم الغرامات</th>
                                <th>إجمالي المستحق</th>
                                <th>المدفوع</th>
                                <th>المتبقي</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($monthlyRows as $row): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row['payroll_month']) ?></strong></td>
                                    <td><?= (int) $row['employees_count'] ?></td>
                                    <td><?= (int) $row['payments_count'] ?></td>
                                    <td><?= number_format((float) $row['base_salary_amount'], 2) ?> ر.س</td>
                                    <td><?= number_format((float) $row['commission_amount'], 2) ?> ر.س</td>
                                    <td><?= number_format((float) $row['manual_adjustment_amount'], 2) ?> ر.س</td>
                                    <td class="text-danger"><?= number_format((float) $row['advances_deducted'], 2) ?> ر.س</td>
                                    <td class="text-danger"><?= number_format((float) $row['penalties_deducted'], 2) ?> ر.س</td>
                                    <td class="fw-bold"><?= number_format((float) $row['gross_amount'], 2) ?> ر.س</td>
                                    <td class="text-success fw-bold"><?= number_format((float) $row['actual_paid_amount'], 2) ?> ر.س</td>
                                    <td><?= number_format((float) $row['remaining_amount'], 2) ?> ر.س</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-4">لا توجد رواتب مصروفة ضمن الفترة المحددة.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>تفاصيل صرف الرواتب</span>
            <a class="btn btn-outline-primary btn-sm" href="payroll.php?month=<?= urlencode($toMonth) ?>">الانتقال إلى شاشة الصرف</a>
        </div>
        <div class="card-body">
            <?php if ($detailsRows): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>الشهر</th>
                                <th>رقم الصرف</th>
                                <th>الموظف</th>
                                <th>الأساسي</th>
                                <th>العمولة</th>
                                <th>التعديل</th>
                                <th>خصم السلف</th>
                                <th>خصم الغرامات</th>
                                <th>المستحق</th>
                                <th>المدفوع</th>
                                <th>المتبقي</th>
                                <th>تاريخ التسجيل</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($detailsRows as $row): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row['payroll_month']) ?></strong></td>
                                    <td><?= htmlspecialchars($row['payroll_number']) ?></td>
                                    <td><?= htmlspecialchars($row['employee_name']) ?></td>
                                    <td><?= number_format((float) $row['base_salary_amount'], 2) ?> ر.س</td>
                                    <td><?= number_format((float) $row['commission_amount'], 2) ?> ر.س</td>
                                    <td><?= number_format((float) $row['manual_adjustment_amount'], 2) ?> ر.س</td>
                                    <td class="text-danger"><?= number_format((float) $row['advances_deducted'], 2) ?> ر.س</td>
                                    <td class="text-danger"><?= number_format((float) $row['penalties_deducted'], 2) ?> ر.س</td>
                                    <td><?= number_format((float) $row['gross_amount'], 2) ?> ر.س</td>
                                    <td class="text-success fw-bold"><?= number_format((float) $row['actual_paid_amount'], 2) ?> ر.س</td>
                                    <td><?= number_format((float) $row['remaining_amount'], 2) ?> ر.س</td>
                                    <td><?= htmlspecialchars($row['created_at']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-4">لا توجد تفاصيل صرف رواتب ضمن هذه الفترة.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>
<?php
if ($isPrintMode) {
    render_report_print_footer(true, ['compact' => $isCompact]);
} else {
    include '../../includes/footer.php';
}
?>
