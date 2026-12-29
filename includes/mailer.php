<?php
/**
 * QuizCraft - Professional Mailer & Notification System
 * ------------------------------------------------------------------
 * RFC-compliant, responsive, multi-client HTML email templates with 
 * SMTP (TLS/SSL + AUTH LOGIN), PHP mail(), and file log fallback.
 */

require_once __DIR__ . '/../config/mail.php';

/** Directory where 'log' mode writes the rendered emails. */
function mail_log_dir(): string
{
    $dir = __DIR__ . '/../storage/mail';
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    return $dir;
}

/**
 * Sanitizes strings from any mojibake UTF-8 corruption.
 */
function clean_mojibake(string $str): string
{
    $map = [
        'â€”' => ' - ',
        'â€“' => ' - ',
        'â†’' => ' -> ',
        'â€˜' => "'",
        'â€™' => "'",
        'â€œ' => '"',
        'â€' => '"',
        'Â·'   => ' · ',
        'Ã¢Å“â€œ' => '✓',
        'Ã¢â‚¬â€' => '-'
    ];
    return strtr($str, $map);
}

/**
 * RFC 2047 compliant Subject encoder for safe SMTP email delivery.
 */
function encode_email_subject(string $subject): string
{
    $clean = clean_mojibake($subject);
    if (preg_match('/[^\x20-\x7E]/', $clean)) {
        return '=?UTF-8?B?' . base64_encode($clean) . '?=';
    }
    return $clean;
}

/**
 * Simple alias for legacy callsites.
 * Returns true on success, false otherwise.
 */
function send_email($to, $subject, $htmlBody): bool
{
    [$ok, $message] = send_mail($to, $subject, $htmlBody);
    return (bool)$ok;
}

/**
 * Send an HTML email.
 * Returns [bool $ok, string $message].
 */
function send_mail($to, $subject, $htmlBody): array
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return [false, 'The recipient email address is invalid.'];
    }

    $cleanSubject = clean_mojibake($subject);

    if (MAIL_MODE === 'smtp' && !SMTP_CONFIGURED) {
        return [false, 'Gmail SMTP is not configured. Open Admin > Email Settings to configure SMTP credentials.'];
    }

    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . '>',
        'Reply-To: ' . MAIL_FROM,
    ];

    switch (MAIL_MODE) {
        case 'gmail_relay':
            return gmail_relay_send($to, $cleanSubject, $htmlBody);

        case 'brevo':
            return brevo_send($to, $cleanSubject, $htmlBody);

        case 'smtp':
            return smtp_send($to, $cleanSubject, $htmlBody);

        case 'mail':
            $encodedSubj = encode_email_subject($cleanSubject);
            $ok = @mail($to, $encodedSubj, $htmlBody, implode("\r\n", $headers));
            return [$ok, $ok ? 'Email sent.' : 'PHP mail() failed - no mail server configured.'];

        default: // Explicit local development only
            if (MAIL_MODE !== 'log' || qc_env('QC_ENV') !== 'development') return [false, 'Email delivery is not configured.'];
            $file = mail_log_dir() . '/' . date('Ymd-His') . '-' . preg_replace('/[^a-z0-9]+/i', '_', $to) . '.html';
            $dump = "<!-- To: {$to}\n     Subject: {$cleanSubject}\n     Sent: " . date('c') . " -->\n" . $htmlBody;
            $ok = @file_put_contents($file, $dump) !== false;
            return [$ok, $ok ? 'Email written to storage/mail/' : 'Could not write the mail log file.'];
    }
}

/** Sends email (with optional PDF attachments) via user's own Google Apps Script HTTPS relay (port 443). */
function gmail_relay_send(string $to, string $subject, string $htmlBody, array $attachments = []): array
{
    $url = defined('GMAIL_RELAY_URL') ? trim((string)GMAIL_RELAY_URL) : '';
    $secret = defined('GMAIL_RELAY_SECRET') ? (string)GMAIL_RELAY_SECRET : '';
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL) || !str_starts_with(strtolower($url), 'https://')) {
        $msg = 'Gmail relay URL is missing or invalid. Set QC_GMAIL_RELAY_URL (https://script.google.com/...) in .env.';
        error_log('[QuizCraft Mail] ' . $msg);
        return [false, $msg];
    }
    if (!function_exists('curl_init')) {
        return [false, 'cURL extension is required for Gmail HTTPS relay.'];
    }

    $relayAtts = [];
    foreach ($attachments as $att) {
        $bytes = (string)($att['bytes'] ?? '');
        if ($bytes === '') continue;
        $relayAtts[] = [
            'filename'      => preg_replace('/[^A-Za-z0-9._-]+/', '_', (string)($att['filename'] ?? 'document.pdf')) ?: 'document.pdf',
            'mime'          => (string)($att['mime'] ?? 'application/pdf'),
            'contentBase64' => base64_encode($bytes),
        ];
    }

    $payload = json_encode([
        'secret'      => $secret,
        'to'          => $to,
        'subject'     => $subject,
        'html'        => $htmlBody,
        'fromName'    => MAIL_FROM_NAME,
        'attachments' => $relayAtts,
    ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    ]);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        $msg = 'Gmail relay request failed: ' . $err;
        error_log('[QuizCraft Mail] ' . $msg);
        return [false, $msg];
    }
    $decoded = json_decode((string)$resp, true);
    if ($code >= 200 && $code < 300 && is_array($decoded) && !empty($decoded['ok'])) {
        return [true, 'Email sent via Gmail HTTPS relay.'];
    }
    $errDetail = is_array($decoded) ? (string)($decoded['error'] ?? '') : mb_substr(strip_tags((string)$resp), 0, 200);
    $msg = 'Gmail relay returned HTTP ' . $code . ': ' . ($errDetail ?: 'Unexpected response.');
    error_log('[QuizCraft Mail] ' . $msg . ' (to=' . $to . ')');
    return [false, $msg];
}

/** Sends email via Brevo HTTPS API (port 443 cURL — works on InfinityFree where SMTP/mail() are blocked). */
function brevo_send(string $to, string $subject, string $htmlBody): array
{
    $apiKey = defined('BREVO_API_KEY') ? trim((string)BREVO_API_KEY) : '';
    if ($apiKey === '') {
        return [false, 'Brevo API key is missing. Set QC_BREVO_API_KEY in .env.'];
    }
    if (!function_exists('curl_init')) {
        return [false, 'cURL extension is required for Brevo HTTPS email delivery.'];
    }
    $payload = json_encode([
        'sender'      => ['name' => MAIL_FROM_NAME, 'email' => MAIL_FROM],
        'to'          => [['email' => $to]],
        'subject'     => $subject,
        'htmlContent' => $htmlBody,
    ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init('https://api.brevo.com/v3/smtp/email');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => [
            'accept: application/json',
            'api-key: ' . $apiKey,
            'content-type: application/json',
        ],
    ]);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        $msg = 'Brevo request failed: ' . $err;
        error_log('[QuizCraft Mail] ' . $msg);
        return [false, $msg];
    }
    if ($code >= 200 && $code < 300) {
        return [true, 'Email sent via Brevo HTTPS API.'];
    }
    $msg = 'Brevo API returned HTTP ' . $code . ': ' . mb_substr((string)$resp, 0, 250);
    error_log('[QuizCraft Mail] ' . $msg . ' (from=' . MAIL_FROM . ', to=' . $to . ')');
    return [false, $msg];
}

/** Minimal SMTP client (ESMTP + STARTTLS + AUTH LOGIN). */
function smtp_send($to, $subject, $htmlBody): array
{
    $host = SMTP_SECURE === 'ssl' ? 'ssl://' . SMTP_HOST : SMTP_HOST;
    $errno = 0;
    $errstr = '';
    $socket = @fsockopen($host, SMTP_PORT, $errno, $errstr, 20);
    if (!$socket) {
        return [false, 'Could not connect to SMTP server: ' . ($errstr ?: 'Connection error')];
    }
    stream_set_timeout($socket, 20);

    $read = function () use ($socket) {
        $data = '';
        while ($line = fgets($socket, 515)) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };
    $cmd = function ($command, $expect) use ($socket, $read) {
        if ($command !== null) {
            fwrite($socket, $command . "\r\n");
        }
        $response = $read();
        $code = (int) substr(trim($response), 0, 3);
        if (!in_array($code, (array) $expect, true)) {
            throw new RuntimeException('SMTP error: ' . trim($response));
        }
        return $response;
    };

    try {
        $cmd(null, 220);
        $cmd('EHLO quizcraft.local', 250);

        if (SMTP_SECURE === 'tls') {
            $cmd('STARTTLS', 220);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Unable to start TLS encryption.');
            }
            $cmd('EHLO quizcraft.local', 250);
        }

        if (SMTP_USER !== '') {
            $cmd('AUTH LOGIN', 334);
            $cmd(base64_encode(SMTP_USER), 334);
            $cmd(base64_encode(SMTP_PASS), 235);
        }

        $cmd('MAIL FROM:<' . MAIL_FROM . '>', 250);
        $cmd('RCPT TO:<' . $to . '>', [250, 251]);
        $cmd('DATA', 354);

        $encodedSubject = encode_email_subject($subject);

        $message = 'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . ">\r\n"
            . 'To: <' . $to . ">\r\n"
            . 'Subject: ' . $encodedSubject . "\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . 'Date: ' . date('r') . "\r\n\r\n"
            . str_replace("\n.", "\n..", $htmlBody) . "\r\n.";
        $cmd($message, 250);
        $cmd('QUIT', [221, 250]);
        fclose($socket);
        return [true, 'Email sent through SMTP successfully.'];
    } catch (Throwable $e) {
        @fclose($socket);
        return [false, $e->getMessage()];
    }
}

/**
 * Send an HTML email with one or more binary attachments (e.g., PDF report + Certificate PDF).
 * Each attachment entry: ['bytes' => string, 'filename' => string, 'mime' => string]
 * Returns [bool $ok, string $message].
 */
function send_mail_with_attachments(
    string $to,
    string $subject,
    string $htmlBody,
    array $attachments
): array {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return [false, 'The recipient email address is invalid.'];
    }
    $cleanSubject = clean_mojibake($subject);
    if (MAIL_MODE === 'smtp' && !SMTP_CONFIGURED) {
        return [false, 'Gmail SMTP is not configured. Open Admin > Gmail & Gemini AI to configure SMTP credentials.'];
    }

    $boundary = 'qc_bound_' . bin2hex(random_bytes(12));
    $body = "--{$boundary}\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n\r\n"
        . $htmlBody . "\r\n\r\n";

    $savedFiles = [];
    foreach ($attachments as $att) {
        $bytes = (string)($att['bytes'] ?? '');
        if ($bytes === '') continue;
        $safeFilename = preg_replace('/[^A-Za-z0-9._-]+/', '_', (string)($att['filename'] ?? 'document.pdf')) ?: 'document.pdf';
        $mimeType = (string)($att['mime'] ?? 'application/pdf');
        $body .= "--{$boundary}\r\n"
            . "Content-Type: {$mimeType}; name=\"{$safeFilename}\"\r\n"
            . "Content-Transfer-Encoding: base64\r\n"
            . "Content-Disposition: attachment; filename=\"{$safeFilename}\"\r\n\r\n"
            . chunk_split(base64_encode($bytes)) . "\r\n";
        $savedFiles[] = ['name' => $safeFilename, 'bytes' => $bytes];
    }
    $body .= "--{$boundary}--";

    if (MAIL_MODE === 'gmail_relay') {
        return gmail_relay_send($to, $cleanSubject, $htmlBody, $attachments);
    }

    if (MAIL_MODE === 'smtp') {
        $host = SMTP_SECURE === 'ssl' ? 'ssl://' . SMTP_HOST : SMTP_HOST;
        $errno = 0; $errstr = '';
        $socket = @fsockopen($host, SMTP_PORT, $errno, $errstr, 20);
        if (!$socket) {
            return [false, 'Could not connect to SMTP server: ' . ($errstr ?: 'Connection error')];
        }
        stream_set_timeout($socket, 25);
        $read = function () use ($socket) {
            $data = '';
            while ($line = fgets($socket, 515)) {
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') break;
            }
            return $data;
        };
        $cmd = function ($command, $expect) use ($socket, $read) {
            if ($command !== null) fwrite($socket, $command . "\r\n");
            $response = $read();
            $code = (int) substr(trim($response), 0, 3);
            if (!in_array($code, (array)$expect, true)) {
                throw new RuntimeException('SMTP error: ' . trim($response));
            }
            return $response;
        };
        try {
            $cmd(null, 220);
            $cmd('EHLO quizcraft.local', 250);
            if (SMTP_SECURE === 'tls') {
                $cmd('STARTTLS', 220);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('Unable to start TLS encryption.');
                }
                $cmd('EHLO quizcraft.local', 250);
            }
            if (SMTP_USER !== '') {
                $cmd('AUTH LOGIN', 334);
                $cmd(base64_encode(SMTP_USER), 334);
                $cmd(base64_encode(SMTP_PASS), 235);
            }
            $cmd('MAIL FROM:<' . MAIL_FROM . '>', 250);
            $cmd('RCPT TO:<' . $to . '>', [250, 251]);
            $cmd('DATA', 354);
            $encodedSubject = encode_email_subject($cleanSubject);
            $message = 'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . ">\r\n"
                . 'To: <' . $to . ">\r\n"
                . 'Subject: ' . $encodedSubject . "\r\n"
                . "MIME-Version: 1.0\r\n"
                . "Content-Type: multipart/mixed; boundary=\"{$boundary}\"\r\n"
                . 'Date: ' . date('r') . "\r\n\r\n"
                . str_replace("\n.", "\n..", $body) . "\r\n.";
            $cmd($message, 250);
            $cmd('QUIT', [221, 250]);
            fclose($socket);
            return [true, 'Email with PDF attachment(s) sent successfully.'];
        } catch (Throwable $e) {
            @fclose($socket);
            return [false, $e->getMessage()];
        }
    }

    if (MAIL_MODE === 'mail') {
        $headers = [
            'MIME-Version: 1.0',
            "Content-Type: multipart/mixed; boundary=\"{$boundary}\"",
            'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . '>',
            'Reply-To: ' . MAIL_FROM,
        ];
        $ok = @mail($to, encode_email_subject($cleanSubject), $body, implode("\r\n", $headers));
        return [$ok, $ok ? 'Email with PDF attachment(s) sent.' : 'PHP mail() failed - no mail server configured.'];
    }

    if (MAIL_MODE === 'log' && getenv('QC_ENV') === 'development') {
        $base = date('Ymd-His') . '-' . preg_replace('/[^a-z0-9]+/i', '_', $to);
        $names = implode(', ', array_column($savedFiles, 'name'));
        $ok1 = @file_put_contents(mail_log_dir() . '/' . $base . '.html', "<!-- To: {$to}\nSubject: {$cleanSubject}\nAttachments: {$names} -->\n" . $htmlBody) !== false;
        foreach ($savedFiles as $sf) {
            @file_put_contents(mail_log_dir() . '/' . $base . '-' . $sf['name'], $sf['bytes']);
        }
        return [$ok1, $ok1 ? 'Email + PDF(s) saved to storage/mail/' : 'Could not write mail log.'];
    }

    return [false, 'Email delivery is not configured.'];
}

/**
 * Send an HTML email with a single binary attachment (e.g., PDF report).
 * Returns [bool $ok, string $message].
 */
function send_mail_with_attachment(
    string $to,
    string $subject,
    string $htmlBody,
    string $attachmentBytes,
    string $attachmentFilename,
    string $mimeType = 'application/pdf'
): array {
    return send_mail_with_attachments($to, $subject, $htmlBody, [[
        'bytes' => $attachmentBytes,
        'filename' => $attachmentFilename,
        'mime' => $mimeType,
    ]]);
}

/**
 * Universal Master Email Template for QuizCraft
 * Produces crisp, beautiful, responsive emails across all clients.
 */
function render_quizcraft_master_email(array $data): string
{
    $badgeText  = htmlspecialchars(clean_mojibake($data['badge'] ?? 'ACADEMIC PORTAL'), ENT_QUOTES, 'UTF-8');
    $badgeColor = htmlspecialchars($data['badge_color'] ?? '#F59E0B', ENT_QUOTES, 'UTF-8');
    $recipient  = htmlspecialchars(clean_mojibake($data['recipient_name'] ?? 'User'), ENT_QUOTES, 'UTF-8');
    $headline   = htmlspecialchars(clean_mojibake($data['headline'] ?? ''), ENT_QUOTES, 'UTF-8');
    $bodyHtml   = clean_mojibake($data['body_html'] ?? '');
    $ctaText    = !empty($data['cta_text']) ? htmlspecialchars(clean_mojibake($data['cta_text']), ENT_QUOTES, 'UTF-8') : '';
    $ctaUrl     = !empty($data['cta_url']) ? htmlspecialchars($data['cta_url'], ENT_QUOTES, 'UTF-8') : '';
    $footerNote = htmlspecialchars(clean_mojibake($data['footer_note'] ?? 'Automated message from QuizCraft Academic Platform. Please do not reply.'), ENT_QUOTES, 'UTF-8');

    $headlineBlock = '';
    if ($headline !== '') {
        $headlineBlock = '<h3 style="font-size: 18px; font-weight: 700; color: #F1F5F9; margin: 0 0 16px 0;">' . $headline . '</h3>';
    }

    $ctaBlock = '';
    if ($ctaText !== '' && $ctaUrl !== '') {
        $ctaBlock = <<<HTML
        <div style="text-align: center; margin: 32px 0 24px 0;">
          <a href="{$ctaUrl}" target="_blank" style="display: inline-block; background: linear-gradient(135deg, #4F46E5 0%, #6366F1 100%); color: #ffffff; font-size: 15px; font-weight: 700; text-decoration: none; padding: 14px 32px; border-radius: 8px; box-shadow: 0 4px 14px rgba(79, 70, 229, 0.35); letter-spacing: 0.3px;">
            {$ctaText} &rarr;
          </a>
        </div>
HTML;
    }

    return <<<HTML
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>QuizCraft Notification</title>
</head>
<body style="margin: 0; padding: 32px 16px; background-color: #090D16; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; -webkit-font-smoothing: antialiased; color: #E2E8F0;">
  <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0">
    <tr>
      <td align="center">
        <!-- Main Email Container -->
        <table role="presentation" width="560" border="0" cellpadding="0" cellspacing="0" style="max-width: 560px; width: 100%; background-color: #111827; border: 1px solid #1E293B; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);">
          
          <!-- Header Banner -->
          <tr>
            <td style="padding: 28px 32px; background: linear-gradient(135deg, #1E1B4B 0%, #0F172A 100%); border-bottom: 1px solid #1E293B;">
              <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0">
                <tr>
                  <td>
                    <div style="font-size: 24px; font-weight: 800; color: #FFFFFF; letter-spacing: -0.5px;">
                      Quiz<span style="color: #F59E0B;">Craft</span>
                    </div>
                    <div style="font-size: 11px; font-weight: 700; color: {$badgeColor}; letter-spacing: 1.5px; margin-top: 4px; text-transform: uppercase;">
                      {$badgeText}
                    </div>
                  </td>
                  <td align="right" style="vertical-align: middle;">
                    <div style="display: inline-block; padding: 6px 12px; background-color: rgba(255, 255, 255, 0.06); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 20px; font-size: 11px; color: #94A3B8; font-weight: 600;">
                      Official Notification
                    </div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Main Content Area -->
          <tr>
            <td style="padding: 36px 32px; background-color: #111827;">
              <p style="font-size: 16px; font-weight: 600; color: #F8FAFC; margin: 0 0 12px 0;">
                Hello {$recipient},
              </p>
              
              {$headlineBlock}
              
              <div style="color: #94A3B8; font-size: 14px; line-height: 1.6;">
                {$bodyHtml}
              </div>

              {$ctaBlock}

              <div style="margin-top: 28px; padding-top: 20px; border-top: 1px solid #1E293B;">
                <p style="font-size: 13px; color: #64748B; margin: 0;">
                  Best regards,<br>
                  <strong style="color: #E2E8F0;">The QuizCraft Academic Team</strong>
                </p>
              </div>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td style="padding: 20px 32px; background-color: #090D16; border-top: 1px solid #1E293B; text-align: center;">
              <p style="font-size: 11px; color: #475569; margin: 0 0 6px 0; line-height: 1.4;">
                {$footerNote}
              </p>
              <p style="font-size: 11px; color: #334155; margin: 0;">
                &copy; <?= date('Y') ?> QuizCraft Ecosystem. All rights reserved.
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
}

/**
 * 1. Branded HTML for the Approved Student Account Notification (Clean & Professional)
 */
function approved_account_email_template(string $name, string $class, string $email, string $loginUrl): string
{
    $name  = htmlspecialchars(clean_mojibake($name), ENT_QUOTES, 'UTF-8');
    $class = htmlspecialchars(clean_mojibake($class), ENT_QUOTES, 'UTF-8');
    $email = htmlspecialchars(clean_mojibake($email), ENT_QUOTES, 'UTF-8');
    $loginUrl = htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');

    $bodyHtml = <<<HTML
    <p style="margin: 0 0 20px 0;">
      We are pleased to inform you that your <strong>QuizCraft</strong> student account has been approved by your department administrator. You now have full access to your semester quizzes, practice banks, tournaments, and study resources.
    </p>

    <div style="background-color: #0F172A; border: 1px solid #1E293B; border-radius: 12px; padding: 20px; margin: 24px 0;">
      <div style="font-size: 12px; font-weight: 700; color: #F59E0B; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 12px;">
        Your Account Details
      </div>
      <table role="presentation" width="100%" border="0" cellpadding="6" cellspacing="0" style="font-size: 14px; color: #E2E8F0;">
        <tr>
          <td style="color: #64748B; width: 140px; font-weight: 600;">Registered Email:</td>
          <td style="color: #F8FAFC; font-weight: 600;">{$email}</td>
        </tr>
        <tr>
          <td style="color: #64748B; font-weight: 600;">Assigned Class:</td>
          <td style="color: #38BDF8; font-weight: 600;">{$class}</td>
        </tr>
        <tr>
          <td style="color: #64748B; font-weight: 600;">Password:</td>
          <td style="color: #94A3B8;">The password you created during registration</td>
        </tr>
      </table>
    </div>

    <div style="background: rgba(16, 185, 129, 0.08); border-left: 4px solid #10B981; border-radius: 4px; padding: 12px 16px; margin: 20px 0;">
      <p style="color: #34D399; font-size: 13px; margin: 0; line-height: 1.5;">
        <strong>Quick Tip:</strong> When you sign in, an OTP code will be sent to your email for security verification. Keep this email account handy.
      </p>
    </div>
HTML;

    return render_quizcraft_master_email([
        'badge'          => 'ACCOUNT APPROVED',
        'badge_color'    => '#10B981',
        'recipient_name' => $name,
        'body_html'      => $bodyHtml,
        'cta_text'       => 'Sign In to QuizCraft',
        'cta_url'        => $loginUrl,
        'footer_note'    => 'You received this email because your student registration was approved by your faculty.'
    ]);
}

/**
 * 2. Branded HTML body for the approved student account with temporary password.
 */
function student_approved_email_template(string $name, string $email, string $enrollmentNumber, string $tempPassword, string $loginUrl): string
{
    $name             = htmlspecialchars(clean_mojibake($name), ENT_QUOTES, 'UTF-8');
    $email            = htmlspecialchars(clean_mojibake($email), ENT_QUOTES, 'UTF-8');
    $enrollmentNumber = htmlspecialchars(clean_mojibake($enrollmentNumber), ENT_QUOTES, 'UTF-8');
    $tempPassword     = htmlspecialchars(clean_mojibake($tempPassword), ENT_QUOTES, 'UTF-8');
    $loginUrl         = htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');

    $bodyHtml = <<<HTML
    <p style="margin: 0 0 20px 0;">
      Great news! Your <strong>QuizCraft</strong> account has been reviewed and approved by your faculty. Below are your official system login credentials:
    </p>

    <div style="background-color: #0F172A; border: 1px solid #1E293B; border-radius: 12px; padding: 20px; margin: 24px 0;">
      <table role="presentation" width="100%" border="0" cellpadding="6" cellspacing="0" style="font-size: 14px; color: #E2E8F0;">
        <tr>
          <td style="color: #64748B; width: 150px; font-weight: 600;">Login Email:</td>
          <td style="color: #F8FAFC; font-weight: 600;">{$email}</td>
        </tr>
        <tr>
          <td style="color: #64748B; font-weight: 600;">Enrollment No:</td>
          <td style="color: #38BDF8; font-weight: 600;">{$enrollmentNumber}</td>
        </tr>
        <tr>
          <td style="color: #64748B; font-weight: 600;">Temporary Password:</td>
          <td>
            <span style="font-family: monospace; font-size: 16px; font-weight: 700; color: #F59E0B; background-color: #1E293B; padding: 4px 10px; border-radius: 6px; letter-spacing: 1px;">
              {$tempPassword}
            </span>
          </td>
        </tr>
      </table>
    </div>

    <div style="background: rgba(245, 158, 11, 0.08); border-left: 4px solid #F59E0B; border-radius: 4px; padding: 12px 16px; margin: 20px 0;">
      <p style="color: #FCD34D; font-size: 13px; margin: 0; line-height: 1.5;">
        <strong>Security Notice:</strong> Please sign in and update your password immediately from your profile settings. Do not share this temporary password with anyone.
      </p>
    </div>
HTML;

    return render_quizcraft_master_email([
        'badge'          => 'FACULTY APPROVAL CONFIRMED',
        'badge_color'    => '#10B981',
        'recipient_name' => $name,
        'body_html'      => $bodyHtml,
        'cta_text'       => 'Sign In Now',
        'cta_url'        => $loginUrl,
        'footer_note'    => 'This is an automated approval notification. Never share your login credentials.'
    ]);
}

/**
 * 3. Branded HTML body for rejected registration notification.
 */
function student_rejected_email_template(string $name, string $reason): string
{
    $name   = htmlspecialchars(clean_mojibake($name), ENT_QUOTES, 'UTF-8');
    $reason = htmlspecialchars(clean_mojibake($reason ?: 'Information submitted could not be verified.'), ENT_QUOTES, 'UTF-8');

    $bodyHtml = <<<HTML
    <p style="margin: 0 0 20px 0;">
      Thank you for your interest in <strong>QuizCraft</strong>. We have reviewed your registration request, but unfortunately, it could not be approved at this time.
    </p>

    <div style="background-color: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.25); border-left: 4px solid #EF4444; border-radius: 8px; padding: 16px 20px; margin: 24px 0;">
      <div style="font-size: 12px; font-weight: 700; color: #F87171; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">
        Reason for Rejection
      </div>
      <div style="color: #FCA5A5; font-size: 14px; line-height: 1.5;">
        {$reason}
      </div>
    </div>

    <p style="margin: 0;">
      If you believe this decision was made in error or have updated enrollment details, please contact your department coordinator or submit a new registration with accurate credentials.
    </p>
HTML;

    return render_quizcraft_master_email([
        'badge'          => 'REGISTRATION STATUS',
        'badge_color'    => '#EF4444',
        'recipient_name' => $name,
        'body_html'      => $bodyHtml,
        'footer_note'    => 'Automated notification regarding your registration application.'
    ]);
}

/**
 * 4. Branded HTML body for approved faculty account notification.
 */
function faculty_approved_email_template(string $name, string $loginUrl, string $semester = ''): string
{
    $name     = htmlspecialchars(clean_mojibake($name), ENT_QUOTES, 'UTF-8');
    $loginUrl = htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');
    $semesterSafe = htmlspecialchars(clean_mojibake($semester), ENT_QUOTES, 'UTF-8');
    $semesterBlock = $semesterSafe !== ''
        ? '<p style="margin: 0 0 20px 0;">Assigned Semester: <strong style="color: #38BDF8;">' . $semesterSafe . '</strong></p>'
        : '';

    $bodyHtml = <<<HTML
    <p style="margin: 0 0 20px 0;">
      Welcome to the <strong>QuizCraft Faculty Network</strong>! Your teacher account has been verified and activated by the administrator.
    </p>
    {$semesterBlock}

    <p style="margin: 0 0 20px 0;">
      You now have access to the complete Teacher Portal to:
    </p>

    <ul style="color: #CBD5E1; padding-left: 20px; margin: 0 0 24px 0; line-height: 1.8;">
      <li>Create & schedule exams with automated positive/negative grading</li>
      <li>Manage comprehensive department question banks</li>
      <li>Review student attempts, weak-spot diagnostics, and batch reports</li>
      <li>Approve pending student registrations for your department</li>
    </ul>

    <p style="margin: 0;">
      Please sign in using your registered email and the password you selected during registration.
    </p>
HTML;

    return render_quizcraft_master_email([
        'badge'          => 'FACULTY ACCOUNT ACTIVATED',
        'badge_color'    => '#6366F1',
        'recipient_name' => $name,
        'body_html'      => $bodyHtml,
        'cta_text'       => 'Access Teacher Portal',
        'cta_url'        => $loginUrl,
        'footer_note'    => 'Official faculty verification confirmation.'
    ]);
}

/**
 * 5. Branded HTML body for login OTP mail.
 */
function otp_email_template($name, $code): string
{
    $name = htmlspecialchars(clean_mojibake($name), ENT_QUOTES, 'UTF-8');
    $code = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
    $ttl  = OTP_TTL_MINUTES;

    $bodyHtml = <<<HTML
    <p style="margin: 0 0 20px 0;">
      Use the one-time verification code below to complete your sign in to QuizCraft.
    </p>

    <div style="text-align: center; margin: 32px 0;">
      <div style="display: inline-block; background-color: #0F172A; border: 2px dashed #F59E0B; border-radius: 12px; padding: 18px 36px; font-family: monospace; font-size: 36px; font-weight: 800; letter-spacing: 10px; color: #F59E0B; box-shadow: 0 4px 20px rgba(245, 158, 11, 0.15);">
        {$code}
      </div>
      <div style="font-size: 12px; color: #64748B; margin-top: 12px;">
        Valid for the next <strong>{$ttl} minutes</strong> &bull; Single-use only
      </div>
    </div>

    <p style="font-size: 13px; color: #64748B; margin: 0;">
      If you did not initiate this login request, please secure your account immediately or contact your administrator.
    </p>
HTML;

    return render_quizcraft_master_email([
        'badge'          => 'TWO-FACTOR VERIFICATION',
        'badge_color'    => '#F59E0B',
        'recipient_name' => $name,
        'body_html'      => $bodyHtml,
        'footer_note'    => 'Do not share this one-time code with anyone, including staff.'
    ]);
}

/**
 * 6. Branded HTML body for Registration OTP mail.
 */
function register_otp_email_template($name, $code): string
{
    $name = htmlspecialchars(clean_mojibake($name), ENT_QUOTES, 'UTF-8');
    $code = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
    $ttl  = OTP_TTL_MINUTES;

    $bodyHtml = <<<HTML
    <p style="margin: 0 0 20px 0;">
      Thank you for registering with <strong>QuizCraft</strong>! Please verify your email address using the confirmation code below:
    </p>

    <div style="text-align: center; margin: 32px 0;">
      <div style="display: inline-block; background-color: #0F172A; border: 2px dashed #6366F1; border-radius: 12px; padding: 18px 36px; font-family: monospace; font-size: 36px; font-weight: 800; letter-spacing: 10px; color: #818CF8; box-shadow: 0 4px 20px rgba(99, 102, 241, 0.15);">
        {$code}
      </div>
      <div style="font-size: 12px; color: #64748B; margin-top: 12px;">
        Code expires in <strong>{$ttl} minutes</strong>
      </div>
    </div>

    <p style="font-size: 13px; color: #64748B; margin: 0;">
      If you did not create a QuizCraft account, you can safely disregard this message.
    </p>
HTML;

    return render_quizcraft_master_email([
        'badge'          => 'EMAIL VERIFICATION',
        'badge_color'    => '#6366F1',
        'recipient_name' => $name,
        'body_html'      => $bodyHtml,
        'footer_note'    => 'Verification link automatically generated during registration.'
    ]);
}

/**
 * 7. HTML email sent after administrator password reset.
 */
function password_reset_email_template(string $name, string $temporaryPassword, string $loginUrl): string
{
    $name              = htmlspecialchars(clean_mojibake($name), ENT_QUOTES, 'UTF-8');
    $temporaryPassword = htmlspecialchars(clean_mojibake($temporaryPassword), ENT_QUOTES, 'UTF-8');
    $loginUrl          = htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');

    $bodyHtml = <<<HTML
    <p style="margin: 0 0 20px 0;">
      Your QuizCraft account password has been reset by an administrator. Use the temporary password below to access your account:
    </p>

    <div style="background-color: #0F172A; border: 1px solid #1E293B; border-radius: 12px; padding: 24px; text-align: center; margin: 24px 0;">
      <div style="font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px;">
        Temporary Access Password
      </div>
      <div style="font-family: monospace; font-size: 24px; font-weight: 800; color: #F59E0B; letter-spacing: 2px;">
        {$temporaryPassword}
      </div>
    </div>

    <div style="background: rgba(239, 68, 68, 0.08); border-left: 4px solid #EF4444; border-radius: 4px; padding: 12px 16px; margin: 20px 0;">
      <p style="color: #FCA5A5; font-size: 13px; margin: 0; line-height: 1.5;">
        <strong>Important:</strong> You must change this temporary password immediately after logging in.
      </p>
    </div>
HTML;

    return render_quizcraft_master_email([
        'badge'          => 'PASSWORD RESET',
        'badge_color'    => '#F59E0B',
        'recipient_name' => $name,
        'body_html'      => $bodyHtml,
        'cta_text'       => 'Sign In to QuizCraft',
        'cta_url'        => $loginUrl,
        'footer_note'    => 'If you did not request this password reset, please notify your administrator immediately.'
    ]);
}

/**
 * 8. Branded HTML email template for Scheduled Quizzes
 */
function scheduled_quiz_email_template(
    string $studentName,
    string $quizTitle,
    string $semester,
    string $startDateFormatted,
    string $endDateFormatted,
    string $loginUrl
): string {
    $studentName        = htmlspecialchars(clean_mojibake($studentName), ENT_QUOTES, 'UTF-8');
    $quizTitle          = htmlspecialchars(clean_mojibake($quizTitle), ENT_QUOTES, 'UTF-8');
    $semester           = htmlspecialchars(clean_mojibake($semester ?: 'All Semesters'), ENT_QUOTES, 'UTF-8');
    $startDateFormatted = htmlspecialchars(clean_mojibake($startDateFormatted), ENT_QUOTES, 'UTF-8');
    $endDateFormatted   = htmlspecialchars(clean_mojibake($endDateFormatted), ENT_QUOTES, 'UTF-8');
    $loginUrl           = htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');

    $bodyHtml = <<<HTML
    <p style="margin: 0 0 20px 0;">
      Your instructor has scheduled a new exam assessment for your class. Please review the official schedule parameters below:
    </p>

    <div style="background-color: #0F172A; border: 1px solid #1E293B; border-radius: 12px; padding: 20px; margin: 24px 0;">
      <table role="presentation" width="100%" border="0" cellpadding="6" cellspacing="0" style="font-size: 14px; color: #E2E8F0;">
        <tr>
          <td style="color: #64748B; width: 130px; font-weight: 600;">Assessment:</td>
          <td style="color: #F59E0B; font-weight: 700; font-size: 15px;">{$quizTitle}</td>
        </tr>
        <tr>
          <td style="color: #64748B; font-weight: 600;">Target Class:</td>
          <td style="color: #38BDF8; font-weight: 600;">{$semester}</td>
        </tr>
        <tr>
          <td style="color: #64748B; font-weight: 600;">Window Opens:</td>
          <td style="color: #34D399; font-weight: 600;">{$startDateFormatted} (IST)</td>
        </tr>
        <tr>
          <td style="color: #64748B; font-weight: 600;">Window Closes:</td>
          <td style="color: #F87171; font-weight: 600;">{$endDateFormatted} (IST)</td>
        </tr>
      </table>
    </div>

    <div style="background: rgba(245, 158, 11, 0.08); border-left: 4px solid #F59E0B; border-radius: 4px; padding: 12px 16px; margin: 20px 0;">
      <p style="color: #FCD34D; font-size: 13px; margin: 0; line-height: 1.5;">
        <strong>Assessment Notice:</strong> This quiz can only be attempted within the active scheduled window. Ensure you have a stable network connection before starting.
      </p>
    </div>
HTML;

    return render_quizcraft_master_email([
        'badge'          => 'SCHEDULED ASSESSMENT',
        'badge_color'    => '#F59E0B',
        'recipient_name' => $studentName,
        'body_html'      => $bodyHtml,
        'cta_text'       => 'View Exam on Dashboard',
        'cta_url'        => $loginUrl,
        'footer_note'    => 'Automated notification sent to registered students in ' . $semester . '.'
    ]);
}

/**
 * 9. Branded HTML body for tournament certificate
 */
function tournament_certificate_email(
    string $studentName,
    string $tournamentTitle,
    string $type,          // champion | participant
    string $code,
    string $verifyUrl
): string {
    $studentName     = htmlspecialchars(clean_mojibake($studentName), ENT_QUOTES, 'UTF-8');
    $tournamentTitle = htmlspecialchars(clean_mojibake($tournamentTitle), ENT_QUOTES, 'UTF-8');
    $code            = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
    $verifyUrl       = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');

    $isChamp  = ($type === 'champion');
    $headline = $isChamp ? 'Tournament Champion' : 'Tournament Participant';
    $badgeCol = $isChamp ? '#F59E0B' : '#6366F1';
    $message  = $isChamp
        ? "Congratulations on your stellar victory! You are the official Grand Champion of <strong>{$tournamentTitle}</strong>."
        : "Thank you for competing in <strong>{$tournamentTitle}</strong>. This digital certificate verifies your participation.";

    $bodyHtml = <<<HTML
    <p style="margin: 0 0 20px 0;">{$message}</p>

    <div style="background-color: #0F172A; border: 2px dashed {$badgeCol}; border-radius: 12px; padding: 24px; text-align: center; margin: 24px 0;">
      <div style="font-size: 12px; font-weight: 700; color: {$badgeCol}; text-transform: uppercase; letter-spacing: 2px;">
        {$headline}
      </div>
      <div style="font-size: 22px; font-weight: 800; color: #FFFFFF; margin: 10px 0 6px 0;">
        {$studentName}
      </div>
      <div style="color: #94A3B8; font-size: 14px; margin-bottom: 16px;">
        {$tournamentTitle}
      </div>
      <div style="font-family: monospace; font-size: 15px; font-weight: 700; color: {$badgeCol}; background-color: #1E293B; display: inline-block; padding: 6px 14px; border-radius: 6px; letter-spacing: 1px;">
        Certificate No: {$code}
      </div>
    </div>
HTML;

    return render_quizcraft_master_email([
        'badge'          => 'TOURNAMENT CERTIFICATE',
        'badge_color'    => $badgeCol,
        'recipient_name' => $studentName,
        'body_html'      => $bodyHtml,
        'cta_text'       => 'Verify Certificate Online',
        'cta_url'        => $verifyUrl,
        'footer_note'    => 'Official verifiable digital certificate issued by QuizCraft Ecosystem.'
    ]);
}

/**
 * 10. Student Weak Spots Diagnostic Email
 */
function weak_spots_email_template(string $studentName, array $weakSpots): string
{
    $studentName = htmlspecialchars(clean_mojibake($studentName), ENT_QUOTES, 'UTF-8');
    $hasSpots = !empty($weakSpots);

    $spotRows = '';
    if ($hasSpots) {
        foreach ($weakSpots as $spot) {
            $question = htmlspecialchars(clean_mojibake($spot['question_text']), ENT_QUOTES, 'UTF-8');
            $category = htmlspecialchars(clean_mojibake($spot['categories_involved'] ?? 'General'), ENT_QUOTES, 'UTF-8');
            $attempts = (int) $spot['incorrect_attempts'];
            $spotRows .= "<tr><td style='padding: 10px 12px; border-bottom: 1px solid #1E293B; color: #E2E8F0;'>{$question}<br><span style='color: #64748B; font-size: 12px;'>Topic: {$category}</span></td><td style='padding: 10px 12px; border-bottom: 1px solid #1E293B; text-align: center; color: #F87171; font-weight: 700;'>{$attempts}</td></tr>";
        }
    }

    $bodyHtml = $hasSpots
        ? '<p style="margin: 0 0 20px 0;">Our academic analytics system has analyzed your recent assessments and highlighted areas where focused practice can help elevate your scores:</p>
           <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="border: 1px solid #1E293B; border-radius: 8px; overflow: hidden; font-size: 13px; margin: 20px 0;">
             <thead>
               <tr style="background-color: #0F172A;">
                 <th style="text-align: left; padding: 10px 12px; color: #94A3B8; font-weight: 600;">Question / Concept</th>
                 <th style="text-align: center; padding: 10px 12px; color: #94A3B8; font-weight: 600; width: 100px;">Review Count</th>
               </tr>
             </thead>
             <tbody>' . $spotRows . '</tbody>
           </table>
           <div style="background: rgba(99, 102, 241, 0.08); border-left: 4px solid #6366F1; border-radius: 4px; padding: 12px 16px; margin: 20px 0;">
             <p style="color: #A5B4FC; font-size: 13px; margin: 0; line-height: 1.5;">
               <strong>Recommended Action:</strong> Ask the <strong>AI Study Tutor</strong> on your dashboard for step-by-step guidance on these specific concepts.
             </p>
           </div>'
        : '<p style="margin: 0 0 16px 0;">Great news! Our analytical assessment review indicates consistent high performance with no recurring weak spots across your recent quizzes.</p><p style="margin: 0; color: #10B981; font-weight: 600;">Keep up the outstanding effort!</p>';

    return render_quizcraft_master_email([
        'badge'          => 'ACADEMIC PROGRESS REPORT',
        'badge_color'    => '#6366F1',
        'recipient_name' => $studentName,
        'body_html'      => $bodyHtml,
        'footer_note'    => 'Automated diagnostic report generated by QuizCraft Analytics.'
    ]);
}

/**
 * Send the weak spots report to a student.
 */
function send_weak_spots_email(string $studentName, string $studentEmail, array $weakSpots): array
{
    $subject = empty($weakSpots)
        ? 'QuizCraft Performance Update - Great Work!'
        : 'QuizCraft Performance Report - Areas to Review';

    $htmlBody = weak_spots_email_template($studentName, $weakSpots);
    return send_mail($studentEmail, $subject, $htmlBody);
}

/**
 * Issue Login OTP
 */
function issue_login_otp(mysqli $conn, array $user): array
{
    db_exec($conn, 'UPDATE login_otps SET used = 1 WHERE user_id = ? AND used = 0', 'i', [(int) $user['id']]);

    $code    = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expires = date('Y-m-d H:i:s', time() + OTP_TTL_MINUTES * 60);

    db_exec(
        $conn,
        'INSERT INTO login_otps (user_id, otp_hash, expires_at, ip_address) VALUES (?,?,?,?)',
        'isss',
        [(int) $user['id'], password_hash($code, PASSWORD_BCRYPT), $expires, $_SERVER['REMOTE_ADDR'] ?? '']
    );

    [$ok, $message] = send_mail(
        $user['email'],
        'Your QuizCraft Login Verification Code: ' . $code,
        otp_email_template($user['name'], $code)
    );

    return [$ok, $message, $code];
}

/**
 * Issue Registration OTP
 */
function issue_register_otp(string $name, string $email): array
{
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    [$ok, $message] = send_mail(
        $email,
        'Your QuizCraft Email Verification Code: ' . $code,
        register_otp_email_template($name, $code)
    );

    return [$ok, $message, $code];
}

/** Unique certificate code */
function tournament_cert_code(string $prefix = 'TQR'): string
{
    return $prefix . '-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
}

/**
 * Issue tournament certificate + email.
 */
function issue_tournament_certificate(
    mysqli $conn,
    int $tournamentId,
    int $userId,
    string $type,
    string $tournamentTitle,
    string $studentName,
    string $email
): array {
    $certType = ($type === 'champion') ? 'tournament_champion' : 'tournament_participant';
    $exists = db_one(
        $conn,
        'SELECT certificate_code FROM certificates WHERE ref_id=? AND user_id=? AND type=?',
        'iis',
        [$tournamentId, $userId, $certType]
    );
    if ($exists) {
        return [true, $exists['certificate_code']];
    }

    $code = tournament_cert_code($type === 'champion' ? 'TCH' : 'TPR');
    $subtitle = ($type === 'champion') ? 'Crowned tournament champion.' : 'Competed with skill and sportsmanship.';
    $scoreText = ($type === 'champion') ? 'Champion' : 'Participant';
    db_exec(
        $conn,
        'INSERT INTO certificates (user_id, type, ref_id, title, subtitle, score_text, certificate_code, issued_at)
         VALUES (?,?,?,?,?,?,?,NOW())',
        'isissss',
        [$userId, $certType, $tournamentId, $tournamentTitle, $subtitle, $scoreText, $code]
    );

    $verifyUrl = base_url('verify_tournament_cert.php?code=' . urlencode($code));
    $subject = $type === 'champion'
        ? 'You are the Champion - ' . clean_mojibake($tournamentTitle)
        : 'Participation Certificate - ' . clean_mojibake($tournamentTitle);

    $html = tournament_certificate_email($studentName, $tournamentTitle, $type, $code, $verifyUrl);
    [$ok] = send_mail($email, $subject, $html);

    return [$ok, $code];
}

/** Tournament join email */
function tournament_join_email(string $name, string $title): string
{
    $name  = htmlspecialchars(clean_mojibake($name), ENT_QUOTES, 'UTF-8');
    $title = htmlspecialchars(clean_mojibake($title), ENT_QUOTES, 'UTF-8');

    $bodyHtml = <<<HTML
    <p style="margin: 0 0 20px 0;">
      You have successfully registered for the knockout tournament <strong>{$title}</strong>.
    </p>
    <p style="margin: 0; color: #94A3B8;">
      Match pairings will be published once registration closes. Check your dashboard for match alerts and schedule details. Good luck!
    </p>
HTML;

    return render_quizcraft_master_email([
        'badge'          => 'TOURNAMENT CONFIRMATION',
        'badge_color'    => '#F59E0B',
        'recipient_name' => $name,
        'body_html'      => $bodyHtml,
        'footer_note'    => 'Tournament registration confirmation.'
    ]);
}

/**
 * Dispatches notification emails to eligible students when a quiz is scheduled
 */
function notify_students_scheduled_quiz(mysqli $conn, int $quizId, bool $force = false): array
{
    if ($quizId <= 0) {
        return ['success' => false, 'sent_count' => 0, 'failed_count' => 0, 'message' => 'Invalid quiz ID.'];
    }

    $quiz = db_one($conn, 'SELECT * FROM quizzes WHERE id = ?', 'i', [$quizId]);
    if (!$quiz) {
        return ['success' => false, 'sent_count' => 0, 'failed_count' => 0, 'message' => 'Quiz not found.'];
    }

    $isScheduled = (int)($quiz['is_scheduled'] ?? 0) === 1;
    if (!$isScheduled && !$force) {
        return ['success' => true, 'sent_count' => 0, 'failed_count' => 0, 'message' => 'Quiz is not scheduled.'];
    }

    $targetSemester = trim((string)($quiz['target_semester'] ?? ''));

    $students = db_all(
        $conn,
        'SELECT * FROM users WHERE role_id = 3 AND account_status = "approved"'
    );

    $eligibleStudents = [];
    foreach ($students as $stu) {
        if (!filter_var($stu['email'], FILTER_VALIDATE_EMAIL)) {
            continue;
        }
        if (function_exists('is_student_eligible_for_quiz') && is_student_eligible_for_quiz($stu, $quiz)) {
            $eligibleStudents[] = $stu;
        }
    }

    if (empty($eligibleStudents)) {
        return ['success' => true, 'sent_count' => 0, 'failed_count' => 0, 'message' => 'No eligible students found for this semester.'];
    }

    $startFormatted = !empty($quiz['schedule_start'])
        ? date('d F Y, h:i A', strtotime($quiz['schedule_start']))
        : (!empty($quiz['start_date']) ? date('d F Y, h:i A', strtotime($quiz['start_date'])) : 'TBD');

    $endFormatted = !empty($quiz['schedule_end'])
        ? date('d F Y, h:i A', strtotime($quiz['schedule_end']))
        : (!empty($quiz['end_date']) ? date('d F Y, h:i A', strtotime($quiz['end_date'])) : 'TBD');

    $loginUrl = base_url('login.php');
    $subject = 'New Quiz Scheduled: ' . clean_mojibake($quiz['title']);

    $sentCount = 0;
    $failedCount = 0;
    $lastError = '';

    foreach ($eligibleStudents as $student) {
        $html = scheduled_quiz_email_template(
            $student['name'],
            $quiz['title'],
            $targetSemester ?: ($student['class'] ?: 'All'),
            $startFormatted,
            $endFormatted,
            $loginUrl
        );

        try {
            [$sent, $err] = send_mail($student['email'], $subject, $html);
            if ($sent) {
                $sentCount++;
            } else {
                $failedCount++;
                $lastError = $err;
            }
        } catch (Throwable $e) {
            $failedCount++;
            $lastError = $e->getMessage();
        }
    }

    try {
        db_exec($conn, 'UPDATE quizzes SET email_notified = 1 WHERE id = ?', 'i', [$quizId]);
    } catch (Throwable $e) {
        // Ignore DB update error
    }

    if (function_exists('audit_log')) {
        $details = "Scheduled quiz notification for '{$quiz['title']}': {$sentCount} sent, {$failedCount} failed.";
        audit_log($conn, 'SCHEDULED_QUIZ_EMAILS_SENT', null, 'quiz', $quizId, $details);
    }

    return [
        'success'      => $sentCount > 0 || $failedCount === 0,
        'sent_count'   => $sentCount,
        'failed_count' => $failedCount,
        'message'      => $sentCount > 0
            ? "Notification emails sent to {$sentCount} student(s)."
            : ($failedCount > 0 ? "Email dispatch issue: {$lastError}" : "No emails needed."),
    ];
}
