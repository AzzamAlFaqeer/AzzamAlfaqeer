<?php
$baseUrl = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
$redirectUrl = $baseUrl . '/modules/platform/annual_closing/index.php';
if (!empty($_GET)) {
    $redirectUrl .= '?' . http_build_query($_GET);
}
header('Location: ' . $redirectUrl);
exit;
