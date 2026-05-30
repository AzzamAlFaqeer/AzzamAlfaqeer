<?php
require_once __DIR__ . '/includes/super_admin_auth.php';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل دخول السوبر أدمن</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(-45deg, #1E1F35, #5A6DB5, #895F91, #1E1F35); background-size: 400% 400%; animation: gradientShift 12s ease infinite; min-height: 100vh; font-family: 'Cairo', sans-serif; }
        @keyframes gradientShift { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
        .login-card { background: rgba(255,255,255,0.08); backdrop-filter: blur(24px); -webkit-backdrop-filter: blur(24px); border: 1px solid rgba(255,255,255,0.12); border-radius: 24px; box-shadow: 0 24px 80px rgba(0,0,0,0.25); color: #fff; }
        .logo-icon { font-size: 2.5rem; color: rgba(255,255,255,0.8); }
        .form-control { background: rgba(255,255,255,0.06); border: 1.5px solid rgba(255,255,255,0.12); color: #fff; font-family: 'Cairo', sans-serif; }
        .form-control:focus { border-color: rgba(124, 143, 213, 0.6); background: rgba(255,255,255,0.1); box-shadow: 0 0 0 4px rgba(90, 109, 181, 0.15); color: #fff; }
        .form-control::placeholder { color: rgba(255,255,255,0.25); }
        .btn-login { background: linear-gradient(135deg, #5A6DB5, #7C8FD5); border: none; padding: 12px; font-weight: 800; font-family: 'Cairo', sans-serif; }
        .btn-login:hover { background: linear-gradient(135deg, #4355A0, #5A6DB5); transform: translateY(-2px); box-shadow: 0 8px 32px rgba(90, 109, 181, 0.4); }
    </style>
</head>
<body>
<div class="container d-flex align-items-center justify-content-center min-vh-100">
    <div class="row justify-content-center w-100">
        <div class="col-md-5 col-lg-4">
            <div class="card login-card border-0">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <i class="bi bi-shield-lock-fill logo-icon"></i>
                        <h3 class="mt-3 fw-bold text-dark">لوحة تحكم السوبر أدمن</h3>
                        <p class="text-muted small">المنصة الإدارية</p>
                    </div>

                    <?php if (!empty($_SESSION['error'])): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']) ?></div>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>

                    <?php if (!empty($_SESSION['success'])): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']) ?></div>
                        <?php unset($_SESSION['success']); ?>
                    <?php endif; ?>

                    <form method="POST" action="super_admin_authenticate.php">
                        <?= sa_csrf_input() ?>
                        <div class="mb-3">
                            <label class="form-label">اسم المستخدم</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" name="username" class="form-control" required autofocus>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">كلمة المرور</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                        </div>

                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-primary btn-login text-white fw-bold">
                                <i class="bi bi-box-arrow-in-left me-2"></i>تسجيل الدخول
                            </button>
                        </div>
                    </form>

                    <div class="text-center mt-4">
                        <a href="login.php" class="text-muted small">
                            <i class="bi bi-arrow-right"></i> العودة لنظام المؤسسة
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


