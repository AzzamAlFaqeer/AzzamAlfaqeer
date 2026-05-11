<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function smoke_page(string $path, array $get = []): void
{
    global $pdo;
    $fullPath = __DIR__ . '/../' . $path;
    $previousCwd = getcwd();
    chdir(dirname($fullPath));
    $_GET = $get;
    $_POST = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/car_detailing_system/' . ltrim($path, '/');
    $_SERVER['SCRIPT_NAME'] = '/car_detailing_system/' . ltrim($path, '/');
    $_SESSION = [
        'user_id' => 1,
        'username' => 'admin',
        'user_role' => 'admin',
        'tenant_id' => 1,
        'tenant_name' => 'Default',
    ];

    ob_start();
    include basename($fullPath);
    ob_end_clean();
    if ($previousCwd !== false) {
        chdir($previousCwd);
    }
}

try {
    smoke_page('modules/fixed-assets/index.php');
    smoke_page('modules/reports/fixed_assets.php');
    fwrite(STDOUT, "[OK] Fixed assets pages loaded successfully." . PHP_EOL);
} catch (Throwable $e) {
    fwrite(STDERR, '[FAIL] ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
