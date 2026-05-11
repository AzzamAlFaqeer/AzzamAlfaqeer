<?php
/**
 * React App Entry Point
 * This page serves the React SPA for authenticated users.
 * It loads the built React assets and provides the shell for the SPA.
 */
require_once 'config/database.php';
require_once 'includes/auth.php';

if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}

require_tenant();

$baseUrl = '/car_detailing_system';
$distPath = __DIR__ . '/frontend/dist';
$indexHtml = $distPath . '/index.html';

if (!file_exists($indexHtml)) {
    die('React app not built yet. Run: cd frontend && npm run build');
}

$html = file_get_contents($indexHtml);

$html = str_replace(
    '<title>frontend</title>',
    '<title>نظام إدارة محل التلميع - لوحة التحكم</title>',
    $html
);

header('Content-Type: text/html; charset=UTF-8');
echo $html;
