<?php
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$baseUrl = '/car_detailing_system';
if (($pos = strpos($scriptName, '/car_detailing_system/')) !== false) {
    $baseUrl = substr($scriptName, 0, $pos) . '/car_detailing_system';
}

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/legacy_backup_tools.php';

$page_title = $page_title ?? 'الرئيسية';
$tenantLabel = function_exists('current_tenant_name') ? current_tenant_name() : '';
$fullName = (string) ($_SESSION['full_name'] ?? 'مستخدم');
$userRole = (string) ($_SESSION['user_role'] ?? 'user');
$successMessage = $success_message ?? '';
$errorMessage = $error_message ?? '';
$backHref = $baseUrl . '/index.php';
$httpReferer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
if ($httpReferer !== '' && str_starts_with($httpReferer, $baseUrl)) {
    $backHref = $httpReferer;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام إدارة محل التلميع - <?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/modern.css">
</head>
<body>
    <div class="app-shell">
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <aside class="sidebar" id="sidebar">
            <button class="sidebar-mini-toggle" type="button" onclick="toggleSidebarMini()" aria-label="تصغير القائمة" title="تصغير القائمة">
                <i class="fas fa-chevron-right"></i>
            </button>
            <div class="sidebar-panel">
                <div class="sidebar-brand">
                    <div class="brand-mark">
                        <i class="fas fa-car-side"></i>
                    </div>
                    <div class="brand-copy">
                        <div class="brand-title">إدارة محل التلميع</div>
                        <div class="brand-subtitle">تشغيل ومحاسبة وتقارير بشكل واضح</div>
                    </div>
                </div>

                <div class="sidebar-search-wrapper">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="بحث في القائمة..." aria-label="بحث في القائمة">
                </div>

                <nav class="sidebar-nav">
                    <?php include __DIR__ . '/sidebar.php'; ?>
                </nav>
            </div>
        </aside>

        <main class="main-content" id="mainContent">
            <header class="page-header">
                <div class="page-header__main">
                    <button class="sidebar-toggle d-lg-none" type="button" onclick="toggleSidebar()" aria-label="فتح القائمة">
                        <i class="fas fa-bars"></i>
                    </button>

                    <div class="page-header__titles">
                        <div class="page-header__eyebrow">لوحة عمل احترافية<?php echo $tenantLabel !== '' ? ' | ' . htmlspecialchars($tenantLabel, ENT_QUOTES, 'UTF-8') : ''; ?></div>
                        <h1 class="page-title"><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></h1>
                    </div>
                </div>

                <div class="page-header__meta">
                    <div class="header-date">
                        <i class="fas fa-calendar-alt"></i>
                        <span><?php echo date('Y-m-d'); ?></span>
                    </div>

                    <button class="theme-toggle" type="button" title="الوضع الليلي">
                        <i class="fas fa-moon"></i>
                    </button>

                    <div class="dropdown">
                        <button class="user-menu" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="user-avatar">
                                <i class="fas fa-user"></i>
                            </span>
                            <span class="user-meta">
                                <strong><?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?></strong>
                                <small><?php echo htmlspecialchars($userRole . ' | ' . ($tenantLabel !== '' ? $tenantLabel : 'default'), ENT_QUOTES, 'UTF-8'); ?></small>
                            </span>
                            <i class="fas fa-chevron-down user-caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end app-dropdown">
                            <li><a class="dropdown-item" href="<?php echo $baseUrl; ?>/index.php"><i class="fas fa-house"></i> الرئيسية</a></li>
                            <?php if (isset($_SESSION['super_admin_original_id'])): ?>
                            <li><a class="dropdown-item text-info" href="<?php echo $baseUrl; ?>/super_admin_return.php"><i class="fas fa-arrow-right"></i> العودة للوحة السوبر أدمن</a></li>
                            <?php endif; ?>
                            <li>
                                <form method="POST" action="<?php echo $baseUrl; ?>/logout.php" class="m-0">
                                    <?php echo csrf_input(); ?>
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="fas fa-sign-out-alt"></i> تسجيل الخروج
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>

            <section class="page-content fade-in">
                <div class="page-toolbar">
                    <div class="breadcrumb-shell">
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb app-breadcrumb mb-0">
                                <li class="breadcrumb-item"><a href="<?php echo $baseUrl; ?>/index.php">الرئيسية</a></li>
                                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></li>
                            </ol>
                        </nav>
                    </div>

                    <div class="page-shortcuts" aria-label="اختصارات سريعة">
                        <a class="shortcut-chip" href="<?php echo $baseUrl; ?>/index.php"><i class="fas fa-house"></i><span>لوحة التحكم</span></a>
                        <?php if (has_permission('invoices')): ?>
                            <a class="shortcut-chip" href="<?php echo $baseUrl; ?>/modules/invoices/pos.php"><i class="fas fa-cash-register"></i><span>نقطة البيع</span></a>
                        <?php endif; ?>
                        <?php if (has_permission('customers')): ?>
                            <a class="shortcut-chip" href="<?php echo $baseUrl; ?>/modules/customers/index.php"><i class="fas fa-users"></i><span>العملاء</span></a>
                        <?php endif; ?>
                        <?php if (has_permission('reports')): ?>
                            <a class="shortcut-chip" href="<?php echo $baseUrl; ?>/modules/reports/index.php"><i class="fas fa-chart-column"></i><span>التقارير</span></a>
                        <?php endif; ?>
                        <?php if (has_permission('purchases')): ?>
                            <a class="shortcut-chip" href="<?php echo $baseUrl; ?>/modules/purchases/index.php"><i class="fas fa-cart-plus"></i><span>المشتريات</span></a>
                        <?php endif; ?>
                    </div>

                    <div class="page-actions">
                        <a class="btn btn-outline-secondary toolbar-btn" href="<?php echo $backHref; ?>">
                            <i class="fas fa-arrow-right"></i>
                            <span>رجوع</span>
                        </a>
                        <a class="btn btn-primary toolbar-btn ripple" href="<?php echo $baseUrl; ?>/index.php">
                            <i class="fas fa-house"></i>
                            <span>الرئيسية</span>
                        </a>
                    </div>
                </div>

                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars((string) $_SESSION['success_message'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['success_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars((string) $_SESSION['error_message'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['warning_message'])): ?>
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars((string) $_SESSION['warning_message'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['warning_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars((string) $success_message, ENT_QUOTES, 'UTF-8'); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars((string) $error_message, ENT_QUOTES, 'UTF-8'); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>




