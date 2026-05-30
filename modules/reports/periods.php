<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

require_admin();
require_valid_csrf();

$tenantId = current_tenant_id();
$page_title = 'الفترات المحاسبية';
$message = '';
$error = '';

$arabicMonths = [
    1 => 'يناير',
    2 => 'فبراير',
    3 => 'مارس',
    4 => 'أبريل',
    5 => 'مايو',
    6 => 'يونيو',
    7 => 'يوليو',
    8 => 'أغسطس',
    9 => 'سبتمبر',
    10 => 'أكتوبر',
    11 => 'نوفمبر',
    12 => 'ديسمبر',
];

$periodTypeLabels = [
    'monthly' => 'شهرية',
    'quarterly' => 'ربع سنوية',
    'semi_annually' => 'نصف سنوية',
    'annually' => 'سنوية',
];

function normalize_period_type(string $value): string
{
    $legacyMap = [
        'yearly' => 'annually',
        'semiannual' => 'semi_annually',
    ];
    if (isset($legacyMap[$value])) {
        $value = $legacyMap[$value];
    }

    $allowed = ['monthly', 'quarterly', 'semi_annually', 'annually'];
    return in_array($value, $allowed, true) ? $value : 'monthly';
}

function format_period_create_button_text(string $periodType): string
{
    if ($periodType === 'monthly') {
        return 'إنشاء 12 فترة';
    }
    if ($periodType === 'quarterly') {
        return 'إنشاء 4 فترات';
    }
    if ($periodType === 'semi_annually') {
        return 'إنشاء فترتين';
    }
    return 'إنشاء فترة واحدة';
}

function build_fiscal_periods(int $fiscalYear, string $periodType, int $fiscalStartMonth, array $arabicMonths): array
{
    $periods = [];
    $fiscalStartMonth = max(1, min(12, $fiscalStartMonth));

    $monthYearAtOffset = static function (int $offset) use ($fiscalYear, $fiscalStartMonth): array {
        $absolute = ($fiscalStartMonth - 1) + $offset;
        $year = $fiscalYear + intdiv($absolute, 12);
        $month = ($absolute % 12) + 1;
        return [$year, $month];
    };

    if ($periodType === 'monthly') {
        for ($i = 0; $i < 12; $i++) {
            [$startYear, $startMonth] = $monthYearAtOffset($i);
            $startDate = sprintf('%04d-%02d-01', $startYear, $startMonth);
            $endDate = date('Y-m-t', strtotime($startDate));
            $periods[] = [
                'value' => $i + 1,
                'name' => ($arabicMonths[$startMonth] ?? date('F', strtotime($startDate))) . ' ' . $startYear,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ];
        }
        return $periods;
    }

    if ($periodType === 'quarterly') {
        $quarterNames = [1 => 'الربع الأول', 2 => 'الربع الثاني', 3 => 'الربع الثالث', 4 => 'الربع الرابع'];
        for ($q = 1; $q <= 4; $q++) {
            $startOffset = ($q - 1) * 3;
            $endOffset = $startOffset + 2;
            [$startYear, $startMonth] = $monthYearAtOffset($startOffset);
            [$endYear, $endMonth] = $monthYearAtOffset($endOffset);
            $startDate = sprintf('%04d-%02d-01', $startYear, $startMonth);
            $endDate = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $endYear, $endMonth)));
            $periods[] = [
                'value' => $q,
                'name' => $quarterNames[$q] . ' ' . $fiscalYear,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ];
        }
        return $periods;
    }

    if ($periodType === 'semi_annually') {
        $halfNames = [1 => 'النصف الأول', 2 => 'النصف الثاني'];
        for ($half = 1; $half <= 2; $half++) {
            $startOffset = ($half - 1) * 6;
            $endOffset = $startOffset + 5;
            [$startYear, $startMonth] = $monthYearAtOffset($startOffset);
            [$endYear, $endMonth] = $monthYearAtOffset($endOffset);
            $startDate = sprintf('%04d-%02d-01', $startYear, $startMonth);
            $endDate = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $endYear, $endMonth)));
            $periods[] = [
                'value' => $half,
                'name' => $halfNames[$half] . ' ' . $fiscalYear,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ];
        }
        return $periods;
    }

    [$startYear, $startMonth] = $monthYearAtOffset(0);
    [$endYear, $endMonth] = $monthYearAtOffset(11);
    $startDate = sprintf('%04d-%02d-01', $startYear, $startMonth);
    $endDate = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $endYear, $endMonth)));
    return [[
        'value' => 1,
        'name' => 'السنة المالية ' . $fiscalYear,
        'start_date' => $startDate,
        'end_date' => $endDate,
    ]];
}

function period_lock_ranges_for_period(array $periodRow): array
{
    $fiscalYear = (int) ($periodRow['fiscal_year'] ?? 0);
    $periodType = normalize_period_type((string) ($periodRow['period_type'] ?? 'monthly'));
    $periodValue = (int) ($periodRow['period_value'] ?? 0);

    if ($fiscalYear <= 0) {
        return [];
    }

    $monthlyRange = [1, 12];
    $quarterlyRange = [1, 4];
    $semiRange = [1, 2];

    if ($periodType === 'monthly') {
        $month = max(1, min(12, $periodValue));
        $monthlyRange = [$month, $month];
        $quarterly = (int) ceil($month / 3);
        $quarterlyRange = [$quarterly, $quarterly];
        $semi = $month <= 6 ? 1 : 2;
        $semiRange = [$semi, $semi];
    } elseif ($periodType === 'quarterly') {
        $quarter = max(1, min(4, $periodValue));
        $quarterlyRange = [$quarter, $quarter];
        $monthlyStart = (($quarter - 1) * 3) + 1;
        $monthlyRange = [$monthlyStart, $monthlyStart + 2];
        $semi = $quarter <= 2 ? 1 : 2;
        $semiRange = [$semi, $semi];
    } elseif ($periodType === 'semi_annually') {
        $half = max(1, min(2, $periodValue));
        $semiRange = [$half, $half];
        $monthlyRange = $half === 1 ? [1, 6] : [7, 12];
        $quarterlyRange = $half === 1 ? [1, 2] : [3, 4];
    }

    return [
        'fiscal_year' => $fiscalYear,
        'monthly' => $monthlyRange,
        'quarterly' => $quarterlyRange,
        'semi_annually' => $semiRange,
    ];
}

function unlock_period_locks_for_period(PDO $pdo, int $tenantId, array $periodRow, int $actorId, string $reason): int
{
    if (!table_exists($pdo, 'period_locks')) {
        return 0;
    }

    $ranges = period_lock_ranges_for_period($periodRow);
    if ($ranges === []) {
        return 0;
    }

    $sql = "
        UPDATE period_locks
        SET
            is_locked = false,
            unlock_requested_by = ?,
            unlock_requested_at = NOW(),
            unlock_approved_by = ?,
            unlock_approved_at = NOW(),
            unlock_reason = ?
        WHERE tenant_id = ?
          AND fiscal_year = ?
          AND is_locked = true
          AND (
                period_type IN ('yearly', 'annually')
             OR (period_type = 'semi_annually' AND period_value BETWEEN ? AND ?)
             OR (period_type = 'quarterly' AND period_value BETWEEN ? AND ?)
             OR (period_type = 'monthly' AND period_value BETWEEN ? AND ?)
          )
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $actorId,
        $actorId,
        $reason,
        $tenantId,
        (int) $ranges['fiscal_year'],
        (int) $ranges['semi_annually'][0],
        (int) $ranges['semi_annually'][1],
        (int) $ranges['quarterly'][0],
        (int) $ranges['quarterly'][1],
        (int) $ranges['monthly'][0],
        (int) $ranges['monthly'][1],
    ]);

    return $stmt->rowCount();
}

$settingsStmt = $pdo->prepare("SELECT accounting_period_type, fiscal_year_start_month FROM institution_settings WHERE tenant_id = ? LIMIT 1");
$settingsStmt->execute([$tenantId]);
$settings = $settingsStmt->fetch(PDO::FETCH_ASSOC) ?: [];
$periodTypeSetting = normalize_period_type((string) ($settings['accounting_period_type'] ?? 'monthly'));
$fiscalYearStartMonth = (int) ($settings['fiscal_year_start_month'] ?? 1);
if ($fiscalYearStartMonth < 1 || $fiscalYearStartMonth > 12) {
    $fiscalYearStartMonth = 1;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '')) {
        $action = (string) $_POST['action'];

        if ($action === 'create_periods') {
            $year = (int) ($_POST['year'] ?? date('Y'));
            $selectedPeriodType = normalize_period_type((string) ($_POST['period_type'] ?? $periodTypeSetting));
            $created = 0;

            $periodsToCreate = build_fiscal_periods($year, $selectedPeriodType, $fiscalYearStartMonth, $arabicMonths);

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO accounting_periods (tenant_id, fiscal_year, period_name, period_type, period_value, start_date, end_date, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'open')
                    ON CONFLICT (tenant_id, fiscal_year, period_type, period_value)
                    DO UPDATE SET
                        period_name = EXCLUDED.period_name,
                        start_date = EXCLUDED.start_date,
                        end_date = EXCLUDED.end_date,
                        updated_at = NOW()
                    WHERE accounting_periods.status = 'open'
                ");

                foreach ($periodsToCreate as $periodRow) {
                    $stmt->execute([
                        $tenantId,
                        $year,
                        $periodRow['name'],
                        $selectedPeriodType,
                        $periodRow['value'],
                        $periodRow['start_date'],
                        $periodRow['end_date'],
                    ]);
                    if ($stmt->rowCount() > 0) {
                        $created++;
                        unlock_period_locks_for_period(
                            $pdo,
                            $tenantId,
                            [
                                'fiscal_year' => $year,
                                'period_type' => $selectedPeriodType,
                                'period_value' => $periodRow['value'],
                            ],
                            (int) ($_SESSION['user_id'] ?? 0),
                            'فتح/مزامنة فترة محاسبية من شاشة الفترات'
                        );
                    }
                }

                $pdo->commit();
                $typeLabel = $periodTypeLabels[$selectedPeriodType] ?? $selectedPeriodType;
                $message = "تم إنشاء/تحديث {$created} فترة {$typeLabel} للسنة المالية {$year}";
            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = 'خطأ في إنشاء الفترات: ' . $e->getMessage();
            }
        }

        if ($action === 'close_period') {
            $periodId = (int) ($_POST['period_id'] ?? 0);
            $userId = (int) ($_SESSION['user_id'] ?? 0);
            $stmt = $pdo->prepare("
                UPDATE accounting_periods
                SET status = 'closed', closed_at = NOW(), closed_by = ?
                WHERE id = ? AND tenant_id = ? AND status = 'open'
            ");
            $stmt->execute([$userId, $periodId, $tenantId]);
            $message = $stmt->rowCount() > 0 ? 'تم إغلاق الفترة بنجاح' : 'لم يتم تحديث أي فترة (قد تكون مغلقة مسبقًا)';
        }

        if ($action === 'reopen_period') {
            $periodId = (int) ($_POST['period_id'] ?? 0);
            $actorId = (int) ($_SESSION['user_id'] ?? 0);

            $periodLookupStmt = $pdo->prepare("
                SELECT id, tenant_id, fiscal_year, period_type, period_value, period_name, status
                FROM accounting_periods
                WHERE id = ? AND tenant_id = ?
                LIMIT 1
            ");
            $periodLookupStmt->execute([$periodId, $tenantId]);
            $periodRow = $periodLookupStmt->fetch(PDO::FETCH_ASSOC);

            if (!$periodRow) {
                $error = 'الفترة المطلوبة غير موجودة.';
            } else {
                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare("
                        UPDATE accounting_periods
                        SET status = 'open', closed_at = NULL, closed_by = NULL
                        WHERE id = ? AND tenant_id = ? AND status = 'closed'
                    ");
                    $stmt->execute([$periodId, $tenantId]);

                    if ($stmt->rowCount() > 0) {
                        $unlockCount = unlock_period_locks_for_period(
                            $pdo,
                            $tenantId,
                            $periodRow,
                            $actorId,
                            'إعادة فتح الفترة المحاسبية من شاشة الفترات'
                        );
                        $pdo->commit();
                        $message = 'تمت إعادة فتح الفترة';
                        if ($unlockCount > 0) {
                            $message .= " وتم رفع {$unlockCount} قفل محاسبي مرتبط بها.";
                        }
                    } else {
                        $pdo->commit();
                        $message = 'لم يتم تحديث أي فترة (قد تكون مفتوحة مسبقًا)';
                    }
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    $error = 'تعذر إعادة فتح الفترة: ' . $e->getMessage();
                }
            }
        }

        if ($action === 'close_old_periods') {
            $beforeDate = (string) ($_POST['before_date'] ?? date('Y-m-01'));
            $currentUserId = (int) ($_SESSION['user_id'] ?? 0);

            $stmt = $pdo->prepare("
                UPDATE accounting_periods
                SET status = 'closed', closed_at = NOW(), closed_by = ?
                WHERE tenant_id = ? AND status = 'open' AND end_date < ?
            ");
            $stmt->execute([$currentUserId, $tenantId, $beforeDate]);
            $count = $stmt->rowCount();
            $message = "تم إغلاق {$count} فترة قديمة";
        }
    }

    $filterYear = isset($_GET['year']) ? (int) $_GET['year'] : null;
    $filterType = isset($_GET['type']) ? normalize_period_type((string) $_GET['type']) : null;

    $periodsQuery = "SELECT * FROM accounting_periods WHERE tenant_id = ?";
    $params = [$tenantId];
    if ($filterYear) {
        $periodsQuery .= " AND fiscal_year = ?";
        $params[] = $filterYear;
    }
    if ($filterType) {
        $periodsQuery .= " AND period_type = ?";
        $params[] = $filterType;
    }
    $periodsQuery .= " ORDER BY fiscal_year DESC, start_date ASC, period_value ASC";

    $periodsStmt = $pdo->prepare($periodsQuery);
    $periodsStmt->execute($params);
    $periods = $periodsStmt->fetchAll();

    $yearStmt = $pdo->prepare("SELECT DISTINCT fiscal_year FROM accounting_periods WHERE tenant_id = ? ORDER BY fiscal_year DESC");
    $yearStmt->execute([$tenantId]);
    $availableYears = $yearStmt->fetchAll(PDO::FETCH_COLUMN);

    $availableTypesStmt = $pdo->prepare("SELECT DISTINCT period_type FROM accounting_periods WHERE tenant_id = ? ORDER BY period_type ASC");
    $availableTypesStmt->execute([$tenantId]);
    $availableTypesRaw = $availableTypesStmt->fetchAll(PDO::FETCH_COLUMN);
    $availableTypes = [];
    foreach ($availableTypesRaw as $rawType) {
        $normalized = normalize_period_type((string) $rawType);
        $availableTypes[$normalized] = $periodTypeLabels[$normalized] ?? $normalized;
    }

    $currentPeriodStmt = $pdo->prepare("
        SELECT * FROM accounting_periods
        WHERE tenant_id = ? AND period_type = ? AND start_date <= CURRENT_DATE AND end_date >= CURRENT_DATE AND status = 'open'
        ORDER BY start_date DESC
        LIMIT 1
    ");
    $currentPeriodStmt->execute([$tenantId, $periodTypeSetting]);
    $currentPeriod = $currentPeriodStmt->fetch();

    $openOldCountStmt = $pdo->prepare("
        SELECT COUNT(*) FROM accounting_periods
        WHERE tenant_id = ? AND status = 'open' AND end_date < CURRENT_DATE
    ");
    $openOldCountStmt->execute([$tenantId]);
    $openOldCount = (int) $openOldCountStmt->fetchColumn();
} catch (PDOException $e) {
    $error = 'خطأ في قاعدة البيانات: ' . $e->getMessage();
    $periods = [];
    $availableYears = [];
    $availableTypes = [];
    $currentPeriod = null;
    $openOldCount = 0;
}
?>

<?php include '../../includes/header.php'; ?>

<?php if ($message): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($error); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="alert alert-light border">
    <i class="fas fa-sliders-h me-2"></i>
    نوع الفترة الافتراضي: <strong><?php echo htmlspecialchars($periodTypeLabels[$periodTypeSetting] ?? $periodTypeSetting); ?></strong>
    | بداية السنة المالية: <strong><?php echo htmlspecialchars($arabicMonths[$fiscalYearStartMonth] ?? (string) $fiscalYearStartMonth); ?></strong>
</div>

<?php if ($currentPeriod): ?>
<div class="alert alert-info">
    <i class="fas fa-calendar-check me-2"></i>
    <strong>الفترة الحالية:</strong> <?php echo htmlspecialchars($currentPeriod['period_name']); ?>
    (<?php echo htmlspecialchars((string) $currentPeriod['start_date']); ?> - <?php echo htmlspecialchars((string) $currentPeriod['end_date']); ?>)
</div>
<?php endif; ?>

<?php if ($openOldCount > 0): ?>
<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle me-2"></i>
    لديك <?php echo $openOldCount; ?> فترة مفتوحة تحتاج للإغلاق
</div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">
                <i class="fas fa-plus-circle me-2"></i>إنشاء فترات جديدة
            </div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="action" value="create_periods">
                    <div class="col-md-4">
                        <label class="form-label">السنة المالية</label>
                        <select name="year" class="form-select">
                            <?php for ($y = date('Y') - 5; $y <= date('Y') + 3; $y++): ?>
                                <option value="<?php echo $y; ?>" <?php echo $y === (int) date('Y') ? 'selected' : ''; ?>><?php echo $y; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">نوع الفترة</label>
                        <select name="period_type" class="form-select">
                            <?php foreach ($periodTypeLabels as $typeCode => $typeLabel): ?>
                                <option value="<?php echo htmlspecialchars($typeCode); ?>" <?php echo $typeCode === $periodTypeSetting ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($typeLabel); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-calendar-plus me-2"></i>
                            <?php echo htmlspecialchars(format_period_create_button_text($periodTypeSetting)); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">
                <i class="fas fa-lock me-2"></i>إغلاق الفترات القديمة
            </div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="action" value="close_old_periods">
                    <div class="col-md-7">
                        <label class="form-label">إغلاق كل الفترات قبل</label>
                        <input type="date" name="before_date" class="form-control" value="<?php echo date('Y-m-01'); ?>">
                    </div>
                    <div class="col-md-5 d-flex align-items-end">
                        <button type="submit" class="btn btn-warning w-100" onclick="return confirm('هل أنت متأكد من إغلاق كل الفترات قبل هذا التاريخ؟')">
                            <i class="fas fa-clock me-2"></i>إغلاق المتقدم
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-list me-2"></i>الفترات المحاسبية</span>
        <form method="GET" class="d-flex gap-2 mb-0">
            <select name="year" class="form-select form-select-sm" style="width: auto;">
                <option value="">كل السنوات</option>
                <?php foreach ($availableYears as $y): ?>
                    <option value="<?php echo htmlspecialchars((string) $y); ?>" <?php echo ((int) $filterYear === (int) $y) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars((string) $y); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="type" class="form-select form-select-sm" style="width: auto;">
                <option value="">كل الأنواع</option>
                <?php foreach ($periodTypeLabels as $typeCode => $typeLabel): ?>
                    <option value="<?php echo htmlspecialchars($typeCode); ?>" <?php echo ($filterType === $typeCode) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($typeLabel); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary">تصفية</button>
            <?php if ($filterYear || $filterType): ?>
                <a href="periods.php" class="btn btn-sm btn-outline-secondary">إظهار الكل</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered mb-0">
                <thead class="table-light">
                    <tr>
                        <th>السنة المالية</th>
                        <th>النوع</th>
                        <th>الفترة</th>
                        <th>من</th>
                        <th>إلى</th>
                        <th>الحالة</th>
                        <th width="120">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $currentGroup = null;
                    foreach ($periods as $p):
                        $groupKey = (string) $p['fiscal_year'] . '|' . (string) $p['period_type'];
                        if ($currentGroup !== $groupKey) {
                            $currentGroup = $groupKey;
                            $typeLabel = $periodTypeLabels[normalize_period_type((string) $p['period_type'])] ?? (string) $p['period_type'];
                            echo '<tr class="table-secondary fw-bold"><td colspan="7">السنة المالية ' . htmlspecialchars((string) $p['fiscal_year']) . ' - ' . htmlspecialchars($typeLabel) . '</td></tr>';
                        }
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars((string) $p['fiscal_year']); ?></td>
                            <td><?php echo htmlspecialchars($periodTypeLabels[normalize_period_type((string) $p['period_type'])] ?? (string) $p['period_type']); ?></td>
                            <td><?php echo htmlspecialchars((string) $p['period_name']); ?></td>
                            <td><?php echo htmlspecialchars((string) $p['start_date']); ?></td>
                            <td><?php echo htmlspecialchars((string) $p['end_date']); ?></td>
                            <td>
                                <?php if ($p['status'] === 'open'): ?>
                                    <span class="badge bg-success">مفتوحة</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">مغلقة</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p['status'] === 'open'): ?>
                                    <form method="POST" class="d-inline">
                                        <?php echo csrf_input(); ?>
                                        <input type="hidden" name="action" value="close_period">
                                        <input type="hidden" name="period_id" value="<?php echo (int) $p['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('هل أنت متأكد من إغلاق الفترة؟')">
                                            <i class="fas fa-lock"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" class="d-inline">
                                        <?php echo csrf_input(); ?>
                                        <input type="hidden" name="action" value="reopen_period">
                                        <input type="hidden" name="period_id" value="<?php echo (int) $p['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-success" onclick="return confirm('هل أنت متأكد من إعادة فتح هذه الفترة؟')">
                                            <i class="fas fa-unlock"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($periods)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">لا توجد فترات محاسبية</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
