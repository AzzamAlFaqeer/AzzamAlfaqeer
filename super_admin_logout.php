<?php
require_once __DIR__ . '/includes/super_admin_auth.php';

sa_require_valid_csrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /car_detailing_system/super_admin/index.php');
    exit;
}

super_admin_logout();