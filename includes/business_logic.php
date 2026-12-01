<?php
require_once __DIR__ . '/tenant.php';
require_once __DIR__ . '/auth.php';

function table_exists(PDO $pdo, string $tableName): bool
{
    static $cache = [];

    if (array_key_exists($tableName, $cache)) {
        return $cache[$tableName];
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM information_schema.tables 
        WHERE table_schema = current_schema() AND table_name = ?
    ");
    $stmt->execute([$tableName]);

    return $cache[$tableName] = ((int) $stmt->fetchColumn() > 0);
}

function column_exists(PDO $pdo, string $tableName, string $columnName): bool
{
    static $cache = [];
    $key = $tableName . '.' . $columnName;

    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.columns
        WHERE table_schema = current_schema() AND table_name = ? AND column_name = ?
    ");
    $stmt->execute([$tableName, $columnName]);

    return $cache[$key] = ((int) $stmt->fetchColumn() > 0);
}

function tenant_runtime_id(?int $tenantId = null): int
{
    $tenantId = (int) ($tenantId ?: current_tenant_id());
    return $tenantId > 0 ? $tenantId : tenant_default_id();
}

if (!function_exists('table_has_tenant')) {
    function table_has_tenant(PDO $pdo, string $tableName): bool
    {
        return column_exists($pdo, $tableName, 'tenant_id');
    }
}

if (!function_exists('entity_belongs_to_tenant')) {
    function entity_belongs_to_tenant(PDO $pdo, string $tableName, int $entityId, ?int $tenantId = null): bool
    {
        if ($entityId <= 0) {
            return false;
        }

        if (!table_has_tenant($pdo, $tableName)) {
            return true;
        }

        $tenantId = tenant_runtime_id($tenantId);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$tableName} WHERE id = ? AND tenant_id = ?");
        $stmt->execute([$entityId, $tenantId]);

        return (int) $stmt->fetchColumn() > 0;
    }
}

function ensure_default_accounts(PDO $pdo): void
{
    if (!table_exists($pdo, 'accounts')) {
        return;
    }

    $tenantId = tenant_runtime_id();

    $accounts = [
        ['1000', 'الصندوق', 'asset'],
        ['1010', 'البنك / الشبكة', 'asset'],
        ['1100', 'ذمم العملاء', 'asset'],
        ['1200', 'المخزون', 'asset'],
        ['1200-AD', 'مجمع الإهلاك', 'asset'],
        ['1300', 'سلف الموظفين', 'asset'],
        ['1400', 'ضريبة القيمة المضافة القابلة للاسترداد', 'asset'],
        ['1500', 'الأصول الثابتة', 'asset'],
        ['2100', 'ذمم الموردين', 'liability'],
        ['2200', 'مستحقات الرواتب', 'liability'],
        ['2300', 'ضريبة القيمة المضافة المستحقة', 'liability'],
        ['3000', 'حقوق الملكية', 'equity'],
        ['4000', 'إيرادات الخدمات', 'revenue'],
        ['4010', 'إيرادات المنتجات', 'revenue'],
        ['5000', 'تكلفة المواد المستهلكة', 'expense'],
        ['5100', 'مصروفات الرواتب', 'expense'],
        ['5200', 'مصروفات تشغيلية', 'expense'],
    ];

    if (table_has_tenant($pdo, 'accounts')) {
        $stmt = $pdo->prepare("
            INSERT INTO accounts (tenant_id, account_code, account_name, account_type, is_system)
            VALUES (?, ?, ?, ?, 1)
        ");
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO accounts (account_code, account_name, account_type, is_system)
            VALUES (?, ?, ?, 1)
        ");
    }

    foreach ($accounts as [$code, $name, $type]) {
        $existsSql = table_has_tenant($pdo, 'accounts')
            ? 'SELECT COUNT(*) FROM accounts WHERE tenant_id = ? AND account_code = ?'
            : 'SELECT COUNT(*) FROM accounts WHERE account_code = ?';
        $existsParams = table_has_tenant($pdo, 'accounts') ? [$tenantId, $code] : [$code];
        $existsStmt = $pdo->prepare($existsSql);
        $existsStmt->execute($existsParams);

        if ((int) $existsStmt->fetchColumn() > 0) {
            if (table_has_tenant($pdo, 'accounts')) {
                $updateStmt = $pdo->prepare("
                    UPDATE accounts
                    SET account_name = ?, account_type = ?
                    WHERE tenant_id = ? AND account_code = ?
                ");
                $updateStmt->execute([$name, $type, $tenantId, $code]);
            } else {
                $updateStmt = $pdo->prepare("
                    UPDATE accounts
                    SET account_name = ?, account_type = ?
                    WHERE account_code = ?
                ");
                $updateStmt->execute([$name, $type, $code]);
            }
            continue;
        }

        if (table_has_tenant($pdo, 'accounts')) {
            $stmt->execute([$tenantId, $code, $name, $type]);
        } else {
            $stmt->execute([$code, $name, $type]);
        }
    }
}

function get_account_id(PDO $pdo, string $accountCode, ?int $tenantId = null): ?int
{
    if (!table_exists($pdo, 'accounts')) {
        return null;
    }

    ensure_default_accounts($pdo);
    $tenantId = tenant_runtime_id($tenantId);

    if (table_has_tenant($pdo, 'accounts')) {
        $stmt = $pdo->prepare("SELECT id FROM accounts WHERE account_code = ? AND tenant_id = ? LIMIT 1");
        $stmt->execute([$accountCode, $tenantId]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM accounts WHERE account_code = ? LIMIT 1");
        $stmt->execute([$accountCode]);
    }

    $id = $stmt->fetchColumn();
    return $id !== false ? (int) $id : null;
}

function create_journal_entry(PDO $pdo, array $header, array $lines): ?int
{
    if (!table_exists($pdo, 'journal_entries') || !table_exists($pdo, 'journal_entry_lines')) {
        return null;
    }

    $tenantId = tenant_runtime_id($header['tenant_id'] ?? null);

    $entryDate = $header['entry_date'] ?? date('Y-m-d H:i:s');
    $entryTimestamp = strtotime((string) $entryDate);
    if ($entryTimestamp === false) {
        $entryTimestamp = time();
    }
    $entryDateOnly = date('Y-m-d', $entryTimestamp);
    $entryYear = (int) date('Y', $entryTimestamp);
    $entryMonth = (int) date('n', $entryTimestamp);

    $periodTypeSetting = 'monthly';
    $fiscalYearStartMonth = 1;
    $allowOpenPeriods = false;
    $requirePeriodClosure = true;

    if (table_exists($pdo, 'institution_settings')) {
        try {
            $settingsStmt = $pdo->prepare("
                SELECT accounting_period_type, fiscal_year_start_month, allow_open_periods, require_period_closure
                FROM institution_settings
                WHERE tenant_id = ?
                ORDER BY id ASC
                LIMIT 1
            ");
            $settingsStmt->execute([$tenantId]);
            $settings = $settingsStmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $legacyTypeMap = ['yearly' => 'annually', 'semiannual' => 'semi_annually'];
            $candidateType = (string) ($settings['accounting_period_type'] ?? 'monthly');
            if (isset($legacyTypeMap[$candidateType])) {
                $candidateType = $legacyTypeMap[$candidateType];
            }
            if (in_array($candidateType, ['monthly', 'quarterly', 'semi_annually', 'annually'], true)) {
                $periodTypeSetting = $candidateType;
            }

            $candidateStartMonth = (int) ($settings['fiscal_year_start_month'] ?? 1);
            if ($candidateStartMonth >= 1 && $candidateStartMonth <= 12) {
                $fiscalYearStartMonth = $candidateStartMonth;
            }

            $allowOpenPeriods = ((int) ($settings['allow_open_periods'] ?? 0) === 1);
            $requirePeriodClosure = ((int) ($settings['require_period_closure'] ?? 1) === 1);
        } catch (Throwable $e) {
            // Keep defaults if settings cannot be read.
        }
    }

    $fiscalYear = $entryYear;
    if ($entryMonth < $fiscalYearStartMonth) {
        $fiscalYear--;
    }
    $offsetFromFiscalStart = (($entryYear - $fiscalYear) * 12) + ($entryMonth - $fiscalYearStartMonth);
    $fiscalMonthIndex = $offsetFromFiscalStart + 1; // 1..12 within the fiscal year
    $periodMonth = max(1, min(12, $fiscalMonthIndex));
    $periodQuarter = (int) ceil($periodMonth / 3);
    $periodHalf = $periodMonth <= 6 ? 1 : 2;

    $resolvedAccountingPeriodId = null;
    if (table_exists($pdo, 'accounting_periods')) {
        $periodStmt = $pdo->prepare("
            SELECT id, period_name, status
            FROM accounting_periods
            WHERE tenant_id = ?
              AND period_type = ?
              AND start_date <= ?
              AND end_date >= ?
            ORDER BY CASE status
                WHEN 'open' THEN 1
                WHEN 'closed' THEN 2
                ELSE 3
            END, start_date DESC
        ");
        $periodStmt->execute([$tenantId, $periodTypeSetting, $entryDateOnly, $entryDateOnly]);
        $matchedPeriods = $periodStmt->fetchAll(PDO::FETCH_ASSOC);

        $openPeriod = null;
        $closedPeriod = null;
        foreach ($matchedPeriods as $matchedPeriod) {
            $status = (string) ($matchedPeriod['status'] ?? '');
            if ($status === 'open' && $openPeriod === null) {
                $openPeriod = $matchedPeriod;
            }
            if ($status === 'closed' && $closedPeriod === null) {
                $closedPeriod = $matchedPeriod;
            }
        }

        if ($openPeriod !== null) {
            $resolvedAccountingPeriodId = (int) ($openPeriod['id'] ?? 0) ?: null;
        } elseif ($closedPeriod !== null) {
            $closedName = trim((string) ($closedPeriod['period_name'] ?? ''));
            $periodLabel = $closedName !== '' ? $closedName : 'الفترة المحددة';
            throw new Exception($periodLabel . ' مغلقة ولا يمكن إضافة قيود جديدة.');
        } elseif ($requirePeriodClosure && !$allowOpenPeriods) {
            throw new Exception('لا توجد فترة محاسبية مفتوحة تغطي تاريخ القيد. يرجى إنشاء/فتح الفترة أولاً.');
        }
    }

    if (table_exists($pdo, 'period_locks')) {
        $lockStmt = $pdo->prepare("
            SELECT period_type, period_value
            FROM period_locks
            WHERE tenant_id = ?
              AND fiscal_year = ?
              AND is_locked = true
              AND (
                    (period_type IN ('yearly', 'annually'))
                 OR (period_type = 'quarterly' AND period_value = ?)
                 OR (period_type = 'semi_annually' AND period_value = ?)
                 OR (period_type = 'monthly' AND period_value = ?)
              )
            ORDER BY CASE period_type
                WHEN 'yearly' THEN 1
                WHEN 'annually' THEN 1
                WHEN 'quarterly' THEN 2
                WHEN 'semi_annually' THEN 2
                WHEN 'monthly' THEN 3
                ELSE 4
            END
            LIMIT 1
        ");
        $lockStmt->execute([$tenantId, $fiscalYear, $periodQuarter, $periodHalf, $periodMonth]);
        $lock = $lockStmt->fetch(PDO::FETCH_ASSOC);
        if ($lock) {
            $lockType = (string) ($lock['period_type'] ?? '');
            $lockValue = (int) ($lock['period_value'] ?? 0);
            if ($lockType === 'yearly' || $lockType === 'annually') {
                throw new Exception("السنة المالية {$fiscalYear} مقفلة ولا يمكن إضافة قيود جديدة.");
            }
            if ($lockType === 'quarterly') {
                throw new Exception("الربع {$lockValue} من السنة المالية {$fiscalYear} مقفل ولا يمكن إضافة قيود جديدة.");
            }
            if ($lockType === 'semi_annually') {
                throw new Exception("النصف {$lockValue} من السنة المالية {$fiscalYear} مقفل ولا يمكن إضافة قيود جديدة.");
            }
            if ($lockType === 'monthly') {
                throw new Exception("الشهر {$lockValue} من السنة المالية {$fiscalYear} مقفل ولا يمكن إضافة قيود جديدة.");
            }
            throw new Exception('الفترة المحاسبية المطلوبة مقفلة ولا يمكن إضافة قيود جديدة.');
        }
    }

    $validLines = [];
    $totalDebit = 0.0;
    $totalCredit = 0.0;

    $skippedAccounts = [];
    foreach ($lines as $i => $line) {
        $debit = round((float) ($line['debit'] ?? 0), 2);
        $credit = round((float) ($line['credit'] ?? 0), 2);
        $accountCode = $line['account_code'] ?? null;

        if (!$accountCode || ($debit <= 0 && $credit <= 0)) {
            $skippedAccounts[] = 'line #' . $i . ': no account code or zero amount';
            continue;
        }

        $accountId = get_account_id($pdo, $accountCode, $tenantId);
        if (!$accountId) {
            $skippedAccounts[] = 'account_code=' . $accountCode . ' (not found)';
            continue;
        }

        $validLines[] = [
            'account_id' => $accountId,
            'description' => $line['description'] ?? '',
            'debit' => $debit,
            'credit' => $credit,
        ];

        $totalDebit += $debit;
        $totalCredit += $credit;
    }

    if (empty($validLines)) {
        $reason = 'No valid journal entry lines after filtering';
        if (!empty($skippedAccounts)) {
            $reason .= '. Skipped: ' . implode('; ', $skippedAccounts);
        }
        error_log('create_journal_entry failed: ' . $reason);
        throw new RuntimeException($reason);
    }
    if (round($totalDebit, 2) !== round($totalCredit, 2)) {
        $diff = round($totalDebit - $totalCredit, 2);
        $ref = $header['reference_type'] ?? 'unknown';
        $refId = $header['reference_id'] ?? 'unknown';
        error_log("create_journal_entry unbalanced: debit={$totalDebit} credit={$totalCredit} diff={$diff} ref={$ref}#{$refId}");
        throw new RuntimeException("Journal entry is not balanced: debit={$totalDebit} credit={$totalCredit}");
    }

    $fields = [];
    $placeholders = [];
    $values = [];

    if (table_has_tenant($pdo, 'journal_entries')) {
        $fields[] = 'tenant_id';
        $placeholders[] = '?';
        $values[] = $tenantId;
    }

    $fields = array_merge($fields, ['entry_date', 'reference_type', 'reference_id', 'description', 'total_debit', 'total_credit', 'created_by']);
    $placeholders = array_merge($placeholders, ['?', '?', '?', '?', '?', '?', '?']);
    $values = array_merge($values, [
        $header['entry_date'] ?? date('Y-m-d H:i:s'),
        $header['reference_type'] ?? null,
        $header['reference_id'] ?? null,
        $header['description'] ?? '',
        $totalDebit,
        $totalCredit,
        $header['created_by'] ?? null,
    ]);

    if ($resolvedAccountingPeriodId !== null && column_exists($pdo, 'journal_entries', 'period_id')) {
        $fields[] = 'period_id';
        $placeholders[] = '?';
        $values[] = $resolvedAccountingPeriodId;
    }

    if (array_key_exists('reversal_of_entry_id', $header) && column_exists($pdo, 'journal_entries', 'reversal_of_entry_id')) {
        $fields[] = 'reversal_of_entry_id';
        $placeholders[] = '?';
        $values[] = $header['reversal_of_entry_id'] ?: null;
    }

    $stmt = $pdo->prepare("
        INSERT INTO journal_entries (" . implode(', ', $fields) . ")
        VALUES (" . implode(', ', $placeholders) . ")
    ");
    $stmt->execute($values);

    $entryId = (int) $pdo->lastInsertId();

    if (table_has_tenant($pdo, 'journal_entry_lines')) {
        $lineStmt = $pdo->prepare("
            INSERT INTO journal_entry_lines (tenant_id, journal_entry_id, account_id, line_description, debit, credit)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
    } else {
        $lineStmt = $pdo->prepare("
            INSERT INTO journal_entry_lines (journal_entry_id, account_id, line_description, debit, credit)
            VALUES (?, ?, ?, ?, ?)
        ");
    }

    foreach ($validLines as $line) {
        if (table_has_tenant($pdo, 'journal_entry_lines')) {
            $lineStmt->execute([
                $tenantId,
                $entryId,
                $line['account_id'],
                $line['description'],
                $line['debit'],
                $line['credit'],
            ]);
        } else {
            $lineStmt->execute([
                $entryId,
                $line['account_id'],
                $line['description'],
                $line['debit'],
                $line['credit'],
            ]);
        }
    }

    return $entryId;
}

function recalculate_invoice_balance(PDO $pdo, int $invoiceId, ?int $tenantId = null): array
{
    $tenantId = tenant_runtime_id($tenantId);
    $sql = "
        SELECT id, total_amount, cash_paid, network_paid, customer_id
        FROM invoices
        WHERE id = ?
    ";
    $params = [$invoiceId];

    if (table_has_tenant($pdo, 'invoices')) {
        $sql .= " AND tenant_id = ?";
        $params[] = $tenantId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $invoice = $stmt->fetch();

    if (!$invoice) {
        throw new RuntimeException('الفاتورة غير موجودة.');
    }

    $paid = round((float) $invoice['cash_paid'] + (float) $invoice['network_paid'], 2);
    $remaining = max(0, round((float) $invoice['total_amount'] - $paid, 2));

    if ($remaining == 0.0) {
        $status = 'paid';
    } elseif ($paid > 0) {
        $status = 'partial';
    } else {
        $status = 'unpaid';
    }

    $updateSql = "
        UPDATE invoices
        SET credit_amount = ?, remaining_credit = ?, status = ?
        WHERE id = ?
    ";
    $updateParams = [$remaining, $remaining, $status, $invoiceId];
    if (table_has_tenant($pdo, 'invoices')) {
        $updateSql .= " AND tenant_id = ?";
        $updateParams[] = $tenantId;
    }
    $update = $pdo->prepare($updateSql);
    $update->execute($updateParams);

    $creditSql = "
        UPDATE customers c
        SET total_credit = (
            SELECT COALESCE(SUM(i.remaining_credit), 0)
            FROM invoices i
            WHERE i.customer_id = c.id AND COALESCE(i.is_void, 0) = 0
    ";
    if (table_has_tenant($pdo, 'invoices')) {
        $creditSql .= " AND i.tenant_id = ?";
    }
    $creditSql .= "
        )
        WHERE c.id = ?
    ";
    $creditParams = [];
    if (table_has_tenant($pdo, 'invoices')) {
        $creditParams[] = $tenantId;
    }
    $creditParams[] = (int) $invoice['customer_id'];
    if (table_has_tenant($pdo, 'customers')) {
        $creditSql .= " AND c.tenant_id = ?";
        $creditParams[] = $tenantId;
    }
    $creditStmt = $pdo->prepare($creditSql);
    $creditStmt->execute($creditParams);

    $invoice['remaining_credit'] = $remaining;
    $invoice['status'] = $status;

    return $invoice;
}

function recalculate_purchase_balance(PDO $pdo, int $purchaseId, ?int $tenantId = null): array
{
    $tenantId = tenant_runtime_id($tenantId);
    $sql = "
        SELECT id, purchase_number, supplier_id, total_amount, cash_paid, network_paid
        FROM purchases
        WHERE id = ?
    ";
    $params = [$purchaseId];
    if (table_has_tenant($pdo, 'purchases')) {
        $sql .= " AND tenant_id = ?";
        $params[] = $tenantId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $purchase = $stmt->fetch();

    if (!$purchase) {
        throw new RuntimeException('فاتورة الشراء غير موجودة.');
    }

    $cashPaid = round((float) $purchase['cash_paid'], 2);
    $networkPaid = round((float) $purchase['network_paid'], 2);
    $paid = round($cashPaid + $networkPaid, 2);
    $remaining = max(0, round((float) $purchase['total_amount'] - $paid, 2));

    if ($remaining > 0 && $paid == 0.0) {
        $paymentMethod = 'credit';
    } elseif ($cashPaid > 0 && $networkPaid > 0) {
        $paymentMethod = 'mixed';
    } elseif ($networkPaid > 0) {
        $paymentMethod = 'network';
    } else {
        $paymentMethod = 'cash';
    }

    $updateSql = "
        UPDATE purchases
        SET remaining_amount = ?, payment_method = ?
        WHERE id = ?
    ";
    $updateParams = [$remaining, $paymentMethod, $purchaseId];
    if (table_has_tenant($pdo, 'purchases')) {
        $updateSql .= " AND tenant_id = ?";
        $updateParams[] = $tenantId;
    }
    $update = $pdo->prepare($updateSql);
    $update->execute($updateParams);

    $purchase['remaining_amount'] = $remaining;
    $purchase['payment_method'] = $paymentMethod;

    return $purchase;
}

function get_last_purchase_price(PDO $pdo, int $productId): ?float
{
    if (!table_exists($pdo, 'purchase_items')) {
        return null;
    }

    $sql = "
        SELECT unit_cost
        FROM purchase_items
        WHERE product_id = ?
    ";
    $params = [$productId];
    if (table_has_tenant($pdo, 'purchase_items')) {
        $sql .= " AND tenant_id = ?";
        $params[] = tenant_runtime_id();
    }
    $sql .= "
        ORDER BY id DESC
        LIMIT 1
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $value = $stmt->fetchColumn();

    return $value !== false ? (float) $value : null;
}

function find_or_create_customer_car(PDO $pdo, int $customerId, array $carData, ?int $tenantId = null): ?int
{
    $tenantId = tenant_runtime_id($tenantId);
    $plateNumber = trim((string) ($carData['plate_number'] ?? ''));
    $carName = trim((string) ($carData['car_name'] ?? ''));
    $carType = trim((string) ($carData['car_type'] ?? ''));
    $carModel = trim((string) ($carData['car_model'] ?? ''));

    if ($customerId <= 0 || $plateNumber === '' || $carType === '') {
        return null;
    }

    $checkSql = "
        SELECT id
        FROM customer_cars
        WHERE customer_id = ? AND plate_number = ?
    ";
    $checkParams = [$customerId, $plateNumber];
    if (table_has_tenant($pdo, 'customer_cars')) {
        $checkSql .= " AND tenant_id = ?";
        $checkParams[] = $tenantId;
    }
    $checkSql .= " LIMIT 1";
    $check = $pdo->prepare($checkSql);
    $check->execute($checkParams);
    $existingId = $check->fetchColumn();

    if ($existingId) {
        $updateSql = "
            UPDATE customer_cars
            SET car_name = ?, car_type = ?, car_model = ?, is_active = 1
            WHERE id = ?
        ";
        $updateParams = [$carName ?: null, $carType, $carModel ?: null, (int) $existingId];
        if (table_has_tenant($pdo, 'customer_cars')) {
            $updateSql .= " AND tenant_id = ?";
            $updateParams[] = $tenantId;
        }
        $update = $pdo->prepare($updateSql);
        $update->execute($updateParams);
        return (int) $existingId;
    }

    if (table_has_tenant($pdo, 'customer_cars')) {
        $insert = $pdo->prepare("
            INSERT INTO customer_cars (tenant_id, customer_id, plate_number, car_name, car_type, car_model, is_active)
            VALUES (?, ?, ?, ?, ?, ?, 1)
        ");
        $insert->execute([$tenantId, $customerId, $plateNumber, $carName ?: null, $carType, $carModel ?: null]);
    } else {
        $insert = $pdo->prepare("
            INSERT INTO customer_cars (customer_id, plate_number, car_name, car_type, car_model, is_active)
            VALUES (?, ?, ?, ?, ?, 1)
        ");
        $insert->execute([$customerId, $plateNumber, $carName ?: null, $carType, $carModel ?: null]);
    }

    return (int) $pdo->lastInsertId();
}

function create_invoice_transaction(PDO $pdo, array $payload): array
{
    $tenantId = tenant_runtime_id($payload['tenant_id'] ?? null);
    $customerId = (int) ($payload['customer_id'] ?? 0);
    $customerCarId = !empty($payload['customer_car_id']) ? (int) $payload['customer_car_id'] : null;
    $employeeId = !empty($payload['employee_id']) ? (int) $payload['employee_id'] : null;
    $discount = round((float) ($payload['discount'] ?? 0), 2);
    $cashPaid = round((float) ($payload['cash_paid'] ?? 0), 2);
    $networkPaid = round((float) ($payload['network_paid'] ?? 0), 2);
    $notes = trim((string) ($payload['notes'] ?? ''));
    $invoiceDate = trim((string) ($payload['invoice_date'] ?? date('Y-m-d')));
    $createdBy = (int) ($payload['created_by'] ?? 0);
    $carData = $payload['car'] ?? [];
    $items = $payload['items'] ?? [];

    if (strlen($invoiceDate) >= 10) {
        $invoiceDate = substr($invoiceDate, 0, 10);
    }
    $invoiceDateObj = DateTime::createFromFormat('Y-m-d', $invoiceDate);
    if (!$invoiceDateObj || $invoiceDateObj->format('Y-m-d') !== $invoiceDate) {
        throw new InvalidArgumentException('تاريخ الفاتورة غير صالح.');
    }

    if ($customerId <= 0) {
        throw new InvalidArgumentException('يجب اختيار العميل.');
    }

    if ($tenantId > 0 && tenant_requires_employee_for_invoice($pdo, $tenantId) && $employeeId === null) {
        throw new InvalidArgumentException('يجب تحديد الموظف المنفذ قبل حفظ الفاتورة حسب إعدادات المؤسسة.');
    }

    if (empty($items) || !is_array($items)) {
        throw new InvalidArgumentException('يجب إضافة بند واحد على الأقل.');
    }

    $pdo->beginTransaction();

    try {
        if (!entity_belongs_to_tenant($pdo, 'customers', $customerId, $tenantId)) {
            throw new InvalidArgumentException('العميل المحدد لا يتبع المؤسسة الحالية.');
        }

        if ($customerCarId && !entity_belongs_to_tenant($pdo, 'customer_cars', $customerCarId, $tenantId)) {
            throw new InvalidArgumentException('السيارة المحددة لا تتبع المؤسسة الحالية.');
        }

        if ($employeeId && !entity_belongs_to_tenant($pdo, 'employees', $employeeId, $tenantId)) {
            throw new InvalidArgumentException('الموظف المحدد لا يتبع المؤسسة الحالية.');
        }

        if (!$customerCarId) {
            $customerCarId = find_or_create_customer_car($pdo, $customerId, $carData, $tenantId);
        }

        $invoiceNumber = generate_invoice_number($pdo);
        $subtotal = 0.0;
        $serviceRevenue = 0.0;
        $productRevenue = 0.0;
        $employeeCommission = 0.0;
        $preparedItems = [];

        foreach ($items as $item) {
            $itemType = $item['type'] ?? '';
            $itemId = (int) ($item['id'] ?? 0);
            $itemName = trim((string) ($item['name'] ?? ''));
            $quantity = max(1, (float) ($item['quantity'] ?? 1));
            $unitPrice = round((float) ($item['price'] ?? 0), 2);
            $productUsed = max(0, (float) ($item['product_used'] ?? 0));
            $carPlate = trim((string) ($item['car_plate'] ?? ''));
            $total = round($quantity * $unitPrice, 2);
            $commissionRate = 0.0;

            if (!$itemName || $unitPrice < 0) {
                throw new InvalidArgumentException('يوجد بند غير مكتمل في الفاتورة.');
            }

            if ($itemType === 'service' && $itemId > 0) {
                if (!entity_belongs_to_tenant($pdo, 'services', $itemId, $tenantId)) {
                    throw new InvalidArgumentException('إحدى الخدمات لا تتبع المؤسسة الحالية.');
                }
                $serviceSql = "SELECT commission_percentage FROM services WHERE id = ?";
                $serviceParams = [$itemId];
                if (table_has_tenant($pdo, 'services')) {
                    $serviceSql .= " AND tenant_id = ?";
                    $serviceParams[] = $tenantId;
                }
                $stmt = $pdo->prepare($serviceSql);
                $stmt->execute($serviceParams);
                $service = $stmt->fetch();
                if ($service) {
                    $commissionRate = (float) $service['commission_percentage'];
                }
                $serviceRevenue += $total;
                $employeeCommission += round($total * ($commissionRate / 100), 2);
            } elseif ($itemType === 'product') {
                $productRevenue += $total;

                if ($productUsed > 0 && $itemId > 0) {
                    if (!entity_belongs_to_tenant($pdo, 'products', $itemId, $tenantId)) {
                        throw new InvalidArgumentException('أحد المنتجات لا يتبع المؤسسة الحالية.');
                    }
                    $stockSql = "SELECT current_stock, avg_cost FROM products WHERE id = ?";
                    $stockParams = [$itemId];
                    if (table_has_tenant($pdo, 'products')) {
                        $stockSql .= " AND tenant_id = ?";
                        $stockParams[] = $tenantId;
                    }
                    $stockSql .= " FOR UPDATE";
                    $stockStmt = $pdo->prepare($stockSql);
                    $stockStmt->execute($stockParams);
                    $product = $stockStmt->fetch();

                    if (!$product) {
                        throw new InvalidArgumentException('أحد المنتجات غير موجود.');
                    }

                    if ((float) $product['current_stock'] < $productUsed) {
                        throw new InvalidArgumentException('المخزون غير كافٍ للمنتج: ' . $itemName);
                    }
                }
            } else {
                throw new InvalidArgumentException('نوع البند غير صالح.');
            }

            $subtotal += $total;
            $preparedItems[] = [
                'type' => $itemType,
                'id' => $itemId ?: null,
                'name' => $itemName,
                'quantity' => $quantity,
                'price' => $unitPrice,
                'total' => $total,
                'product_used' => $productUsed,
                'service_price' => $unitPrice,
                'car_plate' => $carPlate,
            ];
        }

        if ($discount < 0 || $discount > round($subtotal, 2)) {
            throw new InvalidArgumentException('قيمة الخصم يجب أن تكون بين صفر وإجمالي الفاتورة.');
        }
        // Book revenue net of the discount, so debits (cash, network, receivable) equal credits.
        $discountOnServices = min($discount, $serviceRevenue);
        $serviceRevenueNet = round($serviceRevenue - $discountOnServices, 2);
        $productRevenueNet = round($productRevenue - ($discount - $discountOnServices), 2);

        // Saudi VAT: the discount reduces the taxable base before VAT is added.
        $vatRate = tenant_vat_rate($pdo, $tenantId);
        $netAmount = round($subtotal - $discount, 2);
        $vatAmount = round($netAmount * ($vatRate / 100), 2);
        $totalAmount = round($netAmount + $vatAmount, 2);
        
        $paidAmount = round($cashPaid + $networkPaid, 2);

        if ($paidAmount > $totalAmount) {
        throw new InvalidArgumentException('إجمالي المبلغ المدفوع أكبر من إجمالي الفاتورة.');
        }

        $remainingCredit = round($totalAmount - $paidAmount, 2);
        $status = $remainingCredit == 0.0 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid');

        $hasInvoiceDateColumn = column_exists($pdo, 'invoices', 'invoice_date');
        if (table_has_tenant($pdo, 'invoices')) {
            $invoiceColumns = [
                'tenant_id', 'invoice_number', 'customer_id', 'customer_car_id', 'employee_id', 'subtotal', 'discount',
                'total_amount', 'cash_paid', 'network_paid', 'credit_amount', 'remaining_credit',
                'status', 'notes', 'created_by',
            ];
            $invoiceValues = [
                $tenantId,
                $invoiceNumber,
                $customerId,
                $customerCarId,
                $employeeId,
                $subtotal,
                $discount,
                $totalAmount,
                $cashPaid,
                $networkPaid,
                $remainingCredit,
                $remainingCredit,
                $status,
                $notes,
                $createdBy,
            ];
        } else {
            $invoiceColumns = [
                'invoice_number', 'customer_id', 'customer_car_id', 'employee_id', 'subtotal', 'discount',
                'total_amount', 'cash_paid', 'network_paid', 'credit_amount', 'remaining_credit',
                'status', 'notes', 'created_by',
            ];
            $invoiceValues = [
                $invoiceNumber,
                $customerId,
                $customerCarId,
                $employeeId,
                $subtotal,
                $discount,
                $totalAmount,
                $cashPaid,
                $networkPaid,
                $remainingCredit,
                $remainingCredit,
                $status,
                $notes,
                $createdBy,
            ];
        }
        if ($hasInvoiceDateColumn) {
            $invoiceColumns[] = 'invoice_date';
            $invoiceValues[] = $invoiceDate;
        }
        if (column_exists($pdo, 'invoices', 'vat_rate')) {
            $invoiceColumns[] = 'vat_rate';
            $invoiceValues[] = $vatRate;
        }
        if (column_exists($pdo, 'invoices', 'vat_amount')) {
            $invoiceColumns[] = 'vat_amount';
            $invoiceValues[] = $vatAmount;
        }
        $stmt = $pdo->prepare("
            INSERT INTO invoices (" . implode(', ', $invoiceColumns) . ")
            VALUES (" . implode(', ', array_fill(0, count($invoiceColumns), '?')) . ")
        ");
        $stmt->execute($invoiceValues);

        $invoiceId = (int) $pdo->lastInsertId();

        if (table_has_tenant($pdo, 'invoice_items')) {
            $itemStmt = $pdo->prepare("
                INSERT INTO invoice_items (
                    tenant_id, invoice_id, item_type, item_id, item_name, car_plate, quantity,
                    unit_price, service_price, total_price, product_used, notes
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
        } else {
            $itemStmt = $pdo->prepare("
                INSERT INTO invoice_items (
                    invoice_id, item_type, item_id, item_name, car_plate, quantity,
                    unit_price, service_price, total_price, product_used, notes
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
        }

        foreach ($preparedItems as $item) {
            if (table_has_tenant($pdo, 'invoice_items')) {
                $itemStmt->execute([
                    $tenantId,
                    $invoiceId,
                    $item['type'],
                    $item['id'],
                    $item['name'],
                    $item['car_plate'] ?: null,
                    $item['quantity'],
                    $item['price'],
                    $item['service_price'],
                    $item['total'],
                    $item['product_used'],
                    null,
                ]);
            } else {
                $itemStmt->execute([
                    $invoiceId,
                    $item['type'],
                    $item['id'],
                    $item['name'],
                    $item['car_plate'] ?: null,
                    $item['quantity'],
                    $item['price'],
                    $item['service_price'],
                    $item['total'],
                    $item['product_used'],
                    null,
                ]);
            }

        }

        if ($employeeId && table_exists($pdo, 'employee_commissions') && $employeeCommission > 0) {
            $commissionStmt = $pdo->prepare("
                INSERT INTO employee_commissions (
                    employee_id, invoice_id, commission_date, amount, status, notes, created_by
                ) VALUES (?, ?, CURRENT_DATE, ?, 'pending', ?, ?)
            ");
            $commissionStmt->execute([
                $employeeId,
                $invoiceId,
                $employeeCommission,
                'عمولة مستحقة من الفاتورة ' . $invoiceNumber,
                $createdBy,
            ]);
        }

        $journalEntryId = create_journal_entry($pdo, [
            'tenant_id' => $tenantId,
            'entry_date' => $invoiceDate . ' ' . date('H:i:s'),
            'reference_type' => 'invoice',
            'reference_id' => $invoiceId,
            'description' => 'إثبات فاتورة ' . $invoiceNumber,
            'created_by' => $createdBy,
        ], [
            ['account_code' => '1000', 'debit' => $cashPaid, 'credit' => 0, 'description' => 'تحصيل نقدي'],
            ['account_code' => '1010', 'debit' => $networkPaid, 'credit' => 0, 'description' => 'تحصيل شبكة'],
            ['account_code' => '1100', 'debit' => $remainingCredit, 'credit' => 0, 'description' => 'ذمة العميل'],
            ['account_code' => '4000', 'debit' => 0, 'credit' => $serviceRevenueNet, 'description' => 'إيراد خدمات'],
            ['account_code' => '4010', 'debit' => 0, 'credit' => $productRevenueNet, 'description' => 'إيراد منتجات'],
            ['account_code' => '2300', 'debit' => 0, 'credit' => $vatAmount, 'description' => 'ضريبة القيمة المضافة على المبيعات'],
        ]);
        if (!$journalEntryId) {
            throw new RuntimeException('فشل إنشاء القيد المحاسبي للفاتورة');
        }

        recalculate_invoice_balance($pdo, $invoiceId, $tenantId);

        $pdo->commit();

        audit_event($pdo, 'invoice_create', 'إنشاء فاتورة جديدة: ' . $invoiceNumber, [
            'module' => 'invoices',
            'entity_type' => 'invoice',
            'entity_id' => $invoiceId,
            'reason' => 'إنشاء فاتورة',
            'before_data' => [
                'customer_id' => $customerId,
                'customer_car_id' => $customerCarId,
                'employee_id' => $employeeId,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total_amount' => $totalAmount,
                'cash_paid' => $cashPaid,
                'network_paid' => $networkPaid,
            ],
            'after_data' => [
                'invoice_id' => $invoiceId,
                'invoice_number' => $invoiceNumber,
                'customer_id' => $customerId,
                'customer_car_id' => $customerCarId,
                'employee_id' => $employeeId,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'vat_rate' => $vatRate,
                'vat_amount' => $vatAmount,
                'total_amount' => $totalAmount,
                'cash_paid' => $cashPaid,
                'network_paid' => $networkPaid,
                'remaining_credit' => $remainingCredit,
                'items_count' => count($preparedItems),
            ],
        ]);

        return [
            'invoice_id' => $invoiceId,
            'invoice_number' => $invoiceNumber,
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function tenant_requires_employee_for_invoice(PDO $pdo, ?int $tenantId = null): bool
{
    $tenantId = tenant_runtime_id($tenantId);
    if ($tenantId <= 0) {
        return false;
    }

    if (!auth_table_exists($pdo, 'institution_settings')) {
        return false;
    }

    if (!column_exists($pdo, 'institution_settings', 'require_employee_for_invoice')) {
        return false;
    }

    $sql = 'SELECT require_employee_for_invoice FROM institution_settings';
    $params = [];

    if (column_exists($pdo, 'institution_settings', 'tenant_id')) {
        $sql .= ' WHERE tenant_id = ?';
        $params[] = $tenantId;
    }

    $sql .= ' ORDER BY id ASC LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $value = $stmt->fetchColumn();

    return (int) $value === 1;
}

/**
 * Tenant VAT rate in percent (Saudi default 15). Configurable per tenant via
 * institution_settings.vat_rate; falls back to 15 when the column is missing.
 */
function tenant_vat_rate(PDO $pdo, ?int $tenantId = null): float
{
    $tenantId = tenant_runtime_id($tenantId);
    if ($tenantId <= 0) {
        return 15.0;
    }

    if (!auth_table_exists($pdo, 'institution_settings')) {
        return 15.0;
    }

    if (!column_exists($pdo, 'institution_settings', 'vat_rate')) {
        return 15.0;
    }

    $sql = 'SELECT vat_rate FROM institution_settings';
    $params = [];

    if (column_exists($pdo, 'institution_settings', 'tenant_id')) {
        $sql .= ' WHERE tenant_id = ?';
        $params[] = $tenantId;
    }

    $sql .= ' ORDER BY id ASC LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $value = $stmt->fetchColumn();

    if ($value === false || $value === null) {
        return 15.0;
    }

    $rate = (float) $value;
    if ($rate < 0) {
        return 0.0;
    }
    if ($rate > 100) {
        return 100.0;
    }

    return $rate;
}

function record_customer_payment(PDO $pdo, array $payload): array
{
    $tenantId = tenant_runtime_id($payload['tenant_id'] ?? null);
    $invoiceId = (int) ($payload['invoice_id'] ?? 0);
    $amount = round((float) ($payload['amount'] ?? 0), 2);
    $paymentMethod = $payload['payment_method'] ?? 'cash';
    $notes = trim((string) ($payload['notes'] ?? ''));
    $receivedBy = (int) ($payload['received_by'] ?? 0);

    if ($invoiceId <= 0 || $amount <= 0) {
        throw new InvalidArgumentException('بيانات السداد غير مكتملة.');
    }

    if (!in_array($paymentMethod, ['cash', 'network'], true)) {
        throw new InvalidArgumentException('طريقة السداد غير صالحة.');
    }

    $pdo->beginTransaction();

    try {
        $sql = "
            SELECT i.id, i.invoice_number, i.customer_id, i.remaining_credit
            FROM invoices i
            WHERE i.id = ?
        ";
        $params = [$invoiceId];
        if (table_has_tenant($pdo, 'invoices')) {
            $sql .= " AND i.tenant_id = ?";
            $params[] = $tenantId;
        }
        $sql .= " FOR UPDATE";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $invoice = $stmt->fetch();

        if (!$invoice) {
            throw new RuntimeException('الفاتورة غير موجودة.');
        }

        if ($amount > (float) $invoice['remaining_credit']) {
            throw new InvalidArgumentException('مبلغ السداد أكبر من المتبقي على الفاتورة.');
        }

        if (column_exists($pdo, 'customer_payments', 'general_receipt_voucher_id')) {
            if (table_has_tenant($pdo, 'customer_payments')) {
                $insert = $pdo->prepare("
                    INSERT INTO customer_payments (tenant_id, invoice_id, customer_id, general_receipt_voucher_id, amount, payment_method, notes, received_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $insert->execute([
                    $tenantId,
                    $invoiceId,
                    $invoice['customer_id'],
                    null,
                    $amount,
                    $paymentMethod,
                    $notes,
                    $receivedBy,
                ]);
            } else {
                $insert = $pdo->prepare("
                    INSERT INTO customer_payments (invoice_id, customer_id, general_receipt_voucher_id, amount, payment_method, notes, received_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $insert->execute([
                    $invoiceId,
                    $invoice['customer_id'],
                    null,
                    $amount,
                    $paymentMethod,
                    $notes,
                    $receivedBy,
                ]);
            }
        } else {
            if (table_has_tenant($pdo, 'customer_payments')) {
                $insert = $pdo->prepare("
                    INSERT INTO customer_payments (tenant_id, invoice_id, customer_id, amount, payment_method, notes, received_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $insert->execute([
                    $tenantId,
                    $invoiceId,
                    $invoice['customer_id'],
                    $amount,
                    $paymentMethod,
                    $notes,
                    $receivedBy,
                ]);
            } else {
                $insert = $pdo->prepare("
                    INSERT INTO customer_payments (invoice_id, customer_id, amount, payment_method, notes, received_by)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $insert->execute([
                    $invoiceId,
                    $invoice['customer_id'],
                    $amount,
                    $paymentMethod,
                    $notes,
                    $receivedBy,
                ]);
            }
        }

        $paymentId = (int) $pdo->lastInsertId();

        $column = $paymentMethod === 'cash' ? 'cash_paid' : 'network_paid';
        $updateSql = "UPDATE invoices SET {$column} = {$column} + ? WHERE id = ?";
        $updateParams = [$amount, $invoiceId];
        if (table_has_tenant($pdo, 'invoices')) {
            $updateSql .= " AND tenant_id = ?";
            $updateParams[] = $tenantId;
        }
        $update = $pdo->prepare($updateSql);
        $update->execute($updateParams);

        $updatedInvoice = recalculate_invoice_balance($pdo, $invoiceId, $tenantId);

        if (table_exists($pdo, 'receipt_vouchers')) {
            // A receipt number must be unique per tenant: append the per-invoice
            // sequence so a second payment on the same invoice gets its own number.
            $receiptBase = 'RCPT-' . date('Ymd') . '-' . str_pad((string) $invoiceId, 4, '0', STR_PAD_LEFT);
            $receiptSeqSql = "SELECT COUNT(*) FROM receipt_vouchers WHERE receipt_number LIKE ?";
            $receiptSeqParams = [$receiptBase . '%'];
            if (table_has_tenant($pdo, 'receipt_vouchers')) {
                $receiptSeqSql .= " AND tenant_id = ?";
                $receiptSeqParams[] = $tenantId;
            }
            $receiptSeqStmt = $pdo->prepare($receiptSeqSql);
            $receiptSeqStmt->execute($receiptSeqParams);
            $receiptNumber = $receiptBase . '-' . ((int) $receiptSeqStmt->fetchColumn() + 1);
            if (table_has_tenant($pdo, 'receipt_vouchers')) {
                $receiptStmt = $pdo->prepare("
                    INSERT INTO receipt_vouchers (
                        tenant_id, receipt_number, customer_id, invoice_id, amount, payment_method, receipt_date, notes, received_by
                    ) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?)
                ");
                $receiptStmt->execute([
                    $tenantId,
                    $receiptNumber,
                    $invoice['customer_id'],
                    $invoiceId,
                    $amount,
                    $paymentMethod,
                    $notes,
                    $receivedBy,
                ]);
            } else {
                $receiptStmt = $pdo->prepare("
                    INSERT INTO receipt_vouchers (
                        receipt_number, customer_id, invoice_id, amount, payment_method, receipt_date, notes, received_by
                    ) VALUES (?, ?, ?, ?, ?, NOW(), ?, ?)
                ");
                $receiptStmt->execute([
                    $receiptNumber,
                    $invoice['customer_id'],
                    $invoiceId,
                    $amount,
                    $paymentMethod,
                    $notes,
                    $receivedBy,
                ]);
            }
        }

        $journalEntryId = create_journal_entry($pdo, [
            'tenant_id' => $tenantId,
            'entry_date' => date('Y-m-d H:i:s'),
            'reference_type' => 'customer_payment',
            'reference_id' => $invoiceId,
            'description' => 'تحصيل دفعة من الفاتورة ' . $invoice['invoice_number'],
            'created_by' => $receivedBy,
        ], [
            ['account_code' => $paymentMethod === 'cash' ? '1000' : '1010', 'debit' => $amount, 'credit' => 0, 'description' => 'تحصيل من العميل'],
            ['account_code' => '1100', 'debit' => 0, 'credit' => $amount, 'description' => 'تخفيض ذمة العميل'],
        ]);
        if (!$journalEntryId) {
            throw new RuntimeException('فشل إنشاء القيد المحاسبي للدفعة');
        }

        $pdo->commit();

        audit_event($pdo, 'customer_payment_add', 'تسجيل دفعة على الفاتورة: ' . $invoice['invoice_number'], [
            'module' => 'invoices',
            'entity_type' => 'customer_payment',
            'entity_id' => $paymentId,
            'reason' => 'تسجيل دفعة عميل',
            'before_data' => [
                'invoice_id' => $invoiceId,
                'invoice_number' => $invoice['invoice_number'],
                'customer_id' => $invoice['customer_id'],
                'remaining_credit' => $invoice['remaining_credit'],
            ],
            'after_data' => [
                'payment_id' => $paymentId,
                'invoice_id' => $invoiceId,
                'invoice_number' => $invoice['invoice_number'],
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'notes' => $notes,
                'received_by' => $receivedBy,
            ],
        ]);

        return [
            'invoice_number' => $invoice['invoice_number'],
            'remaining_credit' => $updatedInvoice['remaining_credit'],
            'status' => $updatedInvoice['status'],
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function record_purchase(PDO $pdo, array $payload): array
{
    if (!table_exists($pdo, 'purchases') || !table_exists($pdo, 'purchase_items')) {
        throw new RuntimeException('جدول السداد المجمع غير موجود. نفذ تحديث قاعدة البيانات أولاً.');
    }

    $tenantId = tenant_runtime_id($payload['tenant_id'] ?? null);
    $supplierId = !empty($payload['supplier_id']) ? (int) $payload['supplier_id'] : null;
    $paperInvoiceNumber = trim((string) ($payload['paper_invoice_number'] ?? ''));
    $purchaseDate = $payload['purchase_date'] ?? date('Y-m-d');
    $receivedDate = $payload['received_date'] ?? $purchaseDate;
    $paymentMethod = $payload['payment_method'] ?? 'cash';
    $cashPaid = round((float) ($payload['cash_paid'] ?? 0), 2);
    $networkPaid = round((float) ($payload['network_paid'] ?? 0), 2);
    $notes = trim((string) ($payload['notes'] ?? ''));
    $createdBy = (int) ($payload['created_by'] ?? 0);
    $items = $payload['items'] ?? [];
    $paperInvoiceFile = $payload['paper_invoice_pdf'] ?? null;

    if ($paperInvoiceNumber === '') {
        throw new InvalidArgumentException('يجب إدخال رقم فاتورة المورد الورقية.');
    }

    if (empty($items) || !is_array($items)) {
        throw new InvalidArgumentException('يجب إضافة صنف واحد على الأقل إلى فاتورة الشراء.');
    }

    if ($supplierId && !entity_belongs_to_tenant($pdo, 'suppliers', $supplierId, $tenantId)) {
        throw new InvalidArgumentException('المورد المحدد لا يتبع المؤسسة الحالية.');
    }

    $storedPdfPath = null;
    $pdo->beginTransaction();

    try {
        $purchaseNumber = generate_purchase_number($pdo);
        $totalAmount = 0.0;

        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            if ($productId > 0 && !entity_belongs_to_tenant($pdo, 'products', $productId, $tenantId)) {
        throw new InvalidArgumentException('أحد المنتجات لا يتبع المؤسسة الحالية.');
            }
            $quantity = (float) ($item['quantity'] ?? 0);
            $unitCost = (float) ($item['unit_cost'] ?? 0);
            if ($quantity <= 0 || $unitCost < 0) {
        throw new InvalidArgumentException('كمية الصنف يجب أن تكون أكبر من صفر وتكلفة الوحدة غير سالبة.');
            }
            $totalAmount += round($quantity * $unitCost, 2);
        }

        // Saudi VAT on purchases: input VAT is recoverable, so inventory stays at net
        // cost while the supplier is owed the gross amount (net + VAT).
        $vatRate = tenant_vat_rate($pdo, $tenantId);
        $netAmount = round($totalAmount, 2);
        $vatAmount = round($netAmount * ($vatRate / 100), 2);
        $totalAmount = round($netAmount + $vatAmount, 2);

        $paidAmount = round($cashPaid + $networkPaid, 2);
        if ($paidAmount > $totalAmount) {
        throw new InvalidArgumentException('إجمالي المبلغ المدفوع أكبر من إجمالي فاتورة الشراء.');
        }

        $remainingAmount = round($totalAmount - $paidAmount, 2);

        $purchaseColumns = ['purchase_number', 'paper_invoice_number', 'paper_invoice_pdf', 'supplier_id', 'purchase_date', 'received_date', 'total_amount', 'cash_paid', 'network_paid', 'remaining_amount', 'payment_method', 'notes', 'created_by'];
        $purchaseValues = [$purchaseNumber, $paperInvoiceNumber ?: null, null, $supplierId, $purchaseDate, $receivedDate, $totalAmount, $cashPaid, $networkPaid, $remainingAmount, $paymentMethod, $notes, $createdBy];
        if (column_exists($pdo, 'purchases', 'vat_rate')) {
            $purchaseColumns[] = 'vat_rate';
            $purchaseValues[] = $vatRate;
        }
        if (column_exists($pdo, 'purchases', 'vat_amount')) {
            $purchaseColumns[] = 'vat_amount';
            $purchaseValues[] = $vatAmount;
        }
        if (table_has_tenant($pdo, 'purchases')) {
            array_unshift($purchaseColumns, 'tenant_id');
            array_unshift($purchaseValues, $tenantId);
        }
        $headerStmt = $pdo->prepare("INSERT INTO purchases (" . implode(', ', $purchaseColumns) . ") VALUES (" . implode(', ', array_fill(0, count($purchaseColumns), '?')) . ")");
        $headerStmt->execute($purchaseValues);

        $purchaseId = (int) $pdo->lastInsertId();

        if (is_array($paperInvoiceFile) && !empty($paperInvoiceFile['name']) && (int) ($paperInvoiceFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ((int) ($paperInvoiceFile['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('تعذر رفع ملف PDF لفاتورة الشراء.');
            }

            $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'purchases';
            $uploadResult = upload_file($paperInvoiceFile, $uploadDir, ['pdf']);

            if (empty($uploadResult['success'])) {
        throw new RuntimeException($uploadResult['message'] ?? 'تعذر رفع ملف PDF.');
            }

            $storedPdfPath = 'uploads/purchases/' . basename((string) $uploadResult['file_name']);
            $pdfSql = 'UPDATE purchases SET paper_invoice_pdf = ? WHERE id = ?';
            $pdfParams = [$storedPdfPath, $purchaseId];
            if (table_has_tenant($pdo, 'purchases')) {
                $pdfSql .= ' AND tenant_id = ?';
                $pdfParams[] = $tenantId;
            }
            $pdfStmt = $pdo->prepare($pdfSql);
            $pdfStmt->execute($pdfParams);
        }

        if (table_has_tenant($pdo, 'purchase_items')) {
            $itemStmt = $pdo->prepare("INSERT INTO purchase_items (tenant_id, purchase_id, product_id, item_name, quantity, unit_cost, total_cost, last_purchase_price, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        } else {
            $itemStmt = $pdo->prepare("INSERT INTO purchase_items (purchase_id, product_id, item_name, quantity, unit_cost, total_cost, last_purchase_price, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        }
        $updateProductSql = "UPDATE products SET current_stock = current_stock + (?::numeric), avg_cost = CASE WHEN (current_stock::numeric + (?::numeric)) <= 0 THEN avg_cost ELSE ROUND(((current_stock::numeric * avg_cost::numeric) + ((?::numeric) * (?::numeric))) / (current_stock::numeric + (?::numeric)), 2) END WHERE id = ?";
        if (table_has_tenant($pdo, 'products')) {
            $updateProductSql .= " AND tenant_id = ?";
        }
        $updateProductStmt = $pdo->prepare($updateProductSql);

        if (table_has_tenant($pdo, 'stock_movements')) {
            $movementStmt = $pdo->prepare("INSERT INTO stock_movements (tenant_id, product_id, movement_type, quantity, unit_cost, reference_type, reference_id, notes, created_by) VALUES (?, ?, 'in', ?, ?, 'purchase', ?, ?, ?)");
        } else {
            $movementStmt = $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, unit_cost, reference_type, reference_id, notes, created_by) VALUES (?, 'in', ?, ?, 'purchase', ?, ?, ?)");
        }

        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $itemName = trim((string) ($item['item_name'] ?? ''));
            $quantity = (float) ($item['quantity'] ?? 0);
            $unitCost = round((float) ($item['unit_cost'] ?? 0), 2);
            $totalCost = round($quantity * $unitCost, 2);
            $lastPrice = $productId > 0 ? get_last_purchase_price($pdo, $productId) : null;

            if ($productId > 0) {
                $productSql = "SELECT name FROM products WHERE id = ?";
                $productParams = [$productId];
                if (table_has_tenant($pdo, 'products')) {
                    $productSql .= " AND tenant_id = ?";
                    $productParams[] = $tenantId;
                }
                $productStmt = $pdo->prepare($productSql);
                $productStmt->execute($productParams);
                $dbProductName = $productStmt->fetchColumn();
                if ($dbProductName) {
                    $itemName = (string) $dbProductName;
                }
            }

            if (table_has_tenant($pdo, 'purchase_items')) {
                $itemStmt->execute([$tenantId, $purchaseId, $productId ?: null, $itemName, $quantity, $unitCost, $totalCost, $lastPrice, $item['notes'] ?? null]);
            } else {
                $itemStmt->execute([$purchaseId, $productId ?: null, $itemName, $quantity, $unitCost, $totalCost, $lastPrice, $item['notes'] ?? null]);
            }

            if ($productId > 0) {
                $updateParams = [$quantity, $quantity, $quantity, $unitCost, $quantity, $productId];
                if (table_has_tenant($pdo, 'products')) {
                    $updateParams[] = $tenantId;
                }
                $updateProductStmt->execute($updateParams);
                if (table_has_tenant($pdo, 'stock_movements')) {
                    $movementStmt->execute([$tenantId, $productId, $quantity, $unitCost, $purchaseId, 'إثبات إدخال مخزوني للشراء ' . $purchaseNumber, $createdBy]);
                } else {
                    $movementStmt->execute([$productId, $quantity, $unitCost, $purchaseId, 'إثبات إدخال مخزوني للشراء ' . $purchaseNumber, $createdBy]);
                }
            }
        }

        $journalEntryId = create_journal_entry($pdo, [
            'tenant_id' => $tenantId,
            'entry_date' => $purchaseDate . ' 12:00:00',
            'reference_type' => 'purchase',
            'reference_id' => $purchaseId,
            'description' => 'إثبات مشتريات ' . $purchaseNumber,
            'created_by' => $createdBy,
        ], [
            ['account_code' => '1200', 'debit' => $netAmount, 'credit' => 0, 'description' => 'إثبات المشتريات'],
            ['account_code' => '1400', 'debit' => $vatAmount, 'credit' => 0, 'description' => 'ضريبة القيمة المضافة على المشتريات'],
            ['account_code' => '1000', 'debit' => 0, 'credit' => $cashPaid, 'description' => 'نقداً مدفوع'],
            ['account_code' => '1010', 'debit' => 0, 'credit' => $networkPaid, 'description' => 'شبكة مدفوع'],
            ['account_code' => '2100', 'debit' => 0, 'credit' => $remainingAmount, 'description' => 'ذمة المورد'],
        ]);
        if (!$journalEntryId) {
            throw new RuntimeException('فشل إنشاء القيد المحاسبي للمشتريات');
        }

        $pdo->commit();

        audit_event($pdo, 'purchase_add', 'إضافة مشتريات: ' . $purchaseNumber, [
            'module' => 'purchases',
            'entity_type' => 'purchase',
            'entity_id' => $purchaseId,
            'reason' => 'إضافة فاتورة شراء',
            'before_data' => [
                'supplier_id' => $supplierId,
                'purchase_date' => $purchaseDate,
                'received_date' => $receivedDate,
                'total_amount' => $totalAmount,
                'cash_paid' => $cashPaid,
                'network_paid' => $networkPaid,
                'remaining_amount' => $remainingAmount,
            ],
            'after_data' => [
                'purchase_id' => $purchaseId,
                'purchase_number' => $purchaseNumber,
                'supplier_id' => $supplierId,
                'purchase_date' => $purchaseDate,
                'received_date' => $receivedDate,
                'vat_rate' => $vatRate,
                'vat_amount' => $vatAmount,
                'total_amount' => $totalAmount,
                'cash_paid' => $cashPaid,
                'network_paid' => $networkPaid,
                'remaining_amount' => $remainingAmount,
            ],
        ]);

        return [
            'purchase_id' => $purchaseId,
            'purchase_number' => $purchaseNumber,
            'paper_invoice_pdf' => $storedPdfPath,
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        if ($storedPdfPath) {
            $absolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $storedPdfPath);
            if (is_file($absolutePath)) {
                @unlink($absolutePath);
            }
        }
        throw $e;
    }
}

function record_supplier_payment(PDO $pdo, array $payload): array
{
    if (!table_exists($pdo, 'supplier_payments') || !table_exists($pdo, 'purchases')) {
        throw new RuntimeException('جدول سداد الموردين غير موجود. نفذ تحديث قاعدة البيانات أولاً.');
    }

    $tenantId = tenant_runtime_id($payload['tenant_id'] ?? null);
    $supplierId = (int) ($payload['supplier_id'] ?? 0);
    $purchaseId = (int) ($payload['purchase_id'] ?? 0);
    $amount = round((float) ($payload['amount'] ?? 0), 2);
    $paymentMethod = $payload['payment_method'] ?? 'cash';
    $notes = trim((string) ($payload['notes'] ?? ''));
    $paidBy = (int) ($payload['paid_by'] ?? 0);

    if ($supplierId <= 0 || $purchaseId <= 0 || $amount <= 0) {
        throw new InvalidArgumentException('يجب إدخال المورد والشراء والمبلغ بشكل صحيح.');
    }

    if (!in_array($paymentMethod, ['cash', 'network'], true)) {
        throw new InvalidArgumentException('طريقة سداد المورد غير صالحة.');
    }

    if (!entity_belongs_to_tenant($pdo, 'suppliers', $supplierId, $tenantId)) {
        throw new InvalidArgumentException('المورد المحدد لا يتبع المؤسسة الحالية.');
    }

    $pdo->beginTransaction();

    try {
        $purchaseSql = "SELECT id, purchase_number, supplier_id, remaining_amount FROM purchases WHERE id = ?";
        $purchaseParams = [$purchaseId];
        if (table_has_tenant($pdo, 'purchases')) {
            $purchaseSql .= " AND tenant_id = ?";
            $purchaseParams[] = $tenantId;
        }
        $purchaseSql .= " FOR UPDATE";
        $purchaseStmt = $pdo->prepare($purchaseSql);
        $purchaseStmt->execute($purchaseParams);
        $purchase = $purchaseStmt->fetch();

        if (!$purchase) {
                throw new RuntimeException('تعذر العثور على الشراء المحدد.');
        }

        if ((int) $purchase['supplier_id'] !== $supplierId) {
            throw new InvalidArgumentException('الشراء المحدد لا يتبع المؤسسة الحالية.');
        }

        if ((float) $purchase['remaining_amount'] <= 0) {
                throw new InvalidArgumentException('الشراء مسدد بالكامل.');
        }

        if ($amount > (float) $purchase['remaining_amount']) {
            throw new InvalidArgumentException('مبلغ السداد أكبر من المتبقي على الشراء.');
        }

        $paymentNumber = generate_supplier_payment_number($pdo);
        if (table_has_tenant($pdo, 'supplier_payments')) {
            $paymentStmt = $pdo->prepare("INSERT INTO supplier_payments (tenant_id, payment_number, supplier_id, purchase_id, amount, payment_method, payment_date, notes, paid_by) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?)");
            $paymentStmt->execute([$tenantId, $paymentNumber, $supplierId, $purchaseId, $amount, $paymentMethod, $notes, $paidBy]);
        } else {
            $paymentStmt = $pdo->prepare("INSERT INTO supplier_payments (payment_number, supplier_id, purchase_id, amount, payment_method, payment_date, notes, paid_by) VALUES (?, ?, ?, ?, ?, NOW(), ?, ?)");
            $paymentStmt->execute([$paymentNumber, $supplierId, $purchaseId, $amount, $paymentMethod, $notes, $paidBy]);
        }
        $supplierPaymentId = (int) $pdo->lastInsertId();

        $column = $paymentMethod === 'cash' ? 'cash_paid' : 'network_paid';
        $updateSql = "UPDATE purchases SET {$column} = {$column} + ? WHERE id = ?";
        $updateParams = [$amount, $purchaseId];
        if (table_has_tenant($pdo, 'purchases')) {
            $updateSql .= " AND tenant_id = ?";
            $updateParams[] = $tenantId;
        }
        $updateStmt = $pdo->prepare($updateSql);
        $updateStmt->execute($updateParams);

        $updatedPurchase = recalculate_purchase_balance($pdo, $purchaseId, $tenantId);

        $voucherNumber = null;
        if (table_exists($pdo, 'payment_vouchers')) {
            $voucherNumber = generate_payment_voucher_number($pdo);
            if (table_has_tenant($pdo, 'payment_vouchers')) {
                $voucherStmt = $pdo->prepare("INSERT INTO payment_vouchers (tenant_id, voucher_number, supplier_id, purchase_id, supplier_payment_id, amount, payment_method, voucher_date, notes, paid_by) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?)");
                $voucherStmt->execute([$tenantId, $voucherNumber, $supplierId, $purchaseId, $supplierPaymentId, $amount, $paymentMethod, $notes, $paidBy]);
            } else {
                $voucherStmt = $pdo->prepare("INSERT INTO payment_vouchers (voucher_number, supplier_id, purchase_id, supplier_payment_id, amount, payment_method, voucher_date, notes, paid_by) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?)");
                $voucherStmt->execute([$voucherNumber, $supplierId, $purchaseId, $supplierPaymentId, $amount, $paymentMethod, $notes, $paidBy]);
            }
        }

        $journalEntryId = create_journal_entry($pdo, [
            'tenant_id' => $tenantId,
            'entry_date' => date('Y-m-d H:i:s'),
            'reference_type' => 'supplier_payment',
            'reference_id' => $supplierPaymentId,
            'description' => 'سداد دفعة للمورد عن الشراء ' . $purchase['purchase_number'],
            'created_by' => $paidBy,
        ], [
            ['account_code' => '2100', 'debit' => $amount, 'credit' => 0, 'description' => 'تسديد ذمة المورد'],
            ['account_code' => $paymentMethod === 'cash' ? '1000' : '1010', 'debit' => 0, 'credit' => $amount, 'description' => 'سداد المبلغ'],
        ]);
        if (!$journalEntryId) {
            throw new RuntimeException('فشل إنشاء القيد المحاسبي لسداد المورد');
        }

        $pdo->commit();

        audit_event($pdo, 'supplier_payment_add', 'سداد مورد: ' . $paymentNumber, [
            'module' => 'purchases',
            'entity_type' => 'supplier_payment',
            'entity_id' => $supplierPaymentId,
            'reason' => 'تسجيل دفعة مورد',
            'before_data' => [
                'purchase_id' => $purchaseId,
                'purchase_number' => $purchase['purchase_number'],
                'supplier_id' => $purchase['supplier_id'],
                'remaining_amount' => $purchase['remaining_amount'],
            ],
            'after_data' => [
                'supplier_payment_id' => $supplierPaymentId,
                'purchase_id' => $purchaseId,
                'purchase_number' => $purchase['purchase_number'],
                'payment_number' => $paymentNumber,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'paid_by' => $paidBy,
            ],
        ]);

        return [
            'purchase_number' => $purchase['purchase_number'],
            'payment_number' => $paymentNumber,
            'voucher_number' => $voucherNumber,
            'remaining_amount' => $updatedPurchase['remaining_amount'],
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function get_expense_account_code(?string $categoryName): string
{
    $categoryName = trim((string) $categoryName);

    if ($categoryName === '') {
        return '5200';
    }

    $salaryKeywords = ['راتب', 'رواتب', 'عمولة', 'عمولات'];
    $materialKeywords = ['مواد', 'تشغيل', 'مستهلك', 'مستهلكة', 'مخزون'];

    foreach ($salaryKeywords as $keyword) {
        if (mb_strpos($categoryName, $keyword) !== false) {
            return '5100';
        }
    }

    foreach ($materialKeywords as $keyword) {
        if (mb_strpos($categoryName, $keyword) !== false) {
            return '5000';
        }
    }

    return '5200';
}

function record_expense_transaction(PDO $pdo, array $payload): array
{
    if (!table_exists($pdo, 'expenses')) {
        throw new RuntimeException('جدول المصروفات غير موجود.');
    }

    $categoryId = (int) ($payload['category_id'] ?? 0);
    $amount = round((float) ($payload['amount'] ?? 0), 2);
    $expenseDate = $payload['expense_date'] ?? date('Y-m-d');
    $description = trim((string) ($payload['description'] ?? ''));
    $referenceNumber = trim((string) ($payload['reference_number'] ?? ''));
    $paymentMethod = $payload['payment_method'] ?? 'cash';
    $paidBy = (int) ($payload['paid_by'] ?? 0);
    $createdBy = (int) ($payload['created_by'] ?? 0);
    $tenantId = tenant_runtime_id($payload['tenant_id'] ?? null);

    if ($categoryId <= 0) {
        throw new InvalidArgumentException('يجب اختيار تصنيف المصروف.');
    }

    if ($amount <= 0) {
        throw new InvalidArgumentException('مبلغ المصروف يجب أن يكون أكبر من صفر.');
    }

    if (!in_array($paymentMethod, ['cash', 'network'], true)) {
        throw new InvalidArgumentException('طريقة دفع المصروف غير صالحة.');
    }

    $pdo->beginTransaction();

    try {
        if (table_has_tenant($pdo, 'expense_categories') && !entity_belongs_to_tenant($pdo, 'expense_categories', $categoryId, $tenantId)) {
            throw new RuntimeException('تصنيف المصروف المحدد لا يتبع المؤسسة الحالية.');
        }

        $categorySql = 'SELECT name FROM expense_categories WHERE id = ?';
        $categoryParams = [$categoryId];
        if (table_has_tenant($pdo, 'expense_categories')) {
            $categorySql .= ' AND tenant_id = ?';
            $categoryParams[] = $tenantId;
        }
        $categorySql .= ' LIMIT 1';
        $categoryStmt = $pdo->prepare($categorySql);
        $categoryStmt->execute($categoryParams);
        $categoryName = $categoryStmt->fetchColumn();

        if (!$categoryName) {
        throw new RuntimeException('تصنيف المصروف غير موجود.');
        }

        if (table_has_tenant($pdo, 'expenses')) {
            $insertStmt = $pdo->prepare("
                INSERT INTO expenses (
                    tenant_id, category_id, amount, expense_date, description, reference_number, paid_by, payment_method, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insertStmt->execute([
                $tenantId,
                $categoryId,
                $amount,
                $expenseDate,
                $description ?: null,
                $referenceNumber ?: null,
                $paidBy,
                $paymentMethod,
                $createdBy,
            ]);
        } else {
            $insertStmt = $pdo->prepare("
                INSERT INTO expenses (
                    category_id, amount, expense_date, description, reference_number, paid_by, payment_method, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insertStmt->execute([
                $categoryId,
                $amount,
                $expenseDate,
                $description ?: null,
                $referenceNumber ?: null,
                $paidBy,
                $paymentMethod,
                $createdBy,
            ]);
        }

        $expenseId = (int) $pdo->lastInsertId();
        $expenseAccount = get_expense_account_code((string) $categoryName);

        $journalEntryId = create_journal_entry($pdo, [
            'entry_date' => $expenseDate . ' 12:00:00',
            'reference_type' => 'expense',
            'reference_id' => $expenseId,
            'description' => 'إثبات مصروف - ' . $categoryName,
            'created_by' => $createdBy,
        ], [
            ['account_code' => $expenseAccount, 'debit' => $amount, 'credit' => 0, 'description' => 'تحميل المصروف'],
            ['account_code' => $paymentMethod === 'cash' ? '1000' : '1010', 'debit' => 0, 'credit' => $amount, 'description' => 'سداد المصروف'],
        ]);
        if (!$journalEntryId) {
            throw new RuntimeException('فشل إنشاء القيد المحاسبي للمصروف');
        }

        $pdo->commit();

        audit_event($pdo, 'expense_add', 'إضافة مصروف: ' . $categoryName, [
            'module' => 'expenses',
            'entity_type' => 'expense',
            'entity_id' => $expenseId,
            'reason' => 'إضافة مصروف',
            'before_data' => [
                'category_id' => $categoryId,
                'category_name' => $categoryName,
                'amount' => $amount,
                'expense_date' => $expenseDate,
                'payment_method' => $paymentMethod,
            ],
            'after_data' => [
                'expense_id' => $expenseId,
                'category_id' => $categoryId,
                'category_name' => $categoryName,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'paid_by' => $paidBy,
            ],
        ]);

        return [
            'expense_id' => $expenseId,
            'category_name' => $categoryName,
            'amount' => $amount,
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function record_customer_batch_payment(PDO $pdo, array $payload): array
{
    if (!table_exists($pdo, 'customer_payments')) {
        throw new RuntimeException('جدول سداد العملاء غير موجود.');
    }

    if (!table_exists($pdo, 'general_receipt_vouchers')) {
        throw new RuntimeException('جدول سندات القبض العامة غير موجود. نفذ تحديث قاعدة البيانات أولاً.');
    }

    $customerId = (int) ($payload['customer_id'] ?? 0);
    $paymentMethod = (string) ($payload['payment_method'] ?? 'cash');
    $paymentDate = trim((string) ($payload['payment_date'] ?? date('Y-m-d')));
    $notes = trim((string) ($payload['notes'] ?? ''));
    $receivedBy = (int) ($payload['received_by'] ?? 0);
    $allocations = $payload['allocations'] ?? [];
    $tenantId = tenant_runtime_id($payload['tenant_id'] ?? null);

    if ($customerId <= 0 || $receivedBy <= 0) {
        throw new InvalidArgumentException('بيانات السداد المجمّع غير مكتملة.');
    }

    if (!in_array($paymentMethod, ['cash', 'network'], true)) {
        throw new InvalidArgumentException('طريقة السداد غير صالحة.');
    }

    if (!is_array($allocations) || $allocations === []) {
        throw new InvalidArgumentException('يجب تحديد الفواتير المراد سدادها.');
    }

    $normalizedAllocations = [];
    foreach ($allocations as $invoiceId => $amount) {
        $invoiceId = (int) $invoiceId;
        $amount = round((float) $amount, 2);
        if ($invoiceId > 0 && $amount > 0) {
            $normalizedAllocations[$invoiceId] = $amount;
        }
    }

    if ($normalizedAllocations === []) {
        throw new InvalidArgumentException('يجب إدخال مبالغ صحيحة على الأقل لفاتورة واحدة.');
    }

    $totalAmount = round(array_sum($normalizedAllocations), 2);
    $customerSql = "SELECT id, name, phone FROM customers WHERE id = ?";
    $customerParams = [$customerId];
    if (table_has_tenant($pdo, 'customers')) {
        $customerSql .= " AND tenant_id = ?";
        $customerParams[] = $tenantId;
    }
    $customerSql .= " LIMIT 1";
    $customerStmt = $pdo->prepare($customerSql);
    $customerStmt->execute($customerParams);
    $customer = $customerStmt->fetch();

    if (!$customer) {
        throw new RuntimeException('العميل غير موجود.');
    }

    $receivableAccountId = get_account_id($pdo, '1100', $tenantId);
    if (!$receivableAccountId) {
        throw new RuntimeException('حساب ذمم العملاء غير موجود.');
    }

    $pdo->beginTransaction();

    try {
        $invoiceSql = "
            SELECT id, invoice_number, remaining_credit
            FROM invoices
            WHERE id = ? AND customer_id = ? AND COALESCE(is_void, 0) = 0";
        if (table_has_tenant($pdo, 'invoices')) {
            $invoiceSql .= " AND tenant_id = ?";
        }
        $invoiceSql .= " FOR UPDATE";
        $invoiceStmt = $pdo->prepare($invoiceSql);

        $hasPaymentDateColumn = column_exists($pdo, 'customer_payments', 'payment_date');
        $hasPaymentTenantColumn = column_exists($pdo, 'customer_payments', 'tenant_id');
        $hasVoucherLinkColumn = column_exists($pdo, 'customer_payments', 'general_receipt_voucher_id');
        $paymentInsertColumns = ['invoice_id', 'customer_id'];
        if ($hasVoucherLinkColumn) {
            $paymentInsertColumns[] = 'general_receipt_voucher_id';
        }
        $paymentInsertColumns = array_merge($paymentInsertColumns, ['amount', 'payment_method', 'notes', 'received_by']);
        if ($hasPaymentDateColumn) {
            $paymentInsertColumns[] = 'payment_date';
        }
        if ($hasPaymentTenantColumn) {
            array_unshift($paymentInsertColumns, 'tenant_id');
        }
        $paymentInsert = $pdo->prepare("
            INSERT INTO customer_payments (" . implode(', ', $paymentInsertColumns) . ")
            VALUES (" . implode(', ', array_fill(0, count($paymentInsertColumns), '?')) . ")
        ");

        $paidInvoices = [];
        foreach ($normalizedAllocations as $invoiceId => $amount) {
            $invoiceParams = [$invoiceId, $customerId];
            if (table_has_tenant($pdo, 'invoices')) {
                $invoiceParams[] = $tenantId;
            }
            $invoiceStmt->execute($invoiceParams);
            $invoice = $invoiceStmt->fetch();

            if (!$invoice) {
                throw new RuntimeException('إحدى الفواتير المحددة غير موجودة أو لا تخص هذا العميل.');
            }

            $remaining = round((float) $invoice['remaining_credit'], 2);
            if ($remaining <= 0) {
                throw new InvalidArgumentException('الفاتورة ' . $invoice['invoice_number'] . ' مسددة مسبقًا.');
            }

            if ($amount > $remaining) {
                throw new InvalidArgumentException('مبلغ السداد على الفاتورة ' . $invoice['invoice_number'] . ' أكبر من المتبقي.');
            }

            $paidInvoices[] = [
                'id' => (int) $invoice['id'],
                'invoice_number' => (string) $invoice['invoice_number'],
                'amount' => $amount,
            ];
        }

        $receiptNumber = generate_general_receipt_voucher_number($pdo);
        $entryDate = $paymentDate . ' ' . date('H:i:s');
        $cashAccountCode = $paymentMethod === 'cash' ? '1000' : '1010';
        $invoiceNumbers = implode('، ', array_column($paidInvoices, 'invoice_number'));
        $receiptNotes = $notes !== '' ? $notes : 'سداد مديونية عميل على عدة فواتير';

        $journalEntryId = create_journal_entry($pdo, [
            'tenant_id' => $tenantId,
            'entry_date' => $entryDate,
            'reference_type' => 'general_receipt_voucher',
            'reference_id' => null,
            'description' => 'سند قبض سداد عميل ' . $receiptNumber,
            'created_by' => $receivedBy,
        ], [
            ['account_code' => $cashAccountCode, 'debit' => $totalAmount, 'credit' => 0, 'description' => 'تحصيل نقدية / شبكة من العميل'],
            ['account_code' => '1100', 'debit' => 0, 'credit' => $totalAmount, 'description' => 'تخفيض ذمم العميل'],
        ]);

        $voucherColumns = [
            'receipt_number', 'receipt_date', 'amount', 'payment_method', 'account_id',
            'received_from_name', 'reference_number', 'notes', 'journal_entry_id', 'received_by'
        ];
        $voucherValues = [
            $receiptNumber,
            $entryDate,
            $totalAmount,
            $paymentMethod,
            $receivableAccountId,
            (string) $customer['name'],
            'CUSTOMER-' . $customerId,
            $receiptNotes . ' | الفواتير: ' . $invoiceNumbers,
            $journalEntryId,
            $receivedBy,
        ];
        if (column_exists($pdo, 'general_receipt_vouchers', 'tenant_id')) {
            array_unshift($voucherColumns, 'tenant_id');
            array_unshift($voucherValues, $tenantId);
        }
        $voucherInsert = $pdo->prepare("
            INSERT INTO general_receipt_vouchers (" . implode(', ', $voucherColumns) . ")
            VALUES (" . implode(', ', array_fill(0, count($voucherColumns), '?')) . ")
        ");
        $voucherInsert->execute($voucherValues);

        $voucherId = (int) $pdo->lastInsertId();

        if ($journalEntryId) {
            $updateJournalStmt = $pdo->prepare("UPDATE journal_entries SET reference_id = ? WHERE id = ?");
            $updateJournalStmt->execute([$voucherId, $journalEntryId]);
        }

        foreach ($paidInvoices as $invoice) {
            $paymentValues = [$invoice['id'], $customerId];
            if ($hasVoucherLinkColumn) {
                $paymentValues[] = $voucherId;
            }
            $paymentValues[] = $invoice['amount'];
            $paymentValues[] = $paymentMethod;
            $paymentValues[] = $receiptNotes . ' - الفاتورة ' . $invoice['invoice_number'];
            $paymentValues[] = $receivedBy;
            if ($hasPaymentDateColumn) {
                $paymentValues[] = $entryDate;
            }
            if ($hasPaymentTenantColumn) {
                array_unshift($paymentValues, $tenantId);
            }
            $paymentInsert->execute($paymentValues);

            $column = $paymentMethod === 'cash' ? 'cash_paid' : 'network_paid';
            $updateInvoiceSql = "UPDATE invoices SET {$column} = {$column} + ? WHERE id = ?";
            $updateInvoiceParams = [$invoice['amount'], $invoice['id']];
            if (table_has_tenant($pdo, 'invoices')) {
                $updateInvoiceSql .= " AND tenant_id = ?";
                $updateInvoiceParams[] = $tenantId;
            }
            $updateInvoice = $pdo->prepare($updateInvoiceSql);
            $updateInvoice->execute($updateInvoiceParams);

            recalculate_invoice_balance($pdo, $invoice['id'], $tenantId);
        }

        $pdo->commit();

        audit_event($pdo, 'customer_batch_payment_add', 'تسجيل سداد مجمع: ' . $receiptNumber, [
            'module' => 'payments',
            'entity_type' => 'general_receipt_voucher',
            'entity_id' => $voucherId,
            'reason' => 'تسجيل سداد مجمع للعميل',
            'before_data' => [
                'account_id' => $accountId,
                'account_name' => $account['account_name'],
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'received_from_name' => $receivedFromName,
            ],
            'after_data' => [
                'voucher_id' => $voucherId,
                'receipt_number' => $receiptNumber,
                'customer_id' => $customerId,
                'customer_name' => $customer['name'],
                'total_amount' => $totalAmount,
                'invoices_count' => count($paidInvoices),
                'invoice_numbers' => array_column($paidInvoices, 'invoice_number'),
            ],
        ]);

        return [
            'voucher_id' => $voucherId,
            'receipt_number' => $receiptNumber,
            'customer_name' => $customer['name'],
            'total_amount' => $totalAmount,
            'invoices_count' => count($paidInvoices),
            'invoice_numbers' => array_column($paidInvoices, 'invoice_number'),
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function record_general_receipt_voucher(PDO $pdo, array $payload): array
{
    if (!table_exists($pdo, 'general_receipt_vouchers')) {
        throw new RuntimeException('جدول سندات القبض العامة غير موجود. نفذ تحديث قاعدة البيانات أولاً.');
    }

    $accountId = (int) ($payload['account_id'] ?? 0);
    $amount = round((float) ($payload['amount'] ?? 0), 2);
    $receiptDate = trim((string) ($payload['receipt_date'] ?? date('Y-m-d')));
    $paymentMethod = (string) ($payload['payment_method'] ?? 'cash');
    $receivedFromName = trim((string) ($payload['received_from_name'] ?? ''));
    $referenceNumber = trim((string) ($payload['reference_number'] ?? ''));
    $notes = trim((string) ($payload['notes'] ?? ''));
    $receivedBy = (int) ($payload['received_by'] ?? 0);
    $tenantId = tenant_runtime_id($payload['tenant_id'] ?? null);

    if ($accountId <= 0 || $amount <= 0 || $receivedBy <= 0) {
        throw new InvalidArgumentException('بيانات سند القبض غير مكتملة.');
    }

    if (!in_array($paymentMethod, ['cash', 'network'], true)) {
        throw new InvalidArgumentException('طريقة القبض غير صالحة.');
    }

    if ($receivedFromName === '') {
        throw new InvalidArgumentException('يجب إدخال اسم الجهة أو الشخص المستلم منه.');
    }

    $account = get_account_by_id($pdo, $accountId);
    if (!$account) {
        throw new InvalidArgumentException('الحساب المحاسبي المحدد غير موجود.');
    }
    validate_general_voucher_account($account);

    $pdo->beginTransaction();

    try {
        $receiptNumber = generate_general_receipt_voucher_number($pdo);
        $entryDate = $receiptDate . ' ' . date('H:i:s');
        $cashAccountCode = $paymentMethod === 'cash' ? '1000' : '1010';

        $journalEntryId = create_journal_entry($pdo, [
            'entry_date' => $entryDate,
            'reference_type' => 'general_receipt_voucher',
            'reference_id' => null,
            'description' => 'سند قبض عام ' . $receiptNumber,
            'created_by' => $receivedBy,
        ], [
            ['account_code' => $cashAccountCode, 'debit' => $amount, 'credit' => 0, 'description' => 'استلام نقدية / شبكة'],
            ['account_code' => (string) $account['account_code'], 'debit' => 0, 'credit' => $amount, 'description' => 'الحساب المقابل - ' . $account['account_name']],
        ]);

        $receiptColumns = ['receipt_number', 'receipt_date', 'amount', 'payment_method', 'account_id', 'received_from_name', 'reference_number', 'notes', 'journal_entry_id', 'received_by'];
        $receiptValues = [$receiptNumber, $entryDate, $amount, $paymentMethod, $accountId, $receivedFromName, $referenceNumber !== '' ? $referenceNumber : null, $notes !== '' ? $notes : null, $journalEntryId, $receivedBy];
        if (column_exists($pdo, 'general_receipt_vouchers', 'tenant_id')) {
            array_unshift($receiptColumns, 'tenant_id');
            array_unshift($receiptValues, $tenantId);
        }
        $insertStmt = $pdo->prepare("INSERT INTO general_receipt_vouchers (" . implode(', ', $receiptColumns) . ") VALUES (" . implode(', ', array_fill(0, count($receiptColumns), '?')) . ")");
        $insertStmt->execute($receiptValues);

        $voucherId = (int) $pdo->lastInsertId();

        if ($journalEntryId) {
            $updateJournalStmt = $pdo->prepare("
                UPDATE journal_entries
                SET reference_id = ?
                WHERE id = ?
            ");
            $updateJournalStmt->execute([$voucherId, $journalEntryId]);
        }

        $pdo->commit();

        audit_event($pdo, 'general_receipt_voucher_add', 'إضافة سند قبض عام: ' . $receiptNumber, [
            'module' => 'payments',
            'entity_type' => 'general_receipt_voucher',
            'entity_id' => $voucherId,
            'reason' => 'إضافة سند قبض عام',
            'before_data' => [
                'account_id' => $accountId,
                'account_name' => $account['account_name'],
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'received_from_name' => $receivedFromName,
            ],
            'after_data' => [
                'voucher_id' => $voucherId,
                'receipt_number' => $receiptNumber,
                'account_id' => $accountId,
                'account_name' => $account['account_name'],
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'received_from_name' => $receivedFromName,
            ],
        ]);

        return [
            'voucher_id' => $voucherId,
            'receipt_number' => $receiptNumber,
            'account_name' => $account['account_name'],
            'account_code' => $account['account_code'],
            'amount' => $amount,
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function reverse_general_receipt_voucher(PDO $pdo, int $voucherId, string $reason, int $voidedBy): array
{
    if (!table_exists($pdo, 'general_receipt_vouchers')) {
        throw new RuntimeException('جدول سندات القبض العامة غير موجود.');
    }

    $pdo->beginTransaction();

    try {
        $tenantId = tenant_runtime_id();
        $voucherSql = "
            SELECT grv.*, a.account_code, a.account_name
            FROM general_receipt_vouchers grv
            INNER JOIN accounts a ON a.id = grv.account_id
            WHERE grv.id = ?";
        $voucherParams = [$voucherId];
        if (table_has_tenant($pdo, 'general_receipt_vouchers')) {
            $voucherSql .= " AND grv.tenant_id = ?";
            $voucherParams[] = $tenantId;
        }
        if (table_has_tenant($pdo, 'accounts')) {
            $voucherSql .= " AND a.tenant_id = ?";
            $voucherParams[] = $tenantId;
        }
        $voucherSql .= " FOR UPDATE";
        $stmt = $pdo->prepare($voucherSql);
        $stmt->execute($voucherParams);
        $voucher = $stmt->fetch();

        if (!$voucher) {
            throw new RuntimeException('سند القبض غير موجود.');
        }

        if ((int) ($voucher['is_void'] ?? 0) === 1) {
            throw new RuntimeException('تم عكس سند القبض مسبقًا.');
        }

        $cashAccountCode = $voucher['payment_method'] === 'cash' ? '1000' : '1010';

        if (column_exists($pdo, 'customer_payments', 'general_receipt_voucher_id')) {
            $linkedPaymentsSql = "
                SELECT *
                FROM customer_payments
                WHERE general_receipt_voucher_id = ? AND COALESCE(is_void, 0) = 0";
            $linkedPaymentsParams = [$voucherId];
            if (table_has_tenant($pdo, 'customer_payments')) {
                $linkedPaymentsSql .= " AND tenant_id = ?";
                $linkedPaymentsParams[] = $tenantId;
            }
            $linkedPaymentsSql .= " FOR UPDATE";
            $linkedPaymentsStmt = $pdo->prepare($linkedPaymentsSql);
            $linkedPaymentsStmt->execute($linkedPaymentsParams);
            $linkedPayments = $linkedPaymentsStmt->fetchAll();

            foreach ($linkedPayments as $payment) {
                $column = $payment['payment_method'] === 'cash' ? 'cash_paid' : 'network_paid';
                $updateInvoiceSql = "UPDATE invoices SET {$column} = GREATEST({$column} - ?, 0) WHERE id = ?";
                $updateInvoiceParams = [(float) $payment['amount'], (int) $payment['invoice_id']];
                if (table_has_tenant($pdo, 'invoices')) {
                    $updateInvoiceSql .= " AND tenant_id = ?";
                    $updateInvoiceParams[] = $tenantId;
                }
                $updateInvoice = $pdo->prepare($updateInvoiceSql);
                $updateInvoice->execute($updateInvoiceParams);

                $voidPaymentSql = "
                    UPDATE customer_payments
                    SET is_void = 1, void_reason = ?, voided_at = NOW(), voided_by = ?
                    WHERE id = ?
                ";
                $voidPaymentParams = [$reason, $voidedBy, (int) $payment['id']];
                if (table_has_tenant($pdo, 'customer_payments')) {
                    $voidPaymentSql .= " AND tenant_id = ?";
                    $voidPaymentParams[] = $tenantId;
                }
                $voidPayment = $pdo->prepare($voidPaymentSql);
                $voidPayment->execute($voidPaymentParams);

                recalculate_invoice_balance($pdo, (int) $payment['invoice_id'], $tenantId);
            }
        }

        create_journal_entry($pdo, [
            'tenant_id' => $tenantId,
            'entry_date' => date('Y-m-d H:i:s'),
            'reference_type' => 'general_receipt_voucher_reverse',
            'reference_id' => $voucherId,
            'description' => 'عكس سند قبض عام ' . $voucher['receipt_number'],
            'created_by' => $voidedBy,
            'reversal_of_entry_id' => $voucher['journal_entry_id'] ?: null,
        ], [
            ['account_code' => (string) $voucher['account_code'], 'debit' => (float) $voucher['amount'], 'credit' => 0, 'description' => 'عكس الحساب المقابل - ' . $voucher['account_name']],
            ['account_code' => $cashAccountCode, 'debit' => 0, 'credit' => (float) $voucher['amount'], 'description' => 'عكس القبض النقدي / الشبكي'],
        ]);

        $updateSql = "
            UPDATE general_receipt_vouchers
            SET is_void = 1, void_reason = ?, voided_at = NOW(), voided_by = ?
            WHERE id = ?";
        $updateParams = [$reason, $voidedBy, $voucherId];
        if (table_has_tenant($pdo, 'general_receipt_vouchers')) {
            $updateSql .= " AND tenant_id = ?";
            $updateParams[] = $tenantId;
        }
        $updateStmt = $pdo->prepare($updateSql);
        $updateStmt->execute($updateParams);

        $pdo->commit();

        audit_event($pdo, 'general_receipt_voucher_reverse', 'عكس سند قبض عام: ' . $voucher['receipt_number'], [
            'module' => 'payments',
            'entity_type' => 'general_receipt_voucher',
            'entity_id' => $voucherId,
            'reason' => $reason,
            'before_data' => [
                'voucher_number' => $voucher['receipt_number'],
                'amount' => (float) $voucher['amount'],
                'account_id' => (int) $voucher['account_id'],
            ],
            'after_data' => [
                'voucher_number' => $voucher['receipt_number'],
                'is_void' => 1,
            ],
        ]);

        return [
            'voucher_id' => $voucherId,
            'receipt_number' => $voucher['receipt_number'],
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function record_general_payment_voucher(PDO $pdo, array $payload): array
{
    if (!table_exists($pdo, 'general_payment_vouchers')) {
        throw new RuntimeException('جدول سندات الصرف العامة غير موجود. نفذ تحديث قاعدة البيانات أولاً.');
    }

    $accountId = (int) ($payload['account_id'] ?? 0);
    $amount = round((float) ($payload['amount'] ?? 0), 2);
    $paymentDate = trim((string) ($payload['payment_date'] ?? date('Y-m-d')));
    $paymentMethod = (string) ($payload['payment_method'] ?? 'cash');
    $paidToName = trim((string) ($payload['paid_to_name'] ?? ''));
    $referenceNumber = trim((string) ($payload['reference_number'] ?? ''));
    $notes = trim((string) ($payload['notes'] ?? ''));
    $paidBy = (int) ($payload['paid_by'] ?? 0);
    $tenantId = tenant_runtime_id($payload['tenant_id'] ?? null);

    if ($accountId <= 0 || $amount <= 0 || $paidBy <= 0) {
        throw new InvalidArgumentException('بيانات سند الصرف غير مكتملة.');
    }

    if (!in_array($paymentMethod, ['cash', 'network'], true)) {
        throw new InvalidArgumentException('طريقة الصرف غير صالحة.');
    }

    if ($paidToName === '') {
        throw new InvalidArgumentException('يجب إدخال اسم الجهة أو الشخص المصروف له.');
    }

    $account = get_account_by_id($pdo, $accountId);
    if (!$account) {
        throw new InvalidArgumentException('الحساب المحاسبي المحدد غير موجود.');
    }
    validate_general_voucher_account($account);

    $pdo->beginTransaction();

    try {
        $voucherNumber = generate_general_payment_voucher_number($pdo);
        $entryDate = $paymentDate . ' ' . date('H:i:s');
        $cashAccountCode = $paymentMethod === 'cash' ? '1000' : '1010';

        $journalEntryId = create_journal_entry($pdo, [
            'entry_date' => $entryDate,
            'reference_type' => 'general_payment_voucher',
            'reference_id' => null,
            'description' => 'سند صرف عام ' . $voucherNumber,
            'created_by' => $paidBy,
        ], [
            ['account_code' => (string) $account['account_code'], 'debit' => $amount, 'credit' => 0, 'description' => 'الحساب المقابل - ' . $account['account_name']],
            ['account_code' => $cashAccountCode, 'debit' => 0, 'credit' => $amount, 'description' => 'صرف نقدي / عبر الشبكة'],
        ]);

        $paymentColumns = ['voucher_number', 'payment_date', 'amount', 'payment_method', 'account_id', 'paid_to_name', 'reference_number', 'notes', 'journal_entry_id', 'paid_by'];
        $paymentValues = [$voucherNumber, $entryDate, $amount, $paymentMethod, $accountId, $paidToName, $referenceNumber !== '' ? $referenceNumber : null, $notes !== '' ? $notes : null, $journalEntryId, $paidBy];
        if (column_exists($pdo, 'general_payment_vouchers', 'tenant_id')) {
            array_unshift($paymentColumns, 'tenant_id');
            array_unshift($paymentValues, $tenantId);
        }
        $insertStmt = $pdo->prepare("INSERT INTO general_payment_vouchers (" . implode(', ', $paymentColumns) . ") VALUES (" . implode(', ', array_fill(0, count($paymentColumns), '?')) . ")");
        $insertStmt->execute($paymentValues);

        $voucherId = (int) $pdo->lastInsertId();

        if ($journalEntryId) {
            $updateJournalStmt = $pdo->prepare("
                UPDATE journal_entries
                SET reference_id = ?
                WHERE id = ?
            ");
            $updateJournalStmt->execute([$voucherId, $journalEntryId]);
        }

        $pdo->commit();

        audit_event($pdo, 'general_payment_voucher_add', 'إضافة سند صرف عام: ' . $voucherNumber, [
            'module' => 'payments',
            'entity_type' => 'general_payment_voucher',
            'entity_id' => $voucherId,
            'reason' => 'إضافة سند صرف عام',
            'before_data' => [
                'account_id' => $accountId,
                'account_name' => $account['account_name'],
                'payee_name' => $paidToName,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
            ],
            'after_data' => [
                'voucher_id' => $voucherId,
                'voucher_number' => $voucherNumber,
                'account_id' => $accountId,
                'account_name' => $account['account_name'],
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'paid_to_name' => $paidToName,
            ],
        ]);

        return [
            'voucher_id' => $voucherId,
            'voucher_number' => $voucherNumber,
            'account_name' => $account['account_name'],
            'account_code' => $account['account_code'],
            'amount' => $amount,
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function reverse_general_payment_voucher(PDO $pdo, int $voucherId, string $reason, int $voidedBy): array
{
    if (!table_exists($pdo, 'general_payment_vouchers')) {
        throw new RuntimeException('جدول سندات الصرف العامة غير موجود.');
    }

    $pdo->beginTransaction();

    try {
        $tenantId = tenant_runtime_id();
        $voucherSql = "
            SELECT gpv.*, a.account_code, a.account_name
            FROM general_payment_vouchers gpv
            INNER JOIN accounts a ON a.id = gpv.account_id
            WHERE gpv.id = ?";
        $voucherParams = [$voucherId];
        if (table_has_tenant($pdo, 'general_payment_vouchers')) {
            $voucherSql .= " AND gpv.tenant_id = ?";
            $voucherParams[] = $tenantId;
        }
        if (table_has_tenant($pdo, 'accounts')) {
            $voucherSql .= " AND a.tenant_id = ?";
            $voucherParams[] = $tenantId;
        }
        $voucherSql .= " FOR UPDATE";
        $stmt = $pdo->prepare($voucherSql);
        $stmt->execute($voucherParams);
        $voucher = $stmt->fetch();

        if (!$voucher) {
            throw new RuntimeException('سند الصرف غير موجود.');
        }

        if ((int) ($voucher['is_void'] ?? 0) === 1) {
            throw new RuntimeException('تم عكس سند الصرف مسبقًا.');
        }

        $cashAccountCode = $voucher['payment_method'] === 'cash' ? '1000' : '1010';
        create_journal_entry($pdo, [
            'entry_date' => date('Y-m-d H:i:s'),
            'reference_type' => 'general_payment_voucher_reverse',
            'reference_id' => $voucherId,
            'description' => 'عكس سند صرف عام ' . $voucher['voucher_number'],
            'created_by' => $voidedBy,
            'reversal_of_entry_id' => $voucher['journal_entry_id'] ?: null,
        ], [
            ['account_code' => $cashAccountCode, 'debit' => (float) $voucher['amount'], 'credit' => 0, 'description' => 'استرجاع المبلغ إلى الصندوق / الشبكة'],
            ['account_code' => (string) $voucher['account_code'], 'debit' => 0, 'credit' => (float) $voucher['amount'], 'description' => 'عكس الحساب المقابل - ' . $voucher['account_name']],
        ]);

        $updateSql = "
            UPDATE general_payment_vouchers
            SET is_void = 1, void_reason = ?, voided_at = NOW(), voided_by = ?
            WHERE id = ?";
        $updateParams = [$reason, $voidedBy, $voucherId];
        if (table_has_tenant($pdo, 'general_payment_vouchers')) {
            $updateSql .= " AND tenant_id = ?";
            $updateParams[] = $tenantId;
        }
        $updateStmt = $pdo->prepare($updateSql);
        $updateStmt->execute($updateParams);

        $pdo->commit();

        audit_event($pdo, 'general_payment_voucher_reverse', 'عكس سند صرف عام: ' . $voucher['voucher_number'], [
            'module' => 'payments',
            'entity_type' => 'general_payment_voucher',
            'entity_id' => $voucherId,
            'reason' => $reason,
            'before_data' => [
                'voucher_number' => $voucher['voucher_number'],
                'amount' => (float) $voucher['amount'],
                'account_id' => (int) $voucher['account_id'],
            ],
            'after_data' => [
                'voucher_number' => $voucher['voucher_number'],
                'is_void' => 1,
            ],
        ]);

        return [
            'voucher_id' => $voucherId,
            'voucher_number' => $voucher['voucher_number'],
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function get_account_by_id(PDO $pdo, int $accountId): ?array
{
    if ($accountId <= 0 || !table_exists($pdo, 'accounts')) {
        return null;
    }

    ensure_default_accounts($pdo);

    $tenantId = tenant_runtime_id();
    $accountSql = "
        SELECT id, account_code, account_name, account_type, is_active
        FROM accounts
        WHERE id = ?";
    $accountParams = [$accountId];
    if (table_has_tenant($pdo, 'accounts')) {
        $accountSql .= " AND tenant_id = ?";
        $accountParams[] = $tenantId;
    }
    $accountSql .= " LIMIT 1";
    $stmt = $pdo->prepare($accountSql);
    $stmt->execute($accountParams);

    $account = $stmt->fetch();
    return $account ?: null;
}

function validate_general_voucher_account(array $account): void
{
    if ((int) ($account['is_active'] ?? 0) !== 1) {
        throw new InvalidArgumentException('الحساب المحاسبي المحدد غير نشط.');
    }

    if (in_array((string) ($account['account_code'] ?? ''), ['1000', '1010'], true)) {
        throw new InvalidArgumentException('لا يمكن اختيار حساب الصندوق أو البنك كحساب مقابل في السند العام.');
    }
}

function record_cash_to_network_transfer(PDO $pdo, array $payload): array
{
    if (!table_exists($pdo, 'cash_network_transfers')) {
        throw new RuntimeException('جدول توريد الكاش للشبكة غير موجود. نفذ تحديث قاعدة البيانات أولاً.');
    }

    $transferDate = $payload['transfer_date'] ?? date('Y-m-d');
    $amount = round((float) ($payload['amount'] ?? 0), 2);
    $receivedByName = trim((string) ($payload['received_by_name'] ?? ''));
    $notes = trim((string) ($payload['notes'] ?? ''));
    $createdBy = (int) ($payload['created_by'] ?? 0);
    $tenantId = tenant_runtime_id($payload['tenant_id'] ?? null);

    if ($amount <= 0) {
        throw new InvalidArgumentException('مبلغ التوريد يجب أن يكون أكبر من صفر.');
    }

    if ($receivedByName === '') {
        throw new InvalidArgumentException('يجب إدخال اسم الشخص المستلم.');
    }

    $pdo->beginTransaction();

    try {
        $transferNumber = generate_cash_transfer_number($pdo);

        $transferColumns = ['transfer_number', 'transfer_date', 'amount', 'received_by_name', 'notes', 'created_by'];
        $transferValues = [$transferNumber, $transferDate, $amount, $receivedByName, $notes ?: null, $createdBy];
        if (column_exists($pdo, 'cash_network_transfers', 'tenant_id')) {
            array_unshift($transferColumns, 'tenant_id');
            array_unshift($transferValues, $tenantId);
        }
        $insertStmt = $pdo->prepare("INSERT INTO cash_network_transfers (" . implode(', ', $transferColumns) . ") VALUES (" . implode(', ', array_fill(0, count($transferColumns), '?')) . ")");
        $insertStmt->execute($transferValues);

        $transferId = (int) $pdo->lastInsertId();

        $journalEntryId = create_journal_entry($pdo, [
            'entry_date' => $transferDate . ' 12:00:00',
            'reference_type' => 'cash_network_transfer',
            'reference_id' => $transferId,
            'description' => 'توريد كاش إلى حساب الشبكة - ' . $transferNumber,
            'created_by' => $createdBy,
        ], [
            ['account_code' => '1010', 'debit' => $amount, 'credit' => 0, 'description' => 'إضافة الرصيد إلى حساب الشبكة'],
            ['account_code' => '1000', 'debit' => 0, 'credit' => $amount, 'description' => 'تخفيض رصيد الصندوق النقدي'],
        ]);
        if (!$journalEntryId) {
            throw new RuntimeException('فشل إنشاء القيد المحاسبي لتحويل الكاش');
        }

        $pdo->commit();

        audit_event($pdo, 'cash_network_transfer_add', 'إضافة حركة توريد كاش للشبكة: ' . $transferNumber, [
            'module' => 'expenses',
            'entity_type' => 'cash_network_transfer',
            'entity_id' => $transferId,
            'reason' => 'إضافة تحويل كاش للشبكة',
            'after_data' => [
                'transfer_id' => $transferId,
                'transfer_number' => $transferNumber,
                'transfer_date' => $transferDate,
                'amount' => $amount,
                'received_by_name' => $receivedByName,
                'created_by' => $createdBy,
            ],
        ]);

        return [
            'transfer_id' => $transferId,
            'transfer_number' => $transferNumber,
            'amount' => $amount,
            'received_by_name' => $receivedByName,
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function reverse_cash_to_network_transfer(PDO $pdo, int $transferId, string $reason, int $voidedBy): array
{
    if (!table_exists($pdo, 'cash_network_transfers')) {
        throw new RuntimeException('جدول توريد الكاش للشبكة غير موجود.');
    }

    if (!column_exists($pdo, 'cash_network_transfers', 'is_void')) {
        throw new RuntimeException('ميزة عكس التوريد تحتاج تنفيذ آخر تحديث لقاعدة البيانات.');
    }

    $pdo->beginTransaction();

    try {
        $tenantId = tenant_runtime_id();
        $transferSql = "
            SELECT t.*, creator.full_name AS created_by_name
            FROM cash_network_transfers t
            LEFT JOIN users creator ON creator.id = t.created_by";
        if (table_has_tenant($pdo, 'users')) {
            $transferSql .= " AND creator.tenant_id = " . (int) $tenantId;
        }
        $transferSql .= "
            WHERE t.id = ?";
        $transferParams = [$transferId];
        if (table_has_tenant($pdo, 'cash_network_transfers')) {
            $transferSql .= " AND t.tenant_id = ?";
            $transferParams[] = $tenantId;
        }
        $transferSql .= " FOR UPDATE OF t";
        $stmt = $pdo->prepare($transferSql);
        $stmt->execute($transferParams);
        $transfer = $stmt->fetch();

        if (!$transfer) {
            throw new RuntimeException('حركة التوريد غير موجودة.');
        }

        if ((int) ($transfer['is_void'] ?? 0) === 1) {
            throw new RuntimeException('تم عكس حركة التوريد مسبقًا.');
        }

        $journalStmt = $pdo->prepare("
            SELECT id
            FROM journal_entries
            WHERE reference_type = 'cash_network_transfer' AND reference_id = ?
            ORDER BY id ASC
            LIMIT 1
        ");
        $journalStmt->execute([$transferId]);
        $originalJournalId = $journalStmt->fetchColumn();

        create_journal_entry($pdo, [
            'entry_date' => date('Y-m-d H:i:s'),
            'reference_type' => 'cash_network_transfer_reverse',
            'reference_id' => $transferId,
            'description' => 'عكس حركة توريد الكاش للشبكة - ' . $transfer['transfer_number'],
            'created_by' => $voidedBy,
            'reversal_of_entry_id' => $originalJournalId ? (int) $originalJournalId : null,
        ], [
            ['account_code' => '1000', 'debit' => (float) $transfer['amount'], 'credit' => 0, 'description' => 'إعادة المبلغ إلى الصندوق'],
            ['account_code' => '1010', 'debit' => 0, 'credit' => (float) $transfer['amount'], 'description' => 'تخفيض رصيد حساب الشبكة'],
        ]);

        $updateSql = "
            UPDATE cash_network_transfers
            SET is_void = 1, void_reason = ?, voided_at = NOW(), voided_by = ?
            WHERE id = ?";
        $updateParams = [$reason, $voidedBy, $transferId];
        if (table_has_tenant($pdo, 'cash_network_transfers')) {
            $updateSql .= " AND tenant_id = ?";
            $updateParams[] = $tenantId;
        }
        $updateStmt = $pdo->prepare($updateSql);
        $updateStmt->execute($updateParams);

        $pdo->commit();

        audit_event($pdo, 'cash_network_transfer_reverse', 'عكس حركة توريد: ' . $transfer['transfer_number'], [
            'module' => 'expenses',
            'entity_type' => 'cash_network_transfer',
            'entity_id' => $transferId,
            'reason' => $reason,
            'before_data' => [
                'transfer_id' => $transferId,
                'transfer_number' => $transfer['transfer_number'],
                'amount' => (float) $transfer['amount'],
                'received_by_name' => $transfer['received_by_name'] ?? null,
            ],
            'after_data' => [
                'transfer_id' => $transferId,
                'is_void' => 1,
            ],
        ]);

        return [
            'transfer_id' => $transferId,
            'transfer_number' => $transfer['transfer_number'],
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function get_salary_expense_category_id(PDO $pdo, ?int $tenantId = null): int
{
    $tenantId = tenant_runtime_id($tenantId);

    $sql = "SELECT id FROM expense_categories WHERE name = ?";
    $params = ['الرواتب'];
    if (table_has_tenant($pdo, 'expense_categories')) {
        $sql .= " AND tenant_id = ?";
        $params[] = $tenantId;
    }
    $sql .= " LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $existing = $stmt->fetchColumn();
    if ($existing) {
        return (int) $existing;
    }

    $columns = ['name', 'name_en', 'description'];
    $values = ['الرواتب', 'Salaries', 'رواتب وعمولات الموظفين'];
    if (column_exists($pdo, 'expense_categories', 'tenant_id')) {
        array_unshift($columns, 'tenant_id');
        array_unshift($values, $tenantId);
    }

    $insert = $pdo->prepare("INSERT INTO expense_categories (" . implode(', ', $columns) . ") VALUES (" . implode(', ', array_fill(0, count($columns), '?')) . ")");
    $insert->execute($values);

    return (int) $pdo->lastInsertId();
}

function calculate_employee_payroll(PDO $pdo, int $employeeId, string $month, ?int $tenantId = null): array
{
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        throw new InvalidArgumentException('صيغة الشهر غير صحيحة.');
    }

    $tenantId = tenant_runtime_id($tenantId);
    $periodStart = $month . '-01';
    $periodEnd = date('Y-m-t', strtotime($periodStart));

    $employeeSql = "SELECT * FROM employees WHERE id = ?";
    $employeeParams = [$employeeId];
    if (table_has_tenant($pdo, 'employees')) {
        $employeeSql .= " AND tenant_id = ?";
        $employeeParams[] = $tenantId;
    }
    $employeeSql .= " LIMIT 1";
    $employeeStmt = $pdo->prepare($employeeSql);
    $employeeStmt->execute($employeeParams);
    $employee = $employeeStmt->fetch();
    if (!$employee) {
        throw new RuntimeException('الموظف غير موجود.');
    }

    $baseSalary = in_array($employee['salary_type'], ['fixed', 'mixed'], true) ? (float) $employee['base_salary'] : 0.0;

    $commission = 0.0;
    if (table_exists($pdo, 'employee_commissions')) {
        $commSql = "SELECT COALESCE(SUM(amount),0) FROM employee_commissions WHERE employee_id = ? AND commission_date BETWEEN ? AND ? AND COALESCE(is_void,0)=0 AND status = 'pending'";
        $commParams = [$employeeId, $periodStart, $periodEnd];
        if (table_has_tenant($pdo, 'employee_commissions')) {
            $commSql .= " AND tenant_id = ?";
            $commParams[] = $tenantId;
        }
        $commStmt = $pdo->prepare($commSql);
        $commStmt->execute($commParams);
        $commission = (float) $commStmt->fetchColumn();
    }

    $openAdvances = 0.0;
    if (table_exists($pdo, 'employee_advances')) {
        $advSql = "SELECT COALESCE(SUM(amount - settled_amount),0) FROM employee_advances WHERE employee_id = ? AND COALESCE(is_void,0)=0";
        $advParams = [$employeeId];
        if (table_has_tenant($pdo, 'employee_advances')) {
            $advSql .= " AND tenant_id = ?";
            $advParams[] = $tenantId;
        }
        $advStmt = $pdo->prepare($advSql);
        $advStmt->execute($advParams);
        $openAdvances = (float) $advStmt->fetchColumn();
    }

    $openPenalties = 0.0;
    if (table_exists($pdo, 'employee_penalties')) {
        $penSql = "SELECT COALESCE(SUM(amount - settled_amount),0) FROM employee_penalties WHERE employee_id = ? AND COALESCE(is_void,0)=0";
        $penParams = [$employeeId];
        if (table_has_tenant($pdo, 'employee_penalties')) {
            $penSql .= " AND tenant_id = ?";
            $penParams[] = $tenantId;
        }
        $penStmt = $pdo->prepare($penSql);
        $penStmt->execute($penParams);
        $openPenalties = (float) $penStmt->fetchColumn();
    }

    $gross = round($baseSalary + $commission, 2);
    $advanceDeduction = min($gross, round($openAdvances, 2));
    $remainingAfterAdvances = max(0, $gross - $advanceDeduction);
    $penaltyDeduction = min($remainingAfterAdvances, round($openPenalties, 2));
    $deduction = round($advanceDeduction + $penaltyDeduction, 2);
    $net = round($gross - $deduction, 2);
    $calculationNotes = [];

    if (in_array($employee['salary_type'], ['fixed', 'mixed'], true) && $baseSalary <= 0) {
        $calculationNotes[] = 'الراتب الأساسي غير محدد لهذا الموظف.';
    }
    if (in_array($employee['salary_type'], ['commission', 'mixed'], true) && $commission <= 0) {
        $calculationNotes[] = 'لا توجد عمولات معلقة ضمن شهر الاستحقاق المحدد.';
    }
    if ($gross <= 0) {
        $calculationNotes[] = 'إجمالي الاستحقاق لهذا الشهر يساوي صفر.';
    }

    return [
        'employee' => $employee,
        'month' => $month,
        'period_start' => $periodStart,
        'period_end' => $periodEnd,
        'base_salary' => round($baseSalary, 2),
        'commission' => round($commission, 2),
        'open_advances' => round($openAdvances, 2),
        'open_penalties' => round($openPenalties, 2),
        'advances_deducted' => round($advanceDeduction, 2),
        'penalties_deducted' => round($penaltyDeduction, 2),
        'total_deductions' => round($deduction, 2),
        'gross_amount' => $gross,
        'net_amount' => $net,
        'calculation_notes' => $calculationNotes,
    ];
}

function record_employee_penalty(PDO $pdo, array $payload): array
{
    if (!table_exists($pdo, 'employee_penalties')) {
        throw new RuntimeException('جدول غرامات الموظفين غير موجود.');
    }

    $employeeId = (int) ($payload['employee_id'] ?? 0);
    $penaltyDate = $payload['penalty_date'] ?? date('Y-m-d');
    $penaltyType = trim((string) ($payload['penalty_type'] ?? 'other'));
    $amount = round((float) ($payload['amount'] ?? 0), 2);
    $reason = trim((string) ($payload['reason'] ?? ''));
    $notes = trim((string) ($payload['notes'] ?? ''));
    $createdBy = (int) ($payload['created_by'] ?? 0);
    $tenantId = tenant_runtime_id($payload['tenant_id'] ?? null);

    if ($employeeId <= 0) {
        throw new InvalidArgumentException('يجب اختيار الموظف.');
    }
    if (!in_array($penaltyType, ['absence', 'late', 'other'], true)) {
        throw new InvalidArgumentException('نوع الغرامة غير صالح.');
    }
    if ($amount <= 0) {
        throw new InvalidArgumentException('مبلغ الغرامة يجب أن يكون أكبر من صفر.');
    }
    if ($reason === '') {
        throw new InvalidArgumentException('سبب الغرامة مطلوب.');
    }

    $employeeSql = "SELECT name FROM employees WHERE id = ?";
    $employeeParams = [$employeeId];
    if (table_has_tenant($pdo, 'employees')) {
        $employeeSql .= " AND tenant_id = ?";
        $employeeParams[] = $tenantId;
    }
    $employeeSql .= " LIMIT 1";
    $employeeStmt = $pdo->prepare($employeeSql);
    $employeeStmt->execute($employeeParams);
    $employeeName = $employeeStmt->fetchColumn();
    if (!$employeeName) {
        throw new RuntimeException('الموظف غير موجود.');
    }

    $penaltyNumber = generate_employee_penalty_number($pdo);
    $penaltyColumns = ['penalty_number', 'employee_id', 'penalty_date', 'penalty_type', 'amount', 'settled_amount', 'reason', 'notes', 'created_by'];
    $penaltyValues = [$penaltyNumber, $employeeId, $penaltyDate, $penaltyType, $amount, 0, $reason, $notes ?: null, $createdBy];
    if (column_exists($pdo, 'employee_penalties', 'tenant_id')) {
        array_unshift($penaltyColumns, 'tenant_id');
        array_unshift($penaltyValues, $tenantId);
    }
    $insert = $pdo->prepare("INSERT INTO employee_penalties (" . implode(', ', $penaltyColumns) . ") VALUES (" . implode(', ', array_fill(0, count($penaltyColumns), '?')) . ")");
    $insert->execute($penaltyValues);

    $penaltyId = (int) $pdo->lastInsertId();
        audit_event($pdo, 'employee_penalty_add', 'تسجيل جزاء للموظف: ' . $employeeName, [
            'module' => 'employees',
            'entity_type' => 'employee_penalty',
            'entity_id' => $penaltyId,
            'reason' => $reason,
            'before_data' => [
                'employee_id' => $employeeId,
                'employee_name' => $employeeName,
                'penalty_date' => $penaltyDate,
                'penalty_type' => $penaltyType,
                'amount' => $amount,
            ],
            'after_data' => [
                'penalty_id' => $penaltyId,
                'penalty_number' => $penaltyNumber,
            'employee_id' => $employeeId,
            'employee_name' => $employeeName,
            'penalty_date' => $penaltyDate,
            'penalty_type' => $penaltyType,
            'amount' => $amount,
            'created_by' => $createdBy,
        ],
    ]);

    return [
        'penalty_id' => $penaltyId,
        'penalty_number' => $penaltyNumber,
        'employee_name' => $employeeName,
        'amount' => $amount,
    ];
}

function record_employee_advance_transaction(PDO $pdo, array $payload): array
{
    if (!table_exists($pdo, 'employee_advances')) {
        throw new RuntimeException('جدول سلف الموظفين غير موجود.');
    }

    $employeeId = (int) ($payload['employee_id'] ?? 0);
    $amount = round((float) ($payload['amount'] ?? 0), 2);
    $advanceDate = trim((string) ($payload['advance_date'] ?? date('Y-m-d')));
    $paymentMethod = (string) ($payload['payment_method'] ?? 'cash');
    $notes = trim((string) ($payload['notes'] ?? ''));
    $paidBy = (int) ($payload['paid_by'] ?? 0);
    $createdBy = (int) ($payload['created_by'] ?? 0);
    $tenantId = tenant_runtime_id($payload['tenant_id'] ?? null);

    if ($employeeId <= 0) {
        throw new InvalidArgumentException('يجب اختيار الموظف.');
    }
    if ($amount <= 0) {
        throw new InvalidArgumentException('مبلغ السلفة يجب أن يكون أكبر من صفر.');
    }
    if (!in_array($paymentMethod, ['cash', 'network'], true)) {
        throw new InvalidArgumentException('طريقة دفع السلفة غير صالحة.');
    }

    $pdo->beginTransaction();
    try {
        $employeeSql = "SELECT name FROM employees WHERE id = ?";
        $employeeParams = [$employeeId];
        if (table_has_tenant($pdo, 'employees')) {
            $employeeSql .= " AND tenant_id = ?";
            $employeeParams[] = $tenantId;
        }
        $employeeSql .= " LIMIT 1";
        $employeeStmt = $pdo->prepare($employeeSql);
        $employeeStmt->execute($employeeParams);
        $employeeName = $employeeStmt->fetchColumn();
        if (!$employeeName) {
            throw new RuntimeException('الموظف غير موجود.');
        }

        $advanceNumber = generate_employee_advance_number($pdo);
        $advanceColumns = ['advance_number', 'employee_id', 'advance_date', 'amount', 'settled_amount', 'payment_method', 'notes', 'paid_by', 'created_by'];
        $advanceValues = [$advanceNumber, $employeeId, $advanceDate, $amount, 0, $paymentMethod, $notes ?: null, $paidBy, $createdBy];
        if (column_exists($pdo, 'employee_advances', 'tenant_id')) {
            array_unshift($advanceColumns, 'tenant_id');
            array_unshift($advanceValues, $tenantId);
        }
        $insert = $pdo->prepare("INSERT INTO employee_advances (" . implode(', ', $advanceColumns) . ") VALUES (" . implode(', ', array_fill(0, count($advanceColumns), '?')) . ")");
        $insert->execute($advanceValues);

        $advanceId = (int) $pdo->lastInsertId();

        $journalEntryId = create_journal_entry($pdo, [
            'entry_date' => $advanceDate . ' 12:00:00',
            'reference_type' => 'employee_advance',
            'reference_id' => $advanceId,
            'description' => 'صرف سلفة للموظف ' . $employeeName,
            'created_by' => $createdBy,
        ], [
            ['account_code' => '1300', 'debit' => $amount, 'credit' => 0, 'description' => 'إثبات سلفة موظف'],
            ['account_code' => $paymentMethod === 'cash' ? '1000' : '1010', 'debit' => 0, 'credit' => $amount, 'description' => 'صرف السلفة'],
        ]);

        if (column_exists($pdo, 'employee_advances', 'journal_entry_id')) {
            $pdo->prepare("UPDATE employee_advances SET journal_entry_id = ? WHERE id = ?")->execute([$journalEntryId, $advanceId]);
        }

        $pdo->commit();

        audit_event($pdo, 'employee_advance_add', 'تسجيل سلفة للموظف: ' . $advanceNumber, [
            'module' => 'employees',
            'entity_type' => 'employee_advance',
            'entity_id' => $advanceId,
            'reason' => 'تسجيل سلفة',
            'before_data' => [
                'employee_id' => $employeeId,
                'employee_name' => $employeeName,
                'advance_date' => $advanceDate,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
            ],
            'after_data' => [
                'advance_id' => $advanceId,
                'advance_number' => $advanceNumber,
                'employee_id' => $employeeId,
                'employee_name' => $employeeName,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'paid_by' => $paidBy,
            ],
        ]);

        return [
            'advance_id' => $advanceId,
            'advance_number' => $advanceNumber,
            'employee_name' => $employeeName,
            'amount' => $amount,
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function record_employee_salary_payment(PDO $pdo, array $payload): array
{
    if (!table_exists($pdo, 'employee_salary_payments')) {
        throw new RuntimeException('جدول صرف الرواتب غير موجود.');
    }

    $employeeId = (int) ($payload['employee_id'] ?? 0);
    $month = trim((string) ($payload['month'] ?? ''));
    $paymentMethod = (string) ($payload['payment_method'] ?? 'cash');
    $notes = trim((string) ($payload['notes'] ?? ''));
    $grossAmountOverride = isset($payload['gross_amount_override']) && $payload['gross_amount_override'] !== ''
        ? round((float) $payload['gross_amount_override'], 2)
        : null;
    $actualPaidOverride = isset($payload['actual_paid_amount']) && $payload['actual_paid_amount'] !== ''
        ? round((float) $payload['actual_paid_amount'], 2)
        : null;
    $paidBy = (int) ($payload['paid_by'] ?? 0);
    $createdBy = (int) ($payload['created_by'] ?? 0);
    $tenantId = tenant_runtime_id($payload['tenant_id'] ?? null);

    if ($employeeId <= 0) {
        throw new InvalidArgumentException('يجب اختيار الموظف.');
    }
    if ($month === '') {
        throw new InvalidArgumentException('يجب تحديد شهر الاستحقاق للراتب.');
    }
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        throw new InvalidArgumentException('صيغة شهر الاستحقاق غير صحيحة.');
    }
    if (!in_array($paymentMethod, ['cash', 'network'], true)) {
        throw new InvalidArgumentException('طريقة دفع الراتب غير صالحة.');
    }

    $pdo->beginTransaction();
    try {
        $dupSql = "SELECT id FROM employee_salary_payments WHERE employee_id = ? AND payroll_month = ? AND COALESCE(is_void,0)=0";
        $dupParams = [$employeeId, $month];
        if (table_has_tenant($pdo, 'employee_salary_payments')) {
            $dupSql .= " AND tenant_id = ?";
            $dupParams[] = $tenantId;
        }
        $dupSql .= " LIMIT 1";
        $dupStmt = $pdo->prepare($dupSql);
        $dupStmt->execute($dupParams);
        if ($dupStmt->fetchColumn()) {
            throw new RuntimeException('تم صرف راتب هذا الموظف لهذا الشهر مسبقاً.');
        }

        $payroll = calculate_employee_payroll($pdo, $employeeId, $month, $tenantId);
        if ($payroll['gross_amount'] <= 0) {
            throw new RuntimeException('لا توجد مستحقات قابلة للصرف لهذا الموظف في هذه الفترة.');
        }

        $grossAmount = $grossAmountOverride !== null ? $grossAmountOverride : (float) $payroll['gross_amount'];
        if ($grossAmount <= 0) {
            throw new RuntimeException('المبلغ المستحق يجب أن يكون أكبر من صفر.');
        }

        $actualPaidAmount = $actualPaidOverride !== null ? $actualPaidOverride : (float) $payroll['net_amount'];
        if ($actualPaidAmount < 0) {
            throw new RuntimeException('المبلغ المسلم فعلياً لا يمكن أن يكون سالباً.');
        }
        if ($actualPaidAmount > $grossAmount) {
            throw new RuntimeException('المبلغ المسلم فعلياً لا يمكن أن يتجاوز المبلغ المستحق.');
        }

        $differenceAmount = round($grossAmount - $actualPaidAmount, 2);
        $advancesDeducted = min((float) $payroll['open_advances'], $differenceAmount);
        $remainingAfterAdvances = round($differenceAmount - $advancesDeducted, 2);
        $penaltiesDeducted = min((float) ($payroll['open_penalties'] ?? 0), $remainingAfterAdvances);
        $remainingAmount = round($grossAmount - $actualPaidAmount - $advancesDeducted - $penaltiesDeducted, 2);
        $manualAdjustmentAmount = round($grossAmount - (float) $payroll['gross_amount'], 2);

        $salaryCategoryId = get_salary_expense_category_id($pdo, $tenantId);
        $payrollNumber = generate_payroll_number($pdo);

        $expenseColumns = ['category_id', 'amount', 'expense_date', 'description', 'reference_number', 'paid_by', 'payment_method', 'created_by'];
        $expenseValues = [
            $salaryCategoryId,
            $grossAmount,
            $payroll['period_end'],
            'صرف راتب الموظف ' . $payroll['employee']['name'] . ' عن شهر ' . $month,
            $payrollNumber,
            $paidBy,
            $paymentMethod,
            $createdBy,
        ];
        if (column_exists($pdo, 'expenses', 'tenant_id')) {
            array_unshift($expenseColumns, 'tenant_id');
            array_unshift($expenseValues, $tenantId);
        }
        $expenseInsert = $pdo->prepare("
            INSERT INTO expenses (" . implode(', ', $expenseColumns) . ")
            VALUES (" . implode(', ', array_fill(0, count($expenseColumns), '?')) . ")
        ");
        $expenseInsert->execute($expenseValues);
        $expenseId = (int) $pdo->lastInsertId();

        $salaryColumns = [
            'payroll_number', 'employee_id', 'payroll_month', 'period_start', 'period_end',
            'base_salary_amount', 'commission_amount', 'gross_amount', 'advances_deducted', 'net_amount',
            'payment_method', 'expense_id', 'notes', 'paid_by', 'created_by'
        ];
        $salaryValues = [
            $payrollNumber,
            $employeeId,
            $month,
            $payroll['period_start'],
            $payroll['period_end'],
            $payroll['base_salary'],
            $payroll['commission'],
            $grossAmount,
            $advancesDeducted,
            $actualPaidAmount,
            $paymentMethod,
            $expenseId,
            $notes ?: null,
            $paidBy,
            $createdBy,
        ];
        if (column_exists($pdo, 'employee_salary_payments', 'tenant_id')) {
            array_unshift($salaryColumns, 'tenant_id');
            array_unshift($salaryValues, $tenantId);
        }

        if (column_exists($pdo, 'employee_salary_payments', 'manual_adjustment_amount')) {
            $salaryColumns[] = 'manual_adjustment_amount';
            $salaryValues[] = $manualAdjustmentAmount;
        }
        if (column_exists($pdo, 'employee_salary_payments', 'actual_paid_amount')) {
            $salaryColumns[] = 'actual_paid_amount';
            $salaryValues[] = $actualPaidAmount;
        }
        if (column_exists($pdo, 'employee_salary_payments', 'remaining_amount')) {
            $salaryColumns[] = 'remaining_amount';
            $salaryValues[] = $remainingAmount;
        }

        $insert = $pdo->prepare("
            INSERT INTO employee_salary_payments (" . implode(', ', $salaryColumns) . ")
            VALUES (" . implode(', ', array_fill(0, count($salaryColumns), '?')) . ")
        ");
        $insert->execute($salaryValues);
        $salaryPaymentId = (int) $pdo->lastInsertId();

        $remainingDeduction = $advancesDeducted;
        if ($remainingDeduction > 0 && table_exists($pdo, 'employee_advances')) {
            $advSql = "SELECT id, amount, settled_amount FROM employee_advances WHERE employee_id = ? AND COALESCE(is_void,0)=0 AND amount > settled_amount";
            $advParams = [$employeeId];
            if (table_has_tenant($pdo, 'employee_advances')) {
                $advSql .= " AND tenant_id = ?";
                $advParams[] = $tenantId;
            }
            $advSql .= " ORDER BY advance_date ASC, id ASC FOR UPDATE";
            $advStmt = $pdo->prepare($advSql);
            $advStmt->execute($advParams);
            foreach ($advStmt->fetchAll() as $advance) {
                if ($remainingDeduction <= 0) {
                    break;
                }
                $open = round((float) $advance['amount'] - (float) $advance['settled_amount'], 2);
                if ($open <= 0) {
                    continue;
                }
                $toSettle = min($open, $remainingDeduction);
                $advanceUpdateSql = "UPDATE employee_advances SET settled_amount = settled_amount + ? WHERE id = ?";
                $advanceUpdateParams = [$toSettle, (int) $advance['id']];
                if (table_has_tenant($pdo, 'employee_advances')) {
                    $advanceUpdateSql .= " AND tenant_id = ?";
                    $advanceUpdateParams[] = $tenantId;
                }
                $pdo->prepare($advanceUpdateSql)->execute($advanceUpdateParams);
                if (table_exists($pdo, 'employee_salary_advance_settlements')) {
                    $settlementColumns = ['salary_payment_id', 'advance_id', 'amount'];
                    $settlementValues = [$salaryPaymentId, (int) $advance['id'], $toSettle];
                    if (column_exists($pdo, 'employee_salary_advance_settlements', 'tenant_id')) {
                        array_unshift($settlementColumns, 'tenant_id');
                        array_unshift($settlementValues, $tenantId);
                    }
                    $pdo->prepare("INSERT INTO employee_salary_advance_settlements (" . implode(', ', $settlementColumns) . ") VALUES (" . implode(', ', array_fill(0, count($settlementColumns), '?')) . ")")
                        ->execute($settlementValues);
                }
                $remainingDeduction = round($remainingDeduction - $toSettle, 2);
            }
        }

        $remainingPenaltyDeduction = $penaltiesDeducted;
        if ($remainingPenaltyDeduction > 0 && table_exists($pdo, 'employee_penalties')) {
            $penSql = "SELECT id, amount, settled_amount FROM employee_penalties WHERE employee_id = ? AND COALESCE(is_void,0)=0 AND amount > settled_amount";
            $penParams = [$employeeId];
            if (table_has_tenant($pdo, 'employee_penalties')) {
                $penSql .= " AND tenant_id = ?";
                $penParams[] = $tenantId;
            }
            $penSql .= " ORDER BY penalty_date ASC, id ASC FOR UPDATE";
            $penStmt = $pdo->prepare($penSql);
            $penStmt->execute($penParams);
            foreach ($penStmt->fetchAll() as $penalty) {
                if ($remainingPenaltyDeduction <= 0) {
                    break;
                }
                $open = round((float) $penalty['amount'] - (float) $penalty['settled_amount'], 2);
                if ($open <= 0) {
                    continue;
                }
                $toSettle = min($open, $remainingPenaltyDeduction);
                $penaltyUpdateSql = "UPDATE employee_penalties SET settled_amount = settled_amount + ? WHERE id = ?";
                $penaltyUpdateParams = [$toSettle, (int) $penalty['id']];
                if (table_has_tenant($pdo, 'employee_penalties')) {
                    $penaltyUpdateSql .= " AND tenant_id = ?";
                    $penaltyUpdateParams[] = $tenantId;
                }
                $pdo->prepare($penaltyUpdateSql)->execute($penaltyUpdateParams);
                if (table_exists($pdo, 'employee_salary_penalty_settlements')) {
                    $settlementColumns = ['salary_payment_id', 'penalty_id', 'amount'];
                    $settlementValues = [$salaryPaymentId, (int) $penalty['id'], $toSettle];
                    if (column_exists($pdo, 'employee_salary_penalty_settlements', 'tenant_id')) {
                        array_unshift($settlementColumns, 'tenant_id');
                        array_unshift($settlementValues, $tenantId);
                    }
                    $pdo->prepare("INSERT INTO employee_salary_penalty_settlements (" . implode(', ', $settlementColumns) . ") VALUES (" . implode(', ', array_fill(0, count($settlementColumns), '?')) . ")")
                        ->execute($settlementValues);
                }
                $remainingPenaltyDeduction = round($remainingPenaltyDeduction - $toSettle, 2);
            }
        }

        if (table_exists($pdo, 'employee_commissions') && $payroll['commission'] > 0) {
            $commUpdateSql = "UPDATE employee_commissions SET status = 'paid' WHERE employee_id = ? AND commission_date BETWEEN ? AND ? AND COALESCE(is_void,0)=0 AND status = 'pending'";
            $commUpdateParams = [$employeeId, $payroll['period_start'], $payroll['period_end']];
            if (table_has_tenant($pdo, 'employee_commissions')) {
                $commUpdateSql .= " AND tenant_id = ?";
                $commUpdateParams[] = $tenantId;
            }
            $pdo->prepare($commUpdateSql)->execute($commUpdateParams);
        }

        $journalLines = [
            ['account_code' => '5100', 'debit' => $grossAmount, 'credit' => 0, 'description' => 'إثبات مصروف الرواتب والعمولات'],
        ];
        if ($advancesDeducted > 0) {
            $journalLines[] = ['account_code' => '1300', 'debit' => 0, 'credit' => $advancesDeducted, 'description' => 'تسوية سلف الموظف'];
        }
        if ($penaltiesDeducted > 0) {
            $journalLines[] = ['account_code' => '5100', 'debit' => 0, 'credit' => $penaltiesDeducted, 'description' => 'خصم غرامات وغياب من راتب الموظف'];
        }
        if ($actualPaidAmount > 0) {
            $journalLines[] = ['account_code' => $paymentMethod === 'cash' ? '1000' : '1010', 'debit' => 0, 'credit' => $actualPaidAmount, 'description' => 'سداد المبلغ المسلم فعلياً'];
        }
        if ($remainingAmount > 0) {
            $journalLines[] = ['account_code' => '2200', 'debit' => 0, 'credit' => $remainingAmount, 'description' => 'إثبات الجزء غير المسلم من الراتب'];
        }

        $journalEntryId = create_journal_entry($pdo, [
            'tenant_id' => $tenantId,
            'entry_date' => $payroll['period_end'] . ' 12:00:00',
            'reference_type' => 'employee_salary_payment',
            'reference_id' => $salaryPaymentId,
            'description' => 'صرف راتب الموظف ' . $payroll['employee']['name'] . ' عن شهر ' . $month,
            'created_by' => $createdBy,
        ], $journalLines);

        if (column_exists($pdo, 'employee_salary_payments', 'journal_entry_id')) {
            $journalUpdateSql = "UPDATE employee_salary_payments SET journal_entry_id = ? WHERE id = ?";
            $journalUpdateParams = [$journalEntryId, $salaryPaymentId];
            if (table_has_tenant($pdo, 'employee_salary_payments')) {
                $journalUpdateSql .= " AND tenant_id = ?";
                $journalUpdateParams[] = $tenantId;
            }
            $pdo->prepare($journalUpdateSql)->execute($journalUpdateParams);
        }

        $pdo->commit();

        audit_event($pdo, 'employee_salary_pay', 'صرف راتب: ' . $payroll['employee']['name'] . ' - ' . $payrollNumber, [
            'module' => 'employees',
            'entity_type' => 'employee_salary_payment',
            'entity_id' => $salaryPaymentId,
            'reason' => 'صرف راتب شهري',
            'before_data' => [
                'employee_id' => $employeeId,
                'employee_name' => $payroll['employee']['name'],
                'month' => $month,
                'gross_amount' => $payroll['gross_amount'],
                'net_amount' => $payroll['net_amount'],
                'open_advances' => $payroll['open_advances'],
            ],
            'after_data' => [
                'salary_payment_id' => $salaryPaymentId,
                'payroll_number' => $payrollNumber,
                'employee_id' => $employeeId,
                'employee_name' => $payroll['employee']['name'],
                'month' => $month,
                'gross_amount' => $grossAmount,
                'advances_deducted' => $advancesDeducted,
                'penalties_deducted' => $penaltiesDeducted,
                'net_amount' => $actualPaidAmount,
                'payment_method' => $paymentMethod,
                'paid_by' => $paidBy,
            ],
        ]);

        return [
            'salary_payment_id' => $salaryPaymentId,
            'payroll_number' => $payrollNumber,
            'employee_name' => $payroll['employee']['name'],
            'gross_amount' => $grossAmount,
            'advances_deducted' => $advancesDeducted,
            'penalties_deducted' => $penaltiesDeducted,
            'net_amount' => $actualPaidAmount,
            'remaining_amount' => $remainingAmount,
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function reverse_employee_advance_transaction(PDO $pdo, int $advanceId, string $reason, int $voidedBy): array
{
    if (!table_exists($pdo, 'employee_advances')) {
        throw new RuntimeException('جدول سلف الموظفين غير موجود.');
    }

    $pdo->beginTransaction();
    try {
        $tenantId = tenant_runtime_id();
        $advanceSql = "SELECT a.*, e.name AS employee_name FROM employee_advances a INNER JOIN employees e ON e.id = a.employee_id WHERE a.id = ?";
        $advanceParams = [$advanceId];
        if (table_has_tenant($pdo, 'employee_advances')) {
            $advanceSql .= " AND a.tenant_id = ?";
            $advanceParams[] = $tenantId;
        }
        if (table_has_tenant($pdo, 'employees')) {
            $advanceSql .= " AND e.tenant_id = ?";
            $advanceParams[] = $tenantId;
        }
        $advanceSql .= " FOR UPDATE";
        $stmt = $pdo->prepare($advanceSql);
        $stmt->execute($advanceParams);
        $advance = $stmt->fetch();

        if (!$advance) {
            throw new RuntimeException('سلفة الموظف غير موجودة.');
        }
        if ((int) ($advance['is_void'] ?? 0) === 1) {
            throw new RuntimeException('تم عكس سلفة الموظف مسبقاً.');
        }
        if (round((float) ($advance['settled_amount'] ?? 0), 2) > 0) {
            throw new RuntimeException('لا يمكن عكس السلفة بعد تسويتها مع راتب. قم بعكس الراتب المرتبط أولاً.');
        }

        $journalEntryId = column_exists($pdo, 'employee_advances', 'journal_entry_id') ? ($advance['journal_entry_id'] ?? null) : null;
        if (!$journalEntryId) {
            $journalSql = "SELECT id FROM journal_entries WHERE reference_type = 'employee_advance' AND reference_id = ?";
            $journalParams = [$advanceId];
            if (table_has_tenant($pdo, 'journal_entries')) {
                $journalSql .= " AND tenant_id = ?";
                $journalParams[] = $tenantId;
            }
            $journalSql .= " ORDER BY id DESC LIMIT 1";
            $journalStmt = $pdo->prepare($journalSql);
            $journalStmt->execute($journalParams);
            $journalEntryId = $journalStmt->fetchColumn() ?: null;
        }

        create_journal_entry($pdo, [
            'tenant_id' => $tenantId,
            'entry_date' => date('Y-m-d H:i:s'),
            'reference_type' => 'employee_advance_reverse',
            'reference_id' => $advanceId,
            'description' => 'عكس سلفة الموظف ' . $advance['employee_name'] . ' رقم ' . $advance['advance_number'],
            'created_by' => $voidedBy,
            'reversal_of_entry_id' => $journalEntryId,
        ], [
            ['account_code' => $advance['payment_method'] === 'cash' ? '1000' : '1010', 'debit' => (float) $advance['amount'], 'credit' => 0, 'description' => 'استرجاع مبلغ السلفة'],
            ['account_code' => '1300', 'debit' => 0, 'credit' => (float) $advance['amount'], 'description' => 'عكس ذمة سلفة الموظف'],
        ]);

        $updateSql = "UPDATE employee_advances SET is_void = 1, void_reason = ?, voided_at = NOW(), voided_by = ? WHERE id = ?";
        $updateParams = [$reason, $voidedBy, $advanceId];
        if (table_has_tenant($pdo, 'employee_advances')) {
            $updateSql .= " AND tenant_id = ?";
            $updateParams[] = $tenantId;
        }
        $pdo->prepare($updateSql)->execute($updateParams);

        $pdo->commit();

        audit_event($pdo, 'employee_advance_reverse', 'عكس سلفة موظف: ' . $advance['advance_number'], [
            'module' => 'employees',
            'entity_type' => 'employee_advance',
            'entity_id' => $advanceId,
            'reason' => $reason,
            'before_data' => [
                'advance_id' => $advanceId,
                'advance_number' => $advance['advance_number'],
                'employee_name' => $advance['employee_name'],
                'amount' => (float) $advance['amount'],
                'settled_amount' => (float) ($advance['settled_amount'] ?? 0),
            ],
            'after_data' => [
                'advance_id' => $advanceId,
                'is_void' => 1,
            ],
        ]);

        return [
            'advance_id' => $advanceId,
            'advance_number' => $advance['advance_number'],
            'employee_name' => $advance['employee_name'],
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function reverse_employee_salary_payment(PDO $pdo, int $salaryPaymentId, string $reason, int $voidedBy): array
{
    if (!table_exists($pdo, 'employee_salary_payments')) {
        throw new RuntimeException('جدول صرف الرواتب غير موجود.');
    }

    $pdo->beginTransaction();
    try {
        $tenantId = tenant_runtime_id();
        $salarySql = "SELECT sp.*, e.name AS employee_name FROM employee_salary_payments sp INNER JOIN employees e ON e.id = sp.employee_id WHERE sp.id = ?";
        $salaryParams = [$salaryPaymentId];
        if (table_has_tenant($pdo, 'employee_salary_payments')) {
            $salarySql .= " AND sp.tenant_id = ?";
            $salaryParams[] = $tenantId;
        }
        if (table_has_tenant($pdo, 'employees')) {
            $salarySql .= " AND e.tenant_id = ?";
            $salaryParams[] = $tenantId;
        }
        $salarySql .= " FOR UPDATE";
        $stmt = $pdo->prepare($salarySql);
        $stmt->execute($salaryParams);
        $salary = $stmt->fetch();

        if (!$salary) {
            throw new RuntimeException('سجل صرف الراتب غير موجود.');
        }
        if ((int) ($salary['is_void'] ?? 0) === 1) {
            throw new RuntimeException('تم عكس صرف الراتب مسبقاً.');
        }

        $salaryJournalEntryId = column_exists($pdo, 'employee_salary_payments', 'journal_entry_id') ? ($salary['journal_entry_id'] ?? null) : null;
        if (!$salaryJournalEntryId) {
            $journalSql = "SELECT id FROM journal_entries WHERE reference_type = 'employee_salary_payment' AND reference_id = ?";
            $journalParams = [$salaryPaymentId];
            if (table_has_tenant($pdo, 'journal_entries')) {
                $journalSql .= " AND tenant_id = ?";
                $journalParams[] = $tenantId;
            }
            $journalSql .= " ORDER BY id DESC LIMIT 1";
            $journalStmt = $pdo->prepare($journalSql);
            $journalStmt->execute($journalParams);
            $salaryJournalEntryId = $journalStmt->fetchColumn() ?: null;
        }

        if (table_exists($pdo, 'employee_salary_advance_settlements')) {
            $settlementSql = "SELECT advance_id, amount FROM employee_salary_advance_settlements WHERE salary_payment_id = ?";
            $settlementParams = [$salaryPaymentId];
            if (table_has_tenant($pdo, 'employee_salary_advance_settlements')) {
                $settlementSql .= " AND tenant_id = ?";
                $settlementParams[] = $tenantId;
            }
            $settlementSql .= " FOR UPDATE";
            $settlementStmt = $pdo->prepare($settlementSql);
            $settlementStmt->execute($settlementParams);
            foreach ($settlementStmt->fetchAll() as $settlement) {
                $advanceUpdateSql = "UPDATE employee_advances SET settled_amount = GREATEST(settled_amount - ?, 0) WHERE id = ?";
                $advanceUpdateParams = [(float) $settlement['amount'], (int) $settlement['advance_id']];
                if (table_has_tenant($pdo, 'employee_advances')) {
                    $advanceUpdateSql .= " AND tenant_id = ?";
                    $advanceUpdateParams[] = $tenantId;
                }
                $pdo->prepare($advanceUpdateSql)->execute($advanceUpdateParams);
            }
        } elseif ((float) ($salary['advances_deducted'] ?? 0) > 0) {
            throw new RuntimeException('لا يمكن عكس هذا الراتب قبل تنفيذ تحديث قاعدة البيانات الخاص بتتبع تسويات السلف.');
        }

        if (table_exists($pdo, 'employee_salary_penalty_settlements')) {
            $penaltySettlementSql = "SELECT penalty_id, amount FROM employee_salary_penalty_settlements WHERE salary_payment_id = ?";
            $penaltySettlementParams = [$salaryPaymentId];
            if (table_has_tenant($pdo, 'employee_salary_penalty_settlements')) {
                $penaltySettlementSql .= " AND tenant_id = ?";
                $penaltySettlementParams[] = $tenantId;
            }
            $penaltySettlementSql .= " FOR UPDATE";
            $penaltySettlementStmt = $pdo->prepare($penaltySettlementSql);
            $penaltySettlementStmt->execute($penaltySettlementParams);
            foreach ($penaltySettlementStmt->fetchAll() as $settlement) {
                $penaltyUpdateSql = "UPDATE employee_penalties SET settled_amount = GREATEST(settled_amount - ?, 0) WHERE id = ?";
                $penaltyUpdateParams = [(float) $settlement['amount'], (int) $settlement['penalty_id']];
                if (table_has_tenant($pdo, 'employee_penalties')) {
                    $penaltyUpdateSql .= " AND tenant_id = ?";
                    $penaltyUpdateParams[] = $tenantId;
                }
                $pdo->prepare($penaltyUpdateSql)->execute($penaltyUpdateParams);
            }
        }

        if (table_exists($pdo, 'employee_commissions') && round((float) ($salary['commission_amount'] ?? 0), 2) > 0) {
            $commReverseSql = "UPDATE employee_commissions SET status = 'pending' WHERE employee_id = ? AND commission_date BETWEEN ? AND ? AND COALESCE(is_void,0)=0 AND status = 'paid'";
            $commReverseParams = [(int) $salary['employee_id'], $salary['period_start'], $salary['period_end']];
            if (table_has_tenant($pdo, 'employee_commissions')) {
                $commReverseSql .= " AND tenant_id = ?";
                $commReverseParams[] = $tenantId;
            }
            $pdo->prepare($commReverseSql)->execute($commReverseParams);
        }

        $journalLines = [];
        $actualPaidAmount = round((float) ($salary['actual_paid_amount'] ?? $salary['net_amount']), 2);
        $advancesDeducted = round((float) ($salary['advances_deducted'] ?? 0), 2);
        $remainingAmount = round((float) ($salary['remaining_amount'] ?? 0), 2);
        $grossAmount = round((float) ($salary['gross_amount'] ?? 0), 2);

        if ($actualPaidAmount > 0) {
            $journalLines[] = ['account_code' => $salary['payment_method'] === 'cash' ? '1000' : '1010', 'debit' => $actualPaidAmount, 'credit' => 0, 'description' => 'عكس المبلغ المسلم فعلياً'];
        }
        if ($advancesDeducted > 0) {
            $journalLines[] = ['account_code' => '1300', 'debit' => $advancesDeducted, 'credit' => 0, 'description' => 'إعادة فتح سلف الموظف'];
        }
        if ($remainingAmount > 0) {
            $journalLines[] = ['account_code' => '2200', 'debit' => $remainingAmount, 'credit' => 0, 'description' => 'عكس الجزء غير المسلم من الراتب'];
        }
        // Penalties are not stored on the payment row; they are what the original entry
        // credited to 5100 beyond the paid, advance and unpaid parts of the gross amount.
        $penaltiesDeducted = round($grossAmount - $actualPaidAmount - $advancesDeducted - $remainingAmount, 2);
        if ($penaltiesDeducted > 0) {
            $journalLines[] = ['account_code' => '5100', 'debit' => $penaltiesDeducted, 'credit' => 0, 'description' => 'عكس خصم غرامات وغياب من راتب الموظف'];
        }
        if ($grossAmount > 0) {
            $journalLines[] = ['account_code' => '5100', 'debit' => 0, 'credit' => $grossAmount, 'description' => 'عكس مصروف الرواتب والعمولات'];
        }

        create_journal_entry($pdo, [
            'tenant_id' => $tenantId,
            'entry_date' => date('Y-m-d H:i:s'),
            'reference_type' => 'employee_salary_payment_reverse',
            'reference_id' => $salaryPaymentId,
            'description' => 'عكس راتب الموظف ' . $salary['employee_name'] . ' رقم ' . $salary['payroll_number'],
            'created_by' => $voidedBy,
            'reversal_of_entry_id' => $salaryJournalEntryId,
        ], $journalLines);

        if (!empty($salary['expense_id'])) {
            $expenseUpdateSql = "UPDATE expenses SET is_void = 1, void_reason = ?, voided_at = NOW(), voided_by = ? WHERE id = ?";
            $expenseUpdateParams = [$reason, $voidedBy, (int) $salary['expense_id']];
            if (table_has_tenant($pdo, 'expenses')) {
                $expenseUpdateSql .= " AND tenant_id = ?";
                $expenseUpdateParams[] = $tenantId;
            }
            $pdo->prepare($expenseUpdateSql)->execute($expenseUpdateParams);
        }

        $salaryUpdateSql = "UPDATE employee_salary_payments SET is_void = 1, void_reason = ?, voided_at = NOW(), voided_by = ? WHERE id = ?";
        $salaryUpdateParams = [$reason, $voidedBy, $salaryPaymentId];
        if (table_has_tenant($pdo, 'employee_salary_payments')) {
            $salaryUpdateSql .= " AND tenant_id = ?";
            $salaryUpdateParams[] = $tenantId;
        }
        $pdo->prepare($salaryUpdateSql)->execute($salaryUpdateParams);

        $pdo->commit();

        audit_event($pdo, 'employee_salary_reverse', 'عكس راتب: ' . $salary['employee_name'] . ' - ' . $salary['payroll_number'], [
            'module' => 'employees',
            'entity_type' => 'employee_salary_payment',
            'entity_id' => $salaryPaymentId,
            'reason' => $reason,
            'before_data' => [
                'salary_payment_id' => $salaryPaymentId,
                'payroll_number' => $salary['payroll_number'],
                'employee_name' => $salary['employee_name'],
                'gross_amount' => $grossAmount,
                'net_amount' => $actualPaidAmount,
                'advances_deducted' => $advancesDeducted,
                'remaining_amount' => $remainingAmount,
            ],
            'after_data' => [
                'salary_payment_id' => $salaryPaymentId,
                'is_void' => 1,
            ],
        ]);

        return [
            'salary_payment_id' => $salaryPaymentId,
            'payroll_number' => $salary['payroll_number'],
            'employee_name' => $salary['employee_name'],
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function reverse_expense_transaction(PDO $pdo, int $expenseId, string $reason, int $voidedBy): array
{
    $pdo->beginTransaction();
    try {
        $tenantId = tenant_runtime_id();
        $expenseSql = "SELECT e.*, ec.name AS category_name FROM expenses e LEFT JOIN expense_categories ec ON ec.id = e.category_id WHERE e.id = ?";
        $expenseParams = [$expenseId];
        if (table_has_tenant($pdo, 'expenses')) {
            $expenseSql .= " AND e.tenant_id = ?";
            $expenseParams[] = $tenantId;
        }
        if (table_has_tenant($pdo, 'expense_categories')) {
            $expenseSql .= " AND (ec.id IS NULL OR ec.tenant_id = ?)";
            $expenseParams[] = $tenantId;
        }
        $expenseSql .= " FOR UPDATE OF e";
        $stmt = $pdo->prepare($expenseSql);
        $stmt->execute($expenseParams);
        $expense = $stmt->fetch();
        if (!$expense) {
            throw new RuntimeException('المصروف غير موجود.');
        }
        if ((int) ($expense['is_void'] ?? 0) === 1) {
            throw new RuntimeException('تم إلغاء هذا المصروف مسبقًا.');
        }

        $expenseAccount = get_expense_account_code((string) ($expense['category_name'] ?? ''), (string) ($expense['description'] ?? ''));
        create_journal_entry($pdo, [
            'tenant_id' => $tenantId,
            'entry_date' => date('Y-m-d H:i:s'),
            'reference_type' => 'expense_reverse',
            'reference_id' => $expenseId,
            'description' => 'عكس مصروف رقم ' . $expenseId,
            'created_by' => $voidedBy,
        ], [
            ['account_code' => $expense['payment_method'] === 'cash' ? '1000' : '1010', 'debit' => (float) $expense['amount'], 'credit' => 0, 'description' => 'رد قيمة المصروف'],
            ['account_code' => $expenseAccount, 'debit' => 0, 'credit' => (float) $expense['amount'], 'description' => 'عكس تحميل المصروف'],
        ]);

        $updateSql = "UPDATE expenses SET is_void = 1, void_reason = ?, voided_at = NOW(), voided_by = ? WHERE id = ?";
        $updateParams = [$reason, $voidedBy, $expenseId];
        if (table_has_tenant($pdo, 'expenses')) {
            $updateSql .= " AND tenant_id = ?";
            $updateParams[] = $tenantId;
        }
        $update = $pdo->prepare($updateSql);
        $update->execute($updateParams);

        $pdo->commit();

        audit_event($pdo, 'expense_reverse', 'عكس مصروف: ' . ($expense['category_name'] ?? ''), [
            'module' => 'expenses',
            'entity_type' => 'expense',
            'entity_id' => $expenseId,
            'reason' => $reason,
            'before_data' => [
                'expense_id' => $expenseId,
                'amount' => (float) ($expense['amount'] ?? 0),
                'payment_method' => $expense['payment_method'] ?? null,
            ],
            'after_data' => [
                'expense_id' => $expenseId,
                'is_void' => 1,
            ],
        ]);
        return ['expense_id' => $expenseId];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function reverse_customer_payment_transaction(PDO $pdo, int $paymentId, string $reason, int $voidedBy, ?int $tenantId = null): array
{
    $tenantId = tenant_runtime_id($tenantId);
    $pdo->beginTransaction();
    try {
        $sql = "SELECT cp.*, i.invoice_number FROM customer_payments cp INNER JOIN invoices i ON i.id = cp.invoice_id WHERE cp.id = ?";
        $params = [$paymentId];
        if (table_has_tenant($pdo, 'customer_payments')) {
            $sql .= " AND cp.tenant_id = ?";
            $params[] = $tenantId;
        }
        if (table_has_tenant($pdo, 'invoices')) {
            $sql .= " AND i.tenant_id = ?";
            $params[] = $tenantId;
        }
        $sql .= " FOR UPDATE";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $payment = $stmt->fetch();
        if (!$payment) {
            throw new RuntimeException('الدفعة غير موجودة.');
        }
        if ((int) ($payment['is_void'] ?? 0) === 1) {
            throw new RuntimeException('تم عكس هذه الدفعة مسبقًا.');
        }
        if ((int) ($payment['general_receipt_voucher_id'] ?? 0) > 0) {
            throw new RuntimeException('هذه الدفعة مرتبطة بسند قبض: اعكس السند بدلاً من الدفعة.');
        }

        $column = $payment['payment_method'] === 'cash' ? 'cash_paid' : 'network_paid';
        $updateInvoiceSql = "UPDATE invoices SET {$column} = GREATEST({$column} - ?, 0) WHERE id = ?";
        $updateInvoiceParams = [(float) $payment['amount'], (int) $payment['invoice_id']];
        if (table_has_tenant($pdo, 'invoices')) {
            $updateInvoiceSql .= " AND tenant_id = ?";
            $updateInvoiceParams[] = $tenantId;
        }
        $updateInvoice = $pdo->prepare($updateInvoiceSql);
        $updateInvoice->execute($updateInvoiceParams);

        $updatePaymentSql = "UPDATE customer_payments SET is_void = 1, void_reason = ?, voided_at = NOW(), voided_by = ? WHERE id = ?";
        $updatePaymentParams = [$reason, $voidedBy, $paymentId];
        if (table_has_tenant($pdo, 'customer_payments')) {
            $updatePaymentSql .= " AND tenant_id = ?";
            $updatePaymentParams[] = $tenantId;
        }
        $updatePayment = $pdo->prepare($updatePaymentSql);
        $updatePayment->execute($updatePaymentParams);

        if (table_exists($pdo, 'receipt_vouchers')) {
            $voucherSql = "UPDATE receipt_vouchers SET is_void = 1, void_reason = ?, voided_at = NOW(), voided_by = ? WHERE invoice_id = ? AND amount = ? AND COALESCE(is_void, 0) = 0";
            $voucherParams = [$reason, $voidedBy, (int) $payment['invoice_id'], (float) $payment['amount']];
            if (table_has_tenant($pdo, 'receipt_vouchers')) {
                $voucherSql .= " AND tenant_id = ?";
                $voucherParams[] = $tenantId;
            }
            $voucherStmt = $pdo->prepare($voucherSql);
            $voucherStmt->execute($voucherParams);
        }

        $updatedInvoice = recalculate_invoice_balance($pdo, (int) $payment['invoice_id'], $tenantId);

        create_journal_entry($pdo, [
            'tenant_id' => $tenantId,
            'entry_date' => date('Y-m-d H:i:s'),
            'reference_type' => 'customer_payment_reverse',
            'reference_id' => $paymentId,
            'description' => 'عكس سداد عميل عن الفاتورة ' . $payment['invoice_number'],
            'created_by' => $voidedBy,
        ], [
            ['account_code' => '1100', 'debit' => (float) $payment['amount'], 'credit' => 0, 'description' => 'إثبات ذمة العميل'],
            ['account_code' => $payment['payment_method'] === 'cash' ? '1000' : '1010', 'debit' => 0, 'credit' => (float) $payment['amount'], 'description' => 'تسوية الحصيل'],
        ]);

        $pdo->commit();

        audit_event($pdo, 'customer_payment_reverse', 'عكس دفعة على الفاتورة: ' . $payment['invoice_number'], [
            'module' => 'invoices',
            'entity_type' => 'customer_payment',
            'entity_id' => $paymentId,
            'reason' => $reason,
            'before_data' => [
                'invoice_id' => (int) $payment['invoice_id'],
                'invoice_number' => $payment['invoice_number'],
                'amount' => (float) $payment['amount'],
                'payment_method' => $payment['payment_method'],
                'is_void' => (int) ($payment['is_void'] ?? 0),
            ],
            'after_data' => [
                'invoice_id' => (int) $payment['invoice_id'],
                'is_void' => 1,
                'remaining_credit' => $updatedInvoice['remaining_credit'] ?? null,
            ],
        ]);
        return ['invoice_id' => (int) $payment['invoice_id'], 'invoice_number' => $payment['invoice_number'], 'remaining_credit' => $updatedInvoice['remaining_credit']];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function reverse_supplier_payment_transaction(PDO $pdo, int $paymentId, string $reason, int $voidedBy): array
{
    $tenantId = tenant_runtime_id();
    $pdo->beginTransaction();
    try {
        $paymentSql = "SELECT sp.*, p.purchase_number FROM supplier_payments sp INNER JOIN purchases p ON p.id = sp.purchase_id WHERE sp.id = ?";
        $paymentParams = [$paymentId];
        if (table_has_tenant($pdo, 'supplier_payments')) {
            $paymentSql .= " AND sp.tenant_id = ?";
            $paymentParams[] = $tenantId;
        }
        if (table_has_tenant($pdo, 'purchases')) {
            $paymentSql .= " AND p.tenant_id = ?";
            $paymentParams[] = $tenantId;
        }
        $paymentSql .= " FOR UPDATE";
        $stmt = $pdo->prepare($paymentSql);
        $stmt->execute($paymentParams);
        $payment = $stmt->fetch();
        if (!$payment) {
            throw new RuntimeException('الدفعة غير موجودة.');
        }
        if ((int) ($payment['is_void'] ?? 0) === 1) {
            throw new RuntimeException('تم عكس هذه الدفعة مسبقًا.');
        }

        $column = $payment['payment_method'] === 'cash' ? 'cash_paid' : 'network_paid';
        $updatePurchaseSql = "UPDATE purchases SET {$column} = GREATEST({$column} - ?, 0) WHERE id = ?";
        $updatePurchaseParams = [(float) $payment['amount'], (int) $payment['purchase_id']];
        if (table_has_tenant($pdo, 'purchases')) {
            $updatePurchaseSql .= " AND tenant_id = ?";
            $updatePurchaseParams[] = $tenantId;
        }
        $updatePurchase = $pdo->prepare($updatePurchaseSql);
        $updatePurchase->execute($updatePurchaseParams);

        $updatePaymentSql = "UPDATE supplier_payments SET is_void = 1, void_reason = ?, voided_at = NOW(), voided_by = ? WHERE id = ?";
        $updatePaymentParams = [$reason, $voidedBy, $paymentId];
        if (table_has_tenant($pdo, 'supplier_payments')) {
            $updatePaymentSql .= " AND tenant_id = ?";
            $updatePaymentParams[] = $tenantId;
        }
        $updatePayment = $pdo->prepare($updatePaymentSql);
        $updatePayment->execute($updatePaymentParams);

        if (table_exists($pdo, 'payment_vouchers')) {
            $voucherSql = "UPDATE payment_vouchers SET is_void = 1, void_reason = ?, voided_at = NOW(), voided_by = ? WHERE supplier_payment_id = ? AND COALESCE(is_void, 0) = 0";
            $voucherParams = [$reason, $voidedBy, $paymentId];
            if (table_has_tenant($pdo, 'payment_vouchers')) {
                $voucherSql .= " AND tenant_id = ?";
                $voucherParams[] = $tenantId;
            }
            $voucherStmt = $pdo->prepare($voucherSql);
            $voucherStmt->execute($voucherParams);
        }

        $updatedPurchase = recalculate_purchase_balance($pdo, (int) $payment['purchase_id'], $tenantId);

        create_journal_entry($pdo, [
            'tenant_id' => $tenantId,
            'entry_date' => date('Y-m-d H:i:s'),
            'reference_type' => 'supplier_payment_reverse',
            'reference_id' => $paymentId,
            'description' => 'عكس سداد مورد عن الشراء ' . $payment['purchase_number'],
            'created_by' => $voidedBy,
        ], [
            ['account_code' => $payment['payment_method'] === 'cash' ? '1000' : '1010', 'debit' => (float) $payment['amount'], 'credit' => 0, 'description' => 'استرجاع مبلغ السداد'],
            ['account_code' => '2100', 'debit' => 0, 'credit' => (float) $payment['amount'], 'description' => 'إعادة ذمة للمورد'],
        ]);

        $pdo->commit();

        audit_event($pdo, 'supplier_payment_reverse', 'عكس دفعة مورد: ' . $payment['purchase_number'], [
            'module' => 'purchases',
            'entity_type' => 'supplier_payment',
            'entity_id' => $paymentId,
            'reason' => $reason,
            'before_data' => [
                'purchase_id' => (int) $payment['purchase_id'],
                'purchase_number' => $payment['purchase_number'],
                'amount' => (float) $payment['amount'],
                'payment_method' => $payment['payment_method'],
                'is_void' => (int) ($payment['is_void'] ?? 0),
            ],
            'after_data' => [
                'purchase_id' => (int) $payment['purchase_id'],
                'is_void' => 1,
                'remaining_amount' => $updatedPurchase['remaining_amount'] ?? null,
            ],
        ]);
        return ['purchase_id' => (int) $payment['purchase_id'], 'purchase_number' => $payment['purchase_number'], 'remaining_amount' => $updatedPurchase['remaining_amount']];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function void_invoice_transaction(PDO $pdo, int $invoiceId, string $reason, int $voidedBy, ?int $tenantId = null): array
{
    $tenantId = tenant_runtime_id($tenantId);
    $pdo->beginTransaction();
    try {
        $invoiceSql = "SELECT * FROM invoices WHERE id = ?";
        $invoiceParams = [$invoiceId];
        if (table_has_tenant($pdo, 'invoices')) {
            $invoiceSql .= " AND tenant_id = ?";
            $invoiceParams[] = $tenantId;
        }
        $invoiceSql .= " FOR UPDATE";
        $stmt = $pdo->prepare($invoiceSql);
        $stmt->execute($invoiceParams);
        $invoice = $stmt->fetch();
        if (!$invoice) {
            throw new RuntimeException('تعذر مطابقة الفاتورة.');
        }
        if ((int) ($invoice['is_void'] ?? 0) === 1) {
            throw new RuntimeException('الفاتورة ملغاة مسبقًا.');
        }

        $checkPaymentsSql = "SELECT COUNT(*) FROM customer_payments WHERE invoice_id = ? AND COALESCE(is_void, 0) = 0";
        $checkPaymentsParams = [$invoiceId];
        if (table_has_tenant($pdo, 'customer_payments')) {
            $checkPaymentsSql .= " AND tenant_id = ?";
            $checkPaymentsParams[] = $tenantId;
        }
        $checkPayments = $pdo->prepare($checkPaymentsSql);
        $checkPayments->execute($checkPaymentsParams);
        if ((int) $checkPayments->fetchColumn() > 0) {
            throw new RuntimeException('لا يمكن إلغاء فاتورة عليها دفعات سداد. اعكس الدفعات أولاً.');
        }

        $itemsSql = "SELECT item_type, total_price FROM invoice_items WHERE invoice_id = ?";
        $itemsParams = [$invoiceId];
        if (table_has_tenant($pdo, 'invoice_items')) {
            $itemsSql .= " AND tenant_id = ?";
            $itemsParams[] = $tenantId;
        }
        $itemsStmt = $pdo->prepare($itemsSql);
        $itemsStmt->execute($itemsParams);
        $serviceRevenue = 0.0;
        $productRevenue = 0.0;
        foreach ($itemsStmt->fetchAll() as $item) {
            if (($item['item_type'] ?? '') === 'service') {
                $serviceRevenue += (float) $item['total_price'];
            } else {
                $productRevenue += (float) $item['total_price'];
            }
        }

        // Reverse the original invoice entry line by line so the reversal always balances,
        // including invoices that carried a discount.
        $origStmt = $pdo->prepare("SELECT je.id AS entry_id, a.account_code, jel.debit, jel.credit FROM journal_entries je JOIN journal_entry_lines jel ON jel.journal_entry_id = je.id JOIN accounts a ON a.id = jel.account_id WHERE je.reference_type = 'invoice' AND je.reference_id = ? AND je.tenant_id = ? AND je.reversal_of_entry_id IS NULL ORDER BY je.id, jel.id");
        $origStmt->execute([$invoiceId, $tenantId]);
        $origLines = $origStmt->fetchAll(PDO::FETCH_ASSOC);
        $reversalOf = null;
        if ($origLines) {
            $reversalLines = [];
            foreach ($origLines as $origLine) {
                $reversalLines[] = ['account_code' => $origLine['account_code'], 'debit' => (float) $origLine['credit'], 'credit' => (float) $origLine['debit'], 'description' => 'عكس قيد الفاتورة'];
            }
            $reversalOf = (int) $origLines[0]['entry_id'];
        } else {
            // No original entry found (legacy data): rebuild it from the invoice, net of the discount.
            $legacyDiscount = (float) ($invoice['discount'] ?? 0);
            $legacyVat = column_exists($pdo, 'invoices', 'vat_amount') ? (float) ($invoice['vat_amount'] ?? 0) : 0.0;
            $discountOnServices = min($legacyDiscount, $serviceRevenue);
            $reversalLines = [
                ['account_code' => '4000', 'debit' => round($serviceRevenue - $discountOnServices, 2), 'credit' => 0, 'description' => 'إيراد الخدمات'],
                ['account_code' => '4010', 'debit' => round($productRevenue - ($legacyDiscount - $discountOnServices), 2), 'credit' => 0, 'description' => 'إيراد المنتجات'],
                ['account_code' => '2300', 'debit' => $legacyVat, 'credit' => 0, 'description' => 'عكس ضريبة القيمة المضافة'],
                ['account_code' => '1000', 'debit' => 0, 'credit' => (float) $invoice['cash_paid'], 'description' => 'تحصيل نقدي'],
                ['account_code' => '1010', 'debit' => 0, 'credit' => (float) $invoice['network_paid'], 'description' => 'تحصيل شبكي'],
                ['account_code' => '1100', 'debit' => 0, 'credit' => (float) $invoice['remaining_credit'], 'description' => 'ذمة العميل'],
            ];
        }
        create_journal_entry($pdo, [
            'tenant_id' => $tenantId,
            'entry_date' => date('Y-m-d H:i:s'),
            'reference_type' => 'invoice_void',
            'reference_id' => $invoiceId,
            'description' => 'إلغاء فاتورة ' . $invoice['invoice_number'],
            'created_by' => $voidedBy,
            'reversal_of_entry_id' => $reversalOf,
        ], $reversalLines);

        $updateSql = "UPDATE invoices SET is_void = 1, void_reason = ?, voided_at = NOW(), voided_by = ?, credit_amount = 0, remaining_credit = 0 WHERE id = ?";
        $updateParams = [$reason, $voidedBy, $invoiceId];
        if (table_has_tenant($pdo, 'invoices')) {
            $updateSql .= " AND tenant_id = ?";
            $updateParams[] = $tenantId;
        }
        $update = $pdo->prepare($updateSql);
        $update->execute($updateParams);

        if (table_exists($pdo, 'employee_commissions')) {
            $commSql = "UPDATE employee_commissions SET is_void = 1, void_reason = ?, voided_at = NOW(), voided_by = ? WHERE invoice_id = ? AND COALESCE(is_void, 0) = 0";
            $commParams = [$reason, $voidedBy, $invoiceId];
            if (table_has_tenant($pdo, 'employee_commissions')) {
                $commSql .= " AND tenant_id = ?";
                $commParams[] = $tenantId;
            }
            $commStmt = $pdo->prepare($commSql);
            $commStmt->execute($commParams);
        }

        $creditSql = "UPDATE customers c SET total_credit = (SELECT COALESCE(SUM(i.remaining_credit),0) FROM invoices i WHERE i.customer_id = c.id AND COALESCE(i.is_void, 0) = 0";
        $creditParams = [];
        if (table_has_tenant($pdo, 'invoices')) {
            $creditSql .= " AND i.tenant_id = ?";
            $creditParams[] = $tenantId;
        }
        $creditSql .= ") WHERE c.id = ?";
        $creditParams[] = (int) $invoice['customer_id'];
        if (table_has_tenant($pdo, 'customers')) {
            $creditSql .= " AND c.tenant_id = ?";
            $creditParams[] = $tenantId;
        }
        $creditStmt = $pdo->prepare($creditSql);
        $creditStmt->execute($creditParams);

        $pdo->commit();

        audit_event($pdo, 'invoice_void', 'إلغاء فاتورة: ' . $invoice['invoice_number'], [
            'module' => 'invoices',
            'entity_type' => 'invoice',
            'entity_id' => $invoiceId,
            'reason' => $reason,
            'before_data' => [
                'invoice_number' => $invoice['invoice_number'],
                'cash_paid' => (float) $invoice['cash_paid'],
                'network_paid' => (float) $invoice['network_paid'],
                'remaining_credit' => (float) $invoice['remaining_credit'],
                'status' => $invoice['status'] ?? null,
                'total_amount' => (float) $invoice['total_amount'],
                'is_void' => (int) ($invoice['is_void'] ?? 0),
            ],
            'after_data' => [
                'invoice_number' => $invoice['invoice_number'],
                'is_void' => 1,
                'remaining_credit' => 0,
            ],
        ]);
        return ['invoice_number' => $invoice['invoice_number']];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function void_purchase_transaction(PDO $pdo, int $purchaseId, string $reason, int $voidedBy): array
{
    $tenantId = tenant_runtime_id();
    $pdo->beginTransaction();
    try {
        $purchaseSql = "SELECT * FROM purchases WHERE id = ?";
        $purchaseParams = [$purchaseId];
        if (table_has_tenant($pdo, 'purchases')) {
            $purchaseSql .= " AND tenant_id = ?";
            $purchaseParams[] = $tenantId;
        }
        $purchaseSql .= " FOR UPDATE";
        $stmt = $pdo->prepare($purchaseSql);
        $stmt->execute($purchaseParams);
        $purchase = $stmt->fetch();
        if (!$purchase) {
            throw new RuntimeException('فاتورة الشراء غير موجودة.');
        }
        if ((int) ($purchase['is_void'] ?? 0) === 1) {
            throw new RuntimeException('تم إلغاء فاتورة الشراء مسبقًا.');
        }

        $checkPaymentsSql = "SELECT COUNT(*) FROM supplier_payments WHERE purchase_id = ? AND COALESCE(is_void, 0) = 0";
        $checkPaymentsParams = [$purchaseId];
        if (table_has_tenant($pdo, 'supplier_payments')) {
            $checkPaymentsSql .= " AND tenant_id = ?";
            $checkPaymentsParams[] = $tenantId;
        }
        $checkPayments = $pdo->prepare($checkPaymentsSql);
        $checkPayments->execute($checkPaymentsParams);
        if ((int) $checkPayments->fetchColumn() > 0) {
            throw new RuntimeException('لا يمكن إلغاء فاتورة الشراء قبل عكس جميع دفعات المورد المرتبطة بها.');
        }

        $itemsSql = "SELECT * FROM purchase_items WHERE purchase_id = ?";
        $itemsParams = [$purchaseId];
        if (table_has_tenant($pdo, 'purchase_items')) {
            $itemsSql .= " AND tenant_id = ?";
            $itemsParams[] = $tenantId;
        }
        $itemsStmt = $pdo->prepare($itemsSql);
        $itemsStmt->execute($itemsParams);
        $items = $itemsStmt->fetchAll();

        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $quantity = (float) ($item['quantity'] ?? 0);
            if ($productId > 0 && $quantity > 0) {
                $stockSql = "SELECT current_stock FROM products WHERE id = ?";
                $stockParams = [$productId];
                if (table_has_tenant($pdo, 'products')) {
                    $stockSql .= " AND tenant_id = ?";
                    $stockParams[] = $tenantId;
                }
                $stockSql .= " FOR UPDATE";
                $stockStmt = $pdo->prepare($stockSql);
                $stockStmt->execute($stockParams);
                $currentStock = (float) $stockStmt->fetchColumn();
                if ($currentStock < $quantity) {
                    throw new RuntimeException('لا يمكن إلغاء فاتورة الشراء لأن المخزون الحالي لا يكفي لعكس الكميات المضافة.');
                }
                $updateProductSql = "UPDATE products SET current_stock = current_stock - ? WHERE id = ?";
                $updateProductParams = [$quantity, $productId];
                if (table_has_tenant($pdo, 'products')) {
                    $updateProductSql .= " AND tenant_id = ?";
                    $updateProductParams[] = $tenantId;
                }
                $updateProduct = $pdo->prepare($updateProductSql);
                $updateProduct->execute($updateProductParams);
                if (table_exists($pdo, 'stock_movements')) {
                    if (table_has_tenant($pdo, 'stock_movements')) {
                        $movementStmt = $pdo->prepare("INSERT INTO stock_movements (tenant_id, product_id, movement_type, quantity, unit_cost, reference_type, reference_id, notes, created_by) VALUES (?, ?, 'out', ?, ?, 'purchase_void', ?, ?, ?)");
                        $movementStmt->execute([$tenantId, $productId, $quantity, (float) ($item['unit_cost'] ?? 0), $purchaseId, 'عكس شراء رقم ' . $purchase['purchase_number'], $voidedBy]);
                    } else {
                        $movementStmt = $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, unit_cost, reference_type, reference_id, notes, created_by) VALUES (?, 'out', ?, ?, 'purchase_void', ?, ?, ?)");
                        $movementStmt->execute([$productId, $quantity, (float) ($item['unit_cost'] ?? 0), $purchaseId, 'عكس شراء رقم ' . $purchase['purchase_number'], $voidedBy]);
                    }
                }
            }
        }

        create_journal_entry($pdo, [
            'tenant_id' => $tenantId,
            'entry_date' => date('Y-m-d H:i:s'),
            'reference_type' => 'purchase_void',
            'reference_id' => $purchaseId,
            'description' => 'إلغاء فاتورة شراء ' . $purchase['purchase_number'],
            'created_by' => $voidedBy,
        ], [
            ['account_code' => '1000', 'debit' => (float) $purchase['cash_paid'], 'credit' => 0, 'description' => 'استرجاع دفعة نقدية'],
            ['account_code' => '1010', 'debit' => (float) $purchase['network_paid'], 'credit' => 0, 'description' => 'استرجاع دفعة شبكة'],
            ['account_code' => '2100', 'debit' => (float) $purchase['remaining_amount'], 'credit' => 0, 'description' => 'إلغاء ذمة المورد'],
            ['account_code' => '1200', 'debit' => 0, 'credit' => (float) $purchase['total_amount'], 'description' => 'عكس دخول المخزون'],
        ]);

        $updateSql = "UPDATE purchases SET is_void = 1, void_reason = ?, voided_at = NOW(), voided_by = ?, remaining_amount = 0 WHERE id = ?";
        $updateParams = [$reason, $voidedBy, $purchaseId];
        if (table_has_tenant($pdo, 'purchases')) {
            $updateSql .= " AND tenant_id = ?";
            $updateParams[] = $tenantId;
        }
        $update = $pdo->prepare($updateSql);
        $update->execute($updateParams);

        $pdo->commit();

        audit_event($pdo, 'purchase_void', 'إلغاء شراء: ' . $purchase['purchase_number'], [
            'module' => 'purchases',
            'entity_type' => 'purchase',
            'entity_id' => $purchaseId,
            'reason' => $reason,
            'before_data' => [
                'purchase_number' => $purchase['purchase_number'],
                'cash_paid' => (float) $purchase['cash_paid'],
                'network_paid' => (float) $purchase['network_paid'],
                'remaining_amount' => (float) $purchase['remaining_amount'],
                'total_amount' => (float) $purchase['total_amount'],
                'is_void' => (int) ($purchase['is_void'] ?? 0),
            ],
            'after_data' => [
                'purchase_number' => $purchase['purchase_number'],
                'is_void' => 1,
                'remaining_amount' => 0,
            ],
        ]);
        return ['purchase_number' => $purchase['purchase_number']];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}


function record_inventory_issue(PDO $pdo, array $payload): array
{
    if (!table_exists($pdo, 'inventory_issues') || !table_exists($pdo, 'inventory_issue_items')) {
        throw new RuntimeException('جدول صرف المخزون غير موجود. نفذ ملف التحديث أولاً.');
    }

    $tenantId = tenant_runtime_id($payload['tenant_id'] ?? null);
    $issueDate = $payload['issue_date'] ?? date('Y-m-d');
    $notes = trim((string) ($payload['notes'] ?? ''));
    $createdBy = (int) ($payload['created_by'] ?? 0);
    $items = $payload['items'] ?? [];

    if (empty($items) || !is_array($items)) {
        throw new InvalidArgumentException('يجب إضافة صنف واحد على الأقل إلى طلب الصرف المخزني.');
    }

    $pdo->beginTransaction();

    try {
        $issueNumber = generate_inventory_issue_number($pdo);
        if (table_has_tenant($pdo, 'inventory_issues')) {
            $issueStmt = $pdo->prepare("INSERT INTO inventory_issues (tenant_id, issue_number, issue_date, notes, created_by) VALUES (?, ?, ?, ?, ?)");
            $issueStmt->execute([$tenantId, $issueNumber, $issueDate, $notes ?: null, $createdBy]);
        } else {
            $issueStmt = $pdo->prepare("INSERT INTO inventory_issues (issue_number, issue_date, notes, created_by) VALUES (?, ?, ?, ?)");
            $issueStmt->execute([$issueNumber, $issueDate, $notes ?: null, $createdBy]);
        }
        $issueId = (int) $pdo->lastInsertId();

        if (table_has_tenant($pdo, 'inventory_issue_items')) {
            $itemStmt = $pdo->prepare("INSERT INTO inventory_issue_items (tenant_id, issue_id, product_id, quantity, unit_cost, total_cost, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
        } else {
            $itemStmt = $pdo->prepare("INSERT INTO inventory_issue_items (issue_id, product_id, quantity, unit_cost, total_cost, notes) VALUES (?, ?, ?, ?, ?, ?)");
        }
        $productSql = "SELECT id, name, current_stock, consumption_stock, avg_cost FROM products WHERE id = ?";
        if (table_has_tenant($pdo, 'products')) { $productSql .= " AND tenant_id = ?"; }
        $productSql .= " FOR UPDATE";
        $productStmt = $pdo->prepare($productSql);
        $updateProductSql = "UPDATE products SET current_stock = current_stock - ?, consumption_stock = consumption_stock + ? WHERE id = ?";
        if (table_has_tenant($pdo, 'products')) { $updateProductSql .= " AND tenant_id = ?"; }
        $updateProductStmt = $pdo->prepare($updateProductSql);
        $movementStmt = table_exists($pdo, 'stock_movements')
            ? (table_has_tenant($pdo, 'stock_movements')
                ? $pdo->prepare("INSERT INTO stock_movements (tenant_id, product_id, movement_type, quantity, unit_cost, reference_type, reference_id, notes, created_by) VALUES (?, ?, 'out', ?, ?, 'inventory_issue', ?, ?, ?)")
                : $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, unit_cost, reference_type, reference_id, notes, created_by) VALUES (?, 'out', ?, ?, 'inventory_issue', ?, ?, ?)"))
            : null;

        $totalCost = 0.0;

        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $quantity = round((float) ($item['quantity'] ?? 0), 3);
            $itemNotes = trim((string) ($item['notes'] ?? ''));

            if ($productId <= 0 || $quantity <= 0) {
                throw new InvalidArgumentException('بيانات أحد عناصر الصرف المخزني غير صالحة.');
            }

            if (!entity_belongs_to_tenant($pdo, 'products', $productId, $tenantId)) { throw new InvalidArgumentException('أحد المنتجات لا يتبع المؤسسة الحالية.'); }
            $productParams = [$productId];
            if (table_has_tenant($pdo, 'products')) { $productParams[] = $tenantId; }
            $productStmt->execute($productParams);
            $product = $productStmt->fetch();
            if (!$product) {
                throw new RuntimeException('الصنف المحدد غير موجود.');
            }

            if ((float) $product['current_stock'] < $quantity) {
                throw new RuntimeException('المخزون الحالي غير كافٍ لصرف الكمية المطلوبة من الصنف: ' . $product['name']);
            }

            $unitCost = round((float) $product['avg_cost'], 2);
            $lineTotal = round($quantity * $unitCost, 2);
            $totalCost += $lineTotal;

            if (table_has_tenant($pdo, 'inventory_issue_items')) {
                $itemStmt->execute([$tenantId, $issueId, $productId, $quantity, $unitCost, $lineTotal, $itemNotes ?: null]);
            } else {
                $itemStmt->execute([$issueId, $productId, $quantity, $unitCost, $lineTotal, $itemNotes ?: null]);
            }
            $updateParams = [$quantity, $quantity, $productId];
            if (table_has_tenant($pdo, 'products')) { $updateParams[] = $tenantId; }
            $updateProductStmt->execute($updateParams);

            if ($movementStmt) {
                if (table_has_tenant($pdo, 'stock_movements')) {
                    $movementStmt->execute([
                        $tenantId,
                        $productId,
                        $quantity,
                        $unitCost,
                        $issueId,
                        'صرف من المخزن الرئيسي إلى مخزن الاستهلاك - ' . $issueNumber,
                        $createdBy,
                    ]);
                } else {
                    $movementStmt->execute([
                        $productId,
                        $quantity,
                        $unitCost,
                        $issueId,
                        'صرف من المخزن الرئيسي إلى مخزن الاستهلاك - ' . $issueNumber,
                        $createdBy,
                    ]);
                }
            }
        }

        if ($totalCost > 0) {
            create_journal_entry($pdo, [
                'tenant_id' => $tenantId,
                'entry_date' => $issueDate . ' 12:00:00',
                'reference_type' => 'inventory_issue',
                'reference_id' => $issueId,
                'description' => 'إثبات صرف مخزني رقم ' . $issueNumber,
                'created_by' => $createdBy,
            ], [
                ['account_code' => '5000', 'debit' => $totalCost, 'credit' => 0, 'description' => 'إثبات تكلفة المواد المستهلكة'],
                ['account_code' => '1200', 'debit' => 0, 'credit' => $totalCost, 'description' => 'إخراج المواد من المخزون'],
            ]);
        }

        $pdo->commit();
        audit_event($pdo, 'inventory_issue_add', 'Inventory issue created: ' . $issueNumber, [
            'module' => 'inventory',
            'entity_type' => 'inventory_issue',
            'entity_id' => $issueId,
            'reason' => 'create_inventory_issue',
            'before_data' => [
                'issue_date' => $issueDate,
                'total_cost' => $totalCost,
                'created_by' => $createdBy,
            ],
            'after_data' => [
                'issue_id' => $issueId,
                'issue_number' => $issueNumber,
                'issue_date' => $issueDate,
                'total_cost' => $totalCost,
                'created_by' => $createdBy,
            ],
        ]);
        return ['issue_id' => $issueId, 'issue_number' => $issueNumber, 'total_cost' => $totalCost];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

