<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/legacy_backup_tools.php';
require_once '../../includes/backup_service.php';

require_admin();


$backup = get_backup_by_id($pdo, (int) ($_GET['id'] ?? 0));
if (!$backup) {
    $_SESSION['error_message'] = 'النسخة الاحتياطية المطلوبة غير موجودة.';
    header('Location: backup.php');
    exit;
}

$currentTenantId = (int) ($_SESSION['tenant_id'] ?? 0);
$backupTenantId = (int) ($backup['tenant_id'] ?? 0);
if ($currentTenantId > 0 && $backupTenantId !== $currentTenantId && $backupTenantId !== 0) {
    $_SESSION['error_message'] = 'لا تملك صلاحية الوصول لهذه النسخة الاحتياطية.';
    header('Location: backup.php');
    exit;
}

$absolutePath = backup_absolute_path_from_record($backup);
if (!is_file($absolutePath)) {
    $_SESSION['error_message'] = 'ملف النسخة الاحتياطية غير موجود على الخادم.';
    header('Location: backup.php');
    exit;
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($backup['backup_name']) . '"');
header('Content-Length: ' . filesize($absolutePath));
readfile($absolutePath);
exit;
