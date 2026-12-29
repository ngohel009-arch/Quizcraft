<?php
require_once __DIR__ . '/app.php';
$qcDefaultBase = qc_env('QC_BASE_URL');
if (!$qcDefaultBase) {
    $qcHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $qcHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $qcDefaultBase = ($qcHttps ? 'https' : 'http') . '://' . $qcHost;
}
define('GOOGLE_CLIENT_ID', qc_env('QC_GOOGLE_CLIENT_ID', '381453976407-rvk535t73ubv2uehqtl3nhvmv1p3703h.apps.googleusercontent.com'));
define('GOOGLE_CLIENT_SECRET', qc_env('QC_GOOGLE_CLIENT_SECRET', ''));
define(
    'GOOGLE_OAUTH_REDIRECT_URI',
    qc_env('QC_GOOGLE_REDIRECT_URI', rtrim($qcDefaultBase, '/') . '/google_callback.php')
);