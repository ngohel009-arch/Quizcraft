<?php
/**
 * Shared helpers for role portals (superadmin/teacher/student)
 * Guaranteed wide gap flex wrapper across all pages with sidebar.
 */
function portal_header(string $title, string $portal): void
{
    global $conn;
    $page_title = $title;
    include __DIR__ . '/header.php';
    echo '<div class="container-fluid px-3 px-lg-4 py-3 py-lg-4">';
    echo '<div class="qc-admin-wrap qc-portal-wrap">';
    $side = __DIR__ . '/../' . $portal . '/_sidebar.php';
    if (is_file($side)) {
        include $side;
    }
    echo '<div class="qc-admin-main qc-portal-main">';
}

function portal_footer(): void
{
    echo '</div>'; // close qc-portal-main
    echo '</div>';  // close qc-portal-wrap
    echo '</div>';  // close container-fluid
    include __DIR__ . '/footer.php';
}
