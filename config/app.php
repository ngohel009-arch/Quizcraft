<?php
/** Environment bootstrap. Existing server variables take precedence over .env. */
if (!defined('QC_ROOT')) define('QC_ROOT', dirname(__DIR__));
if (!function_exists('qc_env')) {
    /** Reads environment variables safely even on hosts where putenv()/getenv() is restricted. */
    function qc_env(string $key, ?string $default = null): ?string {
        $val = @getenv($key);
        if ($val !== false) return $val;
        if (array_key_exists($key, $_ENV)) return (string)$_ENV[$key];
        if (array_key_exists($key, $_SERVER)) return (string)$_SERVER[$key];
        return $default;
    }
}
$envFile = QC_ROOT . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key); $value = trim($value);
        if (!preg_match('/^QC_[A-Z0-9_]+$/', $key)) continue;
        if (strlen($value) >= 2 && (($value[0] === '"' && substr($value,-1) === '"') || ($value[0] === "'" && substr($value,-1) === "'"))) $value = substr($value,1,-1);
        if (qc_env($key) === null) {
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            if (function_exists('putenv')) @putenv($key . '=' . $value);
        }
    }
}
date_default_timezone_set(qc_env('QC_TIMEZONE') ?: 'Asia/Kolkata');
if (!is_dir(QC_ROOT . '/storage/logs')) @mkdir(QC_ROOT . '/storage/logs', 0755, true);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', QC_ROOT . '/storage/logs/php-error.log');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
error_reporting(E_ALL);
set_exception_handler(function (Throwable $error): void {
    $ref = bin2hex(random_bytes(6));
    error_log('Reference ' . $ref . ': ' . $error);
    if (PHP_SAPI === 'cli') { fwrite(STDERR, 'Operation failed. Reference ' . $ref . PHP_EOL); exit(1); }
    http_response_code(500);
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') || str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        header('Content-Type: application/json');
        echo json_encode(['success'=>false,'message'=>'Unable to complete the request. Please retry.','reference'=>$ref]);
    } else {
        echo '<!doctype html><html lang="en"><meta name="viewport" content="width=device-width,initial-scale=1"><title>QuizCraft request error</title><main style="font:18px system-ui;max-width:40rem;margin:10vh auto;padding:2rem"><h1>We could not complete that request</h1><p>Please retry. If the problem continues, contact your administrator with reference ' . $ref . '.</p><button onclick="history.back()">Go back</button></main></html>';
    }
});
if (PHP_SAPI !== 'cli') {
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0)>8*1024*1024) { http_response_code(413); exit('Request is too large.'); }
    header("Content-Security-Policy-Report-Only: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com; font-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.gstatic.com; img-src 'self' data: https:; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'self'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(self), microphone=(), geolocation=()');
    header('Cache-Control: no-store');
}
