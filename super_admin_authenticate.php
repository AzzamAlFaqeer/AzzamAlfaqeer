<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/super_admin_auth.php';

sa_require_valid_csrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /car_detailing_system/super_admin_login.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    $_SESSION['error'] = 'يرجى إدخال اسم المستخدم وكلمة المرور.';
    header('Location: /car_detailing_system/super_admin_login.php');
    exit;
}

$result = super_admin_login($username, $password);

if ($result['success']) {
    header('Location: /car_detailing_system/super_admin/index.php');
    exit;
} else {
    $_SESSION['error'] = $result['message'];
    header('Location: /car_detailing_system/super_admin_login.php');
    exit;
}
