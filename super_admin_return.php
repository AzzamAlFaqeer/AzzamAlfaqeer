<?php
/**
 * Return from impersonation mode back to Super Admin panel
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/super_admin_auth.php';

if (!isset($_SESSION['super_admin_original_id'])) {
    $_SESSION['error_message'] = 'لا توجد جلسة سوبر أدمن نشطة للعودة إليها.';
    header('Location: /car_detailing_system/index.php');
    exit;
}

$superAdminId = (int) $_SESSION['super_admin_original_id'];
$superAdminUsername = (string) $_SESSION['super_admin_original_username'];

// Log the return action
if (function_exists('log_super_admin_activity')) {
    log_super_admin_activity($superAdminId, 'return_from_impersonation', 'super_admin', $superAdminId, $superAdminUsername, 'العودة للوحة السوبر أدمن');
}

// Clear impersonation session data and restore super admin session
$_SESSION['super_admin_id'] = $superAdminId;
$_SESSION['super_admin_username'] = $superAdminUsername;
$_SESSION['super_admin_full_name'] = $superAdminUsername;
$_SESSION['super_admin_role'] = 'super_admin';
$_SESSION['super_admin_login_time'] = time();

// Clean up impersonation markers
unset($_SESSION['super_admin_original_id']);
unset($_SESSION['super_admin_original_username']);

// Clear regular user session
unset($_SESSION['user_id']);
unset($_SESSION['username']);
unset($_SESSION['user_role']);
unset($_SESSION['full_name']);
unset($_SESSION['tenant_id']);

$_SESSION['sa_success'] = 'تم العودة للوحة تحكم السوبر أدمن بنجاح.';
header('Location: /car_detailing_system/super_admin/index.php');
exit;
