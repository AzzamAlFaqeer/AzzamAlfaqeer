<?php
$baseDir = str_replace('\\', '/', dirname(__DIR__));
require_once $baseDir . '/config/database.php';
require_once $baseDir . '/includes/super_admin_auth.php';
require_once $baseDir . '/includes/platform_tenants.php';

require_super_admin_login();

$sa_current_page = basename($_SERVER['PHP_SELF']);

$sa_nav_items = [
    'index.php' => ['icon' => 'bi-speedometer2', 'label' => 'لوحة التحكم'],
    'tenants.php' => ['icon' => 'bi-building', 'label' => 'المؤسسات'],
    'users.php' => ['icon' => 'bi-people', 'label' => 'المستخدمين'],
    'db_monitoring.php' => ['icon' => 'bi-database', 'label' => 'قواعد البيانات'],
    'migrations.php' => ['icon' => 'bi-arrow-up-circle', 'label' => 'التحديثات'],
    'logs.php' => ['icon' => 'bi-journal-text', 'label' => 'السجلات'],
    'security.php' => ['icon' => 'bi-shield-lock', 'label' => 'الأمان'],
    'storage.php' => ['icon' => 'bi-hdd-stack', 'label' => 'التخزين'],
    'notifications.php' => ['icon' => 'bi-bell', 'label' => 'الإشعارات'],
    'annual_closing.php' => ['icon' => 'bi-file-earmark-lock2', 'label' => 'الإقفال السنوي'],
    'fiscal_year_view.php' => ['icon' => 'bi-calendar-check', 'label' => 'بيانات سنوات ماضية'],
    'settings.php' => ['icon' => 'bi-gear', 'label' => 'الإعدادات'],
];

function sa_is_active(string $page): string {
    global $sa_current_page;
    return $sa_current_page === $page ? ' active' : '';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'لوحة تحكم السوبر أدمن') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --sa-sidebar-bg: linear-gradient(180deg, #1a1b2e 0%, #0f1023 100%);
            --sa-sidebar-width: 260px;
            --sa-primary: #6366f1;
            --sa-primary-dark: #4f46e5;
            --sa-success: #10b981;
            --sa-warning: #f59e0b;
            --sa-danger: #ef4444;
            --sa-info: #06b6d4;
        }
        * { box-sizing: border-box; }
        body {
            background: #f0f2f5;
            font-family: 'Cairo', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }
        .sa-sidebar {
            background: var(--sa-sidebar-bg);
            width: var(--sa-sidebar-width);
            position: fixed;
            right: 0;
            top: 0;
            bottom: 0;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            transition: transform 0.3s ease;
        }
        .sa-sidebar-brand {
            padding: 20px;
            color: #fff;
            font-size: 1.05rem;
            font-weight: 800;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }
        .sa-sidebar-brand i { font-size: 1.3rem; color: var(--sa-primary); }
        .sa-sidebar-user {
            padding: 14px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            color: rgba(255,255,255,0.8);
            font-size: 0.85rem;
            flex-shrink: 0;
        }
        .sa-sidebar-user strong { color: #fff; display: block; font-size: 0.9rem; }
        .sa-sidebar-nav {
            flex: 1;
            padding: 10px 0;
            overflow-y: auto;
        }
        .sa-sidebar-nav .nav-link {
            color: rgba(255,255,255,0.65);
            padding: 10px 20px;
            font-size: 0.88rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            transition: all 0.15s ease;
            border-right: 3px solid transparent;
        }
        .sa-sidebar-nav .nav-link:hover {
            background: rgba(99, 102, 241, 0.12);
            color: #fff;
        }
        .sa-sidebar-nav .nav-link.active {
            background: rgba(99, 102, 241, 0.18);
            color: #fff;
            border-right-color: var(--sa-primary);
        }
        .sa-sidebar-nav .nav-link i { width: 20px; text-align: center; font-size: 1rem; }
        .sa-sidebar-nav .nav-link .sa-badge {
            margin-right: auto;
            background: var(--sa-danger);
            color: #fff;
            font-size: 0.7rem;
            padding: 1px 7px;
            border-radius: 10px;
        }
        .sa-sidebar-footer {
            padding: 14px 20px;
            border-top: 1px solid rgba(255,255,255,0.06);
            flex-shrink: 0;
        }
        .sa-main {
            margin-right: var(--sa-sidebar-width);
            min-height: 100vh;
            padding: 20px 24px;
        }
        .sa-header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .sa-header-bar h2 {
            font-size: 1.4rem;
            font-weight: 800;
            color: #1e293b;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .sa-header-bar h2 i { color: var(--sa-primary); }
        .sa-header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .sa-card {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04);
            border: 1px solid #e9ebf0;
            overflow: hidden;
        }
        .sa-card-header {
            padding: 16px 20px;
            border-bottom: 1px solid #f0f1f4;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fafbfc;
        }
        .sa-card-header h5, .sa-card-header h6 { margin: 0; font-weight: 700; }
        .sa-card-body { padding: 20px; }
        .sa-stat {
            background: #fff;
            border-radius: 14px;
            border: 1px solid #e9ebf0;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: box-shadow 0.2s;
        }
        .sa-stat:hover { box-shadow: 0 4px 16px rgba(0,0,0,0.06); }
        .sa-stat-icon {
            width: 50px; height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }
        .sa-stat-icon--primary { background: #eef2ff; color: var(--sa-primary); }
        .sa-stat-icon--success { background: #ecfdf5; color: var(--sa-success); }
        .sa-stat-icon--warning { background: #fffbeb; color: var(--sa-warning); }
        .sa-stat-icon--danger { background: #fef2f2; color: var(--sa-danger); }
        .sa-stat-icon--info { background: #ecfeff; color: var(--sa-info); }
        .sa-stat-body { flex: 1; }
        .sa-stat-value { font-size: 1.5rem; font-weight: 800; line-height: 1.2; }
        .sa-stat-label { font-size: 0.82rem; color: #6b7280; margin-top: 2px; }
        .sa-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .sa-badge--active { background: #d1fae5; color: #065f46; }
        .sa-badge--suspended { background: #fef3c7; color: #92400e; }
        .sa-badge--expired { background: #fee2e2; color: #991b1b; }
        .sa-badge--trial { background: #dbeafe; color: #1e40af; }
        .sa-badge--success { background: #d1fae5; color: #065f46; }
        .sa-badge--danger { background: #fee2e2; color: #991b1b; }
        .sa-badge--warning { background: #fef3c7; color: #92400e; }
        .sa-badge--info { background: #dbeafe; color: #1e40af; }
        .sa-table { width: 100%; border-collapse: collapse; }
        .sa-table th {
            background: #f8f9fc;
            padding: 10px 14px;
            font-size: 0.75rem;
            font-weight: 700;
            color: #6b7280;
            text-transform: uppercase;
            text-align: right;
            border-bottom: 2px solid #e9ebf0;
        }
        .sa-table td {
            padding: 10px 14px;
            border-bottom: 1px solid #f0f1f4;
            font-size: 0.88rem;
            vertical-align: middle;
        }
        .sa-table tr:hover td { background: #f8f9fc; }
        .sa-table tr:last-child td { border-bottom: none; }
        .sa-chart-bar {
            display: flex;
            align-items: flex-end;
            gap: 6px;
            height: 180px;
            padding: 10px 0;
        }
        .sa-chart-bar__item {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
        }
        .sa-chart-bar__bar {
            width: 100%;
            border-radius: 6px 6px 0 0;
            min-height: 4px;
            transition: height 0.4s ease;
            background: linear-gradient(180deg, var(--sa-primary), var(--sa-primary-dark));
        }
        .sa-chart-bar__label { font-size: 0.7rem; color: #6b7280; }
        .sa-chart-bar__value { font-size: 0.75rem; font-weight: 700; color: #374151; }
        .sa-empty {
            text-align: center;
            padding: 40px 20px;
            color: #9ca3af;
        }
        .sa-empty i { font-size: 2.5rem; margin-bottom: 12px; opacity: 0.5; }
        .sa-alert {
            padding: 12px 16px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }
        .sa-alert:last-child { margin-bottom: 0; }
        .sa-alert--info { background: #eff6ff; color: #1e40af; }
        .sa-alert--warning { background: #fffbeb; color: #92400e; }
        .sa-alert--danger { background: #fef2f2; color: #991b1b; }
        .sa-alert--success { background: #ecfdf5; color: #065f46; }
        .sa-grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
        .sa-grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
        .sa-grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
        @media (max-width: 1200px) { .sa-grid-4 { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 992px) { .sa-grid-3 { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 768px) {
            .sa-sidebar { transform: translateX(100%); }
            .sa-sidebar.open { transform: translateX(0); }
            .sa-main { margin-right: 0; padding: 16px; }
            .sa-grid-4, .sa-grid-3, .sa-grid-2 { grid-template-columns: 1fr; }
            .sa-header-bar { flex-direction: column; align-items: flex-start; }
        }
        .sa-sidebar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.4rem;
            color: #374151;
            cursor: pointer;
        }
        @media (max-width: 768px) { .sa-sidebar-toggle { display: inline-block; } }
        .sa-progress { height: 8px; border-radius: 4px; background: #e5e7eb; overflow: hidden; }
        .sa-progress-bar { height: 100%; border-radius: 4px; transition: width 0.3s; }
        .sa-search-box {
            position: relative;
        }
        .sa-search-box input {
            padding-right: 36px;
            border-radius: 10px;
            border: 1px solid #e5e7eb;
            padding: 8px 36px 8px 12px;
            font-size: 0.85rem;
            width: 100%;
        }
        .sa-search-box i {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }
        .modal-content { border-radius: 14px; border: none; }
        .modal-header { border-bottom-color: #f0f1f4; }
        .btn { font-weight: 600; font-size: 0.88rem; border-radius: 10px; padding: 8px 18px; }
        .btn-sm { padding: 5px 12px; font-size: 0.8rem; border-radius: 8px; }
        .form-control, .form-select { border-radius: 10px; border-color: #e5e7eb; }
        .form-control:focus, .form-select:focus { border-color: var(--sa-primary); box-shadow: 0 0 0 3px rgba(99,102,241,0.12); }
        .sa-sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.4);
            z-index: 999;
        }
        @media (max-width: 768px) {
            .sa-sidebar-overlay.active { display: block; }
        }
        .sa-action-group { display: flex; gap: 4px; flex-wrap: wrap; }
        .text-truncate-custom { max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .dropdown-menu { border-radius: 12px; border-color: #e9ebf0; box-shadow: 0 8px 30px rgba(0,0,0,0.08); }
    </style>
</head>
<body>
    <div class="sa-sidebar-overlay" id="saSidebarOverlay" onclick="toggleSaSidebar()"></div>

    <aside class="sa-sidebar" id="saSidebar">
        <div class="sa-sidebar-brand">
            <i class="bi bi-shield-check"></i>
            <span>لوحة السوبر أدمن</span>
        </div>
        <div class="sa-sidebar-user">
            <strong><?= htmlspecialchars(get_super_admin_full_name()) ?></strong>
            <small style="opacity:0.6;"><?= htmlspecialchars(get_super_admin_username()) ?></small>
        </div>
        <nav class="sa-sidebar-nav">
            <?php foreach ($sa_nav_items as $page => $info): ?>
                <a href="<?= $page ?>" class="nav-link<?= sa_is_active($page) ?>">
                    <i class="bi <?= $info['icon'] ?>"></i>
                    <span><?= $info['label'] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sa-sidebar-footer">
            <form method="POST" action="../super_admin_logout.php" class="w-100">
                <?= sa_csrf_input() ?>
                <button type="submit" class="btn btn-outline-light btn-sm w-100">
                    <i class="bi bi-box-arrow-left me-1"></i>تسجيل الخروج
                </button>
            </form>
        </div>
    </aside>

    <main class="sa-main">
        <div class="sa-header-bar">
            <div style="display:flex;align-items:center;gap:12px;">
                <button class="sa-sidebar-toggle" onclick="toggleSaSidebar()">
                    <i class="bi bi-list"></i>
                </button>
                <h2><i class="bi <?= $sa_nav_items[$sa_current_page]['icon'] ?? 'bi-speedometer2' ?>"></i><?= htmlspecialchars($pageTitle ?? 'لوحة التحكم') ?></h2>
            </div>
            <div class="sa-header-actions">
                <span class="text-muted small"><i class="bi bi-calendar3 me-1"></i><?= date('Y-m-d H:i') ?></span>
            </div>
        </div>

        <?php if (!empty($_SESSION['sa_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($_SESSION['sa_error']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php unset($_SESSION['sa_error']); ?>
        <?php endif; ?>
        <?php if (!empty($_SESSION['sa_success'])): ?>
            <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($_SESSION['sa_success']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php unset($_SESSION['sa_success']); ?>
        <?php endif; ?>
        <?php if (!empty($_SESSION['sa_warning'])): ?>
            <div class="alert alert-warning alert-dismissible fade show"><?= htmlspecialchars($_SESSION['sa_warning']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php unset($_SESSION['sa_warning']); ?>
        <?php endif; ?>
