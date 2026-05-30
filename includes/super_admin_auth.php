<?php
require_once __DIR__ . '/../config/database.php';

function super_admin_bootstrap_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');

    $sessionPath = __DIR__ . '/../storage/sessions';
    if (is_dir($sessionPath) && is_writable($sessionPath)) {
        session_save_path($sessionPath);
    }

    session_start();
}

super_admin_bootstrap_session();

function sa_generate_csrf_token(): string
{
    if (empty($_SESSION['sa_csrf_token'])) {
        $_SESSION['sa_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['sa_csrf_token'];
}

function sa_verify_csrf_token(?string $token): bool
{
    return is_string($token) && isset($_SESSION['sa_csrf_token']) && hash_equals($_SESSION['sa_csrf_token'], $token);
}

function sa_csrf_input(): string
{
    return '<input type="hidden" name="sa_csrf_token" value="' . htmlspecialchars(sa_generate_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function sa_require_valid_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    if (!sa_verify_csrf_token($_POST['sa_csrf_token'] ?? null)) {
        $_SESSION['sa_error'] = 'رمز التحقق غير صحيح. الرجاء إعادة المحاولة.';
        $referer = $_SERVER['HTTP_REFERER'] ?? 'index.php';
        header('Location: ' . $referer);
        exit;
    }
}

function super_admin_table_exists(PDO $pdo): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = current_schema() AND table_name = 'super_admins'
    ");
    $stmt->execute();
    $cache = (int) $stmt->fetchColumn() > 0;
    return $cache;
}

function is_super_admin_logged_in(): bool
{
    return isset($_SESSION['super_admin_id'], $_SESSION['super_admin_username']);
}

function get_super_admin_id(): int
{
    return (int) ($_SESSION['super_admin_id'] ?? 0);
}

function get_super_admin_username(): string
{
    return (string) ($_SESSION['super_admin_username'] ?? '');
}

function get_super_admin_full_name(): string
{
    return (string) ($_SESSION['super_admin_full_name'] ?? '');
}

function super_admin_login(string $username, string $password): array
{
    global $pdo;

    if (!super_admin_table_exists($pdo)) {
        return ['success' => false, 'message' => 'نظام السوبر أدمن غير مُهيأ.'];
    }

    try {
        $stmt = $pdo->prepare("
            SELECT id, username, email, password_hash, full_name, role, is_active, last_login_at
            FROM super_admins
            WHERE username = ? AND is_active = 1
            LIMIT 1
        ");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user) {
            log_super_admin_activity(0, 'login_failed', 'username', null, $username, 'محاولة دخول فاشلة - اسم المستخدم غير موجود');
            return ['success' => false, 'message' => 'اسم المستخدم أو كلمة المرور غير صحيحة.'];
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            log_super_admin_activity($user['id'], 'login_failed', 'username', $user['id'], $username, 'محاولة دخول فاشلة - كلمة مرور خاطئة');
            return ['success' => false, 'message' => 'اسم المستخدم أو كلمة المرور غير صحيحة.'];
        }

        $ipAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $updateStmt = $pdo->prepare("
            UPDATE super_admins
            SET last_login_at = CURRENT_TIMESTAMP, last_login_ip = ?
            WHERE id = ?
        ");
        $updateStmt->execute([$ipAddress, $user['id']]);

        $_SESSION['super_admin_id'] = (int) $user['id'];
        $_SESSION['super_admin_username'] = (string) $user['username'];
        $_SESSION['super_admin_full_name'] = (string) $user['full_name'];
        $_SESSION['super_admin_role'] = (string) $user['role'];
        $_SESSION['super_admin_login_time'] = time();

        log_super_admin_activity($user['id'], 'login_success', 'username', $user['id'], $username, 'تسجيل دخول ناجح');

        return [
            'success' => true,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'full_name' => $user['full_name'],
                'role' => $user['role']
            ]
        ];
    } catch (PDOException $e) {
        error_log('Super Admin Login Error: ' . $e->getMessage());
        return ['success' => false, 'message' => 'حدث خطأ أثناء تسجيل الدخول.'];
    }
}

function super_admin_logout(): void
{
    if (is_super_admin_logged_in()) {
        log_super_admin_activity(get_super_admin_id(), 'logout', 'super_admin', get_super_admin_id(), get_super_admin_username(), 'تسجيل خروج');
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
    }
    session_destroy();

    if (!headers_sent()) {
        header('Location: /car_detailing_system/super_admin_login.php');
        exit;
    }
}

function require_super_admin_login(): void
{
    if (!is_super_admin_logged_in()) {
        if (!headers_sent()) {
            header('Location: /car_detailing_system/super_admin_login.php');
            exit;
        }
        die('يرجى تسجيل الدخول كـ السوبر أدمن.');
    }
}

function get_super_admin_by_id(PDO $pdo, int $id): ?array
{
    if (!super_admin_table_exists($pdo)) {
        return null;
    }

    $stmt = $pdo->prepare("SELECT id, username, email, full_name, role, is_active, last_login_at, last_login_ip, password_changed_at, created_at FROM super_admins WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function update_super_admin_password(PDO $pdo, int $adminId, string $newPassword): bool
{
    if (!super_admin_table_exists($pdo)) {
        return false;
    }

    $hash = password_hash($newPassword, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("UPDATE super_admins SET password_hash = ?, password_changed_at = CURRENT_TIMESTAMP WHERE id = ?");
    return $stmt->execute([$hash, $adminId]);
}

function update_super_admin_email(PDO $pdo, int $adminId, string $newEmail): bool
{
    if (!super_admin_table_exists($pdo)) {
        return false;
    }

    $stmt = $pdo->prepare("UPDATE super_admins SET email = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    return $stmt->execute([$newEmail, $adminId]);
}

function log_super_admin_activity(int $adminId, string $action, ?string $targetType = null, ?int $targetId = null, ?string $targetName = null, ?string $description = null, ?array $oldValues = null, ?array $newValues = null): void
{
    global $pdo;

    if (!super_admin_table_exists($pdo)) {
        return;
    }

    try {
        $ipAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $userAgent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

        $stmt = $pdo->prepare("
            INSERT INTO platform_logs (super_admin_id, action, target_type, target_id, target_name, description, ip_address, user_agent, old_values, new_values)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?::jsonb, ?::jsonb)
        ");
        $stmt->execute([
            $adminId,
            $action,
            $targetType,
            $targetId,
            $targetName,
            $description,
            $ipAddress,
            $userAgent,
            $oldValues ? json_encode($oldValues) : null,
            $newValues ? json_encode($newValues) : null
        ]);
    } catch (Throwable $e) {
        error_log('Failed to log super admin activity: ' . $e->getMessage());
    }
}
