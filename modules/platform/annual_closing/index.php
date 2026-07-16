<?php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/functions.php';
require_once __DIR__ . '/../../../includes/annual_closing_post_close.php';
require_once __DIR__ . '/../../../includes/fiscal_year_schema.php';

require_super_admin();


function annual_closing_actor_id(): int
{
    return (int) ($_SESSION['user_id'] ?? $_SESSION['super_admin_id'] ?? 0);
}

function annual_closing_created_by_user_id(): ?int
{
    $userId = (int) ($_SESSION['user_id'] ?? 0);
    return $userId > 0 ? $userId : null;
}

function annual_closing_batch_reference(?string $batchUuid, ?int $batchId = null): string
{
    $uuid = trim((string) $batchUuid);
    if ($uuid !== '') {
        return 'AC-' . strtoupper(substr(str_replace('-', '', $uuid), 0, 10));
    }

    if ($batchId !== null && $batchId > 0) {
        return 'AC-ID-' . $batchId;
    }

    return '-';
}

function annual_closing_normalize_period_type(string $periodType): string
{
    $legacyMap = [
        'yearly' => 'annually',
        'semiannual' => 'semi_annually',
    ];
    if (isset($legacyMap[$periodType])) {
        $periodType = $legacyMap[$periodType];
    }

    return in_array($periodType, ['monthly', 'quarterly', 'semi_annually', 'annually'], true)
        ? $periodType
        : 'monthly';
}

function annual_closing_get_fiscal_profile(PDO $pdo, int $tenantId): array
{
    $profile = [
        'period_type' => 'monthly',
        'start_month' => 1,
    ];

    if (!annual_closing_table_exists($pdo, 'institution_settings')) {
        return $profile;
    }

    $stmt = $pdo->prepare("
        SELECT accounting_period_type, period_type, fiscal_year_start_month
        FROM institution_settings
        WHERE tenant_id = ?
        ORDER BY id ASC
        LIMIT 1
    ");
    $stmt->execute([$tenantId]);
    $settings = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $rawType = trim((string) ($settings['accounting_period_type'] ?? $settings['period_type'] ?? 'monthly'));
    $profile['period_type'] = annual_closing_normalize_period_type($rawType);

    $startMonth = (int) ($settings['fiscal_year_start_month'] ?? 1);
    if ($startMonth < 1 || $startMonth > 12) {
        $startMonth = 1;
    }
    $profile['start_month'] = $startMonth;

    return $profile;
}

function annual_closing_get_fiscal_bounds(PDO $pdo, int $tenantId, int $fiscalYear): array
{
    $profile = annual_closing_get_fiscal_profile($pdo, $tenantId);
    $startMonth = (int) ($profile['start_month'] ?? 1);

    $start = DateTimeImmutable::createFromFormat('!Y-n-j', $fiscalYear . '-' . $startMonth . '-1');
    if (!$start) {
        $start = new DateTimeImmutable(sprintf('%d-01-01', $fiscalYear));
    }
    $nextStart = $start->modify('+1 year');
    $end = $nextStart->modify('-1 day');

    return [
        'fiscal_year' => $fiscalYear,
        'start_date' => $start->format('Y-m-d'),
        'end_date' => $end->format('Y-m-d'),
        'next_start_date' => $nextStart->format('Y-m-d'),
        'period_type' => (string) $profile['period_type'],
        'start_month' => $startMonth,
    ];
}

function annual_closing_build_periods_for_year(int $fiscalYear, string $periodType, int $startMonth): array
{
    $periods = [];
    $startMonth = max(1, min(12, $startMonth));
    $periodType = annual_closing_normalize_period_type($periodType);

    $monthYearAtOffset = static function (int $offset) use ($fiscalYear, $startMonth): array {
        $absolute = ($startMonth - 1) + $offset;
        $year = $fiscalYear + intdiv($absolute, 12);
        $month = ($absolute % 12) + 1;
        return [$year, $month];
    };

    if ($periodType === 'monthly') {
        for ($i = 0; $i < 12; $i++) {
            [$sy, $sm] = $monthYearAtOffset($i);
            $startDate = sprintf('%04d-%02d-01', $sy, $sm);
            $endDate = date('Y-m-t', strtotime($startDate));
            $periods[] = [
                'period_value' => $i + 1,
                'period_name' => sprintf('فترة شهر %02d/%04d', $sm, $sy),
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
            [$sy, $sm] = $monthYearAtOffset($startOffset);
            [$ey, $em] = $monthYearAtOffset($endOffset);
            $startDate = sprintf('%04d-%02d-01', $sy, $sm);
            $endDate = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $ey, $em)));
            $periods[] = [
                'period_value' => $q,
                'period_name' => $quarterNames[$q] . ' ' . $fiscalYear,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ];
        }
        return $periods;
    }

    if ($periodType === 'semi_annually') {
        $halfNames = [1 => 'النصف الأول', 2 => 'النصف الثاني'];
        for ($h = 1; $h <= 2; $h++) {
            $startOffset = ($h - 1) * 6;
            $endOffset = $startOffset + 5;
            [$sy, $sm] = $monthYearAtOffset($startOffset);
            [$ey, $em] = $monthYearAtOffset($endOffset);
            $startDate = sprintf('%04d-%02d-01', $sy, $sm);
            $endDate = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $ey, $em)));
            $periods[] = [
                'period_value' => $h,
                'period_name' => $halfNames[$h] . ' ' . $fiscalYear,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ];
        }
        return $periods;
    }

    [$sy, $sm] = $monthYearAtOffset(0);
    [$ey, $em] = $monthYearAtOffset(11);
    $periods[] = [
        'period_value' => 1,
        'period_name' => 'السنة المالية ' . $fiscalYear,
        'start_date' => sprintf('%04d-%02d-01', $sy, $sm),
        'end_date' => date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $ey, $em))),
    ];
    return $periods;
}

function annual_closing_ensure_accounting_periods_for_year(PDO $pdo, int $tenantId, int $fiscalYear): array
{
    if (!annual_closing_table_exists($pdo, 'accounting_periods')) {
        return ['created_or_updated' => 0, 'period_type' => null];
    }

    $profile = annual_closing_get_fiscal_profile($pdo, $tenantId);
    $periodType = (string) ($profile['period_type'] ?? 'monthly');
    $startMonth = (int) ($profile['start_month'] ?? 1);
    $periods = annual_closing_build_periods_for_year($fiscalYear, $periodType, $startMonth);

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
    foreach ($periods as $period) {
        $stmt->execute([
            $tenantId,
            $fiscalYear,
            $period['period_name'],
            $periodType,
            $period['period_value'],
            $period['start_date'],
            $period['end_date'],
        ]);
        if ($stmt->rowCount() > 0) {
            $affected++;
        }
    }

    return [
        'created_or_updated' => $affected,
        'period_type' => $periodType,
    ];
}

function annual_closing_get_pl_accounts_for_year(PDO $pdo, int $tenantId, int $fiscalYear): array
{
    $bounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $fiscalYear);
    $stmt = $pdo->prepare("
        SELECT
            a.id,
            a.account_code,
            a.account_name,
            a.account_type,
            COALESCE(SUM(jel.debit), 0) - COALESCE(SUM(jel.credit), 0) AS balance
        FROM accounts a
        INNER JOIN journal_entry_lines jel ON jel.account_id = a.id AND jel.tenant_id = a.tenant_id
        INNER JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.tenant_id = jel.tenant_id
        WHERE a.tenant_id = ?
          AND a.account_type IN ('revenue', 'expense')
          AND DATE(je.entry_date) >= ?
          AND DATE(je.entry_date) < ?
        GROUP BY a.id, a.account_code, a.account_name, a.account_type
        HAVING COALESCE(SUM(jel.debit), 0) != 0 OR COALESCE(SUM(jel.credit), 0) != 0
    ");
    $stmt->execute([$tenantId, $bounds['start_date'], $bounds['next_start_date']]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function annual_closing_get_opening_balances(PDO $pdo, int $tenantId, int $fiscalYear): array
{
    $bounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $fiscalYear);
    $stmt = $pdo->prepare("
        SELECT
            a.account_code,
            a.account_name,
            a.account_type,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.debit ELSE 0 END), 0)
              - COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.credit ELSE 0 END), 0) AS balance
        FROM accounts a
        LEFT JOIN journal_entry_lines jel ON jel.account_id = a.id AND jel.tenant_id = a.tenant_id
        LEFT JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.tenant_id = jel.tenant_id
        WHERE a.tenant_id = ?
          AND a.account_type IN ('asset', 'liability', 'equity')
        GROUP BY a.id, a.account_code, a.account_name, a.account_type
        HAVING
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.debit ELSE 0 END), 0) != 0
            OR COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.credit ELSE 0 END), 0) != 0
    ");
    $stmt->execute([
        $bounds['next_start_date'],
        $bounds['next_start_date'],
        $tenantId,
        $bounds['next_start_date'],
        $bounds['next_start_date']
    ]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function annual_closing_create_opening_entry(PDO $pdo, int $tenantId, int $fiscalYear, int $batchId): array
{
    $nextFiscalYear = $fiscalYear + 1;
    $currentBounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $fiscalYear);
    $nextBounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $nextFiscalYear);

    $lockStmt = $pdo->prepare("
        SELECT is_locked FROM period_locks
        WHERE tenant_id = ? AND fiscal_year = ? AND period_type IN ('yearly', 'annually')
        LIMIT 1
    ");
    $lockStmt->execute([$tenantId, $nextFiscalYear]);
    $nextYearLocked = $lockStmt->fetchColumn();
    if ($nextYearLocked === 't' || $nextYearLocked === true) {
        throw new RuntimeException("السنة المالية {$nextFiscalYear} مقفلة ولا يمكن ترحيل الأرصدة الافتتاحية.");
    }

    $balancesStmt = $pdo->prepare("
        SELECT
            a.id AS account_id,
            a.account_code,
            a.account_name,
            a.account_type,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.debit ELSE 0 END), 0)
              - COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.credit ELSE 0 END), 0) AS closing_balance
        FROM accounts a
        LEFT JOIN journal_entry_lines jel ON jel.account_id = a.id AND jel.tenant_id = a.tenant_id
        LEFT JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.tenant_id = jel.tenant_id
        WHERE a.tenant_id = ?
          AND a.account_type IN ('asset', 'liability', 'equity')
        GROUP BY a.id, a.account_code, a.account_name, a.account_type
    ");
    $balancesStmt->execute([$currentBounds['next_start_date'], $currentBounds['next_start_date'], $tenantId]);
    $balances = $balancesStmt->fetchAll(PDO::FETCH_ASSOC);

    $openingLines = [];
    $totalDebit = 0.0;
    $totalCredit = 0.0;

    foreach ($balances as $row) {
        $balance = (float) ($row['closing_balance'] ?? 0);
        if (abs($balance) < 0.01) {
            continue;
        }

        $debit = $balance > 0 ? $balance : 0.0;
        $credit = $balance < 0 ? abs($balance) : 0.0;

        $openingLines[] = [
            'account_id' => (int) $row['account_id'],
            'account_code' => (string) $row['account_code'],
            'account_name' => (string) $row['account_name'],
            'line_description' => 'رصيد افتتاحي مرحل',
            'debit' => $debit,
            'credit' => $credit,
        ];

        $totalDebit += $debit;
        $totalCredit += $credit;
    }

    if (empty($openingLines)) {
        return [
            'entry_id' => null,
            'line_count' => 0,
            'total_debit' => 0.0,
            'total_credit' => 0.0,
            'fiscal_year' => $nextFiscalYear,
        ];
    }

    if (abs($totalDebit - $totalCredit) >= 0.01) {
        throw new RuntimeException('فشل ترحيل الأرصدة الافتتاحية: الرصيد الافتتاحي غير متوازن.');
    }

    $description = "ترحيل أرصدة افتتاحية للسنة {$nextFiscalYear} من إقفال السنة {$fiscalYear}";
    $entryDate = $nextBounds['start_date'] . ' 00:00:00';
    $entryStmt = $pdo->prepare("
        INSERT INTO journal_entries
        (tenant_id, entry_date, reference_type, reference_id, description, total_debit, total_credit, created_by)
        VALUES (?, ?, 'annual_opening_balance', ?, ?, 0, 0, ?)
        RETURNING id
    ");
    $entryStmt->execute([
        $tenantId,
        $entryDate,
        $batchId,
        $description,
        annual_closing_created_by_user_id()
    ]);
    $openingEntryId = (int) $entryStmt->fetchColumn();

    $lineStmt = $pdo->prepare("
        INSERT INTO journal_entry_lines
        (tenant_id, journal_entry_id, account_id, line_description, debit, credit)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($openingLines as $line) {
        $lineStmt->execute([
            $tenantId,
            $openingEntryId,
            $line['account_id'],
            $line['line_description'],
            $line['debit'],
            $line['credit']
        ]);
    }

    $totalsStmt = $pdo->prepare("
        UPDATE journal_entries
        SET total_debit = COALESCE((SELECT SUM(debit) FROM journal_entry_lines WHERE journal_entry_id = ?), 0),
            total_credit = COALESCE((SELECT SUM(credit) FROM journal_entry_lines WHERE journal_entry_id = ?), 0)
        WHERE id = ?
    ");
    $totalsStmt->execute([$openingEntryId, $openingEntryId, $openingEntryId]);

    return [
        'entry_id' => $openingEntryId,
        'line_count' => count($openingLines),
        'total_debit' => round($totalDebit, 2),
        'total_credit' => round($totalCredit, 2),
        'fiscal_year' => $nextFiscalYear,
    ];
}

function annual_closing_reverse_entry(PDO $pdo, int $tenantId, int $sourceEntryId, string $description, string $reason): int
{
    $stmt = $pdo->prepare("
        SELECT account_id, line_description, debit, credit
        FROM journal_entry_lines
        WHERE tenant_id = ? AND journal_entry_id = ?
    ");
    $stmt->execute([$tenantId, $sourceEntryId]);
    $sourceLines = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$sourceLines) {
        throw new RuntimeException("لا توجد سطور للقيد رقم {$sourceEntryId}.");
    }

    $reverseStmt = $pdo->prepare("
        INSERT INTO journal_entries
        (tenant_id, entry_date, description, total_debit, total_credit, created_by, reversal_of_entry_id)
        VALUES (?, NOW(), ?, 0, 0, ?, ?)
        RETURNING id
    ");
    $reverseStmt->execute([
        $tenantId,
        $description . ' - السبب: ' . $reason,
        annual_closing_created_by_user_id(),
        $sourceEntryId
    ]);
    $reverseEntryId = (int) $reverseStmt->fetchColumn();

    $lineStmt = $pdo->prepare("
        INSERT INTO journal_entry_lines
        (tenant_id, journal_entry_id, account_id, line_description, debit, credit)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $totalDebit = 0.0;
    $totalCredit = 0.0;
    foreach ($sourceLines as $line) {
        $reverseDebit = (float) ($line['credit'] ?? 0);
        $reverseCredit = (float) ($line['debit'] ?? 0);

        $lineStmt->execute([
            $tenantId,
            $reverseEntryId,
            (int) $line['account_id'],
            'عكس: ' . (string) ($line['line_description'] ?? ''),
            $reverseDebit,
            $reverseCredit
        ]);

        $totalDebit += $reverseDebit;
        $totalCredit += $reverseCredit;
    }

    $updateStmt = $pdo->prepare("
        UPDATE journal_entries
        SET total_debit = ?, total_credit = ?
        WHERE id = ?
    ");
    $updateStmt->execute([$totalDebit, $totalCredit, $reverseEntryId]);

    return $reverseEntryId;
}

function annual_closing_create_platform_notification(PDO $pdo, int $tenantId, string $type, string $title, string $message): ?array
{
    if (!annual_closing_table_exists($pdo, 'platform_notifications')) {
        return null;
    }

    $stmt = $pdo->prepare("
        INSERT INTO platform_notifications
        (tenant_id, type, title, message, is_read, sent_at)
        VALUES (?, ?, ?, ?, 0, NOW())
        RETURNING id, sent_at
    ");
    $stmt->execute([$tenantId, $type, $title, $message]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    if (!$row) {
        return null;
    }

    return [
        'id' => (int) ($row['id'] ?? 0),
        'sent_at' => (string) ($row['sent_at'] ?? ''),
    ];
}

function annual_closing_generate_opening_comparison(PDO $pdo, int $tenantId, int $fiscalYear, array $batch): array
{
    $finalResult = json_decode((string) ($batch['final_result'] ?? '{}'), true);
    $openingEntryId = (int) ($finalResult['opening_entry_id'] ?? 0);

    if ($openingEntryId <= 0) {
        return [
            'available' => false,
            'message' => 'لا يوجد قيد افتتاحي مرتبط بهذه الدفعة.',
            'totals' => ['closing' => 0.0, 'opening' => 0.0, 'difference' => 0.0],
            'rows' => [],
        ];
    }

    $bounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $fiscalYear);
    $closingStmt = $pdo->prepare("
        SELECT
            a.id AS account_id,
            a.account_code,
            a.account_name,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.debit ELSE 0 END), 0)
              - COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.credit ELSE 0 END), 0) AS closing_balance
        FROM accounts a
        LEFT JOIN journal_entry_lines jel ON jel.account_id = a.id AND jel.tenant_id = a.tenant_id
        LEFT JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.tenant_id = jel.tenant_id
        WHERE a.tenant_id = ?
          AND a.account_type IN ('asset', 'liability', 'equity')
        GROUP BY a.id, a.account_code, a.account_name
    ");
    $closingStmt->execute([$bounds['next_start_date'], $bounds['next_start_date'], $tenantId]);
    $closingRows = $closingStmt->fetchAll(PDO::FETCH_ASSOC);

    $openingStmt = $pdo->prepare("
        SELECT
            jel.account_id,
            COALESCE(SUM(jel.debit), 0) - COALESCE(SUM(jel.credit), 0) AS opening_balance
        FROM journal_entry_lines jel
        WHERE jel.tenant_id = ? AND jel.journal_entry_id = ?
        GROUP BY jel.account_id
    ");
    $openingStmt->execute([$tenantId, $openingEntryId]);
    $openingRows = $openingStmt->fetchAll(PDO::FETCH_ASSOC);

    $openingMap = [];
    foreach ($openingRows as $row) {
        $openingMap[(int) $row['account_id']] = (float) ($row['opening_balance'] ?? 0);
    }

    $reportRows = [];
    $totalClosing = 0.0;
    $totalOpening = 0.0;
    foreach ($closingRows as $row) {
        $accountId = (int) ($row['account_id'] ?? 0);
        $closingBalance = (float) ($row['closing_balance'] ?? 0);
        $openingBalance = (float) ($openingMap[$accountId] ?? 0);
        $difference = round($openingBalance - $closingBalance, 2);

        if (abs($closingBalance) < 0.01 && abs($openingBalance) < 0.01) {
            continue;
        }

        $reportRows[] = [
            'account_code' => (string) ($row['account_code'] ?? ''),
            'account_name' => (string) ($row['account_name'] ?? ''),
            'closing_balance' => round($closingBalance, 2),
            'opening_balance' => round($openingBalance, 2),
            'difference' => $difference,
            'is_match' => abs($difference) < 0.01,
        ];

        $totalClosing += $closingBalance;
        $totalOpening += $openingBalance;
    }

    usort($reportRows, static function (array $a, array $b): int {
        return strcmp((string) $a['account_code'], (string) $b['account_code']);
    });

    $totalDifference = round($totalOpening - $totalClosing, 2);

    return [
        'available' => true,
        'opening_entry_id' => $openingEntryId,
        'totals' => [
            'closing' => round($totalClosing, 2),
            'opening' => round($totalOpening, 2),
            'difference' => $totalDifference,
            'is_match' => abs($totalDifference) < 0.01,
        ],
        'rows' => $reportRows,
    ];
}

function annual_closing_column_exists(PDO $pdo, string $tableName, string $columnName): bool
{
    static $cache = [];
    $cacheKey = $tableName . '.' . $columnName;
    if (array_key_exists($cacheKey, $cache)) {
        return $cache[$cacheKey];
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.columns
        WHERE table_schema = current_schema() AND table_name = ? AND column_name = ?
    ");
    $stmt->execute([$tableName, $columnName]);
    $cache[$cacheKey] = ((int) $stmt->fetchColumn() > 0);
    return $cache[$cacheKey];
}

function annual_closing_lock_periods_by_policy(PDO $pdo, int $tenantId, int $fiscalYear, int $actorId): array
{
    $profile = annual_closing_get_fiscal_profile($pdo, $tenantId);
    $periodType = (string) ($profile['period_type'] ?? 'monthly');

    $stmt = $pdo->prepare("
        INSERT INTO period_locks
        (tenant_id, period_type, period_value, fiscal_year, is_locked, locked_by, locked_at)
        VALUES (?, ?, ?, ?, true, ?, NOW())
        ON CONFLICT (tenant_id, period_type, period_value, fiscal_year)
        DO UPDATE SET is_locked = true, locked_by = EXCLUDED.locked_by, locked_at = NOW()
    ");

    $summary = [
        'yearly' => 0,
        'annually' => 0,
        'quarterly' => 0,
        'semi_annually' => 0,
        'monthly' => 0,
    ];

    $stmt->execute([$tenantId, 'yearly', 12, $fiscalYear, $actorId]);
    $summary['yearly'] = 1;
    $stmt->execute([$tenantId, 'annually', 1, $fiscalYear, $actorId]);
    $summary['annually'] = 1;

    for ($q = 1; $q <= 4; $q++) {
        $stmt->execute([$tenantId, 'quarterly', $q, $fiscalYear, $actorId]);
        $summary['quarterly']++;
    }
    for ($h = 1; $h <= 2; $h++) {
        $stmt->execute([$tenantId, 'semi_annually', $h, $fiscalYear, $actorId]);
        $summary['semi_annually']++;
    }

    for ($m = 1; $m <= 12; $m++) {
        $stmt->execute([$tenantId, 'monthly', $m, $fiscalYear, $actorId]);
        $summary['monthly']++;
    }

    $summary['policy_period_type'] = $periodType;
    return $summary;
}

function annual_closing_generate_analytical_opening(PDO $pdo, int $tenantId, int $fiscalYear): array
{
    $bounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $fiscalYear);
    $fiscalEndExclusive = (string) $bounds['next_start_date'];

    $result = [
        'customers' => ['count' => 0, 'total' => 0.0, 'rows' => []],
        'suppliers' => ['count' => 0, 'total' => 0.0, 'rows' => []],
        'cost_centers' => ['count' => 0, 'rows' => []],
        'branches' => ['count' => 0, 'rows' => []],
    ];

    if (annual_closing_table_exists($pdo, 'invoices') && annual_closing_table_exists($pdo, 'customers')) {
        $hasIsVoid = annual_closing_column_exists($pdo, 'invoices', 'is_void');
        $sql = "
            SELECT c.id, c.name, COALESCE(SUM(i.remaining_credit), 0) AS balance
            FROM customers c
            INNER JOIN invoices i ON i.customer_id = c.id AND i.tenant_id = c.tenant_id
            WHERE c.tenant_id = ?
              AND DATE(i.invoice_date) < ?
              AND COALESCE(i.remaining_credit, 0) > 0
        ";
        if ($hasIsVoid) {
            $sql .= " AND COALESCE(i.is_void, 0) = 0";
        }
        $sql .= " GROUP BY c.id, c.name ORDER BY c.name";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$tenantId, $fiscalEndExclusive]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result['customers']['rows'] = $rows;
        $result['customers']['count'] = count($rows);
        $result['customers']['total'] = round(array_sum(array_map(static fn($r) => (float) ($r['balance'] ?? 0), $rows)), 2);
    }

    if (annual_closing_table_exists($pdo, 'purchases') && annual_closing_table_exists($pdo, 'suppliers')) {
        $hasIsVoid = annual_closing_column_exists($pdo, 'purchases', 'is_void');
        $sql = "
            SELECT s.id, s.name, COALESCE(SUM(p.remaining_amount), 0) AS balance
            FROM suppliers s
            INNER JOIN purchases p ON p.supplier_id = s.id AND p.tenant_id = s.tenant_id
            WHERE s.tenant_id = ?
              AND DATE(p.purchase_date) < ?
              AND COALESCE(p.remaining_amount, 0) > 0
        ";
        if ($hasIsVoid) {
            $sql .= " AND COALESCE(p.is_void, 0) = 0";
        }
        $sql .= " GROUP BY s.id, s.name ORDER BY s.name";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$tenantId, $fiscalEndExclusive]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result['suppliers']['rows'] = $rows;
        $result['suppliers']['count'] = count($rows);
        $result['suppliers']['total'] = round(array_sum(array_map(static fn($r) => (float) ($r['balance'] ?? 0), $rows)), 2);
    }

    if (annual_closing_table_exists($pdo, 'cost_centers')) {
        $stmt = $pdo->prepare("SELECT id, name FROM cost_centers WHERE tenant_id = ? ORDER BY name");
        $stmt->execute([$tenantId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result['cost_centers']['rows'] = $rows;
        $result['cost_centers']['count'] = count($rows);
    }

    if (annual_closing_table_exists($pdo, 'branches')) {
        $stmt = $pdo->prepare("SELECT id, name FROM branches WHERE tenant_id = ? ORDER BY name");
        $stmt->execute([$tenantId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result['branches']['rows'] = $rows;
        $result['branches']['count'] = count($rows);
    }

return $result;
}

function annual_closing_close_cost_centers(PDO $pdo, int $tenantId, int $fiscalYear, int $batchId): array
{
    if (!annual_closing_table_exists($pdo, 'cost_centers')) {
        return ['closed' => 0, 'entries' => [], 'message' => 'جدول مراكز التكلفة غير موجود'];
    }

    $bounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $fiscalYear);
    $fiscalStart = (string) $bounds['start_date'];
    $fiscalEndExclusive = (string) $bounds['next_start_date'];

    $stmt = $pdo->prepare("
        SELECT cc.id, cc.name, cc.code,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) >= ? AND DATE(je.entry_date) < ? THEN jel.debit ELSE 0 END), 0)
            - COALESCE(SUM(CASE WHEN DATE(je.entry_date) >= ? AND DATE(je.entry_date) < ? THEN jel.credit ELSE 0 END), 0) AS balance
        FROM cost_centers cc
        LEFT JOIN journal_entry_lines jel ON jel.cost_center_id = cc.id AND jel.tenant_id = cc.tenant_id
        LEFT JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.tenant_id = jel.tenant_id
        WHERE cc.tenant_id = ?
        GROUP BY cc.id, cc.name, cc.code
        HAVING COALESCE(SUM(CASE WHEN DATE(je.entry_date) >= ? AND DATE(je.entry_date) < ? THEN jel.debit ELSE 0 END), 0) != 0
            OR COALESCE(SUM(CASE WHEN DATE(je.entry_date) >= ? AND DATE(je.entry_date) < ? THEN jel.credit ELSE 0 END), 0) != 0
    ");
    $stmt->execute([
        $fiscalStart,
        $fiscalEndExclusive,
        $fiscalStart,
        $fiscalEndExclusive,
        $tenantId,
        $fiscalStart,
        $fiscalEndExclusive,
        $fiscalStart,
        $fiscalEndExclusive
    ]);
    $costCenters = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($costCenters)) {
        return ['closed' => 0, 'entries' => [], 'message' => 'لا توجد مراكز تكلفة بأرصدة'];
    }

    $stmt = $pdo->prepare("
        SELECT id FROM accounts
        WHERE tenant_id = ? AND account_code = '4000' LIMIT 1
    ");
    $stmt->execute([$tenantId]);
    $ccClosingAccountId = $stmt->fetchColumn();

    if (!$ccClosingAccountId) {
        $stmt = $pdo->prepare("
            INSERT INTO accounts (tenant_id, account_code, account_name, account_type, is_system)
            VALUES (?, '4000', 'إقفال مراكز التكلفة', 'expense', 1) RETURNING id
        ");
        $stmt->execute([$tenantId]);
        $ccClosingAccountId = $stmt->fetchColumn();
    }

    $closedEntries = [];
    $totalDebit = 0.0;
    $totalCredit = 0.0;

    foreach ($costCenters as $cc) {
        $balance = (float) ($cc['balance'] ?? 0);
        if (abs($balance) < 0.01) {
            continue;
        }

        $debit = $balance > 0 ? $balance : 0.0;
        $credit = $balance < 0 ? abs($balance) : 0.0;

        $totalDebit += $debit;
        $totalCredit += $credit;
        $closedEntries[] = [
            'cost_center_id' => (int) $cc['id'],
            'cost_center_name' => $cc['name'],
            'cost_center_code' => $cc['code'] ?? '',
            'debit' => $debit,
            'credit' => $credit,
        ];
    }

    if (empty($closedEntries)) {
        return ['closed' => 0, 'entries' => [], 'message' => 'لا توجد أرصدة تحتاج لإقفال'];
    }

    if (abs($totalDebit - $totalCredit) >= 0.01) {
        throw new RuntimeException('فشل إقفال مراكز التكلفة: القيد غير متوازن');
    }

    $entryDate = (new DateTimeImmutable($fiscalEndExclusive))
        ->modify('-1 second')
        ->format('Y-m-d H:i:s');
    $stmt = $pdo->prepare("
        INSERT INTO journal_entries
        (tenant_id, entry_date, reference_type, reference_id, description, total_debit, total_credit, created_by)
        VALUES (?, ?, 'cost_center_closing', ?, 'إقفال مراكز التكلفة للسنة المالية ' || ?, ?, ?, ?)
        RETURNING id
    ");
    $stmt->execute([
        $tenantId,
        $entryDate,
        $batchId,
        $fiscalYear,
        $totalDebit,
        $totalCredit,
        annual_closing_created_by_user_id()
    ]);
    $entryId = (int) $stmt->fetchColumn();

    $lineStmt = $pdo->prepare("
        INSERT INTO journal_entry_lines
        (tenant_id, journal_entry_id, account_id, cost_center_id, line_description, debit, credit)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($closedEntries as $item) {
        $lineStmt->execute([
            $tenantId,
            $entryId,
            $ccClosingAccountId,
            $item['cost_center_id'],
            'إقفال مركز تكلفة: ' . $item['cost_center_name'],
            $item['debit'],
            $item['credit']
        ]);
    }

    return [
        'closed' => count($closedEntries),
        'entries' => $closedEntries,
        'entry_id' => $entryId,
        'total_debit' => round($totalDebit, 2),
        'total_credit' => round($totalCredit, 2),
        'message' => 'تم إقفال ' . count($closedEntries) . ' مركز تكلفة بنجاح'
    ];
}

function annual_closing_close_branches(PDO $pdo, int $tenantId, int $fiscalYear, int $batchId): array
{
    if (!annual_closing_table_exists($pdo, 'branches')) {
        return ['closed' => 0, 'entries' => [], 'message' => 'جدول الفروع غير موجود'];
    }

    if (!annual_closing_column_exists($pdo, 'journal_entry_lines', 'branch_id')) {
        return ['closed' => 0, 'entries' => [], 'message' => 'عمود branch_id غير موجود في قيود اليومية'];
    }

    $bounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $fiscalYear);
    $fiscalStart = (string) $bounds['start_date'];
    $fiscalEndExclusive = (string) $bounds['next_start_date'];

    $stmt = $pdo->prepare("
        SELECT b.id, b.name, b.code,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) >= ? AND DATE(je.entry_date) < ? THEN jel.debit ELSE 0 END), 0)
            - COALESCE(SUM(CASE WHEN DATE(je.entry_date) >= ? AND DATE(je.entry_date) < ? THEN jel.credit ELSE 0 END), 0) AS balance
        FROM branches b
        LEFT JOIN journal_entry_lines jel ON jel.branch_id = b.id AND jel.tenant_id = b.tenant_id
        LEFT JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.tenant_id = jel.tenant_id
        WHERE b.tenant_id = ?
        GROUP BY b.id, b.name, b.code
        HAVING COALESCE(SUM(CASE WHEN DATE(je.entry_date) >= ? AND DATE(je.entry_date) < ? THEN jel.debit ELSE 0 END), 0) != 0
            OR COALESCE(SUM(CASE WHEN DATE(je.entry_date) >= ? AND DATE(je.entry_date) < ? THEN jel.credit ELSE 0 END), 0) != 0
    ");
    $stmt->execute([
        $fiscalStart,
        $fiscalEndExclusive,
        $fiscalStart,
        $fiscalEndExclusive,
        $tenantId,
        $fiscalStart,
        $fiscalEndExclusive,
        $fiscalStart,
        $fiscalEndExclusive
    ]);
    $branches = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($branches)) {
        return ['closed' => 0, 'entries' => [], 'message' => 'لا توجد فروع بأرصدة'];
    }

    $stmt = $pdo->prepare("
        SELECT id FROM accounts
        WHERE tenant_id = ? AND account_code = '5000' LIMIT 1
    ");
    $stmt->execute([$tenantId]);
    $branchClosingAccountId = $stmt->fetchColumn();

    if (!$branchClosingAccountId) {
        $stmt = $pdo->prepare("
            INSERT INTO accounts (tenant_id, account_code, account_name, account_type, is_system)
            VALUES (?, '5000', 'إقفال الفروع', 'expense', 1) RETURNING id
        ");
        $stmt->execute([$tenantId]);
        $branchClosingAccountId = $stmt->fetchColumn();
    }

    $closedEntries = [];
    $totalDebit = 0.0;
    $totalCredit = 0.0;

    foreach ($branches as $branch) {
        $balance = (float) ($branch['balance'] ?? 0);
        if (abs($balance) < 0.01) {
            continue;
        }

        $debit = $balance > 0 ? $balance : 0.0;
        $credit = $balance < 0 ? abs($balance) : 0.0;

        $totalDebit += $debit;
        $totalCredit += $credit;
        $closedEntries[] = [
            'branch_id' => (int) $branch['id'],
            'branch_name' => $branch['name'],
            'branch_code' => $branch['code'] ?? '',
            'debit' => $debit,
            'credit' => $credit,
        ];
    }

    if (empty($closedEntries)) {
        return ['closed' => 0, 'entries' => [], 'message' => 'لا توجد أرصدة تحتاج لإقفال'];
    }

    if (abs($totalDebit - $totalCredit) >= 0.01) {
        throw new RuntimeException('فشل إقفال الفروع: القيد غير متوازن');
    }

    $entryDate = (new DateTimeImmutable($fiscalEndExclusive))
        ->modify('-1 second')
        ->format('Y-m-d H:i:s');
    $stmt = $pdo->prepare("
        INSERT INTO journal_entries
        (tenant_id, entry_date, reference_type, reference_id, description, total_debit, total_credit, created_by)
        VALUES (?, ?, 'branch_closing', ?, 'إقفال الفروع للسنة المالية ' || ?, ?, ?, ?)
        RETURNING id
    ");
    $stmt->execute([
        $tenantId,
        $entryDate,
        $batchId,
        $fiscalYear,
        $totalDebit,
        $totalCredit,
        annual_closing_created_by_user_id()
    ]);
    $entryId = (int) $stmt->fetchColumn();

    $lineStmt = $pdo->prepare("
        INSERT INTO journal_entry_lines
        (tenant_id, journal_entry_id, account_id, branch_id, line_description, debit, credit)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($closedEntries as $item) {
        $lineStmt->execute([
            $tenantId,
            $entryId,
            $branchClosingAccountId,
            $item['branch_id'],
            'إقفال فرع: ' . $item['branch_name'],
            $item['debit'],
            $item['credit']
        ]);
    }

    return [
        'closed' => count($closedEntries),
        'entries' => $closedEntries,
        'entry_id' => $entryId,
        'total_debit' => round($totalDebit, 2),
        'total_credit' => round($totalCredit, 2),
        'message' => 'تم إقفال ' . count($closedEntries) . ' فرع بنجاح'
    ];
}

function annual_closing_generate_trial_balance(PDO $pdo, int $tenantId, int $fiscalYear): array
{
    $bounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $fiscalYear);
    $fiscalStart = (string) $bounds['start_date'];
    $fiscalEndExclusive = (string) $bounds['next_start_date'];
    $hasParentAccountColumn = annual_closing_column_exists($pdo, 'accounts', 'parent_account_id');
    $parentSelect = $hasParentAccountColumn ? 'a.parent_account_id,' : 'NULL AS parent_account_id,';
    $parentGroup = $hasParentAccountColumn ? ', a.parent_account_id' : '';

    $stmt = $pdo->prepare("
        SELECT
            a.account_code,
            a.account_name,
            a.account_type,
            {$parentSelect}
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) >= ? AND DATE(je.entry_date) < ? THEN jel.debit ELSE 0 END), 0) AS total_debit,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) >= ? AND DATE(je.entry_date) < ? THEN jel.credit ELSE 0 END), 0) AS total_credit,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) >= ? AND DATE(je.entry_date) < ? THEN jel.debit ELSE 0 END), 0)
            - COALESCE(SUM(CASE WHEN DATE(je.entry_date) >= ? AND DATE(je.entry_date) < ? THEN jel.credit ELSE 0 END), 0) AS balance
        FROM accounts a
        LEFT JOIN journal_entry_lines jel ON jel.account_id = a.id AND jel.tenant_id = a.tenant_id
        LEFT JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.tenant_id = jel.tenant_id
        WHERE a.tenant_id = ?
        GROUP BY a.id, a.account_code, a.account_name, a.account_type{$parentGroup}
        ORDER BY a.account_code
    ");
    $stmt->execute([
        $fiscalStart,
        $fiscalEndExclusive,
        $fiscalStart,
        $fiscalEndExclusive,
        $fiscalStart,
        $fiscalEndExclusive,
        $fiscalStart,
        $fiscalEndExclusive,
        $tenantId
    ]);
    $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalDebit = 0.0;
    $totalCredit = 0.0;
    $rows = [];

    foreach ($accounts as $acc) {
        $debit = (float) ($acc['total_debit'] ?? 0);
        $credit = (float) ($acc['total_credit'] ?? 0);
        $balance = (float) ($acc['balance'] ?? 0);

        if (abs($debit) < 0.01 && abs($credit) < 0.01) {
            continue;
        }

        $rows[] = [
            'account_code' => $acc['account_code'],
            'account_name' => $acc['account_name'],
            'account_type' => $acc['account_type'],
            'debit' => round($debit, 2),
            'credit' => round($credit, 2),
            'balance' => round($balance, 2),
            'is_closed' => in_array($acc['account_type'], ['revenue', 'expense']),
        ];

        $totalDebit += $debit;
        $totalCredit += $credit;
    }

    $netDebitBalance = array_sum(array_filter(array_column($rows, 'balance'), fn($b) => $b > 0));
    $netCreditBalance = array_sum(array_filter(array_column($rows, 'balance'), fn($b) => $b < 0));

    return [
        'fiscal_year' => $fiscalYear,
        'as_of_date' => (new DateTimeImmutable($fiscalEndExclusive))->modify('-1 day')->format('Y-m-d'),
        'total_debit' => round($totalDebit, 2),
        'total_credit' => round($totalCredit, 2),
        'difference' => round($totalDebit - $totalCredit, 2),
        'is_balanced' => abs($totalDebit - $totalCredit) < 0.01,
        'net_debit_balance' => round($netDebitBalance, 2),
        'net_credit_balance' => round(abs($netCreditBalance), 2),
        'accounts_count' => count($rows),
        'closed_accounts_count' => count(array_filter($rows, fn($r) => $r['is_closed'])),
        'rows' => $rows,
    ];
}

function annual_closing_generate_post_closing_trial_balance(PDO $pdo, int $tenantId, int $fiscalYear): array
{
    $bounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $fiscalYear);
    $nextFiscalYear = $fiscalYear + 1;
    $nextYearStart = (string) $bounds['next_start_date'];

    $stmt = $pdo->prepare("
        SELECT
            a.account_code,
            a.account_name,
            a.account_type,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.debit ELSE 0 END), 0) AS opening_debit,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.credit ELSE 0 END), 0) AS opening_credit,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.debit ELSE 0 END), 0)
            - COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.credit ELSE 0 END), 0) AS opening_balance
        FROM accounts a
        LEFT JOIN journal_entry_lines jel ON jel.account_id = a.id AND jel.tenant_id = a.tenant_id
        LEFT JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.tenant_id = jel.tenant_id
        WHERE a.tenant_id = ? AND a.account_type IN ('asset', 'liability', 'equity')
        GROUP BY a.id, a.account_code, a.account_name, a.account_type
        ORDER BY a.account_code
    ");
    $stmt->execute([$nextYearStart, $nextYearStart, $nextYearStart, $nextYearStart, $tenantId]);
    $balanceAccounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalOpeningDebit = 0.0;
    $totalOpeningCredit = 0.0;
    $rows = [];

    foreach ($balanceAccounts as $acc) {
        $openingDebit = (float) ($acc['opening_debit'] ?? 0);
        $openingCredit = (float) ($acc['opening_credit'] ?? 0);
        $openingBalance = (float) ($acc['opening_balance'] ?? 0);

        if (abs($openingDebit) < 0.01 && abs($openingCredit) < 0.01) {
            continue;
        }

        $rows[] = [
            'account_code' => $acc['account_code'],
            'account_name' => $acc['account_name'],
            'account_type' => $acc['account_type'],
            'opening_debit' => round($openingDebit, 2),
            'opening_credit' => round($openingCredit, 2),
            'opening_balance' => round($openingBalance, 2),
        ];

        $totalOpeningDebit += $openingDebit;
        $totalOpeningCredit += $openingCredit;
    }

    $netOpeningDebit = array_sum(array_filter(array_column($rows, 'opening_balance'), fn($b) => $b > 0));
    $netOpeningCredit = array_sum(array_filter(array_column($rows, 'opening_balance'), fn($b) => $b < 0));

    return [
        'fiscal_year' => $fiscalYear,
        'next_fiscal_year' => $nextFiscalYear,
        'as_of_date' => $nextYearStart,
        'type' => 'post_closing',
        'total_debit' => round($totalOpeningDebit, 2),
        'total_credit' => round($totalOpeningCredit, 2),
        'difference' => round($totalOpeningDebit - $totalOpeningCredit, 2),
        'is_balanced' => abs($totalOpeningDebit - $totalOpeningCredit) < 0.01,
        'net_debit_balance' => round($netOpeningDebit, 2),
        'net_credit_balance' => round(abs($netOpeningCredit), 2),
        'accounts_count' => count($rows),
        'rows' => $rows,
    ];
}

function annual_closing_generate_unified_financial_reports(PDO $pdo, int $tenantId, int $fiscalYear): array
{
    $incomeStatement = [
        'revenue' => 0.0,
        'expenses' => 0.0,
        'net_profit' => 0.0,
    ];
    $balanceSheet = [
        'assets' => 0.0,
        'liabilities' => 0.0,
        'equity' => 0.0,
        'balance_difference' => 0.0,
    ];
    $cashFlow = [
        'opening_cash' => 0.0,
        'closing_cash' => 0.0,
        'net_cash_flow' => 0.0,
    ];

    $plAccounts = annual_closing_get_pl_accounts_for_year($pdo, $tenantId, $fiscalYear);
    foreach ($plAccounts as $acc) {
        $balance = (float) ($acc['balance'] ?? 0);
        if (($acc['account_type'] ?? '') === 'revenue') {
            $incomeStatement['revenue'] += -$balance;
        } else {
            $incomeStatement['expenses'] += $balance;
        }
    }
    $incomeStatement['revenue'] = round($incomeStatement['revenue'], 2);
    $incomeStatement['expenses'] = round($incomeStatement['expenses'], 2);
    $incomeStatement['net_profit'] = round($incomeStatement['revenue'] - $incomeStatement['expenses'], 2);

    $fiscalBounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $fiscalYear);
    $balanceStmt = $pdo->prepare("
        SELECT
            a.account_type,
            COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.debit ELSE 0 END), 0)
            - COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.credit ELSE 0 END), 0) AS balance
        FROM accounts a
        LEFT JOIN journal_entry_lines jel ON jel.account_id = a.id AND jel.tenant_id = a.tenant_id
        LEFT JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.tenant_id = jel.tenant_id
        WHERE a.tenant_id = ?
          AND a.account_type IN ('asset', 'liability', 'equity')
        GROUP BY a.account_type
    ");
    $balanceStmt->execute([$fiscalBounds['next_start_date'], $fiscalBounds['next_start_date'], $tenantId]);
    $balanceRows = $balanceStmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($balanceRows as $row) {
        $type = (string) ($row['account_type'] ?? '');
        $amount = (float) ($row['balance'] ?? 0);
        if ($type === 'asset') {
            $balanceSheet['assets'] = round($amount, 2);
        } elseif ($type === 'liability') {
            $balanceSheet['liabilities'] = round(abs($amount), 2);
        } elseif ($type === 'equity') {
            $balanceSheet['equity'] = round(abs($amount), 2);
        }
    }
    $balanceSheet['balance_difference'] = round($balanceSheet['assets'] - ($balanceSheet['liabilities'] + $balanceSheet['equity']), 2);

    $cashAccountsStmt = $pdo->prepare("
        SELECT id FROM accounts
        WHERE tenant_id = ?
          AND account_type = 'asset'
          AND (
            account_code LIKE '10%'
            OR account_name ILIKE '%cash%'
            OR account_name ILIKE '%نقد%'
            OR account_name ILIKE '%صندوق%'
            OR account_name ILIKE '%بنك%'
          )
    ");
    $cashAccountsStmt->execute([$tenantId]);
    $cashAccountIds = array_map(static fn($r) => (int) ($r['id'] ?? 0), $cashAccountsStmt->fetchAll(PDO::FETCH_ASSOC));

    if (!empty($cashAccountIds)) {
        $placeholders = implode(',', array_fill(0, count($cashAccountIds), '?'));

        $openingStmt = $pdo->prepare("
            SELECT
                COALESCE(SUM(jel.debit), 0) - COALESCE(SUM(jel.credit), 0) AS cash_balance
            FROM journal_entry_lines jel
            INNER JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.tenant_id = jel.tenant_id
            WHERE jel.tenant_id = ?
              AND jel.account_id IN ({$placeholders})
              AND DATE(je.entry_date) < ?
        ");
        $openingParams = array_merge([$tenantId], $cashAccountIds, [(string) $fiscalBounds['start_date']]);
        $openingStmt->execute($openingParams);
        $openingCash = (float) ($openingStmt->fetchColumn() ?: 0);

        $closingStmt = $pdo->prepare("
            SELECT
                COALESCE(SUM(jel.debit), 0) - COALESCE(SUM(jel.credit), 0) AS cash_balance
            FROM journal_entry_lines jel
            INNER JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.tenant_id = jel.tenant_id
            WHERE jel.tenant_id = ?
              AND jel.account_id IN ({$placeholders})
              AND DATE(je.entry_date) < ?
        ");
        $closingParams = array_merge([$tenantId], $cashAccountIds, [(string) $fiscalBounds['next_start_date']]);
        $closingStmt->execute($closingParams);
        $closingCash = (float) ($closingStmt->fetchColumn() ?: 0);

        $cashFlow['opening_cash'] = round($openingCash, 2);
        $cashFlow['closing_cash'] = round($closingCash, 2);
        $cashFlow['net_cash_flow'] = round($closingCash - $openingCash, 2);
    }

    return [
        'income_statement' => $incomeStatement,
        'balance_sheet' => $balanceSheet,
        'cash_flow' => $cashFlow,
    ];
}

function annual_closing_reconcile_reports_with_gl(PDO $pdo, int $tenantId, int $fiscalYear, array $reports, array $batch): array
{
    $bounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $fiscalYear);
    $stmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(jel.debit), 0) AS total_debit,
            COALESCE(SUM(jel.credit), 0) AS total_credit
        FROM journal_entry_lines jel
        INNER JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.tenant_id = jel.tenant_id
        WHERE jel.tenant_id = ?
          AND DATE(je.entry_date) >= ?
          AND DATE(je.entry_date) < ?
    ");
    $stmt->execute([$tenantId, $bounds['start_date'], $bounds['next_start_date']]);
    $totals = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['total_debit' => 0, 'total_credit' => 0];
    $debit = (float) ($totals['total_debit'] ?? 0);
    $credit = (float) ($totals['total_credit'] ?? 0);
    $journalDifference = round($debit - $credit, 2);

    $finalResult = json_decode((string) ($batch['final_result'] ?? '{}'), true);
    $batchNetProfit = (float) ($finalResult['net_profit'] ?? 0);
    $reportNetProfit = (float) ($reports['income_statement']['net_profit'] ?? 0);
    $netProfitDifference = round($batchNetProfit - $reportNetProfit, 2);

    return [
        'journal_totals' => [
            'debit' => round($debit, 2),
            'credit' => round($credit, 2),
            'difference' => $journalDifference,
            'is_balanced' => abs($journalDifference) < 0.01,
        ],
        'net_profit_check' => [
            'batch_net_profit' => round($batchNetProfit, 2),
            'report_net_profit' => round($reportNetProfit, 2),
            'difference' => $netProfitDifference,
            'is_match' => abs($netProfitDifference) < 0.01,
        ],
        'balance_sheet_check' => [
            'difference' => (float) ($reports['balance_sheet']['balance_difference'] ?? 0),
            'is_match' => abs((float) ($reports['balance_sheet']['balance_difference'] ?? 0)) < 0.01,
        ],
    ];
}

function annual_closing_table_exists(PDO $pdo, string $tableName): bool
{
    return auth_table_exists($pdo, $tableName);
}

function annual_closing_get_tenants(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT id, name, slug, status FROM tenants ORDER BY name");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function annual_closing_get_tenant_name(PDO $pdo, int $tenantId): string
{
    $stmt = $pdo->prepare("SELECT name FROM tenants WHERE id = ?");
    $stmt->execute([$tenantId]);
    return $stmt->fetchColumn() ?: 'غير معروف';
}

function annual_closing_get_latest_batch(PDO $pdo, int $tenantId, int $fiscalYear): ?array
{
    $stmt = $pdo->prepare("
        SELECT * FROM annual_closing_batches
        WHERE tenant_id = ? AND fiscal_year = ?
        ORDER BY id DESC LIMIT 1
    ");
    $stmt->execute([$tenantId, $fiscalYear]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function annual_closing_get_batch_steps(PDO $pdo, int $batchId): array
{
    $stmt = $pdo->prepare("
        SELECT * FROM annual_closing_steps
        WHERE batch_id = ?
        ORDER BY step_order
    ");
    $stmt->execute([$batchId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function annual_closing_check_period_locked(PDO $pdo, int $tenantId, int $fiscalYear): bool
{
    $stmt = $pdo->prepare("
        SELECT is_locked FROM period_locks
        WHERE tenant_id = ? AND fiscal_year = ? AND period_type IN ('yearly', 'annually')
        LIMIT 1
    ");
    $stmt->execute([$tenantId, $fiscalYear]);
    $result = $stmt->fetchColumn();
    return $result === 't' || $result === true;
}

function annual_closing_can_insert_for_period(PDO $pdo, int $tenantId, int $fiscalYear): bool
{
    return !annual_closing_check_period_locked($pdo, $tenantId, $fiscalYear);
}

function annual_closing_get_all_batches(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT acb.*, t.name as tenant_name,
            u.full_name as executor_name
        FROM annual_closing_batches acb
        LEFT JOIN tenants t ON t.id = acb.tenant_id
        LEFT JOIN users u ON u.id = acb.executed_by
        ORDER BY acb.created_at DESC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function annual_closing_get_period_locks(PDO $pdo, ?int $tenantId = null): array
{
    $sql = "
        SELECT pl.*, t.name as tenant_name
        FROM period_locks pl
        LEFT JOIN tenants t ON t.id = pl.tenant_id
    ";
    if ($tenantId) {
        $sql .= " WHERE pl.tenant_id = ?";
        $stmt = $pdo->prepare($sql . " ORDER BY pl.fiscal_year DESC, pl.period_type");
        $stmt->execute([$tenantId]);
    } else {
        $stmt = $pdo->query($sql . " ORDER BY pl.fiscal_year DESC, pl.period_type");
    }
return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function annual_closing_generate_sample_review(PDO $pdo, int $batchId, int $tenantId, int $fiscalYear): array
{
    $bounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $fiscalYear);

    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM journal_entry_lines jel
        INNER JOIN journal_entries je ON je.id = jel.journal_entry_id
        WHERE jel.tenant_id = ?
          AND DATE(je.entry_date) >= ?
          AND DATE(je.entry_date) < ?
    ");
    $countStmt->execute([$tenantId, $bounds['start_date'], $bounds['next_start_date']]);
    $totalLines = (int) $countStmt->fetchColumn();
    $requiredCount = annual_closing_required_sample_count_from_lines($totalLines);

    $stmt = $pdo->prepare("
        SELECT jel.id AS line_id, a.account_code, a.account_name,
            jel.debit, jel.credit, je.entry_date, je.description,
            je.id AS entry_id
        FROM journal_entry_lines jel
        INNER JOIN accounts a ON a.id = jel.account_id
        INNER JOIN journal_entries je ON je.id = jel.journal_entry_id
        WHERE jel.tenant_id = ?
          AND DATE(je.entry_date) >= ?
          AND DATE(je.entry_date) < ?
        ORDER BY RANDOM()
        LIMIT ?
    ");
    $stmt->execute([$tenantId, $bounds['start_date'], $bounds['next_start_date'], max($requiredCount, 10)]);
    $samples = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $inserted = 0;
    foreach ($samples as $sample) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO annual_closing_sample_reviews
                (batch_id, entry_line_id, account_code, account_name, debit, credit, entry_date)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON CONFLICT (batch_id, entry_line_id) DO NOTHING
            ");
            $stmt->execute([
                $batchId,
                $sample['line_id'],
                $sample['account_code'],
                $sample['account_name'],
                $sample['debit'],
                $sample['credit'],
                $sample['entry_date'],
            ]);
            $inserted++;
        } catch (Exception $e) {
            error_log('annual_closing: فشل إدراج عينة مراجعة: ' . $e->getMessage());
        }
    }

    return [
        'generated' => $inserted,
        'total_sampled' => count($samples),
        'required_count' => $requiredCount,
    ];
}

function annual_closing_get_sample_reviews(PDO $pdo, int $batchId): array
{
    $stmt = $pdo->prepare("
        SELECT r.*, u.full_name as reviewer_name
        FROM annual_closing_sample_reviews r
        LEFT JOIN users u ON u.id = r.reviewed_by
        WHERE r.batch_id = ?
        ORDER BY r.id
    ");
    $stmt->execute([$batchId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function annual_closing_update_sample_review(PDO $pdo, int $reviewId, bool $isPassed, string $notes, int $userId): bool
{
    $stmt = $pdo->prepare("
        UPDATE annual_closing_sample_reviews
        SET review_status = 'reviewed',
            is_passed = ?,
            notes = ?,
            reviewed_by = ?,
            reviewed_at = NOW()
        WHERE id = ?
    ");
    return $stmt->execute([$isPassed, $notes, $userId, $reviewId]);
}

function annual_closing_create_post_close_tasks(PDO $pdo, int $batchId): array
{
    $defaultTasks = [
        ['post_close_backup', 'نسخة احتياطية بعد الإقفال', true],
        ['test_copy', 'إنشاء نسخة اختبار', true],
        ['restore_test', 'اختبار استعادة النسخة الاحتياطية', true],
        ['sample_review', 'مراجعة العينات', true],
        ['uat', 'اختبار قبول الأعمال (UAT)', true],
        ['final_approval', 'الاعتماد النهائي للمحضر', true],
    ];

    $created = [];
    foreach ($defaultTasks as $task) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO post_closing_tasks (batch_id, task_key, task_label, is_required)
                VALUES (?, ?, ?, ?)
                ON CONFLICT (batch_id, task_key) DO NOTHING
            ");
            $stmt->execute([$batchId, $task[0], $task[1], $task[2]]);
            $created[] = $task[0];
        } catch (Exception $e) {
            error_log('annual_closing: فشل إنشاء مهمة ما بعد الإقفال: ' . $e->getMessage());
        }
    }

    return $created;
}

function annual_closing_get_post_close_tasks(PDO $pdo, int $batchId): array
{
    $stmt = $pdo->prepare("
        SELECT t.*, u.full_name as completed_by_name
        FROM post_closing_tasks t
        LEFT JOIN users u ON u.id = t.completed_by
        WHERE t.batch_id = ?
        ORDER BY t.id
    ");
    $stmt->execute([$batchId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function annual_closing_complete_post_task(PDO $pdo, int $taskId, string $notes, int $userId): bool
{
    $stmt = $pdo->prepare("
        UPDATE post_closing_tasks
        SET status = 'completed',
            completed_by = ?,
            completed_at = NOW(),
            notes = ?
        WHERE id = ?
    ");
    return $stmt->execute([$userId, $notes, $taskId]);
}

function annual_closing_get_batch_with_reviews(PDO $pdo, int $tenantId, int $fiscalYear): ?array
{
    $batch = annual_closing_get_latest_batch($pdo, $tenantId, $fiscalYear);
    if (!$batch) {
        return null;
    }

    $batch['sample_reviews'] = annual_closing_get_sample_reviews($pdo, (int) $batch['id']);
    $batch['post_close_tasks'] = annual_closing_get_post_close_tasks($pdo, (int) $batch['id']);

    $totalReviews = count($batch['sample_reviews']);
    $passedReviews = count(array_filter($batch['sample_reviews'], fn($r) => ($r['is_passed'] ?? false) === true));
    $failedReviews = count(array_filter($batch['sample_reviews'], fn($r) => ($r['is_passed'] ?? false) === false && ($r['review_status'] ?? '') === 'reviewed'));
    $requiredCount = annual_closing_required_sample_count_from_lines($totalReviews);

    $batch['review_summary'] = [
        'total' => $totalReviews,
        'required' => $requiredCount,
        'passed' => $passedReviews,
        'failed' => $failedReviews,
        'can_approve' => annual_closing_is_sample_review_success($passedReviews, $failedReviews, $requiredCount),
    ];

    $completedTasks = count(array_filter($batch['post_close_tasks'], fn($t) => ($t['status'] ?? '') === 'completed'));
    $totalTasks = count($batch['post_close_tasks']);
    $batch['task_summary'] = [
        'total' => $totalTasks,
        'completed' => $completedTasks,
        'can_final_approve' => $completedTasks >= $totalTasks && $totalTasks > 0,
    ];

    $batch['approvals'] = annual_closing_get_approvals($pdo, (int) $batch['id']);
    $batch['can_super_admin_approve'] = annual_closing_can_super_admin_approve($batch);

    return $batch;
}

function annual_closing_can_super_admin_approve(array $batch): bool
{
    $reviewSummary = $batch['review_summary'] ?? [];
    $taskSummary = $batch['task_summary'] ?? [];
    $canReview = ($reviewSummary['can_approve'] ?? false) === true;
    $canTasks = ($taskSummary['can_final_approve'] ?? false) === true;
    $allPassed = ($batch['status'] ?? '') === 'completed';
    return $canReview && $canTasks && $allPassed;
}

function annual_closing_get_approvals(PDO $pdo, int $batchId): array
{
    $stmt = $pdo->prepare("
        SELECT a.*, u.full_name as approver_name, sa.username as super_admin_name
        FROM annual_closing_approvals a
        LEFT JOIN users u ON u.id = a.approved_by
        LEFT JOIN super_admins sa ON sa.id = a.super_admin_id
        WHERE a.batch_id = ?
        ORDER BY a.approved_at DESC
    ");
    $stmt->execute([$batchId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function annual_closing_save_approval(PDO $pdo, int $batchId, int $superAdminId, string $notes, string $ipAddress): ?array
{
    $stmt = $pdo->prepare("
        INSERT INTO annual_closing_approvals
        (batch_id, approver_type, approved_by, super_admin_id, approval_notes, ip_address, signature_hash)
        VALUES (?, 'super_admin', NULL, ?, ?, ?, ?, gen_random_uuid()::text)
        ON CONFLICT (batch_id, approver_type)
        DO UPDATE SET
            super_admin_id = EXCLUDED.super_admin_id,
            approved_at = CURRENT_TIMESTAMP,
            approval_notes = EXCLUDED.approval_notes,
            ip_address = EXCLUDED.ip_address,
            signature_hash = gen_random_uuid()::text
        RETURNING id, approved_at, signature_hash
    ");
    $stmt->execute([$batchId, $superAdminId, $notes, $ipAddress]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }
    return [
        'id' => (int) ($row['id'] ?? 0),
        'approved_at' => (string) ($row['approved_at'] ?? ''),
        'signature_hash' => (string) ($row['signature_hash'] ?? ''),
    ];
}

function annual_closing_run_pre_close_validation(PDO $pdo, int $tenantId, int $fiscalYear): array
{
    $results = [
        'passed' => true,
        'critical_issues' => 0,
        'warnings' => 0,
        'checks' => [],
    ];

    $bounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $fiscalYear);
    $fiscalStart = $bounds['start_date'];
    $fiscalEnd = $bounds['end_date'];
    $nextFiscalStart = $bounds['next_start_date'];

    $checkJournalBalance = function() use ($pdo, $tenantId, $fiscalStart, $nextFiscalStart, &$results) {
        $stmt = $pdo->prepare("
            SELECT
                COALESCE(SUM(total_debit), 0) AS total_debit,
                COALESCE(SUM(total_credit), 0) AS total_credit,
                COUNT(*) AS entry_count
            FROM journal_entries
            WHERE tenant_id = ? AND DATE(entry_date) >= ? AND DATE(entry_date) < ?
        ");
        $stmt->execute([$tenantId, $fiscalStart, $nextFiscalStart]);
        $totals = $stmt->fetch(PDO::FETCH_ASSOC);

        $debit = (float) ($totals['total_debit'] ?? 0);
        $credit = (float) ($totals['total_credit'] ?? 0);
        $diff = round($debit - $credit, 2);
        $isBalanced = abs($diff) < 0.01;

        $results['checks'][] = [
            'name' => 'فحص توازن اليومية',
            'severity' => 'critical',
            'passed' => $isBalanced,
            'details' => [
                'إجمالي المدين' => format_amount($debit),
                'إجمالي الدائن' => format_amount($credit),
                'الفرق' => format_amount($diff),
                'عدد القيود' => (int) ($totals['entry_count'] ?? 0),
            ],
            'message' => $isBalanced
                ? 'اليومية متوازنة بالكامل'
                : 'اليومية غير متوازنة - الفرق: ' . format_amount($diff),
        ];

        if (!$isBalanced) {
            $results['passed'] = false;
            $results['critical_issues']++;
        }
    };

    $checkUnbalancedEntries = function() use ($pdo, $tenantId, $fiscalStart, $nextFiscalStart, &$results) {
        $stmt = $pdo->prepare("
            SELECT je.id, je.entry_date, je.description,
                COALESCE(SUM(jel.debit), 0) AS debit,
                COALESCE(SUM(jel.credit), 0) AS credit
            FROM journal_entries je
            LEFT JOIN journal_entry_lines jel ON jel.journal_entry_id = je.id AND jel.tenant_id = je.tenant_id
            WHERE je.tenant_id = ? AND DATE(je.entry_date) >= ? AND DATE(je.entry_date) < ?
            GROUP BY je.id, je.entry_date, je.description
            HAVING ABS(COALESCE(SUM(jel.debit), 0) - COALESCE(SUM(jel.credit), 0)) >= 0.01
        ");
        $stmt->execute([$tenantId, $fiscalStart, $nextFiscalStart]);
        $unbalanced = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $results['checks'][] = [
            'name' => 'فحص القيود غير المتوازنة',
            'severity' => 'critical',
            'passed' => empty($unbalanced),
            'count' => count($unbalanced),
            'details' => $unbalanced,
            'message' => empty($unbalanced)
                ? 'جميع القيود متوازنة'
                : 'يوجد ' . count($unbalanced) . ' قيد غير متوازن',
        ];

        if (!empty($unbalanced)) {
            $results['passed'] = false;
            $results['critical_issues'] += count($unbalanced);
        }
    };

    $checkPendingEntries = function() use ($pdo, $tenantId, $fiscalStart, $nextFiscalStart, &$results) {
        $pendingChecks = [];

        if (annual_closing_table_exists($pdo, 'invoices')) {
            $hasStatus = annual_closing_column_exists($pdo, 'invoices', 'status');
            $sql = "SELECT COUNT(*) FROM invoices WHERE tenant_id = ? AND DATE(invoice_date) >= ? AND DATE(invoice_date) < ?";
            if ($hasStatus) {
                $sql .= " AND status != 'posted'";
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$tenantId, $fiscalStart, $nextFiscalStart]);
            $pendingChecks['الفواتير غير المُرحّلة'] = (int) $stmt->fetchColumn();
        }

        if (annual_closing_table_exists($pdo, 'purchases')) {
            $hasStatus = annual_closing_column_exists($pdo, 'purchases', 'status');
            $sql = "SELECT COUNT(*) FROM purchases WHERE tenant_id = ? AND DATE(purchase_date) >= ? AND DATE(purchase_date) < ?";
            if ($hasStatus) {
                $sql .= " AND status != 'posted'";
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$tenantId, $fiscalStart, $nextFiscalStart]);
            $pendingChecks['طلبات الشراء غير المُرحّلة'] = (int) $stmt->fetchColumn();
        }

        $hasPending = array_sum($pendingChecks) > 0;

        $results['checks'][] = [
            'name' => 'فحص القيود المعلقة',
            'severity' => 'warning',
            'passed' => !$hasPending,
            'details' => $pendingChecks,
            'message' => $hasPending
                ? 'يوجد قيود معلقة تحتاج ترحيل: ' . json_encode($pendingChecks, JSON_UNESCAPED_UNICODE)
                : 'لا توجد قيود معلقة',
        ];

        if ($hasPending) {
            $results['warnings']++;
        }
    };

    $checkCashBankReconciliation = function() use ($pdo, $tenantId, $nextFiscalStart, &$results) {
        $stmt = $pdo->prepare("
            SELECT a.id, a.account_code, a.account_name, a.account_type,
                COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.debit ELSE 0 END), 0) -
                COALESCE(SUM(CASE WHEN DATE(je.entry_date) < ? THEN jel.credit ELSE 0 END), 0) AS balance
            FROM accounts a
            LEFT JOIN journal_entry_lines jel ON jel.account_id = a.id AND jel.tenant_id = a.tenant_id
            LEFT JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.tenant_id = jel.tenant_id
            WHERE a.tenant_id = ? AND a.account_type = 'asset'
              AND (a.account_code LIKE '10%' OR a.account_code LIKE '11%'
                   OR a.account_name ILIKE '%صندوق%' OR a.account_name ILIKE '%نقد%'
                   OR a.account_name ILIKE '%بنك%' OR a.account_name ILIKE '%cash%'
                   OR a.account_name ILIKE '%bank%')
            GROUP BY a.id, a.account_code, a.account_name, a.account_type
        ");
        $stmt->execute([$nextFiscalStart, $nextFiscalStart, $tenantId]);
        $cashAccounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $cashTotal = 0.0;
        foreach ($cashAccounts as $acc) {
            $cashTotal += (float) ($acc['balance'] ?? 0);
        }

        $results['checks'][] = [
            'name' => 'فحص أرصدة الصندوق والبنوك',
            'severity' => 'info',
            'passed' => true,
            'details' => [
                'عدد حسابات الصندوق/البنك' => count($cashAccounts),
                'إجمالي الأرصدة النقدية' => format_amount($cashTotal),
                'الحسابات' => $cashAccounts,
            ],
            'message' => 'إجمالي الأرصدة النقدية: ' . format_amount($cashTotal),
        ];
    };

    $checkCustomerSupplierBalances = function() use ($pdo, $tenantId, $fiscalStart, $nextFiscalStart, &$results) {
        $agingData = [];

        if (annual_closing_table_exists($pdo, 'invoices') && annual_closing_table_exists($pdo, 'customers')) {
            $hasIsVoid = annual_closing_column_exists($pdo, 'invoices', 'is_void');
            $sql = "
                SELECT
                    COALESCE(SUM(CASE WHEN i.remaining_credit > 0 THEN i.remaining_credit ELSE 0 END), 0) AS total_receivable,
                    COUNT(CASE WHEN i.remaining_credit > 0 THEN 1 END) AS customer_count
                FROM invoices i
                INNER JOIN customers c ON c.id = i.customer_id AND c.tenant_id = i.tenant_id
                WHERE i.tenant_id = ? AND DATE(i.invoice_date) >= ? AND DATE(i.invoice_date) < ?
            ";
            if ($hasIsVoid) {
                $sql .= " AND COALESCE(i.is_void, 0) = 0";
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$tenantId, $fiscalStart, $nextFiscalStart]);
            $customerData = $stmt->fetch(PDO::FETCH_ASSOC);
            $agingData['الذمم المدينة (العملاء)'] = [
                'العدد' => (int) ($customerData['customer_count'] ?? 0),
                'الإجمالي' => format_amount((float) ($customerData['total_receivable'] ?? 0)),
            ];
        }

        if (annual_closing_table_exists($pdo, 'purchases') && annual_closing_table_exists($pdo, 'suppliers')) {
            $hasIsVoid = annual_closing_column_exists($pdo, 'purchases', 'is_void');
            $sql = "
                SELECT
                    COALESCE(SUM(CASE WHEN p.remaining_amount > 0 THEN p.remaining_amount ELSE 0 END), 0) AS total_payable,
                    COUNT(CASE WHEN p.remaining_amount > 0 THEN 1 END) AS supplier_count
                FROM purchases p
                INNER JOIN suppliers s ON s.id = p.supplier_id AND s.tenant_id = p.tenant_id
                WHERE p.tenant_id = ? AND DATE(p.purchase_date) >= ? AND DATE(p.purchase_date) < ?
            ";
            if ($hasIsVoid) {
                $sql .= " AND COALESCE(p.is_void, 0) = 0";
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$tenantId, $fiscalStart, $nextFiscalStart]);
            $supplierData = $stmt->fetch(PDO::FETCH_ASSOC);
            $agingData['الذمم الدائنة (الموردين)'] = [
                'العدد' => (int) ($supplierData['supplier_count'] ?? 0),
                'الإجمالي' => format_amount((float) ($supplierData['total_payable'] ?? 0)),
            ];
        }

        $results['checks'][] = [
            'name' => 'فحص أرصدة العملاء والموردين',
            'severity' => 'info',
            'passed' => true,
            'details' => $agingData,
            'message' => 'تم جلب أرصدة العملاء والموردين بنجاح',
        ];
    };

    $checkAccountCompleteness = function() use ($pdo, $tenantId, $fiscalYear, &$results) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM accounts WHERE tenant_id = ?
              AND account_type IN ('asset', 'liability', 'equity')
        ");
        $stmt->execute([$tenantId]);
        $balanceAccountCount = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM accounts WHERE tenant_id = ?
              AND account_type IN ('revenue', 'expense')
        ");
        $stmt->execute([$tenantId]);
        $plAccountCount = (int) $stmt->fetchColumn();

        $hasRevenue = $plAccountCount > 0;

        $results['checks'][] = [
            'name' => 'فحص اكتمال الحسابات',
            'severity' => $hasRevenue ? 'info' : 'warning',
            'passed' => $hasRevenue,
            'details' => [
                'حسابات الميزانية' => $balanceAccountCount,
                'حسابات الإيرادات/المصروفات' => $plAccountCount,
            ],
            'message' => $hasRevenue
                ? 'يوجد ' . $plAccountCount . ' حساب إيرادات/مصروفات'
                : 'تحذير: لا توجد حسابات إيرادات/مصروفات',
        ];

        if (!$hasRevenue) {
            $results['warnings']++;
        }
    };

    $checkFiscalYearEntries = function() use ($pdo, $tenantId, $fiscalStart, &$results) {
        $missingMonths = [];
        $fiscalStartDate = new DateTimeImmutable($fiscalStart);

        for ($m = 0; $m < 12; $m++) {
            $monthStart = $fiscalStartDate->modify("+{$m} months");
            $monthEndExclusive = $monthStart->modify('+1 month');

            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM journal_entries
                WHERE tenant_id = ?
                  AND DATE(entry_date) >= ?
                  AND DATE(entry_date) < ?
            ");
            $stmt->execute([$tenantId, $monthStart->format('Y-m-d'), $monthEndExclusive->format('Y-m-d')]);
            $count = (int) $stmt->fetchColumn();
            if ($count === 0) {
                $missingMonths[] = $monthStart->format('Y-m');
            }
        }

        $results['checks'][] = [
            'name' => 'فحص تغطية أشهر السنة',
            'severity' => empty($missingMonths) ? 'info' : 'warning',
            'passed' => empty($missingMonths),
            'details' => [
                'الأشهر المُغطاة' => 12 - count($missingMonths),
                'الأشهر الفارغة' => $missingMonths,
            ],
            'message' => empty($missingMonths)
                ? 'جميع أشهر السنة تحتوي قيود'
                : 'أشهر بدون قيود: ' . implode(', ', $missingMonths),
        ];

        if (!empty($missingMonths)) {
            $results['warnings']++;
        }
    };

    $checkFixedAssets = function() use ($pdo, $tenantId, $fiscalYear, &$results) {
        $bounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $fiscalYear);
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM accounts
            WHERE tenant_id = ? AND account_type = 'asset'
              AND (account_code LIKE '12%' OR account_code LIKE '13%'
                   OR account_name ILIKE '%أصل ثابت%' OR account_name ILIKE '%معدات%'
                   OR account_name ILIKE '%عقار%' OR account_name ILIKE '%سيارة%'
                   OR account_name ILIKE '%أثاث%' OR account_name ILIKE '%fixed asset%'
                   OR account_name ILIKE '%depreciation%' OR account_name ILIKE '%إهلاك%')
        ");
        $stmt->execute([$tenantId]);
        $fixedAssetCount = (int) $stmt->fetchColumn();

        $trackedAssetCount = 0;
        $hasDepreciationEntries = false;
        $missingClosingDepreciation = 0;
        $unpostedDepreciationEntries = 0;
        $closingMonth = substr((string) $bounds['end_date'], 0, 7);

        if (annual_closing_table_exists($pdo, 'fixed_assets')) {
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM fixed_assets
                WHERE tenant_id = ?
                  AND is_active = 1
                  AND purchase_date <= ?
            ");
            $stmt->execute([$tenantId, $bounds['end_date']]);
            $trackedAssetCount = (int) $stmt->fetchColumn();
        }

        if (annual_closing_table_exists($pdo, 'depreciation_entries')) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM depreciation_entries WHERE tenant_id = ?");
            $stmt->execute([$tenantId]);
            $hasDepreciationEntries = (int) $stmt->fetchColumn() > 0;

            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM depreciation_entries de
                INNER JOIN fixed_assets fa ON fa.id = de.asset_id
                WHERE de.tenant_id = ?
                  AND fa.tenant_id = de.tenant_id
                  AND COALESCE(de.is_posted, 0) <> 1
                  AND de.entry_month >= ?
                  AND de.entry_month <= ?
            ");
            $stmt->execute([$tenantId, substr((string) $bounds['start_date'], 0, 7), $closingMonth]);
            $unpostedDepreciationEntries = (int) $stmt->fetchColumn();
        }

        if (annual_closing_table_exists($pdo, 'fixed_assets') && annual_closing_table_exists($pdo, 'depreciation_entries')) {
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM fixed_assets fa
                WHERE fa.tenant_id = ?
                  AND fa.is_active = 1
                  AND COALESCE(fa.disposed, 0) = 0
                  AND fa.purchase_date <= ?
                  AND COALESCE(fa.net_book_value, 0) > COALESCE(fa.salvage_value, 0) + 0.01
                  AND NOT EXISTS (
                      SELECT 1
                      FROM depreciation_entries de
                      WHERE de.asset_id = fa.id
                        AND de.tenant_id = fa.tenant_id
                        AND de.entry_month = ?
                        AND COALESCE(de.is_posted, 0) = 1
                  )
            ");
            $stmt->execute([$tenantId, $bounds['end_date'], $closingMonth]);
            $missingClosingDepreciation = (int) $stmt->fetchColumn();
        }

        $hasFixedAssetIssue = ($fixedAssetCount > 0 && !$hasDepreciationEntries)
            || $missingClosingDepreciation > 0
            || $unpostedDepreciationEntries > 0;

        $results['checks'][] = [
            'name' => 'فحص الأصول الثابتة والإهلاكات',
            'severity' => $hasFixedAssetIssue ? 'warning' : 'info',
            'passed' => !$hasFixedAssetIssue,
            'details' => [
                'حسابات أصول ثابتة موجودة' => $fixedAssetCount,
                'أصول ثابتة مسجلة' => $trackedAssetCount,
                'قيود إهلاك موجودة' => $hasDepreciationEntries ? 'نعم' : 'لا',
                'أصول بلا إهلاك لشهر الإقفال' => $missingClosingDepreciation,
                'قيود إهلاك غير مرحلة' => $unpostedDepreciationEntries,
                'شهر الإقفال المتوقع' => $closingMonth,
            ],
            'message' => !$hasFixedAssetIssue
                ? ($fixedAssetCount > 0 ? 'الأصول الثابتة مرتبطة بقيود إهلاك جاهزة للإقفال' : 'لا توجد أصول ثابتة في النظام')
                : (
                    ($fixedAssetCount > 0 && !$hasDepreciationEntries)
                        ? 'يوجد أصول ثابتة أو حسابات أصول بدون قيود إهلاك مرحّلة.'
                        : (($missingClosingDepreciation > 0 || $unpostedDepreciationEntries > 0)
                            ? 'بعض الأصول تحتاج استكمال أو ترحيل الإهلاك قبل تنفيذ الإقفال السنوي.'
                            : 'يرجى مراجعة تكامل الأصول الثابتة قبل الإقفال.')
                ),
        ];

        if ($hasFixedAssetIssue) {
            $results['warnings']++;
        }
    };

    $checkSchemaSize = function() use ($pdo, $tenantId, &$results) {
        $schemaSize = 0;
        $tableCount = 0;
        try {
            $currentSchema = $pdo->query('SELECT current_schema()')->fetchColumn();
            if ($currentSchema) {
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as table_count,
                           COALESCE(SUM(pg_total_relation_size(quote_ident(table_schema) || '.' || quote_ident(table_name))), 0) as total_size
                    FROM information_schema.tables
                    WHERE table_schema = ? AND table_type = 'BASE TABLE'
                ");
                $stmt->execute([(string)$currentSchema]);
                $schemaInfo = $stmt->fetch(PDO::FETCH_ASSOC);
                $tableCount = (int)($schemaInfo['table_count'] ?? 0);
                $schemaSize = (int)($schemaInfo['total_size'] ?? 0);
            }
        } catch (Exception $e) {
            error_log('annual_closing: فشل فحص حجم السكيما: ' . $e->getMessage());
        }

        $sizeMB = round($schemaSize / (1024 * 1024), 2);
        $needsAttention = $schemaSize > 500 * 1024 * 1024;

        $results['checks'][] = [
            'name' => 'فحص حجم السكيما قبل الاستنساخ',
            'severity' => $needsAttention ? 'warning' : 'info',
            'passed' => !$needsAttention,
            'details' => [
                'عدد الجداول' => $tableCount,
                'حجم السكيما' => $sizeMB . ' MB',
            ],
            'message' => $needsAttention
                ? "حجم السكيما كبير ($sizeMB MB) - قد يزيد وقت استنساخ السنة الجديدة"
                : "حجم السكيما ($sizeMB MB) مناسب للاستنساخ",
        ];

        if ($needsAttention) {
            $results['warnings']++;
        }
    };

    $checkJournalBalance();
    $checkUnbalancedEntries();
    $checkPendingEntries();
    $checkCashBankReconciliation();
    $checkCustomerSupplierBalances();
    $checkAccountCompleteness();
    $checkFiscalYearEntries();
    $checkFixedAssets();
    $checkSchemaSize();

    return $results;
}

$baseUrl = '/car_detailing_system';
$page_title = 'الإقفال السنوي';
$success_message = '';
$error_message = '';

$action = $_GET['action'] ?? 'list';
$tenant_id = $_GET['tenant_id'] ?? null;
$fiscal_year = $_GET['fiscal_year'] ?? date('Y');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? $action;
    $tenant_id = $_POST['tenant_id'] ?? $tenant_id;
    $fiscal_year = $_POST['fiscal_year'] ?? $fiscal_year;
}

$tenant_id = $tenant_id ? (int)$tenant_id : null;
$fiscal_year = $fiscal_year ? (int)$fiscal_year : (int)date('Y');

$activeTab = $_GET['tab'] ?? 'dashboard';
$validTabs = ['dashboard', 'execute', 'review', 'history', 'analytics'];
if (!in_array($activeTab, $validTabs, true)) {
    $activeTab = 'dashboard';
}

if ($tenant_id && $fiscal_year) {
    fiscal_schema_activate_for_year($pdo, $tenant_id, $fiscal_year);
}

try {
    $tenants = annual_closing_get_tenants($pdo);
    $batches = annual_closing_get_all_batches($pdo);
    $period_locks = annual_closing_get_period_locks($pdo);

    $latest_batch = $tenant_id && $fiscal_year
        ? annual_closing_get_latest_batch($pdo, $tenant_id, $fiscal_year) : null;
    $is_locked = $tenant_id && $fiscal_year
        ? annual_closing_check_period_locked($pdo, $tenant_id, $fiscal_year) : false;
    $can_insert = $tenant_id && $fiscal_year
        ? annual_closing_can_insert_for_period($pdo, $tenant_id, $fiscal_year) : false;

    if ($action === 'pre_validate' && $tenant_id && $fiscal_year) {
    $preValidation = annual_closing_run_pre_close_validation($pdo, $tenant_id, $fiscal_year);
    $_SESSION['pre_validation_result'] = $preValidation;
    if ($preValidation['passed']) {
        $success_message = 'نجح فحص ما قبل الإقفال - لا توجد مشاكل حرجة.';
    } else {
        $error_message = 'فشل الفحص: ' . $preValidation['critical_issues'] . ' مشكلة حرجة و' . $preValidation['warnings'] . ' تحذير.';
    }
    $action = 'list';
}

if ($action === 'dry_run' && $tenant_id && $fiscal_year) {
        if (!annual_closing_can_insert_for_period($pdo, $tenant_id, $fiscal_year)) {
            $error_message = 'السنة المالية مقفلة ولا يمكن تنفيذ الإقفال.';
        } else {
            $bounds = annual_closing_get_fiscal_bounds($pdo, $tenant_id, $fiscal_year);
            $dryRunResult = [
                'status' => 'success',
                'message' => 'تم تنفيذ Dry Run بنجاح',
                'total_revenue' => 0,
                'total_expenses' => 0,
                'net_profit' => 0,
                'accounts_to_close' => [],
                'opening_balances' => [],
                'warnings' => [],
            ];

            $stmt = $pdo->prepare("
                SELECT SUM(total_debit) as total_debit, SUM(total_credit) as total_credit
                FROM journal_entries je
                WHERE je.tenant_id = ?
                  AND DATE(je.entry_date) >= ?
                  AND DATE(je.entry_date) < ?
            ");
            $stmt->execute([$tenant_id, $bounds['start_date'], $bounds['next_start_date']]);
            $journalTotals = $stmt->fetch(PDO::FETCH_ASSOC);

            $dryRunResult['total_debit'] = (float)($journalTotals['total_debit'] ?? 0);
            $dryRunResult['total_credit'] = (float)($journalTotals['total_credit'] ?? 0);
            $dryRunResult['is_balanced'] = abs($dryRunResult['total_debit'] - $dryRunResult['total_credit']) < 0.01;

            $plAccounts = annual_closing_get_pl_accounts_for_year($pdo, $tenant_id, $fiscal_year);
            $openingBalances = annual_closing_get_opening_balances($pdo, $tenant_id, $fiscal_year);

            $revenueAccounts = array_filter($plAccounts, fn($a) => $a['account_type'] === 'revenue');
            $expenseAccounts = array_filter($plAccounts, fn($a) => $a['account_type'] === 'expense');

            $dryRunResult['total_revenue'] = array_sum(array_map(static fn($a) => -(float)($a['balance'] ?? 0), $revenueAccounts));
            $dryRunResult['total_expenses'] = array_sum(array_map(static fn($a) => (float)($a['balance'] ?? 0), $expenseAccounts));
            $dryRunResult['net_profit'] = $dryRunResult['total_revenue'] - $dryRunResult['total_expenses'];
            $dryRunResult['accounts_to_close'] = array_values($plAccounts);
            $dryRunResult['opening_balances'] = array_values($openingBalances);

            if (!$dryRunResult['is_balanced']) {
                $dryRunResult['warnings'][] = 'اليومية غير متوازنة - يرجى المراجعة';
            }

            if (count($revenueAccounts) === 0 && count($expenseAccounts) === 0) {
                $dryRunResult['warnings'][] = 'لا توجد حسابات إيرادات/مصروفات تحتاج إقفالاً في هذه السنة';
            }

            $existingBatch = annual_closing_get_latest_batch($pdo, $tenant_id, $fiscal_year);
            $stmt = $pdo->prepare("
                INSERT INTO annual_closing_batches
                (tenant_id, fiscal_year, status, dry_run_result, executed_by, executed_at)
                VALUES (?, ?, 'dry_run', ?, ?, NOW())
                ON CONFLICT (tenant_id, fiscal_year)
                DO UPDATE SET
                    status = 'dry_run',
                    dry_run_result = EXCLUDED.dry_run_result,
                    executed_by = EXCLUDED.executed_by,
                    executed_at = EXCLUDED.executed_at,
                    updated_at = NOW()
                RETURNING id, batch_uuid
            ");
            $stmt->execute([
                $tenant_id,
                $fiscal_year,
                json_encode($dryRunResult),
                annual_closing_actor_id()
            ]);
            $batchRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $batchId = (int) ($batchRow['id'] ?? 0);
            $batchRef = annual_closing_batch_reference($batchRow['batch_uuid'] ?? null, $batchId);
            $stmt = $pdo->prepare("DELETE FROM annual_closing_steps WHERE batch_id = ?");
            $stmt->execute([$batchId]);

            $steps = [
                ['validate_period', 'التحقق من الفترة', 1],
                ['check_journal_balances', 'التحقق من توازن اليومية', 2],
                ['calculate_balances', 'احتساب الأرصدة', 3],
                ['generate_entries', 'توليد قيود الإقفال', 4],
            ];

            foreach ($steps as $step) {
                $stmt = $pdo->prepare("
                    INSERT INTO annual_closing_steps (batch_id, step_name, step_order, status, executed_at)
                    VALUES (?, ?, ?, 'success', NOW())
                ");
                $stmt->execute([$batchId, $step[0], $step[2]]);
            }

            $success_message = $existingBatch
                ? "تم تحديث نتيجة Dry Run بنجاح (المرجع: {$batchRef})"
                : "تم تنفيذ Dry Run بنجاح - المرجع: {$batchRef}";
        }
    }

    if ($action === 'execute' && $tenant_id && $fiscal_year) {
        if (!annual_closing_can_insert_for_period($pdo, $tenant_id, $fiscal_year)) {
            $error_message = 'السنة المالية مقفلة سابقاً.';
        } else {
            $preValidation = annual_closing_run_pre_close_validation($pdo, $tenant_id, $fiscal_year);
            if (!(bool) ($preValidation['passed'] ?? false)) {
                $_SESSION['pre_validation_result'] = $preValidation;
                $error_message = 'فشل فحص ما قبل الإقفال. لا يمكن التنفيذ قبل معالجة المشاكل الحرجة.';
                $action = 'list';
            } else {
            $batchId = null;
            $batchUuid = '';
            $temporaryLockSet = false;
            try {
                // قفل مؤقت أثناء التنفيذ لمنع أي إدخالات متزامنة على نفس السنة.
                $stmt = $pdo->prepare("
                    INSERT INTO period_locks
                    (tenant_id, period_type, period_value, fiscal_year, is_locked, locked_by, locked_at)
                    VALUES (?, 'annually', 1, ?, true, ?, NOW())
                    ON CONFLICT (tenant_id, period_type, period_value, fiscal_year)
                    DO UPDATE SET is_locked = true, locked_by = ?, locked_at = NOW()
                ");
                $stmt->execute([$tenant_id, $fiscal_year, annual_closing_actor_id(), annual_closing_actor_id()]);
                $temporaryLockSet = true;

                $pdo->beginTransaction();

                $existingBatch = annual_closing_get_latest_batch($pdo, $tenant_id, $fiscal_year);
                if ($existingBatch && in_array((string)($existingBatch['status'] ?? ''), ['executing', 'completed', 'approved'], true)) {
                    throw new RuntimeException('تم تنفيذ الإقفال سابقاً لهذه السنة.');
                }

                if ($existingBatch) {
                    $stmt = $pdo->prepare("
                        UPDATE annual_closing_batches
                        SET status = 'executing',
                            executed_by = ?,
                            executed_at = NOW(),
                            final_result = NULL,
                            updated_at = NOW()
                        WHERE id = ?
                        RETURNING id, batch_uuid
                    ");
                    $stmt->execute([annual_closing_actor_id(), $existingBatch['id']]);
                    $batchRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
                    $batchId = (int) ($batchRow['id'] ?? 0);
                    $batchUuid = (string) ($batchRow['batch_uuid'] ?? '');
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO annual_closing_batches
                        (tenant_id, fiscal_year, status, executed_by, executed_at)
                        VALUES (?, ?, 'executing', ?, NOW())
                        RETURNING id, batch_uuid
                    ");
                    $stmt->execute([$tenant_id, $fiscal_year, annual_closing_actor_id()]);
                    $batchRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
                    $batchId = (int) ($batchRow['id'] ?? 0);
                    $batchUuid = (string) ($batchRow['batch_uuid'] ?? '');
                }
                $batchRef = annual_closing_batch_reference($batchUuid, $batchId);
                $stmt = $pdo->prepare("DELETE FROM annual_closing_steps WHERE batch_id = ?");
                $stmt->execute([$batchId]);
                $stmt = $pdo->prepare("DELETE FROM annual_closing_entries WHERE batch_id = ?");
                $stmt->execute([$batchId]);

                $plAccounts = annual_closing_get_pl_accounts_for_year($pdo, $tenant_id, $fiscal_year);

                $totalRevenue = 0.0;
                $totalExpenses = 0.0;
                foreach ($plAccounts as $acc) {
                    $balance = (float)$acc['balance']; // balance = debit - credit
                    if ($acc['account_type'] === 'revenue') {
                        $totalRevenue += -$balance;
                    } else {
                        $totalExpenses += $balance;
                    }
                }
                $netProfit = $totalRevenue - $totalExpenses;

                $retainedEarningsAccountId = null;
                $stmt = $pdo->prepare("SELECT id FROM accounts WHERE tenant_id = ? AND account_code = '3000' LIMIT 1");
                $stmt->execute([$tenant_id]);
                $retainedEarningsAccountId = $stmt->fetchColumn();

                if (!$retainedEarningsAccountId) {
                    $stmt = $pdo->prepare("
                        INSERT INTO accounts (tenant_id, account_code, account_name, account_type, is_system)
                        VALUES (?, '3000', 'الأرباح المبقاة', 'equity', 1) RETURNING id
                    ");
                    $stmt->execute([$tenant_id]);
                    $retainedEarningsAccountId = $stmt->fetchColumn();
                }

                $stmt = $pdo->prepare("
                    INSERT INTO journal_entries
                    (tenant_id, entry_date, description, total_debit, total_credit, created_by)
                    VALUES (?, NOW(), ?, ?, ?, ?)
                    RETURNING id
                ");
                $description = "إقفال سنوي للسنة {$fiscal_year} - صافي الربح: " . format_amount($netProfit);
                $totalDebit = 0;
                $totalCredit = 0;
                $stmt->execute([$tenant_id, $description, $totalDebit, $totalCredit, annual_closing_created_by_user_id()]);
                $entryId = $stmt->fetchColumn();

                $entryDebit = 0.0;
                $entryCredit = 0.0;
                foreach ($plAccounts as $acc) {
                    $balance = (float)$acc['balance'];
                    $accountId = $acc['id'];
                    $accountType = $acc['account_type'];

                    $lineDebit = 0.0;
                    $lineCredit = 0.0;
                    if ($accountType === 'revenue') {
                        // الإيرادات طبيعتها دائن؛ في الرصيد الطبيعي يكون balance سالباً.
                        if ($balance < 0) {
                            $lineDebit = abs($balance);
                        } elseif ($balance > 0) {
                            $lineCredit = $balance;
                        }
                    } else {
                        // المصروفات طبيعتها مدين؛ في الرصيد الطبيعي يكون balance موجباً.
                        if ($balance > 0) {
                            $lineCredit = $balance;
                        } elseif ($balance < 0) {
                            $lineDebit = abs($balance);
                        }
                    }

                    if ($lineDebit > 0 || $lineCredit > 0) {
                        $stmt = $pdo->prepare("
                            INSERT INTO journal_entry_lines
                            (tenant_id, journal_entry_id, account_id, line_description, debit, credit)
                            VALUES (?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$tenant_id, $entryId, $accountId, $accountType === 'revenue' ? "إقفال إيرادات" : "إقفال مصروفات", $lineDebit, $lineCredit]);
                        $entryDebit += $lineDebit;
                        $entryCredit += $lineCredit;
                    }
                }

                $profitBeforeRetained = $entryDebit - $entryCredit;
                if (abs($profitBeforeRetained) > 0.00001) {
                    if ($profitBeforeRetained > 0) {
                        $stmt = $pdo->prepare("
                            INSERT INTO journal_entry_lines
                            (tenant_id, journal_entry_id, account_id, line_description, debit, credit)
                            VALUES (?, ?, ?, 'ترحيل صافي الربح', 0, ?)
                        ");
                        $stmt->execute([$tenant_id, $entryId, $retainedEarningsAccountId, $profitBeforeRetained]);
                    } else {
                        $stmt = $pdo->prepare("
                            INSERT INTO journal_entry_lines
                            (tenant_id, journal_entry_id, account_id, line_description, debit, credit)
                            VALUES (?, ?, ?, 'ترحيل صافي الخسارة', ?, 0)
                        ");
                        $stmt->execute([$tenant_id, $entryId, $retainedEarningsAccountId, abs($profitBeforeRetained)]);
                    }
                }
                $netProfit = $profitBeforeRetained;

                $stmt = $pdo->prepare("
                    UPDATE journal_entries
                    SET total_debit = COALESCE((SELECT SUM(debit) FROM journal_entry_lines WHERE journal_entry_id = ?), 0),
                        total_credit = COALESCE((SELECT SUM(credit) FROM journal_entry_lines WHERE journal_entry_id = ?), 0)
                    WHERE id = ?
                ");
                $stmt->execute([$entryId, $entryId, $entryId]);

                $openingEntryResult = annual_closing_create_opening_entry($pdo, $tenant_id, $fiscal_year, (int) $batchId);
                $schemaProvisionResult = fiscal_schema_provision_next_year(
                    $pdo,
                    (int) $tenant_id,
                    (int) $fiscal_year,
                    (int) ($openingEntryResult['entry_id'] ?? 0),
                    (int) $batchId
                );
                $nextYearPeriods = annual_closing_ensure_accounting_periods_for_year($pdo, $tenant_id, $fiscal_year + 1);
                $analyticalOpening = annual_closing_generate_analytical_opening($pdo, $tenant_id, $fiscal_year);
                $costCenterClosingResult = annual_closing_close_cost_centers($pdo, $tenant_id, $fiscal_year, (int) $batchId);
                $branchClosingResult = annual_closing_close_branches($pdo, $tenant_id, $fiscal_year, (int) $batchId);
                $trialBalanceBeforeClosing = annual_closing_generate_trial_balance($pdo, $tenant_id, $fiscal_year);
                $postClosingTrialBalance = annual_closing_generate_post_closing_trial_balance($pdo, $tenant_id, $fiscal_year);
                $periodLockSummary = annual_closing_lock_periods_by_policy($pdo, $tenant_id, $fiscal_year, annual_closing_actor_id());
                $executionNotification = annual_closing_create_platform_notification(
                    $pdo,
                    $tenant_id,
                    'annual_closing_completed',
                    'إتمام الإقفال السنوي',
                    "تم إقفال السنة {$fiscal_year} للمؤسسة {$tenant_id} بنجاح. المرجع {$batchRef}"
                );
                $unifiedReportsSnapshot = annual_closing_generate_unified_financial_reports($pdo, $tenant_id, $fiscal_year);
                $reconciliationSnapshot = annual_closing_reconcile_reports_with_gl(
                    $pdo,
                    $tenant_id,
                    $fiscal_year,
                    $unifiedReportsSnapshot,
                    ['final_result' => json_encode(['net_profit' => $netProfit], JSON_UNESCAPED_UNICODE)]
                );

                $steps = [
                    ['validate_period', 'التحقق من الفترة', 1],
                    ['close_revenue_accounts', 'إقفال حسابات الإيرادات', 2],
                    ['close_expense_accounts', 'إقفال حسابات المصروفات', 3],
                    ['transfer_net_profit', 'ترحيل صافي الربح', 4],
                    ['close_cost_centers', 'إقفال مراكز التكلفة', 5],
                    ['close_branches', 'إقفال الفروع', 6],
                    ['carry_opening_balances', 'ترحيل الأرصدة الافتتاحية', 7],
                    ['carry_analytical_openings', 'ترحيل الأرصدة الافتتاحية التحليلية', 8],
                    ['generate_trial_balance', 'إنشاء ميزانية المراجعة', 9],
                    ['generate_post_closing_trial_balance', 'إنشاء ميزانية المراجعة بعد الإقفال', 10],
                    ['lock_quarterly_periods', 'إقفال الفترات الربعية', 11],
                    ['lock_monthly_periods', 'إقفال الفترات الشهرية', 12],
                    ['lock_period', 'قفل الفترة السنوية', 13],
                ];

                foreach ($steps as $step) {
                    $stmt = $pdo->prepare("
                        INSERT INTO annual_closing_steps (batch_id, step_name, step_order, status, executed_at)
                        VALUES (?, ?, ?, 'success', NOW())
                    ");
                    $stmt->execute([$batchId, $step[0], $step[2]]);
                }

                $stmt = $pdo->prepare("
                    INSERT INTO annual_closing_entries
                    (batch_id, journal_entry_id, account_id, account_code, debit_amount, credit_amount, description)
                    SELECT ?, ?, jel.account_id, a.account_code, jel.debit, jel.credit, jel.line_description
                    FROM journal_entry_lines jel
                    INNER JOIN accounts a ON a.id = jel.account_id
                    WHERE jel.tenant_id = ? AND jel.journal_entry_id = ?
                ");
                $stmt->execute([$batchId, $entryId, $tenant_id, $entryId]);

                $stmt = $pdo->prepare("
                    UPDATE annual_closing_batches
                    SET status = 'completed', final_result = ?
                    WHERE id = ?
                ");
$stmt->execute([json_encode([
                    'entry_id' => $entryId,
                    'batch_id' => $batchId,
                    'batch_reference' => $batchRef,
                    'total_revenue' => $totalRevenue,
                    'total_expenses' => $totalExpenses,
                    'net_profit' => $netProfit,
                    'retained_earnings_account' => $retainedEarningsAccountId,
                    'opening_entry_id' => $openingEntryResult['entry_id'] ?? null,
                    'opening_line_count' => $openingEntryResult['line_count'] ?? 0,
                    'opening_fiscal_year' => $openingEntryResult['fiscal_year'] ?? ($fiscal_year + 1),
                    'opening_total_debit' => $openingEntryResult['total_debit'] ?? 0,
                    'opening_total_credit' => $openingEntryResult['total_credit'] ?? 0,
                    'schema_provision' => $schemaProvisionResult,
                    'next_year_periods' => $nextYearPeriods,
                    'cost_center_closing' => $costCenterClosingResult,
                    'branch_closing' => $branchClosingResult,
                    'trial_balance_before_closing' => $trialBalanceBeforeClosing,
                    'post_closing_trial_balance' => $postClosingTrialBalance,
                    'analytical_opening' => $analyticalOpening,
                    'period_lock_summary' => $periodLockSummary,
                    'unified_reports' => $unifiedReportsSnapshot,
                    'reconciliation' => $reconciliationSnapshot,
                    'completion_notification_id' => $executionNotification['id'] ?? null,
                    'completion_notification_sent_at' => $executionNotification['sent_at'] ?? null
                ]), $batchId]);

$pdo->commit();
                $success_message = "تم إقفال السنة المالية {$fiscal_year} بنجاح (المرجع: {$batchRef}) - صافي الربح: " . format_amount($netProfit);

                annual_closing_generate_sample_review($pdo, (int) $batchId, $tenant_id, $fiscal_year);
                annual_closing_create_post_close_tasks($pdo, (int) $batchId);

                $auditUserId = annual_closing_created_by_user_id();
                if ($auditUserId !== null) {
                    log_activity(
                        $pdo,
                        'annual_closing_execute',
                        "تنفيذ الإقفال السنوي للسنة {$fiscal_year}",
                        [
                            'user_id' => $auditUserId,
                            'tenant_id' => $tenant_id,
                            'batch_id' => $batchId,
                            'fiscal_year' => $fiscal_year,
                            'net_profit' => $netProfit,
                            'batch_reference' => $batchRef,
                            'actor_id' => annual_closing_actor_id(),
                        ]
                    );
                }
                if (function_exists('log_super_admin_activity') && isset($_SESSION['super_admin_id'])) {
                    log_super_admin_activity(
                        (int) $_SESSION['super_admin_id'],
                        'annual_closing_execute',
                        'annual_closing_batch',
                        (int) $batchId,
                        (string) $fiscal_year,
                        "تنفيذ الإقفال السنوي للمؤسسة {$tenant_id} للسنة {$fiscal_year} - المرجع {$batchRef}"
                    );
                }

                // حفظ تقرير PDF + ملخص السنة المالية
                try {
                    $reportDir = __DIR__ . '/../../../reports/annual_closing';
                    if (!is_dir($reportDir)) {
                        @mkdir($reportDir, 0755, true);
                    }
                    $pdfFilename = "closing_{$tenant_id}_{$fiscal_year}.pdf";
                    $pdfPath = $reportDir . '/' . $pdfFilename;

                    $reportData = generate_annual_closing_report($pdo, $tenant_id, $fiscal_year);
                    $tenantName = annual_closing_get_tenant_name($pdo, $tenant_id);
                    $pdfHtml = render_annual_closing_pdf($reportData, $tenantName, $fiscal_year);

                    if (!empty($pdfHtml)) {
                        require_once __DIR__ . '/../../../vendor/autoload.php';
                        $dompdf = new \Dompdf\Dompdf();
                        $dompdf->loadHtml($pdfHtml, 'UTF-8');
                        $dompdf->setPaper('A4', 'portrait');
                        $dompdf->render();
                        file_put_contents($pdfPath, $dompdf->output());
                    }

                    $incomeReport = $unifiedReportsSnapshot['income_statement'] ?? [];
                    $balanceReport = $unifiedReportsSnapshot['balance_sheet'] ?? [];
                    $cashReport = $unifiedReportsSnapshot['cash_flow'] ?? [];
                    $trialBalanceRows = $trialBalanceBeforeClosing['rows'] ?? [];
                    $journalTotals = $pdo->prepare("
                        SELECT SUM(total_debit) as td, SUM(total_credit) as tc, COUNT(*) as cnt
                        FROM journal_entries
                        WHERE tenant_id = ? AND DATE(entry_date) >= ? AND DATE(entry_date) < ?
                    ");
                    $bounds = annual_closing_get_fiscal_bounds($pdo, $tenant_id, $fiscal_year);
                    $journalTotals->execute([$tenant_id, $bounds['start_date'], $bounds['next_start_date']]);
                    $jt = $journalTotals->fetch(PDO::FETCH_ASSOC);

                    $stmt = $pdo->prepare("
                        INSERT INTO fiscal_year_summary
                        (tenant_id, fiscal_year, batch_id, status,
                         total_revenue, total_expenses, net_profit,
                         total_assets, total_liabilities, total_equity,
                         opening_total_debit, opening_total_credit,
                         journal_total_debit, journal_total_credit,
                         revenue_accounts_count, expense_accounts_count,
                         balance_sheet_accounts_count, journal_entries_count,
                         cash_balance, customers_receivable, suppliers_payable,
                         schema_name, pdf_report_path, closed_by)
                        VALUES (?, ?, ?, 'completed',
                                ?, ?, ?,
                                ?, ?, ?,
                                ?, ?,
                                ?, ?,
                                ?, ?,
                                ?, ?,
                                ?, ?, ?,
                                ?, ?, ?)
                        ON CONFLICT (tenant_id, fiscal_year)
                        DO UPDATE SET
                            status = 'completed',
                            total_revenue = EXCLUDED.total_revenue,
                            total_expenses = EXCLUDED.total_expenses,
                            net_profit = EXCLUDED.net_profit,
                            total_assets = EXCLUDED.total_assets,
                            total_liabilities = EXCLUDED.total_liabilities,
                            total_equity = EXCLUDED.total_equity,
                            opening_total_debit = EXCLUDED.opening_total_debit,
                            opening_total_credit = EXCLUDED.opening_total_credit,
                            journal_total_debit = EXCLUDED.journal_total_debit,
                            journal_total_credit = EXCLUDED.journal_total_credit,
                            cash_balance = EXCLUDED.cash_balance,
                            customers_receivable = EXCLUDED.customers_receivable,
                            suppliers_payable = EXCLUDED.suppliers_payable,
                            pdf_report_path = EXCLUDED.pdf_report_path,
                            closed_by = EXCLUDED.closed_by,
                            updated_at = NOW()
                    ");
                    $schemaName = $schemaProvisionResult['target_schema'] ?? null;
                    $cashBalance = (float)($cashReport['closing_cash'] ?? 0);
                    $customersReceivable = 0;
                    $suppliersPayable = 0;
                    if (!empty($reconciliationSnapshot['aging'])) {
                        $customersReceivable = (float)($reconciliationSnapshot['aging']['customers'] ?? 0);
                        $suppliersPayable = (float)($reconciliationSnapshot['aging']['suppliers'] ?? 0);
                    }
                    $revenueCount = count(array_filter($plAccounts, fn($a) => $a['account_type'] === 'revenue'));
                    $expenseCount = count(array_filter($plAccounts, fn($a) => $a['account_type'] === 'expense'));
                    $balanceCount = count(array_filter($trialBalanceRows, fn($a) => in_array($a['account_type'] ?? '', ['asset', 'liability', 'equity'])));

                    $stmt->execute([
                        $tenant_id, $fiscal_year, $batchId,
                        $totalRevenue, $totalExpenses, $netProfit,
                        (float)($balanceReport['assets'] ?? 0), (float)($balanceReport['liabilities'] ?? 0), (float)($balanceReport['equity'] ?? 0),
                        (float)($openingEntryResult['total_debit'] ?? 0), (float)($openingEntryResult['total_credit'] ?? 0),
                        (float)($jt['td'] ?? 0), (float)($jt['tc'] ?? 0),
                        $revenueCount, $expenseCount,
                        $balanceCount, (int)($jt['cnt'] ?? 0),
                        $cashBalance, $customersReceivable, $suppliersPayable,
                        $schemaName, 'reports/annual_closing/' . $pdfFilename,
                        annual_closing_actor_id()
                    ]);
                } catch (Exception $pdfErr) {
                    // فشل حفظ التقرير لا يمنع نجاح الإقفال
                    $success_message .= ' (تحذير: فشل حفظ تقرير PDF: ' . $pdfErr->getMessage() . ')';
                }
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if ($temporaryLockSet) {
                    $unlockStmt = $pdo->prepare("
                        UPDATE period_locks
                        SET is_locked = false,
                            unlock_requested_by = ?,
                            unlock_requested_at = NOW(),
                            unlock_approved_by = ?,
                            unlock_approved_at = NOW(),
                            unlock_reason = ?
                        WHERE tenant_id = ? AND fiscal_year = ? AND period_type IN ('yearly', 'annually')
                    ");
                    $unlockStmt->execute([
                        annual_closing_actor_id(),
                        annual_closing_actor_id(),
                        'فك قفل تلقائي بسبب فشل تنفيذ الإقفال',
                        $tenant_id,
                        $fiscal_year
                    ]);
                }

                $error_message = 'فشل تنفيذ الإقفال: ' . $e->getMessage();
                if ($batchId) {
                    $stmt = $pdo->prepare("
                        UPDATE annual_closing_batches
                        SET status = 'failed', updated_at = NOW()
                        WHERE id = ?
                    ");
                    $stmt->execute([$batchId]);

                    $failedStepStmt = $pdo->prepare("
                        INSERT INTO annual_closing_steps (batch_id, step_name, step_order, status, error_message, executed_at)
                        VALUES (?, 'execute_failed', 999, 'failed', ?, NOW())
                    ");
                    $failedStepStmt->execute([$batchId, $e->getMessage()]);
                }

                annual_closing_create_platform_notification(
                    $pdo,
                    $tenant_id,
                    'annual_closing_failed',
                    'فشل الإقفال السنوي',
                    "فشل تنفيذ إقفال السنة {$fiscal_year} للمؤسسة {$tenant_id}. السبب: " . $e->getMessage()
                );
            }
        }
    }

    }

    if ($action === 'rollback' && $tenant_id && $fiscal_year) {
        $rollbackReason = trim((string) ($_POST['reason'] ?? ''));
        if ($rollbackReason === '') {
            $error_message = 'سبب التراجع مطلوب.';
        } else {
            $rollbackWindowHours = 48;
            $batch = annual_closing_get_latest_batch($pdo, $tenant_id, $fiscal_year);

            if (!$batch) {
                $error_message = 'لا توجد عملية إقفال لهذه السنة يمكن التراجع عنها.';
            } else {
                if ((string) ($batch['status'] ?? '') === 'approved') {
                    $error_message = 'لا يمكن التراجع بعد الاعتماد النهائي.';
                    $action = 'list';
                } elseif ((string) ($batch['status'] ?? '') !== 'completed') {
                    $error_message = 'لا توجد عملية إقفال مكتملة يمكن التراجع عنها.';
                } else {
                $executedAtTs = isset($batch['executed_at']) ? strtotime((string) $batch['executed_at']) : false;
                if (!$executedAtTs || (time() - $executedAtTs) > ($rollbackWindowHours * 3600)) {
                    $error_message = "انتهت نافذة التراجع. الحد الأقصى {$rollbackWindowHours} ساعة من وقت الإقفال.";
                } else {
                    $pdo->beginTransaction();
                    try {
                        $finalResult = json_decode((string) ($batch['final_result'] ?? '{}'), true);
                        $originalEntryId = (int) ($finalResult['entry_id'] ?? 0);

                        if ($originalEntryId <= 0) {
                            $stmt = $pdo->prepare("
                                SELECT journal_entry_id
                                FROM annual_closing_entries
                                WHERE batch_id = ?
                                ORDER BY id DESC
                                LIMIT 1
                            ");
                            $stmt->execute([(int) $batch['id']]);
                            $originalEntryId = (int) $stmt->fetchColumn();
                        }

                        if ($originalEntryId <= 0) {
                            throw new RuntimeException('تعذر تحديد قيد الإقفال الأصلي للتراجع.');
                        }

                        $rollbackEntryId = annual_closing_reverse_entry(
                            $pdo,
                            $tenant_id,
                            $originalEntryId,
                            "تراجع عن قيد الإقفال للسنة {$fiscal_year}",
                            $rollbackReason
                        );

                        $rollbackOpeningEntryId = null;
                        $openingEntryId = (int) ($finalResult['opening_entry_id'] ?? 0);
                        if ($openingEntryId > 0) {
                            $rollbackOpeningEntryId = annual_closing_reverse_entry(
                                $pdo,
                                $tenant_id,
                                $openingEntryId,
                                "تراجع عن قيد الأرصدة الافتتاحية للسنة " . ($fiscal_year + 1),
                                $rollbackReason
                            );
                            // حذف القيد الافتتاحي من سكيما السنة التالية إن وجد
                            $nextFiscalYear = $fiscal_year + 1;
                            $stmt = $pdo->prepare("
                                SELECT schema_name FROM public.tenant_fiscal_schemas
                                WHERE tenant_id = ? AND fiscal_year = ?
                                LIMIT 1
                            ");
                            $stmt->execute([$tenant_id, $nextFiscalYear]);
                            $nextSchema = (string) $stmt->fetchColumn();
                            if ($nextSchema !== '' && preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $nextSchema)) {
                                $quotedNextSchema = fiscal_schema_quote_ident($nextSchema);
                                $pdo->exec("
                                    DELETE FROM {$quotedNextSchema}.journal_entry_lines
                                    WHERE tenant_id = {$tenant_id} AND journal_entry_id = {$openingEntryId}
                                ");
                                $pdo->exec("
                                    DELETE FROM {$quotedNextSchema}.journal_entries
                                    WHERE tenant_id = {$tenant_id} AND id = {$openingEntryId}
                                ");
                                $pdo->prepare("
                                    UPDATE public.tenant_fiscal_schemas
                                    SET status = 'archived', is_active = false
                                    WHERE tenant_id = ? AND fiscal_year = ?
                                ")->execute([$tenant_id, $nextFiscalYear]);
                            }
                        }


                        $stmt = $pdo->prepare("
                            UPDATE annual_closing_entries
                            SET is_reversed = true, reversed_at = NOW()
                            WHERE batch_id = ?
                        ");
                        $stmt->execute([(int) $batch['id']]);

                        $stmt = $pdo->prepare("
                            INSERT INTO annual_closing_steps (batch_id, step_name, step_order, status, executed_at, details)
                            VALUES (?, 'rollback_closing', 99, 'success', NOW(), ?::jsonb)
                        ");
                        $stmt->execute([(int) $batch['id'], json_encode([
                            'rollback_entry_id' => $rollbackEntryId,
                            'rollback_opening_entry_id' => $rollbackOpeningEntryId,
                            'reason' => $rollbackReason
                        ])]);

                        $updatedFinalResult = is_array($finalResult) ? $finalResult : [];
                        $updatedFinalResult['rollback_entry_id'] = $rollbackEntryId;
                        $updatedFinalResult['rollback_opening_entry_id'] = $rollbackOpeningEntryId;
                        $updatedFinalResult['rollback_reason'] = $rollbackReason;
                        $updatedFinalResult['rolled_back_at'] = date('c');

                        $rollbackNotification = annual_closing_create_platform_notification(
                            $pdo,
                            $tenant_id,
                            'annual_closing_rolled_back',
                            'تراجع عن الإقفال السنوي',
                            "تم التراجع عن إقفال السنة {$fiscal_year} للمؤسسة {$tenant_id}. المرجع " . annual_closing_batch_reference((string) ($batch['batch_uuid'] ?? ''), (int) ($batch['id'] ?? 0))
                        );
                        $updatedFinalResult['rollback_notification_id'] = $rollbackNotification['id'] ?? null;
                        $updatedFinalResult['rollback_notification_sent_at'] = $rollbackNotification['sent_at'] ?? null;

                        $stmt = $pdo->prepare("
                            UPDATE annual_closing_batches
                            SET status = 'rolled_back',
                                rollback_reason = ?,
                                rollback_requested_by = ?,
                                rollback_approved_by = ?,
                                final_result = ?::jsonb,
                                updated_at = NOW()
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $rollbackReason,
                            annual_closing_actor_id(),
                            annual_closing_actor_id(),
                            json_encode($updatedFinalResult, JSON_UNESCAPED_UNICODE),
                            (int) $batch['id']
                        ]);

                        $stmt = $pdo->prepare("
                            UPDATE period_locks
                            SET is_locked = false,
                                unlock_requested_by = ?,
                                unlock_requested_at = NOW(),
                                unlock_approved_by = ?,
                                unlock_approved_at = NOW(),
                                unlock_reason = ?
                            WHERE tenant_id = ? AND fiscal_year = ? AND period_type IN ('yearly', 'annually', 'quarterly', 'semi_annually', 'monthly')
                        ");
                        $stmt->execute([
                            annual_closing_actor_id(),
                            annual_closing_actor_id(),
                            $rollbackReason,
                            $tenant_id,
                            $fiscal_year
                        ]);

$pdo->commit();
                        $success_message = "تم التراجع عن الإقفال للسنة {$fiscal_year} بنجاح.";
                        if ($rollbackOpeningEntryId) {
                            $success_message .= " وتم عكس قيد الأرصدة الافتتاحية المرتبط.";
                        }

                        if ($batch['status'] === 'completed') {
                            $stmt = $pdo->prepare("DELETE FROM post_closing_tasks WHERE batch_id = ?");
                            $stmt->execute([(int) $batch['id']]);
                            $stmt = $pdo->prepare("DELETE FROM annual_closing_sample_reviews WHERE batch_id = ?");
                            $stmt->execute([(int) $batch['id']]);
                        }

                        $auditUserId = annual_closing_created_by_user_id();
                        if ($auditUserId !== null) {
                            log_activity(
                                $pdo,
                                'annual_closing_rollback',
                                "تراجع عن الإقفال السنوي للسنة {$fiscal_year}",
                                [
                                    'user_id' => $auditUserId,
                                    'tenant_id' => $tenant_id,
                                    'batch_id' => (int) $batch['id'],
                                    'fiscal_year' => $fiscal_year,
                                    'reason' => $rollbackReason,
                                    'actor_id' => annual_closing_actor_id(),
                                ]
                            );
                        }
                        if (function_exists('log_super_admin_activity') && isset($_SESSION['super_admin_id'])) {
                            log_super_admin_activity(
                                (int) $_SESSION['super_admin_id'],
                                'annual_closing_rollback',
                                'annual_closing_batch',
                                (int) $batch['id'],
                                (string) $fiscal_year,
                                "تراجع عن الإقفال السنوي للمؤسسة {$tenant_id} للسنة {$fiscal_year}"
                            );
                        }
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $error_message = 'فشل التراجع عن الإقفال: ' . $e->getMessage();
                    }
                }
            }
            }
        }
    }

    if ($action === 'unlock' && $tenant_id && $fiscal_year) {
        $unlockReason = trim((string) ($_POST['reason'] ?? ''));
        if ($unlockReason === '') {
            $error_message = 'سبب فتح الفترة مطلوب.';
        } else {
            $stmt = $pdo->prepare("
                SELECT id FROM period_locks
                WHERE tenant_id = ? AND fiscal_year = ? AND period_type IN ('yearly', 'annually')
                LIMIT 1
            ");
            $stmt->execute([$tenant_id, $fiscal_year]);
            $periodLockId = (int) $stmt->fetchColumn();

            if ($periodLockId <= 0) {
                $error_message = 'لا توجد فترة مقفلة لهذه السنة لطلب فتحها.';
            } else {
                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare("
                        UPDATE period_locks
                        SET is_locked = false,
                            unlock_requested_by = ?,
                            unlock_requested_at = NOW(),
                            unlock_approved_by = ?,
                            unlock_approved_at = NOW(),
                            unlock_reason = ?
                        WHERE tenant_id = ? AND fiscal_year = ? AND period_type IN ('yearly', 'annually', 'quarterly', 'semi_annually', 'monthly')
                    ");
                    $stmt->execute([annual_closing_actor_id(), annual_closing_actor_id(), $unlockReason, $tenant_id, $fiscal_year]);

                    $stmt = $pdo->prepare("
                        INSERT INTO period_unlock_requests
                        (tenant_id, period_lock_id, requested_by, reason, status, approved_by, approved_at, approval_notes)
                        VALUES (?, ?, ?, ?, 'approved', ?, NOW(), ?)
                    ");
                    $stmt->execute([$tenant_id, $periodLockId, annual_closing_actor_id(), $unlockReason, annual_closing_actor_id(), 'اعتماد مباشر من السوبر أدمن']);

                    $pdo->commit();
                    $success_message = 'تم فتح الفترات المقفلة وتسجيل الطلب كمُعتمد.';
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error_message = 'فشل فتح الفترة: ' . $e->getMessage();
                }
            }
        }
    }

    if ($action === 'generate_samples' && $tenant_id && $fiscal_year) {
        $batch = annual_closing_get_latest_batch($pdo, $tenant_id, $fiscal_year);
        if ($batch && ($batch['status'] ?? '') === 'completed') {
            $result = annual_closing_generate_sample_review($pdo, (int) $batch['id'], $tenant_id, $fiscal_year);
            $success_message = "تم توليد {$result['generated']} عينة للمراجعة من أصل {$result['total_sampled']} (المطلوب: {$result['required_count']})";
        } else {
            $error_message = 'لا توجد عملية إقفال مكتملة لهذه السنة';
        }
        $action = 'list';
    }

    if ($action === 'review_sample' && isset($_POST['review_id']) && isset($_POST['is_passed'])) {
        $reviewId = (int) $_POST['review_id'];
        $isPassed = (bool) ($_POST['is_passed'] === '1' || $_POST['is_passed'] === 'true');
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $userId = annual_closing_actor_id();
        annual_closing_update_sample_review($pdo, $reviewId, $isPassed, $notes, $userId);
        $success_message = 'تم تحديث نتيجة المراجعة بنجاح';
        $action = 'list';
    }

    if ($action === 'complete_task' && isset($_POST['task_id'])) {
        $taskId = (int) $_POST['task_id'];
        $notes = trim((string) ($_POST['task_notes'] ?? ''));
        $userId = annual_closing_actor_id();
        annual_closing_complete_post_task($pdo, $taskId, $notes, $userId);
        $success_message = 'تم إتمام المهمة بنجاح';
        $action = 'list';
    }

    if ($action === 'approve' && $tenant_id && $fiscal_year) {
        $approvalNotes = trim((string) ($_POST['approval_notes'] ?? ''));
        $superAdminId = (int) ($_SESSION['super_admin_id'] ?? 0);
        if ($superAdminId <= 0) {
            $error_message = 'جلسة السوبر أدمن غير صالحة.';
        } else {
            $batch = annual_closing_get_latest_batch($pdo, $tenant_id, $fiscal_year);
            if (!$batch || !in_array((string) ($batch['status'] ?? ''), ['completed', 'approved'], true)) {
                $error_message = 'لا توجد عملية إقفال مكتملة.';
            } else {
                $batchDetails = annual_closing_get_batch_with_reviews($pdo, $tenant_id, $fiscal_year);
                if (!annual_closing_can_super_admin_approve($batchDetails)) {
                    $error_message = 'لا يمكن الاعتماد: أكمل مراجعة العينات والمهام أولاً.';
                } else {
                    $ipAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
                    $approval = annual_closing_save_approval($pdo, (int) $batch['id'], $superAdminId, $approvalNotes, $ipAddress);
                    if ($approval) {
                        $updateApprovalStmt = $pdo->prepare("
                            UPDATE annual_closing_batches
                            SET status = 'approved',
                                approved_at = NOW(),
                                approved_by = ?,
                                updated_at = NOW()
                            WHERE id = ?
                        ");
                        $updateApprovalStmt->execute([$superAdminId, (int) $batch['id']]);

                        $success_message = 'تم الاعتماد النهائي بنجاح. رقم التوقيع: ' . ($approval['signature_hash'] ?? '');
                        if (function_exists('log_super_admin_activity')) {
                            log_super_admin_activity(
                                $superAdminId,
                                'annual_closing_approve',
                                'annual_closing_batch',
                                (int) $batch['id'],
                                (string) $fiscal_year,
                                "اعتماد الإقفال السنوي للسنة {$fiscal_year} - التوقيع: {$approval['signature_hash']}"
                            );
                        }
                    } else {
                        $error_message = 'فشل تسجيل الاعتماد.';
                    }
                }
            }
        }
    }

    $batchDetails = null;
    $showBatchDetails = ($action === 'batch_details' && $tenant_id && $fiscal_year)
        || ($activeTab === 'review' && $tenant_id && $fiscal_year);
    if ($showBatchDetails) {
        $batchDetails = annual_closing_get_batch_with_reviews($pdo, $tenant_id, $fiscal_year);
    }

    if ($action === 'report' && $tenant_id && $fiscal_year) {
        $reportData = generate_annual_closing_report($pdo, $tenant_id, $fiscal_year);
        $tenantName = annual_closing_get_tenant_name($pdo, $tenant_id);
        $html = render_annual_closing_pdf($reportData, $tenantName, $fiscal_year);

        require_once __DIR__ . '/../../../vendor/autoload.php';
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream("annual_closing_{$fiscal_year}.pdf", ['Attachment' => false]);
        exit;
    }

} catch (Exception $e) {
    $error_message = $e->getMessage();
}

function get_status_badge(string $status): string
{
    $badges = [
        'draft' => '<span class="badge bg-secondary">مسودة</span>',
        'dry_run' => '<span class="badge bg-info">تجريبي</span>',
        'executing' => '<span class="badge bg-warning">قيد التنفيذ</span>',
        'completed' => '<span class="badge bg-success">مكتمل</span>',
        'approved' => '<span class="badge bg-primary">معتمد</span>',
        'failed' => '<span class="badge bg-danger">فشل</span>',
        'rolled_back' => '<span class="badge bg-dark">مردود</span>',
    ];
    return $badges[$status] ?? $status;
}

function generate_annual_closing_report(PDO $pdo, int $tenantId, int $fiscalYear): array
{
    $stmt = $pdo->prepare("
        SELECT acb.*, u.full_name as executor_name
        FROM annual_closing_batches acb
        LEFT JOIN users u ON u.id = acb.executed_by
        WHERE acb.tenant_id = ? AND acb.fiscal_year = ?
        ORDER BY acb.id DESC LIMIT 1
    ");
    $stmt->execute([$tenantId, $fiscalYear]);
    $batch = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$batch) {
        return ['error' => 'لا توجد عملية إقفال لهذه السنة'];
    }

    $stmt = $pdo->prepare("
        SELECT acs.* FROM annual_closing_steps acs
        WHERE acs.batch_id = ? ORDER BY acs.step_order
    ");
    $stmt->execute([$batch['id']]);
    $steps = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT ace.*, a.account_code, a.account_name
        FROM annual_closing_entries ace
        LEFT JOIN accounts a ON a.id = ace.account_id
        WHERE ace.batch_id = ?
    ");
    $stmt->execute([$batch['id']]);
    $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $bounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $fiscalYear);
    $stmt = $pdo->prepare("
        SELECT SUM(total_debit) as total_debit, SUM(total_credit) as total_credit
        FROM journal_entries
        WHERE tenant_id = ? AND DATE(entry_date) >= ? AND DATE(entry_date) < ?
    ");
    $stmt->execute([$tenantId, $bounds['start_date'], $bounds['next_start_date']]);
    $journalTotals = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT is_locked, locked_at FROM period_locks
        WHERE tenant_id = ? AND fiscal_year = ? AND period_type IN ('yearly', 'annually')
        LIMIT 1
    ");
    $stmt->execute([$tenantId, $fiscalYear]);
    $periodLock = $stmt->fetch(PDO::FETCH_ASSOC);
    $openingComparison = annual_closing_generate_opening_comparison($pdo, $tenantId, $fiscalYear, $batch);
    $finalResult = json_decode((string) ($batch['final_result'] ?? '{}'), true);
    $unifiedReports = isset($finalResult['unified_reports']) && is_array($finalResult['unified_reports'])
        ? $finalResult['unified_reports']
        : annual_closing_generate_unified_financial_reports($pdo, $tenantId, $fiscalYear);
    $reconciliation = isset($finalResult['reconciliation']) && is_array($finalResult['reconciliation'])
        ? $finalResult['reconciliation']
        : annual_closing_reconcile_reports_with_gl($pdo, $tenantId, $fiscalYear, $unifiedReports, $batch);
$analyticalOpening = isset($finalResult['analytical_opening']) && is_array($finalResult['analytical_opening'])
        ? $finalResult['analytical_opening']
        : annual_closing_generate_analytical_opening($pdo, $tenantId, $fiscalYear);
    $approvals = annual_closing_get_approvals($pdo, (int) $batch['id']);

    return [
        'batch' => $batch,
        'steps' => $steps,
        'entries' => $entries,
        'journal_totals' => $journalTotals,
        'period_lock' => $periodLock,
        'opening_comparison' => $openingComparison,
        'unified_reports' => $unifiedReports,
        'reconciliation' => $reconciliation,
        'analytical_opening' => $analyticalOpening,
        'approvals' => $approvals,
    ];
}

function render_annual_closing_pdf(array $data, string $tenantName, int $fiscalYear): string
{
    $batch = $data['batch'] ?? [];
    $steps = $data['steps'] ?? [];
    $entries = $data['entries'] ?? [];
    $journalTotals = $data['journal_totals'] ?? [];
    $periodLock = $data['period_lock'] ?? [];
    $openingComparison = $data['opening_comparison'] ?? [];
    $unifiedReports = $data['unified_reports'] ?? [];
$reconciliation = $data['reconciliation'] ?? [];
    $analyticalOpening = $data['analytical_opening'] ?? [];
    $approvals = $data['approvals'] ?? [];
    $finalResult = json_decode($batch['final_result'] ?? '{}', true);
    $batchReference = annual_closing_batch_reference($batch['batch_uuid'] ?? null, isset($batch['id']) ? (int) $batch['id'] : null);

    $netProfit = $finalResult['net_profit'] ?? 0;
    $totalDebit = $journalTotals['total_debit'] ?? 0;
    $totalCredit = $journalTotals['total_credit'] ?? 0;
    $isLocked = $periodLock['is_locked'] ?? false;
    $lockedAt = $periodLock['locked_at'] ?? null;

    $html = '<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تقرير الإقفال السنوي - ' . $fiscalYear . '</title>
    <style>
        body { font-family: Arial, sans-serif; direction: rtl; padding: 20px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .title { font-size: 24px; font-weight: bold; margin-bottom: 5px; }
        .subtitle { font-size: 16px; color: #666; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: right; }
        th { background-color: #f5f5f5; }
        .summary { display: flex; justify-content: space-around; margin: 20px 0; }
        .summary-box { padding: 15px; background: #f9f9f9; border-radius: 5px; text-align: center; }
        .summary-box h4 { margin: 0; color: #666; font-size: 12px; }
        .summary-box .value { font-size: 20px; font-weight: bold; color: #333; }
        .status-locked { color: red; }
        .status-open { color: green; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">تقرير الإقفال السنوي</div>
        <div class="subtitle">' . htmlspecialchars($tenantName) . ' - سنة ' . $fiscalYear . '</div>
    </div>

    <div class="summary">
        <div class="summary-box">
            <h4>المرجع</h4>
            <div class="value" style="font-size:14px;">' . htmlspecialchars($batchReference) . '</div>
        </div>
        <div class="summary-box">
            <h4>السنة المالية</h4>
            <div class="value">' . $fiscalYear . '</div>
        </div>
        <div class="summary-box">
            <h4>إجمالي المدين</h4>
            <div class="value">' . format_amount($totalDebit) . '</div>
        </div>
        <div class="summary-box">
            <h4>إجمالي الدائن</h4>
            <div class="value">' . format_amount($totalCredit) . '</div>
        </div>
        <div class="summary-box">
            <h4>صافي الربح/الخسارة</h4>
            <div class="value">' . format_amount($netProfit) . '</div>
        </div>
    </div>

    <div class="summary">
        <div class="summary-box">
            <h4>حالة الإقفال</h4>
            <div class="value">' . ($batch['status'] ?? '-') . '</div>
        </div>
        <div class="summary-box">
            <h4>الحالة المحاسبية</h4>
            <div class="value">' . ($isLocked ? '<span class="status-locked">مقفول</span>' : '<span class="status-open">مفتوحة</span>') . '</div>
        </div>
    </div>

    <h3>خطوات الإقفال</h3>
    <table>
        <tr>
            <th>م</th>
            <th>الخطوة</th>
            <th>الحالة</th>
            <th>الوقت</th>
        </tr>';

   foreach ($steps as $i => $step) {
        $html .= '
        <tr>
            <td>' . ($i + 1) . '</td>
            <td>' . htmlspecialchars($step['step_name'] ?? '-') . '</td>
            <td>' . htmlspecialchars($step['status'] ?? '-') . '</td>
            <td>' . ($step['executed_at'] ? date('Y-m-d H:i', strtotime($step['executed_at'])) : '-') . '</td>
        </tr>';
    }

    $html .= '
    </table>';

    if (!empty($openingComparison) && !empty($openingComparison['available'])) {
        $totals = $openingComparison['totals'] ?? [];
        $rows = $openingComparison['rows'] ?? [];
        $html .= '
    <h3>مطابقة الختامي مع الافتتاحي للسنة التالية</h3>
    <table>
        <tr>
            <th>إجمالي ختامي (السنة الحالية)</th>
            <th>إجمالي افتتاحي (السنة التالية)</th>
            <th>الفرق</th>
            <th>الحالة</th>
        </tr>
        <tr>
            <td>' . format_amount((float) ($totals['closing'] ?? 0)) . '</td>
            <td>' . format_amount((float) ($totals['opening'] ?? 0)) . '</td>
            <td>' . format_amount((float) ($totals['difference'] ?? 0)) . '</td>
            <td>' . (!empty($totals['is_match']) ? 'مطابق' : 'يوجد فرق') . '</td>
        </tr>
    </table>';

        if (!empty($rows)) {
            $html .= '
    <table>
        <tr>
            <th>الحساب</th>
            <th>الرمز</th>
            <th>ختامي</th>
            <th>افتتاحي</th>
            <th>الفرق</th>
        </tr>';
            foreach ($rows as $row) {
                $html .= '
        <tr>
            <td>' . htmlspecialchars((string) ($row['account_name'] ?? '-')) . '</td>
            <td>' . htmlspecialchars((string) ($row['account_code'] ?? '-')) . '</td>
            <td>' . format_amount((float) ($row['closing_balance'] ?? 0)) . '</td>
            <td>' . format_amount((float) ($row['opening_balance'] ?? 0)) . '</td>
            <td>' . format_amount((float) ($row['difference'] ?? 0)) . '</td>
        </tr>';
            }
            $html .= '
    </table>';
        }
    }

    if (!empty($unifiedReports)) {
        $income = $unifiedReports['income_statement'] ?? [];
        $balance = $unifiedReports['balance_sheet'] ?? [];
        $cash = $unifiedReports['cash_flow'] ?? [];

        $html .= '
    <h3>ملخص التقارير المالية الموحدة</h3>
    <table>
        <tr>
            <th>المؤشر</th>
            <th>القيمة</th>
        </tr>
        <tr><td>إجمالي الإيرادات</td><td>' . format_amount((float) ($income['revenue'] ?? 0)) . '</td></tr>
        <tr><td>إجمالي المصروفات</td><td>' . format_amount((float) ($income['expenses'] ?? 0)) . '</td></tr>
        <tr><td>صافي الربح</td><td>' . format_amount((float) ($income['net_profit'] ?? 0)) . '</td></tr>
        <tr><td>إجمالي الأصول</td><td>' . format_amount((float) ($balance['assets'] ?? 0)) . '</td></tr>
        <tr><td>إجمالي الخصوم</td><td>' . format_amount((float) ($balance['liabilities'] ?? 0)) . '</td></tr>
        <tr><td>إجمالي حقوق الملكية</td><td>' . format_amount((float) ($balance['equity'] ?? 0)) . '</td></tr>
        <tr><td>فرق الميزانية</td><td>' . format_amount((float) ($balance['balance_difference'] ?? 0)) . '</td></tr>
        <tr><td>نقدية افتتاحية</td><td>' . format_amount((float) ($cash['opening_cash'] ?? 0)) . '</td></tr>
        <tr><td>نقدية ختامية</td><td>' . format_amount((float) ($cash['closing_cash'] ?? 0)) . '</td></tr>
        <tr><td>صافي التدفق النقدي</td><td>' . format_amount((float) ($cash['net_cash_flow'] ?? 0)) . '</td></tr>
    </table>';
    }

    if (!empty($reconciliation)) {
        $journalCheck = $reconciliation['journal_totals'] ?? [];
        $profitCheck = $reconciliation['net_profit_check'] ?? [];
        $balanceCheck = $reconciliation['balance_sheet_check'] ?? [];

        $html .= '
    <h3>مطابقة التقارير مع الأستاذ العام</h3>
    <table>
        <tr>
            <th>فحص المطابقة</th>
            <th>القيمة</th>
            <th>الحالة</th>
        </tr>
        <tr>
            <td>توازن اليومية (مدين - دائن)</td>
            <td>' . format_amount((float) ($journalCheck['difference'] ?? 0)) . '</td>
            <td>' . (!empty($journalCheck['is_balanced']) ? 'متوازن' : 'غير متوازن') . '</td>
        </tr>
        <tr>
            <td>مطابقة صافي الربح (دفعة vs تقرير)</td>
            <td>' . format_amount((float) ($profitCheck['difference'] ?? 0)) . '</td>
            <td>' . (!empty($profitCheck['is_match']) ? 'مطابق' : 'يوجد فرق') . '</td>
        </tr>
        <tr>
            <td>مطابقة معادلة الميزانية</td>
            <td>' . format_amount((float) ($balanceCheck['difference'] ?? 0)) . '</td>
            <td>' . (!empty($balanceCheck['is_match']) ? 'مطابق' : 'يوجد فرق') . '</td>
        </tr>
    </table>';
    }

    if (!empty($analyticalOpening)) {
        $customers = $analyticalOpening['customers'] ?? [];
        $suppliers = $analyticalOpening['suppliers'] ?? [];
        $costCenters = $analyticalOpening['cost_centers'] ?? [];
        $branches = $analyticalOpening['branches'] ?? [];

        $html .= '
    <h3>الترحيل الافتتاحي التحليلي</h3>
    <table>
        <tr>
            <th>البند التحليلي</th>
            <th>عدد السجلات</th>
            <th>الإجمالي</th>
        </tr>
        <tr><td>أرصدة العملاء</td><td>' . (int) ($customers['count'] ?? 0) . '</td><td>' . format_amount((float) ($customers['total'] ?? 0)) . '</td></tr>
        <tr><td>أرصدة الموردين</td><td>' . (int) ($suppliers['count'] ?? 0) . '</td><td>' . format_amount((float) ($suppliers['total'] ?? 0)) . '</td></tr>
        <tr><td>مراكز التكلفة</td><td>' . (int) ($costCenters['count'] ?? 0) . '</td><td>-</td></tr>
        <tr><td>الفروع</td><td>' . (int) ($branches['count'] ?? 0) . '</td><td>-</td></tr>
    </table>';
    }

if (!empty($entries)) {
        $html .= '
    <h3>قيود الإقفال</h3>
    <table>
        <tr>
            <th>الحساب</th>
            <th>الرمز</th>
            <th>مدين</th>
            <th>دائن</th>
        </tr>';

        foreach ($entries as $entry) {
            $html .= '
        <tr>
            <td>' . htmlspecialchars($entry['account_name'] ?? '-') . '</td>
            <td>' . htmlspecialchars($entry['account_code'] ?? '-') . '</td>
            <td>' . format_amount($entry['debit_amount'] ?? 0) . '</td>
            <td>' . format_amount($entry['credit_amount'] ?? 0) . '</td>
        </tr>';
        }
        $html .= '
    </table>';
    }

    $approvals = annual_closing_get_approvals($pdo, (int) ($batch['id'] ?? 0));
    if (!empty($approvals)) {
        $html .= '
    <h3>التوقيع والاعتماد</h3>
    <table>
        <tr>
            <th>رقم التوقيع</th>
            <th>التاريخ</th>
            <th>ملاحظات</th>
        </tr>';
        foreach ($approvals as $approval) {
            $html .= '
        <tr>
            <td><code>' . htmlspecialchars(substr($approval['signature_hash'] ?? '-', 0, 20)) . '</code></td>
            <td>' . ($approval['approved_at'] ? date('Y-m-d H:i', strtotime($approval['approved_at'])) : '-') . '</td>
            <td>' . htmlspecialchars($approval['approval_notes'] ?? '-') . '</td>
        </tr>';
        }
        $html .= '
    </table>';
    } elseif (empty($approvals)) {
        $html .= '
    <h3>التوقيع والاعتماد</h3>
    <p style="color: var(--muted);">لم يتم الاعتماد النهائي بعد.</p>';
    }

    if ($lockedAt) {
        $html .= '
    <p style="margin-top: 20px; color: var(--text-secondary);">
        <strong>تاريخ الإقفال:</strong> ' . date('Y-m-d H:i:s', strtotime($lockedAt)) . '
    </p>';
    }

    $html .= '
    <div style="margin-top: 30px; text-align: center; color: var(--muted); font-size: 12px;">
        تم إنشاء هذا التقرير في ' . date('Y-m-d H:i:s') . '
    </div>
</body>
</html>';

    return $html;
}
?>
<?php
// ============================================================
// حساب مؤشرات التحليلات
// ============================================================
$analytics = [
    'total_batches' => count($batches),
    'completed_batches' => count(array_filter($batches, fn($b) => ($b['status'] ?? '') === 'completed')),
    'approved_batches' => count(array_filter($batches, fn($b) => ($b['status'] ?? '') === 'approved')),
    'failed_batches' => count(array_filter($batches, fn($b) => ($b['status'] ?? '') === 'failed')),
    'rolled_back' => count(array_filter($batches, fn($b) => ($b['status'] ?? '') === 'rolled_back')),
    'draft_batches' => count(array_filter($batches, fn($b) => in_array($b['status'] ?? '', ['draft', 'dry_run', 'executing']))),
];

$analytics['success_rate'] = $analytics['total_batches'] > 0
    ? round(($analytics['completed_batches'] + $analytics['approved_batches']) / $analytics['total_batches'] * 100, 1)
    : 0;

// توزيع السنوات للإقفالات
$yearDistribution = [];
foreach ($batches as $b) {
    $fy = (int) ($b['fiscal_year'] ?? 0);
    if ($fy > 0) {
        $yearDistribution[$fy] = ($yearDistribution[$fy] ?? 0) + 1;
    }
}
krsort($yearDistribution);

// إجمالي الأرباح من جميع الدُفعات
$totalNetProfit = 0;
foreach ($batches as $b) {
    if (in_array($b['status'] ?? '', ['completed', 'approved'])) {
        $result = json_decode((string) ($b['final_result'] ?? '{}'), true);
        $totalNetProfit += (float) ($result['net_profit'] ?? 0);
    }
}

// معلومات آخر إقفال
$lastBatch = !empty($batches) ? $batches[0] : null;

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - نظام الإدارة</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/modern.css">
    <style>
        :root {
            --ac-primary: #6366f1;
            --ac-success: #10b981;
            --ac-warning: #f59e0b;
            --ac-danger: #ef4444;
            --ac-info: #06b6d4;
        }
        body { background: #f0f2f5; font-family: 'Cairo', sans-serif; }
        .ac-wrapper { padding: 20px; max-width: 1400px; margin: 0 auto; }
        .ac-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px; }
        .ac-header h2 { font-weight: 800; font-size: 1.5rem; margin: 0; display: flex; align-items: center; gap: 10px; }
        .ac-header-actions { display: flex; gap: 8px; align-items: center; }
        .ac-tabs { display: flex; gap: 4px; margin-bottom: 24px; background: white; padding: 6px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.06); flex-wrap: wrap; }
        .ac-tab { padding: 8px 20px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 0.9rem; transition: all 0.2s; border: none; background: transparent; color: #64748b; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .ac-tab:hover { background: #f1f5f9; color: #334155; }
        .ac-tab.active { background: var(--ac-primary); color: white; box-shadow: 0 2px 8px rgba(99,102,241,0.3); }
        .ac-tab .bi { font-size: 1.1rem; }
        .ac-card { background: white; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.06); border: 1px solid #e2e8f0; overflow: hidden; margin-bottom: 20px; transition: box-shadow 0.2s; }
        .ac-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .ac-card-header { padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; background: #fafbfc; }
        .ac-card-header h5 { margin: 0; font-weight: 700; font-size: 1rem; display: flex; align-items: center; gap: 8px; }
        .ac-card-body { padding: 20px; }
        .ac-stat { padding: 20px; border-radius: 12px; background: linear-gradient(135deg, var(--bg-from), var(--bg-to)); color: white; height: 100%; }
        .ac-stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-bottom: 12px; background: rgba(255,255,255,0.2); }
        .ac-stat-value { font-size: 1.8rem; font-weight: 800; line-height: 1.2; }
        .ac-stat-label { font-size: 0.85rem; opacity: 0.85; margin-top: 4px; }
        .ac-stat-trend { font-size: 0.8rem; margin-top: 8px; display: flex; align-items: center; gap: 4px; }
        .ac-actions-grid { display: flex; flex-wrap: wrap; gap: 10px; }
        .ac-actions-grid .btn { border-radius: 10px; padding: 8px 18px; font-weight: 600; font-size: 0.85rem; }
        .step-indicator { display: flex; gap: 0; margin-bottom: 24px; overflow-x: auto; padding: 4px 0; }
        .step-item { flex: 1; min-width: 100px; text-align: center; position: relative; padding: 12px 8px; }
        .step-item:not(:last-child)::after { content: ''; position: absolute; top: 50%; left: calc(50% + 30px); width: calc(100% - 60px); height: 3px; background: #e2e8f0; transform: translateY(-50%); border-radius: 2px; }
        .step-item.completed:not(:last-child)::after { background: var(--ac-success); }
        .step-item.active:not(:last-child)::after { background: var(--ac-primary); }
        .step-circle { width: 40px; height: 40px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem; margin-bottom: 6px; border: 3px solid #e2e8f0; background: white; color: #94a3b8; }
        .step-item.completed .step-circle { background: var(--ac-success); border-color: var(--ac-success); color: white; }
        .step-item.active .step-circle { background: var(--ac-primary); border-color: var(--ac-primary); color: white; box-shadow: 0 2px 8px rgba(99,102,241,0.3); }
        .step-item.failed .step-circle { background: var(--ac-danger); border-color: var(--ac-danger); color: white; }
        .step-label { font-size: 0.75rem; font-weight: 600; color: #64748b; display: block; }
        .step-item.active .step-label { color: var(--ac-primary); }
        .step-item.completed .step-label { color: var(--ac-success); }
        .badge-status { padding: 6px 14px; border-radius: 20px; font-weight: 600; font-size: 0.8rem; }
        .table-ac { margin-bottom: 0; }
        .table-ac th { background: #f8fafc; font-weight: 700; font-size: 0.8rem; text-transform: uppercase; color: #64748b; border-bottom-width: 2px; }
        .table-ac td { vertical-align: middle; font-size: 0.9rem; }
        .status-pulse { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-inline-end: 6px; animation: pulse 2s infinite; }
        .status-pulse.online { background: var(--ac-success); }
        .status-pulse.offline { background: var(--ac-danger); animation: none; }
        .status-pulse.pending { background: var(--ac-warning); }
        @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.5; } 100% { opacity: 1; } }
        .progress-thin { height: 6px; border-radius: 3px; }
        .text-gradient-primary { background: linear-gradient(135deg, var(--ac-primary), #8b5cf6); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        @media (max-width: 768px) {
            .ac-wrapper { padding: 12px; }
            .ac-header { flex-direction: column; align-items: flex-start; }
            .ac-tabs { overflow-x: auto; flex-wrap: nowrap; }
            .ac-tab { padding: 6px 14px; font-size: 0.8rem; white-space: nowrap; }
            .step-item { min-width: 70px; padding: 8px 4px; }
            .step-item:not(:last-child)::after { width: calc(100% - 40px); left: calc(50% + 20px); }
            .step-circle { width: 32px; height: 32px; font-size: 0.75rem; }
            .step-label { font-size: 0.65rem; }
        }
    </style>
</head>
<body>
    <div class="ac-wrapper">
        <!-- ========== HEADER ========== -->
        <div class="ac-header">
            <h2>
                <span style="background: linear-gradient(135deg, var(--ac-primary), #8b5cf6); width: 42px; height: 42px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; color: white;">
                    <i class="bi bi-file-earmark-lock2"></i>
                </span>
                <?php echo $page_title; ?>
            </h2>
            <div class="ac-header-actions">
                <a href="<?php echo $baseUrl; ?>/super_admin/index.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-right"></i> العودة
                </a>
                <a href="<?php echo $baseUrl; ?>/super_admin/tenants.php" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-building"></i> المؤسسات
                </a>
            </div>
        </div>

        <!-- ========== TOAST NOTIFICATIONS ========== -->
        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" style="border-radius: 12px; border: none; box-shadow: 0 4px 12px rgba(16,185,129,0.2);">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <span><?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?></span>
                <button type="button" class="btn-close me-auto" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" style="border-radius: 12px; border: none; box-shadow: 0 4px 12px rgba(239,68,68,0.2);">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <span><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></span>
                <button type="button" class="btn-close me-auto" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- ========== TABS ========== -->
        <div class="ac-tabs">
            <a href="?tab=dashboard<?php echo $tenant_id ? '&tenant_id=' . $tenant_id . '&fiscal_year=' . $fiscal_year : ''; ?>" class="ac-tab <?php echo $activeTab === 'dashboard' ? 'active' : ''; ?>">
                <i class="bi bi-speedometer2"></i> لوحة المؤشرات
            </a>
            <a href="?tab=execute<?php echo $tenant_id ? '&tenant_id=' . $tenant_id . '&fiscal_year=' . $fiscal_year : ''; ?>" class="ac-tab <?php echo $activeTab === 'execute' ? 'active' : ''; ?>">
                <i class="bi bi-play-circle"></i> تنفيذ الإقفال
            </a>
            <a href="?tab=review<?php echo $tenant_id ? '&tenant_id=' . $tenant_id . '&fiscal_year=' . $fiscal_year : ''; ?>" class="ac-tab <?php echo $activeTab === 'review' ? 'active' : ''; ?>">
                <i class="bi bi-clipboard-check"></i> المراجعة والاعتماد
            </a>
            <a href="?tab=history" class="ac-tab <?php echo $activeTab === 'history' ? 'active' : ''; ?>">
                <i class="bi bi-clock-history"></i> السجل
            </a>
            <a href="?tab=analytics" class="ac-tab <?php echo $activeTab === 'analytics' ? 'active' : ''; ?>">
                <i class="bi bi-graph-up"></i> التحليلات
            </a>
        </div>

        <!-- ================================================================ -->
        <!-- TAB: DASHBOARD (لوحة المؤشرات) -->
        <!-- ================================================================ -->
        <?php if ($activeTab === 'dashboard'): ?>
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-6">
                <div class="ac-stat" style="--bg-from: #6366f1; --bg-to: #8b5cf6;">
                    <div class="ac-stat-icon"><i class="bi bi-boxes"></i></div>
                    <div class="ac-stat-value"><?php echo $analytics['total_batches']; ?></div>
                    <div class="ac-stat-label">إجمالي عمليات الإقفال</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="ac-stat" style="--bg-from: #10b981; --bg-to: #34d399;">
                    <div class="ac-stat-icon"><i class="bi bi-check-circle"></i></div>
                    <div class="ac-stat-value"><?php echo $analytics['completed_batches'] + $analytics['approved_batches']; ?></div>
                    <div class="ac-stat-label">ناجح (مكتمل + معتمد)</div>
                    <div class="ac-stat-trend"><i class="bi bi-arrow-up"></i> <?php echo $analytics['success_rate']; ?>%</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="ac-stat" style="--bg-from: #f59e0b; --bg-to: #fbbf24;">
                    <div class="ac-stat-icon"><i class="bi bi-hourglass-split"></i></div>
                    <div class="ac-stat-value"><?php echo $analytics['draft_batches']; ?></div>
                    <div class="ac-stat-label">قيد التنفيذ / مسودة</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="ac-stat" style="--bg-from: #ef4444; --bg-to: #f87171;">
                    <div class="ac-stat-icon"><i class="bi bi-exclamation-triangle"></i></div>
                    <div class="ac-stat-value"><?php echo $analytics['failed_batches'] + $analytics['rolled_back']; ?></div>
                    <div class="ac-stat-label">فشل / مردود</div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-8">
                <div class="ac-card">
                    <div class="ac-card-header">
                        <h5><i class="bi bi-clock-history" style="color: var(--ac-primary);"></i> آخر عمليات الإقفال</h5>
                        <a href="?tab=history" class="btn btn-sm btn-outline-primary">عرض الكل</a>
                    </div>
                    <div class="ac-card-body p-0">
                        <?php $recentBatches = array_slice($batches, 0, 5); ?>
                        <?php if (empty($recentBatches)): ?>
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                لا توجد عمليات إقفال بعد
                            </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-ac">
                                <thead>
                                    <tr>
                                        <th>المرجع</th>
                                        <th>المؤسسة</th>
                                        <th>السنة</th>
                                        <th>الحالة</th>
                                        <th>صافي الربح</th>
                                        <th>التاريخ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentBatches as $rb): ?>
                                    <?php
                                    $rbResult = json_decode((string) ($rb['final_result'] ?? '{}'), true);
                                    $rbNetProfit = (float) ($rbResult['net_profit'] ?? 0);
                                    ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars(annual_closing_batch_reference($rb['batch_uuid'] ?? null, (int) ($rb['id'] ?? 0))); ?></code></td>
                                        <td><strong><?php echo htmlspecialchars($rb['tenant_name'] ?? '-'); ?></strong></td>
                                        <td><?php echo $rb['fiscal_year'] ?? '-'; ?></td>
                                        <td><?php echo get_status_badge($rb['status'] ?? ''); ?></td>
                                        <td class="<?php echo $rbNetProfit >= 0 ? 'text-success' : 'text-danger'; ?> fw-bold">
                                            <?php echo format_amount($rbNetProfit); ?>
                                        </td>
                                        <td class="text-muted small">
                                            <?php echo isset($rb['executed_at']) ? date('Y-m-d', strtotime($rb['executed_at'])) : '-'; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="ac-card">
                    <div class="ac-card-header">
                        <h5><i class="bi bi-pie-chart" style="color: var(--ac-success);"></i> توزيع السنوات</h5>
                    </div>
                    <div class="ac-card-body">
                        <?php if (empty($yearDistribution)): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                                لا توجد بيانات
                            </div>
                        <?php else: ?>
                            <?php $maxYear = max($yearDistribution) ?: 1; ?>
                            <?php foreach ($yearDistribution as $year => $count): ?>
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <span class="fw-bold" style="min-width: 50px;"><?php echo $year; ?></span>
                                <div class="progress flex-grow-1 progress-thin">
                                    <div class="progress-bar" role="progressbar"
                                         style="width: <?php echo ($count / $maxYear) * 100; ?>%; background: linear-gradient(90deg, var(--ac-primary), #8b5cf6);"
                                         aria-valuenow="<?php echo $count; ?>" aria-valuemin="0" aria-valuemax="<?php echo $maxYear; ?>">
                                    </div>
                                </div>
                                <span class="badge bg-light text-dark"><?php echo $count; ?></span>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="ac-card">
                    <div class="ac-card-header">
                        <h5><i class="bi bi-wallet2" style="color: var(--ac-warning);"></i> صافي الأرباح</h5>
                    </div>
                    <div class="ac-card-body text-center">
                        <div class="display-5 fw-bold text-gradient-primary"><?php echo format_amount($totalNetProfit); ?></div>
                        <div class="text-muted small">إجمالي صافي الأرباح من جميع عمليات الإقفال</div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ================================================================ -->
        <!-- TAB: EXECUTE (تنفيذ الإقفال) -->
        <!-- ================================================================ -->
        <?php if ($activeTab === 'execute'): ?>
        <div class="row g-3">
            <div class="col-lg-5">
                <div class="ac-card">
                    <div class="ac-card-header" style="background: linear-gradient(135deg, var(--ac-primary), #8b5cf6); color: white; border-bottom: none;">
                        <h5 class="text-white"><i class="bi bi-gear"></i> إعدادات الإقفال</h5>
                    </div>
                    <div class="ac-card-body">
                        <form method="POST" action="?tab=execute">
                            <?php echo csrf_input(); ?>
                            <div class="mb-3">
                                <label class="form-label fw-bold"><i class="bi bi-building me-1"></i> المؤسسة</label>
                                <select name="tenant_id" class="form-select" required>
                                    <option value="">-- اختر المؤسسة --</option>
                                    <?php foreach ($tenants as $t): ?>
                                        <option value="<?php echo $t['id']; ?>" <?php echo $tenant_id == $t['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($t['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold"><i class="bi bi-calendar me-1"></i> السنة المالية</label>
                                <select name="fiscal_year" class="form-select" required>
                                    <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                                        <option value="<?php echo $y; ?>" <?php echo $fiscal_year == $y ? 'selected' : ''; ?>>
                                            <?php echo $y . ' - ' . ($y + 1); ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold"><i class="bi bi-pencil-square me-1"></i> ملاحظات / سبب</label>
                                <textarea name="reason" class="form-control" rows="2" placeholder="إلزامي فقط للتراجع أو فتح الفترة"></textarea>
                            </div>

                            <?php if ($tenant_id && $fiscal_year): ?>
                            <div class="ac-card bg-soft-info p-3 mb-3" style="border-radius: 12px; background: #f0f5ff; border: 1px solid #d0e0ff;">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <i class="bi bi-info-circle text-primary"></i>
                                    <span class="fw-bold small text-primary">حالة الفترة المالية</span>
                                </div>
                                <div class="d-flex flex-wrap gap-3 small">
                                    <span class="badge bg-<?php echo $is_locked ? 'danger' : 'success'; ?> bg-opacity-10 text-<?php echo $is_locked ? 'danger' : 'success'; ?> border border-<?php echo $is_locked ? 'danger' : 'success'; ?> px-3 py-2">
                                        <i class="bi bi-<?php echo $is_locked ? 'lock' : 'unlock'; ?> me-1"></i>
                                        <?php echo $is_locked ? 'مقفلة' : 'مفتوحة'; ?>
                                    </span>
                                    <span class="badge bg-<?php echo $can_insert ? 'success' : 'secondary'; ?> bg-opacity-10 text-<?php echo $can_insert ? 'success' : 'secondary'; ?> border border-<?php echo $can_insert ? 'success' : 'secondary'; ?> px-3 py-2">
                                        <i class="bi bi-<?php echo $can_insert ? 'check-circle' : 'x-circle'; ?> me-1"></i>
                                        <?php echo $can_insert ? 'قابل للتنفيذ' : 'غير قابل للتنفيذ'; ?>
                                    </span>
                                    <?php if ($latest_batch): ?>
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning px-3 py-2">
                                        <i class="bi bi-archive me-1"></i>
                                        آخر دفعة: <?php echo get_status_badge((string)($latest_batch['status'] ?? '')); ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <hr>
                            <label class="form-label fw-bold mb-2"><i class="bi bi-lightning me-1"></i> الإجراءات</label>
                            <div class="ac-actions-grid">
                                <button type="submit" name="action" value="pre_validate" class="btn btn-outline-primary">
                                    <i class="bi bi-clipboard-check"></i> فحص مسبق
                                </button>
                                <button type="submit" name="action" value="dry_run" class="btn btn-warning text-white">
                                    <i class="bi bi-play"></i> تجريبي
                                </button>
                                <button type="submit" name="action" value="execute" class="btn btn-success"
                                        onclick="return confirm('تأكيد الإقفال النهائي للسنة المالية <?php echo $fiscal_year; ?>؟\n\n⚠️ لا يمكن التراجع إلا بطلب موثق خلال 48 ساعة.');">
                                    <i class="bi bi-check-lg"></i> تنفيذ فعلي
                                </button>
                                <button type="submit" name="action" value="rollback" class="btn btn-danger"
                                        onclick="var r=prompt('سبب التراجع (مطلوب):'); if(!r||r.trim()===''){alert('السبب مطلوب للتراجع');return false;} document.querySelector('textarea[name=reason]').value=r; return confirm('تأكيد التراجع عن الإقفال؟');">
                                    <i class="bi bi-arrow-counterclockwise"></i> تراجع
                                </button>
                                <button type="submit" name="action" value="unlock" class="btn btn-secondary"
                                        onclick="var r=prompt('سبب فتح الفترة (مطلوب):'); if(!r||r.trim()===''){alert('السبب مطلوب');return false;} document.querySelector('textarea[name=reason]').value=r; return true;">
                                    <i class="bi bi-unlock"></i> فتح الفترات
                                </button>
                                <button type="submit" name="action" value="report" class="btn btn-primary">
                                    <i class="bi bi-file-pdf"></i> تقرير PDF
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if ($tenant_id && $fiscal_year): ?>
                <div class="ac-card">
                    <div class="ac-card-header">
                        <h5><i class="bi bi-info-circle" style="color: var(--ac-info);"></i> حالة السنة</h5>
                    </div>
                    <div class="ac-card-body">
                        <?php
                        $checkBounds = annual_closing_get_fiscal_bounds($pdo, $tenant_id, (int) $fiscal_year);
                        $jStmt = $pdo->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(total_debit),0) as td, COALESCE(SUM(total_credit),0) as tc FROM journal_entries je WHERE je.tenant_id = ? AND DATE(je.entry_date) >= ? AND DATE(je.entry_date) < ?");
                        $jStmt->execute([$tenant_id, $checkBounds['start_date'], $checkBounds['next_start_date']]);
                        $js = $jStmt->fetch(PDO::FETCH_ASSOC);
                        $isLockedNow = annual_closing_check_period_locked($pdo, $tenant_id, (int) $fiscal_year);
                        ?>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <span class="status-pulse <?php echo $isLockedNow ? 'offline' : 'online'; ?>"></span>
                            <span class="fw-bold"><?php echo $isLockedNow ? 'مقفلة' : 'مفتوحة'; ?></span>
                            <span class="badge bg-light text-dark"><?php echo $js['cnt'] ?? 0; ?> قيد</span>
                            <span class="badge bg-light text-dark">مدين: <?php echo number_format($js['td'] ?? 0, 0); ?></span>
                            <span class="badge bg-light text-dark">دائن: <?php echo number_format($js['tc'] ?? 0, 0); ?></span>
                        </div>
                        <?php
                        $existingBatchStatus = null;
                        $eb = annual_closing_get_latest_batch($pdo, $tenant_id, (int) $fiscal_year);
                        if ($eb) { $existingBatchStatus = $eb['status']; }
                        ?>
                        <?php if ($existingBatchStatus): ?>
                        <div class="d-flex align-items-center gap-2">
                            <span>آخر دفعة:</span>
                            <?php echo get_status_badge($existingBatchStatus); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-7">
                <!-- النتائج عند الفحص -->
                <?php if ($tenant_id && $fiscal_year): ?>
                <?php
                $preValidation = $_SESSION['pre_validation_result'] ?? null;
                unset($_SESSION['pre_validation_result']);
                ?>
                <?php if ($preValidation): ?>
                <div class="ac-card">
                    <div class="ac-card-header" style="background: <?php echo $preValidation['passed'] ? 'var(--ac-success)' : 'var(--ac-danger)'; ?>; color: white; border-bottom: none;">
                        <h5 class="text-white"><i class="bi bi-clipboard-data"></i> نتائج فحص ما قبل الإقفال</h5>
                        <span class="badge bg-white text-dark">حرج: <?php echo $preValidation['critical_issues']; ?> | تحذيرات: <?php echo $preValidation['warnings']; ?></span>
                    </div>
                    <div class="ac-card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-ac mb-0">
                                <thead>
                                    <tr>
                                        <th style="width:40px"></th>
                                        <th>الفحص</th>
                                        <th>الخطورة</th>
                                        <th>التفاصيل</th>
                                        <th>الرسالة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (($preValidation['checks'] ?? []) as $check): ?>
                                    <tr class="<?php echo ($check['passed'] ?? false) ? '' : 'table-danger'; ?>">
                                        <td>
                                            <?php if ($check['passed'] ?? false): ?>
                                                <i class="bi bi-check-circle-fill text-success"></i>
                                            <?php else: ?>
                                                <i class="bi bi-x-circle-fill text-danger"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fw-bold"><?php echo htmlspecialchars($check['name'] ?? '-'); ?></td>
                                        <td>
                                            <?php
                                            $sev = $check['severity'] ?? 'info';
                                            $sevClass = match($sev) { 'critical' => 'danger', 'warning' => 'warning', default => 'info' };
                                            ?>
                                            <span class="badge bg-<?php echo $sevClass; ?>"><?php echo $sev; ?></span>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                            <?php
                                            $details = $check['details'] ?? [];
                                            if (is_array($details)) {
                                                foreach ($details as $k => $v) {
                                                    if (!is_array($v)) echo htmlspecialchars("$k: $v") . '<br>';
                                                }
                                            }
                                            ?>
                                            </small>
                                        </td>
                                        <td><small><?php echo htmlspecialchars($check['message'] ?? '-'); ?></small></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ================================================================ -->
        <!-- TAB: REVIEW (المراجعة والاعتماد) -->
        <!-- ================================================================ -->
        <?php if ($activeTab === 'review'): ?>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="ac-card">
                    <div class="ac-card-header">
                        <h5><i class="bi bi-building"></i> اختر المؤسسة والسنة</h5>
                    </div>
                    <div class="ac-card-body">
                        <form method="GET" action="?tab=review" class="row g-2">
                            <input type="hidden" name="tab" value="review">
                            <div class="col-md-6">
                                <select name="tenant_id" class="form-select" required>
                                    <option value="">-- المؤسسة --</option>
                                    <?php foreach ($tenants as $t): ?>
                                        <option value="<?php echo $t['id']; ?>" <?php echo $tenant_id == $t['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($t['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select name="fiscal_year" class="form-select" required>
                                    <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                                        <option value="<?php echo $y; ?>" <?php echo $fiscal_year == $y ? 'selected' : ''; ?>>
                                            <?php echo $y; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i></button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if (!empty($batchDetails) && $batchDetails): ?>
                <div class="ac-card">
                    <div class="ac-card-header">
                        <h5><i class="bi bi-clipboard-check" style="color: var(--ac-info);"></i> مراجعة العينات</h5>
                        <?php
                        $reviewSummary = $batchDetails['review_summary'] ?? [];
                        ?>
                        <span class="badge bg-<?php echo ($reviewSummary['can_approve'] ?? false) ? 'success' : 'warning'; ?>">
                            <?php echo ($reviewSummary['can_approve'] ?? false) ? 'جاهز' : ($reviewSummary['total'] > 0 ? 'قيد المراجعة' : 'لم تُنشأ'); ?>
                        </span>
                    </div>
                    <div class="ac-card-body">
                        <?php if (empty($batchDetails['sample_reviews'] ?? [])): ?>
                            <form method="POST" class="d-inline">
                                <?php echo csrf_input(); ?>
                                <input type="hidden" name="action" value="generate_samples">
                                <input type="hidden" name="tenant_id" value="<?php echo $tenant_id; ?>">
                                <input type="hidden" name="fiscal_year" value="<?php echo $fiscal_year; ?>">
                                <button type="submit" class="btn btn-primary"><i class="bi bi-shuffle me-1"></i> توليد عينات عشوائية</button>
                            </form>
                        <?php else: ?>
                            <div class="mb-2">
                                <small class="text-muted">
                                    <i class="bi bi-check-circle text-success"></i> تمت: <?php echo $reviewSummary['passed'] ?? 0; ?>
                                    / <?php echo $reviewSummary['total'] ?? 0; ?>
                                    | المطلوب: <?php echo $reviewSummary['required'] ?? 0; ?>
                                    | <i class="bi bi-x-circle text-danger"></i> فاشل: <?php echo $reviewSummary['failed'] ?? 0; ?>
                                </small>
                            </div>
                            <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                                <table class="table table-ac table-sm">
                                    <thead>
                                        <tr>
                                            <th>الحساب</th>
                                            <th>مدين</th>
                                            <th>دائن</th>
                                            <th>الحالة</th>
                                            <th>إجراء</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (($batchDetails['sample_reviews'] ?? []) as $sample): ?>
                                        <tr>
                                            <td><small><?php echo htmlspecialchars(($sample['account_code'] ?? '') . ' - ' . ($sample['account_name'] ?? '')); ?></small></td>
                                            <td><small><?php echo format_amount($sample['debit'] ?? 0); ?></small></td>
                                            <td><small><?php echo format_amount($sample['credit'] ?? 0); ?></small></td>
                                            <td>
                                                <?php if (($sample['review_status'] ?? '') === 'reviewed'): ?>
                                                    <?php if ($sample['is_passed'] ?? false): ?>
                                                        <i class="bi bi-check-circle-fill text-success"></i>
                                                    <?php else: ?>
                                                        <i class="bi bi-x-circle-fill text-danger"></i>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <i class="bi bi-clock text-warning"></i>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (($sample['review_status'] ?? '') !== 'reviewed'): ?>
                                                <form method="POST" class="d-inline">
                                                    <?php echo csrf_input(); ?>
                                                    <input type="hidden" name="action" value="review_sample">
                                                    <input type="hidden" name="review_id" value="<?php echo $sample['id']; ?>">
                                                    <button type="submit" name="is_passed" value="1" class="btn btn-sm btn-outline-success p-1" title="ناجح"><i class="bi bi-check-lg"></i></button>
                                                    <button type="submit" name="is_passed" value="0" class="btn btn-sm btn-outline-danger p-1" title="فاشل"><i class="bi bi-x-lg"></i></button>
                                                </form>
                                                <?php else: ?>
                                                    <small class="text-muted">تم</small>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <?php if (!empty($batchDetails) && $batchDetails): ?>
                <div class="ac-card">
                    <div class="ac-card-header">
                        <h5><i class="bi bi-list-check" style="color: var(--ac-warning);"></i> مهام ما بعد الإقفال</h5>
                        <?php $taskSummary = $batchDetails['task_summary'] ?? []; ?>
                        <span class="badge bg-<?php echo ($taskSummary['can_final_approve'] ?? false) ? 'success' : 'secondary'; ?>">
                            <?php echo ($taskSummary['completed'] ?? 0) . '/' . ($taskSummary['total'] ?? 0); ?>
                        </span>
                    </div>
                    <div class="ac-card-body p-0">
                        <table class="table table-ac mb-0">
                            <thead>
                                <tr><th>المهمة</th><th>الحالة</th><th>إجراء</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach (($batchDetails['post_close_tasks'] ?? []) as $task): ?>
                                <tr>
                                    <td>
                                        <?php echo htmlspecialchars($task['task_label'] ?? ''); ?>
                                        <?php if ($task['is_required'] ?? false): ?><span class="text-danger">*</span><?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (($task['status'] ?? '') === 'completed'): ?>
                                            <span class="badge bg-success">مكتمل</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">قيد التنفيذ</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (($task['status'] ?? '') !== 'completed'): ?>
                                        <form method="POST" class="d-inline">
                                            <?php echo csrf_input(); ?>
                                            <input type="hidden" name="action" value="complete_task">
                                            <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                            <input type="hidden" name="task_notes" value="تم الإتمام">
                                            <button type="submit" class="btn btn-sm btn-outline-success"><i class="bi bi-check"></i></button>
                                        </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="ac-card">
                    <div class="ac-card-header">
                        <h5><i class="bi bi-patch-check" style="color: var(--ac-primary);"></i> الاعتماد النهائي</h5>
                        <?php $canApprove = $batchDetails['can_super_admin_approve'] ?? false; ?>
                        <span class="badge bg-<?php echo $canApprove ? 'success' : 'secondary'; ?>">
                            <?php echo $canApprove ? 'جاهز' : 'غير جاهز'; ?>
                        </span>
                    </div>
                    <div class="ac-card-body">
                        <?php $approvals = $batchDetails['approvals'] ?? []; ?>
                        <?php if (!empty($approvals)): ?>
                            <div class="table-responsive">
                                <table class="table table-ac table-sm">
                                    <thead>
                                        <tr><th>التوقيع</th><th>التاريخ</th><th>ملاحظات</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($approvals as $ap): ?>
                                        <tr>
                                            <td><code><small><?php echo htmlspecialchars(substr($ap['signature_hash'] ?? '', 0, 16)); ?></small></code></td>
                                            <td><small><?php echo isset($ap['approved_at']) ? date('Y-m-d H:i', strtotime($ap['approved_at'])) : '-'; ?></small></td>
                                            <td><small><?php echo htmlspecialchars($ap['approval_notes'] ?? '-'); ?></small></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                        <?php if ($canApprove): ?>
                        <form method="POST">
                            <?php echo csrf_input(); ?>
                            <input type="hidden" name="action" value="approve">
                            <input type="hidden" name="tenant_id" value="<?php echo $tenant_id; ?>">
                            <input type="hidden" name="fiscal_year" value="<?php echo $fiscal_year; ?>">
                            <div class="mb-2">
                                <textarea name="approval_notes" class="form-control" rows="2" placeholder="ملاحظات الاعتماد (اختياري)"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary" onclick="return confirm('تأكيد الاعتماد النهائي؟');">
                                <i class="bi bi-patch-check-fill me-1"></i> اعتماد نهائي
                            </button>
                        </form>
                        <?php else: ?>
                        <div class="alert alert-info mb-0">
                            <i class="bi bi-info-circle"></i>
                            يجب إتمام جميع مهام ما بعد الإقفال ومراجعة العينات أولاً.
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="ac-card">
                    <div class="ac-card-body text-center py-5">
                        <i class="bi bi-inbox fs-1 text-muted d-block mb-3"></i>
                        <p class="text-muted">اختر مؤسسة وسنة مالية لعرض تفاصيل المراجعة</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ================================================================ -->
        <!-- TAB: HISTORY (السجل) -->
        <!-- ================================================================ -->
        <?php if ($activeTab === 'history'): ?>
        <div class="ac-card">
            <div class="ac-card-header">
                <h5><i class="bi bi-list-ul" style="color: var(--ac-primary);"></i> سجل عمليات الإقفال السنوي</h5>
                <span class="badge bg-primary"><?php echo count($batches); ?> عملية</span>
            </div>
            <div class="ac-card-body p-0">
                <?php if (empty($batches)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                        لا توجد عمليات إقفال سابقة
                    </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-ac">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>المرجع</th>
                                <th>المؤسسة</th>
                                <th>السنة</th>
                                <th>الحالة</th>
                                <th>المنفذ</th>
                                <th>التاريخ</th>
                                <th>صافي الربح</th>
                                <th>إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($batches as $b): ?>
                            <?php
                            $bResult = json_decode((string) ($b['final_result'] ?? '{}'), true);
                            $bNetProfit = (float) ($bResult['net_profit'] ?? 0);
                            $bNotificationAt = ($bResult['completion_notification_sent_at'] ?? $bResult['rollback_notification_sent_at'] ?? null);
                            ?>
                            <tr>
                                <td><?php echo $b['id']; ?></td>
                                <td><code><?php echo htmlspecialchars(annual_closing_batch_reference($b['batch_uuid'] ?? null, (int) ($b['id'] ?? 0))); ?></code></td>
                                <td><strong><?php echo htmlspecialchars($b['tenant_name'] ?? '-'); ?></strong></td>
                                <td><?php echo $b['fiscal_year'] ?? '-'; ?></td>
                                <td><?php echo get_status_badge($b['status'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($b['executor_name'] ?? '-'); ?></td>
                                <td class="small"><?php echo isset($b['executed_at']) ? date('Y-m-d H:i', strtotime($b['executed_at'])) : '-'; ?></td>
                                <td class="fw-bold <?php echo $bNetProfit >= 0 ? 'text-success' : 'text-danger'; ?>"><?php echo format_amount($bNetProfit); ?></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <?php if ($b['tenant_id'] && $b['fiscal_year']): ?>
                                        <a href="?tab=review&tenant_id=<?php echo $b['tenant_id']; ?>&fiscal_year=<?php echo $b['fiscal_year']; ?>" class="btn btn-sm btn-outline-info" title="تفاصيل"><i class="bi bi-eye"></i></a>
                                        <a href="?tab=execute&tenant_id=<?php echo $b['tenant_id']; ?>&fiscal_year=<?php echo $b['fiscal_year']; ?>" class="btn btn-sm btn-outline-primary" title="فتح في التنفيذ"><i class="bi bi-arrow-up-right"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ================================================================ -->
        <!-- TAB: ANALYTICS (التحليلات) -->
        <!-- ================================================================ -->
        <?php if ($activeTab === 'analytics'): ?>
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-6">
                <div class="ac-stat" style="--bg-from: #6366f1; --bg-to: #8b5cf6;">
                    <div class="ac-stat-icon"><i class="bi bi-boxes"></i></div>
                    <div class="ac-stat-value"><?php echo $analytics['total_batches']; ?></div>
                    <div class="ac-stat-label">إجمالي الدُفعات</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="ac-stat" style="--bg-from: #10b981; --bg-to: #34d399;">
                    <div class="ac-stat-icon"><i class="bi bi-check-circle"></i></div>
                    <div class="ac-stat-value"><?php echo $analytics['success_rate']; ?>%</div>
                    <div class="ac-stat-label">معدل النجاح</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="ac-stat" style="--bg-from: #f59e0b; --bg-to: #fbbf24;">
                    <div class="ac-stat-icon"><i class="bi bi-cash-stack"></i></div>
                    <div class="ac-stat-value"><?php echo format_amount((float) $totalNetProfit); ?></div>
                    <div class="ac-stat-label">صافي الأرباح</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="ac-stat" style="--bg-from: #06b6d4; --bg-to: #22d3ee;">
                    <div class="ac-stat-icon"><i class="bi bi-building"></i></div>
                    <div class="ac-stat-value"><?php echo count($tenants); ?></div>
                    <div class="ac-stat-label">المؤسسات</div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="ac-card">
                    <div class="ac-card-header">
                        <h5><i class="bi bi-bar-chart" style="color: var(--ac-primary);"></i> توزيع الحالات</h5>
                    </div>
                    <div class="ac-card-body">
                        <?php
                        $statusData = [
                            'approved' => ['label' => 'معتمد', 'count' => $analytics['approved_batches'], 'color' => '#6366f1'],
                            'completed' => ['label' => 'مكتمل', 'count' => $analytics['completed_batches'], 'color' => '#10b981'],
                            'draft' => ['label' => 'مسودة/تجريبي', 'count' => $analytics['draft_batches'], 'color' => '#f59e0b'],
                            'failed' => ['label' => 'فاشل', 'count' => $analytics['failed_batches'], 'color' => '#ef4444'],
                            'rolled_back' => ['label' => 'مردود', 'count' => $analytics['rolled_back'], 'color' => '#64748b'],
                        ];
                        $maxStatus = max(array_column($statusData, 'count')) ?: 1;
                        ?>
                        <?php foreach ($statusData as $sd): ?>
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <span style="width: 100px; font-size: 0.85rem;"><?php echo $sd['label']; ?></span>
                            <div class="progress flex-grow-1 progress-thin">
                                <div class="progress-bar" role="progressbar"
                                     style="width: <?php echo ($sd['count'] / $maxStatus) * 100; ?>%; background: <?php echo $sd['color']; ?>;"
                                     aria-valuenow="<?php echo $sd['count']; ?>" aria-valuemin="0" aria-valuemax="<?php echo $maxStatus; ?>">
                                </div>
                            </div>
                            <span class="badge bg-light text-dark fw-bold"><?php echo $sd['count']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="ac-card">
                    <div class="ac-card-header">
                        <h5><i class="bi bi-calendar-range" style="color: var(--ac-success);"></i> التوزيع السنوي</h5>
                    </div>
                    <div class="ac-card-body">
                        <?php if (empty($yearDistribution)): ?>
                            <div class="text-center py-4 text-muted">لا توجد بيانات</div>
                        <?php else: ?>
                            <?php $maxYr = max($yearDistribution) ?: 1; ?>
                            <?php foreach ($yearDistribution as $year => $count): ?>
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <span class="fw-bold" style="min-width: 60px;"><?php echo $year; ?></span>
                                <div class="progress flex-grow-1 progress-thin">
                                    <div class="progress-bar" role="progressbar"
                                         style="width: <?php echo ($count / $maxYr) * 100; ?>%; background: linear-gradient(90deg, #10b981, #34d399);"
                                         aria-valuenow="<?php echo $count; ?>" aria-valuemin="0" aria-valuemax="<?php echo $maxYr; ?>">
                                    </div>
                                </div>
                                <span class="badge bg-light text-dark fw-bold"><?php echo $count; ?></span>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="ac-card mt-3">
            <div class="ac-card-header">
                <h5><i class="bi bi-clock-history" style="color: var(--ac-info);"></i> سجل الإقفالات التفصيلي</h5>
            </div>
            <div class="ac-card-body p-0">
                <div class="table-responsive">
                    <table class="table table-ac">
                        <thead>
                            <tr>
                                <th>السنة</th>
                                <th>المؤسسة</th>
                                <th>الحالة</th>
                                <th>صافي الربح</th>
                                <th>إجمالي الإيرادات</th>
                                <th>إجمالي المصروفات</th>
                                <th>الأصول</th>
                                <th>الخصوم</th>
                                <th>تاريخ التنفيذ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($batches as $b): ?>
                            <?php
                            $br = json_decode((string) ($b['final_result'] ?? '{}'), true);
                            $reports = $br['unified_reports'] ?? [];
                            $is_stmt = $reports['income_statement'] ?? [];
                            $bs = $reports['balance_sheet'] ?? [];
                            ?>
                            <tr>
                                <td class="fw-bold"><?php echo $b['fiscal_year'] ?? '-'; ?></td>
                                <td><?php echo htmlspecialchars($b['tenant_name'] ?? '-'); ?></td>
                                <td><?php echo get_status_badge($b['status'] ?? ''); ?></td>
                                <td class="fw-bold <?php echo ((float)($br['net_profit'] ?? 0)) >= 0 ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo format_amount((float)($br['net_profit'] ?? 0)); ?>
                                </td>
                                <td><?php echo format_amount((float)($is_stmt['revenue'] ?? 0)); ?></td>
                                <td><?php echo format_amount((float)($is_stmt['expenses'] ?? 0)); ?></td>
                                <td><?php echo format_amount((float)($bs['assets'] ?? 0)); ?></td>
                                <td><?php echo format_amount((float)($bs['liabilities'] ?? 0)); ?></td>
                                <td class="small"><?php echo isset($b['executed_at']) ? date('Y-m-d', strtotime($b['executed_at'])) : '-'; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ================================================================ -->
        <!-- الفترات المقفلة (تظهر في كل التبويبات) -->
        <!-- ================================================================ -->
        <?php if ($activeTab !== 'dashboard' && $activeTab !== 'analytics'): ?>
        <div class="ac-card mt-3">
            <div class="ac-card-header">
                <h5><i class="bi bi-lock" style="color: var(--ac-warning);"></i> الفترات المقفلة</h5>
                <span class="badge bg-secondary"><?php echo count($period_locks); ?></span>
            </div>
            <div class="ac-card-body">
                <?php if (empty($period_locks)): ?>
                    <p class="text-muted mb-0">لا توجد فترات مقفلة</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-ac table-sm">
                            <thead>
                                <tr><th>المؤسسة</th><th>السنة</th><th>النوع</th><th>الحالة</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($period_locks as $lock): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($lock['tenant_name'] ?? '-'); ?></td>
                                    <td><?php echo $lock['fiscal_year'] ?? '-'; ?></td>
                                    <td><?php echo htmlspecialchars($lock['period_type'] ?? '-'); ?></td>
                                    <td>
                                        <?php if ($lock['is_locked'] ?? false): ?>
                                            <span class="badge bg-danger"><i class="bi bi-lock-fill"></i> مقفول</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><i class="bi bi-unlock-fill"></i> مفتوح</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Dark mode toggle support
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('car_detailing_theme');
            if (savedTheme === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        });
    </script>
</body>
</html>


