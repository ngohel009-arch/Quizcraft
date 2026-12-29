<?php
/**
 * QuizCraft - Certificate Verification Portal
 * Verifies a certificate using a unique code, typically from a QR code scan or direct entry.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/verify_cert_core.php';

$page_title = 'Certificate Verification';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4" style="max-width: 960px;">
    <?php
    render_certificate_verifier([
        'form_action' => base_url('verify_certificate.php'),
        'portal_role' => is_logged_in() ? (is_admin() ? 'superadmin' : (has_role('Teacher') ? 'teacher' : 'student')) : 'guest'
    ]);
    ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>