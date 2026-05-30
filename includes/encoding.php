<?php

if (defined('APP_UTF8_BOOTSTRAPPED')) {
    return;
}

define('APP_UTF8_BOOTSTRAPPED', true);

function app_utf8_is_valid(string $text): bool
{
    return preg_match('//u', $text) === 1;
}

function app_utf8_has_suspicious_markers(string $text): bool
{
    return preg_match('/(?:Ã|Â|â€|Ø|Ù|ط|ظ)/u', $text) === 1;
}

function app_utf8_score(string $text): array
{
    $arabicCount = preg_match_all('/[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}]/u', $text) ?: 0;
    $suspiciousCount = preg_match_all('/(?:Ã|Â|â€|Ø|Ù|ط|ظ)/u', $text) ?: 0;

    return [
        'arabic' => $arabicCount,
        'suspicious' => $suspiciousCount,
    ];
}

function app_utf8_candidate_is_better(string $current, string $candidate): bool
{
    $currentScore = app_utf8_score($current);
    $candidateScore = app_utf8_score($candidate);

    if ($candidateScore['arabic'] > $currentScore['arabic']) {
        return true;
    }

    if (
        $candidateScore['arabic'] === $currentScore['arabic']
        && $candidateScore['suspicious'] < $currentScore['suspicious']
    ) {
        return true;
    }

    return false;
}

function app_utf8_repair_text(string $text): string
{
    if ($text === '' || !app_utf8_has_suspicious_markers($text)) {
        return $text;
    }

    $best = $text;

    for ($i = 0; $i < 3; $i++) {
        try {
            $candidate = mb_convert_encoding($best, 'Windows-1252', 'UTF-8');
        } catch (ValueError $e) {
            break;
        }

        if (!is_string($candidate) || $candidate === '' || $candidate === $best || !app_utf8_is_valid($candidate)) {
            break;
        }

        if (!app_utf8_candidate_is_better($best, $candidate)) {
            break;
        }

        $best = $candidate;
    }

    return $best;
}

function app_normalize_utf8($value)
{
    if (is_array($value)) {
        foreach ($value as $key => $item) {
            $value[$key] = app_normalize_utf8($item);
        }

        return $value;
    }

    if (!is_string($value)) {
        return $value;
    }

    if (str_starts_with($value, "\xEF\xBB\xBF")) {
        $value = substr($value, 3);
    }

    return app_utf8_repair_text($value);
}

function app_response_is_textual(): bool
{
    if (PHP_SAPI === 'cli') {
        return false;
    }

    foreach (headers_list() as $header) {
        if (stripos($header, 'Content-Type:') !== 0) {
            continue;
        }

        $contentType = strtolower(trim(substr($header, strlen('Content-Type:'))));

        return str_starts_with($contentType, 'text/')
            || str_starts_with($contentType, 'application/json')
            || str_starts_with($contentType, 'application/javascript')
            || str_starts_with($contentType, 'application/xml')
            || str_contains($contentType, 'xhtml+xml');
    }

    return true;
}

function app_utf8_output_buffer(string $buffer): string
{
    if ($buffer === '' || !app_response_is_textual()) {
        return $buffer;
    }

    return app_normalize_utf8($buffer);
}

function app_bootstrap_utf8(): void
{
    ini_set('default_charset', 'UTF-8');

    if (extension_loaded('mbstring')) {
        mb_internal_encoding('UTF-8');
        mb_http_output('UTF-8');
    }

    if (PHP_SAPI === 'cli') {
        return;
    }

    if (!headers_sent()) {
        header('Content-Type: text/html; charset=UTF-8');
    }

    if (ob_get_level() === 0) {
        ob_start('app_utf8_output_buffer');
    }
}

app_bootstrap_utf8();
