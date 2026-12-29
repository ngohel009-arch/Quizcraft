<?php
/**
 * QuizCraft - Teacher Portal: Certificate Verification
 * Real-time verification with full Teacher portal layout and sidebar.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/verify_cert_core.php';

require_login();
if (!has_role('Teacher') && !is_admin()) {
    set_flash('danger', 'Access restricted to faculty.');
    redirect(base_url('dashboard.php'));
}

$page_title = 'Verify Certificate';
portal_header($page_title, 'teacher');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h3 class="mb-0 fw-bold">Verify Certificate</h3>
        <small class="text-muted">Validate student certificates, quiz scores, and academic achievement records.</small>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(base_url('teacher/results.php')) ?>" class="btn btn-outline-info btn-sm">
            <i class="bi bi-card-checklist me-1"></i> Quiz Submissions
        </a>
    </div>
</div>

<?php
render_certificate_verifier([
    'form_action' => base_url('teacher/verify_certificate.php'),
    'portal_role' => 'teacher'
]);

portal_footer();
