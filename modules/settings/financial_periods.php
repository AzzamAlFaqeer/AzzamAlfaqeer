<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

require_admin();

function fiscal_text(string $text): string
{
    return json_decode('"' . $text . '"', true) ?: $text;
}

function fiscal_available_columns(PDO $pdo): array
{
    $columns = [
        'period_type',
        'accounting_period_type',
        'fiscal_year_start_month',
        'allow_open_periods',
        'require_period_closure',
    ];

    $available = [];
    foreach ($columns as $column) {
        if (tenant_column_exists($pdo, 'institution_settings', $column)) {
            $available[] = $column;
        }
    }

    return $available;
}

function fiscal_normalize_period_type(string $value): string
{
    $value = trim(strtolower($value));
    if ($value === 'yearly') {
        return 'annually';
    }
    if ($value === 'semiannual') {
        return 'semi_annually';
    }

    return in_array($value, ['monthly', 'quarterly', 'semi_annually', 'annually'], true)
        ? $value
        : 'monthly';
}

function fiscal_current_year_from_start_month(int $startMonth): int
{
    $month = (int) date('n');
    $year = (int) date('Y');
    return $month >= $startMonth ? $year : ($year - 1);
}

function fiscal_build_periods(int $fiscalYear, string $periodType, int $startMonth): array
{
    $periodType = fiscal_normalize_period_type($periodType);
    $start = DateTimeImmutable::createFromFormat('!Y-n-j', $fiscalYear . '-' . $startMonth . '-1');
    if (!$start) {
        $start = new DateTimeImmutable(sprintf('%d-01-01', $fiscalYear));
    }

    $periods = [];
    if ($periodType === 'monthly') {
        for ($i = 0; $i < 12; $i++) {
            $pStart = $start->modify('+' . $i . ' months');
            $pEnd = $pStart->modify('+1 month -1 day');
            $periods[] = ['value' => $i + 1, 'name' => 'الفترة ' . ($i + 1), 'start' => $pStart->format('Y-m-d'), 'end' => $pEnd->format('Y-m-d')];
        }
        return $periods;
    }

    if ($periodType === 'quarterly') {
        for ($i = 0; $i < 4; $i++) {
            $pStart = $start->modify('+' . ($i * 3) . ' months');
            $pEnd = $pStart->modify('+3 months -1 day');
            $periods[] = ['value' => $i + 1, 'name' => 'الربع ' . ($i + 1), 'start' => $pStart->format('Y-m-d'), 'end' => $pEnd->format('Y-m-d')];
        }
        return $periods;
    }

    if ($periodType === 'semi_annually') {
        for ($i = 0; $i < 2; $i++) {
            $pStart = $start->modify('+' . ($i * 6) . ' months');
            $pEnd = $pStart->modify('+6 months -1 day');
            $periods[] = ['value' => $i + 1, 'name' => 'النصف ' . ($i + 1), 'start' => $pStart->format('Y-m-d'), 'end' => $pEnd->format('Y-m-d')];
        }
        return $periods;
    }

    $periods[] = [
        'value' => 1,
        'name' => 'السنة المالية',
        'start' => $start->format('Y-m-d'),
        'end' => $start->modify('+12 months -1 day')->format('Y-m-d'),
    ];

    return $periods;
}

function fiscal_lock_ranges_for_period(int $fiscalYear, string $periodType, int $periodValue): array
{
    $periodType = fiscal_normalize_period_type($periodType);

    $monthlyRange = [1, 12];
    $quarterlyRange = [1, 4];
    $semiRange = [1, 2];

    if ($periodType === 'monthly') {
        $month = max(1, min(12, $periodValue));
        $monthlyRange = [$month, $month];
        $quarter = (int) ceil($month / 3);
        $quarterlyRange = [$quarter, $quarter];
        $semi = $month <= 6 ? 1 : 2;
        $semiRange = [$semi, $semi];
    } elseif ($periodType === 'quarterly') {
        $quarter = max(1, min(4, $periodValue));
        $quarterlyRange = [$quarter, $quarter];
        $monthStart = (($quarter - 1) * 3) + 1;
        $monthlyRange = [$monthStart, $monthStart + 2];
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

function fiscal_unlock_period_locks(PDO $pdo, int $tenantId, int $fiscalYear, string $periodType, int $periodValue, int $actorId): int
{
    if (!auth_table_exists($pdo, 'period_locks')) {
        return 0;
    }

    $ranges = fiscal_lock_ranges_for_period($fiscalYear, $periodType, $periodValue);
    $stmt = $pdo->prepare("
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
    ");
    $stmt->execute([
        $actorId,
        $actorId,
        'فتح/مزامنة فترة محاسبية من إعدادات السنة المالية',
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

function fiscal_sync_accounting_periods(PDO $pdo, int $tenantId, int $startMonth, string $periodType, int $actorId = 0): int
{
    if (!auth_table_exists($pdo, 'accounting_periods')) {
        return -1;
    }

    $periodType = fiscal_normalize_period_type($periodType);
    $startMonth = max(1, min(12, $startMonth));
    $currentFiscalYear = fiscal_current_year_from_start_month($startMonth);
    $years = [$currentFiscalYear, $currentFiscalYear + 1];

    $stmt = $pdo->prepare("
        INSERT INTO accounting_periods
            (tenant_id, fiscal_year, period_name, period_type, period_value, start_date, end_date, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'open')
        ON CONFLICT (tenant_id, fiscal_year, period_type, period_value)
        DO UPDATE SET
            period_name = EXCLUDED.period_name,
            start_date = EXCLUDED.start_date,
            end_date = EXCLUDED.end_date,
            updated_at = NOW()
        WHERE accounting_periods.status = 'open'
    ");

    $affected = 0;
    foreach ($years as $year) {
        foreach (fiscal_build_periods($year, $periodType, $startMonth) as $period) {
            $stmt->execute([
                $tenantId,
                $year,
                $period['name'],
                $periodType,
                (int) $period['value'],
                $period['start'],
                $period['end'],
            ]);
            $affected += $stmt->rowCount();
            if ($stmt->rowCount() > 0) {
                fiscal_unlock_period_locks($pdo, $tenantId, $year, $periodType, (int) $period['value'], $actorId);
            }
        }
    }

    return $affected;
}

$page_title = fiscal_text('\u0627\u0644\u0633\u0646\u0629 \u0627\u0644\u0645\u0627\u0644\u064a\u0629 \u0648\u0627\u0644\u0641\u062a\u0631\u0627\u062a');
$success_message = '';
$error_message = '';
$tenantId = current_tenant_id();

$defaults = [
    'period_type' => 'monthly',
    'accounting_period_type' => 'monthly',
    'fiscal_year_start_month' => 1,
    'allow_open_periods' => 0,
    'require_period_closure' => 1,
];

if (!auth_table_exists($pdo, 'institution_settings')) {
    $error_message = fiscal_text('\u062c\u062f\u0648\u0644 \u0628\u064a\u0627\u0646\u0627\u062a \u0627\u0644\u0645\u0624\u0633\u0633\u0629 \u063a\u064a\u0631 \u0645\u0648\u062c\u0648\u062f.');
    $settings = $defaults;
} else {
    $available = fiscal_available_columns($pdo);
    $select = ['id'];
    if (tenant_column_exists($pdo, 'institution_settings', 'tenant_id')) {
        $select[] = 'tenant_id';
    }
    foreach ($available as $column) {
        $select[] = $column;
    }

    $stmt = $pdo->prepare('SELECT ' . implode(', ', $select) . ' FROM institution_settings WHERE tenant_id = ? ORDER BY id ASC LIMIT 1');
    $stmt->execute([$tenantId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $settings = array_merge($defaults, $row);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_valid_csrf();
        $action = (string) ($_POST['action'] ?? 'save_settings');

        try {
            if ($action === 'save_settings') {
                $periodType = fiscal_normalize_period_type((string) ($_POST['accounting_period_type'] ?? 'monthly'));
                $startMonth = (int) ($_POST['fiscal_year_start_month'] ?? 1);
                $startMonth = max(1, min(12, $startMonth));
                $allowOpenPeriods = !empty($_POST['allow_open_periods']) ? 1 : 0;
                $requirePeriodClosure = !empty($_POST['require_period_closure']) ? 1 : 0;

                $fieldMap = [
                    'period_type' => $periodType,
                    'accounting_period_type' => $periodType,
                    'fiscal_year_start_month' => $startMonth,
                    'allow_open_periods' => $allowOpenPeriods,
                    'require_period_closure' => $requirePeriodClosure,
                ];

                $assignments = [];
                $params = [];
                foreach ($fieldMap as $column => $value) {
                    if (in_array($column, $available, true)) {
                        $assignments[] = $column . ' = ?';
                        $params[] = $value;
                    }
                }

                if (tenant_column_exists($pdo, 'institution_settings', 'updated_by')) {
                    $assignments[] = 'updated_by = ?';
                    $params[] = (int) ($_SESSION['user_id'] ?? 0);
                }

                if (!empty($assignments)) {
                    $params[] = (int) ($settings['id'] ?? 0);
                    $params[] = $tenantId;
                    $updateStmt = $pdo->prepare('UPDATE institution_settings SET ' . implode(', ', $assignments) . ' WHERE id = ? AND tenant_id = ?');
                    $updateStmt->execute($params);
                }

                $syncAffected = fiscal_sync_accounting_periods($pdo, $tenantId, $startMonth, $periodType, (int) ($_SESSION['user_id'] ?? 0));
                $success_message = fiscal_text('\u062a\u0645 \u062d\u0641\u0638 \u0625\u0639\u062f\u0627\u062f\u0627\u062a \u0627\u0644\u0633\u0646\u0629 \u0627\u0644\u0645\u0627\u0644\u064a\u0629 \u0648\u0627\u0644\u0641\u062a\u0631\u0627\u062a \u0628\u0646\u062c\u0627\u062d.');
                if ($syncAffected >= 0) {
                    $success_message .= ' ' . fiscal_text('\u062a\u0645\u062a \u0645\u0632\u0627\u0645\u0646\u0629 \u0627\u0644\u0641\u062a\u0631\u0627\u062a \u062a\u0644\u0642\u0627\u0626\u064a\u0627.');
                }
            }

            if ($action === 'sync_periods') {
                $periodType = fiscal_normalize_period_type((string) ($settings['accounting_period_type'] ?? 'monthly'));
                $startMonth = max(1, min(12, (int) ($settings['fiscal_year_start_month'] ?? 1)));
                $syncAffected = fiscal_sync_accounting_periods($pdo, $tenantId, $startMonth, $periodType, (int) ($_SESSION['user_id'] ?? 0));
                if ($syncAffected < 0) {
                    throw new RuntimeException(fiscal_text('\u062c\u062f\u0648\u0644 accounting_periods \u063a\u064a\u0631 \u0645\u0648\u062c\u0648\u062f.'));
                }
                $success_message = fiscal_text('\u062a\u0645\u062a \u0625\u0639\u0627\u062f\u0629 \u062a\u0648\u0644\u064a\u062f/\u0645\u0632\u0627\u0645\u0646\u0629 \u0627\u0644\u0641\u062a\u0631\u0627\u062a \u0628\u0646\u062c\u0627\u062d.');
            }
        } catch (Throwable $e) {
            $error_message = $e->getMessage();
        }

        $stmt->execute([$tenantId]);
        $settings = array_merge($defaults, $stmt->fetch(PDO::FETCH_ASSOC) ?: []);
    }
}

$periodType = fiscal_normalize_period_type((string) ($settings['accounting_period_type'] ?? 'monthly'));
$startMonth = max(1, min(12, (int) ($settings['fiscal_year_start_month'] ?? 1)));
$currentFiscalYear = fiscal_current_year_from_start_month($startMonth);
$previewCurrent = fiscal_build_periods($currentFiscalYear, $periodType, $startMonth);
$previewNext = fiscal_build_periods($currentFiscalYear + 1, $periodType, $startMonth);

$monthLabels = [
    1 => fiscal_text('\u064a\u0646\u0627\u064a\u0631'),
    2 => fiscal_text('\u0641\u0628\u0631\u0627\u064a\u0631'),
    3 => fiscal_text('\u0645\u0627\u0631\u0633'),
    4 => fiscal_text('\u0623\u0628\u0631\u064a\u0644'),
    5 => fiscal_text('\u0645\u0627\u064a\u0648'),
    6 => fiscal_text('\u064a\u0648\u0646\u064a\u0648'),
    7 => fiscal_text('\u064a\u0648\u0644\u064a\u0648'),
    8 => fiscal_text('\u0623\u063a\u0633\u0637\u0633'),
    9 => fiscal_text('\u0633\u0628\u062a\u0645\u0628\u0631'),
    10 => fiscal_text('\u0623\u0643\u062a\u0648\u0628\u0631'),
    11 => fiscal_text('\u0646\u0648\u0641\u0645\u0628\u0631'),
    12 => fiscal_text('\u062f\u064a\u0633\u0645\u0628\u0631'),
];

include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-xl-10">
            <?php if ($success_message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><?php echo fiscal_text('\u0636\u0628\u0637 \u0627\u0644\u0633\u0646\u0629 \u0627\u0644\u0645\u0627\u0644\u064a\u0629 \u0648\u0627\u0644\u0641\u062a\u0631\u0627\u062a'); ?></span>
                    <a href="/car_detailing_system/modules/reports/periods.php" class="btn btn-sm btn-outline-primary"><?php echo fiscal_text('\u0625\u062f\u0627\u0631\u0629 \u0627\u0644\u0641\u062a\u0631\u0627\u062a'); ?></a>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="action" value="save_settings">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label"><?php echo fiscal_text('\u0646\u0648\u0639 \u0627\u0644\u0641\u062a\u0631\u0627\u062a \u0627\u0644\u0645\u062d\u0627\u0633\u0628\u064a\u0629'); ?></label>
                                <select class="form-select" name="accounting_period_type">
                                    <option value="monthly" <?php echo $periodType === 'monthly' ? 'selected' : ''; ?>><?php echo fiscal_text('\u0634\u0647\u0631\u064a\u0629 (\u0627\u0641\u062a\u0631\u0627\u0636\u064a)'); ?></option>
                                    <option value="quarterly" <?php echo $periodType === 'quarterly' ? 'selected' : ''; ?>><?php echo fiscal_text('\u0631\u0628\u0639 \u0633\u0646\u0648\u064a\u0629'); ?></option>
                                    <option value="semi_annually" <?php echo $periodType === 'semi_annually' ? 'selected' : ''; ?>><?php echo fiscal_text('\u0646\u0635\u0641 \u0633\u0646\u0648\u064a\u0629'); ?></option>
                                    <option value="annually" <?php echo $periodType === 'annually' ? 'selected' : ''; ?>><?php echo fiscal_text('\u0633\u0646\u0648\u064a\u0629'); ?></option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label"><?php echo fiscal_text('\u0628\u062f\u0627\u064a\u0629 \u0627\u0644\u0633\u0646\u0629 \u0627\u0644\u0645\u0627\u0644\u064a\u0629'); ?></label>
                                <select class="form-select" name="fiscal_year_start_month">
                                    <?php foreach ($monthLabels as $monthNo => $label): ?>
                                        <option value="<?php echo $monthNo; ?>" <?php echo $startMonth === $monthNo ? 'selected' : ''; ?>><?php echo htmlspecialchars((string) $label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text"><?php echo fiscal_text('\u0627\u0644\u0627\u0641\u062a\u0631\u0627\u0636\u064a: \u064a\u0646\u0627\u064a\u0631 (\u0633\u0646\u0629 \u0645\u064a\u0644\u0627\u062f\u064a\u0629).'); ?></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label"><?php echo fiscal_text('\u0633\u064a\u0627\u0633\u0627\u062a \u0627\u0644\u062a\u0631\u062d\u064a\u0644 \u0648\u0627\u0644\u0625\u0642\u0641\u0627\u0644'); ?></label>
                                <div class="border rounded p-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="allow_open_periods" value="1" id="allowOpenPeriods" <?php echo ((int) ($settings['allow_open_periods'] ?? 0) === 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="allowOpenPeriods"><?php echo fiscal_text('\u0627\u0644\u0633\u0645\u0627\u062d \u0628\u0627\u0644\u062a\u0631\u062d\u064a\u0644 \u0639\u0646\u062f \u063a\u064a\u0627\u0628 \u0641\u062a\u0631\u0629 \u0645\u0641\u062a\u0648\u062d\u0629'); ?></label>
                                    </div>
                                    <div class="form-check mt-1">
                                        <input class="form-check-input" type="checkbox" name="require_period_closure" value="1" id="requirePeriodClosure" <?php echo ((int) ($settings['require_period_closure'] ?? 1) === 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="requirePeriodClosure"><?php echo fiscal_text('\u0625\u0644\u0632\u0627\u0645 \u0627\u0644\u062a\u062d\u0642\u0642 \u0645\u0646 \u0625\u0642\u0641\u0627\u0644 \u0627\u0644\u0641\u062a\u0631\u0627\u062a'); ?></label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <button type="submit" class="btn btn-primary"><?php echo fiscal_text('\u062d\u0641\u0638 \u0627\u0644\u0625\u0639\u062f\u0627\u062f\u0627\u062a \u0648\u0645\u0632\u0627\u0645\u0646\u0629 \u0627\u0644\u0641\u062a\u0631\u0627\u062a'); ?></button>
                        </div>
                    </form>

                    <form method="POST" class="mt-2">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="action" value="sync_periods">
                        <button type="submit" class="btn btn-outline-secondary btn-sm"><?php echo fiscal_text('\u0625\u0639\u0627\u062f\u0629 \u062a\u0648\u0644\u064a\u062f \u0627\u0644\u0641\u062a\u0631\u0627\u062a \u0627\u0644\u062d\u0627\u0644\u064a\u0629 \u0648\u0627\u0644\u0642\u0627\u062f\u0645\u0629'); ?></button>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header">
                    <?php echo fiscal_text('\u0645\u0639\u0627\u064a\u0646\u0629 \u0627\u0644\u0641\u062a\u0631\u0627\u062a \u062d\u0633\u0628 \u0627\u0644\u0625\u0639\u062f\u0627\u062f\u0627\u062a'); ?>
                    <span class="text-muted small">(<?php echo fiscal_text('\u0627\u0644\u0633\u0646\u0629 \u0627\u0644\u062d\u0627\u0644\u064a\u0629'); ?>: <?php echo (int) $currentFiscalYear; ?>)</span>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6><?php echo fiscal_text('\u0641\u062a\u0631\u0627\u062a \u0627\u0644\u0633\u0646\u0629'); ?> <?php echo (int) $currentFiscalYear; ?></h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th><?php echo fiscal_text('\u0627\u0644\u0627\u0633\u0645'); ?></th>
                                            <th><?php echo fiscal_text('\u0645\u0646'); ?></th>
                                            <th><?php echo fiscal_text('\u0625\u0644\u0649'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($previewCurrent as $p): ?>
                                            <tr>
                                                <td><?php echo (int) $p['value']; ?></td>
                                                <td><?php echo htmlspecialchars((string) $p['name']); ?></td>
                                                <td><?php echo htmlspecialchars((string) $p['start']); ?></td>
                                                <td><?php echo htmlspecialchars((string) $p['end']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6><?php echo fiscal_text('\u0641\u062a\u0631\u0627\u062a \u0627\u0644\u0633\u0646\u0629'); ?> <?php echo (int) ($currentFiscalYear + 1); ?></h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th><?php echo fiscal_text('\u0627\u0644\u0627\u0633\u0645'); ?></th>
                                            <th><?php echo fiscal_text('\u0645\u0646'); ?></th>
                                            <th><?php echo fiscal_text('\u0625\u0644\u0649'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($previewNext as $p): ?>
                                            <tr>
                                                <td><?php echo (int) $p['value']; ?></td>
                                                <td><?php echo htmlspecialchars((string) $p['name']); ?></td>
                                                <td><?php echo htmlspecialchars((string) $p['start']); ?></td>
                                                <td><?php echo htmlspecialchars((string) $p['end']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
