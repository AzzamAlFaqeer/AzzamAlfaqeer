<?php
if (function_exists('sapi_windows_cp_set')) {
    @sapi_windows_cp_set(65001);
}

require_once __DIR__ . '/../config/database.php';

$sessionDir = __DIR__ . '/.tmp_sessions';
if (!is_dir($sessionDir)) {
    mkdir($sessionDir, 0777, true);
}
session_save_path($sessionDir);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$stmt = $pdo->prepare('SELECT id, tenant_id, username, full_name, role FROM users WHERE role = ? AND is_active = 1 ORDER BY id ASC LIMIT 1');
$stmt->execute(['admin']);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    fwrite(STDERR, "No admin user available for smoke test.\n");
    exit(1);
}

$_SESSION = [];
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['username'] = (string) $user['username'];
$_SESSION['user_role'] = (string) $user['role'];
$_SESSION['full_name'] = (string) $user['full_name'];
tenant_assign_session(tenant_resolve_row($pdo, (int) $user['tenant_id']));

$_SERVER['REQUEST_URI'] = '/car_detailing_system/modules/reports/index.php';

chdir(__DIR__ . '/../modules/reports');
ob_start();
include __DIR__ . '/../modules/reports/index.php';
$html = (string) ob_get_clean();
chdir(__DIR__ . '/..');

$checks = [
    [
        'name' => 'reports credit link',
        'ok' => str_contains($html, 'href="credit.php"') && !str_contains($html, '../customers/credit.php'),
        'details' => 'يتحقق من أن مركز التقارير يشير إلى reports/credit.php',
    ],
    [
        'name' => 'reports statements link',
        'ok' => str_contains($html, 'href="statements.php"') && !str_contains($html, '../customers/statements.php'),
        'details' => 'يتحقق من أن مركز التقارير يشير إلى reports/statements.php',
    ],
];

$failures = 0;
echo "Report Center Smoke Check\n";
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
