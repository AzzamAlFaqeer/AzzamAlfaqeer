<?php

require_once __DIR__ . '/tenant.php';
require_once __DIR__ . '/audit.php';
require_once __DIR__ . '/fiscal_year_schema.php';

if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    $sessionPath = __DIR__ . '/../storage/sessions';
    if (is_dir($sessionPath) && is_writable($sessionPath)) {
        session_save_path($sessionPath);
    }
    session_start();
}

function app_base_url(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $pos = strpos($scriptName, '/car_detailing_system/');
    return $pos !== false ? substr($scriptName, 0, $pos) . '/car_detailing_system' : '/car_detailing_system';
}

function login_url(): string
{
    return app_base_url() . '/login.php';
}

function dashboard_url(): string
{
    return app_base_url() . '/index.php';
}

function remember_me_cookie_name(): string
{
    return 'car_detailing_remember';
}

function remember_me_cookie_ttl(): int
{
    return 60 * 60 * 24 * 30;
}

function is_https_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    return (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

function clear_remember_me_cookie(?PDO $pdo = null): void
{
    $cookieName = remember_me_cookie_name();
    $cookieValue = $_COOKIE[$cookieName] ?? null;

    if ($pdo instanceof PDO && is_string($cookieValue) && $cookieValue !== '' && auth_table_exists($pdo, 'remember_me_tokens')) {
        [$selector] = array_pad(explode(':', $cookieValue, 2), 2, '');
        $selector = trim($selector);

        if ($selector !== '') {
            $delete = $pdo->prepare('DELETE FROM remember_me_tokens WHERE selector = ?');
            $delete->execute([$selector]);
        }
    }

if (isset($_COOKIE[$cookieName])) {
        if (!headers_sent()) {
            setcookie($cookieName, '', [
                'expires' => time() - 3600,
                'path' => app_base_url(),
                'secure' => is_https_request(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        unset($_COOKIE[$cookieName]);
    }
}

function issue_remember_me_cookie(PDO $pdo, int $userId): void
{
    if ($userId <= 0 || !auth_table_exists($pdo, 'remember_me_tokens')) {
        return;
    }

    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $tokenHash = password_hash($validator, PASSWORD_DEFAULT);
    $expiresAt = (new DateTimeImmutable('now'))->modify('+30 days')->format('Y-m-d H:i:s');
    $tenantId = current_tenant_id();
    $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);
    $ipAddress = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

    $stmt = $pdo->prepare('
        INSERT INTO remember_me_tokens (tenant_id, user_id, selector, token_hash, expires_at, created_at, last_used_at, user_agent, ip_address)
        VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, ?, ?)
    ');
    $stmt->execute([$tenantId, $userId, $selector, $tokenHash, $expiresAt, $userAgent, $ipAddress]);

$cookieValue = $selector . ':' . $validator;
    if (!headers_sent()) {
        setcookie(remember_me_cookie_name(), $cookieValue, [
            'expires' => time() + remember_me_cookie_ttl(),
            'path' => app_base_url(),
            'secure' => is_https_request(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    $_COOKIE[remember_me_cookie_name()] = $cookieValue;
}

function set_remember_me_cookie(int $userId): void
{
    global $pdo;

    if (isset($pdo) && $pdo instanceof PDO) {
        issue_remember_me_cookie($pdo, $userId);
    }
}

function bootstrap_remember_me(PDO $pdo): void
{
    if (is_logged_in()) {
        return;
    }

    if (!auth_table_exists($pdo, 'remember_me_tokens')) {
        return;
    }

    $cookieValue = $_COOKIE[remember_me_cookie_name()] ?? '';
    if (!is_string($cookieValue) || $cookieValue === '' || !str_contains($cookieValue, ':')) {
        return;
    }

    [$selector, $validator] = array_pad(explode(':', $cookieValue, 2), 2, '');
    $selector = trim($selector);
    $validator = trim($validator);

    if ($selector === '' || $validator === '') {
        clear_remember_me_cookie($pdo);
        return;
    }

    $stmt = $pdo->prepare('
        SELECT rt.*, u.username, u.full_name, u.role, u.employee_id, u.is_active, u.tenant_id
        FROM remember_me_tokens rt
        INNER JOIN users u ON u.id = rt.user_id
        WHERE rt.selector = ? AND rt.expires_at > CURRENT_TIMESTAMP
        LIMIT 1
    ');
    $stmt->execute([$selector]);
    $token = $stmt->fetch();

    if (!$token || (int) ($token['is_active'] ?? 0) !== 1 || !password_verify($validator, (string) ($token['token_hash'] ?? ''))) {
        clear_remember_me_cookie($pdo);
        return;
    }

    $delete = $pdo->prepare('DELETE FROM remember_me_tokens WHERE selector = ?');
    $delete->execute([$selector]);

$tenant = tenant_resolve_row($pdo, (int) ($token['tenant_id'] ?? tenant_default_id()));
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['user_id'] = (int) $token['user_id'];
    $_SESSION['username'] = (string) $token['username'];
    $_SESSION['user_role'] = (string) $token['role'];
    $_SESSION['full_name'] = (string) $token['full_name'];
    $_SESSION['employee_id'] = $token['employee_id'] ?? null;
    $_SESSION['login_time'] = time();
    tenant_assign_session($tenant);
    fiscal_schema_activate_for_runtime($pdo, (int) ($tenant['id'] ?? tenant_default_id()));

    issue_remember_me_cookie($pdo, (int) $token['user_id']);
}

function safe_redirect_target(string $target, string $fallback = ''): string
{
    $target = trim(str_replace(["\r", "\n"], '', $target));
    if ($target === '') {
        return $fallback;
    }

    $lower = strtolower($target);
    if (
        str_starts_with($lower, 'http://')
        || str_starts_with($lower, 'https://')
        || str_starts_with($lower, '//')
        || str_starts_with($lower, 'javascript:')
        || str_starts_with($lower, 'data:')
        || str_contains($target, "\0")
    ) {
        return $fallback;
    }

    if (preg_match('~^[a-z][a-z0-9+.-]*://~i', $target)) {
        return $fallback;
    }

    if (str_starts_with($target, '/')) {
        $base = app_base_url();
        if ($base !== '' && !str_starts_with($target, $base . '/')) {
            return $fallback;
        }
    }

    return $target;
}

function redirect_with_fallback(string $url, int $statusCode = 302, string $message = 'جاري التحويل...'): void
{
    $url = safe_redirect_target($url, dashboard_url());

    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Location: ' . $url, true, $statusCode);
        header('Content-Type: text/html; charset=UTF-8');
    }

    $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><meta http-equiv="refresh" content="0;url=' . $safeUrl . '"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>إعادة التوجيه</title><style>body{font-family:Tahoma,Arial,sans-serif;background:#f5f7fb;color:#1f2937;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}.card{background:#fff;padding:24px 28px;border-radius:16px;box-shadow:0 10px 30px rgba(15,23,42,.08);max-width:460px;text-align:center}.card a{color:#2563eb;text-decoration:none;font-weight:700}</style></head><body><div class="card"><h2 style="margin-top:0">إعادة التوجيه</h2><p>' . $safeMessage . '</p><p><a href="' . $safeUrl . '">اضغط هنا إذا لم يتم تحويلك تلقائيًا</a></p></div></body></html>';
    exit;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['username']);
}

function reset_auth_session(?PDO $pdo = null): void
{
    clear_remember_me_cookie($pdo);
    $_SESSION = [];

    if (session_status() === PHP_SESSION_ACTIVE && ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function enforce_authenticated_session(PDO $pdo): void
{
    if (PHP_SAPI === 'cli' || !is_logged_in() || !auth_table_exists($pdo, 'users')) {
        return;
    }

    $userId = (int) ($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        return;
    }

    $stmt = $pdo->prepare('SELECT id, tenant_id, role, is_active FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $dbUser = $stmt->fetch();

    $dbTenantId = (int) ($dbUser['tenant_id'] ?? 0);
    $dbRole = (string) ($dbUser['role'] ?? '');
    $dbActive = (int) ($dbUser['is_active'] ?? 0);
    $sessionTenantId = (int) ($_SESSION['tenant_id'] ?? 0);
    $sessionRole = (string) ($_SESSION['user_role'] ?? '');

    $isValid = !empty($dbUser)
        && $dbActive === 1
        && $dbTenantId > 0
        && $dbRole !== ''
        && $dbRole === $sessionRole
        && ($sessionTenantId <= 0 || $sessionTenantId === $dbTenantId);

    if (!$isValid) {
        reset_auth_session($pdo);

        if (!headers_sent()) {
            header('Location: ' . login_url());
            exit;
        }

        return;
    }

    $tenant = tenant_resolve_row($pdo, $dbTenantId);
    tenant_assign_session($tenant);
    fiscal_schema_activate_for_runtime($pdo, (int) ($tenant['id'] ?? tenant_default_id()));
}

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

function default_role_permissions(string $role): array
{
    if ($role === 'admin') {
        return ['*'];
    }

    if ($role === 'accountant') {
        return ['invoices', 'payments', 'expenses', 'reports', 'customers', 'products', 'purchases', 'suppliers', 'inventory_issues', 'services', 'employees'];
    }

    if ($role === 'employee') {
        return ['invoices', 'customers', 'services'];
    }

    return [];
}

function permission_aliases(string $module): array
{
    if (in_array($module, ['purchases', 'suppliers', 'inventory_issues'], true)) {
        return ['products'];
    }

    return [];
}

function is_super_admin(): bool
{
    if (!is_logged_in()) {
        return false;
    }

    return (string) ($_SESSION['user_role'] ?? '') === 'super_admin';
}

function has_permission(string $requiredRole): bool
{
    if (!is_logged_in()) {
        return false;
    }

    require_tenant();

    $role = $_SESSION['user_role'] ?? '';

    if ($role === 'admin' || $role === 'super_admin') {
        return true;
    }

    $permissions = default_role_permissions($role);

    global $pdo;
    if (isset($pdo) && $pdo instanceof PDO && auth_table_exists($pdo, 'user_permissions')) {
        static $permissionCache = [];
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $tenantId = current_tenant_id();
        $cacheKey = $tenantId . ':' . $userId;

        if (!array_key_exists($cacheKey, $permissionCache)) {
            if (tenant_column_exists($pdo, 'user_permissions', 'tenant_id')) {
                $stmt = $pdo->prepare("SELECT module_key, is_allowed FROM user_permissions WHERE user_id = ? AND tenant_id = ?");
                $stmt->execute([$userId, $tenantId]);
            } else {
                $stmt = $pdo->prepare("SELECT module_key, is_allowed FROM user_permissions WHERE user_id = ?");
                $stmt->execute([$userId]);
            }
            $rows = $stmt->fetchAll();
            $permissionCache[$cacheKey] = [];
            foreach ($rows as $row) {
                $permissionCache[$cacheKey][$row['module_key']] = (int) $row['is_allowed'] === 1;
            }
        }

        if (array_key_exists($requiredRole, $permissionCache[$cacheKey])) {
            return $permissionCache[$cacheKey][$requiredRole];
        }

        foreach (permission_aliases($requiredRole) as $legacyModule) {
            if (array_key_exists($legacyModule, $permissionCache[$cacheKey])) {
                return $permissionCache[$cacheKey][$legacyModule];
            }
        }
    }

    foreach (permission_aliases($requiredRole) as $legacyModule) {
        if (in_array($legacyModule, $permissions, true)) {
            return true;
        }
    }

    return in_array($requiredRole, $permissions, true);
}

function has_any_permission(array $modules): bool
{
    foreach ($modules as $module) {
        if (has_permission((string) $module)) {
            return true;
        }
    }

    return false;
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect_with_fallback(login_url(), 302, 'يجب تسجيل الدخول للوصول إلى هذه الصفحة.');
    }

    require_tenant();

    global $pdo;
    if (isset($pdo) && $pdo instanceof PDO) {
        fiscal_schema_activate_for_runtime($pdo, current_tenant_id());
    }
}

function require_permission(string $module): void
{
    require_login();
    if (!has_permission($module)) {
        $_SESSION['error_message'] = 'ليس لديك صلاحية كافية للوصول إلى هذه الصفحة.';
        redirect_with_fallback(dashboard_url(), 302, 'ليس لديك صلاحية كافية للوصول إلى هذه الصفحة. سيتم تحويلك إلى لوحة التحكم.');
    }
}

function require_any_permission(array $modules): void
{
    require_login();

    if (!has_any_permission($modules)) {
        $_SESSION['error_message'] = 'ليس لديك صلاحية كافية للوصول إلى هذه الصفحة.';
        redirect_with_fallback(dashboard_url(), 302, 'ليس لديك صلاحية كافية للوصول إلى هذه الصفحة. سيتم تحويلك إلى لوحة التحكم.');
    }
}

function require_admin(): void
{
    require_login();
    $role = (string) ($_SESSION['user_role'] ?? '');
    if ($role !== 'admin' && $role !== 'super_admin') {
        $_SESSION['error_message'] = 'هذه الصفحة مخصصة للمديرين فقط.';
        redirect_with_fallback(dashboard_url(), 302, 'هذه الصفحة مخصصة للمديرين فقط. سيتم تحويلك إلى لوحة التحكم.');
    }
}

function require_super_admin(): void
{
    $superAdminAuthFile = __DIR__ . '/super_admin_auth.php';
    if (is_file($superAdminAuthFile)) {
        require_once $superAdminAuthFile;
    }

    if (function_exists('is_super_admin_logged_in') && is_super_admin_logged_in()) {
        return;
    }

    if (is_logged_in() && is_super_admin()) {
        return;
    }

    if (!headers_sent()) {
        header('Location: /car_detailing_system/super_admin_login.php');
        exit;
    }

    die('هذه الصفحة مخصصة للمشرف العام فقط.');
}

function login(string $username, string $password, PDO $pdo): array
{
    try {
        tenant_bootstrap($pdo);

        $sql = 'SELECT * FROM users WHERE username = ? AND is_active = 1';
        $sql .= tenant_column_exists($pdo, 'users', 'tenant_id')
            ? " ORDER BY CASE WHEN role = 'super_admin' THEN 0 ELSE 1 END, tenant_id ASC, id ASC"
            : " ORDER BY CASE WHEN role = 'super_admin' THEN 0 ELSE 1 END, id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$username]);
        $candidates = $stmt->fetchAll();

        $user = null;
        foreach ($candidates as $candidate) {
            if (isset($candidate['password']) && password_verify($password, (string) $candidate['password'])) {
                $user = $candidate;
                break;
            }
        }

        if ($user) {
            $tenant = tenant_resolve_row(
                $pdo,
                tenant_column_exists($pdo, 'users', 'tenant_id')
                    ? (int) ($user['tenant_id'] ?? tenant_default_id())
                    : tenant_default_id()
            );

            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['employee_id'] = $user['employee_id'] ?? null;
            $_SESSION['login_time'] = time();
            tenant_assign_session($tenant);
            fiscal_schema_activate_for_runtime($pdo, (int) ($tenant['id'] ?? tenant_default_id()));
            return ['success' => true, 'user' => $user, 'user_id' => (int) $user['id']];
        }

        return ['success' => false, 'message' => 'بيانات تسجيل الدخول غير صحيحة.'];
    } catch (PDOException $e) {
        error_log('Login failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'تعذر تسجيل الدخول بسبب خطأ في قاعدة البيانات.'];
    }
}

function authenticate_user(PDO $pdo, string $username, string $password): array
{
    return login($username, $password, $pdo);
}

function logout(?PDO $pdo = null): void
{
    reset_auth_session($pdo);
    $target = login_url() . '?status=logged_out';
    redirect_with_fallback($target, 302, 'تم تسجيل الخروج. سيتم تحويلك إلى صفحة تسجيل الدخول.');
}
function get_logged_in_user(PDO $pdo): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    try {
        $sql = 'SELECT * FROM users WHERE id = ?';
        $params = [(int) $_SESSION['user_id']];

        if (tenant_column_exists($pdo, 'users', 'tenant_id')) {
            $sql .= ' AND tenant_id = ?';
            $params[] = current_tenant_id();
        }

        $sql .= ' LIMIT 1';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $user = $stmt->fetch();
        return $user ?: null;
    } catch (PDOException $e) {
        return null;
    }
}

function generate_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function require_valid_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $_SESSION['error_message'] = 'رمز التحقق غير صحيح أو منتهي الصلاحية.';
        redirect_with_fallback($_SERVER['REQUEST_URI'] ?? dashboard_url(), 302, 'رمز التحقق غير صحيح أو منتهي الصلاحية. سيتم إرجاعك إلى الصفحة السابقة.');
    }
}

function log_activity(PDO $pdo, string $action, string $details = '', array $context = []): void
{
    audit_event($pdo, $action, $details, $context);
}

if (
    isset($pdo)
    && $pdo instanceof PDO
    && !is_logged_in()
    && !(isset($_SESSION['super_admin_id'], $_SESSION['super_admin_username']))
) {
    bootstrap_remember_me($pdo);
}

if (isset($pdo) && $pdo instanceof PDO && is_logged_in()) {
    enforce_authenticated_session($pdo);
}

