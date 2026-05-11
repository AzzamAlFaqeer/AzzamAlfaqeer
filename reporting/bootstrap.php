<?php

require_once __DIR__ . '/../config/database.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'Reporting\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $relativePath = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($relativePath)) {
        require_once $relativePath;
    }
});

function reporting_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $config = require __DIR__ . '/config/reporting.php';
    return $config;
}

