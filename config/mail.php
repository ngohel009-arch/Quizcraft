<?php
require_once __DIR__ . '/app.php';
/**
 * Production SMTP configuration. Keep credentials in environment variables,
 * never in this source file.
 */
$qcSmtpUser = (string) qc_env('QC_SMTP_USER', '');
$qcSmtpPass = (string) qc_env('QC_SMTP_PASS', '');
$qcBrevoKey = (string) qc_env('QC_BREVO_API_KEY', '');
$qcGmailRelayUrl = trim((string) qc_env('QC_GMAIL_RELAY_URL', ''));
$qcGmailRelaySecret = (string) qc_env('QC_GMAIL_RELAY_SECRET', '');

$qcSmtpReady = $qcSmtpUser !== '' && $qcSmtpPass !== '';

define('MAIL_MODE', strtolower(trim((string) qc_env('QC_MAIL_MODE', 'smtp'))));
define('SMTP_HOST', qc_env('QC_SMTP_HOST', 'smtp.gmail.com'));
define('SMTP_PORT', (int) qc_env('QC_SMTP_PORT', '587'));
define('SMTP_SECURE', qc_env('QC_SMTP_SECURE', 'tls'));
define('SMTP_USER', $qcSmtpUser);
define('SMTP_PASS', $qcSmtpPass);
define('SMTP_CONFIGURED', $qcSmtpReady);
define('BREVO_API_KEY', $qcBrevoKey);
define('GMAIL_RELAY_URL', $qcGmailRelayUrl);
define('GMAIL_RELAY_SECRET', $qcGmailRelaySecret);
define('MAIL_FROM', qc_env('QC_MAIL_FROM', $qcSmtpUser ?: 'no-reply@quizcraft.local'));
define('MAIL_FROM_NAME', qc_env('QC_MAIL_FROM_NAME', 'QuizCraft Security'));

/** Set QC_LOGIN_OTP=0 in .env only on free hosts (like InfinityFree) that block SMTP & PHP mail(). */
$qcLoginOtpEnv = qc_env('QC_LOGIN_OTP', '1');
define('LOGIN_OTP_ENABLED', !in_array(strtolower(trim((string)$qcLoginOtpEnv)), ['0', 'false', 'off', 'no'], true));

/** OTPs are never displayed in the browser. */
define('OTP_SHOW_ON_SCREEN', false);
define('OTP_TTL_MINUTES', 10);
define('OTP_MAX_ATTEMPTS', 5);
