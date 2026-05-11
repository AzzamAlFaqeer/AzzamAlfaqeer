<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/report_print.php';

require_admin();

$tenantId = current_tenant_id();
$page_title = 'ميزان المراجعة';
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$hideZero = isset($_GET['hide_zero']) ? 1 : 0;
$isPrintMode = is_report_print_mode();

$rows = [];
$totals = [
    'opening_debit' => 0.0,
    'opening_credit' => 0.0,
    'period_debit' => 0.0,
    'period_credit' => 0.0,
    'closing_debit' => 0.0,
    'closing_credit' => 0.0,
];

try {
    $stmt = $pdo->prepare("
        SELECT
            a.id,
            a.account_code,
            a.account_name,
            a.account_type,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.debit - jel.credit ELSE 0 END), 0) AS opening_balance,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) BETWEEN ? AND ? THEN jel.debit ELSE 0 END), 0) AS period_debit,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) BETWEEN ? AND ? THEN jel.credit ELSE 0 END), 0) AS period_credit
        FROM accounts a
        LEFT JOIN journal_entry_lines jel ON jel.account_id = a.id
        LEFT JOIN journal_entries je ON je.id = jel.journal_entry_id
        WHERE COALESCE(a.is_active, 1) = 1
          AND a.tenant_id = ?
        GROUP BY a.id, a.account_code, a.account_name, a.account_type
        ORDER BY a.account_code ASC
    ");
    $stmt->execute([$dateFrom, $dateFrom, $dateTo, $dateFrom, $dateTo, $tenantId]);

    foreach ($stmt->fetchAll() as $row) {
        $openingBalance = (float) $row['opening_balance'];
        $periodDebit = (float) $row['period_debit'];
        $periodCredit = (float) $row['period_credit'];
        $closingBalance = $openingBalance + $periodDebit - $periodCredit;

        $row['opening_debit'] = $openingBalance > 0 ? $openingBalance : 0.0;
        $row['opening_credit'] = $openingBalance < 0 ? abs($openingBalance) : 0.0;
        $row['period_debit'] = $periodDebit;
        $row['period_credit'] = $periodCredit;
        $row['closing_debit'] = $closingBalance > 0 ? $closingBalance : 0.0;
        $row['closing_credit'] = $closingBalance < 0 ? abs($closingBalance) : 0.0;

        if (
            $hideZero === 1
            && $row['opening_debit'] == 0.0
            && $row['opening_credit'] == 0.0
            && $row['period_debit'] == 0.0
            && $row['period_credit'] == 0.0
            && $row['closing_debit'] == 0.0
            && $row['closing_credit'] == 0.0
        ) {
            continue;
        }

        $rows[] = $row;

        foreach ($totals as $key => $value) {
            $totals[$key] += (float) $row[$key];
        }
    }
} catch (PDOException $e) {
    $error_message = $e->getMessage();
}

$printSubtitle = 'الفترة من ' . $dateFrom . ' إلى ' . $dateTo . ($hideZero ? ' | بدون الحسابات الصفرية' : '');

if ($isPrintMode) {
    render_report_print_header($page_title, $printSubtitle, [
        'compact' => true,
        'page_margin' => '5mm',
        'show_toolbar' => false,
        'pdf_filename' => 'trial-balance-' . date('Ymd-His') . '.pdf',
    ]);
} else {
    include '../../includes/header.php';
}
?>
<?php if ($isPrintMode): ?>
<?php
render_report_hero(
    'مراجعة أرصدة الحسابات',
    'ميزان المراجعة',
    'تقرير مطبوع يوضح الأرصدة الافتتاحية وحركة الفترة والأرصدة الختامية لكل حساب، مع إجماليات واضحة تسهّل التحقق والمراجعة.',
    [
        ['label' => 'الفترة', 'value' => report_print_escape($dateFrom . ' - ' . $dateTo)],
        ['label' => 'عدد الحسابات', 'value' => (string) count($rows)],
        ['label' => 'إخفاء الصفرية', 'value' => report_print_escape($hideZero ? 'نعم' : 'لا')],
    ],
    'report-doc'
);

ob_start();
?>
<div class="report-doc__stats">
    <?php
    render_report_stat('افتتاحي مدين', number_format($totals['opening_debit'], 2) . ' ر.س', '', false, 'report-doc');
    render_report_stat('افتتاحي دائن', number_format($totals['opening_credit'], 2) . ' ر.س', '', true, 'report-doc');
    render_report_stat('حركة مدين', number_format($totals['period_debit'], 2) . ' ر.س', '', false, 'report-doc');
    render_report_stat('حركة دائن', number_format($totals['period_credit'], 2) . ' ر.س', '', true, 'report-doc');
    ?>
</div>
<?php
$statsHtml = ob_get_clean();
render_report_section('ملخص الميزان', 'الأرصدة الافتتاحية وحركة الفترة', $statsHtml, 'report-doc');

ob_start();
?>
<div class="report-doc__table-wrap">
    <?php if ($rows): ?>
        <table class="report-doc__table">
            <thead><tr><th>رمز الحساب</th><th>اسم الحساب</th><th>النوع</th><th>افتتاحي مدين</th><th>افتتاحي دائن</th><th>حركة مدين</th><th>حركة دائن</th><th>ختامي مدين</th><th>ختامي دائن</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string) $row['account_code']); ?></td>
                        <td><?php echo htmlspecialchars((string) $row['account_name']); ?></td>
                        <td><?php echo htmlspecialchars((string) $row['account_type']); ?></td>
                        <td><?php echo number_format((float) $row['opening_debit'], 2); ?></td>
                        <td><?php echo number_format((float) $row['opening_credit'], 2); ?></td>
                        <td><?php echo number_format((float) $row['period_debit'], 2); ?></td>
                        <td><?php echo number_format((float) $row['period_credit'], 2); ?></td>
                        <td><?php echo number_format((float) $row['closing_debit'], 2); ?></td>
                        <td><?php echo number_format((float) $row['closing_credit'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="3">الإجماليات</th><td><?php echo number_format($totals['opening_debit'], 2); ?></td><td><?php echo number_format($totals['opening_credit'], 2); ?></td><td><?php echo number_format($totals['period_debit'], 2); ?></td><td><?php echo number_format($totals['period_credit'], 2); ?></td><td><?php echo number_format($totals['closing_debit'], 2); ?></td><td><?php echo number_format($totals['closing_credit'], 2); ?></td></tr></tfoot>
        </table>
    <?php else: ?>
        <?php render_report_note('لا توجد بيانات لعرضها في ميزان المراجعة.', 'report-doc'); ?>
    <?php endif; ?>
</div>
<?php
$tableHtml = ob_get_clean();
render_report_section('جدول ميزان المراجعة', 'الأرصدة الختامية يجب أن تكون متوازنة بين المدين والدائن', $tableHtml, 'report-doc');
render_report_print_footer(true, ['compact' => true, 'show_toolbar' => false]);
?>
<?php else: ?>
<div class="container-fluid">
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">من</label>
                    <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">إلى</label>
                    <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>">
                </div>
                <div class="col-md-3">
                    <div class="form-check mt-4">
                        <input class="form-check-input" type="checkbox" name="hide_zero" id="hide_zero" value="1" <?php echo $hideZero ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="hide_zero">إخفاء الحسابات الصفرية</label>
                    </div>
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100">عرض</button>
                </div>
                <div class="col-md-2">
                    <a class="btn btn-primary w-100" href="<?php echo htmlspecialchars('jasper_report.php?type=trial_balance&date_from=' . urlencode((string) $dateFrom) . '&date_to=' . urlencode((string) $dateTo)); ?>" target="_blank">طباعة</a>
                </div>
                <div class="col-md-2">
                    <a class="btn btn-outline-secondary w-100" href="<?php echo htmlspecialchars(report_print_url()); ?>" target="_blank">طباعة تقليدي</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-4 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="text-muted mb-2">إجمالي أرصدة الافتتاح</div><div class="h5 mb-1 text-primary">مدين <?php echo number_format($totals['opening_debit'], 2); ?></div><div class="h5 text-danger">دائن <?php echo number_format($totals['opening_credit'], 2); ?></div></div></div></div>
        <div class="col-md-4 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="text-muted mb-2">إجمالي حركة الفترة</div><div class="h5 mb-1 text-success">مدين <?php echo number_format($totals['period_debit'], 2); ?></div><div class="h5 text-danger">دائن <?php echo number_format($totals['period_credit'], 2); ?></div></div></div></div>
        <div class="col-md-4 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="text-muted mb-2">إجمالي أرصدة الختام</div><div class="h5 mb-1 text-primary">مدين <?php echo number_format($totals['closing_debit'], 2); ?></div><div class="h5 text-danger">دائن <?php echo number_format($totals['closing_credit'], 2); ?></div></div></div></div>
    </div>

    <div class="card">
        <div class="card-header">ميزان المراجعة التفصيلي</div>
        <div class="card-body">
            <?php if ($rows): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead><tr><th>رمز الحساب</th><th>اسم الحساب</th><th>نوع الحساب</th><th>افتتاحي مدين</th><th>افتتاحي دائن</th><th>حركة مدين</th><th>حركة دائن</th><th>ختامي مدين</th><th>ختامي دائن</th></tr></thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars((string) $row['account_code']); ?></td>
                                    <td><?php echo htmlspecialchars((string) $row['account_name']); ?></td>
                                    <td><?php echo htmlspecialchars((string) $row['account_type']); ?></td>
                                    <td><?php echo number_format((float) $row['opening_debit'], 2); ?></td>
                                    <td><?php echo number_format((float) $row['opening_credit'], 2); ?></td>
                                    <td><?php echo number_format((float) $row['period_debit'], 2); ?></td>
                                    <td><?php echo number_format((float) $row['period_credit'], 2); ?></td>
                                    <td><?php echo number_format((float) $row['closing_debit'], 2); ?></td>
                                    <td><?php echo number_format((float) $row['closing_credit'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-light fw-bold"><td colspan="3">الإجماليات</td><td><?php echo number_format($totals['opening_debit'], 2); ?></td><td><?php echo number_format($totals['opening_credit'], 2); ?></td><td><?php echo number_format($totals['period_debit'], 2); ?></td><td><?php echo number_format($totals['period_credit'], 2); ?></td><td><?php echo number_format($totals['closing_debit'], 2); ?></td><td><?php echo number_format($totals['closing_credit'], 2); ?></td></tr>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-5">لا توجد بيانات لعرضها في ميزان المراجعة.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>
<?php
if ($isPrintMode) {
    render_report_print_footer(true, [
        'compact' => true,
        'show_toolbar' => false,
        'page_margin' => '5mm',
        'pdf_filename' => 'trial-balance-' . $dateFrom . '-to-' . $dateTo . '.pdf',
    ]);
} else {
    include '../../includes/footer.php';
}
?>
