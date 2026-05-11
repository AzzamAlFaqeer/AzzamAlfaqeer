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

$stmt = $pdo->prepare('SELECT id, tenant_id, username, full_name, role FROM users WHERE role = ? AND is_active = 1 ORDER BY id ASC LIMIT 1');
$stmt->execute(['admin']);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    fwrite(STDERR, "No admin user available for audit smoke test.\n");
    exit(1);
}

$_SESSION = [];
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['username'] = (string) $user['username'];
$_SESSION['user_role'] = (string) $user['role'];
$_SESSION['full_name'] = (string) $user['full_name'];
tenant_assign_session(tenant_resolve_row($pdo, (int) $user['tenant_id']));

$context = audit_context([
    'module' => 'scripts/audit_smoke_check.php',
    'action' => 'smoke',
    'entity_type' => 'smoke_test',
    'entity_id' => 1,
    'reason' => 'audit smoke test',
]);

$checks = [];
$checks[] = [
    'name' => 'audit_context user_id',
    'ok' => (int) ($context['user_id'] ?? 0) === (int) $user['id'],
    'details' => 'user_id=' . (int) ($context['user_id'] ?? 0),
];
$checks[] = [
    'name' => 'audit_context tenant_id',
    'ok' => (int) ($context['tenant_id'] ?? 0) === (int) $user['tenant_id'],
    'details' => 'tenant_id=' . (int) ($context['tenant_id'] ?? 0),
];
$checks[] = [
    'name' => 'audit_context request_id',
    'ok' => trim((string) ($context['request_id'] ?? '')) !== '',
    'details' => 'request_id=' . (string) ($context['request_id'] ?? ''),
];

$action = 'audit_smoke_' . date('His') . '_' . bin2hex(random_bytes(3));
$pdo->beginTransaction();
try {
    log_activity($pdo, $action, 'Audit smoke test entry', [
        'module' => 'scripts/audit_smoke_check.php',
        'entity_type' => 'smoke_test',
        'entity_id' => 1,
        'reason' => 'audit smoke test',
        'request_id' => $context['request_id'],
    ]);

    $lookup = $pdo->prepare('SELECT action, description FROM activity_log WHERE user_id = ? AND action = ? ORDER BY id DESC LIMIT 1');
    $lookup->execute([(int) $user['id'], $action]);
    $row = $lookup->fetch(PDO::FETCH_ASSOC);

    $checks[] = [
        'name' => 'audit_event insert',
        'ok' => (bool) $row,
        'details' => $row ? 'description=' . (string) ($row['description'] ?? '') : 'no row found',
    ];
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

$failures = 0;
echo "Audit Smoke Check\n";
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
