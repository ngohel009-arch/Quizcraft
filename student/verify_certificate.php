<?php
/**
 * QuizCraft - Student Portal: Certificate Verification
 * Real-time verification with student portal layout and sidebar.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/verify_cert_core.php';

require_login();

$page_title = 'Verify Certificate';
portal_header($page_title, 'student');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h3 class="mb-0 fw-bold">Verify Certificate</h3>
        <small class="text-muted">Enter the code on your certificate to authenticate your score and credentials.</small>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(base_url('results.php')) ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-bar-chart-line me-1"></i> My Results & Awards
        </a>
    </div>
</div>

<?php
render_certificate_verifier([
    'form_action' => base_url('student/verify_certificate.php'),
    'portal_role' => 'student'
]);

portal_footer();
