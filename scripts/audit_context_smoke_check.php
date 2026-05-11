<?php
if (function_exists('sapi_windows_cp_set')) {
    @sapi_windows_cp_set(65001);
}

require_once __DIR__ . '/../config/database.php';

$sessionDir = __DIR__ . '/.tmp_sessions_audit';
if (!is_dir($sessionDir)) {
    mkdir($sessionDir, 0777, true);
}
session_save_path($sessionDir);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';

$checks = [];

$stmt = $pdo->prepare('SELECT id, tenant_id, username, full_name, role, is_active FROM users WHERE role = ? AND is_active = 1 ORDER BY id ASC LIMIT 1');
$stmt->execute(['admin']);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    fwrite(STDERR, "No admin user available for audit smoke test.\n");
    exit(1);
}

$table = audit_activity_log_table($pdo);
$requiredColumns = ['request_id', 'module', 'entity_type', 'entity_id', 'reason', 'before_data', 'after_data'];
foreach ($requiredColumns as $column) {
    $checks[] = [
        'name' => 'activity log column ' . $column,
        'ok' => audit_column_exists($pdo, $table, $column),
        'details' => audit_column_exists($pdo, $table, $column) ? 'present' : 'missing',
    ];
}

$pdo->beginTransaction();
try {
    $_SESSION = [];
    $_COOKIE = [];

    $tenant = tenant_resolve_row($pdo, (int) $user['tenant_id']);
    tenant_assign_session($tenant);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = (string) $user['username'];
    $_SESSION['full_name'] = (string) $user['full_name'];
    $_SESSION['role'] = (string) $user['role'];

    $action = 'smoke_audit_event';
    $entityId = (int) $user['id'];
    audit_event($pdo, $action, 'Audit smoke test entry', [
        'module' => 'audit_smoke',
        'entity_type' => 'smoke_case',
        'entity_id' => $entityId,
        'reason' => 'smoke_test',
        'before_data' => ['state' => 'before'],
        'after_data' => ['state' => 'after'],
    ]);

    $stmt = $pdo->prepare("SELECT * FROM {$table} WHERE action = ? AND user_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$action, (int) $user['id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    $checks[] = [
        'name' => 'audit event inserted',
        'ok' => (bool) $row,
        'details' => $row ? 'row_id=' . (string) ($row['id'] ?? '') : 'missing row',
    ];

    if ($row) {
        $checks[] = [
            'name' => 'audit event request id present',
            'ok' => trim((string) ($row['request_id'] ?? '')) !== '',
            'details' => 'request_id=' . (string) ($row['request_id'] ?? ''),
        ];

        $checks[] = [
            'name' => 'audit event module preserved',
            'ok' => (string) ($row['module'] ?? '') === 'audit_smoke',
            'details' => 'module=' . (string) ($row['module'] ?? ''),
        ];

        $checks[] = [
            'name' => 'audit event entity preserved',
            'ok' => (string) ($row['entity_type'] ?? '') === 'smoke_case' && (int) ($row['entity_id'] ?? 0) === $entityId,
            'details' => 'entity_type=' . (string) ($row['entity_type'] ?? '') . ', entity_id=' . (int) ($row['entity_id'] ?? 0),
        ];

        $checks[] = [
            'name' => 'audit event reason preserved',
            'ok' => (string) ($row['reason'] ?? '') === 'smoke_test',
            'details' => 'reason=' . (string) ($row['reason'] ?? ''),
        ];
    }
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

$failures = 0;
echo "Audit Context Smoke Check\n";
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
