<?php
/**
 * QuizCraft - Core REST API Helpers
 * Standardized JSON responses, native PHP input validation, custom exception handling,
 * and structured request logging adapted for Core PHP + MySQLi.
 */

class QcApiError extends RuntimeException
{
    public int $statusCode;
    public string $errorCode;
    public array $details;

    public function __construct(int $statusCode, string $message, string $errorCode = 'API_ERROR', array $details = [])
    {
        parent::__construct($message);
        $this->statusCode = $statusCode;
        $this->errorCode = $errorCode;
        $this->details = $details;
    }
}

class QcApiValidationError extends QcApiError
{
    public function __construct(array $details, string $message = 'Validation failed')
    {
        parent::__construct(400, $message, 'VALIDATION_ERROR', $details);
    }
}

class QcApiLogger
{
    private float $startTime;
    private string $method;
    private string $url;
    private string $ip;
    private string $userAgent;

    public function __construct()
    {
        $this->startTime = microtime(true);
        $this->method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'CLI'));
        $this->url = (string)($_SERVER['REQUEST_URI'] ?? '/cli');
        $this->ip = (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $this->userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 0, 180);
    }

    public function log(int $status, ?string $error = null): void
    {
        $durationMs = (int)round((microtime(true) - $this->startTime) * 1000);
        $level = $status >= 500 ? 'ERROR' : ($status >= 400 ? 'WARN' : 'INFO');
        $record = [
            'method'    => $this->method,
            'url'       => $this->url,
            'status'    => $status,
            'duration'  => $durationMs,
            'ip'        => $this->ip,
            'userAgent' => $this->userAgent,
        ];
        if ($error !== null && $error !== '') {
            $record['error'] = $error;
        }
        $logDir = dirname(__DIR__) . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $line = '[' . gmdate('Y-m-d\TH:i:s\Z') . "] [$level] " . json_encode($record, JSON_UNESCAPED_SLASHES) . PHP_EOL;
        @file_put_contents($logDir . '/api-requests.log', $line, FILE_APPEND | LOCK_EX);
    }
}

function qc_api_json(int $status, array $payload): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
    }
    if ($status === 204) {
        return;
    }
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

function qc_api_ok($data = null, ?string $message = null, int $status = 200): void
{
    $payload = ['success' => true, 'data' => $data];
    if ($message !== null && $message !== '') {
        $payload['message'] = $message;
    }
    qc_api_json($status, $payload);
}

function qc_api_created($data = null, string $message = 'Created successfully'): void
{
    qc_api_ok($data, $message, 201);
}

function qc_api_no_content(): void
{
    qc_api_json(204, []);
}

function qc_api_paginated(array $items, int $page, int $limit, int $total): void
{
    $limit = max(1, $limit);
    $page = max(1, $page);
    qc_api_json(200, [
        'success' => true,
        'data' => array_values($items),
        'pagination' => [
            'page'       => $page,
            'limit'      => $limit,
            'total'      => $total,
            'totalPages' => (int)ceil($total / $limit),
        ],
    ]);
}

function qc_api_require_method(array $allowedMethods): string
{
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $allowed = array_map('strtoupper', $allowedMethods);
    if (!in_array($method, $allowed, true)) {
        if (!headers_sent()) {
            header('Allow: ' . implode(', ', $allowed));
        }
        throw new QcApiError(405, 'Method not allowed.', 'METHOD_NOT_ALLOWED');
    }
    return $method;
}

function qc_api_json_body(): array
{
    $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
    if ($contentType !== '' && strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        if ($raw === '' || $raw === false) {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new QcApiValidationError([['field' => 'body', 'message' => 'Invalid JSON request body.']]);
        }
        return $decoded;
    }
    return $_POST;
}

function qc_api_int($val, string $field, int $min = 1, int $max = PHP_INT_MAX, ?int $default = null): int
{
    if ($val === null || $val === '') {
        if ($default !== null) return $default;
        throw new QcApiValidationError([['field' => $field, 'message' => "$field is required."]]);
    }
    $filtered = filter_var($val, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($filtered === false) {
        throw new QcApiValidationError([['field' => $field, 'message' => "$field must be an integer between $min and $max."]]);
    }
    return (int)$filtered;
}

function qc_api_string($val, string $field, int $minLen = 1, int $maxLen = 255, ?string $default = null): string
{
    if ($val === null || trim((string)$val) === '') {
        if ($default !== null) return $default;
        throw new QcApiValidationError([['field' => $field, 'message' => "$field is required."]]);
    }
    if (!is_string($val) && !is_numeric($val)) {
        throw new QcApiValidationError([['field' => $field, 'message' => "$field must be a string."]]);
    }
    $clean = trim((string)$val);
    $len = mb_strlen($clean);
    if ($len < $minLen || $len > $maxLen) {
        throw new QcApiValidationError([['field' => $field, 'message' => "$field must be between $minLen and $maxLen characters."]]);
    }
    return $clean;
}

function qc_api_email($val, string $field = 'email'): string
{
    $clean = qc_api_string($val, $field, 3, 120);
    if (!filter_var($clean, FILTER_VALIDATE_EMAIL)) {
        throw new QcApiValidationError([['field' => $field, 'message' => 'Invalid email format.']]);
    }
    return strtolower($clean);
}

function qc_api_enum($val, string $field, array $allowed, ?string $default = null): string
{
    if ($val === null || $val === '') {
        if ($default !== null) return $default;
        throw new QcApiValidationError([['field' => $field, 'message' => "$field is required."]]);
    }
    $clean = trim((string)$val);
    if (!in_array($clean, $allowed, true)) {
        throw new QcApiValidationError([['field' => $field, 'message' => "$field must be one of: " . implode(', ', $allowed)]]);
    }
    return $clean;
}

function qc_api_handle(callable $handler): void
{
    $logger = new QcApiLogger();
    try {
        $handler($logger);
        $status = http_response_code() ?: 200;
        $logger->log((int)$status);
    } catch (QcApiError $e) {
        $payload = [
            'success' => false,
            'error'   => $e->getMessage(),
            'code'    => $e->errorCode,
        ];
        if (!empty($e->details)) {
            $payload['details'] = $e->details;
        }
        qc_api_json($e->statusCode, $payload);
        $logger->log($e->statusCode, $e->getMessage());
    } catch (mysqli_sql_exception $e) {
        if ((int)$e->getCode() === 1062) {
            qc_api_json(409, [
                'success' => false,
                'error'   => 'Resource already exists.',
                'code'    => 'DUPLICATE_ERROR',
            ]);
            $logger->log(409, 'Duplicate key');
        } else {
            error_log('API SQL error: ' . $e->getMessage());
            qc_api_json(500, [
                'success' => false,
                'error'   => 'Internal server error.',
                'code'    => 'INTERNAL_ERROR',
            ]);
            $logger->log(500, 'Database query error');
        }
    } catch (Throwable $e) {
        error_log('API unexpected error: ' . $e->getMessage());
        qc_api_json(500, [
            'success' => false,
            'error'   => 'Internal server error.',
            'code'    => 'INTERNAL_ERROR',
        ]);
        $logger->log(500, $e->getMessage());
    }
}
