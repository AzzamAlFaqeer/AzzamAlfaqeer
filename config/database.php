<?php
/**
 * Database Configuration
 */

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/../includes/encoding.php';

$appDebug = PHP_SAPI === 'cli' || app_env('APP_DEBUG', '0') === '1';
error_reporting($appDebug ? E_ALL : E_ERROR | E_PARSE | E_WARNING);
ini_set('display_errors', $appDebug ? '1' : '0');
ini_set('display_startup_errors', $appDebug ? '1' : '0');
ini_set('log_errors', '1');

defined('DB_HOST') || define('DB_HOST', app_env('DB_HOST', 'localhost'));
defined('DB_PORT') || define('DB_PORT', app_env('DB_PORT', '5433'));
defined('DB_USERNAME') || define('DB_USERNAME', app_env('DB_USERNAME', 'postgres'));
defined('DB_PASSWORD') || define('DB_PASSWORD', app_env('DB_PASSWORD', ''));
defined('DB_NAME') || define('DB_NAME', app_env('DB_NAME', 'car_detailing_db'));
defined('DB_CHARSET') || define('DB_CHARSET', 'utf8');

try {
    $dsn = 'pgsql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD, $options);
    $pdo->exec("SET client_encoding TO 'UTF8'");
    $pdo->exec("SET TIME ZONE 'UTC'");
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    die($appDebug
        ? 'تعذر الاتصال بقاعدة البيانات: ' . $e->getMessage()
        : 'تعذر الاتصال بقاعدة البيانات. يرجى مراجعة الإعدادات أو المحاولة لاحقًا.');
}

function clean_input($data)
{
    $data = app_normalize_utf8(trim((string) $data));
    return stripslashes($data);
}

function show_message($message, $type = 'info')
{
    $alertClass = [
        'success' => 'alert-success',
        'error' => 'alert-danger',
        'warning' => 'alert-warning',
        'info' => 'alert-info',
    ];

    $class = $alertClass[$type] ?? 'alert-info';

    echo "<div class='alert {$class} alert-dismissible fade show' role='alert'>\n";
    echo htmlspecialchars((string) app_normalize_utf8($message), ENT_QUOTES, 'UTF-8');
    echo "<button type='button' class='btn-close' data-bs-dismiss='alert'></button>\n";
    echo '</div>';
}

function format_date($date)
{
    return date('Y-m-d H:i:s', strtotime((string) $date));
}
