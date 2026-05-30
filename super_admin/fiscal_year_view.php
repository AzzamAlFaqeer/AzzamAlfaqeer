<?php
$pageTitle = 'استعرض بيانات سنة مالية ماضية';
require_once __DIR__ . '/header.php';

$error_message = '';
$success_message = '';
$summaryData = null;
$searched = false;

$searchYear = isset($_GET['fiscal_year']) ? (int)$_GET['fiscal_year'] : (int)date('Y');
$searchTenantId = isset($_GET['tenant_id']) ? (int)$_GET['tenant_id'] : 0;

$stmt = $pdo->prepare("SELECT id, name FROM platform_tenants ORDER BY name");
$stmt->execute();
$tenants = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' || !empty($_GET['search'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $searchYear = (int)($_POST['fiscal_year'] ?? 0);
        $searchTenantId = (int)($_POST['tenant_id'] ?? 0);
    }
    $searched = true;

    if ($searchYear <= 0 || $searchTenantId <= 0) {
        $error_message = 'يرجى اختيار المؤسسة والسنة المالية.';
    } else {
        $stmt = $pdo->prepare("
            SELECT fys.*, acb.status as batch_status, acb.batch_uuid,
                   acb.executed_at, acb.approved_at,
                   u.full_name as executor_name
            FROM fiscal_year_summary fys
            LEFT JOIN annual_closing_batches acb ON acb.id = fys.batch_id
            LEFT JOIN users u ON u.id = fys.closed_by
            WHERE fys.tenant_id = ? AND fys.fiscal_year = ?
            LIMIT 1
        ");
        $stmt->execute([$searchTenantId, $searchYear]);
        $summaryData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$summaryData) {
            $error_message = "لا توجد بيانات للسنة المالية {$searchYear} - لم يتم إقفال هذه السنة بعد.";
        }
    }
}
?>

<div class="container-fluid">
    <div class="sa-header-bar">
        <h2><i class="bi bi-calendar-check"></i> استعرض بيانات سنة مالية ماضية</h2>
        <div class="sa-header-actions">
            <a href="annual_closing.php" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-file-earmark-lock2 me-1"></i>الإقفال السنوي
            </a>
        </div>
    </div>

    <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($error_message) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($success_message) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="sa-card mb-4">
        <div class="sa-card-header">
            <h6><i class="bi bi-search me-1"></i>البحث عن سنة مالية</h6>
        </div>
        <div class="sa-card-body">
            <form method="POST" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">المؤسسة</label>
                    <select name="tenant_id" class="form-select" required>
                        <option value="">اختر المؤسسة...</option>
                        <?php foreach ($tenants as $t): ?>
                            <option value="<?= $t['id'] ?>" <?= $searchTenantId === (int)$t['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">السنة المالية</label>
                    <select name="fiscal_year" class="form-select" required>
                        <?php for ($y = (int)date('Y'); $y >= 2020; $y--): ?>
                            <option value="<?= $y ?>" <?= $searchYear === $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-1"></i>عرض البيانات
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($summaryData): ?>
    <?php
    $netProfit = (float)($summaryData['net_profit'] ?? 0);
    $isProfit = $netProfit >= 0;
    ?>

    <div class="sa-grid-4 mb-4">
        <div class="sa-stat">
            <div class="sa-stat-icon sa-stat-icon--success"><i class="bi bi-currency-dollar"></i></div>
            <div class="sa-stat-body">
                <div class="sa-stat-value"><?= number_format((float)($summaryData['total_revenue'] ?? 0), 2) ?></div>
                <div class="sa-stat-label">إجمالي الإيرادات</div>
            </div>
        </div>
        <div class="sa-stat">
            <div class="sa-stat-icon sa-stat-icon--danger"><i class="bi bi-cash-stack"></i></div>
            <div class="sa-stat-body">
                <div class="sa-stat-value"><?= number_format((float)($summaryData['total_expenses'] ?? 0), 2) ?></div>
                <div class="sa-stat-label">إجمالي المصروفات</div>
            </div>
        </div>
        <div class="sa-stat">
            <div class="sa-stat-icon <?= $isProfit ? 'sa-stat-icon--primary' : 'sa-stat-icon--danger' ?>">
                <i class="bi <?= $isProfit ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow' ?>"></i>
            </div>
            <div class="sa-stat-body">
                <div class="sa-stat-value <?= $isProfit ? '' : 'text-danger' ?>"><?= number_format($netProfit, 2) ?></div>
                <div class="sa-stat-label"><?= $isProfit ? 'صافي الربح' : 'صافي الخسارة' ?></div>
            </div>
        </div>
        <div class="sa-stat">
            <div class="sa-stat-icon sa-stat-icon--info"><i class="bi bi-building"></i></div>
            <div class="sa-stat-body">
                <div class="sa-stat-value"><?= number_format((float)($summaryData['total_assets'] ?? 0), 2) ?></div>
                <div class="sa-stat-label">إجمالي الأصول</div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="sa-card h-100">
                <div class="sa-card-header">
                    <h6><i class="bi bi-info-circle me-1"></i>معلومات الإقفال</h6>
                </div>
                <div class="sa-card-body">
                    <table class="sa-table">
                        <tr>
                            <td><strong>السنة المالية</strong></td>
                            <td><?= (int)($summaryData['fiscal_year'] ?? 0) ?></td>
                        </tr>
                        <tr>
                            <td><strong>حالة الباتش</strong></td>
                            <td>
                                <?php
                                $badgeClass = match($summaryData['batch_status'] ?? '') {
                                    'completed' => 'sa-badge--success',
                                    'approved' => 'sa-badge--info',
                                    'rolled_back' => 'sa-badge--danger',
                                    default => 'sa-badge--warning',
                                };
                                ?>
                                <span class="sa-badge <?= $badgeClass ?>"><?= htmlspecialchars($summaryData['batch_status'] ?? '-') ?></span>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>تاريخ التنفيذ</strong></td>
                            <td><?= $summaryData['executed_at'] ? date('Y-m-d H:i', strtotime($summaryData['executed_at'])) : '-' ?></td>
                        </tr>
                        <tr>
                            <td><strong>تاريخ الاعتماد</strong></td>
                            <td><?= $summaryData['approved_at'] ? date('Y-m-d H:i', strtotime($summaryData['approved_at'])) : 'لم يعتمد بعد' ?></td>
                        </tr>
                        <tr>
                            <td><strong>المنفذ</strong></td>
                            <td><?= htmlspecialchars($summaryData['executor_name'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td><strong>اسم السكيما</strong></td>
                            <td><code><?= htmlspecialchars($summaryData['schema_name'] ?? '-') ?></code></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="sa-card h-100">
                <div class="sa-card-header">
                    <h6><i class="bi bi-calculator me-1"></i>ملخص الأرصدة</h6>
                </div>
                <div class="sa-card-body">
                    <table class="sa-table">
                        <tr>
                            <td><strong>إجمالي الأصول</strong></td>
                            <td><?= number_format((float)($summaryData['total_assets'] ?? 0), 2) ?></td>
                        </tr>
                        <tr>
                            <td><strong>إجمالي الخصوم</strong></td>
                            <td><?= number_format((float)($summaryData['total_liabilities'] ?? 0), 2) ?></td>
                        </tr>
                        <tr>
                            <td><strong>إجمالي حقوق الملكية</strong></td>
                            <td><?= number_format((float)($summaryData['total_equity'] ?? 0), 2) ?></td>
                        </tr>
                        <tr>
                            <td><strong>الرصيد النقدي</strong></td>
                            <td><?= number_format((float)($summaryData['cash_balance'] ?? 0), 2) ?></td>
                        </tr>
                        <tr>
                            <td><strong>ذمم عملاء</strong></td>
                            <td><?= number_format((float)($summaryData['customers_receivable'] ?? 0), 2) ?></td>
                        </tr>
                        <tr>
                            <td><strong>ذمم موردين</strong></td>
                            <td><?= number_format((float)($summaryData['suppliers_payable'] ?? 0), 2) ?></td>
                        </tr>
                        <tr>
                            <td><strong>إجمالي اليومية (مدين)</strong></td>
                            <td><?= number_format((float)($summaryData['journal_total_debit'] ?? 0), 2) ?></td>
                        </tr>
                        <tr>
                            <td><strong>إجمالي اليومية (دائن)</strong></td>
                            <td><?= number_format((float)($summaryData['journal_total_credit'] ?? 0), 2) ?></td>
                        </tr>
                        <tr>
                            <td><strong>الرصيد الافتتاحي (مدين)</strong></td>
                            <td><?= number_format((float)($summaryData['opening_total_debit'] ?? 0), 2) ?></td>
                        </tr>
                        <tr>
                            <td><strong>الرصيد الافتتاحي (دائن)</strong></td>
                            <td><?= number_format((float)($summaryData['opening_total_credit'] ?? 0), 2) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="sa-card">
                <div class="sa-card-header">
                    <h6><i class="bi bi-bar-chart me-1"></i>إحصائيات الحسابات</h6>
                </div>
                <div class="sa-card-body">
                    <div class="sa-grid-3">
                        <div class="text-center p-3 bg-light rounded">
                            <div class="fs-4 fw-bold text-primary"><?= (int)($summaryData['revenue_accounts_count'] ?? 0) ?></div>
                            <div class="small text-muted">حسابات إيرادات</div>
                        </div>
                        <div class="text-center p-3 bg-light rounded">
                            <div class="fs-4 fw-bold text-danger"><?= (int)($summaryData['expense_accounts_count'] ?? 0) ?></div>
                            <div class="small text-muted">حسابات مصروفات</div>
                        </div>
                        <div class="text-center p-3 bg-light rounded">
                            <div class="fs-4 fw-bold text-success"><?= (int)($summaryData['balance_sheet_accounts_count'] ?? 0) ?></div>
                            <div class="small text-muted">حسابات ميزانية</div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="d-flex justify-content-between align-items-center p-2 bg-light rounded">
                            <span class="text-muted">عدد قيود اليومية</span>
                            <span class="fw-bold"><?= (int)($summaryData['journal_entries_count'] ?? 0) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="sa-card h-100">
                <div class="sa-card-header">
                    <h6><i class="bi bi-file-pdf me-1"></i>التقارير</h6>
                </div>
                <div class="sa-card-body d-flex flex-column gap-3">
                    <?php if (!empty($summaryData['pdf_report_path'])): ?>
                        <?php
                        $pdfFullPath = __DIR__ . '/../' . $summaryData['pdf_report_path'];
                        $pdfExists = file_exists($pdfFullPath);
                        ?>
                        <div class="d-flex align-items-center justify-content-between p-3 bg-light rounded">
                            <div>
                                <i class="bi bi-filetype-pdf text-danger fs-4 me-2"></i>
                                <strong>تقرير الإقفال السنوي</strong>
                                <small class="d-block text-muted"><?= htmlspecialchars(basename($summaryData['pdf_report_path'])) ?></small>
                            </div>
                            <div>
                                <?php if ($pdfExists): ?>
                                    <a href="../<?= htmlspecialchars($summaryData['pdf_report_path']) ?>" target="_blank" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-download me-1"></i>فتح PDF
                                    </a>
                                <?php else: ?>
                                    <span class="badge bg-warning">الملف غير موجود</span>
                                    <a href="annual_closing.php?action=report&tenant_id=<?= $searchTenantId ?>&fiscal_year=<?= $searchYear ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-arrow-clockwise me-1"></i>إعادة توليد
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <a href="annual_closing.php?action=batch_details&tenant_id=<?= $searchTenantId ?>&fiscal_year=<?= $searchYear ?>" class="btn btn-outline-info">
                        <i class="bi bi-eye me-1"></i>عرض تفاصيل الإقفال الكاملة
                    </a>
                </div>
            </div>
        </div>
    </div>

    <?php elseif ($searched && !$summaryData): ?>
    <div class="sa-card">
        <div class="sa-card-body">
            <div class="sa-empty">
                <i class="bi bi-calendar-x"></i>
                <h5>لا توجد بيانات للسنة المالية <?= $searchYear ?></h5>
                <p class="text-muted">لم يتم إقفال هذه السنة بعد أو أن بيانات الإقفال غير متوفرة.</p>
                <a href="annual_closing.php?tenant_id=<?= $searchTenantId ?>&fiscal_year=<?= $searchYear ?>" class="btn btn-primary">
                    <i class="bi bi-file-earmark-lock2 me-1"></i>الذهاب للإقفال السنوي
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
