<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/power_automate_seed_service.php';

header('Content-Type: application/json; charset=UTF-8');

function pa_normalize_token(string $token): string
{
    $token = trim($token);
    if ($token === '') {
        return '';
    }

    if (
        (str_starts_with($token, '"') && str_ends_with($token, '"'))
        || (str_starts_with($token, "'") && str_ends_with($token, "'"))
    ) {
        $token = substr($token, 1, -1);
    }

    return trim($token);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'Method not allowed. Use POST.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$configuredToken = pa_normalize_token((string) (
    getenv('POWER_AUTOMATE_SEED_TOKEN')
    ?: ($_SERVER['POWER_AUTOMATE_SEED_TOKEN'] ?? '')
    ?: ($_ENV['POWER_AUTOMATE_SEED_TOKEN'] ?? '')
));
if ($configuredToken === '') {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'POWER_AUTOMATE_SEED_TOKEN is not configured on the server.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$requestToken = pa_normalize_token((string) ($_SERVER['HTTP_X_PA_TOKEN'] ?? ''));

if ($requestToken === '') {
    $authHeader = trim((string) ($_SERVER['HTTP_AUTHORIZATION'] ?? ''));
    if ($authHeader !== '' && stripos($authHeader, 'Bearer ') === 0) {
        $requestToken = pa_normalize_token(substr($authHeader, 7));
    }
}

$rawBody = file_get_contents('php://input');
$payload = json_decode($rawBody ?: '{}', true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid JSON payload.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($requestToken === '') {
    $requestToken = pa_normalize_token((string) ($payload['token'] ?? ''));
}

if (!hash_equals($configuredToken, $requestToken)) {
    http_response_code(401);
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid token.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $result = pa_seed_execute($pdo, $payload);
    http_response_code(200);
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
