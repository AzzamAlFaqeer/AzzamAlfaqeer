<?php
/**
 * External Services Configuration
 *
 * API keys and service credentials.
 * Never commit real keys to version control.
 */

require_once __DIR__ . '/env.php';

// DeepSeek AI API Configuration (OpenAI-compatible)
defined('DEEPSEEK_API_KEY') || define('DEEPSEEK_API_KEY', app_env('DEEPSEEK_API_KEY', ''));
defined('DEEPSEEK_API_URL') || define('DEEPSEEK_API_URL', app_env('DEEPSEEK_API_URL', 'https://api.deepseek.com/v1'));
defined('DEEPSEEK_DEFAULT_MODEL') || define('DEEPSEEK_DEFAULT_MODEL', app_env('DEEPSEEK_MODEL', 'deepseek-chat'));

// Alias for backward compatibility
defined('OPENAI_API_KEY') || define('OPENAI_API_KEY', DEEPSEEK_API_KEY);
defined('OPENAI_API_URL') || define('OPENAI_API_URL', DEEPSEEK_API_URL);
defined('OPENAI_DEFAULT_MODEL') || define('OPENAI_DEFAULT_MODEL', DEEPSEEK_DEFAULT_MODEL);
