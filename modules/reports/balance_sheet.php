<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/report_print.php';

require_admin();

$tenantId = current_tenant_id();
$page_title = 'قائمة المركز المالي';
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$hideZero = isset($_GET['hide_zero']) ? 1 : 0;
$isPrintMode = is_report_print_mode();

function fetch_account_balances_until(PDO $pdo, string $dateTo, int $tenantId): array
{
    $stmt = $pdo->prepare("
        SELECT
            a.id,
            a.account_code,
            a.account_name,
            a.account_type,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) <= ? THEN jel.debit ELSE 0 END), 0) AS total_debit,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) <= ? THEN jel.credit ELSE 0 END), 0) AS total_credit
        FROM accounts a
        LEFT JOIN journal_entry_lines jel ON jel.account_id = a.id
        LEFT JOIN journal_entries je ON je.id = jel.journal_entry_id
        WHERE COALESCE(a.is_active, 1) = 1
          AND a.tenant_id = ?
        GROUP BY a.id, a.account_code, a.account_name, a.account_type
        ORDER BY a.account_code ASC
    ");
    $stmt->execute([$dateTo, $dateTo, $tenantId]);

    return $stmt->fetchAll();
}

$assets = [];
$liabilities = [];
$equityAccounts = [];
$totals = [
    'assets' => 0.0,
    'liabilities' => 0.0,
    'equity' => 0.0,
];
$netIncome = 0.0;

try {
    foreach (fetch_account_balances_until($pdo, $dateTo, $tenantId) as $row) {
        $type = (string) $row['account_type'];
        $debit = (float) $row['total_debit'];
        $credit = (float) $row['total_credit'];

        if ($type === 'asset' || $type === 'expense') {
            $naturalBalance = $debit - $credit;
        } else {
            $naturalBalance = $credit - $debit;
        }

        if ($type === 'revenue') {
            $netIncome += $naturalBalance;
            continue;
        }

        if ($type === 'expense') {
            $netIncome -= $naturalBalance;
            continue;
        }

        if ($hideZero === 1 && round($naturalBalance, 2) == 0.0) {
            continue;
        }

        $row['balance'] = $naturalBalance;

        if ($type === 'asset') {
            $assets[] = $row;
            $totals['assets'] += $naturalBalance;
        } elseif ($type === 'liability') {
            $liabilities[] = $row;
            $totals['liabilities'] += $naturalBalance;
        } elseif ($type === 'equity') {
            $equityAccounts[] = $row;
            $totals['equity'] += $naturalBalance;
        }
    }

    if (!($hideZero === 1 && round($netIncome, 2) == 0.0)) {
        $equityAccounts[] = [
            'account_code' => 'نتيجة',
            'account_name' => $netIncome >= 0 ? 'صافي الربح حتى التاريخ' : 'صافي الخسارة حتى التاريخ',
            'balance' => $netIncome,
        ];
        $totals['equity'] += $netIncome;
    }
} catch (PDOException $e) {
    $error_message = $e->getMessage();
}

$totalLiabilitiesAndEquity = $totals['liabilities'] + $totals['equity'];
$difference = round($totals['assets'] - $totalLiabilitiesAndEquity, 2);
$printSubtitle = 'حتى تاريخ ' . $dateTo . ($hideZero ? ' | بدون الأرصدة الصفرية' : '');

if ($isPrintMode) {
    render_report_print_header($page_title, $printSubtitle, [
        'compact' => true,
        'page_margin' => '5mm',
        'show_toolbar' => false,
        'pdf_filename' => 'balance-sheet-' . date('Ymd-His') . '.pdf',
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
                <div class="report-pro__eyebrow">تقرير مالي ختامي</div>
                <h2 class="report-pro__hero-title">قائمة المركز المالي</h2>
                <p class="report-pro__hero-copy">عرض احترافي للأصول والخصوم وحقوق الملكية حتى التاريخ المحدد، مع إبراز الفرق المحاسبي إن وجد لتسهيل المراجعة السريعة.</p>
            </div>
            <div class="report-pro__hero-side">
                <div class="report-pro__side-card"><div class="report-pro__side-label">حتى تاريخ</div><div class="report-pro__side-value" style="font-size:16px;"><?php echo htmlspecialchars($dateTo); ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">إخفاء الأرصدة الصفرية</div><div class="report-pro__side-value" style="font-size:16px;"><?php echo $hideZero ? 'نعم' : 'لا'; ?></div></div>
                <div class="report-pro__side-card"><div class="report-pro__side-label">فرق المطابقة</div><div class="report-pro__side-value <?php echo $difference != 0.0 ? 'is-danger' : 'is-good'; ?>" style="font-size:16px;"><?php echo number_format($difference, 2); ?> ر.س</div></div>
            </div>
        </div>
    </section>

    <section class="report-pro__stats">
        <div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي الأصول</div><div class="report-pro__stat-value"><?php echo number_format($totals['assets'], 2); ?> ر.س</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي الخصوم</div><div class="report-pro__stat-value report-pro__stat-value--danger"><?php echo number_format($totals['liabilities'], 2); ?> ر.س</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">إجمالي حقوق الملكية</div><div class="report-pro__stat-value"><?php echo number_format($totals['equity'], 2); ?> ر.س</div></div>
        <div class="report-pro__stat"><div class="report-pro__stat-label">الخصوم + حقوق الملكية</div><div class="report-pro__stat-value"><?php echo number_format($totalLiabilitiesAndEquity, 2); ?> ر.س</div></div>
    </section>

    <section class="report-pro__section">
        <div class="report-pro__section-head"><h3 class="report-pro__section-title">الأصول</h3><div class="report-pro__section-hint">الأرصدة المدينة بطبيعتها</div></div>
        <div class="report-pro__table-wrap">
            <?php if ($assets): ?><table class="report-pro__table"><thead><tr><th>رمز الحساب</th><th>اسم الحساب</th><th>الرصيد</th></tr></thead><tbody><?php foreach ($assets as $row): ?><tr><td><?php echo htmlspecialchars((string) $row['account_code']); ?></td><td><?php echo htmlspecialchars((string) $row['account_name']); ?></td><td><?php echo number_format((float) $row['balance'], 2); ?> ر.س</td></tr><?php endforeach; ?></tbody><tfoot><tr><th colspan="2">إجمالي الأصول</th><td><?php echo number_format($totals['assets'], 2); ?> ر.س</td></tr></tfoot></table><?php else: ?><div class="report-pro__note">لا توجد أرصدة أصول للعرض.</div><?php endif; ?>
        </div>
    </section>

    <section class="report-pro__section">
        <div class="report-pro__section-head"><h3 class="report-pro__section-title">الخصوم</h3><div class="report-pro__section-hint">الأرصدة الدائنة المستحقة</div></div>
        <div class="report-pro__table-wrap">
            <?php if ($liabilities): ?><table class="report-pro__table"><thead><tr><th>رمز الحساب</th><th>اسم الحساب</th><th>الرصيد</th></tr></thead><tbody><?php foreach ($liabilities as $row): ?><tr><td><?php echo htmlspecialchars((string) $row['account_code']); ?></td><td><?php echo htmlspecialchars((string) $row['account_name']); ?></td><td><?php echo number_format((float) $row['balance'], 2); ?> ر.س</td></tr><?php endforeach; ?></tbody><tfoot><tr><th colspan="2">إجمالي الخصوم</th><td><?php echo number_format($totals['liabilities'], 2); ?> ر.س</td></tr></tfoot></table><?php else: ?><div class="report-pro__note">لا توجد أرصدة خصوم للعرض.</div><?php endif; ?>
        </div>
    </section>

    <section class="report-pro__section">
        <div class="report-pro__section-head"><h3 class="report-pro__section-title">حقوق الملكية</h3><div class="report-pro__section-hint">تشمل نتيجة الأعمال حتى التاريخ</div></div>
        <div class="report-pro__table-wrap">
            <?php if ($equityAccounts): ?><table class="report-pro__table"><thead><tr><th>رمز الحساب</th><th>اسم الحساب</th><th>الرصيد</th></tr></thead><tbody><?php foreach ($equityAccounts as $row): ?><tr><td><?php echo htmlspecialchars((string) $row['account_code']); ?></td><td><?php echo htmlspecialchars((string) $row['account_name']); ?></td><td><?php echo number_format((float) $row['balance'], 2); ?> ر.س</td></tr><?php endforeach; ?></tbody><tfoot><tr><th colspan="2">إجمالي حقوق الملكية</th><td><?php echo number_format($totals['equity'], 2); ?> ر.س</td></tr><tr><th colspan="2">إجمالي الخصوم وحقوق الملكية</th><td><?php echo number_format($totalLiabilitiesAndEquity, 2); ?> ر.س</td></tr></tfoot></table><?php else: ?><div class="report-pro__note">لا توجد أرصدة حقوق ملكية للعرض.</div><?php endif; ?>
        </div>
    </section>

    <?php if ($difference != 0.0): ?><div class="report-pro__note">يوجد فرق بين إجمالي الأصول وإجمالي الخصوم وحقوق الملكية بقيمة <?php echo number_format($difference, 2); ?> ر.س، ويُنصح بمراجعة قيود اليومية وميزان المراجعة.</div><?php endif; ?>
</div>
<?php else: ?>
<div class="container-fluid">
    <div class="card mb-4"><div class="card-body"><form method="GET" class="row g-3 align-items-end"><div class="col-md-3"><label class="form-label">حتى تاريخ</label><input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>"></div><div class="col-md-3"><div class="form-check mt-4"><input class="form-check-input" type="checkbox" name="hide_zero" id="hide_zero" value="1" <?php echo $hideZero ? 'checked' : ''; ?>><label class="form-check-label" for="hide_zero">إخفاء الأرصدة الصفرية</label></div></div><div class="col-md-1"><button type="submit" class="btn btn-primary w-100">عرض</button></div><div class="col-md-2"><a class="btn btn-primary w-100" href="<?php echo htmlspecialchars('jasper_report.php?type=balance_sheet&date_to=' . urlencode($dateTo)); ?>" target="_blank">طباعة</a></div><div class="col-md-2"><a class="btn btn-outline-secondary w-100" href="<?php echo htmlspecialchars(report_print_url()); ?>" target="_blank">طباعة تقليدي</a></div><div class="col-md-2"><a class="btn btn-outline-secondary w-100" href="trial_balance.php?date_from=<?php echo htmlspecialchars(date('Y-01-01', strtotime($dateTo))); ?>&date_to=<?php echo htmlspecialchars($dateTo); ?>">ميزان المراجعة</a></div></form></div></div>

    <div class="row g-3 mb-4">
        <div class="col-lg-4"><div class="card h-100 border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted mb-2">إجمالي الأصول</div><div class="fs-4 fw-bold text-primary"><?php echo number_format($totals['assets'], 2); ?> ر.س</div></div></div></div>
        <div class="col-lg-4"><div class="card h-100 border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted mb-2">إجمالي الخصوم وحقوق الملكية</div><div class="fs-4 fw-bold text-success"><?php echo number_format($totalLiabilitiesAndEquity, 2); ?> ر.س</div></div></div></div>
        <div class="col-lg-4"><div class="card h-100 border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted mb-2">فرق المطابقة</div><div class="fs-4 fw-bold <?php echo $difference == 0.0 ? 'text-success' : 'text-danger'; ?>"><?php echo number_format($difference, 2); ?> ر.س</div></div></div></div>
    </div>

    <div class="row g-4">
        <div class="col-xl-6"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>الأصول</strong><span class="text-primary fw-bold"><?php echo number_format($totals['assets'], 2); ?> ر.س</span></div><div class="card-body"><?php if ($assets): ?><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>رمز الحساب</th><th>اسم الحساب</th><th>الرصيد</th></tr></thead><tbody><?php foreach ($assets as $row): ?><tr><td><?php echo htmlspecialchars((string) $row['account_code']); ?></td><td><?php echo htmlspecialchars((string) $row['account_name']); ?></td><td class="text-primary fw-bold"><?php echo number_format((float) $row['balance'], 2); ?> ر.س</td></tr><?php endforeach; ?><tr class="table-light fw-bold"><td colspan="2">إجمالي الأصول</td><td><?php echo number_format($totals['assets'], 2); ?> ر.س</td></tr></tbody></table></div><?php else: ?><div class="text-muted">لا توجد أرصدة أصول للعرض.</div><?php endif; ?></div></div></div>
        <div class="col-xl-6"><div class="card border-0 shadow-sm h-100 mb-4"><div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>الخصوم</strong><span class="text-danger fw-bold"><?php echo number_format($totals['liabilities'], 2); ?> ر.س</span></div><div class="card-body"><?php if ($liabilities): ?><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>رمز الحساب</th><th>اسم الحساب</th><th>الرصيد</th></tr></thead><tbody><?php foreach ($liabilities as $row): ?><tr><td><?php echo htmlspecialchars((string) $row['account_code']); ?></td><td><?php echo htmlspecialchars((string) $row['account_name']); ?></td><td class="text-danger fw-bold"><?php echo number_format((float) $row['balance'], 2); ?> ر.س</td></tr><?php endforeach; ?><tr class="table-light fw-bold"><td colspan="2">إجمالي الخصوم</td><td><?php echo number_format($totals['liabilities'], 2); ?> ر.س</td></tr></tbody></table></div><?php else: ?><div class="text-muted">لا توجد أرصدة خصوم للعرض.</div><?php endif; ?></div></div><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>حقوق الملكية</strong><span class="text-dark fw-bold"><?php echo number_format($totals['equity'], 2); ?> ر.س</span></div><div class="card-body"><?php if ($equityAccounts): ?><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>رمز الحساب</th><th>اسم الحساب</th><th>الرصيد</th></tr></thead><tbody><?php foreach ($equityAccounts as $row): ?><tr><td><?php echo htmlspecialchars((string) $row['account_code']); ?></td><td><?php echo htmlspecialchars((string) $row['account_name']); ?></td><td class="<?php echo (float) $row['balance'] >= 0 ? 'text-dark fw-bold' : 'text-danger fw-bold'; ?>"><?php echo number_format((float) $row['balance'], 2); ?> ر.س</td></tr><?php endforeach; ?><tr class="table-light fw-bold"><td colspan="2">إجمالي حقوق الملكية</td><td><?php echo number_format($totals['equity'], 2); ?> ر.س</td></tr><tr class="table-secondary fw-bold"><td colspan="2">إجمالي الخصوم وحقوق الملكية</td><td><?php echo number_format($totalLiabilitiesAndEquity, 2); ?> ر.س</td></tr></tbody></table></div><?php else: ?><div class="text-muted">لا توجد أرصدة حقوق ملكية للعرض.</div><?php endif; ?></div></div></div>
    </div>
    <?php if ($difference != 0.0): ?><div class="alert alert-warning mt-4">يوجد فرق بين إجمالي الأصول وإجمالي الخصوم وحقوق الملكية بقيمة <?php echo number_format($difference, 2); ?> ر.س. يُنصح بمراجعة قيود اليومية وميزان المراجعة.</div><?php endif; ?>
</div>
<?php endif; ?>
<?php
if ($isPrintMode) {
    render_report_print_footer(true, ['compact' => true, 'show_toolbar' => false]);
} else {
    include '../../includes/footer.php';
}
?>
