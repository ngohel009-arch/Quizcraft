<?php
require_once __DIR__ . '/app.php';
/**
 * QuizCraft - AI configuration (Google Gemini OpenAI-compatible endpoint)
 * -----------------------------------------------------------------------
 * Manage the Gemini API key and model easily from:
 *   Super Admin -> Gmail & Gemini AI (superadmin/mail_settings.php)
 *
 * Leave AI_API_KEY empty to keep AI pages in offline demo mode.
 */
define('AI_API_URL', trim((string) qc_env('QC_AI_URL', '')) !== ''
    ? qc_env('QC_AI_URL')
    : 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions');
define('AI_API_KEY', qc_env('QC_AI_KEY', ''));
define('AI_MODEL',   trim((string) qc_env('QC_AI_MODEL', '')) !== ''
    ? qc_env('QC_AI_MODEL')
    : 'gemini-2.5-flash');
define('AI_TIMEOUT', 45);
/** Daily AI message budget per student (0 = unlimited). */
define('AI_DAILY_LIMIT', 10);

/** UPI Payment Settings for Coin Top-up & 1-Day Unlimited Pass */
define('UPI_PAYMENT_ID', qc_env('QC_UPI_PAYMENT_ID', ''));
define('UPI_PAYEE_NAME', 'QuizCraft');

/** 1-Day Unlimited AI Chat Pass Price in INR (Change easily e.g. 1 for ₹1, 5 for ₹5) */
define('AI_UNLIMITED_PASS_PRICE', 1);