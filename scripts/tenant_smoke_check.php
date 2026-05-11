<?php
if (function_exists('sapi_windows_cp_set')) {
    @sapi_windows_cp_set(65001);
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/tenant.php';
require_once __DIR__ . '/../includes/business_logic.php';
require_once __DIR__ . '/../includes/legacy_backup_tools.php';

if (!function_exists('auth_table_exists')) {
    function auth_table_exists(PDO $pdo, string $tableName): bool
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
}

require_once __DIR__ . '/../includes/backup_service.php';

$tenantId = tenant_default_id();
$checks = [];

$checks[] = [
    'name' => 'التحقق من وجود المستأجر الافتراضي',
    'ok' => $tenantId > 0,
    'details' => 'tenant_id الافتراضي: ' . $tenantId,
];

if (tenant_table_exists($pdo, 'users')) {
    $checks[] = [
        'name' => 'فحص وجود tenant_id في users',
        'ok' => tenant_column_exists($pdo, 'users', 'tenant_id'),
        'details' => tenant_column_exists($pdo, 'users', 'tenant_id') ? 'موجود' : 'غير موجود',
    ];
}

if (table_exists($pdo, 'invoices')) {
    $checks[] = [
        'name' => 'فحص وجود tenant_id في invoices',
        'ok' => column_exists($pdo, 'invoices', 'tenant_id'),
        'details' => column_exists($pdo, 'invoices', 'tenant_id') ? 'موجود' : 'غير موجود',
    ];
}

if (auth_table_exists($pdo, 'system_backups')) {
    $checks[] = [
        'name' => 'فحص وجود tenant_id في system_backups',
        'ok' => backup_column_exists($pdo, 'system_backups', 'tenant_id'),
        'details' => backup_column_exists($pdo, 'system_backups', 'tenant_id') ? 'موجود' : 'غير موجود',
    ];
}

$checks[] = [
    'name' => 'التحقق من تعطيل الاستعادة الكاملة في وضع تعدد المؤسسات',
    'ok' => backup_restore_disabled($pdo) === true,
    'details' => backup_restore_disabled($pdo) ? backup_restore_disabled_reason() : 'الاستعادة الكاملة مفعلة',
];

echo "Tenant Smoke Check
";
echo str_repeat('=', 40) . "
";
foreach ($checks as $check) {
    echo ($check['ok'] ? '[OK] ' : '[FAIL] ') . $check['name'] . "
";
    echo '  ' . $check['details'] . "
";
}
