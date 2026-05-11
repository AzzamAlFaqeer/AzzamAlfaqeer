<?php

declare(strict_types=1);

function fiscal_schema_quote_ident(string $identifier): string
{
    if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identifier)) {
        throw new InvalidArgumentException('Invalid SQL identifier: ' . $identifier);
    }

    return '"' . $identifier . '"';
}

function fiscal_schema_table_exists(PDO $pdo, string $schemaName, string $tableName): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = ? AND table_name = ?
    ");
    $stmt->execute([$schemaName, $tableName]);
    return (int) $stmt->fetchColumn() > 0;
}

function fiscal_schema_column_exists(PDO $pdo, string $schemaName, string $tableName, string $columnName): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.columns
        WHERE table_schema = ? AND table_name = ? AND column_name = ?
    ");
    $stmt->execute([$schemaName, $tableName, $columnName]);
    return (int) $stmt->fetchColumn() > 0;
}

function fiscal_schema_registry_exists(PDO $pdo): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = 'public' AND table_name = 'tenant_fiscal_schemas'
    ");
    $stmt->execute();
    return (int) $stmt->fetchColumn() > 0;
}

function fiscal_schema_ensure_registry(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS public.tenant_fiscal_schemas (
            id BIGSERIAL PRIMARY KEY,
            tenant_id INTEGER NOT NULL,
            fiscal_year INTEGER NOT NULL,
            schema_name VARCHAR(80) NOT NULL,
            source_schema VARCHAR(80) NOT NULL DEFAULT 'public',
            status VARCHAR(20) NOT NULL DEFAULT 'ready',
            is_active BOOLEAN NOT NULL DEFAULT false,
            closing_batch_id BIGINT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            activated_at TIMESTAMP NULL,
            UNIQUE (tenant_id, fiscal_year),
            UNIQUE (schema_name),
            CONSTRAINT chk_tenant_fiscal_schemas_status CHECK (status IN ('ready', 'archived', 'failed'))
        )
    ");
}

function fiscal_schema_name_for_year(int $tenantId, int $fiscalYear): string
{
    $tenantId = max(1, $tenantId);
    $fiscalYear = max(2000, $fiscalYear);
    return 'fy_t' . $tenantId . '_' . $fiscalYear;
}

function fiscal_schema_read_start_month(PDO $pdo, int $tenantId): int
{
    if (!fiscal_schema_table_exists($pdo, 'public', 'institution_settings')) {
        return 1;
    }

    $stmt = $pdo->prepare("
        SELECT fiscal_year_start_month
        FROM public.institution_settings
        WHERE tenant_id = ?
        ORDER BY id ASC
        LIMIT 1
    ");
    $stmt->execute([$tenantId]);
    $startMonth = (int) $stmt->fetchColumn();
    return ($startMonth >= 1 && $startMonth <= 12) ? $startMonth : 1;
}

function fiscal_schema_current_fiscal_year(PDO $pdo, int $tenantId): int
{
    $startMonth = fiscal_schema_read_start_month($pdo, $tenantId);
    $month = (int) gmdate('n');
    $year = (int) gmdate('Y');
    return $month >= $startMonth ? $year : ($year - 1);
}

function fiscal_schema_set_search_path(PDO $pdo, string $schemaName): void
{
    $quotedSchema = fiscal_schema_quote_ident($schemaName);
    $pdo->exec("SET search_path TO {$quotedSchema}, public");
}

function fiscal_schema_activate_for_runtime(PDO $pdo, int $tenantId): ?string
{
    if (!fiscal_schema_registry_exists($pdo)) {
        $pdo->exec('SET search_path TO public');
        return null;
    }

    $fiscalYear = fiscal_schema_current_fiscal_year($pdo, $tenantId);
    $stmt = $pdo->prepare("
        SELECT schema_name
        FROM public.tenant_fiscal_schemas
        WHERE tenant_id = ? AND fiscal_year = ? AND status = 'ready' AND is_active = true
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->execute([$tenantId, $fiscalYear]);
    $schemaName = trim((string) $stmt->fetchColumn());

    if ($schemaName === '') {
        $pdo->exec('SET search_path TO public');
        return null;
    }

    if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $schemaName)) {
        $pdo->exec('SET search_path TO public');
        return null;
    }

    if (!fiscal_schema_table_exists($pdo, $schemaName, 'users')) {
        $pdo->exec('SET search_path TO public');
        return null;
    }

    fiscal_schema_set_search_path($pdo, $schemaName);
    return $schemaName;
}

function fiscal_schema_activate_for_year(PDO $pdo, int $tenantId, int $fiscalYear): ?string
{
    if (!fiscal_schema_registry_exists($pdo)) {
        $pdo->exec('SET search_path TO public');
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT schema_name
        FROM public.tenant_fiscal_schemas
        WHERE tenant_id = ? AND fiscal_year = ? AND status = 'ready'
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->execute([$tenantId, $fiscalYear]);
    $schemaName = trim((string) $stmt->fetchColumn());

    if ($schemaName === '' || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $schemaName)) {
        $pdo->exec('SET search_path TO public');
        return null;
    }

    if (!fiscal_schema_table_exists($pdo, $schemaName, 'users')) {
        $pdo->exec('SET search_path TO public');
        return null;
    }

    fiscal_schema_set_search_path($pdo, $schemaName);
    return $schemaName;
}

function fiscal_schema_master_copy_tables(): array
{
    return [
        'tenants',
        'platform_tenants',
        'employees',
        'users',
        'user_permissions',
        'institution_settings',
        'departments',
        'services',
        'suppliers',
        'products',
        'expense_categories',
        'customers',
        'customer_cars',
        'accounts',
        'cost_centers',
        'branches',
        'cash_accounts',
        'accounting_periods',
    ];
}

function fiscal_schema_copy_tenant_rows(PDO $pdo, string $sourceSchema, string $targetSchema, string $tableName, int $tenantId): void
{
    $src = fiscal_schema_quote_ident($sourceSchema) . '.' . fiscal_schema_quote_ident($tableName);
    $dst = fiscal_schema_quote_ident($targetSchema) . '.' . fiscal_schema_quote_ident($tableName);

    if (!fiscal_schema_column_exists($pdo, $sourceSchema, $tableName, 'tenant_id')) {
        return;
    }

    $delete = $pdo->prepare("DELETE FROM {$dst} WHERE tenant_id = ?");
    $delete->execute([$tenantId]);

    $insert = $pdo->prepare("INSERT INTO {$dst} SELECT * FROM {$src} WHERE tenant_id = ?");
    $insert->execute([$tenantId]);
}

function fiscal_schema_copy_single_tenant_row(PDO $pdo, string $sourceSchema, string $targetSchema, string $tableName, int $tenantId): void
{
    $src = fiscal_schema_quote_ident($sourceSchema) . '.' . fiscal_schema_quote_ident($tableName);
    $dst = fiscal_schema_quote_ident($targetSchema) . '.' . fiscal_schema_quote_ident($tableName);

    $delete = $pdo->prepare("DELETE FROM {$dst} WHERE id = ?");
    $delete->execute([$tenantId]);

    $insert = $pdo->prepare("INSERT INTO {$dst} SELECT * FROM {$src} WHERE id = ?");
    $insert->execute([$tenantId]);
}

function fiscal_schema_clone_structure(PDO $pdo, string $sourceSchema, string $targetSchema): int
{
    $sourceStmt = $pdo->prepare("
        SELECT table_name
        FROM information_schema.tables
        WHERE table_schema = ? AND table_type = 'BASE TABLE'
        ORDER BY table_name ASC
    ");
    $sourceStmt->execute([$sourceSchema]);
    $tables = $sourceStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

    $createdCount = 0;
    $targetIdent = fiscal_schema_quote_ident($targetSchema);
    $sourceIdent = fiscal_schema_quote_ident($sourceSchema);

    $pdo->exec("CREATE SCHEMA IF NOT EXISTS {$targetIdent}");

    foreach ($tables as $tableNameRaw) {
        $tableName = (string) $tableNameRaw;
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $tableName)) {
            continue;
        }

        $tableIdent = fiscal_schema_quote_ident($tableName);
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS {$targetIdent}.{$tableIdent}
            (LIKE {$sourceIdent}.{$tableIdent} INCLUDING ALL)
        ");
        $createdCount++;
    }

    return $createdCount;
}

function fiscal_schema_rebind_serial_defaults(PDO $pdo, string $sourceSchema, string $targetSchema): int
{
    $stmt = $pdo->prepare("
        SELECT table_name, column_name
        FROM information_schema.columns
        WHERE table_schema = ?
          AND column_default LIKE 'nextval(%'
        ORDER BY table_name, ordinal_position
    ");
    $stmt->execute([$sourceSchema]);
    $serialColumns = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $updated = 0;
    foreach ($serialColumns as $row) {
        $tableName = (string) ($row['table_name'] ?? '');
        $columnName = (string) ($row['column_name'] ?? '');
        if ($tableName === '' || $columnName === '') {
            continue;
        }

        if (!fiscal_schema_table_exists($pdo, $targetSchema, $tableName)
            || !fiscal_schema_column_exists($pdo, $targetSchema, $tableName, $columnName)
        ) {
            continue;
        }

        $seqName = $tableName . '_' . $columnName . '_seq';
        $quotedTarget = fiscal_schema_quote_ident($targetSchema);
        $quotedTable = fiscal_schema_quote_ident($tableName);
        $quotedColumn = fiscal_schema_quote_ident($columnName);
        $quotedSeq = fiscal_schema_quote_ident($seqName);

        $pdo->exec("CREATE SEQUENCE IF NOT EXISTS {$quotedTarget}.{$quotedSeq}");
        $pdo->exec("ALTER SEQUENCE {$quotedTarget}.{$quotedSeq} OWNED BY {$quotedTarget}.{$quotedTable}.{$quotedColumn}");
        $pdo->exec("ALTER TABLE {$quotedTarget}.{$quotedTable} ALTER COLUMN {$quotedColumn} SET DEFAULT nextval('{$targetSchema}.{$seqName}'::regclass)");

        $maxStmt = $pdo->query("SELECT COALESCE(MAX({$quotedColumn}), 0) FROM {$quotedTarget}.{$quotedTable}");
        $maxValue = (int) $maxStmt->fetchColumn();

        if ($maxValue > 0) {
            $pdo->exec("SELECT setval('{$targetSchema}.{$seqName}'::regclass, {$maxValue}, true)");
        } else {
            $pdo->exec("SELECT setval('{$targetSchema}.{$seqName}'::regclass, 1, false)");
        }

        $updated++;
    }

    return $updated;
}

function fiscal_schema_copy_opening_entry(
    PDO $pdo,
    string $sourceSchema,
    string $targetSchema,
    int $tenantId,
    int $openingEntryId
): void {
    if ($openingEntryId <= 0) {
        return;
    }

    if (!fiscal_schema_table_exists($pdo, $sourceSchema, 'journal_entries')
        || !fiscal_schema_table_exists($pdo, $sourceSchema, 'journal_entry_lines')
        || !fiscal_schema_table_exists($pdo, $targetSchema, 'journal_entries')
        || !fiscal_schema_table_exists($pdo, $targetSchema, 'journal_entry_lines')
    ) {
        return;
    }

    $srcEntries = fiscal_schema_quote_ident($sourceSchema) . '.' . fiscal_schema_quote_ident('journal_entries');
    $srcLines = fiscal_schema_quote_ident($sourceSchema) . '.' . fiscal_schema_quote_ident('journal_entry_lines');
    $dstEntries = fiscal_schema_quote_ident($targetSchema) . '.' . fiscal_schema_quote_ident('journal_entries');
    $dstLines = fiscal_schema_quote_ident($targetSchema) . '.' . fiscal_schema_quote_ident('journal_entry_lines');

    $deleteLines = $pdo->prepare("DELETE FROM {$dstLines} WHERE tenant_id = ? AND journal_entry_id = ?");
    $deleteLines->execute([$tenantId, $openingEntryId]);

    $deleteEntry = $pdo->prepare("DELETE FROM {$dstEntries} WHERE tenant_id = ? AND id = ?");
    $deleteEntry->execute([$tenantId, $openingEntryId]);

    $insertEntry = $pdo->prepare("
        INSERT INTO {$dstEntries}
        SELECT * FROM {$srcEntries}
        WHERE tenant_id = ? AND id = ?
    ");
    $insertEntry->execute([$tenantId, $openingEntryId]);

    $insertLines = $pdo->prepare("
        INSERT INTO {$dstLines}
        SELECT * FROM {$srcLines}
        WHERE tenant_id = ? AND journal_entry_id = ?
    ");
    $insertLines->execute([$tenantId, $openingEntryId]);
}

function fiscal_schema_activate_mapping(
    PDO $pdo,
    int $tenantId,
    int $fiscalYear,
    string $schemaName,
    string $sourceSchema,
    ?int $closingBatchId = null
): void {
    fiscal_schema_ensure_registry($pdo);

    $deactivate = $pdo->prepare("
        UPDATE public.tenant_fiscal_schemas
        SET is_active = false
        WHERE tenant_id = ?
    ");
    $deactivate->execute([$tenantId]);

    $upsert = $pdo->prepare("
        INSERT INTO public.tenant_fiscal_schemas
            (tenant_id, fiscal_year, schema_name, source_schema, status, is_active, closing_batch_id, activated_at)
        VALUES (?, ?, ?, ?, 'ready', true, ?, NOW())
        ON CONFLICT (tenant_id, fiscal_year)
        DO UPDATE SET
            schema_name = EXCLUDED.schema_name,
            source_schema = EXCLUDED.source_schema,
            status = 'ready',
            is_active = true,
            closing_batch_id = EXCLUDED.closing_batch_id,
            activated_at = NOW()
    ");
    $upsert->execute([$tenantId, $fiscalYear, $schemaName, $sourceSchema, $closingBatchId]);
}

function fiscal_schema_provision_next_year(
    PDO $pdo,
    int $tenantId,
    int $fiscalYear,
    int $openingEntryId,
    ?int $closingBatchId = null
): array {
    $sourceSchema = (string) $pdo->query('SELECT current_schema()')->fetchColumn();
    if ($sourceSchema === '') {
        $sourceSchema = 'public';
    }

    $nextFiscalYear = $fiscalYear + 1;
    $targetSchema = fiscal_schema_name_for_year($tenantId, $nextFiscalYear);
    $createdTables = fiscal_schema_clone_structure($pdo, $sourceSchema, $targetSchema);

    foreach (fiscal_schema_master_copy_tables() as $tableName) {
        if (!fiscal_schema_table_exists($pdo, $sourceSchema, $tableName)
            || !fiscal_schema_table_exists($pdo, $targetSchema, $tableName)
        ) {
            continue;
        }

        if (in_array($tableName, ['tenants', 'platform_tenants'], true)) {
            fiscal_schema_copy_single_tenant_row($pdo, $sourceSchema, $targetSchema, $tableName, $tenantId);
            continue;
        }

        fiscal_schema_copy_tenant_rows($pdo, $sourceSchema, $targetSchema, $tableName, $tenantId);
    }

    fiscal_schema_copy_opening_entry($pdo, $sourceSchema, $targetSchema, $tenantId, $openingEntryId);
    $sequenceBindings = fiscal_schema_rebind_serial_defaults($pdo, $sourceSchema, $targetSchema);
    fiscal_schema_activate_mapping($pdo, $tenantId, $nextFiscalYear, $targetSchema, $sourceSchema, $closingBatchId);

    return [
        'source_schema' => $sourceSchema,
        'target_schema' => $targetSchema,
        'fiscal_year' => $nextFiscalYear,
        'created_tables' => $createdTables,
        'sequence_bindings' => $sequenceBindings,
        'opening_entry_id' => $openingEntryId,
        'activated' => true,
    ];
}
