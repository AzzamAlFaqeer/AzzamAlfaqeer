<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

require_admin();

function institution_text(string $text): string
{
    return json_decode('"' . $text . '"', true) ?: $text;
}

$page_title = institution_text('\u0628\u064a\u0627\u0646\u0627\u062a \u0627\u0644\u0645\u0624\u0633\u0633\u0629');
$success_message = '';
$error_message = '';
$tenantId = current_tenant_id();
$settingsTableExists = auth_table_exists($pdo, 'institution_settings');
$hasTenantColumn = $settingsTableExists && function_exists('tenant_column_exists') && tenant_column_exists($pdo, 'institution_settings', 'tenant_id');

function institution_available_setting_columns(PDO $pdo): array
{
    $columns = [
        'shop_name_ar',
        'shop_name_en',
        'address_ar',
        'address_en',
        'phone',
        'email',
        'commercial_register',
        'tax_number',
        'logo_path',
        'period_type',
        'accounting_period_type',
        'fiscal_year_start_month',
        'allow_open_periods',
        'require_period_closure',
        'require_employee_for_invoice',
        'currency_code',
        'currency_symbol',
        'vat_rate',
    ];

    $available = [];
    foreach ($columns as $column) {
        if (tenant_column_exists($pdo, 'institution_settings', $column)) {
            $available[] = $column;
        }
    }

    return $available;
}

function institution_load_settings(PDO $pdo, int $tenantId, array $defaults, array $availableColumns, bool $hasTenantColumn): array
{
    $selectColumns = ['id'];
    if ($hasTenantColumn) {
        $selectColumns[] = 'tenant_id';
    }
    foreach ($availableColumns as $column) {
        $selectColumns[] = $column;
    }

    $sql = 'SELECT ' . implode(', ', $selectColumns) . ' FROM institution_settings';
    $params = [];
    if ($hasTenantColumn) {
        $sql .= ' WHERE tenant_id = ?';
        $params[] = $tenantId;
    }
    $sql .= ' ORDER BY id ASC LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();

    return $row ? array_merge($defaults, $row) : $defaults;
}

function institution_normalize_period_type(string $value): string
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

function institution_current_fiscal_year(int $fiscalYearStartMonth): int
{
    $currentMonth = (int) date('n');
    $currentYear = (int) date('Y');
    return $currentMonth >= $fiscalYearStartMonth ? $currentYear : ($currentYear - 1);
}

function institution_build_fiscal_periods(int $fiscalYear, string $periodType, int $fiscalStartMonth): array
{
    $periods = [];
    $yearStart = DateTimeImmutable::createFromFormat('!Y-n-j', $fiscalYear . '-' . $fiscalStartMonth . '-1');
    if (!$yearStart) {
        $yearStart = new DateTimeImmutable(sprintf('%d-01-01', $fiscalYear));
    }

    $periodType = institution_normalize_period_type($periodType);

    if ($periodType === 'monthly') {
        for ($i = 0; $i < 12; $i++) {
            $start = $yearStart->modify('+' . $i . ' months');
            $end = $start->modify('+1 month -1 day');
            $periods[] = [$i + 1, 'الفترة ' . ($i + 1), $start->format('Y-m-d'), $end->format('Y-m-d')];
        }
        return $periods;
    }

    if ($periodType === 'quarterly') {
        for ($q = 0; $q < 4; $q++) {
            $start = $yearStart->modify('+' . ($q * 3) . ' months');
            $end = $start->modify('+3 months -1 day');
            $periods[] = [$q + 1, 'الربع ' . ($q + 1), $start->format('Y-m-d'), $end->format('Y-m-d')];
        }
        return $periods;
    }

    if ($periodType === 'semi_annually') {
        for ($h = 0; $h < 2; $h++) {
            $start = $yearStart->modify('+' . ($h * 6) . ' months');
            $end = $start->modify('+6 months -1 day');
            $periods[] = [$h + 1, 'النصف ' . ($h + 1), $start->format('Y-m-d'), $end->format('Y-m-d')];
        }
        return $periods;
    }

    $end = $yearStart->modify('+12 months -1 day');
    $periods[] = [1, 'السنة المالية', $yearStart->format('Y-m-d'), $end->format('Y-m-d')];
    return $periods;
}

function institution_sync_accounting_periods(PDO $pdo, int $tenantId, string $periodType, int $fiscalStartMonth): int
{
    if (!auth_table_exists($pdo, 'accounting_periods')) {
        return 0;
    }

    $periodType = institution_normalize_period_type($periodType);
    if ($fiscalStartMonth < 1 || $fiscalStartMonth > 12) {
        $fiscalStartMonth = 1;
    }

    $currentFiscalYear = institution_current_fiscal_year($fiscalStartMonth);
    $targetYears = [$currentFiscalYear, $currentFiscalYear + 1];
    $affected = 0;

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

    foreach ($targetYears as $year) {
        $periodRows = institution_build_fiscal_periods($year, $periodType, $fiscalStartMonth);
        foreach ($periodRows as $row) {
            [$periodValue, $periodName, $startDate, $endDate] = $row;
            $stmt->execute([$tenantId, $year, $periodName, $periodType, $periodValue, $startDate, $endDate]);
            $affected += $stmt->rowCount();
        }
    }

    return $affected;
}

$settings = [
    'id' => 0,
    'tenant_id' => $tenantId,
    'shop_name_ar' => '',
    'shop_name_en' => '',
    'address_ar' => '',
    'address_en' => '',
    'phone' => '',
    'email' => '',
    'commercial_register' => '',
    'tax_number' => '',
    'logo_path' => '',
    'period_type' => 'monthly',
    'accounting_period_type' => 'monthly',
    'fiscal_year_start_month' => 1,
    'allow_open_periods' => 0,
    'require_period_closure' => 1,
    'require_employee_for_invoice' => 0,
    'currency_code' => 'SAR',
    'currency_symbol' => 'ر.س',
    'vat_rate' => 15.0,
];
$availableColumns = $settingsTableExists ? institution_available_setting_columns($pdo) : [];

try {
    if ($settingsTableExists) {
        $settings = institution_load_settings($pdo, $tenantId, $settings, $availableColumns, $hasTenantColumn);

        $rawPeriodType = trim((string) ($settings['accounting_period_type'] ?? $settings['period_type'] ?? 'monthly'));
        $allowedPeriodTypes = ['monthly', 'quarterly', 'semi_annually', 'annually'];
        if (!in_array($rawPeriodType, $allowedPeriodTypes, true)) {
            $rawPeriodType = 'monthly';
        }
        $settings['accounting_period_type'] = $rawPeriodType;
        $settings['period_type'] = $rawPeriodType;
        $settings['fiscal_year_start_month'] = (int) ($settings['fiscal_year_start_month'] ?? 1);
        if ($settings['fiscal_year_start_month'] < 1 || $settings['fiscal_year_start_month'] > 12) {
            $settings['fiscal_year_start_month'] = 1;
        }
        $settings['allow_open_periods'] = (int) ($settings['allow_open_periods'] ?? 0) === 1 ? 1 : 0;
        $settings['require_period_closure'] = (int) ($settings['require_period_closure'] ?? 1) === 1 ? 1 : 0;
        $settings['require_employee_for_invoice'] = (int) ($settings['require_employee_for_invoice'] ?? 0) === 1 ? 1 : 0;

        if ((int) ($settings['id'] ?? 0) === 0) {
            $insertColumns = [];
            $insertValues = [];

            if ($hasTenantColumn) {
                $insertColumns[] = 'tenant_id';
                $insertValues[] = $tenantId;
            }

            $initialValues = [
                'shop_name_ar' => '',
                'shop_name_en' => '',
                'address_ar' => '',
                'address_en' => '',
                'phone' => '',
                'email' => '',
                'commercial_register' => '',
                'tax_number' => '',
                'logo_path' => '',
                'period_type' => 'monthly',
                'accounting_period_type' => 'monthly',
                'fiscal_year_start_month' => 1,
                'allow_open_periods' => 0,
                'require_period_closure' => 1,
                'require_employee_for_invoice' => 0,
                'currency_code' => 'SAR',
                'currency_symbol' => 'ر.س',
                'vat_rate' => 15.0,
            ];

            foreach ($initialValues as $column => $defaultValue) {
                if (in_array($column, $availableColumns, true)) {
                    $insertColumns[] = $column;
                    $insertValues[] = $defaultValue;
                }
            }

            $insertSql = 'INSERT INTO institution_settings (' . implode(', ', $insertColumns) . ') VALUES (' . implode(', ', array_fill(0, count($insertColumns), '?')) . ')';
            $insertStmt = $pdo->prepare($insertSql);
            $insertStmt->execute($insertValues);
            $settings = institution_load_settings($pdo, $tenantId, $settings, $availableColumns, $hasTenantColumn);
        }
    } else {
        $error_message = institution_text('\u062c\u062f\u0648\u0644 \u0628\u064a\u0627\u0646\u0627\u062a \u0627\u0644\u0645\u0624\u0633\u0633\u0629 \u063a\u064a\u0631 \u0645\u0648\u062c\u0648\u062f \u0641\u064a \u0642\u0627\u0639\u062f\u0629 \u0627\u0644\u0628\u064a\u0627\u0646\u0627\u062a. \u0623\u0639\u062f \u062a\u0647\u064a\u0626\u0629 \u0627\u0644\u0642\u0627\u0639\u062f\u0629 \u0628\u0627\u0633\u062a\u062e\u062f\u0627\u0645 config/database.sql \u0623\u0648 \u0631\u0627\u062c\u0639 \u0645\u062e\u0637\u0637 \u0627\u0644\u0642\u0627\u0639\u062f\u0629 \u0623\u0648\u0644\u0627\u064b.');
    }
} catch (Throwable $e) {
    if ($error_message === '') {
        $error_message = $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $shopNameAr = trim((string) ($_POST['shop_name_ar'] ?? ''));
    $shopNameEn = trim((string) ($_POST['shop_name_en'] ?? ''));
    $addressAr = trim((string) ($_POST['address_ar'] ?? ''));
    $addressEn = trim((string) ($_POST['address_en'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $commercialRegister = trim((string) ($_POST['commercial_register'] ?? ''));
    $taxNumber = trim((string) ($_POST['tax_number'] ?? ''));
    $vatRate = round((float) ($_POST['vat_rate'] ?? 15), 2);
    if ($vatRate < 0) {
        $vatRate = 0.0;
    }
    if ($vatRate > 100) {
        $vatRate = 100.0;
    }
    $accountingPeriodType = trim((string) ($_POST['accounting_period_type'] ?? 'monthly'));
    $fiscalYearStartMonth = (int) ($_POST['fiscal_year_start_month'] ?? 1);
    $allowOpenPeriods = !empty($_POST['allow_open_periods']) ? 1 : 0;
    $requirePeriodClosure = !empty($_POST['require_period_closure']) ? 1 : 0;
    $requireEmployeeForInvoice = !empty($_POST['require_employee_for_invoice']) ? 1 : 0;
    $logoPath = (string) ($settings['logo_path'] ?? '');

    try {
        if (!$settingsTableExists) {
            throw new RuntimeException(institution_text('\u0644\u0627 \u064a\u0645\u0643\u0646 \u062d\u0641\u0638 \u0628\u064a\u0627\u0646\u0627\u062a \u0627\u0644\u0645\u0624\u0633\u0633\u0629 \u0644\u0623\u0646 \u062c\u062f\u0648\u0644 institution_settings \u063a\u064a\u0631 \u0645\u0648\u062c\u0648\u062f. \u0623\u0639\u062f \u062a\u0647\u064a\u0626\u0629 \u0627\u0644\u0642\u0627\u0639\u062f\u0629 \u0628\u0627\u0633\u062a\u062e\u062f\u0627\u0645 config/database.sql \u0623\u0648 \u0631\u0627\u062c\u0639 \u0645\u062e\u0637\u0637 \u0627\u0644\u0642\u0627\u0639\u062f\u0629 \u0623\u0648\u0644\u0627\u064b.'));
        }

        if ($shopNameAr === '') {
            throw new InvalidArgumentException(institution_text('\u0627\u0633\u0645 \u0627\u0644\u0645\u0624\u0633\u0633\u0629 \u0628\u0627\u0644\u0639\u0631\u0628\u064a\u0629 \u0645\u0637\u0644\u0648\u0628.'));
        }

        if ($shopNameEn === '') {
            $shopNameEn = $shopNameAr;
        }

        if ($email !== '' && !validate_email($email)) {
            throw new InvalidArgumentException(institution_text('\u0627\u0644\u0628\u0631\u064a\u062f \u0627\u0644\u0625\u0644\u0643\u062a\u0631\u0648\u0646\u064a \u063a\u064a\u0631 \u0635\u0627\u0644\u062d.'));
        }

        $allowedPeriodTypes = ['monthly', 'quarterly', 'semi_annually', 'annually'];
        if (!in_array($accountingPeriodType, $allowedPeriodTypes, true)) {
            $accountingPeriodType = 'monthly';
        }

        if ($fiscalYearStartMonth < 1 || $fiscalYearStartMonth > 12) {
            $fiscalYearStartMonth = 1;
        }

        if (!empty($_POST['remove_logo']) && $logoPath !== '') {
            $absoluteLogoPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $logoPath);
            delete_file($absoluteLogoPath);
            $logoPath = '';
        }

        if (!empty($_FILES['logo']['name'])) {
            $uploadDirectory = dirname(__DIR__, 2) . '/uploads/tenants/' . $tenantId . '/settings';
            $upload = upload_file($_FILES['logo'], $uploadDirectory, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
            if (!$upload['success']) {
                throw new RuntimeException($upload['message']);
            }

            if (!empty($settings['logo_path'])) {
                $oldLogo = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $settings['logo_path']);
                delete_file($oldLogo);
            }

            $logoPath = 'uploads/tenants/' . $tenantId . '/settings/' . $upload['file_name'];
        }

        $fieldMap = [
            'shop_name_ar' => $shopNameAr,
            'shop_name_en' => $shopNameEn,
            'address_ar' => $addressAr,
            'address_en' => $addressEn,
            'phone' => $phone,
            'email' => $email,
            'commercial_register' => $commercialRegister,
            'tax_number' => $taxNumber,
            'period_type' => $accountingPeriodType,
            'accounting_period_type' => $accountingPeriodType,
            'fiscal_year_start_month' => $fiscalYearStartMonth,
            'allow_open_periods' => $allowOpenPeriods,
            'require_period_closure' => $requirePeriodClosure,
            'require_employee_for_invoice' => $requireEmployeeForInvoice,
            'logo_path' => $logoPath,
            'currency_code' => trim((string) ($_POST['currency_code'] ?? 'SAR')),
            'currency_symbol' => trim((string) ($_POST['currency_symbol'] ?? 'ر.س')),
            'vat_rate' => $vatRate,
        ];

        $assignments = [];
        $params = [];
        foreach ($fieldMap as $column => $value) {
            if (in_array($column, $availableColumns, true)) {
                $assignments[] = $column . ' = ?';
                $params[] = $value !== '' ? $value : null;
            }
        }

        if (tenant_column_exists($pdo, 'institution_settings', 'updated_by')) {
            $assignments[] = 'updated_by = ?';
            $params[] = (int) ($_SESSION['user_id'] ?? 0);
        }

        if ($assignments === []) {
            throw new RuntimeException(institution_text('\u0644\u0627 \u062a\u0648\u062c\u062f \u0623\u0639\u0645\u062f\u0629 \u0645\u062a\u0627\u062d\u0629 \u0644\u062d\u0641\u0638 \u0628\u064a\u0627\u0646\u0627\u062a \u0627\u0644\u0645\u0624\u0633\u0633\u0629.'));
        }

        $sql = 'UPDATE institution_settings SET ' . implode(', ', $assignments) . ' WHERE id = ?';
        $params[] = (int) ($settings['id'] ?? 0);

        if ($hasTenantColumn) {
            $sql .= ' AND tenant_id = ?';
            $params[] = $tenantId;
        }

        $updateStmt = $pdo->prepare($sql);
        $updateStmt->execute($params);

        $periodSyncAffected = institution_sync_accounting_periods($pdo, $tenantId, $accountingPeriodType, $fiscalYearStartMonth);

        $settings = institution_load_settings($pdo, $tenantId, $settings, $availableColumns, $hasTenantColumn);
        $success_message = institution_text('\u062a\u0645 \u062d\u0641\u0638 \u0628\u064a\u0627\u0646\u0627\u062a \u0627\u0644\u0645\u0624\u0633\u0633\u0629 \u0628\u0646\u062c\u0627\u062d.');
        if ($periodSyncAffected > 0) {
            $success_message .= ' ' . institution_text('\u062a\u0645\u062a \u0645\u0632\u0627\u0645\u0646\u0629 \u0627\u0644\u0641\u062a\u0631\u0627\u062a \u0627\u0644\u0645\u062d\u0627\u0633\u0628\u064a\u0629 \u062a\u0644\u0642\u0627\u0626\u064a\u064b\u0627.');
        }
    } catch (Throwable $e) {
        $error_message = $e->getMessage();
        $settings['shop_name_ar'] = $shopNameAr;
        $settings['shop_name_en'] = $shopNameEn;
        $settings['address_ar'] = $addressAr;
        $settings['address_en'] = $addressEn;
        $settings['phone'] = $phone;
        $settings['email'] = $email;
        $settings['commercial_register'] = $commercialRegister;
        $settings['tax_number'] = $taxNumber;
        $settings['period_type'] = $accountingPeriodType;
        $settings['accounting_period_type'] = $accountingPeriodType;
        $settings['fiscal_year_start_month'] = $fiscalYearStartMonth;
        $settings['allow_open_periods'] = $allowOpenPeriods;
        $settings['require_period_closure'] = $requirePeriodClosure;
        $settings['require_employee_for_invoice'] = $requireEmployeeForInvoice;
        $settings['logo_path'] = $logoPath;
        $settings['currency_code'] = trim((string) ($_POST['currency_code'] ?? 'SAR'));
        $settings['currency_symbol'] = trim((string) ($_POST['currency_symbol'] ?? 'ر.س'));
        $settings['vat_rate'] = $vatRate;
    }
}

$baseUrl = app_base_url();
$logoUrl = !empty($settings['logo_path']) ? $baseUrl . '/' . ltrim(str_replace('\\', '/', $settings['logo_path']), '/') : '';
$previewShopNameEn = trim((string) ($settings['shop_name_en'] ?? '')) !== '' ? (string) $settings['shop_name_en'] : (string) ($settings['shop_name_ar'] ?? '');

include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-xl-10">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span><?= institution_text('\u0625\u0639\u062f\u0627\u062f\u0627\u062a \u0628\u064a\u0627\u0646\u0627\u062a \u0627\u0644\u0645\u0624\u0633\u0633\u0629') ?></span>
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted small"><?= institution_text('\u062a\u0633\u062a\u062e\u062f\u0645 \u0647\u0630\u0647 \u0627\u0644\u0628\u064a\u0627\u0646\u0627\u062a \u0641\u064a \u0631\u0623\u0633 \u0627\u0644\u062a\u0642\u0627\u0631\u064a\u0631 \u0648\u0627\u0644\u0637\u0628\u0627\u0639\u0629 \u0627\u0644\u0631\u0633\u0645\u064a\u0629') ?></span>
                        <a href="/car_detailing_system/modules/settings/financial_periods.php" class="btn btn-sm btn-outline-primary"><?= institution_text('\u0627\u0644\u0633\u0646\u0629 \u0627\u0644\u0645\u0627\u0644\u064a\u0629 \u0648\u0627\u0644\u0641\u062a\u0631\u0627\u062a') ?></a>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <?= csrf_input() ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label"><?= institution_text('\u0627\u0633\u0645 \u0627\u0644\u0645\u0624\u0633\u0633\u0629 \u0628\u0627\u0644\u0639\u0631\u0628\u064a\u0629') ?></label>
                                <input type="text" class="form-control" name="shop_name_ar" value="<?= htmlspecialchars($settings['shop_name_ar'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><?= institution_text('\u0627\u0633\u0645 \u0627\u0644\u0645\u0624\u0633\u0633\u0629 \u0628\u0627\u0644\u0625\u0646\u062c\u0644\u064a\u0632\u064a\u0629') ?></label>
                                <input type="text" class="form-control" name="shop_name_en" value="<?= htmlspecialchars($settings['shop_name_en'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><?= institution_text('\u0627\u0644\u0639\u0646\u0648\u0627\u0646 \u0628\u0627\u0644\u0639\u0631\u0628\u064a\u0629') ?></label>
                                <textarea class="form-control" name="address_ar" rows="4"><?= htmlspecialchars($settings['address_ar'] ?? '') ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><?= institution_text('\u0627\u0644\u0639\u0646\u0648\u0627\u0646 \u0628\u0627\u0644\u0625\u0646\u062c\u0644\u064a\u0632\u064a\u0629') ?></label>
                                <textarea class="form-control" name="address_en" rows="4"><?= htmlspecialchars($settings['address_en'] ?? '') ?></textarea>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label"><?= institution_text('\u0631\u0642\u0645 \u0627\u0644\u0647\u0627\u062a\u0641') ?></label>
                                <input type="text" class="form-control" name="phone" value="<?= htmlspecialchars($settings['phone'] ?? '') ?>" dir="ltr">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label"><?= institution_text('\u0627\u0644\u0628\u0631\u064a\u062f \u0627\u0644\u0625\u0644\u0643\u062a\u0631\u0648\u0646\u064a') ?></label>
                                <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($settings['email'] ?? '') ?>" dir="ltr">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label"><?= institution_text('\u0627\u0644\u0633\u062c\u0644 \u0627\u0644\u062a\u062c\u0627\u0631\u064a') ?></label>
                                <input type="text" class="form-control" name="commercial_register" value="<?= htmlspecialchars($settings['commercial_register'] ?? '') ?>" dir="ltr">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label"><?= institution_text('\u0627\u0644\u0631\u0642\u0645 \u0627\u0644\u0636\u0631\u064a\u0628\u064a') ?></label>
                                <input type="text" class="form-control" name="tax_number" value="<?= htmlspecialchars($settings['tax_number'] ?? '') ?>" dir="ltr">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">نسبة ضريبة القيمة المضافة %</label>
                                <input type="number" class="form-control" name="vat_rate" value="<?= htmlspecialchars(number_format((float) ($settings['vat_rate'] ?? 15), 2, '.', '')) ?>" min="0" max="100" step="0.01" dir="ltr" style="max-width: 120px;">
                                <div class="form-text">تطبق على الفواتير والمشتريات بعد الخصم</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label"><i class="bi bi-currency-exchange me-1"></i> رمز العملة</label>
                                <select class="form-select" name="currency_code">
                                    <option value="SAR" <?= ($settings['currency_code'] ?? 'SAR') === 'SAR' ? 'selected' : '' ?>>SAR - ريال سعودي</option>
                                    <option value="AED" <?= ($settings['currency_code'] ?? '') === 'AED' ? 'selected' : '' ?>>AED - درهم إماراتي</option>
                                    <option value="EGP" <?= ($settings['currency_code'] ?? '') === 'EGP' ? 'selected' : '' ?>>EGP - جنيه مصري</option>
                                    <option value="USD" <?= ($settings['currency_code'] ?? '') === 'USD' ? 'selected' : '' ?>>USD - دولار أمريكي</option>
                                    <option value="EUR" <?= ($settings['currency_code'] ?? '') === 'EUR' ? 'selected' : '' ?>>EUR - يورو</option>
                                    <option value="GBP" <?= ($settings['currency_code'] ?? '') === 'GBP' ? 'selected' : '' ?>>GBP - جنيه إسترليني</option>
                                    <option value="BHD" <?= ($settings['currency_code'] ?? '') === 'BHD' ? 'selected' : '' ?>>BHD - دينار بحريني</option>
                                    <option value="KWD" <?= ($settings['currency_code'] ?? '') === 'KWD' ? 'selected' : '' ?>>KWD - دينار كويتي</option>
                                    <option value="QAR" <?= ($settings['currency_code'] ?? '') === 'QAR' ? 'selected' : '' ?>>QAR - ريال قطري</option>
                                    <option value="OMR" <?= ($settings['currency_code'] ?? '') === 'OMR' ? 'selected' : '' ?>>OMR - ريال عماني</option>
                                </select>
                                <div class="form-text">اختر العملة الأساسية للنظام</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label"><i class="bi bi-symbol me-1"></i> رمز العملة المحلي</label>
                                <input type="text" class="form-control" name="currency_symbol" value="<?= htmlspecialchars($settings['currency_symbol'] ?? 'ر.س') ?>" placeholder="ر.س" maxlength="10" style="max-width: 120px;">
                                <div class="form-text">الرمز الذي يظهر بجانب المبالغ (مثال: ر.س، د.إ، $)</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label"><?= institution_text('\u0646\u0648\u0639 \u0627\u0644\u0641\u062a\u0631\u0629 \u0627\u0644\u0645\u062d\u0627\u0633\u0628\u064a\u0629') ?></label>
                                <select class="form-select" name="accounting_period_type">
                                    <option value="monthly" <?= ($settings['accounting_period_type'] ?? 'monthly') === 'monthly' ? 'selected' : '' ?>><?= institution_text('\u0634\u0647\u0631\u064a\u0629') ?></option>
                                    <option value="quarterly" <?= ($settings['accounting_period_type'] ?? 'monthly') === 'quarterly' ? 'selected' : '' ?>><?= institution_text('\u0631\u0628\u0639 \u0633\u0646\u0648\u064a\u0629') ?></option>
                                    <option value="semi_annually" <?= ($settings['accounting_period_type'] ?? 'monthly') === 'semi_annually' ? 'selected' : '' ?>><?= institution_text('\u0646\u0635\u0641 \u0633\u0646\u0648\u064a\u0629') ?></option>
                                    <option value="annually" <?= ($settings['accounting_period_type'] ?? 'monthly') === 'annually' ? 'selected' : '' ?>><?= institution_text('\u0633\u0646\u0648\u064a\u0629') ?></option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label"><?= institution_text('\u0628\u062f\u0627\u064a\u0629 \u0627\u0644\u0633\u0646\u0629 \u0627\u0644\u0645\u0627\u0644\u064a\u0629 (\u0627\u0644\u0634\u0647\u0631)') ?></label>
                                <select class="form-select" name="fiscal_year_start_month">
                                    <?php
                                    $monthLabels = [
                                        1 => institution_text('\u064a\u0646\u0627\u064a\u0631'),
                                        2 => institution_text('\u0641\u0628\u0631\u0627\u064a\u0631'),
                                        3 => institution_text('\u0645\u0627\u0631\u0633'),
                                        4 => institution_text('\u0623\u0628\u0631\u064a\u0644'),
                                        5 => institution_text('\u0645\u0627\u064a\u0648'),
                                        6 => institution_text('\u064a\u0648\u0646\u064a\u0648'),
                                        7 => institution_text('\u064a\u0648\u0644\u064a\u0648'),
                                        8 => institution_text('\u0623\u063a\u0633\u0637\u0633'),
                                        9 => institution_text('\u0633\u0628\u062a\u0645\u0628\u0631'),
                                        10 => institution_text('\u0623\u0643\u062a\u0648\u0628\u0631'),
                                        11 => institution_text('\u0646\u0648\u0641\u0645\u0628\u0631'),
                                        12 => institution_text('\u062f\u064a\u0633\u0645\u0628\u0631'),
                                    ];
                                    $selectedStartMonth = (int) ($settings['fiscal_year_start_month'] ?? 1);
                                    foreach ($monthLabels as $monthNumber => $monthLabel):
                                    ?>
                                        <option value="<?= $monthNumber ?>" <?= $selectedStartMonth === $monthNumber ? 'selected' : '' ?>><?= htmlspecialchars((string) $monthLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text"><?= institution_text('\u0627\u0644\u0627\u0641\u062a\u0631\u0627\u0636\u064a \u0647\u0648 \u064a\u0646\u0627\u064a\u0631 (\u0633\u0646\u0629 \u0645\u064a\u0644\u0627\u062f\u064a\u0629)') ?></div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label"><?= institution_text('\u062e\u064a\u0627\u0631\u0627\u062a \u0627\u0644\u0641\u062a\u0631\u0627\u062a') ?></label>
                                <div class="border rounded p-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="allow_open_periods" value="1" id="allowOpenPeriods" <?= ((int) ($settings['allow_open_periods'] ?? 0) === 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="allowOpenPeriods"><?= institution_text('\u0627\u0644\u0633\u0645\u0627\u062d \u0628\u0627\u0644\u062a\u0631\u062d\u064a\u0644 \u0639\u0646\u062f \u0639\u062f\u0645 \u0648\u062c\u0648\u062f \u0641\u062a\u0631\u0629 \u0645\u0641\u062a\u0648\u062d\u0629') ?></label>
                                    </div>
                                    <div class="form-check mt-1">
                                        <input class="form-check-input" type="checkbox" name="require_period_closure" value="1" id="requirePeriodClosure" <?= ((int) ($settings['require_period_closure'] ?? 1) === 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="requirePeriodClosure"><?= institution_text('\u0625\u0644\u0632\u0627\u0645 \u0627\u0644\u062a\u062d\u0642\u0642 \u0645\u0646 \u0625\u0642\u0641\u0627\u0644 \u0627\u0644\u0641\u062a\u0631\u0627\u062a') ?></label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">إعدادات الفواتير</label>
                                <div class="border rounded p-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="require_employee_for_invoice" value="1" id="requireEmployeeForInvoice" <?= ((int) ($settings['require_employee_for_invoice'] ?? 0) === 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="requireEmployeeForInvoice">إلزام تحديد الموظف المنفذ عند حفظ الفاتورة</label>
                                    </div>
                                    <div class="form-text">
                                        الوضع الافتراضي: غير مفعّل (يمكن حفظ الفاتورة بدون موظف). عند التفعيل لن يتم حفظ أي فاتورة بدون اختيار الموظف.
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><?= institution_text('\u0627\u0644\u0634\u0639\u0627\u0631') ?></label>
                                <input type="file" class="form-control" name="logo" accept=".png,.jpg,.jpeg,.gif,.webp">
                                <div class="form-text"><?= institution_text('\u064a\u0645\u0643\u0646 \u0631\u0641\u0639 \u0634\u0639\u0627\u0631 \u0628\u0635\u064a\u063a\u0629 PNG \u0623\u0648 JPG \u0623\u0648 WEBP \u0644\u064a\u0638\u0647\u0631 \u0641\u064a \u0627\u0644\u062a\u0642\u0627\u0631\u064a\u0631 \u0627\u0644\u0645\u0637\u0628\u0648\u0639\u0629.') ?></div>
                                <?php if (!empty($settings['logo_path'])): ?>
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="removeLogo">
                                        <label class="form-check-label" for="removeLogo"><?= institution_text('\u0625\u0632\u0627\u0644\u0629 \u0627\u0644\u0634\u0639\u0627\u0631 \u0627\u0644\u062d\u0627\u0644\u064a') ?></label>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><?= institution_text('\u0645\u0639\u0627\u064a\u0646\u0629 \u0627\u0644\u0634\u0639\u0627\u0631') ?></label>
                                <div class="border rounded p-3 bg-light text-center" style="min-height: 180px;">
                                    <?php if ($logoUrl !== ''): ?>
                                        <img src="<?= htmlspecialchars($logoUrl) ?>" alt="Logo" style="max-width: 180px; max-height: 140px; object-fit: contain;">
                                    <?php else: ?>
                                        <div class="text-muted pt-5"><?= institution_text('\u0644\u0627 \u064a\u0648\u062c\u062f \u0634\u0639\u0627\u0631 \u0645\u0631\u0641\u0648\u0639 \u062d\u062a\u0649 \u0627\u0644\u0622\u0646') ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-4 gap-2 flex-wrap">
                            <a href="backup.php" class="btn btn-outline-dark">
                                <i class="fas fa-database me-1"></i>
                                <span><?= institution_text('\u0627\u0644\u0646\u0633\u062e \u0627\u0644\u0627\u062d\u062a\u064a\u0627\u0637\u064a') ?></span>
                            </a>
                            <button type="submit" class="btn btn-primary" <?= $settingsTableExists ? '' : 'disabled' ?>><?= institution_text('\u062d\u0641\u0638 \u0627\u0644\u0628\u064a\u0627\u0646\u0627\u062a') ?></button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header"><?= institution_text('\u0645\u0639\u0627\u064a\u0646\u0629 \u0628\u0637\u0627\u0642\u0629 \u0627\u0644\u0645\u0624\u0633\u0633\u0629') ?></div>
                <div class="card-body">
                    <div class="border rounded p-4 bg-white">
                        <div class="row align-items-center g-4">
                            <div class="col-md-4 text-md-end text-center">
                                <h5 class="mb-2"><?= htmlspecialchars($settings['shop_name_ar'] ?: institution_text('\u0627\u0633\u0645 \u0627\u0644\u0645\u0624\u0633\u0633\u0629 \u0628\u0627\u0644\u0639\u0631\u0628\u064a\u0629')) ?></h5>
                                <div class="text-muted mb-2"><?= nl2br(htmlspecialchars($settings['address_ar'] ?: institution_text('\u0627\u0644\u0639\u0646\u0648\u0627\u0646 \u0628\u0627\u0644\u0639\u0631\u0628\u064a\u0629'))) ?></div>
                                <?php if (!empty($settings['phone'])): ?><div class="small text-muted"><?= institution_text('\u0627\u0644\u0647\u0627\u062a\u0641') ?>: <?= htmlspecialchars($settings['phone']) ?></div><?php endif; ?>
                                <?php if (!empty($settings['email'])): ?><div class="small text-muted"><?= institution_text('\u0627\u0644\u0628\u0631\u064a\u062f') ?>: <?= htmlspecialchars($settings['email']) ?></div><?php endif; ?>
                            </div>
                            <div class="col-md-4 text-center">
                                <?php if ($logoUrl !== ''): ?>
                                    <img src="<?= htmlspecialchars($logoUrl) ?>" alt="Logo" style="max-width: 120px; max-height: 90px; object-fit: contain;">
                                <?php else: ?>
                                    <div class="border rounded p-3 text-muted d-inline-block"><?= institution_text('\u0634\u0639\u0627\u0631 \u0627\u0644\u0645\u0624\u0633\u0633\u0629') ?></div>
                                <?php endif; ?>
                                <div class="mt-3 small text-muted">
                                    <?php if (!empty($settings['commercial_register'])): ?><div><?= institution_text('\u0627\u0644\u0633\u062c\u0644 \u0627\u0644\u062a\u062c\u0627\u0631\u064a') ?>: <?= htmlspecialchars($settings['commercial_register']) ?></div><?php endif; ?>
                                    <?php if (!empty($settings['tax_number'])): ?><div><?= institution_text('\u0627\u0644\u0631\u0642\u0645 \u0627\u0644\u0636\u0631\u064a\u0628\u064a') ?>: <?= htmlspecialchars($settings['tax_number']) ?></div><?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-4 text-md-start text-center" dir="ltr">
                                <h5 class="mb-2"><?= htmlspecialchars($previewShopNameEn ?: 'Institution Name') ?></h5>
                                <div class="text-muted mb-2"><?= nl2br(htmlspecialchars($settings['address_en'] ?: 'Institution Address')) ?></div>
                                <?php if (!empty($settings['phone'])): ?><div class="small text-muted">Phone: <?= htmlspecialchars($settings['phone']) ?></div><?php endif; ?>
                                <?php if (!empty($settings['email'])): ?><div class="small text-muted">Email: <?= htmlspecialchars($settings['email']) ?></div><?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
