<?php
require_once __DIR__ . '/legacy_backup_tools.php';

function backup_service_table_exists(PDO $pdo, string $tableName): bool
{
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM information_schema.tables
            WHERE table_schema = current_schema() AND table_name = ?
        ");
        $stmt->execute([$tableName]);
        return (int) $stmt->fetchColumn() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function backup_service_column_exists(PDO $pdo, string $tableName, string $columnName): bool
{
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM information_schema.columns
            WHERE table_schema = current_schema() AND table_name = ? AND column_name = ?
        ");
        $stmt->execute([$tableName, $columnName]);
        return (int) $stmt->fetchColumn() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function backup_column_exists(PDO $pdo, string $tableName, string $columnName): bool
{
    if (function_exists('column_exists')) {
        return column_exists($pdo, $tableName, $columnName);
    }

    return backup_service_column_exists($pdo, $tableName, $columnName);
}

function backup_current_tenant_id(): int
{
    return function_exists('current_tenant_id') ? current_tenant_id() : 1;
}

function backup_resolve_tenant_id(?int $tenantId = null): int
{
    $tenantId = (int) ($tenantId ?? 0);
    if ($tenantId > 0) {
        return $tenantId;
    }

    $current = backup_current_tenant_id();
    return $current > 0 ? $current : 1;
}

function backup_table_has_tenant(PDO $pdo, string $tableName): bool
{
    return backup_column_exists($pdo, $tableName, 'tenant_id');
}

function backup_multi_tenant_mode(PDO $pdo): bool
{
    if (function_exists('table_exists') && table_exists($pdo, 'tenants')) {
        return true;
    }

    return backup_table_has_tenant($pdo, 'institution_settings')
        || backup_table_has_tenant($pdo, 'system_backups')
        || backup_table_has_tenant($pdo, 'users');
}

function backup_restore_disabled(PDO $pdo): bool
{
    return backup_multi_tenant_mode($pdo);
}

function backup_restore_disabled_reason(): string
{
    return 'تم تعطيل الاستعادة الكاملة لأن النظام يعمل بوضع متعدد المؤسسات. استخدم الاستعادة المعزولة الخاصة بالمؤسسة فقط.';
}

function guard_backup_restore_allowed(PDO $pdo): void
{
    if (backup_restore_disabled($pdo)) {
        throw new RuntimeException(backup_restore_disabled_reason());
    }
}

function backup_storage_root(): string
{
    return backup_storage_root_for_tenant(backup_current_tenant_id());
}

function backup_storage_root_for_tenant(int $tenantId): string
{
    $tenantId = backup_resolve_tenant_id($tenantId);
    $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . 'tenant_' . $tenantId;
    if (!is_dir($path)) {
        mkdir($path, 0755, true);
    }

    return $path;
}

function backup_uploads_root(): string
{
    $tenantPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tenants' . DIRECTORY_SEPARATOR . backup_current_tenant_id();
    if (is_dir($tenantPath)) {
        return $tenantPath;
    }

    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
}

function backup_zip_available(): bool
{
    return class_exists('ZipArchive');
}

function backup_tar_available(): bool
{
    return class_exists('PharData');
}

function backup_archive_available(): bool
{
    return backup_zip_available() || backup_tar_available();
}

function backup_preferred_extension(): string
{
    return backup_zip_available() ? 'zip' : 'json';
}

function backup_normalize_path(string $path): string
{
    $path = trim($path);
    if ($path === '') {
        return '';
    }

    $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);

    return preg_replace('~' . preg_quote(DIRECTORY_SEPARATOR, '~') . '+~', DIRECTORY_SEPARATOR, $path) ?: $path;
}

function backup_path_is_absolute(string $path): bool
{
    return preg_match('~^(?:[A-Za-z]:[\\\\/]|/|\\\\)~', $path) === 1;
}

function backup_settings_defaults(): array
{
    return [
        'backup_schedule_enabled' => 0,
        'backup_frequency' => 'daily',
        'backup_time' => '02:00',
        'backup_day_of_week' => 6,
        'backup_day_of_month' => 1,
        'backup_include_uploads' => 1,
        'backup_retention_count' => 10,
        'backup_alert_enabled' => 1,
        'backup_alert_hours' => 30,
        'last_backup_at' => null,
        'last_backup_status' => null,
        'last_backup_message' => null,
    ];
}

function backup_settings_columns(): array
{
    return array_keys(backup_settings_defaults());
}

function ensure_backup_schema(PDO $pdo): void
{
    if (function_exists('table_exists') && !table_exists($pdo, 'institution_settings')) {
        return;
    }

    if (function_exists('table_exists') && !table_exists($pdo, 'system_backups')) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS system_backups (
                id BIGSERIAL PRIMARY KEY,
                tenant_id INTEGER DEFAULT NULL,
                backup_name VARCHAR(255) NOT NULL,
                backup_type VARCHAR(16) NOT NULL DEFAULT 'manual',
                file_path VARCHAR(255) NOT NULL,
                file_size BIGINT NOT NULL DEFAULT 0,
                checksum_sha1 CHAR(40) DEFAULT NULL,
                includes_uploads SMALLINT NOT NULL DEFAULT 1,
                status VARCHAR(30) NOT NULL DEFAULT 'ready',
                notes VARCHAR(255) DEFAULT NULL,
                created_by INTEGER DEFAULT NULL,
                restored_by INTEGER DEFAULT NULL,
                restored_at TIMESTAMP DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        ");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_system_backups_created_at ON system_backups (created_at)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_system_backups_type ON system_backups (backup_type)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_system_backups_tenant ON system_backups (tenant_id)");
    }
}

function ensure_backup_settings_row(PDO $pdo): void
{
    ensure_backup_schema($pdo);

    if (function_exists('table_exists') && !table_exists($pdo, 'institution_settings')) {
        return;
    }

    $defaults = backup_settings_defaults();
    $hasTenant = backup_table_has_tenant($pdo, 'institution_settings');

    try {
        if ($hasTenant) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM institution_settings WHERE tenant_id = ?');
            $stmt->execute([backup_current_tenant_id()]);
        } else {
            $stmt = $pdo->query('SELECT COUNT(*) FROM institution_settings');
        }

        if ((int) $stmt->fetchColumn() > 0) {
            return;
        }

        $columns = array_keys($defaults);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $columnList = implode(', ', $columns);
        if ($hasTenant) {
            $sql = 'INSERT INTO institution_settings (tenant_id, ' . $columnList . ') VALUES (?, ' . $placeholders . ')';
            $params = array_merge([backup_current_tenant_id()], array_values($defaults));
        } else {
            $sql = 'INSERT INTO institution_settings (' . $columnList . ') VALUES (' . $placeholders . ')';
            $params = array_values($defaults);
        }

        $pdo->prepare($sql)->execute($params);
    } catch (Throwable $e) {
        // Ignore bootstrap errors so the app can continue to load.
    }
}

function normalize_backup_settings(array $row): array
{
    $settings = backup_settings_defaults();
    foreach ($settings as $key => $defaultValue) {
        if (array_key_exists($key, $row)) {
            $settings[$key] = $row[$key];
        }
    }

    $settings['backup_schedule_enabled'] = (int) $settings['backup_schedule_enabled'];
    $settings['backup_include_uploads'] = (int) $settings['backup_include_uploads'];
    $settings['backup_retention_count'] = max(1, (int) $settings['backup_retention_count']);
    $settings['backup_alert_enabled'] = (int) $settings['backup_alert_enabled'];
    $settings['backup_alert_hours'] = max(1, (int) $settings['backup_alert_hours']);
    $settings['backup_day_of_week'] = max(0, min(6, (int) $settings['backup_day_of_week']));
    $settings['backup_day_of_month'] = max(1, min(28, (int) $settings['backup_day_of_month']));
    $settings['backup_time'] = preg_match('/^\d{2}:\d{2}$/', (string) $settings['backup_time']) ? (string) $settings['backup_time'] : '02:00';

    return $settings;
}

function get_backup_settings(PDO $pdo): array
{
    ensure_backup_settings_row($pdo);

    if (function_exists('table_exists') && !table_exists($pdo, 'institution_settings')) {
        return backup_settings_defaults();
    }

    $selectColumns = backup_settings_columns();
    $sql = 'SELECT ' . implode(', ', $selectColumns) . ' FROM institution_settings';
    $params = [];
    if (backup_table_has_tenant($pdo, 'institution_settings')) {
        $sql .= ' WHERE tenant_id = ? ORDER BY id ASC LIMIT 1';
        $params[] = backup_current_tenant_id();
    } else {
        $sql .= ' ORDER BY id ASC LIMIT 1';
    }

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return normalize_backup_settings($row);
    } catch (Throwable $e) {
        return backup_settings_defaults();
    }
}

function save_backup_settings(PDO $pdo, array $input, int $userId): void
{
    ensure_backup_settings_row($pdo);
    $settings = [
        'backup_schedule_enabled' => !empty($input['backup_schedule_enabled']) ? 1 : 0,
        'backup_frequency' => in_array(($input['backup_frequency'] ?? 'daily'), ['daily', 'weekly', 'monthly'], true) ? $input['backup_frequency'] : 'daily',
        'backup_time' => preg_match('/^\d{2}:\d{2}$/', (string) ($input['backup_time'] ?? '02:00')) ? (string) $input['backup_time'] : '02:00',
        'backup_day_of_week' => max(0, min(6, (int) ($input['backup_day_of_week'] ?? 6))),
        'backup_day_of_month' => max(1, min(28, (int) ($input['backup_day_of_month'] ?? 1))),
        'backup_include_uploads' => !empty($input['backup_include_uploads']) ? 1 : 0,
        'backup_retention_count' => max(1, (int) ($input['backup_retention_count'] ?? 10)),
        'backup_alert_enabled' => !empty($input['backup_alert_enabled']) ? 1 : 0,
        'backup_alert_hours' => max(1, (int) ($input['backup_alert_hours'] ?? 30)),
    ];

    $hasTenant = backup_table_has_tenant($pdo, 'institution_settings');
    $assignments = [];
    foreach (array_keys($settings) as $column) {
        $assignments[] = $column . ' = ?';
    }

    if ($hasTenant) {
        $sql = 'UPDATE institution_settings SET ' . implode(', ', $assignments) . ' WHERE tenant_id = ?';
        $params = array_merge(array_values($settings), [backup_current_tenant_id()]);
    } else {
        $sql = 'UPDATE institution_settings SET ' . implode(', ', $assignments) . ' WHERE id = (SELECT id FROM institution_settings ORDER BY id LIMIT 1)';
        $params = array_values($settings);
    }

    $pdo->prepare($sql)->execute($params);
    write_backup_status($pdo, 'ready', 'تم حفظ الإعدادات بواسطة المستخدم #' . $userId);
}

function write_backup_status(PDO $pdo, string $status, string $message): void
{
    if (function_exists('table_exists') && !table_exists($pdo, 'institution_settings')) {
        return;
    }

    $hasTenant = backup_table_has_tenant($pdo, 'institution_settings');
    $status = substr($status, 0, 30);
    $message = mb_substr($message, 0, 255);

    try {
        if ($hasTenant) {
            $stmt = $pdo->prepare('UPDATE institution_settings SET last_backup_at = NOW(), last_backup_status = ?, last_backup_message = ? WHERE tenant_id = ?');
            $stmt->execute([$status, $message, backup_current_tenant_id()]);
        } else {
            $stmt = $pdo->prepare('UPDATE institution_settings SET last_backup_at = NOW(), last_backup_status = ?, last_backup_message = ? WHERE id = (SELECT id FROM institution_settings ORDER BY id LIMIT 1)');
            $stmt->execute([$status, $message]);
        }
    } catch (Throwable $e) {
        // ignore
    }
}

function list_system_backups(PDO $pdo, int $limit = 100): array
{
    if (function_exists('table_exists') && !table_exists($pdo, 'system_backups')) {
        return [];
    }

    $limit = max(1, min(500, $limit));
    $hasTenant = backup_table_has_tenant($pdo, 'system_backups');
    $hasUsers = function_exists('table_exists') && table_exists($pdo, 'users');
    $select = [
        'b.id', 'b.tenant_id', 'b.backup_name', 'b.backup_type', 'b.file_path', 'b.file_size', 'b.checksum_sha1',
        'b.includes_uploads', 'b.status', 'b.notes', 'b.created_by', 'b.restored_by', 'b.restored_at', 'b.created_at',
    ];
    if ($hasUsers) {
        $select[] = 'creator.name AS created_by_name';
        $select[] = 'restorer.name AS restored_by_name';
    } else {
        $select[] = 'NULL AS created_by_name';
        $select[] = 'NULL AS restored_by_name';
    }

    $sql = 'SELECT ' . implode(', ', $select) . ' FROM system_backups b';
    if ($hasUsers) {
        $sql .= ' LEFT JOIN users creator ON creator.id = b.created_by';
        $sql .= ' LEFT JOIN users restorer ON restorer.id = b.restored_by';
    }

    $params = [];
    if ($hasTenant) {
        $sql .= ' WHERE b.tenant_id = ? OR b.tenant_id IS NULL';
        $params[] = backup_current_tenant_id();
    }

    $sql .= ' ORDER BY b.created_at DESC LIMIT ' . $limit;

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

function get_backup_by_id(PDO $pdo, int $id): ?array
{
    if ($id <= 0 || (function_exists('table_exists') && !table_exists($pdo, 'system_backups'))) {
        return null;
    }

    $sql = 'SELECT * FROM system_backups WHERE id = ?';
    $params = [$id];
    if (backup_table_has_tenant($pdo, 'system_backups')) {
        $sql .= ' AND (tenant_id = ? OR tenant_id IS NULL)';
        $params[] = backup_current_tenant_id();
    }
    $sql .= ' LIMIT 1';

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    } catch (Throwable $e) {
        return null;
    }
}

function backup_absolute_path_from_record(array $backup): string
{
    $filePath = (string) ($backup['file_path'] ?? '');
    if ($filePath === '') {
        return '';
    }

    if (preg_match('~^(?:[A-Za-z]:[\\/]|/)~', $filePath)) {
        return $filePath;
    }

    return backup_storage_root() . DIRECTORY_SEPARATOR . ltrim($filePath, '\\/');
}

function delete_backup_record(PDO $pdo, int $id): void
{
    $backup = get_backup_by_id($pdo, $id);
    if (!$backup) {
        throw new RuntimeException('النسخة الاحتياطية غير موجودة.');
    }

    $absolutePath = backup_absolute_path_from_record($backup);
    if ($absolutePath !== '' && is_file($absolutePath)) {
        @unlink($absolutePath);
    }

    $sql = 'DELETE FROM system_backups WHERE id = ?';
    $params = [$id];
    if (backup_table_has_tenant($pdo, 'system_backups')) {
        $sql .= ' AND (tenant_id = ? OR tenant_id IS NULL)';
        $params[] = backup_current_tenant_id();
    }

    $pdo->prepare($sql)->execute($params);
}

function backup_manifest(PDO $pdo, array $options, string $fileName): array
{
    $targetTenantId = backup_resolve_tenant_id(isset($options['tenant_id']) ? (int) $options['tenant_id'] : null);
    return [
        'tenant_id' => $targetTenantId,
        'created_at' => date('c'),
        'created_by' => (int) ($options['created_by'] ?? 0),
        'backup_type' => (string) ($options['type'] ?? 'manual'),
        'include_uploads' => !empty($options['include_uploads']),
        'notes' => (string) ($options['notes'] ?? ''),
        'file_name' => $fileName,
        'settings' => get_backup_settings($pdo),
    ];
}

function backup_write_archive(string $targetPath, array $manifest): void
{
    $payload = json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if ($payload === false) {
        $payload = '{}';
    }

    if (backup_zip_available()) {
        $zip = new ZipArchive();
        if ($zip->open($targetPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('تعذر إنشاء ملف النسخة الاحتياطية.');
        }
        $zip->addFromString('manifest.json', $payload);
        $zip->close();
        return;
    }

    file_put_contents($targetPath, $payload);
}

function create_system_backup(PDO $pdo, array $options): array
{
    ensure_backup_schema($pdo);

    $targetTenantId = backup_resolve_tenant_id(isset($options['tenant_id']) ? (int) $options['tenant_id'] : null);
    $targetPath = backup_normalize_path((string) ($options['target_path'] ?? ''));
    $extension = backup_preferred_extension();
    $fileName = 'backup-' . $targetTenantId . '-' . date('Ymd-His') . '.' . $extension;
    $storageRoot = backup_normalize_path(backup_storage_root_for_tenant($targetTenantId));

    if ($targetPath === '') {
        $targetPath = backup_normalize_path($storageRoot . DIRECTORY_SEPARATOR . $fileName);
    } else {
        $hasExplicitFile = preg_match('~\.[A-Za-z0-9]+(?:\.gz)?$~', basename($targetPath)) === 1;
        if (!$hasExplicitFile) {
            $targetPath = rtrim($targetPath, '\\/') . DIRECTORY_SEPARATOR . $fileName;
        }
        if (!backup_path_is_absolute($targetPath)) {
            $targetPath = $storageRoot . DIRECTORY_SEPARATOR . ltrim($targetPath, '\\/');
        }
        $targetPath = backup_normalize_path($targetPath);
    }

    $directory = dirname($targetPath);
    if (!is_dir($directory)) {
        mkdir($directory, 0755, true);
    }

    $manifest = backup_manifest($pdo, $options, basename($targetPath));
    backup_write_archive($targetPath, $manifest);

    $relativePath = str_starts_with(strtolower($targetPath), strtolower($storageRoot))
        ? ltrim(substr($targetPath, strlen($storageRoot)), '\\/')
        : $targetPath;

    $fileSize = is_file($targetPath) ? filesize($targetPath) : 0;
    $checksum = is_file($targetPath) ? sha1_file($targetPath) : null;
    if (backup_service_table_exists($pdo, 'system_backups')) {
        $stmt = $pdo->prepare('INSERT INTO system_backups (tenant_id, backup_name, backup_type, file_path, file_size, checksum_sha1, includes_uploads, status, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $targetTenantId,
            basename($targetPath),
            (string) ($options['type'] ?? 'manual'),
            $relativePath,
            $fileSize,
            $checksum,
            !empty($options['include_uploads']) ? 1 : 0,
            'ready',
            (string) ($options['notes'] ?? ''),
            (int) ($options['created_by'] ?? 0),
        ]);
    }

    write_backup_status($pdo, 'ready', 'تم إنشاء نسخة احتياطية جديدة بنجاح.');

    return [
        'file_name' => basename($targetPath),
        'file_path' => $relativePath,
        'absolute_path' => $targetPath,
        'file_size' => $fileSize,
        'checksum_sha1' => $checksum,
    ];
}

function get_backup_summary(PDO $pdo): array
{
    ensure_backup_schema($pdo);
    $settings = get_backup_settings($pdo);
    $backups = list_system_backups($pdo, 1);
    $latest = $backups[0] ?? null;

    $summary = [
        'settings' => $settings,
        'last_backup_at' => $settings['last_backup_at'] ?? null,
        'last_backup_status' => $settings['last_backup_status'] ?? null,
        'last_backup_message' => $settings['last_backup_message'] ?? null,
        'backup_count' => count(list_system_backups($pdo, 500)),
        'alert' => '',
    ];

    if ($latest) {
        $summary['last_backup_at'] = $latest['created_at'] ?? $summary['last_backup_at'];
        $summary['last_backup_status'] = $latest['status'] ?? $summary['last_backup_status'];
    }

    if (($summary['last_backup_status'] ?? '') === 'failed') {
        $summary['alert'] = (string) ($summary['last_backup_message'] ?: 'آخر نسخة احتياطية سجلت حالة فشل.');
    }

    if (empty($summary['last_backup_at']) && (int) $settings['backup_schedule_enabled'] === 1) {
        $summary['alert'] = 'لم يتم إنشاء أي نسخة احتياطية حتى الآن.';
    }

    return $summary;
}

function extract_backup_manifest(string $archivePath): array
{
    if (!is_file($archivePath)) {
        return [];
    }

    $legacy = backup_detect_legacy_mysql_dump($archivePath);
    if (!empty($legacy['legacy'])) {
        return [
            'backup_format' => 'legacy-mysql-dump',
            'legacy_mysql_dump' => true,
            'source_entry' => $legacy['entry'],
            'message' => backup_legacy_mysql_message($archivePath),
        ];
    }

    if (backup_zip_available() && str_ends_with(strtolower($archivePath), '.zip')) {
        $zip = new ZipArchive();
        if ($zip->open($archivePath) === true) {
            $contents = $zip->getFromName('manifest.json');
            $zip->close();
            $data = json_decode((string) $contents, true);
            return is_array($data) ? $data : [];
        }
    }

    $contents = file_get_contents($archivePath);
    $data = json_decode((string) $contents, true);
    return is_array($data) ? $data : [];
}

function restore_system_backup_archive(PDO $pdo, string $archivePath, int $restoredBy): array
{
    guard_backup_restore_allowed($pdo);

    if (!is_file($archivePath)) {
        throw new RuntimeException('ملف النسخة الاحتياطية غير موجود.');
    }

    $legacy = backup_detect_legacy_mysql_dump($archivePath);
    if (!empty($legacy['legacy'])) {
        throw new RuntimeException(backup_legacy_mysql_message($archivePath));
    }

    return [
        'restored' => false,
        'restored_by' => $restoredBy,
        'archive_path' => $archivePath,
        'manifest' => extract_backup_manifest($archivePath),
        'message' => 'الاستعادة الكاملة غير مفعلة في وضع متعدد المؤسسات.',
    ];
}

function restore_uploaded_backup(PDO $pdo, array $file, int $restoredBy): array
{
    guard_backup_restore_allowed($pdo);

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('يرجى اختيار ملف نسخة احتياطية صالح.');
    }

    $name = basename((string) ($file['name'] ?? 'backup-upload'));
    $tempPath = backup_storage_root() . DIRECTORY_SEPARATOR . 'restore-' . uniqid('', true) . '-' . $name;
    if (!move_uploaded_file((string) $file['tmp_name'], $tempPath)) {
        throw new RuntimeException('تعذر رفع ملف النسخة الاحتياطية.');
    }

    $legacy = backup_detect_legacy_mysql_dump($tempPath);
    if (!empty($legacy['legacy'])) {
        @unlink($tempPath);
        throw new RuntimeException(backup_legacy_mysql_message($tempPath));
    }

    return restore_system_backup_archive($pdo, $tempPath, $restoredBy);
}

function backup_bootstrap(PDO $pdo): void
{
    ensure_backup_schema($pdo);
    ensure_backup_settings_row($pdo);
}
