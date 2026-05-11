<?php
require_once __DIR__ . '/../includes/auth.php';
require_super_admin();
header('Location: /car_detailing_system/modules/platform/annual_closing/index.php');
exit;
