<?php
/** Google OAuth helpers. No third-party package is required. */
require_once __DIR__ . '/../config/google.php';

function google_oauth_available(): bool
{
    return GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== '';
}

function google_oauth_url(string $state, string $nonce): string
{
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => GOOGLE_OAUTH_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'nonce' => $nonce,
        'prompt' => 'select_account',
    ], '', '&', PHP_QUERY_RFC3986);
}

function google_post(string $url, array $data): array
{
    $body = http_build_query($data, '', '&', PHP_QUERY_RFC3986);
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\n",
        'content' => $body,
        'timeout' => 15,
        'ignore_errors' => true,
    ]]);
    $response = @file_get_contents($url, false, $context);
    $decoded = is_string($response) ? json_decode($response, true) : null;
    return is_array($decoded) ? $decoded : [];
}

function google_get_userinfo(string $accessToken): array
{
    $context = stream_context_create(['http' => [
        'header' => "Authorization: Bearer {$accessToken}\r\nAccept: application/json\r\n",
        'timeout' => 15,
        'ignore_errors' => true,
    ]]);
    $response = @file_get_contents('https://openidconnect.googleapis.com/v1/userinfo', false, $context);
    $decoded = is_string($response) ? json_decode($response, true) : null;
    return is_array($decoded) ? $decoded : [];
}

/** Add the OAuth identity column for existing installations once, safely. */
function ensure_google_auth_schema(mysqli $conn): void
{
    // Schema is provisioned by database/quizcraft_final.sql or the explicit upgrade.
    return;
}
