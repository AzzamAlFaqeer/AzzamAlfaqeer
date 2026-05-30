<?php
/**
 * DeepSeek AI Service Client
 *
 * Provides a simple interface to call DeepSeek's chat completion API.
 * DeepSeek's API is OpenAI-compatible, so we use the same request format.
 */

if (!defined('DEEPSEEK_API_KEY')) {
    require_once __DIR__ . '/../config/services.php';
}

/**
 * Send a chat completion request to DeepSeek AI.
 *
 * @param string $prompt The user prompt/message.
 * @param string $systemPrompt Optional system prompt.
 * @param string $model The model to use (default: deepseek-chat).
 * @param float $temperature Sampling temperature (default: 0.7).
 * @param int $maxTokens Maximum tokens in response (default: 2048).
 * @return string The AI response text.
 * @throws Exception On API errors.
 */
function deepseek_chat(
    string $prompt,
    string $systemPrompt = '',
    string $model = '',
    float $temperature = 0.7,
    int $maxTokens = 2048
): string {
    if (!defined('DEEPSEEK_API_KEY') || trim((string) DEEPSEEK_API_KEY) === '') {
        throw new Exception('DeepSeek API key is not configured. Set DEEPSEEK_API_KEY in the environment or .env file.');
    }

    $model = $model ?: DEEPSEEK_DEFAULT_MODEL;

    $messages = [];
    if ($systemPrompt !== '') {
        $messages[] = ['role' => 'system', 'content' => $systemPrompt];
    }
    $messages[] = ['role' => 'user', 'content' => $prompt];

    $payload = [
        'model' => $model,
        'messages' => $messages,
        'temperature' => $temperature,
        'max_tokens' => $maxTokens,
    ];

    $ch = curl_init(DEEPSEEK_API_URL . '/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . DEEPSEEK_API_KEY,
        ],
        CURLOPT_TIMEOUT => 60,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        throw new Exception('DeepSeek API request failed: ' . $error);
    }

    if ($httpCode !== 200) {
        $body = json_decode($response, true);
        $errorMsg = $body['error']['message'] ?? $response;
        throw new Exception("DeepSeek API error (HTTP $httpCode): $errorMsg");
    }

    $data = json_decode($response, true);
    return $data['choices'][0]['message']['content'] ?? '';
}

/**
 * Test the DeepSeek API connection.
 *
 * @return bool True if connection is successful.
 * @throws Exception On failure.
 */
function deepseek_test(): bool {
    $response = deepseek_chat('Say hello in Arabic.', '', 'deepseek-chat', 0.5, 50);
    return strlen($response) > 0;
}
