<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';
require_once '../../includes/report_print.php';

require_permission('reports');

$page_title = 'تقرير الرواتب الشهرية';
$fromMonth = trim((string) ($_GET['from_month'] ?? date('Y-m')));
$toMonth = trim((string) ($_GET['to_month'] ?? $fromMonth));
$selectedEmployeeId = (int) ($_GET['employee_id'] ?? 0);
$tenantId = current_tenant_id();
$isPrintMode = is_report_print_mode();

if (!preg_match('/^\d{4}-\d{2}$/', $fromMonth)) {
    $fromMonth = date('Y-m');
}
if (!preg_match('/^\d{4}-\d{2}$/', $toMonth)) {
    $toMonth = $fromMonth;
}
if ($fromMonth > $toMonth) {
    [$fromMonth, $toMonth] = [$toMonth, $fromMonth];
}

$periodStart = $fromMonth . '-01';
$periodEnd = date('Y-m-t', strtotime($toMonth . '-01'));
$employees = [];
$summaryRows = [];
$paymentRows = [];
$totals = [
    'gross_amount' => 0.0,
    'advances_deducted' => 0.0,
    'penalties_deducted' => 0.0,
    'actual_paid_amount' => 0.0,
    'remaining_amount' => 0.0,
    'employees_count' => 0,
    'payments_count' => 0,
];

try {
    if (!table_exists($pdo, 'employee_salary_payments')) {
        throw new RuntimeException('يلزم تنفيذ تحديث قاعدة البيانات الخاص بصرف الرواتب أولاً.');
    }

    $employeeSql = 'SELECT id, name FROM employees';
    if (table_has_tenant($pdo, 'employees')) {
        $employeeSql .= ' WHERE tenant_id = ' . (int) $tenantId;
    }
    $employeeSql .= ' ORDER BY name';
    $employees = $pdo->query($employeeSql)->fetchAll();

    $actualPaidExpr = column_exists($pdo, 'employee_salary_payments', 'actual_paid_amount') ? 'sp.actual_paid_amount' : 'sp.net_amount';
    $remainingExpr = column_exists($pdo, 'employee_salary_payments', 'remaining_amount') ? 'sp.remaining_amount' : '0';
    $penaltiesExpr = column_exists($pdo, 'employee_salary_payments', 'penalties_deducted') ? 'sp.penalties_deducted' : '0';

    $filterSql = " FROM employee_salary_payments sp
        INNER JOIN employees e ON e.id = sp.employee_id";
    if (table_has_tenant($pdo, 'employees')) {
        $filterSql .= ' AND e.tenant_id = ' . (int) $tenantId;
    }
    $filterSql .= "
        LEFT JOIN users u ON u.id = sp.paid_by";
    if (table_has_tenant($pdo, 'users')) {
        $filterSql .= ' AND u.tenant_id = ' . (int) $tenantId;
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

    $summaryStmt = $pdo->prepare("
        SELECT
            sp.employee_id,
            e.name AS employee_name,
            COUNT(*) AS payments_count,
            COUNT(DISTINCT sp.payroll_month) AS months_count,
            MIN(sp.payroll_month) AS first_month,
            MAX(sp.payroll_month) AS last_month,
            COALESCE(SUM(sp.gross_amount), 0) AS gross_amount,
            COALESCE(SUM(sp.advances_deducted), 0) AS advances_deducted,
            COALESCE(SUM({$penaltiesExpr}), 0) AS penalties_deducted,
            COALESCE(SUM({$actualPaidExpr}), 0) AS actual_paid_amount,
            COALESCE(SUM({$remainingExpr}), 0) AS remaining_amount
        {$filterSql}
        GROUP BY sp.employee_id, e.name
        ORDER BY e.name
    ");
    $summaryStmt->execute($filterParams);
    $summaryRows = $summaryStmt->fetchAll() ?: [];

    $paymentsStmt = $pdo->prepare("
        SELECT
            sp.payroll_number,
            sp.payroll_month,
            sp.period_start,
            sp.period_end,
            sp.gross_amount,
            sp.advances_deducted,
            {$penaltiesExpr} AS penalties_deducted,
            {$actualPaidExpr} AS actual_paid_amount,
            {$remainingExpr} AS remaining_amount,
            sp.payment_method,
            sp.created_at,
            e.name AS employee_name,
            u.full_name AS paid_by_name
        {$filterSql}
        ORDER BY sp.payroll_month DESC, sp.created_at DESC, sp.id DESC
    ");
    $paymentsStmt->execute($filterParams);
    $paymentRows = $paymentsStmt->fetchAll() ?: [];

    foreach ($summaryRows as $row) {
        $totals['gross_amount'] += (float) $row['gross_amount'];
        $totals['advances_deducted'] += (float) $row['advances_deducted'];
        $totals['penalties_deducted'] += (float) $row['penalties_deducted'];
        $totals['actual_paid_amount'] += (float) $row['actual_paid_amount'];
        $totals['remaining_amount'] += (float) $row['remaining_amount'];
        $totals['payments_count'] += (int) $row['payments_count'];
    }
    $totals['employees_count'] = count($summaryRows);
} catch (Throwable $e) {
    $error_message = $e->getMessage();
}

$employeeNameMap = [];
foreach ($employees as $employee) {
    $employeeNameMap[(int) $employee['id']] = $employee['name'];
}

$reportSubtitle = 'الفترة من ' . $fromMonth . ' إلى ' . $toMonth . ($selectedEmployeeId > 0 && isset($employeeNameMap[$selectedEmployeeId]) ? ' | الموظف: ' . $employeeNameMap[$selectedEmployeeId] : ' | جميع الموظفين');

if ($isPrintMode) {
    render_report_print_header($page_title, $reportSubtitle, [
        'compact' => true,
        'page_margin' => '5mm',
        'show_toolbar' => false,
        'pdf_filename' => 'payroll-' . date('Ymd-His') . '.pdf',
    ]);
} else {
    include '../../includes/header.php';
}
?>
<?php if ($isPrintMode): ?>
<div class="report-pro">
    <section class="report-pro__hero">
        <div class="report-pro__hero-inner">
            <div class="report-pro__hero-main">
                <div class="report-pro__eyebrow">متابعة الرواتب المصروفة</div>
                <h2 class="report-pro__hero-title">تقرير الرواتب الشهرية</h2>
                <p class="report-pro__hero-copy">يعرض ما استلمه كل موظف خلال عدة أشهر، مع إجمالي المستحق، خصم السلف والغرامات، المدفوع فعليًا، والمتبقي غير المسلم.</p>
            </div>
            <div class="report-pro__hero-side">
                <div class="report-pro__side-card"><div class="report-pro__side-label">من شهر</div><div class="report-pro__side-value" style="font-size:16px;"><?= htmlspecialchars($fromMonth) ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">إلى شهر</div><div class="report-pro__side-value" style="font-size:16px;"><?= htmlspecialchars($toMonth) ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">عدد الموظفين</div><div class="report-pro__side-value"><?= (int) $totals['employees_count'] ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">إجمالي المدفوع</div><div class="report-pro__side-value" style="font-size:16px;"><?= number_format($totals['actual_paid_amount'], 2) ?> ر.س</div></div>
            </div>
        </div>
    </section>
    <section class="report-pro__stats">
        <div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي المستحق</div><div class="report-pro__stat-value"><?= number_format($totals['gross_amount'], 2) ?> ر.س</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">خصم السلف</div><div class="report-pro__stat-value report-pro__stat-value--danger"><?= number_format($totals['advances_deducted'], 2) ?> ر.س</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">خصم الغرامات</div><div class="report-pro__stat-value report-pro__stat-value--danger"><?= number_format($totals['penalties_deducted'], 2) ?> ر.س</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">المتبقي غير المسلم</div><div class="report-pro__stat-value"><?= number_format($totals['remaining_amount'], 2) ?> ر.س</div></div>
    </section>

    <section class="report-pro__section">
        <div class="report-pro__section-head"><h3 class="report-pro__section-title">ملخص الموظفين</h3><div class="report-pro__section-hint">إجمالي ما استلمه كل موظف خلال الفترة</div></div>
        <div class="report-pro__table-wrap">
            <?php if ($summaryRows): ?>
                <table class="report-pro__table">
                    <thead><tr><th>الموظف</th><th>عدد الأشهر</th><th>عدد مرات الصرف</th><th>من شهر</th><th>إلى شهر</th><th>إجمالي المستحق</th><th>خصم السلف</th><th>خصم الغرامات</th><th>المدفوع فعليًا</th><th>المتبقي</th></tr></thead>
                    <tbody>
                        <?php foreach ($summaryRows as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['employee_name']) ?></td>
                                <td><?= (int) $row['months_count'] ?></td>
                                <td><?= (int) $row['payments_count'] ?></td>
                                <td><?= htmlspecialchars($row['first_month']) ?></td>
                                <td><?= htmlspecialchars($row['last_month']) ?></td>
                                <td><?= number_format((float) $row['gross_amount'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['advances_deducted'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['penalties_deducted'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['actual_paid_amount'], 2) ?> ر.س</td>
                                <td><?= number_format((float) $row['remaining_amount'], 2) ?> ر.س</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="report-pro__note">لا توجد رواتب مصروفة ضمن الفترة المحددة.</div>
            <?php endif; ?>
        </div>
    </section>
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
                    <a class="btn btn-outline-success" href="<?= htmlspecialchars(report_print_url()) ?>" target="_blank">طباعة</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="h3"><?= number_format($totals['actual_paid_amount'], 2) ?></div><small>إجمالي المدفوع فعليًا</small></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="h3 text-primary"><?= number_format($totals['gross_amount'], 2) ?></div><small>إجمالي المستحق</small></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="h3 text-danger"><?= number_format($totals['advances_deducted'] + $totals['penalties_deducted'], 2) ?></div><small>إجمالي الخصومات</small></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="h3"><?= (int) $totals['employees_count'] ?></div><small>عدد الموظفين في التقرير</small></div></div></div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>ملخص ما استلمه الموظفون</span>
            <small class="text-muted">من <?= htmlspecialchars($fromMonth) ?> إلى <?= htmlspecialchars($toMonth) ?></small>
        </div>
        <div class="card-body">
            <?php if ($summaryRows): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>الموظف</th>
                                <th>عدد الأشهر</th>
                                <th>عدد مرات الصرف</th>
                                <th>من شهر</th>
                                <th>إلى شهر</th>
                                <th>إجمالي المستحق</th>
                                <th>خصم السلف</th>
                                <th>خصم الغرامات</th>
                                <th>المدفوع فعليًا</th>
                                <th>المتبقي</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($summaryRows as $row): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row['employee_name']) ?></strong></td>
                                    <td><?= (int) $row['months_count'] ?></td>
                                    <td><?= (int) $row['payments_count'] ?></td>
                                    <td><?= htmlspecialchars($row['first_month']) ?></td>
                                    <td><?= htmlspecialchars($row['last_month']) ?></td>
                                    <td><?= number_format((float) $row['gross_amount'], 2) ?> ر.س</td>
                                    <td class="text-danger"><?= number_format((float) $row['advances_deducted'], 2) ?> ر.س</td>
                                    <td class="text-danger"><?= number_format((float) $row['penalties_deducted'], 2) ?> ر.س</td>
                                    <td class="text-success fw-bold"><?= number_format((float) $row['actual_paid_amount'], 2) ?> ر.س</td>
                                    <td><?= number_format((float) $row['remaining_amount'], 2) ?> ر.س</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-4">لا توجد رواتب مصروفة في الفترة المحددة.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>تفاصيل الصرف حسب الأشهر</span>
            <a class="btn btn-outline-primary btn-sm" href="../employees/payroll.php?month=<?= urlencode($toMonth) ?>">الانتقال إلى شاشة الصرف</a>
        </div>
        <div class="card-body">
            <?php if ($paymentRows): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>رقم الصرف</th>
                                <th>الموظف</th>
                                <th>شهر الاستحقاق</th>
                                <th>بداية الفترة</th>
                                <th>نهاية الفترة</th>
                                <th>المستحق</th>
                                <th>السلف</th>
                                <th>الغرامات</th>
                                <th>المدفوع</th>
                                <th>المتبقي</th>
                                <th>الطريقة</th>
                                <th>تاريخ التسجيل</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paymentRows as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['payroll_number']) ?></td>
                                    <td><?= htmlspecialchars($row['employee_name']) ?></td>
                                    <td><strong><?= htmlspecialchars($row['payroll_month']) ?></strong></td>
                                    <td><?= htmlspecialchars($row['period_start']) ?></td>
                                    <td><?= htmlspecialchars($row['period_end']) ?></td>
                                    <td><?= number_format((float) $row['gross_amount'], 2) ?> ر.س</td>
                                    <td class="text-danger"><?= number_format((float) $row['advances_deducted'], 2) ?> ر.س</td>
                                    <td class="text-danger"><?= number_format((float) $row['penalties_deducted'], 2) ?> ر.س</td>
                                    <td class="text-success fw-bold"><?= number_format((float) $row['actual_paid_amount'], 2) ?> ر.س</td>
                                    <td><?= number_format((float) $row['remaining_amount'], 2) ?> ر.س</td>
                                    <td><?= htmlspecialchars(get_status_name($row['payment_method'])) ?></td>
                                    <td><?= htmlspecialchars($row['created_at']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-4">لا توجد حركات صرف رواتب ضمن هذه الفترة.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>
<?php
if ($isPrintMode) {
    render_report_print_footer(true, ['compact' => true, 'show_toolbar' => false]);
} else {
    include '../../includes/footer.php';
}
?>
