<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

if (!empty($_SESSION['user_id']) && !is_logged_in()) {
    $_SESSION = [];
    session_regenerate_id(true);
}

if (is_logged_in()) {
    redirect_with_fallback('index.php', 302, 'لديك جلسة نشطة بالفعل، سيتم توجيهك إلى النظام.');
}

$error_message = '';
$success_message = '';
$username = '';
$remember = false;

if (($_GET['status'] ?? '') === 'logged_out') {
    $success_message = 'تم تسجيل الخروج بنجاح. يمكنك تسجيل الدخول مرة أخرى.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $remember = isset($_POST['remember']);

    if ($username === '' || $password === '') {
        $error_message = 'الرجاء إدخال اسم المستخدم وكلمة المرور.';
    } else {
        try {
            $result = authenticate_user($pdo, $username, $password);
            if ($result['success']) {
                if ($remember) {
                    set_remember_me_cookie($result['user_id']);
                }
                redirect_with_fallback('index.php');
            }
            $error_message = $result['message'] ?? 'تعذر تسجيل الدخول.';
        } catch (Throwable $e) {
            $error_message = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام إدارة محل التلميع - تسجيل الدخول</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-20px) rotate(1deg); }
            66% { transform: translateY(10px) rotate(-1deg); }
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Cairo', sans-serif;
            background: linear-gradient(-45deg, #1E1F35, #5A6DB5, #895F91, #1E1F35);
            background-size: 400% 400%;
            animation: gradientShift 12s ease infinite;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        /* Animated Orbs */
        body::before,
        body::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            opacity: 0.12;
            animation: float 8s ease-in-out infinite;
        }

        body::before {
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(249, 206, 53, 0.3), transparent);
            top: -150px;
            right: -100px;
            animation-delay: 0s;
        }

        body::after {
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(137, 95, 145, 0.3), transparent);
            bottom: -100px;
            left: -100px;
            animation-delay: -4s;
        }

        .login-container {
            width: 100%;
            max-width: 440px;
            position: relative;
            z-index: 1;
            animation: fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 24px;
            padding: 40px 36px;
            box-shadow: 0 24px 80px rgba(0, 0, 0, 0.25);
            position: relative;
            overflow: hidden;
        }

        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
        }

        .login-brand {
            text-align: center;
            margin-bottom: 32px;
        }

        .login-brand-icon {
            width: 72px;
            height: 72px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #5A6DB5, #7C8FD5);
            margin: 0 auto 16px;
            font-size: 1.8rem;
            color: #fff;
            box-shadow: 0 8px 32px rgba(90, 109, 181, 0.35);
        }

        .login-brand h1 {
            color: #fff;
            font-size: 1.4rem;
            font-weight: 800;
            margin-bottom: 4px;
            letter-spacing: 0.3px;
        }

        .login-brand p {
            color: rgba(255, 255, 255, 0.55);
            font-size: 0.88rem;
            font-weight: 500;
        }

        .login-error {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            border-radius: 12px;
            background: rgba(232, 92, 92, 0.15);
            border: 1px solid rgba(232, 92, 92, 0.25);
            color: #FCA5A5;
            font-size: 0.88rem;
            font-weight: 600;
            margin-bottom: 20px;
            animation: fadeInUp 0.3s ease;
        }

        .login-success {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            border-radius: 12px;
            background: rgba(56, 199, 125, 0.16);
            border: 1px solid rgba(56, 199, 125, 0.3);
            color: #C8F7DD;
            font-size: 0.88rem;
            font-weight: 600;
            margin-bottom: 16px;
            animation: fadeInUp 0.3s ease;
        }

        .login-success i {
            font-size: 1rem;
            flex-shrink: 0;
        }

        .login-error i {
            font-size: 1rem;
            flex-shrink: 0;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            color: rgba(255, 255, 255, 0.75);
            font-size: 0.82rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            right: 16px;
            color: rgba(255, 255, 255, 0.3);
            font-size: 0.95rem;
            pointer-events: none;
            transition: color 0.25s ease;
        }

        .input-wrapper input {
            width: 100%;
            padding: 14px 48px 14px 16px;
            border: 1.5px solid rgba(255, 255, 255, 0.12);
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.06);
            color: #fff;
            font-family: 'Cairo', sans-serif;
            font-size: 0.92rem;
            font-weight: 500;
            transition: all 0.25s ease;
            outline: none;
        }

        .input-wrapper input::placeholder {
            color: rgba(255, 255, 255, 0.25);
        }

        .input-wrapper input:hover {
            border-color: rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.08);
        }

        .input-wrapper input:focus {
            border-color: rgba(124, 143, 213, 0.6);
            background: rgba(255, 255, 255, 0.1);
            box-shadow: 0 0 0 4px rgba(90, 109, 181, 0.15);
        }

        .input-wrapper input:focus + i {
            color: rgba(124, 143, 213, 0.8);
        }

        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
        }

        .checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .checkbox-wrapper input[type="checkbox"] {
            display: none;
        }

        .checkmark {
            width: 20px;
            height: 20px;
            border-radius: 6px;
            border: 1.5px solid rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }

        .checkbox-wrapper input:checked + .checkmark {
            background: rgba(90, 109, 181, 0.6);
            border-color: rgba(124, 143, 213, 0.6);
        }

        .checkbox-wrapper input:checked + .checkmark::after {
            content: '\f00c';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            font-size: 0.65rem;
            color: #fff;
        }

        .checkbox-wrapper span {
            color: rgba(255, 255, 255, 0.55);
            font-size: 0.85rem;
            font-weight: 500;
        }

        .btn-login {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, #5A6DB5, #7C8FD5);
            color: #fff;
            font-family: 'Cairo', sans-serif;
            font-size: 1rem;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(90, 109, 181, 0.3);
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 32px rgba(90, 109, 181, 0.4);
        }

        .btn-login:active {
            transform: scale(0.98);
        }

        .btn-login::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.15), transparent);
            transform: translateX(-100%);
            transition: transform 0.6s ease;
        }

        .btn-login:hover::after {
            transform: translateX(100%);
        }

        .btn-super-admin {
            display: block;
            width: 100%;
            margin-top: 12px;
            padding: 13px;
            border-radius: 14px;
            border: 1.5px solid rgba(255, 255, 255, 0.24);
            background: rgba(255, 255, 255, 0.06);
            color: rgba(255, 255, 255, 0.92);
            text-align: center;
            text-decoration: none;
            font-family: 'Cairo', sans-serif;
            font-size: 0.95rem;
            font-weight: 700;
            transition: all 0.25s ease;
        }

        .btn-super-admin:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: rgba(255, 255, 255, 0.34);
            transform: translateY(-1px);
        }

        .login-footer {
            text-align: center;
            margin-top: 24px;
            color: rgba(255, 255, 255, 0.3);
            font-size: 0.78rem;
            font-weight: 500;
        }

        .login-footer i {
            opacity: 0.4;
            margin-inline-end: 4px;
        }

        .login-theme-toggle {
            position: fixed;
            top: 20px;
            left: 20px;
            width: 44px;
            height: 44px;
            border-radius: 14px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(8px);
            color: rgba(255, 255, 255, 0.7);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            z-index: 10;
            transition: all 0.25s ease;
        }

        .login-theme-toggle:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.3);
            transform: translateY(-1px);
        }

        /* Dark mode overrides for login */
        [data-theme="dark"] .login-card {
            background: rgba(15, 23, 42, 0.6);
            border-color: rgba(255, 255, 255, 0.08);
        }

        [data-theme="dark"] .input-wrapper input {
            background: rgba(255, 255, 255, 0.04);
            border-color: rgba(255, 255, 255, 0.08);
        }

        [data-theme="dark"] .input-wrapper input:focus {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(124, 143, 213, 0.4);
        }

        [data-theme="dark"] .btn-super-admin {
            background: rgba(255, 255, 255, 0.04);
            border-color: rgba(255, 255, 255, 0.12);
        }

        [data-theme="dark"] .btn-super-admin:hover {
            background: rgba(255, 255, 255, 0.08);
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 30px 24px;
                border-radius: 18px;
            }

            .login-brand-icon {
                width: 60px;
                height: 60px;
                font-size: 1.5rem;
            }

            .login-brand h1 {
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>
    <button class="login-theme-toggle theme-toggle" type="button" title="الوضع الليلي" onclick="toggleTheme(); return false;">
        <i class="fas fa-moon"></i>
    </button>
    <div class="login-container">
        <div class="login-card">
            <div class="login-brand">
                <div class="login-brand-icon">
                    <i class="fas fa-car-side"></i>
                </div>
                <h1>Car Detailing System</h1>
                <p>نظام متكامل لإدارة وتشغيل محلات خدمات السيارات</p>
            </div>

            <?php if ($error_message !== ''): ?>
                <div class="login-error">
                    <i class="fas fa-circle-exclamation"></i>
                    <span><?php echo htmlspecialchars($error_message); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success_message !== ''): ?>
                <div class="login-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($success_message); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <?php echo csrf_input(); ?>

                <div class="form-group">
                    <label>اسم المستخدم</label>
                    <div class="input-wrapper">
                        <input
                            type="text"
                            name="username"
                            placeholder="أدخل اسم المستخدم"
                            value="<?php echo htmlspecialchars($username); ?>"
                            required
                            autocomplete="username"
                            autofocus
                        >
                        <i class="fas fa-user"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label>كلمة المرور</label>
                    <div class="input-wrapper">
                        <input
                            type="password"
                            name="password"
                            placeholder="أدخل كلمة المرور"
                            required
                            autocomplete="current-password"
                        >
                        <i class="fas fa-lock"></i>
                    </div>
                </div>

                <div class="form-options">
                    <label class="checkbox-wrapper">
                        <input type="checkbox" name="remember" id="rememberMe" <?php echo $remember ? 'checked' : ''; ?>>
                        <span class="checkmark"></span>
                        <span>تذكرني</span>
                    </label>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-arrow-left" style="margin-inline-end: 8px;"></i>
                    تسجيل الدخول
                </button>

                <a href="super_admin_login.php" class="btn-super-admin">
                    <i class="fas fa-shield-halved" style="margin-inline-end: 8px;"></i>
                    دخول السوبر أدمن
                </a>
            </form>

            <div class="login-footer">
                <i class="fas fa-car-side"></i>
                Car Detailing System &copy; <?php echo date('Y'); ?>
            </div>
        </div>
    </div>
    <div class="toast-container"></div>
    <script>
    var STORAGE_KEY = 'car_detailing_theme';

    function getTheme() {
        return localStorage.getItem(STORAGE_KEY) || 'light';
    }

    function setTheme(theme) {
        localStorage.setItem(STORAGE_KEY, theme);
        applyTheme(theme);
    }

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        var toggles = document.querySelectorAll('.theme-toggle');
        toggles.forEach(function (el) {
            var icon = el.querySelector('i');
            if (theme === 'dark') {
                icon.className = 'fas fa-sun';
            } else {
                icon.className = 'fas fa-moon';
            }
        });
    }

    function toggleTheme() {
        var current = getTheme();
        setTheme(current === 'dark' ? 'light' : 'dark');
    }

    applyTheme(getTheme());
    </script>
</body>
</html>
