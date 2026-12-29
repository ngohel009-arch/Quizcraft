<?php
/**
 * QuizCraft - Safe .env Updater for Super Admin Gmail & Gemini Settings
 * Only modifies explicitly whitelisted QC_* keys while preserving all other
 * environment variables, comments, and blank lines.
 */

if (!defined('QC_ROOT')) {
    require_once __DIR__ . '/../config/app.php';
}

const QC_ENV_WRITABLE_KEYS = [
    'QC_MAIL_MODE',
    'QC_SMTP_HOST',
    'QC_SMTP_PORT',
    'QC_SMTP_SECURE',
    'QC_SMTP_USER',
    'QC_SMTP_PASS',
    'QC_MAIL_FROM',
    'QC_MAIL_FROM_NAME',
    'QC_AI_URL',
    'QC_AI_KEY',
    'QC_AI_MODEL',
];

const QC_GEMINI_API_URL = 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions';

const QC_GEMINI_MODELS = [
    'gemini-2.5-flash' => 'Gemini 2.5 Flash (Recommended)',
    'gemini-2.5-pro'   => 'Gemini 2.5 Pro',
    'gemini-2.0-flash' => 'Gemini 2.0 Flash',
];

function qc_env_format_value(string $value): string
{
    $clean = str_replace(["\r", "\n", "\0", '"'], '', trim($value));
    if ($clean === '') {
        return '';
    }
    if (preg_match('/[\s#\'=]/', $clean)) {
        return '"' . $clean . '"';
    }
    return $clean;
}

function qc_secret_mask(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    if (strlen($value) <= 6) {
        return str_repeat('•', strlen($value));
    }
    return '••••' . substr($value, -4);
}

/**
 * Updates whitelisted keys in QC_ROOT/.env atomically without disturbing any
 * unrelated lines or keys.
 *
 * @param array<string,string|int> $updates
 * @return array{0:bool,1:string}
 */
function qc_env_update(array $updates): array
{
    $envPath = QC_ROOT . '/.env';
    if (is_file($envPath) && !is_writable($envPath)) {
        return [false, '.env file is not writable by the web server. Please check file permissions.'];
    }
    if (!is_file($envPath) && !is_writable(QC_ROOT)) {
        return [false, 'Project folder is not writable to create .env.'];
    }

    $filtered = [];
    foreach ($updates as $key => $val) {
        if (!in_array($key, QC_ENV_WRITABLE_KEYS, true)) {
            continue;
        }
        $filtered[$key] = str_replace(["\r", "\n", "\0", '"'], '', trim((string) $val));
    }
    if (!$filtered) {
        return [false, 'No valid settings were provided to update.'];
    }

    $lines = is_file($envPath) ? (file($envPath, FILE_IGNORE_NEW_LINES) ?: []) : [];
    $seen = [];
    $newLines = [];

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || $trimmed[0] === '#' || !str_contains($trimmed, '=')) {
            $newLines[] = $line;
            continue;
        }
        [$k] = explode('=', $trimmed, 2);
        $k = trim($k);
        if (array_key_exists($k, $filtered)) {
            $newLines[] = $k . '=' . qc_env_format_value($filtered[$k]);
            $seen[$k] = true;
        } else {
            $newLines[] = $line;
        }
    }

    $missing = array_diff_key($filtered, $seen);
    if ($missing) {
        if ($newLines && trim((string) end($newLines)) !== '') {
            $newLines[] = '';
        }
        foreach ($missing as $k => $v) {
            $newLines[] = $k . '=' . qc_env_format_value($v);
        }
    }

    $content = implode(PHP_EOL, $newLines) . PHP_EOL;
    $tmpPath = $envPath . '.tmp.' . bin2hex(random_bytes(4));
    $written = @file_put_contents($tmpPath, $content, LOCK_EX);
    if ($written === false) {
        return [false, 'Failed to write temporary .env file.'];
    }

    if (!@rename($tmpPath, $envPath)) {
        @unlink($tmpPath);
        if (@file_put_contents($envPath, $content, LOCK_EX) === false) {
            return [false, 'Failed to update .env file. Please check file permissions.'];
        }
    }

    foreach ($filtered as $k => $v) {
        putenv($k . '=' . $v);
    }

    return [true, 'Settings saved to .env successfully.'];
}
