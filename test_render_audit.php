<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/audit.php';
require_once __DIR__ . '/includes/report_print.php';

$stmt = $pdo->prepare("SELECT id, tenant_id, username, full_name, role, is_active FROM users WHERE role = ? AND is_active = 1 ORDER BY id ASC LIMIT 1");
$stmt->execute(['admin']);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    fwrite(STDERR, "no user
");
    exit(1);
}

tenant_assign_session(tenant_resolve_row($pdo, (int) $user['tenant_id']));
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['username'] = (string) $user['username'];
$_SESSION['user_role'] = (string) $user['role'];
$_SESSION['full_name'] = (string) $user['full_name'];
$_SESSION['tenant_id'] = (int) $user['tenant_id'];
$_SESSION['tenant_name'] = 'test';

include __DIR__ . '/modules/reports/audit.php';
