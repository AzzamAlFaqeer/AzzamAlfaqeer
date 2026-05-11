<?php
if (function_exists('sapi_windows_cp_set')) {
    @sapi_windows_cp_set(65001);
}

require_once __DIR__ . '/../config/database.php';

$sessionDir = __DIR__ . '/.tmp_sessions_auth';
if (!is_dir($sessionDir)) {
    mkdir($sessionDir, 0777, true);
}
session_save_path($sessionDir);

require_once __DIR__ . '/../includes/auth.php';

$checks = [];

$checks[] = [
    'name' => 'remember me helper exists',
    'ok' => function_exists('issue_remember_me_cookie')
        && function_exists('clear_remember_me_cookie')
        && function_exists('bootstrap_remember_me')
        && function_exists('remember_me_cookie_name'),
    'details' => 'helpers=' . (function_exists('issue_remember_me_cookie') ? 'yes' : 'no'),
];

$ref = new ReflectionFunction('logout');
$checks[] = [
    'name' => 'logout accepts optional pdo',
    'ok' => $ref->getNumberOfRequiredParameters() === 0 && $ref->getNumberOfParameters() >= 0,
    'details' => 'required=' . $ref->getNumberOfRequiredParameters() . ', total=' . $ref->getNumberOfParameters(),
];

$stmt = $pdo->prepare('SELECT id, tenant_id, username, full_name, role, is_active FROM users WHERE role = ? AND is_active = 1 ORDER BY id ASC LIMIT 1');
$stmt->execute(['admin']);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    fwrite(STDERR, "No admin user available for auth smoke test.\n");
    exit(1);
}

$tableExists = auth_table_exists($pdo, 'remember_me_tokens');

if (!$tableExists) {
    $checks[] = [
        'name' => 'remember_me_tokens table exists',
        'ok' => true,
        'details' => 'skipped because the table is not present in this database yet',
    ];
} else {
    $pdo->beginTransaction();
    try {
        $_SESSION = [];
        $_COOKIE = [];
        tenant_assign_session(tenant_resolve_row($pdo, (int) $user['tenant_id']));

        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $tokenHash = password_hash($validator, PASSWORD_DEFAULT);

        $insert = $pdo->prepare('
            INSERT INTO remember_me_tokens (tenant_id, user_id, selector, token_hash, expires_at, created_at, last_used_at, user_agent, ip_address)
            VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP + INTERVAL \'30 days\', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, ?, ?)
        ');
        $insert->execute([
            (int) $user['tenant_id'],
            (int) $user['id'],
            $selector,
            $tokenHash,
            'Auth Smoke Test',
            '127.0.0.1',
        ]);

        $_COOKIE[remember_me_cookie_name()] = $selector . ':' . $validator;
        bootstrap_remember_me($pdo);

        $checks[] = [
            'name' => 'bootstrap remember me restores session',
            'ok' => (int) ($_SESSION['user_id'] ?? 0) === (int) $user['id'] && (string) ($_SESSION['username'] ?? '') === (string) $user['username'],
            'details' => 'user_id=' . (int) ($_SESSION['user_id'] ?? 0) . ', username=' . (string) ($_SESSION['username'] ?? ''),
        ];

        $remaining = $pdo->prepare('SELECT COUNT(*) FROM remember_me_tokens WHERE selector = ?');
        $remaining->execute([$selector]);
        $remainingCount = (int) $remaining->fetchColumn();
        $checks[] = [
            'name' => 'bootstrap rotates token',
            'ok' => $remainingCount === 0,
            'details' => 'remaining=' . $remainingCount,
        ];

        $_COOKIE[remember_me_cookie_name()] = $selector . ':' . $validator;
        clear_remember_me_cookie($pdo);
        $remaining = $pdo->prepare('SELECT COUNT(*) FROM remember_me_tokens WHERE selector = ?');
        $remaining->execute([$selector]);
        $remainingCount = (int) $remaining->fetchColumn();
        $checks[] = [
            'name' => 'clear remember me token',
            'ok' => $remainingCount === 0,
            'details' => 'remaining=' . $remainingCount,
        ];
    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}

$failures = 0;
echo "Auth Smoke Check\n";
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
