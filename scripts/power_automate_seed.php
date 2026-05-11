<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/power_automate_seed_service.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script must be run from CLI.\n";
    exit(1);
}

$input = $argv[1] ?? '';
if ($input === '') {
    $stdin = stream_get_contents(STDIN);
    if (is_string($stdin) && trim($stdin) !== '') {
        $input = $stdin;
    }
}

$payload = [];
if ($input !== '') {
    $payload = json_decode($input, true);
    if (!is_array($payload)) {
        fwrite(STDERR, "Invalid JSON input.\n");
        exit(1);
    }
}

try {
    $result = pa_seed_execute($pdo, $payload);
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "Seeding failed: " . $e->getMessage() . PHP_EOL);
    exit(2);
}
