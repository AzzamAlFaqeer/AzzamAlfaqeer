<?php
/**
 * صفحة تسجيل الخروج
 * Logout Page
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (!is_logged_in()) {
    redirect_with_fallback(login_url(), 302, 'تم تحويلك إلى صفحة تسجيل الدخول.');
}

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
    redirect_with_fallback(login_url(), 302, 'طلب تسجيل الخروج غير صالح.');
}

require_valid_csrf();
logout($pdo);
