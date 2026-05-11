<?php
if (function_exists('sapi_windows_cp_set')) {
    @sapi_windows_cp_set(65001);
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$requiredTables = [
    'users',
    'customers',
    'customer_cars',
    'employees',
    'suppliers',
    'products',
    'services',
    'invoices',
    'purchases',
    'activity_log',
    'system_backups',
    'cash_network_transfers',
    'remember_me_tokens',
];

$requiredViews = [
    'customer_reports',
];

$checks = [];

foreach ($requiredTables as $table) {
    $checks[] = [
        'name' => 'table ' . $table,
        'ok' => auth_table_exists($pdo, $table),
        'details' => auth_table_exists($pdo, $table) ? 'present' : 'missing',
    ];
}

foreach ($requiredViews as $view) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.views
        WHERE table_schema = current_schema()
          AND table_name = ?
    ");
    $stmt->execute([$view]);
    $exists = (int) $stmt->fetchColumn() > 0;

    $checks[] = [
        'name' => 'view ' . $view,
        'ok' => $exists,
        'details' => $exists ? 'present' : 'missing',
    ];
}

$activityColumns = ['request_id', 'module', 'entity_type', 'entity_id', 'reason', 'before_data', 'after_data'];
foreach ($activityColumns as $column) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.columns
        WHERE table_schema = current_schema()
          AND table_name = 'activity_log'
          AND column_name = ?
    ");
    $stmt->execute([$column]);
    $exists = (int) $stmt->fetchColumn() > 0;

    $checks[] = [
        'name' => 'activity_log column ' . $column,
        'ok' => $exists,
        'details' => $exists ? 'present' : 'missing',
    ];
}

$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1");
$activeUsers = (int) $stmt->fetchColumn();
$checks[] = [
    'name' => 'active users available',
    'ok' => $activeUsers > 0,
    'details' => 'active_users=' . $activeUsers,
];

$stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1");
$activeProducts = (int) $stmt->fetchColumn();
$checks[] = [
    'name' => 'active products available',
    'ok' => $activeProducts > 0,
    'details' => 'active_products=' . $activeProducts,
];

$failures = 0;
echo "Accounting Smoke Check\n";
echo str_repeat('=', 40) . "\n";

foreach ($checks as $check) {
    if (!$check['ok']) {
        $failures++;
    }
    echo ($check['ok'] ? '[OK] ' : '[FAIL] ') . $check['name'] . "\n";
    echo '  ' . $check['details'] . "\n";
}

if ($failures > 0) {
    exit(1);
}
