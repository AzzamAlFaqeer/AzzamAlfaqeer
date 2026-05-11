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
                'period_name' => sprintf('ظپطھط±ط© ط´ظ‡ط± %02d/%04d', $sm, $sy),
                'start_date' => $startDate,
                'end_date' => $endDate,
            ];
        }
        return $periods;
    }

    if ($periodType === 'quarterly') {
        $quarterNames = [1 => 'ط§ظ„ط±ط¨ط¹ ط§ظ„ط£ظˆظ„', 2 => 'ط§ظ„ط±ط¨ط¹ ط§ظ„ط«ط§ظ†ظٹ', 3 => 'ط§ظ„ط±ط¨ط¹ ط§ظ„ط«ط§ظ„ط«', 4 => 'ط§ظ„ط±ط¨ط¹ ط§ظ„ط±ط§ط¨ط¹'];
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
        $halfNames = [1 => 'ط§ظ„ظ†طµظپ ط§ظ„ط£ظˆظ„', 2 => 'ط§ظ„ظ†طµظپ ط§ظ„ط«ط§ظ†ظٹ'];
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
        'period_name' => 'ط§ظ„ط³ظ†ط© ط§ظ„ظ…ط§ظ„ظٹط© ' . $fiscalYear,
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
        throw new RuntimeException("ط§ظ„ط³ظ†ط© ط§ظ„ظ…ط§ظ„ظٹط© {$nextFiscalYear} ظ…ظ‚ظپظ„ط© ظˆظ„ط§ ظٹظ…ظƒظ† طھط±ط­ظٹظ„ ط§ظ„ط£ط±طµط¯ط© ط§ظ„ط§ظپطھطھط§ط­ظٹط©.");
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
            'line_description' => 'ط±طµظٹط¯ ط§ظپطھطھط§ط­ظٹ ظ…ط±ط­ظ„',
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
        throw new RuntimeException('ظپط´ظ„ طھط±ط­ظٹظ„ ط§ظ„ط£ط±طµط¯ط© ط§ظ„ط§ظپطھطھط§ط­ظٹط©: ط§ظ„ط±طµظٹط¯ ط§ظ„ط§ظپطھطھط§ط­ظٹ ط؛ظٹط± ظ…طھظˆط§ط²ظ†.');
    }

    $description = "طھط±ط­ظٹظ„ ط£ط±طµط¯ط© ط§ظپطھطھط§ط­ظٹط© ظ„ظ„ط³ظ†ط© {$nextFiscalYear} ظ…ظ† ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ط© {$fiscalYear}";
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
        throw new RuntimeException("ظ„ط§ طھظˆط¬ط¯ ط³ط·ظˆط± ظ„ظ„ظ‚ظٹط¯ ط±ظ‚ظ… {$sourceEntryId}.");
    }

    $reverseStmt = $pdo->prepare("
        INSERT INTO journal_entries
        (tenant_id, entry_date, description, total_debit, total_credit, created_by, reversal_of_entry_id)
        VALUES (?, NOW(), ?, 0, 0, ?, ?)
        RETURNING id
    ");
    $reverseStmt->execute([
        $tenantId,
        $description . ' - ط§ظ„ط³ط¨ط¨: ' . $reason,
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
            'ط¹ظƒط³: ' . (string) ($line['line_description'] ?? ''),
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
            'message' => 'ظ„ط§ ظٹظˆط¬ط¯ ظ‚ظٹط¯ ط§ظپطھطھط§ط­ظٹ ظ…ط±طھط¨ط· ط¨ظ‡ط°ظ‡ ط§ظ„ط¯ظپط¹ط©.',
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
        return ['closed' => 0, 'entries' => [], 'message' => 'ط¬ط¯ظˆظ„ ظ…ط±ط§ظƒط² ط§ظ„طھظƒظ„ظپط© ط؛ظٹط± ظ…ظˆط¬ظˆط¯'];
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
        return ['closed' => 0, 'entries' => [], 'message' => 'ظ„ط§ طھظˆط¬ط¯ ظ…ط±ط§ظƒط² طھظƒظ„ظپط© ط¨ط£ط±طµط¯ط©'];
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
            VALUES (?, '4000', 'ط¥ظ‚ظپط§ظ„ ظ…ط±ط§ظƒط² ط§ظ„طھظƒظ„ظپط©', 'expense', 1) RETURNING id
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
        return ['closed' => 0, 'entries' => [], 'message' => 'ظ„ط§ طھظˆط¬ط¯ ط£ط±طµط¯ط©éœ€è¦پè؟›è،Œ ط¥ظ‚ظپط§ظ„'];
    }

    if (abs($totalDebit - $totalCredit) >= 0.01) {
        throw new RuntimeException('ظپط´ظ„ ط¥ظ‚ظپط§ظ„ ظ…ط±ط§ظƒط² ط§ظ„طھظƒظ„ظپط©: ط§ظ„ظ‚ظٹط¯ ط؛ظٹط± ظ…طھظˆط§ط²ظ†');
    }

    $entryDate = (new DateTimeImmutable($fiscalEndExclusive))
        ->modify('-1 second')
        ->format('Y-m-d H:i:s');
    $stmt = $pdo->prepare("
        INSERT INTO journal_entries
        (tenant_id, entry_date, reference_type, reference_id, description, total_debit, total_credit, created_by)
        VALUES (?, ?, 'cost_center_closing', ?, 'ط¥ظ‚ظپط§ظ„ ظ…ط±ط§ظƒط² ط§ظ„طھظƒظ„ظپط© ظ„ظ„ط³ظ†ط© ط§ظ„ظ…ط§ظ„ظٹط© ' || ?, ?, ?, ?)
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
            'ط¥ظ‚ظپط§ظ„ ظ…ط±ظƒط² طھظƒظ„ظپط©: ' . $item['cost_center_name'],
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
        'message' => 'طھظ… ط¥ظ‚ظپط§ظ„ ' . count($closedEntries) . ' ظ…ط±ظƒط² طھظƒظ„ظپط© ط¨ظ†ط¬ط§ط­'
    ];
}

function annual_closing_close_branches(PDO $pdo, int $tenantId, int $fiscalYear, int $batchId): array
{
    if (!annual_closing_table_exists($pdo, 'branches')) {
        return ['closed' => 0, 'entries' => [], 'message' => 'ط¬ط¯ظˆظ„ ط§ظ„ظپط±ظˆط¹ ط؛ظٹط± ظ…ظˆط¬ظˆط¯'];
    }

    if (!annual_closing_column_exists($pdo, 'journal_entry_lines', 'branch_id')) {
        return ['closed' => 0, 'entries' => [], 'message' => 'ط¹ظ…ظˆط¯ branch_id ط؛ظٹط± ظ…ظˆط¬ظˆط¯ ظپظٹ ظ‚ظٹظˆط¯ ط§ظ„ظٹظˆظ…ظٹط©'];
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
        return ['closed' => 0, 'entries' => [], 'message' => 'ظ„ط§ طھظˆط¬ط¯ ظپط±ظˆط¹ ط¨ط£ط±طµط¯ط©'];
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
            VALUES (?, '5000', 'ط¥ظ‚ظپط§ظ„ ط§ظ„ظپط±ظˆط¹', 'expense', 1) RETURNING id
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
        return ['closed' => 0, 'entries' => [], 'message' => 'ظ„ط§ طھظˆط¬ط¯ ط£ط±طµط¯ط©éœ€è¦پè؟›è،Œ ط¥ظ‚ظپط§ظ„'];
    }

    if (abs($totalDebit - $totalCredit) >= 0.01) {
        throw new RuntimeException('ظپط´ظ„ ط¥ظ‚ظپط§ظ„ ط§ظ„ظپط±ظˆط¹: ط§ظ„ظ‚ظٹط¯ ط؛ظٹط± ظ…طھظˆط§ط²ظ†');
    }

    $entryDate = (new DateTimeImmutable($fiscalEndExclusive))
        ->modify('-1 second')
        ->format('Y-m-d H:i:s');
    $stmt = $pdo->prepare("
        INSERT INTO journal_entries
        (tenant_id, entry_date, reference_type, reference_id, description, total_debit, total_credit, created_by)
        VALUES (?, ?, 'branch_closing', ?, 'ط¥ظ‚ظپط§ظ„ ط§ظ„ظپط±ظˆط¹ ظ„ظ„ط³ظ†ط© ط§ظ„ظ…ط§ظ„ظٹط© ' || ?, ?, ?, ?)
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
            'ط¥ظ‚ظپط§ظ„ ظپط±ط¹: ' . $item['branch_name'],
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
        'message' => 'طھظ… ط¥ظ‚ظپط§ظ„ ' . count($closedEntries) . ' ظپط±ط¹ ط¨ظ†ط¬ط§ط­'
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
            OR account_name ILIKE '%ظ†ظ‚ط¯%'
            OR account_name ILIKE '%طµظ†ط¯ظˆظ‚%'
            OR account_name ILIKE '%ط¨ظ†ظƒ%'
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
    return $stmt->fetchColumn() ?: 'ط؛ظٹط± ظ…ط¹ط±ظˆظپ';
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
    $requiredCount = annual_closing_required_sample_count_from_lines(0);
    $bounds = annual_closing_get_fiscal_bounds($pdo, $tenantId, $fiscalYear);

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
        ['post_close_backup', 'ظ†ط³ط®ط© ط§ط­طھظٹط§ط·ظٹط© ط¨ط¹ط¯ ط§ظ„ط¥ظ‚ظپط§ظ„', true],
        ['test_copy', 'ط¥ظ†ط´ط§ط، ظ†ط³ط®ط© ط§ط®طھط¨ط§ط±', true],
        ['sample_review', 'ظ…ط±ط§ط¬ط¹ط© ط§ظ„ط¹ظٹظ†ط§طھ', true],
        ['uat', 'ط§ط®طھط¨ط§ط± ظ‚ط¨ظˆظ„ ط§ظ„ط£ط¹ظ…ط§ظ„ (UAT)', true],
        ['final_approval', 'ط§ظ„ط§ط¹طھظ…ط§ط¯ ط§ظ„ظ†ظ‡ط§ط¦ظٹ ظ„ظ„ظ…ط­ط¶ط±', true],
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
            'name' => 'ظپط­طµ طھظˆط§ط²ظ† ط§ظ„ظٹظˆظ…ظٹط©',
            'severity' => 'critical',
            'passed' => $isBalanced,
            'details' => [
                'ط¥ط¬ظ…ط§ظ„ظٹ ط§ظ„ظ…ط¯ظٹظ†' => number_format($debit, 2),
                'ط¥ط¬ظ…ط§ظ„ظٹ ط§ظ„ط¯ط§ط¦ظ†' => number_format($credit, 2),
                'ط§ظ„ظپط±ظ‚' => number_format($diff, 2),
                'ط¹ط¯ط¯ ط§ظ„ظ‚ظٹظˆط¯' => (int) ($totals['entry_count'] ?? 0),
            ],
            'message' => $isBalanced
                ? 'ط§ظ„ظٹظˆظ…ظٹط© ظ…طھظˆط§ط²ظ†ط© ط¨ط§ظ„ظƒط§ظ…ظ„'
                : 'ط§ظ„ظٹظˆظ…ظٹط© ط؛ظٹط± ظ…طھظˆط§ط²ظ†ط© - ط§ظ„ظپط±ظ‚: ' . number_format($diff, 2),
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
            'name' => 'ظپط­طµ ط§ظ„ظ‚ظٹظˆط¯ ط؛ظٹط± ط§ظ„ظ…طھظˆط§ط²ظ†ط©',
            'severity' => 'critical',
            'passed' => empty($unbalanced),
            'count' => count($unbalanced),
            'details' => $unbalanced,
            'message' => empty($unbalanced)
                ? 'ط¬ظ…ظٹط¹ ط§ظ„ظ‚ظٹظˆط¯ ظ…طھظˆط§ط²ظ†ط©'
                : 'ظٹظˆط¬ط¯ ' . count($unbalanced) . ' ظ‚ظٹط¯ ط؛ظٹط± ظ…طھظˆط§ط²ظ†',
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
            $pendingChecks['ط§ظ„ظپظˆط§طھظٹط± ط؛ظٹط± ط§ظ„ظ…ظڈط±ط­ظ‘ظ„ط©'] = (int) $stmt->fetchColumn();
        }

        if (annual_closing_table_exists($pdo, 'purchases')) {
            $hasStatus = annual_closing_column_exists($pdo, 'purchases', 'status');
            $sql = "SELECT COUNT(*) FROM purchases WHERE tenant_id = ? AND DATE(purchase_date) >= ? AND DATE(purchase_date) < ?";
            if ($hasStatus) {
                $sql .= " AND status != 'posted'";
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$tenantId, $fiscalStart, $nextFiscalStart]);
            $pendingChecks['ط·ظ„ط¨ط§طھ ط§ظ„ط´ط±ط§ط، ط؛ظٹط± ط§ظ„ظ…ظڈط±ط­ظ‘ظ„ط©'] = (int) $stmt->fetchColumn();
        }

        $hasPending = array_sum($pendingChecks) > 0;

        $results['checks'][] = [
            'name' => 'ظپط­طµ ط§ظ„ظ‚ظٹظˆط¯ ط§ظ„ظ…ط¹ظ„ظ‚ط©',
            'severity' => 'warning',
            'passed' => !$hasPending,
            'details' => $pendingChecks,
            'message' => $hasPending
                ? 'ظٹظˆط¬ط¯ ظ‚ظٹظˆط¯ ظ…ط¹ظ„ظ‚ط© طھط­طھط§ط¬ طھط±ط­ظٹظ„: ' . json_encode($pendingChecks, JSON_UNESCAPED_UNICODE)
                : 'ظ„ط§ طھظˆط¬ط¯ ظ‚ظٹظˆط¯ ظ…ط¹ظ„ظ‚ط©',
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
                   OR a.account_name ILIKE '%طµظ†ط¯ظˆظ‚%' OR a.account_name ILIKE '%ظ†ظ‚ط¯%'
                   OR a.account_name ILIKE '%ط¨ظ†ظƒ%' OR a.account_name ILIKE '%cash%'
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
            'name' => 'ظپط­طµ ط£ط±طµط¯ط© ط§ظ„طµظ†ط¯ظˆظ‚ ظˆط§ظ„ط¨ظ†ظˆظƒ',
            'severity' => 'info',
            'passed' => true,
            'details' => [
                'ط¹ط¯ط¯ ط­ط³ط§ط¨ط§طھ ط§ظ„طµظ†ط¯ظˆظ‚/ط§ظ„ط¨ظ†ظƒ' => count($cashAccounts),
                'ط¥ط¬ظ…ط§ظ„ظٹ ط§ظ„ط£ط±طµط¯ط© ط§ظ„ظ†ظ‚ط¯ظٹط©' => number_format($cashTotal, 2),
                'ط§ظ„ط­ط³ط§ط¨ط§طھ' => $cashAccounts,
            ],
            'message' => 'ط¥ط¬ظ…ط§ظ„ظٹ ط§ظ„ط£ط±طµط¯ط© ط§ظ„ظ†ظ‚ط¯ظٹط©: ' . number_format($cashTotal, 2),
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
            $agingData['ط§ظ„ط°ظ…ظ… ط§ظ„ظ…ط¯ظٹظ†ط© (ط§ظ„ط¹ظ…ظ„ط§ط،)'] = [
                'ط§ظ„ط¹ط¯ط¯' => (int) ($customerData['customer_count'] ?? 0),
                'ط§ظ„ط¥ط¬ظ…ط§ظ„ظٹ' => number_format((float) ($customerData['total_receivable'] ?? 0), 2),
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
            $agingData['ط§ظ„ط°ظ…ظ… ط§ظ„ط¯ط§ط¦ظ†ط© (ط§ظ„ظ…ظˆط±ط¯ظٹظ†)'] = [
                'ط§ظ„ط¹ط¯ط¯' => (int) ($supplierData['supplier_count'] ?? 0),
                'ط§ظ„ط¥ط¬ظ…ط§ظ„ظٹ' => number_format((float) ($supplierData['total_payable'] ?? 0), 2),
            ];
        }

        $results['checks'][] = [
            'name' => 'ظپط­طµ ط£ط±طµط¯ط© ط§ظ„ط¹ظ…ظ„ط§ط، ظˆط§ظ„ظ…ظˆط±ط¯ظٹظ†',
            'severity' => 'info',
            'passed' => true,
            'details' => $agingData,
            'message' => 'طھظ… ط¬ظ„ط¨ ط£ط±طµط¯ط© ط§ظ„ط¹ظ…ظ„ط§ط، ظˆط§ظ„ظ…ظˆط±ط¯ظٹظ† ط¨ظ†ط¬ط§ط­',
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
            'name' => 'ظپط­طµ ط§ظƒطھظ…ط§ظ„ ط§ظ„ط­ط³ط§ط¨ط§طھ',
            'severity' => $hasRevenue ? 'info' : 'warning',
            'passed' => $hasRevenue,
            'details' => [
                'ط­ط³ط§ط¨ط§طھ ط§ظ„ظ…ظٹط²ط§ظ†ظٹط©' => $balanceAccountCount,
                'ط­ط³ط§ط¨ط§طھ ط§ظ„ط¥ظٹط±ط§ط¯ط§طھ/ط§ظ„ظ…طµط±ظˆظپط§طھ' => $plAccountCount,
            ],
            'message' => $hasRevenue
                ? 'ظٹظˆط¬ط¯ ' . $plAccountCount . ' ط­ط³ط§ط¨ ط¥ظٹط±ط§ط¯ط§طھ/ظ…طµط±ظˆظپط§طھ'
                : 'طھط­ط°ظٹط±: ظ„ط§ طھظˆط¬ط¯ ط­ط³ط§ط¨ط§طھ ط¥ظٹط±ط§ط¯ط§طھ/ظ…طµط±ظˆظپط§طھ',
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

    $checkJournalBalance();
    $checkUnbalancedEntries();
    $checkPendingEntries();
    $checkCashBankReconciliation();
    $checkCustomerSupplierBalances();
    $checkAccountCompleteness();
    $checkFiscalYearEntries();

    return $results;
}

$page_title = 'ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ظˆظٹ';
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

if ($tenant_id && $fiscal_year) {
    fiscal_schema_activate_for_year($pdo, $tenant_id, $fiscal_year);
}

try {
    $tenants = annual_closing_get_tenants($pdo);
    $batches = annual_closing_get_all_batches($pdo);
    $period_locks = annual_closing_get_period_locks($pdo);

    if ($action === 'check' && $tenant_id && $fiscal_year) {
        $latest_batch = annual_closing_get_latest_batch($pdo, $tenant_id, $fiscal_year);
        $is_locked = annual_closing_check_period_locked($pdo, $tenant_id, $fiscal_year);
        $can_insert = annual_closing_can_insert_for_period($pdo, $tenant_id, $fiscal_year);
    }

    if ($action === 'pre_validate' && $tenant_id && $fiscal_year) {
    $preValidation = annual_closing_run_pre_close_validation($pdo, $tenant_id, $fiscal_year);
    $_SESSION['pre_validation_result'] = $preValidation;
    if ($preValidation['passed']) {
        $success_message = 'ظ†ط¬ط­ ظپط­طµ ظ…ط§ ظ‚ط¨ظ„ ط§ظ„ط¥ظ‚ظپط§ظ„ - ظ„ط§ طھظˆط¬ط¯ ظ…ط´ط§ظƒظ„ ط­ط±ط¬ط©.';
    } else {
        $error_message = 'ظپط´ظ„ ط§ظ„ظپط­طµ: ' . $preValidation['critical_issues'] . ' ظ…ط´ظƒظ„ط© ط­ط±ط¬ط© ظˆ' . $preValidation['warnings'] . ' طھط­ط°ظٹط±.';
    }
    $action = 'list';
}

if ($action === 'dry_run' && $tenant_id && $fiscal_year) {
        if (!annual_closing_can_insert_for_period($pdo, $tenant_id, $fiscal_year)) {
            $error_message = 'ط§ظ„ط³ظ†ط© ط§ظ„ظ…ط§ظ„ظٹط© ظ…ظ‚ظپظ„ط© ظˆظ„ط§ ظٹظ…ظƒظ† طھظ†ظپظٹط° ط§ظ„ط¥ظ‚ظپط§ظ„.';
        } else {
            $bounds = annual_closing_get_fiscal_bounds($pdo, $tenant_id, $fiscal_year);
            $dryRunResult = [
                'status' => 'success',
                'message' => 'طھظ… طھظ†ظپظٹط° Dry Run ط¨ظ†ط¬ط§ط­',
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
                $dryRunResult['warnings'][] = 'ط§ظ„ظٹظˆظ…ظٹط© ط؛ظٹط± ظ…طھظˆط§ط²ظ†ط© - ظٹط±ط¬ظ‰ ط§ظ„ظ…ط±ط§ط¬ط¹ط©';
            }

            if (count($revenueAccounts) === 0 && count($expenseAccounts) === 0) {
                $dryRunResult['warnings'][] = 'ظ„ط§ طھظˆط¬ط¯ ط­ط³ط§ط¨ط§طھ ط¥ظٹط±ط§ط¯ط§طھ/ظ…طµط±ظˆظپط§طھ طھط­طھط§ط¬ ط¥ظ‚ظپط§ظ„ط§ظ‹ ظپظٹ ظ‡ط°ظ‡ ط§ظ„ط³ظ†ط©';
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
                ['validate_period', 'ط§ظ„طھط­ظ‚ظ‚ ظ…ظ† ط§ظ„ظپطھط±ط©', 1],
                ['check_journal_balances', 'ط§ظ„طھط­ظ‚ظ‚ ظ…ظ† طھظˆط§ط²ظ† ط§ظ„ظٹظˆظ…ظٹط©', 2],
                ['calculate_balances', 'ط§ط­طھط³ط§ط¨ ط§ظ„ط£ط±طµط¯ط©', 3],
                ['generate_entries', 'طھظˆظ„ظٹط¯ ظ‚ظٹظˆط¯ ط§ظ„ط¥ظ‚ظپط§ظ„', 4],
            ];

            foreach ($steps as $step) {
                $stmt = $pdo->prepare("
                    INSERT INTO annual_closing_steps (batch_id, step_name, step_order, status, executed_at)
                    VALUES (?, ?, ?, 'success', NOW())
                ");
                $stmt->execute([$batchId, $step[0], $step[2]]);
            }

            $success_message = $existingBatch
                ? "طھظ… طھط­ط¯ظٹط« ظ†طھظٹط¬ط© Dry Run ط¨ظ†ط¬ط§ط­ (ط§ظ„ظ…ط±ط¬ط¹: {$batchRef})"
                : "طھظ… طھظ†ظپظٹط° Dry Run ط¨ظ†ط¬ط§ط­ - ط§ظ„ظ…ط±ط¬ط¹: {$batchRef}";
        }
    }

    if ($action === 'execute' && $tenant_id && $fiscal_year) {
        if (!annual_closing_can_insert_for_period($pdo, $tenant_id, $fiscal_year)) {
            $error_message = 'ط§ظ„ط³ظ†ط© ط§ظ„ظ…ط§ظ„ظٹط© ظ…ظ‚ظپظ„ط© ظ…ط³ط¨ظ‚ط§ظ‹.';
        } else {
            $preValidation = annual_closing_run_pre_close_validation($pdo, $tenant_id, $fiscal_year);
            if (!(bool) ($preValidation['passed'] ?? false)) {
                $_SESSION['pre_validation_result'] = $preValidation;
                $error_message = 'ظپط´ظ„ ظپط­طµ ظ…ط§ ظ‚ط¨ظ„ ط§ظ„ط¥ظ‚ظپط§ظ„. ظ„ط§ ظٹظ…ظƒظ† ط§ظ„طھظ†ظپظٹط° ظ‚ط¨ظ„ ظ…ط¹ط§ظ„ط¬ط© ط§ظ„ظ…ط´ط§ظƒظ„ ط§ظ„ط­ط±ط¬ط©.';
                $action = 'list';
            } else {
            $batchId = null;
            $batchUuid = '';
            $temporaryLockSet = false;
            try {
                // ظ‚ظپظ„ ظ…ط¤ظ‚طھ ط£ط«ظ†ط§ط، ط§ظ„طھظ†ظپظٹط° ظ„ظ…ظ†ط¹ ط£ظٹ ط¥ط¯ط®ط§ظ„ط§طھ ظ…طھط²ط§ظ…ظ†ط© ط¹ظ„ظ‰ ظ†ظپط³ ط§ظ„ط³ظ†ط©.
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
                    throw new RuntimeException('طھظ… طھظ†ظپظٹط° ط§ظ„ط¥ظ‚ظپط§ظ„ ظ…ط³ط¨ظ‚ط§ظ‹ ظ„ظ‡ط°ظ‡ ط§ظ„ط³ظ†ط©.');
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
                        VALUES (?, '3000', 'ط§ظ„ط£ط±ط¨ط§ط­ ط§ظ„ظ…ط¨ظ‚ط§ط©', 'equity', 1) RETURNING id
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
                $description = "ط¥ظ‚ظپط§ظ„ ط³ظ†ظˆظٹ ظ„ظ„ط³ظ†ط© {$fiscal_year} - طµط§ظپظٹ ط§ظ„ط±ط¨ط­: " . number_format($netProfit, 2);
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
                        // ط§ظ„ط¥ظٹط±ط§ط¯ط§طھ ط·ط¨ظٹط¹طھظ‡ط§ ط¯ط§ط¦ظ†ط› ظپظٹ ط§ظ„ط±طµظٹط¯ ط§ظ„ط·ط¨ظٹط¹ظٹ ظٹظƒظˆظ† balance ط³ط§ظ„ط¨ط§ظ‹.
                        if ($balance < 0) {
                            $lineDebit = abs($balance);
                        } elseif ($balance > 0) {
                            $lineCredit = $balance;
                        }
                    } else {
                        // ط§ظ„ظ…طµط±ظˆظپط§طھ ط·ط¨ظٹط¹طھظ‡ط§ ظ…ط¯ظٹظ†ط› ظپظٹ ط§ظ„ط±طµظٹط¯ ط§ظ„ط·ط¨ظٹط¹ظٹ ظٹظƒظˆظ† balance ظ…ظˆط¬ط¨ط§ظ‹.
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
                        $stmt->execute([$tenant_id, $entryId, $accountId, $accountType === 'revenue' ? "ط¥ظ‚ظپط§ظ„ ط¥ظٹط±ط§ط¯ط§طھ" : "ط¥ظ‚ظپط§ظ„ ظ…طµط±ظˆظپط§طھ", $lineDebit, $lineCredit]);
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
                            VALUES (?, ?, ?, 'طھط±ط­ظٹظ„ طµط§ظپظٹ ط§ظ„ط±ط¨ط­', 0, ?)
                        ");
                        $stmt->execute([$tenant_id, $entryId, $retainedEarningsAccountId, $profitBeforeRetained]);
                    } else {
                        $stmt = $pdo->prepare("
                            INSERT INTO journal_entry_lines
                            (tenant_id, journal_entry_id, account_id, line_description, debit, credit)
                            VALUES (?, ?, ?, 'طھط±ط­ظٹظ„ طµط§ظپظٹ ط§ظ„ط®ط³ط§ط±ط©', ?, 0)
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
                    'ط¥طھظ…ط§ظ… ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ظˆظٹ',
                    "طھظ… ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ط© {$fiscal_year} ظ„ظ„ظ…ط¤ط³ط³ط© {$tenant_id} ط¨ظ†ط¬ط§ط­. ط§ظ„ظ…ط±ط¬ط¹ {$batchRef}"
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
                    ['validate_period', 'ط§ظ„طھط­ظ‚ظ‚ ظ…ظ† ط§ظ„ظپطھط±ط©', 1],
                    ['close_revenue_accounts', 'ط¥ظ‚ظپط§ظ„ ط­ط³ط§ط¨ط§طھ ط§ظ„ط¥ظٹط±ط§ط¯ط§طھ', 2],
                    ['close_expense_accounts', 'ط¥ظ‚ظپط§ظ„ ط­ط³ط§ط¨ط§طھ ط§ظ„ظ…طµط±ظˆظپط§طھ', 3],
                    ['transfer_net_profit', 'طھط±ط­ظٹظ„ طµط§ظپظٹ ط§ظ„ط±ط¨ط­', 4],
                    ['close_cost_centers', 'ط¥ظ‚ظپط§ظ„ ظ…ط±ط§ظƒط² ط§ظ„طھظƒظ„ظپط©', 5],
                    ['close_branches', 'ط¥ظ‚ظپط§ظ„ ط§ظ„ظپط±ظˆط¹', 6],
                    ['carry_opening_balances', 'طھط±ط­ظٹظ„ ط§ظ„ط£ط±طµط¯ط© ط§ظ„ط§ظپطھطھط§ط­ظٹط©', 7],
                    ['carry_analytical_openings', 'طھط±ط­ظٹظ„ ط§ظ„ط£ط±طµط¯ط© ط§ظ„ط§ظپطھطھط§ط­ظٹط© ط§ظ„طھط­ظ„ظٹظ„ظٹط©', 8],
                    ['generate_trial_balance', 'ط¥ظ†ط´ط§ط، ظ…ظٹط²ط§ظ†ظٹط© ط§ظ„ظ…ط±ط§ط¬ط¹ط©', 9],
                    ['generate_post_closing_trial_balance', 'ط¥ظ†ط´ط§ط، ظ…ظٹط²ط§ظ†ظٹط© ط§ظ„ظ…ط±ط§ط¬ط¹ط© ط¨ط¹ط¯ ط§ظ„ط¥ظ‚ظپط§ظ„', 10],
                    ['lock_quarterly_periods', 'ط¥ظ‚ظپط§ظ„ ط§ظ„ظپطھط±ط§طھ ط§ظ„ط±ط¨ط¹ظٹط©', 11],
                    ['lock_monthly_periods', 'ط¥ظ‚ظپط§ظ„ ط§ظ„ظپطھط±ط§طھ ط§ظ„ط´ظ‡ط±ظٹط©', 12],
                    ['lock_period', 'ظ‚ظپظ„ ط§ظ„ظپطھط±ط© ط§ظ„ط³ظ†ظˆظٹط©', 13],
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
                $success_message = "طھظ… ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ط© ط§ظ„ظ…ط§ظ„ظٹط© {$fiscal_year} ط¨ظ†ط¬ط§ط­ (ط§ظ„ظ…ط±ط¬ط¹: {$batchRef}) - طµط§ظپظٹ ط§ظ„ط±ط¨ط­: " . number_format($netProfit, 2);

                annual_closing_generate_sample_review($pdo, (int) $batchId, $tenant_id, $fiscal_year);
                annual_closing_create_post_close_tasks($pdo, (int) $batchId);

                $auditUserId = annual_closing_created_by_user_id();
                if ($auditUserId !== null) {
                    log_activity(
                        $pdo,
                        'annual_closing_execute',
                        "طھظ†ظپظٹط° ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ظˆظٹ ظ„ظ„ط³ظ†ط© {$fiscal_year}",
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
                        "طھظ†ظپظٹط° ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ظˆظٹ ظ„ظ„ظ…ط¤ط³ط³ط© {$tenant_id} ظ„ظ„ط³ظ†ط© {$fiscal_year} - ط§ظ„ظ…ط±ط¬ط¹ {$batchRef}"
                    );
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
                        'ظپظƒ ظ‚ظپظ„ طھظ„ظ‚ط§ط¦ظٹ ط¨ط³ط¨ط¨ ظپط´ظ„ طھظ†ظپظٹط° ط§ظ„ط¥ظ‚ظپط§ظ„',
                        $tenant_id,
                        $fiscal_year
                    ]);
                }

                $error_message = 'ظپط´ظ„ طھظ†ظپظٹط° ط§ظ„ط¥ظ‚ظپط§ظ„: ' . $e->getMessage();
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
                    'ظپط´ظ„ ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ظˆظٹ',
                    "ظپط´ظ„ طھظ†ظپظٹط° ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ط© {$fiscal_year} ظ„ظ„ظ…ط¤ط³ط³ط© {$tenant_id}. ط§ظ„ط³ط¨ط¨: " . $e->getMessage()
                );
            }
        }
    }

    }

    if ($action === 'rollback' && $tenant_id && $fiscal_year) {
        $rollbackReason = trim((string) ($_POST['reason'] ?? ''));
        if ($rollbackReason === '') {
            $error_message = 'ط³ط¨ط¨ ط§ظ„طھط±ط§ط¬ط¹ ظ…ط·ظ„ظˆط¨.';
        } else {
            $rollbackWindowHours = 48;
            $batch = annual_closing_get_latest_batch($pdo, $tenant_id, $fiscal_year);

            if (!$batch) {
                $error_message = 'ظ„ط§ طھظˆط¬ط¯ ط¹ظ…ظ„ظٹط© ط¥ظ‚ظپط§ظ„ ظ„ظ‡ط°ظ‡ ط§ظ„ط³ظ†ط© ظٹظ…ظƒظ† ط§ظ„طھط±ط§ط¬ط¹ ط¹ظ†ظ‡ط§.';
            } else {
                if ((string) ($batch['status'] ?? '') === 'approved') {
                    $error_message = 'ظ„ط§ ظٹظ…ظƒظ† ط§ظ„طھط±ط§ط¬ط¹ ط¨ط¹ط¯ ط§ظ„ط§ط¹طھظ…ط§ط¯ ط§ظ„ظ†ظ‡ط§ط¦ظٹ.';
                    $action = 'list';
                } elseif ((string) ($batch['status'] ?? '') !== 'completed') {
                    $error_message = 'ظ„ط§ طھظˆط¬ط¯ ط¹ظ…ظ„ظٹط© ط¥ظ‚ظپط§ظ„ ظ…ظƒطھظ…ظ„ط© ظٹظ…ظƒظ† ط§ظ„طھط±ط§ط¬ط¹ ط¹ظ†ظ‡ط§.';
                } else {
                $executedAtTs = isset($batch['executed_at']) ? strtotime((string) $batch['executed_at']) : false;
                if (!$executedAtTs || (time() - $executedAtTs) > ($rollbackWindowHours * 3600)) {
                    $error_message = "ط§ظ†طھظ‡طھ ظ†ط§ظپط°ط© ط§ظ„طھط±ط§ط¬ط¹. ط§ظ„ط­ط¯ ط§ظ„ط£ظ‚طµظ‰ {$rollbackWindowHours} ط³ط§ط¹ط© ظ…ظ† ظˆظ‚طھ ط§ظ„ط¥ظ‚ظپط§ظ„.";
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
                            throw new RuntimeException('طھط¹ط°ط± طھط­ط¯ظٹط¯ ظ‚ظٹط¯ ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ط£طµظ„ظٹ ظ„ظ„طھط±ط§ط¬ط¹.');
                        }

                        $rollbackEntryId = annual_closing_reverse_entry(
                            $pdo,
                            $tenant_id,
                            $originalEntryId,
                            "طھط±ط§ط¬ط¹ ط¹ظ† ظ‚ظٹط¯ ط§ظ„ط¥ظ‚ظپط§ظ„ ظ„ظ„ط³ظ†ط© {$fiscal_year}",
                            $rollbackReason
                        );

                        $rollbackOpeningEntryId = null;
                        $openingEntryId = (int) ($finalResult['opening_entry_id'] ?? 0);
                        if ($openingEntryId > 0) {
                            $rollbackOpeningEntryId = annual_closing_reverse_entry(
                                $pdo,
                                $tenant_id,
                                $openingEntryId,
                                "طھط±ط§ط¬ط¹ ط¹ظ† ظ‚ظٹط¯ ط§ظ„ط£ط±طµط¯ط© ط§ظ„ط§ظپطھطھط§ط­ظٹط© ظ„ظ„ط³ظ†ط© " . ($fiscal_year + 1),
                                $rollbackReason
                            );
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
                            'طھط±ط§ط¬ط¹ ط¹ظ† ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ظˆظٹ',
                            "طھظ… ط§ظ„طھط±ط§ط¬ط¹ ط¹ظ† ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ط© {$fiscal_year} ظ„ظ„ظ…ط¤ط³ط³ط© {$tenant_id}. ط§ظ„ظ…ط±ط¬ط¹ " . annual_closing_batch_reference((string) ($batch['batch_uuid'] ?? ''), (int) ($batch['id'] ?? 0))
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
                        $success_message = "طھظ… ط§ظ„طھط±ط§ط¬ط¹ ط¹ظ† ط§ظ„ط¥ظ‚ظپط§ظ„ ظ„ظ„ط³ظ†ط© {$fiscal_year} ط¨ظ†ط¬ط§ط­.";
                        if ($rollbackOpeningEntryId) {
                            $success_message .= " ظˆطھظ… ط¹ظƒط³ ظ‚ظٹط¯ ط§ظ„ط£ط±طµط¯ط© ط§ظ„ط§ظپطھطھط§ط­ظٹط© ط§ظ„ظ…ط±طھط¨ط·.";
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
                                "طھط±ط§ط¬ط¹ ط¹ظ† ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ظˆظٹ ظ„ظ„ط³ظ†ط© {$fiscal_year}",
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
                                "طھط±ط§ط¬ط¹ ط¹ظ† ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ظˆظٹ ظ„ظ„ظ…ط¤ط³ط³ط© {$tenant_id} ظ„ظ„ط³ظ†ط© {$fiscal_year}"
                            );
                        }
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $error_message = 'ظپط´ظ„ ط§ظ„طھط±ط§ط¬ط¹ ط¹ظ† ط§ظ„ط¥ظ‚ظپط§ظ„: ' . $e->getMessage();
                    }
                }
            }
            }
        }
    }

    if ($action === 'unlock' && $tenant_id && $fiscal_year) {
        $unlockReason = trim((string) ($_POST['reason'] ?? ''));
        if ($unlockReason === '') {
            $error_message = 'ط³ط¨ط¨ ظپطھط­ ط§ظ„ظپطھط±ط© ظ…ط·ظ„ظˆط¨.';
        } else {
            $stmt = $pdo->prepare("
                SELECT id FROM period_locks
                WHERE tenant_id = ? AND fiscal_year = ? AND period_type IN ('yearly', 'annually')
                LIMIT 1
            ");
            $stmt->execute([$tenant_id, $fiscal_year]);
            $periodLockId = (int) $stmt->fetchColumn();

            if ($periodLockId <= 0) {
                $error_message = 'ظ„ط§ طھظˆط¬ط¯ ظپطھط±ط© ظ…ظ‚ظپظ„ط© ظ„ظ‡ط°ظ‡ ط§ظ„ط³ظ†ط© ظ„ط·ظ„ط¨ ظپطھط­ظ‡ط§.';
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
                    $stmt->execute([$tenant_id, $periodLockId, annual_closing_actor_id(), $unlockReason, annual_closing_actor_id(), 'ط§ط¹طھظ…ط§ط¯ ظ…ط¨ط§ط´ط± ظ…ظ† ط§ظ„ط³ظˆط¨ط± ط£ط¯ظ…ظ†']);

                    $pdo->commit();
                    $success_message = 'طھظ… ظپطھط­ ط§ظ„ظپطھط±ط§طھ ط§ظ„ظ…ظ‚ظپظ„ط© ظˆطھط³ط¬ظٹظ„ ط§ظ„ط·ظ„ط¨ ظƒظ…ط¹طھظ…ط¯.';
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error_message = 'ظپط´ظ„ ظپطھط­ ط§ظ„ظپطھط±ط©: ' . $e->getMessage();
                }
            }
        }
    }

    if ($action === 'generate_samples' && $tenant_id && $fiscal_year) {
        $batch = annual_closing_get_latest_batch($pdo, $tenant_id, $fiscal_year);
        if ($batch && ($batch['status'] ?? '') === 'completed') {
            $result = annual_closing_generate_sample_review($pdo, (int) $batch['id'], $tenant_id, $fiscal_year);
            $success_message = "طھظ… طھظˆظ„ظٹط¯ {$result['generated']} ط¹ظٹظ†ط© ظ„ظ„ظ…ط±ط§ط¬ط¹ط©";
        } else {
            $error_message = 'ظ„ط§ طھظˆط¬ط¯ ط¹ظ…ظ„ظٹط© ط¥ظ‚ظپط§ظ„ ظ…ظƒطھظ…ظ„ط© ظ„ظ‡ط°ظ‡ ط§ظ„ط³ظ†ط©';
        }
        $action = 'list';
    }

    if ($action === 'review_sample' && isset($_POST['review_id']) && isset($_POST['is_passed'])) {
        $reviewId = (int) $_POST['review_id'];
        $isPassed = (bool) ($_POST['is_passed'] === '1' || $_POST['is_passed'] === 'true');
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $userId = annual_closing_actor_id();
        annual_closing_update_sample_review($pdo, $reviewId, $isPassed, $notes, $userId);
        $success_message = 'طھظ… طھط­ط¯ظٹط« ظ†طھظٹط¬ط© ط§ظ„ظ…ط±ط§ط¬ط¹ط© ط¨ظ†ط¬ط§ط­';
        $action = 'list';
    }

    if ($action === 'complete_task' && isset($_POST['task_id'])) {
        $taskId = (int) $_POST['task_id'];
        $notes = trim((string) ($_POST['task_notes'] ?? ''));
        $userId = annual_closing_actor_id();
        annual_closing_complete_post_task($pdo, $taskId, $notes, $userId);
        $success_message = 'طھظ… ط¥طھظ…ط§ظ… ط§ظ„ظ…ظ‡ظ…ط© ط¨ظ†ط¬ط§ط­';
        $action = 'list';
    }

    if ($action === 'approve' && $tenant_id && $fiscal_year) {
        $approvalNotes = trim((string) ($_POST['approval_notes'] ?? ''));
        $superAdminId = (int) ($_SESSION['super_admin_id'] ?? 0);
        if ($superAdminId <= 0) {
            $error_message = 'ط¬ظ„ط³ط© ط§ظ„ط³ظˆط¨ط± ط£ط¯ظ…ظ† ط؛ظٹط± طµط§ظ„ط­ط©.';
        } else {
            $batch = annual_closing_get_latest_batch($pdo, $tenant_id, $fiscal_year);
            if (!$batch || !in_array((string) ($batch['status'] ?? ''), ['completed', 'approved'], true)) {
                $error_message = 'ظ„ط§ طھظˆط¬ط¯ ط¹ظ…ظ„ظٹط© ط¥ظ‚ظپط§ظ„ ظ…ظƒطھظ…ظ„ط©.';
            } else {
                $batchDetails = annual_closing_get_batch_with_reviews($pdo, $tenant_id, $fiscal_year);
                if (!annual_closing_can_super_admin_approve($batchDetails)) {
                    $error_message = 'ظ„ط§ ظٹظ…ظƒظ† ط§ظ„ط§ط¹طھظ…ط§ط¯: ط§ظƒظ…ظ„ ظ…ط±ط§ط¬ط¹ط© ط§ظ„ط¹ظٹظ†ط§طھ ظˆط§ظ„ظ…ظ‡ط§ظ… ط£ظˆظ„ط§ظ‹.';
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

                        $success_message = 'طھظ… ط§ظ„ط§ط¹طھظ…ط§ط¯ ط§ظ„ظ†ظ‡ط§ط¦ظٹ ط¨ظ†ط¬ط§ط­. ط±ظ‚ظ… ط§ظ„طھظˆظ‚ظٹط¹: ' . ($approval['signature_hash'] ?? '');
                        if (function_exists('log_super_admin_activity')) {
                            log_super_admin_activity(
                                $superAdminId,
                                'annual_closing_approve',
                                'annual_closing_batch',
                                (int) $batch['id'],
                                (string) $fiscal_year,
                                "ط§ط¹طھظ…ط§ط¯ ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ظˆظٹ ظ„ظ„ط³ظ†ط© {$fiscal_year} - ط§ظ„طھظˆظ‚ظٹط¹: {$approval[signature_hash]}"
                            );
                        }
                    } else {
                        $error_message = 'ظپط´ظ„ طھط³ط¬ظٹظ„ ط§ظ„ط§ط¹طھظ…ط§ط¯.';
                    }
                }
            }
        }
    }

    if ($action === 'batch_details' && $tenant_id && $fiscal_year) {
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
        'draft' => '<span class="badge bg-secondary">ظ…ط³ظˆط¯ط©</span>',
        'dry_run' => '<span class="badge bg-info">طھط¬ط±ظٹط¨ظٹ</span>',
        'executing' => '<span class="badge bg-warning">ظ‚ظٹط¯ ط§ظ„طھظ†ظپظٹط°</span>',
        'completed' => '<span class="badge bg-success">ظ…ظƒطھظ…ظ„</span>',
        'approved' => '<span class="badge bg-primary">ظ…ط¹طھظ…ط¯</span>',
        'failed' => '<span class="badge bg-danger">ظپط´ظ„</span>',
        'rolled_back' => '<span class="badge bg-dark">ظ…ط±ط¯ظˆط¯</span>',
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
        return ['error' => 'ظ„ط§ طھظˆط¬ط¯ ط¹ظ…ظ„ظٹط© ط¥ظ‚ظپط§ظ„ ظ„ظ‡ط°ظ‡ ط§ظ„ط³ظ†ط©'];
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
    <title>طھظ‚ط±ظٹط± ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ظˆظٹ - ' . $fiscalYear . '</title>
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
        <div class="title">طھظ‚ط±ظٹط± ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ظˆظٹ</div>
        <div class="subtitle">' . htmlspecialchars($tenantName) . ' - ط³ظ†ط© ' . $fiscalYear . '</div>
    </div>

    <div class="summary">
        <div class="summary-box">
            <h4>ط§ظ„ظ…ط±ط¬ط¹</h4>
            <div class="value" style="font-size:14px;">' . htmlspecialchars($batchReference) . '</div>
        </div>
        <div class="summary-box">
            <h4>ط§ظ„ط³ظ†ط© ط§ظ„ظ…ط§ظ„ظٹط©</h4>
            <div class="value">' . $fiscalYear . '</div>
        </div>
        <div class="summary-box">
            <h4>ط¥ط¬ظ…ط§ظ„ظٹ ط§ظ„ظ…ط¯ظٹظ†</h4>
            <div class="value">' . number_format($totalDebit, 2) . '</div>
        </div>
        <div class="summary-box">
            <h4>ط¥ط¬ظ…ط§ظ„ظٹ ط§ظ„ط¯ط§ط¦ظ†</h4>
            <div class="value">' . number_format($totalCredit, 2) . '</div>
        </div>
        <div class="summary-box">
            <h4>طµط§ظپظٹ ط§ظ„ط±ط¨ط­/ط§ظ„ط®ط³ط§ط±ط©</h4>
            <div class="value">' . number_format($netProfit, 2) . '</div>
        </div>
    </div>

    <div class="summary">
        <div class="summary-box">
            <h4>ط­ط§ظ„ط© ط§ظ„ط¥ظ‚ظپط§ظ„</h4>
            <div class="value">' . ($batch['status'] ?? '-') . '</div>
        </div>
        <div class="summary-box">
            <h4>ط§ظ„ط­ط§ظ„ط© ط§ظ„ظ…ط­ط§ط³ط¨ظٹط©</h4>
            <div class="value">' . ($isLocked ? '<span class="status-locked">ظ…ظ‚ظپظˆظ„</span>' : '<span class="status-open">ظ…ظپطھظˆط­</span>') . '</div>
        </div>
    </div>

    <h3>ط®ط·ظˆط§طھ ط§ظ„ط¥ظ‚ظپط§ظ„</h3>
    <table>
        <tr>
            <th>ظ…</th>
            <th>ط§ظ„ط®ط·ظˆط©</th>
            <th>ط§ظ„ط­ط§ظ„ط©</th>
            <th>ط§ظ„ظˆظ‚طھ</th>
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
    <h3>ظ…ط·ط§ط¨ظ‚ط© ط§ظ„ط®طھط§ظ…ظٹ ظ…ط¹ ط§ظ„ط§ظپطھطھط§ط­ظٹ ظ„ظ„ط³ظ†ط© ط§ظ„طھط§ظ„ظٹط©</h3>
    <table>
        <tr>
            <th>ط¥ط¬ظ…ط§ظ„ظٹ ط®طھط§ظ…ظٹ (ط§ظ„ط³ظ†ط© ط§ظ„ط­ط§ظ„ظٹط©)</th>
            <th>ط¥ط¬ظ…ط§ظ„ظٹ ط§ظپطھطھط§ط­ظٹ (ط§ظ„ط³ظ†ط© ط§ظ„طھط§ظ„ظٹط©)</th>
            <th>ط§ظ„ظپط±ظ‚</th>
            <th>ط§ظ„ط­ط§ظ„ط©</th>
        </tr>
        <tr>
            <td>' . number_format((float) ($totals['closing'] ?? 0), 2) . '</td>
            <td>' . number_format((float) ($totals['opening'] ?? 0), 2) . '</td>
            <td>' . number_format((float) ($totals['difference'] ?? 0), 2) . '</td>
            <td>' . (!empty($totals['is_match']) ? 'ظ…طھط·ط§ط¨ظ‚' : 'ظٹظˆط¬ط¯ ظپط±ظ‚') . '</td>
        </tr>
    </table>';

        if (!empty($rows)) {
            $html .= '
    <table>
        <tr>
            <th>ط§ظ„ط­ط³ط§ط¨</th>
            <th>ط§ظ„ط±ظ…ط²</th>
            <th>ط®طھط§ظ…ظٹ</th>
            <th>ط§ظپطھطھط§ط­ظٹ</th>
            <th>ط§ظ„ظپط±ظ‚</th>
        </tr>';
            foreach ($rows as $row) {
                $html .= '
        <tr>
            <td>' . htmlspecialchars((string) ($row['account_name'] ?? '-')) . '</td>
            <td>' . htmlspecialchars((string) ($row['account_code'] ?? '-')) . '</td>
            <td>' . number_format((float) ($row['closing_balance'] ?? 0), 2) . '</td>
            <td>' . number_format((float) ($row['opening_balance'] ?? 0), 2) . '</td>
            <td>' . number_format((float) ($row['difference'] ?? 0), 2) . '</td>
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
    <h3>ظ…ظ„ط®طµ ط§ظ„طھظ‚ط§ط±ظٹط± ط§ظ„ظ…ط§ظ„ظٹط© ط§ظ„ظ…ظˆط­ط¯ط©</h3>
    <table>
        <tr>
            <th>ط§ظ„ظ…ط¤ط´ط±</th>
            <th>ط§ظ„ظ‚ظٹظ…ط©</th>
        </tr>
        <tr><td>ط¥ط¬ظ…ط§ظ„ظٹ ط§ظ„ط¥ظٹط±ط§ط¯ط§طھ</td><td>' . number_format((float) ($income['revenue'] ?? 0), 2) . '</td></tr>
        <tr><td>ط¥ط¬ظ…ط§ظ„ظٹ ط§ظ„ظ…طµط±ظˆظپط§طھ</td><td>' . number_format((float) ($income['expenses'] ?? 0), 2) . '</td></tr>
        <tr><td>طµط§ظپظٹ ط§ظ„ط±ط¨ط­</td><td>' . number_format((float) ($income['net_profit'] ?? 0), 2) . '</td></tr>
        <tr><td>ط¥ط¬ظ…ط§ظ„ظٹ ط§ظ„ط£طµظˆظ„</td><td>' . number_format((float) ($balance['assets'] ?? 0), 2) . '</td></tr>
        <tr><td>ط¥ط¬ظ…ط§ظ„ظٹ ط§ظ„ط®طµظˆظ…</td><td>' . number_format((float) ($balance['liabilities'] ?? 0), 2) . '</td></tr>
        <tr><td>ط¥ط¬ظ…ط§ظ„ظٹ ط­ظ‚ظˆظ‚ ط§ظ„ظ…ظ„ظƒظٹط©</td><td>' . number_format((float) ($balance['equity'] ?? 0), 2) . '</td></tr>
        <tr><td>ظپط±ظ‚ ط§ظ„ظ…ظٹط²ط§ظ†ظٹط©</td><td>' . number_format((float) ($balance['balance_difference'] ?? 0), 2) . '</td></tr>
        <tr><td>ظ†ظ‚ط¯ظٹط© ط§ظپطھطھط§ط­ظٹط©</td><td>' . number_format((float) ($cash['opening_cash'] ?? 0), 2) . '</td></tr>
        <tr><td>ظ†ظ‚ط¯ظٹط© ط®طھط§ظ…ظٹط©</td><td>' . number_format((float) ($cash['closing_cash'] ?? 0), 2) . '</td></tr>
        <tr><td>طµط§ظپظٹ ط§ظ„طھط¯ظپظ‚ ط§ظ„ظ†ظ‚ط¯ظٹ</td><td>' . number_format((float) ($cash['net_cash_flow'] ?? 0), 2) . '</td></tr>
    </table>';
    }

    if (!empty($reconciliation)) {
        $journalCheck = $reconciliation['journal_totals'] ?? [];
        $profitCheck = $reconciliation['net_profit_check'] ?? [];
        $balanceCheck = $reconciliation['balance_sheet_check'] ?? [];

        $html .= '
    <h3>ظ…ط·ط§ط¨ظ‚ط© ط§ظ„طھظ‚ط§ط±ظٹط± ظ…ط¹ ط§ظ„ط£ط³طھط§ط° ط§ظ„ط¹ط§ظ…</h3>
    <table>
        <tr>
            <th>ظپط­طµ ط§ظ„ظ…ط·ط§ط¨ظ‚ط©</th>
            <th>ط§ظ„ظ‚ظٹظ…ط©</th>
            <th>ط§ظ„ط­ط§ظ„ط©</th>
        </tr>
        <tr>
            <td>طھظˆط§ط²ظ† ط§ظ„ظٹظˆظ…ظٹط© (ظ…ط¯ظٹظ† - ط¯ط§ط¦ظ†)</td>
            <td>' . number_format((float) ($journalCheck['difference'] ?? 0), 2) . '</td>
            <td>' . (!empty($journalCheck['is_balanced']) ? 'ظ…طھظˆط§ط²ظ†' : 'ط؛ظٹط± ظ…طھظˆط§ط²ظ†') . '</td>
        </tr>
        <tr>
            <td>ظ…ط·ط§ط¨ظ‚ط© طµط§ظپظٹ ط§ظ„ط±ط¨ط­ (ط¯ظپط¹ط© vs طھظ‚ط±ظٹط±)</td>
            <td>' . number_format((float) ($profitCheck['difference'] ?? 0), 2) . '</td>
            <td>' . (!empty($profitCheck['is_match']) ? 'ظ…طھط·ط§ط¨ظ‚' : 'ظٹظˆط¬ط¯ ظپط±ظ‚') . '</td>
        </tr>
        <tr>
            <td>ظ…ط·ط§ط¨ظ‚ط© ظ…ط¹ط§ط¯ظ„ط© ط§ظ„ظ…ظٹط²ط§ظ†ظٹط©</td>
            <td>' . number_format((float) ($balanceCheck['difference'] ?? 0), 2) . '</td>
            <td>' . (!empty($balanceCheck['is_match']) ? 'ظ…طھط·ط§ط¨ظ‚' : 'ظٹظˆط¬ط¯ ظپط±ظ‚') . '</td>
        </tr>
    </table>';
    }

    if (!empty($analyticalOpening)) {
        $customers = $analyticalOpening['customers'] ?? [];
        $suppliers = $analyticalOpening['suppliers'] ?? [];
        $costCenters = $analyticalOpening['cost_centers'] ?? [];
        $branches = $analyticalOpening['branches'] ?? [];

        $html .= '
    <h3>ط§ظ„طھط±ط­ظٹظ„ ط§ظ„ط§ظپطھطھط§ط­ظٹ ط§ظ„طھط­ظ„ظٹظ„ظٹ</h3>
    <table>
        <tr>
            <th>ط§ظ„ط¨ظ†ط¯ ط§ظ„طھط­ظ„ظٹظ„ظٹ</th>
            <th>ط¹ط¯ط¯ ط§ظ„ط³ط¬ظ„ط§طھ</th>
            <th>ط§ظ„ط¥ط¬ظ…ط§ظ„ظٹ</th>
        </tr>
        <tr><td>ط£ط±طµط¯ط© ط§ظ„ط¹ظ…ظ„ط§ط،</td><td>' . (int) ($customers['count'] ?? 0) . '</td><td>' . number_format((float) ($customers['total'] ?? 0), 2) . '</td></tr>
        <tr><td>ط£ط±طµط¯ط© ط§ظ„ظ…ظˆط±ط¯ظٹظ†</td><td>' . (int) ($suppliers['count'] ?? 0) . '</td><td>' . number_format((float) ($suppliers['total'] ?? 0), 2) . '</td></tr>
        <tr><td>ظ…ط±ط§ظƒط² ط§ظ„طھظƒظ„ظپط©</td><td>' . (int) ($costCenters['count'] ?? 0) . '</td><td>-</td></tr>
        <tr><td>ط§ظ„ظپط±ظˆط¹</td><td>' . (int) ($branches['count'] ?? 0) . '</td><td>-</td></tr>
    </table>';
    }

if (!empty($entries)) {
        $html .= '
    <h3>ظ‚ظٹظˆط¯ ط§ظ„ط¥ظ‚ظپط§ظ„</h3>
    <table>
        <tr>
            <th>ط§ظ„ط­ط³ط§ط¨</th>
            <th>ط§ظ„ط±ظ…ط²</th>
            <th>ظ…ط¯ظٹظ†</th>
            <th>ط¯ط§ط¦ظ†</th>
        </tr>';

        foreach ($entries as $entry) {
            $html .= '
        <tr>
            <td>' . htmlspecialchars($entry['account_name'] ?? '-') . '</td>
            <td>' . htmlspecialchars($entry['account_code'] ?? '-') . '</td>
            <td>' . number_format($entry['debit_amount'] ?? 0, 2) . '</td>
            <td>' . number_format($entry['credit_amount'] ?? 0, 2) . '</td>
        </tr>';
        }
        $html .= '
    </table>';
    }

    $approvals = annual_closing_get_approvals($pdo, (int) ($batch['id'] ?? 0));
    if (!empty($approvals)) {
        $html .= '
    <h3>ط§ظ„طھظˆظ‚ظٹط¹ ظˆط§ظ„ط§ط¹طھظ…ط§ط¯</h3>
    <table>
        <tr>
            <th>ط±ظ‚ظ… ط§ظ„طھظˆظ‚ظٹط¹</th>
            <th>ط§ظ„طھط§ط±ظٹط®</th>
            <th>ظ…ظ„ط§ط­ط¸ط§طھ</th>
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
    <h3>ط§ظ„طھظˆظ‚ظٹط¹ ظˆط§ظ„ط§ط¹طھظ…ط§ط¯</h3>
    <p style="color: var(--muted);">ظ„ظ… ظٹطھظ… ط§ظ„ط§ط¹طھظ…ط§ط¯ ط§ظ„ظ†ظ‡ط§ط¦ظٹ ط¨ط¹ط¯.</p>';
    }

    if ($lockedAt) {
        $html .= '
    <p style="margin-top: 20px; color: var(--text-secondary);">
        <strong>طھط§ط±ظٹط® ط§ظ„ط¥ظ‚ظپط§ظ„:</strong> ' . date('Y-m-d H:i:s', strtotime($lockedAt)) . '
    </p>';
    }

    $html .= '
    <div style="margin-top: 30px; text-align: center; color: var(--muted); font-size: 12px;">
        طھظ… ط¥ظ†ط´ط§ط، ظ‡ط°ط§ ط§ظ„طھظ‚ط±ظٹط± ظپظٹ ' . date('Y-m-d H:i:s') . '
    </div>
</body>
</html>';

    return $html;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f5f6fa; }
        .card { border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .table th { font-weight: 600; font-size: 0.85rem; }
        .btn-action { padding: 0.3rem 0.8rem; font-size: 0.85rem; }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0"><i class="fas fa-file-contract me-2"></i><?php echo $page_title; ?></h4>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary btn-sm" href="/car_detailing_system/super_admin/index.php">
                    <i class="fas fa-arrow-right me-1"></i>ط§ظ„ط¹ظˆط¯ط© ظ„ظ„ظˆط­ط© ط§ظ„ط³ظˆط¨ط± ط£ط¯ظ…ظ†
                </a>
                <a class="btn btn-outline-primary btn-sm" href="/car_detailing_system/super_admin/tenants.php">
                    <i class="fas fa-building me-1"></i>ط¥ط¯ط§ط±ط© ط§ظ„ظ…ط¤ط³ط³ط§طھ
                </a>
            </div>
        </div>

        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-play me-2"></i>طھظ†ظپظٹط° ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ظˆظٹ</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <?php echo csrf_input(); ?>
                                    <div class="mb-3">
                                        <label class="form-label">ط§ظ„ظ…ط¤ط³ط³ط©</label>
                                        <select name="tenant_id" class="form-select" required>
                                            <option value="">ط§ط®طھط± ط§ظ„ظ…ط¤ط³ط³ط©...</option>
                                            <?php foreach ($tenants as $t): ?>
                                                <option value="<?php echo $t['id']; ?>" <?php echo $tenant_id == $t['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($t['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">ط§ظ„ط³ظ†ط© ط§ظ„ظ…ط§ظ„ظٹط©</label>
                                        <select name="fiscal_year" class="form-select" required>
                                            <?php for($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                                                <option value="<?php echo $y; ?>" <?php echo $fiscal_year == $y ? 'selected' : ''; ?>>
                                                    <?php echo $y; ?>
                                                </option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">ط³ط¨ط¨ ط§ظ„طھط±ط§ط¬ط¹/ظپطھط­ ط§ظ„ظپطھط±ط©</label>
                                        <textarea name="reason" class="form-control" rows="2" placeholder="ط¥ظ„ط²ط§ظ…ظٹ ظپظ‚ط· ط¹ظ†ط¯ ط§ظ„طھط±ط§ط¬ط¹ ط£ظˆ ط·ظ„ط¨ ظپطھط­ ظپطھط±ط©"></textarea>
                                    </div>
<div class="d-flex gap-2 flex-wrap">
                                        <button type="submit" name="action" value="pre_validate" class="btn btn-outline-primary">
                                            <i class="fas fa-clipboard-check me-1"></i>ظپط­طµ ظ…ط§ ظ‚ط¨ظ„ ط§ظ„ط¥ظ‚ظپط§ظ„
                                        </button>
                                        <button type="submit" name="action" value="check" class="btn btn-outline-primary">
                                            <i class="fas fa-search me-1"></i>ظپط­طµ
                                        </button>
                                        <button type="submit" name="action" value="dry_run" class="btn btn-warning">
                                            <i class="fas fa-play me-1"></i>طھط¬ط±ظٹط¨ظٹ (Dry Run)
                                        </button>
                                        <button type="submit" name="action" value="execute" class="btn btn-success" onclick="return confirm('طھط£ظƒظٹط¯ ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ظ†ظ‡ط§ط¦ظٹ ظ„ظ„ط³ظ†ط©طں ظ„ط§ ظٹظ…ظƒظ† ط§ظ„طھط±ط§ط¬ط¹ ط¥ظ„ط§ ط¨ط·ظ„ط¨ ظ…ظˆط«ظ‚.');">
                                            <i class="fas fa-check me-1"></i>طھظ†ظپظٹط° ظپط¹ظ„ظٹ
                                        </button>
                                        <button type="submit" name="action" value="rollback" class="btn btn-danger" onclick="return confirm('طھط£ظƒظٹط¯ ط§ظ„طھط±ط§ط¬ط¹ ط¹ظ† ط§ظ„ط¥ظ‚ظپط§ظ„طں ظٹطھط·ظ„ط¨ ط³ط¨ط¨ظ‹ط§ ظˆط³ظٹطھظ… ط¥ظ†ط´ط§ط، ظ‚ظٹط¯ ط¹ظƒط³ظٹ.');">
                                            <i class="fas fa-undo me-1"></i>طھط±ط§ط¬ط¹
                                        </button>
                                        <button type="submit" name="action" value="unlock" class="btn btn-secondary">
                                            <i class="fas fa-unlock me-1"></i>ظپطھط­ ط§ظ„ظپطھط±ط§طھ
                                        </button>
                                        <button type="submit" name="action" value="report" class="btn btn-primary">
                                            <i class="fas fa-file-pdf me-1"></i>طھظ‚ط±ظٹط± PDF
                                        </button>
                                    </div>
                                </form>
</div>
                </div>

                <?php if (!empty($batchDetails) && $batchDetails): ?>
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="fas fa-microscope me-2"></i>ظ…ط±ط§ط¬ط¹ط© ط§ظ„ط¹ظٹظ†ط§طھ</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $reviewSummary = $batchDetails['review_summary'] ?? [];
                                $samples = $batchDetails['sample_reviews'] ?? [];
                                ?>
                                <div class="mb-3">
                                    <span class="badge bg-<?php echo ($reviewSummary['can_approve'] ?? false) ? 'success' : 'warning'; ?>">
                                        <?php echo ($reviewSummary['can_approve'] ?? false) ? 'ط¬ط§ظ‡ط² ظ„ظ„ط§ط¹طھظ…ط§ط¯' : 'ط¨ط§ظ†طھط¸ط§ط± ط§ظ„ظ…ط±ط§ط¬ط¹ط©'; ?>
                                    </span>
                                    <small class="text-muted ms-2">
                                        طھظ… ط§ظ„ظ…ط±ط§ط¬ط¹ط©: <?php echo ($reviewSummary['passed'] ?? 0) . '/' . ($reviewSummary['total'] ?? 0); ?>
                                        | ط§ظ„ظ…ط·ظ„ظˆط¨: <?php echo $reviewSummary['required'] ?? 0; ?>
                                    </small>
                                </div>
                                <?php if (empty($samples)): ?>
                                    <a href="?action=generate_samples&tenant_id=<?php echo $tenant_id; ?>&fiscal_year=<?php echo $fiscal_year; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-random me-1"></i>طھظˆظ„ظٹط¯ ط¹ظٹظ†ط§طھ ط¹ط´ظˆط§ط¦ظٹط©
                                    </a>
                                <?php else: ?>
                                    <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                        <table class="table table-sm table-hover">
                                            <thead class="table-light sticky-top">
                                                <tr>
                                                    <th>ط§ظ„ط­ط³ط§ط¨</th>
                                                    <th>ظ…ط¯ظٹظ†</th>
                                                    <th>ط¯ط§ط¦ظ†</th>
                                                    <th>ط§ظ„ط­ط§ظ„ط©</th>
                                                    <th>ط¥ط¬ط±ط§ط،</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($samples as $sample): ?>
                                                <?php
                                                $statusIcon = match($sample['review_status'] ?? 'pending') {
                                                    'reviewed' => ($sample['is_passed'] ?? false)
                                                        ? '<i class="fas fa-check-circle text-success"></i>'
                                                        : '<i class="fas fa-times-circle text-danger"></i>',
                                                    default => '<i class="fas fa-clock text-warning"></i>',
                                                };
                                                ?>
                                                <tr>
                                                    <td>
                                                        <small><?php echo htmlspecialchars(($sample['account_code'] ?? '') . ' - ' . ($sample['account_name'] ?? '')); ?></small>
                                                    </td>
                                                    <td><small><?php echo number_format($sample['debit'] ?? 0, 2); ?></small></td>
                                                    <td><small><?php echo number_format($sample['credit'] ?? 0, 2); ?></small></td>
                                                    <td><?php echo $statusIcon; ?></td>
                                                    <td>
                                                        <?php if (($sample['review_status'] ?? '') !== 'reviewed'): ?>
                                                        <form method="POST" class="d-inline">
                                                            <?php echo csrf_input(); ?>
                                                            <input type="hidden" name="action" value="review_sample">
                                                            <input type="hidden" name="review_id" value="<?php echo $sample['id']; ?>">
                                                            <button type="submit" name="is_passed" value="1" class="btn btn-xs btn-outline-success" title="ظ†ط§ط¬ط­">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                            <button type="submit" name="is_passed" value="0" class="btn btn-xs btn-outline-danger" title="ظپط´ظ„">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        </form>
                                                        <?php else: ?>
                                                        <small class="text-muted">طھظ…</small>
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
                    </div>

                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-secondary text-white">
                                <h5 class="mb-0"><i class="fas fa-tasks me-2"></i>ظ…ظ‡ط§ظ… ظ…ط§ ط¨ط¹ط¯ ط§ظ„ط¥ظ‚ظپط§ظ„</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $postTasks = $batchDetails['post_close_tasks'] ?? [];
                                $taskSummary = $batchDetails['task_summary'] ?? [];
                                ?>
                                <div class="mb-3">
                                    <span class="badge bg-<?php echo ($taskSummary['can_final_approve'] ?? false) ? 'success' : 'warning'; ?>">
                                        <?php echo ($taskSummary['can_final_approve'] ?? false) ? 'ط¬ط§ظ‡ط² ظ„ظ„ط§ط¹طھظ…ط§ط¯ ط§ظ„ظ†ظ‡ط§ط¦ظٹ' : 'ظ‚ظٹط¯ ط§ظ„طھظ†ظپظٹط°'; ?>
                                    </span>
                                    <small class="text-muted ms-2">
                                        ظ…ظƒطھظ…ظ„: <?php echo ($taskSummary['completed'] ?? 0) . '/' . ($taskSummary['total'] ?? 0); ?>
                                    </small>
                                </div>
                                <?php if (empty($postTasks)): ?>
                                    <p class="text-muted mb-0">ظ„ط§ طھظˆط¬ط¯ ظ…ظ‡ط§ظ…</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover">
                                            <thead>
                                                <tr>
                                                    <th>ط§ظ„ظ…ظ‡ظ…ط©</th>
                                                    <th>ط§ظ„ط­ط§ظ„ط©</th>
                                                    <th>ط¥ط¬ط±ط§ط،</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($postTasks as $task): ?>
                                                <?php
                                                $taskStatusIcon = match($task['status'] ?? 'pending') {
                                                    'completed' => '<i class="fas fa-check-circle text-success"></i>',
                                                    'pending' => '<i class="fas fa-clock text-warning"></i>',
                                                    default => '<i class="fas fa-circle text-secondary"></i>',
                                                };
                                                ?>
                                                <tr>
                                                    <td>
                                                        <?php echo htmlspecialchars($task['task_label'] ?? ''); ?>
                                                        <?php if ($task['is_required'] ?? false): ?>
                                                            <span class="text-danger">*</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo $taskStatusIcon; ?></td>
                                                    <td>
                                                        <?php if (($task['status'] ?? '') !== 'completed'): ?>
                                                        <form method="POST" class="d-inline">
                                                            <?php echo csrf_input(); ?>
                                                            <input type="hidden" name="action" value="complete_task">
                                                            <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                                            <input type="hidden" name="task_notes" value="طھظ… ط§ظ„ط¥طھظ…ط§ظ…">
                                                            <button type="submit" class="btn btn-xs btn-outline-primary">
                                                                <i class="fas fa-check me-1"></i>ط¥طھظ…ط§ظ…
                                                            </button>
                                                        </form>
                                                        <?php else: ?>
                                                        <small class="text-muted">
                                                            <?php echo htmlspecialchars($task['completed_by_name'] ?? ''); ?>
                                                        </small>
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
                     </div>

                     <?php
                     $approvals = $batchDetails['approvals'] ?? [];
                     $canApprove = $batchDetails['can_super_admin_approve'] ?? false;
                     ?>
                     <div class="col-md-6">
                         <div class="card">
                             <div class="card-header bg-primary text-white">
                                 <h5 class="mb-0"><i class="fas fa-signature me-2"></i>ط§ظ„ط§ط¹طھظ…ط§ط¯ ط§ظ„ظ†ظ‡ط§ط¦ظٹ</h5>
                             </div>
                             <div class="card-body">
                                 <div class="mb-3">
                                     <span class="badge bg-<?php echo $canApprove ? 'success' : 'secondary'; ?>">
                                         <?php echo $canApprove ? 'ط¬ط§ظ‡ط² ظ„ظ„ط§ط¹طھظ…ط§ط¯' : 'ط¨ط§ظ†طھط¸ط§ط± ط¥طھظ…ط§ظ… ط§ظ„ظ…طھط·ظ„ط¨ط§طھ'; ?>
                                     </span>
                                 </div>
                                 <?php if (!empty($approvals)): ?>
                                 <table class="table table-sm table-hover">
                                     <thead>
                                         <tr>
                                             <th>ط§ظ„طھظˆظ‚ظٹط¹</th>
                                             <th>ط§ظ„طھط§ط±ظٹط®</th>
                                             <th>ظ…ظ„ط§ط­ط¸ط§طھ</th>
                                         </tr>
                                     </thead>
                                     <tbody>
                                         <?php foreach ($approvals as $approval): ?>
                                         <tr>
                                             <td><code><small><?php echo htmlspecialchars(substr($approval['signature_hash'] ?? '', 0, 16)); ?></small></code></td>
                                             <td><small><?php echo $approval['approved_at'] ? date('Y-m-d H:i', strtotime($approval['approved_at'])) : '-'; ?></small></td>
                                             <td><small><?php echo htmlspecialchars($approval['approval_notes'] ?? '-'); ?></small></td>
                                         </tr>
                                         <?php endforeach; ?>
                                     </tbody>
                                 </table>
                                 <?php endif; ?>
                                 <?php if ($canApprove): ?>
                                 <form method="POST">
                                     <?php echo csrf_input(); ?>
                                     <input type="hidden" name="action" value="approve">
                                     <div class="mb-2">
                                         <textarea name="approval_notes" class="form-control" rows="2" placeholder="ظ…ظ„ط§ط­ط¸ط§طھ ط§ظ„ط§ط¹طھظ…ط§ط¯ (ط§ط®طھظٹط§ط±ظٹ)"></textarea>
                                     </div>
                                     <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('طھط£ظƒظٹط¯ ط§ظ„ط§ط¹طھظ…ط§ط¯ ط§ظ„ظ†ظ‡ط§ط¦ظٹ?');">
                                         <i class="fas fa-signature me-1"></i>ط§ط¹طھظ…ط§ط¯ ظ†ظ‡ط§ط¦ظٹ
                                     </button>
                                 </form>
                                 <?php endif; ?>
                             </div>
                         </div>
                     </div>
                 </div>
                 <?php endif; ?>

                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>ط³ط¬ظ„ ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ظˆظٹ</h5>
                    </div>

                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-secondary text-white">
                                <h5 class="mb-0"><i class="fas fa-history me-2"></i>ط§ظ„ظپطھط±ط§طھ ط§ظ„ظ…ظ‚ظپظ„ط©</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($period_locks)): ?>
                                    <p class="text-muted mb-0">ظ„ط§ طھظˆط¬ط¯ ظپطھط±ط§طھ ظ…ظ‚ظپظ„ط©</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover">
                                            <thead>
                                                <tr>
                                                    <th>ط§ظ„ظ…ط¤ط³ط³ط©</th>
                                                    <th>ط§ظ„ط³ظ†ط©</th>
                                                    <th>ط§ظ„ط­ط§ظ„ط©</th>
                                                    <th>ظ…ظ‚ظپظˆظ„</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($period_locks as $lock): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($lock['tenant_name']); ?></td>
                                                        <td><?php echo $lock['fiscal_year']; ?></td>
                                                        <td><?php echo $lock['period_type']; ?></td>
                                                        <td>
                                                            <?php if ($lock['is_locked']): ?>
                                                                <i class="fas fa-lock text-danger"></i>
                                                            <?php else: ?>
                                                                <i class="fas fa-lock-open text-success"></i>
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
</div>
                </div>

                <?php
                $preValidation = $_SESSION['pre_validation_result'] ?? null;
                unset($_SESSION['pre_validation_result']);
                if ($preValidation): ?>
                <div class="card mb-4">
                    <div class="card-header <?php echo $preValidation['passed'] ? 'bg-success' : 'bg-danger'; ?> text-white">
                        <h5 class="mb-0"><i class="fas fa-clipboard-check me-2"></i>ظ†طھط§ط¦ط¬ ظپط­طµ ظ…ط§ ظ‚ط¨ظ„ ط§ظ„ط¥ظ‚ظپط§ظ„</h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <div class="alert <?php echo $preValidation['passed'] ? 'alert-success' : 'alert-danger'; ?> mb-0">
                                    <strong>ط§ظ„ظ†طھظٹط¬ط©:</strong>
                                    <?php echo $preValidation['passed'] ? 'ظ†ط§ط¬ط­' : 'ظپط´ظ„'; ?>
                                    <br>
                                    <small>ظ…ط´ط§ظƒظ„ ط­ط±ط¬ط©: <?php echo $preValidation['critical_issues']; ?></small>
                                    <br>
                                    <small>طھط­ط°ظٹط±ط§طھ: <?php echo $preValidation['warnings']; ?></small>
                                </div>
                            </div>
                            <div class="col-md-8 text-end">
                                <a href="?action=pre_validate&tenant_id=<?php echo $tenant_id; ?>&fiscal_year=<?php echo $fiscal_year; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-refresh me-1"></i>ط¥ط¹ط§ط¯ط© ط§ظ„ظپط­طµ
                                </a>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th width="40">ط§ظ„ط­ط§ظ„ط©</th>
                                        <th>ط§ظ„ظپط­طµ</th>
                                        <th>ط§ظ„ط®ط·ظˆط±ط©</th>
                                        <th>ط§ظ„طھظپط§طµظٹظ„</th>
                                        <th>ط§ظ„ط±ط³ط§ظ„ط©</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (($preValidation['checks'] ?? []) as $check): ?>
                                    <?php
                                    $severityClass = match($check['severity'] ?? 'info') {
                                        'critical' => 'table-danger',
                                        'warning' => 'table-warning',
                                        'info' => '',
                                        default => '',
                                    };
                                    $icon = match($check['severity'] ?? 'info') {
                                        'critical' => '<i class="fas fa-times-circle text-danger"></i>',
                                        'warning' => '<i class="fas fa-exclamation-triangle text-warning"></i>',
                                        'info' => '<i class="fas fa-info-circle text-info"></i>',
                                        default => '<i class="fas fa-check-circle text-success"></i>',
                                    };
                                    $severityLabel = match($check['severity'] ?? 'info') {
                                        'critical' => '<span class="badge bg-danger">ط­ط±ط¬</span>',
                                        'warning' => '<span class="badge bg-warning">طھط­ط°ظٹط±</span>',
                                        'info' => '<span class="badge bg-info">ظ…ط¹ظ„ظˆظ…ط§طھ</span>',
                                        default => '<span class="badge bg-secondary">ط؛ظٹط± ظ…ط­ط¯ط¯</span>',
                                    };
                                    ?>
                                    <tr class="<?php echo $severityClass; ?>">
                                        <td>
                                            <?php if ($check['passed']): ?>
                                                <i class="fas fa-check-circle text-success"></i>
                                            <?php else: ?>
                                                <i class="fas fa-times-circle text-danger"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($check['name'] ?? '-'); ?></td>
                                        <td><?php echo $severityLabel; ?></td>
                                        <td>
                                            <?php
                                            $details = $check['details'] ?? [];
                                            if (!empty($details)):
                                                if (is_array($details) && !is_string($details)):
                                                    echo '<small>';
                                                    foreach ($details as $key => $val):
                                                        if (!is_array($val)):
                                                            echo htmlspecialchars("$key: $val") . '<br>';
                                                        endif;
                                                    endforeach;
                                                    echo '</small>';
                                                endif;
                                            endif;
                                            ?>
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

                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>ط³ط¬ظ„ ط§ظ„ط¥ظ‚ظپط§ظ„ ط§ظ„ط³ظ†ظˆظٹ</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($batches)): ?>
                            <p class="text-muted mb-0">ظ„ط§ طھظˆط¬ط¯ ط¹ظ…ظ„ظٹط§طھ ط¥ظ‚ظپط§ظ„ ط³ط§ط¨ظ‚ط©</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>ط§ظ„ظ…ط±ط¬ط¹</th>
                                            <th>ط§ظ„ظ…ط¤ط³ط³ط©</th>
                                            <th>ط§ظ„ط³ظ†ط© ط§ظ„ظ…ط§ظ„ظٹط©</th>
                                            <th>ط§ظ„ط­ط§ظ„ط©</th>
<th>ط§ظ„ظ…ظ†ظپط°</th>
                                            <th>طھط§ط±ظٹط® ط§ظ„طھظ†ظپظٹط°</th>
                                            <th>ط¥ط´ط¹ط§ط±</th>
                                            <th>ط¥ط¬ط±ط§ط،ط§طھ</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($batches as $batch): ?>
                                            <?php
                                            $batchResult = json_decode((string) ($batch['final_result'] ?? '{}'), true);
                                            $completionNotifiedAt = $batchResult['completion_notification_sent_at'] ?? null;
                                            $rollbackNotifiedAt = $batchResult['rollback_notification_sent_at'] ?? null;
                                            $notificationAt = $completionNotifiedAt ?: $rollbackNotifiedAt;
                                            ?>
                                            <tr>
                                                <td><?php echo $batch['id']; ?></td>
                                                <td><code><?php echo htmlspecialchars(annual_closing_batch_reference($batch['batch_uuid'] ?? null, isset($batch['id']) ? (int) $batch['id'] : null)); ?></code></td>
                                                <td><?php echo htmlspecialchars($batch['tenant_name']); ?></td>
                                                <td><?php echo $batch['fiscal_year']; ?></td>
                                                <td><?php echo get_status_badge($batch['status']); ?></td>
                                                <td><?php echo htmlspecialchars($batch['executor_name'] ?? '-'); ?></td>
                                                <td><?php echo $batch['executed_at'] ? date('Y-m-d H:i', strtotime($batch['executed_at'])) : '-'; ?></td>
                                                <td><?php echo $notificationAt ? date('Y-m-d H:i', strtotime((string) $notificationAt)) : '-'; ?></td>
                                                <td>
                                                    <a href="?action=batch_details&tenant_id=<?php echo $batch['tenant_id']; ?>&fiscal_year=<?php echo $batch['fiscal_year']; ?>"
                                                       class="btn btn-xs btn-outline-info" title="ط¹ط±ط¶ ط§ظ„طھظپط§طµظٹظ„">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($action === 'check' && $tenant_id && $fiscal_year): ?>
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">ظپط­طµ ط§ظ„ط­ط§ظ„ط© - ط³ظ†ط© <?php echo $fiscal_year; ?></h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $checkBounds = annual_closing_get_fiscal_bounds($pdo, $tenant_id, (int) $fiscal_year);
                        $stmt = $pdo->prepare("
                            SELECT COUNT(*) as total_entries,
                                SUM(total_debit) as total_debit,
                                SUM(total_credit) as total_credit
                            FROM journal_entries je
                            WHERE je.tenant_id = ? AND DATE(je.entry_date) >= ? AND DATE(je.entry_date) < ?
                        ");
                        $stmt->execute([$tenant_id, $checkBounds['start_date'], $checkBounds['next_start_date']]);
                        $journalStats = $stmt->fetch(PDO::FETCH_ASSOC);
                        ?>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="text-muted">ط¹ط¯ط¯ ط§ظ„ظ‚ظٹظˆط¯</h6>
                                        <h3><?php echo $journalStats['total_entries'] ?? 0; ?></h3>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="text-muted">ط¥ط¬ظ…ط§ظ„ظٹ ط§ظ„ظ…ط¯ظٹظ†</h6>
                                        <h3><?php echo number_format($journalStats['total_debit'] ?? 0, 2); ?></h3>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="text-muted">ط¥ط¬ظ…ط§ظ„ظٹ ط§ظ„ط¯ط§ط¦ظ†</h6>
                                        <h3><?php echo number_format($journalStats['total_credit'] ?? 0, 2); ?></h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <?php if ($is_locked): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-lock me-2"></i>ط§ظ„ط³ظ†ط© ط§ظ„ظ…ط§ظ„ظٹط© ظ…ظ‚ظپظ„ط© - ظ„ط§ ظٹظ…ظƒظ† ط¥ط¶ط§ظپط© ظ‚ظٹظˆط¯
                                </div>
                            <?php else: ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-lock-open me-2"></i>ط§ظ„ط³ظ†ط© ط§ظ„ظ…ط§ظ„ظٹط© ظ…ظپطھظˆط­ط© - ظٹظ…ظƒظ† ط¥ط¶ط§ظپط© ظ‚ظٹظˆط¯
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


