<?php
/**
 * Shared helpers for the JSON API handlers.
 *
 * The accounting handlers (invoices, purchases, expenses, customers, reports) are pure
 * functions: they take the request parts as arguments and return
 * ['status' => int, 'body' => array]. They never echo, so scenario tests call them directly.
 */

class ApiHttpException extends RuntimeException
{
    private int $status;

    public function __construct(int $status, string $message)
    {
        parent::__construct($message);
        $this->status = $status;
    }

    public function status(): int
    {
        return $this->status;
    }
}

function jsonResponse($success, $data = null, $error = null, $meta = null)
{
    $response = ['success' => $success];
    if ($data !== null) $response['data'] = $data;
    if ($error !== null) $response['error'] = $error;
    if ($meta !== null) $response['meta'] = $meta;
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
}

function hasTenantColumn($pdo, $table)
{
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = ? AND column_name = 'tenant_id'");
        $stmt->execute([$table]);
        return $cache[$table] = ((int) $stmt->fetchColumn() > 0);
    } catch (Throwable $e) {
        return $cache[$table] = false;
    }
}

function api_ok($data = null, ?array $meta = null, int $status = 200): array
{
    $body = ['success' => true];
    if ($data !== null) {
        $body['data'] = $data;
    }
    if ($meta !== null) {
        $body['meta'] = $meta;
    }
    return ['status' => $status, 'body' => $body];
}

function api_require_permission(string $module): void
{
    if (!has_permission($module)) {
        throw new ApiHttpException(403, 'ليس لديك صلاحية');
    }
}

function api_session_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

/** Validate a Y-m-d query value; empty falls back to the default. */
function api_date(array $query, string $key, string $default): string
{
    $value = trim((string) ($query[$key] ?? ''));
    if ($value === '') {
        return $default;
    }
    $parsed = DateTime::createFromFormat('Y-m-d', $value);
    if (!$parsed || $parsed->format('Y-m-d') !== $value) {
        throw new ApiHttpException(422, 'تاريخ غير صالح: ' . $key);
    }
    return $value;
}

function api_page(array $query, int $perPage = 15): array
{
    $page = max(1, (int) ($query['page'] ?? 1));
    return [$page, $perPage, ($page - 1) * $perPage];
}

/** Map an exception thrown by a business function to an HTTP status and message. */
function api_error_response(Throwable $e): array
{
    if ($e instanceof ApiHttpException) {
        return ['status' => $e->status(), 'body' => ['success' => false, 'error' => $e->getMessage()]];
    }
    if ($e instanceof InvalidArgumentException) {
        return ['status' => 422, 'body' => ['success' => false, 'error' => $e->getMessage()]];
    }
    if ($e instanceof PDOException) {
        error_log('API database error: ' . $e->getMessage());
        return ['status' => 500, 'body' => ['success' => false, 'error' => 'Database error']];
    }
    if ($e instanceof RuntimeException) {
        return ['status' => 409, 'body' => ['success' => false, 'error' => $e->getMessage()]];
    }
    error_log('API error: ' . $e->getMessage());
    return ['status' => 500, 'body' => ['success' => false, 'error' => 'Server error']];
}

/** Run a handler and turn any exception into an error response. */
function api_dispatch(callable $handler): array
{
    try {
        return $handler();
    } catch (Throwable $e) {
        return api_error_response($e);
    }
}

function api_emit(array $result): void
{
    http_response_code((int) $result['status']);
    echo json_encode($result['body'], JSON_UNESCAPED_UNICODE);
}

function api_reason(array $input, string $fallback): string
{
    $reason = trim((string) ($input['reason'] ?? ''));
    return $reason !== '' ? $reason : $fallback;
}
