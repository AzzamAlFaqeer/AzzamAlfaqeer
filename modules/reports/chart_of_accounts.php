<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/report_print.php';

require_admin();

$tenantId = current_tenant_id();
$page_title = 'شجرة الحسابات';
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$isPrintMode = is_report_print_mode();

function account_type_label(string $type): string
{
    $map = [
        'asset' => 'الأصول',
        'liability' => 'الخصوم',
        'equity' => 'حقوق الملكية',
        'revenue' => 'الإيرادات',
        'expense' => 'المصروفات',
    ];

    return $map[$type] ?? $type;
}

function account_type_badge(string $type): string
{
    $map = [
        'asset' => 'bg-primary-subtle text-primary',
        'liability' => 'bg-danger-subtle text-danger',
        'equity' => 'bg-dark-subtle text-dark',
        'revenue' => 'bg-success-subtle text-success',
        'expense' => 'bg-warning-subtle text-warning',
    ];

    return $map[$type] ?? 'bg-secondary-subtle text-secondary';
}

$groups = [
    'asset' => [],
    'liability' => [],
    'equity' => [],
    'revenue' => [],
    'expense' => [],
];
$typeTotals = [
    'asset' => 0.0,
    'liability' => 0.0,
    'equity' => 0.0,
    'revenue' => 0.0,
    'expense' => 0.0,
];

try {
    $stmt = $pdo->prepare("
        SELECT
            a.id,
            a.account_code,
            a.account_name,
            a.account_type,
            a.is_system,
            a.is_active,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) <= ? THEN jel.debit - jel.credit ELSE 0 END), 0) AS balance
        FROM accounts a
        LEFT JOIN journal_entry_lines jel ON jel.account_id = a.id
        LEFT JOIN journal_entries je ON je.id = jel.journal_entry_id
        WHERE a.tenant_id = ?
        GROUP BY a.id, a.account_code, a.account_name, a.account_type, a.is_system, a.is_active
        ORDER BY a.account_type ASC, a.account_code ASC
    ");
    $stmt->execute([$dateTo, $tenantId]);
    $accounts = $stmt->fetchAll();

    foreach ($accounts as $account) {
        $type = (string) $account['account_type'];
        if (!isset($groups[$type])) {
            $groups[$type] = [];
            $typeTotals[$type] = 0.0;
        }

        $account['balance'] = (float) $account['balance'];
        $groups[$type][] = $account;
        $typeTotals[$type] += $account['balance'];
    }
} catch (PDOException $e) {
    $error_message = $e->getMessage();
}

$printSubtitle = 'حتى تاريخ ' . $dateTo;

if ($isPrintMode) {
    render_report_print_header($page_title, $printSubtitle, [
        'compact' => true,
        'page_margin' => '5mm',
        'show_toolbar' => false,
        'pdf_filename' => 'chart-of-accounts-' . date('Ymd-His') . '.pdf',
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
                <div class="report-pro__eyebrow">الدليل المحاسبي</div>
                <h2 class="report-pro__hero-title">شجرة الحسابات</h2>
                <p class="report-pro__hero-copy">
                    عرض مصنّف للحسابات مع أرصدتها حتى التاريخ المحدد، لمراجعة وضع الأصول والخصوم وحقوق الملكية والإيرادات والمصروفات.
                </p>
            </div>
            <div class="report-pro__hero-side">
                <div class="report-pro__side-card">
                    <div class="report-pro__side-label">حتى تاريخ</div>
                    <div class="report-pro__side-value" style="font-size:16px;"><?php echo htmlspecialchars($dateTo); ?></div>
                </div>
                <div class="report-pro__side-card">
                    <div class="report-pro__side-label">أنواع الحسابات</div>
                    <div class="report-pro__side-value"><?php echo count(array_filter($groups)); ?></div>
                </div>
                <div class="report-pro__side-card">
                    <div class="report-pro__side-label">إجمالي الحسابات</div>
                    <div class="report-pro__side-value"><?php echo array_sum(array_map('count', $groups)); ?></div>
                </div>
            </div>
        </div>
    </section>

    <section class="report-pro__stats">
        <?php foreach ($groups as $type => $accounts): ?>
            <?php if (!$accounts) { continue; } ?>
            <div class="report-pro__stat">
                <div class="report-pro__stat-label"><?php echo htmlspecialchars(account_type_label($type)); ?></div>
                <div class="report-pro__stat-value" style="font-size:20px;"><?php echo count($accounts); ?> حساب</div>
                <div class="report-pro__stat-sub"><?php echo number_format($typeTotals[$type], 2); ?> ر.س</div>
            </div>
        <?php endforeach; ?>
    </section>

    <?php foreach ($groups as $type => $accounts): ?>
        <?php if (!$accounts) { continue; } ?>
        <section class="report-pro__section">
            <div class="report-pro__section-head">
                <h3 class="report-pro__section-title"><?php echo htmlspecialchars(account_type_label($type)); ?></h3>
                <div class="report-pro__section-hint">إجمالي المجموعة: <?php echo number_format($typeTotals[$type], 2); ?> ر.س</div>
            </div>
            <div class="report-pro__table-wrap">
                <table class="report-pro__table">
                    <thead>
                        <tr>
                            <th>رمز الحساب</th>
                            <th>اسم الحساب</th>
                            <th>الطبيعة</th>
                            <th>نوع السجل</th>
                            <th>الحالة</th>
                            <th>الرصيد</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($accounts as $account): ?>
                            <tr>
                                <td><?php echo htmlspecialchars((string) $account['account_code']); ?></td>
                                <td><?php echo htmlspecialchars((string) $account['account_name']); ?></td>
                                <td><?php echo htmlspecialchars(account_type_label((string) $account['account_type'])); ?></td>
                                <td><?php echo (int) $account['is_system'] === 1 ? 'نظامي' : 'يدوي'; ?></td>
                                <td><?php echo (int) $account['is_active'] === 1 ? 'نشط' : 'معطل'; ?></td>
                                <td><?php echo number_format((float) $account['balance'], 2); ?> ر.س</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="container-fluid">
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">حتى تاريخ</label>
                    <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">عرض</button>
                </div>
                <div class="col-md-2">
                    <a class="btn btn-outline-success w-100" href="<?php echo htmlspecialchars(report_print_url()); ?>" target="_blank">طباعة</a>
                </div>
                <div class="col-md-5 text-muted">
                    عرض دليل الحسابات الحالي مع الرصيد حتى التاريخ المحدد وروابط مباشرة إلى دفتر الأستاذ.
                </div>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        <?php foreach ($groups as $type => $accounts): ?>
            <?php if (!$accounts) { continue; } ?>
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <div class="text-muted mb-2"><?php echo htmlspecialchars(account_type_label($type)); ?></div>
                        <div class="h4 mb-1"><?php echo count($accounts); ?> حساب</div>
                        <div class="<?php echo $typeTotals[$type] >= 0 ? 'text-primary' : 'text-danger'; ?>">
                            <?php echo number_format($typeTotals[$type], 2); ?> ر.س
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php foreach ($groups as $type => $accounts): ?>
        <?php if (!$accounts) { continue; } ?>
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge <?php echo account_type_badge($type); ?>"><?php echo htmlspecialchars(account_type_label($type)); ?></span>
                    <strong><?php echo htmlspecialchars(account_type_label($type)); ?></strong>
                </div>
                <div class="<?php echo $typeTotals[$type] >= 0 ? 'text-primary' : 'text-danger'; ?>">
                    إجمالي المجموعة: <?php echo number_format($typeTotals[$type], 2); ?> ر.س
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>رمز الحساب</th>
                                <th>اسم الحساب</th>
                                <th>الطبيعة</th>
                                <th>نوع السجل</th>
                                <th>الحالة</th>
                                <th>الرصيد حتى <?php echo htmlspecialchars($dateTo); ?></th>
                                <th>التفاصيل</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($accounts as $account): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo htmlspecialchars((string) $account['account_code']); ?></td>
                                    <td><?php echo htmlspecialchars((string) $account['account_name']); ?></td>
                                    <td><?php echo htmlspecialchars(account_type_label((string) $account['account_type'])); ?></td>
                                    <td>
                                        <span class="badge <?php echo (int) $account['is_system'] === 1 ? 'bg-info-subtle text-info' : 'bg-secondary-subtle text-secondary'; ?>">
                                            <?php echo (int) $account['is_system'] === 1 ? 'نظامي' : 'يدوي'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo (int) $account['is_active'] === 1 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'; ?>">
                                            <?php echo (int) $account['is_active'] === 1 ? 'نشط' : 'معطل'; ?>
                                        </span>
                                    </td>
                                    <td class="<?php echo (float) $account['balance'] >= 0 ? 'text-primary' : 'text-danger'; ?>">
                                        <?php echo number_format((float) $account['balance'], 2); ?> ر.س
                                    </td>
                                    <td>
                                        <a class="btn btn-sm btn-outline-primary" href="ledger.php?account_id=<?php echo (int) $account['id']; ?>&date_from=<?php echo urlencode(date('Y-01-01', strtotime($dateTo))); ?>&date_to=<?php echo urlencode($dateTo); ?>">دفتر الأستاذ</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php
if ($isPrintMode) {
    render_report_print_footer(true, ['compact' => true, 'show_toolbar' => false]);
} else {
    include '../../includes/footer.php';
}
?>
