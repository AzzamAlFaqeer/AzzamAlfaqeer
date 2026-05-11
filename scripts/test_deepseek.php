<?php
/**
 * Test script to verify DeepSeek AI API connection.
 * Run: php scripts/test_deepseek.php
 */

require_once __DIR__ . '/../includes/deepseek_client.php';

echo "Testing DeepSeek AI connection...\n";
echo "API URL: " . DEEPSEEK_API_URL . "\n";
echo "Model: " . DEEPSEEK_DEFAULT_MODEL . "\n\n";

try {
    echo "Sending test request...\n";
    $response = deepseek_chat('Say hello in Arabic.', '', 'deepseek-chat', 0.5, 50);
    echo "Response: $response\n\n";
    echo "Connection successful!\n";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
