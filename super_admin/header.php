<?php
$baseDir = str_replace('\\', '/', dirname(__DIR__));
require_once $baseDir . '/config/database.php';
require_once $baseDir . '/includes/super_admin_auth.php';
require_once $baseDir . '/includes/platform_tenants.php';

require_super_admin_login();

function get_super_admin_sidebar(): string
{
    $currentPage = basename($_SERVER['PHP_SELF']);
    $pages = [
        'index.php' => ['icon' => 'bi-speedometer2', 'label' => 'لوحة التحكم'],
        'tenants.php' => ['icon' => 'bi-building', 'label' => 'المؤسسات'],
        'annual_closing.php' => ['icon' => 'bi-file-earmark-lock2', 'label' => 'الإقفال السنوي'],
        'users.php' => ['icon' => 'bi-people', 'label' => 'المستخدمين'],
        'logs.php' => ['icon' => 'bi-journal-text', 'label' => 'سجل العمليات'],
        'settings.php' => ['icon' => 'bi-gear', 'label' => 'الإعدادات'],
    ];

    $html = '<ul class="nav flex-column">';
    foreach ($pages as $page => $info) {
        $active = $currentPage === $page ? ' active' : '';
        $html .= '<li class="nav-item">';
        $html .= '<a class="nav-link' . $active . '" href="' . $page . '">';
        $html .= '<i class="bi ' . $info['icon'] . ' me-2"></i>' . $info['label'];
        $html .= '</a></li>';
    }
    $html .= '</ul>';

    return $html;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'لوحة تحكم السوبر أدمن' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #F0F2F5; font-family: 'Cairo', sans-serif; }
        .sidebar { background: linear-gradient(180deg, #1E1F35 0%, #15162B 100%); min-height: 100vh; width: 260px; position: fixed; right: 0; top: 0; }
        .sidebar-brand { padding: 20px; color: #fff; font-size: 1.1rem; font-weight: 800; border-bottom: 1px solid rgba(255,255,255,0.06); font-family: 'Cairo', sans-serif; }
        .sidebar .nav-link { color: rgba(255,255,255,0.7); padding: 11px 20px; border-radius: 0; font-weight: 600; font-size: 0.92rem; transition: all 0.15s ease; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(90, 109, 181, 0.25); color: #fff; }
        .main-content { margin-right: 260px; padding: 20px; }
        .stat-card { border: 1px solid #E5E7EB; border-radius: 14px; box-shadow: 0 2px 8px rgba(26,29,38,0.04); background: #fff; transition: box-shadow 0.2s ease; }
        .stat-card:hover { box-shadow: 0 8px 24px rgba(26,29,38,0.08); }
        .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="bi bi-shield-check me-2"></i>لوحة السوبر أدمن
        </div>
        <div class="p-3 border-bottom border-secondary">
            <small class="text-white-50">مرحباً، <?= htmlspecialchars(get_super_admin_full_name()) ?></small>
        </div>
        <?= get_super_admin_sidebar() ?>
        <div class="mt-auto p-3 border-top border-secondary">
            <a href="../super_admin_logout.php" class="btn btn-outline-light btn-sm w-100">
                <i class="bi bi-box-arrow-left me-1"></i>تسجيل الخروج
            </a>
        </div>
    </div>

    <div class="main-content">
        <?php if (!empty($_SESSION['sa_error'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['sa_error']) ?></div>
            <?php unset($_SESSION['sa_error']); ?>
        <?php endif; ?>
        <?php if (!empty($_SESSION['sa_success'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_SESSION['sa_success']) ?></div>
            <?php unset($_SESSION['sa_success']); ?>
        <?php endif; ?>

