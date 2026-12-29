<?php
/**
 * QuizCraft - Official Certificate Viewer & Printable Document
 * Renders authentic certificate document for online viewing and printing.
 * Accessible in another tab from verification portals, result views, and QR scans.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/certificates.php';

global $conn;
ensure_certificate_schema($conn);

$code = trim($_GET['code'] ?? '');
$id = (int) ($_GET['id'] ?? 0);
$autoPrint = isset($_GET['print']) && ($_GET['print'] == '1' || $_GET['print'] === 'true');
$cert = null;

if ($code !== '') {
    // 1) Search in unified certificates table
    $cert = db_one($conn, '
        SELECT c.*, u.name AS student_name, u.email AS student_email,
               col.name AS college_name, d.name AS department_name, p.enrollment_number
        FROM certificates c
        LEFT JOIN users u ON u.id = c.user_id
        LEFT JOIN user_profiles p ON p.user_id = c.user_id
        LEFT JOIN colleges col ON col.id = u.college_id
        LEFT JOIN departments d ON d.id = u.department_id
        WHERE c.certificate_code = ?', 's', [$code]);
} elseif ($id > 0) {
    // Lookup by internal ID
    require_login();
    $cert = db_one($conn, '
        SELECT c.*, u.name AS student_name, u.email AS student_email,
               col.name AS college_name, d.name AS department_name, p.enrollment_number
        FROM certificates c
        LEFT JOIN users u ON u.id = c.user_id
        LEFT JOIN user_profiles p ON p.user_id = c.user_id
        LEFT JOIN colleges col ON col.id = u.college_id
        LEFT JOIN departments d ON d.id = u.department_id
        WHERE c.id = ?', 'i', [$id]);

    if ($cert) {
        $me = current_user();
        $isRecipient = ((int) $cert['user_id'] === (int) $me['id']);
        $isAdminOrStaff = (is_admin() || has_role('Super Admin') || has_role('Teacher'));
        if (!$isRecipient && !$isAdminOrStaff) {
            set_flash('danger', 'Access denied.');
            redirect(base_url('dashboard.php'));
        }
    }
}

// If certificate was not found in any table
if (!$cert) {
    $page_title = 'Certificate Not Found';
    include __DIR__ . '/includes/header.php';
    ?>
    <div class="container py-5 text-center" style="max-width: 580px;">
        <div class="qc-card p-4 shadow-sm border-danger border-opacity-50">
            <div class="qc-icon mx-auto mb-3 bg-danger bg-opacity-10 text-danger" style="width: 60px; height: 60px; font-size: 1.8rem; border-radius: 16px;">
                <i class="bi bi-patch-question-fill"></i>
            </div>
            <h4 class="text-danger fw-bold mb-2">Certificate Not Found</h4>
            <p class="text-muted small mb-4">
                No certificate could be located matching code <code class="text-white font-monospace"><?= e($code ?: (string)$id) ?></code>.<br>
                Please verify that the code was typed correctly or return to the verification portal.
            </p>
            <div class="d-flex justify-content-center gap-2">
                <a href="<?= e(base_url('verify_certificate.php')) ?>" class="btn qc-btn">
                    <i class="bi bi-shield-check me-1"></i> Verify Another Code
                </a>
                <a href="<?= e(base_url('dashboard.php')) ?>" class="btn qc-btn-ghost">
                    Dashboard
                </a>
            </div>
        </div>
    </div>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

// Prepare student details & plain-name signatory
$studentName = get_certificate_student_name($conn, $cert);
$user = [
    'id' => (int) ($cert['user_id'] ?? 0),
    'name' => $studentName,
    'email' => $cert['student_email'] ?? '',
    'enrollment_number' => $cert['enrollment_number'] ?? '',
];
$signer = qc_resolve_signatory($conn, $cert);

// Direct downloadable landscape PDF endpoint
if (isset($_GET['download']) && strtolower((string)$_GET['download']) === 'pdf') {
    $pdfBytes = qc_build_certificate_pdf($cert, $user, $signer);
    $safeName = preg_replace('/[^A-Za-z0-9]+/', '_', trim($studentName ?: 'Student'));
    $safeCode = preg_replace('/[^A-Za-z0-9-]+/', '_', (string)($cert['certificate_code'] ?? 'CERT'));
    $filename = 'QuizCraft_Certificate_' . trim($safeName, '_') . '_' . trim($safeCode, '_') . '.pdf';
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($pdfBytes));
    header('Cache-Control: private, max-age=0, must-revalidate');
    echo $pdfBytes;
    exit;
}

// Generate HTML certificate
$html = certificate_html($cert, $user, false, $signer);

// If auto-print is enabled, inject auto-print script
if ($autoPrint) {
    $printScript = '
    <script>
      window.addEventListener("DOMContentLoaded", function() {
        setTimeout(function() {
          window.print();
        }, 350);
      });
    </script>
    ';
    $html = str_replace('</body>', $printScript . '</body>', $html);
}

echo $html;
exit;