<?php
/**
 * QuizCraft - Super Admin: Certificate Verification Portal
 * Real-time verification with full Super Admin portal layout and sidebar.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/verify_cert_core.php';

require_login();
if (!is_admin() && !has_role('Super Admin')) {
    set_flash('danger', 'Access restricted to administrators.');
    redirect(base_url('dashboard.php'));
}

$page_title = 'Verify Certificate';
portal_header($page_title, 'superadmin');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h3 class="mb-0 fw-bold">Verify Certificate</h3>
        <small class="text-muted">Authenticate student credentials, quiz awards, battle honors, and tournament certificates.</small>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(base_url('superadmin/certificates.php')) ?>" class="btn btn-outline-warning btn-sm">
            <i class="bi bi-award me-1"></i> Issued Certificates List
        </a>
    </div>
</div>

<?php
render_certificate_verifier([
    'form_action' => base_url('superadmin/verify_certificate.php'),
    'portal_role' => 'superadmin'
]);

portal_footer();
