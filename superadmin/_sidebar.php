<?php
/**
 * QuizCraft Admin & Super Admin Sidebar Navigation
 */
global $conn;
$qc_admin_page = basename($_SERVER['SCRIPT_NAME']);
$qc_user_role = (int)(current_user()['role_id'] ?? 0);
$isSuper = ($qc_user_role === 1 || (function_exists('is_admin') && is_admin()));

$pending_student_count = 0;
$pending_faculty_count = 0;
$pending_payment_count = 0;
$pending_rollback_count = 0;
$pending_assignment_count = 0;
$graduated_students_count = 0;
if ($isSuper) {
    $graduated_students_count = (int) db_scalar($conn, 'SELECT COUNT(*) FROM users WHERE role_id = 3 AND progression_status = "graduation_completed"');
}
if ($isSuper && table_exists($conn, 'teacher_subject_requests')) {
    $pending_assignment_count = (int) db_scalar($conn, 'SELECT COUNT(*) FROM teacher_subject_requests WHERE status = "pending"');
}
if (has_permission('view_pending_registrations')) {
    $pending_student_count = (int) db_scalar($conn, 'SELECT COUNT(*) FROM pending_registrations WHERE status = "pending" AND role_id = 3');
}
if (has_permission('approve_users')) {
    $pending_faculty_count = (int) db_scalar($conn, 'SELECT COUNT(*) FROM pending_registrations WHERE status = "pending" AND role_id = 2');
}
if (function_exists('get_pending_payment_count')) {
    $pending_payment_count = get_pending_payment_count($conn);
} else {
    $pending_payment_count = (int) db_scalar($conn, "SELECT COUNT(*) FROM payment_requests WHERE status = 'pending'");
}
if (has_permission('manage_users') || $isSuper) {
    if (function_exists('ensure_payment_requests_schema')) {
        ensure_payment_requests_schema($conn);
    }
    $pending_rollback_count = (int) db_scalar($conn, "
        SELECT COUNT(DISTINCT u.id) 
        FROM users u 
        WHERE (u.role_id = 2 OR u.role = 'teacher') 
          AND u.account_status = 'inactive'
    ");
}

// Structured Admin Navigation
$qc_admin_sections = [
  'Overview' => [
    ['icon'=>'bi-calendar-check','label'=>'Learning workspace','href'=>'../learning/index.php','perm'=>null],
    ['icon' => 'bi-speedometer2', 'label' => 'Dashboard', 'href' => 'index.php', 'perm' => 'view_dashboard'],
  ],
  'Academic Structure' => [
    ['icon' => 'bi-bank', 'label' => 'Colleges', 'href' => 'manage_colleges.php', 'perm' => 'manage_colleges'],
    ['icon' => 'bi-diagram-2', 'label' => 'Departments', 'href' => 'departments.php', 'perm' => 'manage_departments'],
    ['icon' => 'bi-calendar-range', 'label' => 'Sessions & Semesters', 'href' => 'academic_sessions.php', 'perm' => 'manage_classes'],
    ['icon' => 'bi-book', 'label' => 'Subjects', 'href' => 'subjects.php', 'perm' => 'manage_classes'],
    ['icon' => 'bi-person-check', 'label' => 'Teacher Assignments', 'href' => 'teacher_assignments.php', 'perm' => 'manage_users', 'count' => $pending_assignment_count],
    ['icon' => 'bi-arrow-left-right', 'label' => 'Semester Shuffle', 'href' => 'semester_shuffle.php', 'perm' => 'manage_users'],
    ['icon' => 'bi-graph-up-arrow', 'label' => 'Promotion & Detention', 'href' => 'semester_progression.php', 'perm' => 'manage_users'],
    ['icon' => 'bi-mortarboard-fill', 'label' => 'Pass-Out / Alumni', 'href' => 'graduated_students.php', 'perm' => 'manage_users', 'count' => $graduated_students_count],
    ['icon' => 'bi-mortarboard', 'label' => 'Classes & Sections', 'href' => 'classes.php', 'perm' => 'manage_classes'],
    ['icon' => 'bi-folder', 'label' => 'Categories', 'href' => 'categories.php', 'perm' => 'manage_categories'],
  ],
  'Quiz Studio' => [
    ['icon'=>'bi-people','label'=>'Quiz Audiences','href'=>'quiz_audiences.php','perm'=>'manage_quizzes'],
    ['icon' => 'bi-ui-checks-grid', 'label' => 'All Quizzes', 'href' => 'admin_quizzes.php', 'perm' => 'manage_quizzes'],
    ['icon' => 'bi-robot', 'label' => 'AI Quiz Generator', 'href' => 'ai_quiz.php', 'perm' => 'manage_quizzes', 'badge' => 'AI', 'badge_class' => 'bg-warning text-dark'],
    ['icon' => 'bi-question-square', 'label' => 'Question Bank', 'href' => 'questions.php', 'perm' => 'manage_questions'],
    ['icon' => 'bi-upload', 'label' => 'Import Quizzes', 'href' => 'import_quiz.php', 'perm' => 'manage_quizzes'],
  ],
  'User Management' => [
    ['icon' => 'bi-people', 'label' => 'User Directory', 'href' => 'users.php', 'perm' => 'manage_users'],
    ['icon' => 'bi-arrow-counterclockwise', 'label' => 'Teacher Rollback', 'href' => 'teacher_rollback.php', 'perm' => 'manage_users', 'count' => $pending_rollback_count],
    ['icon' => 'bi-person-plus', 'label' => 'Pending Students', 'href' => 'pending_users.php', 'perm' => 'manage_users', 'count' => $pending_student_count],
    ['icon' => 'bi-person-badge', 'label' => 'Pending Faculty', 'href' => 'pending_faculty.php', 'perm' => 'approve_users', 'count' => $pending_faculty_count],
    ['icon' => 'bi-wallet2', 'label' => 'Payment Approvals', 'href' => 'payments.php', 'perm' => 'manage_users', 'count' => $pending_payment_count],
  ],
  'Competitions & Awards' => [
    ['icon' => 'bi-trophy', 'label' => 'Tournaments', 'href' => 'tournaments.php', 'perm' => 'manage_tournaments'],
    ['icon' => 'bi-lightning-charge', 'label' => 'Student Battles', 'href' => 'battles.php', 'perm' => 'manage_battles'],
    ['icon' => 'bi-award', 'label' => 'Certificates', 'href' => 'certificates.php', 'perm' => 'manage_certificates'],
    ['icon' => 'bi-patch-check', 'label' => 'Verify Certificate', 'href' => 'verify_certificate.php', 'perm' => null],
    ['icon' => 'bi-stars', 'label' => 'Rewards & Cosmetics', 'href' => 'cosmetics.php', 'perm' => 'view_dashboard'],
  ],
  'Analytics & Security' => [
    ['icon' => 'bi-bar-chart', 'label' => 'Results', 'href' => 'results.php', 'perm' => 'view_results'],
    ['icon' => 'bi-clipboard-data', 'label' => 'Reports', 'href' => 'reports.php', 'perm' => 'view_reports'],
    ['icon' => 'bi-person-lines-fill', 'label' => 'Student Performance', 'href' => 'student_performance.php', 'perm' => 'view_student_performance'],
    ['icon' => 'bi-bullseye', 'label' => 'Weak Spot Analytics', 'href' => 'student_weak_spots.php', 'perm' => 'view_student_weak_spots'],
    ['icon' => 'bi-chat-left-quote', 'label' => 'User Feedback', 'href' => 'feedback.php', 'perm' => 'view_feedback'],
    ['icon' => 'bi-envelope-gear', 'label' => 'Gmail & Gemini AI', 'href' => 'mail_settings.php', 'perm' => 'manage_users'],
    ['icon' => 'bi-shield-check', 'label' => 'Audit & Security Logs', 'href' => 'audit_log.php', 'perm' => 'view_audit_log'],
    ['icon' => 'bi-shield-exclamation', 'label' => 'Exam Security Events', 'href' => 'exam_security_events.php', 'perm' => 'manage_quizzes'],
  ],
];
?>
<aside class="qc-sidebar">
  <!-- Role Header Card -->
  <div class="p-3 mb-2 rounded-3 text-start qc-sidebar-role-card">
    <div class="d-flex align-items-center gap-2">
      <span class="qc-sidebar-role-icon bg-warning text-dark"><i class="bi bi-shield-lock-fill"></i></span>
      <div class="min-w-0">
        <div class="fw-bold small text-white text-truncate">Super Admin</div>
        <div class="text-muted text-truncate" style="font-size:0.72rem;">System Control Panel</div>
      </div>
    </div>
  </div>

  <div class="qc-sidebar-search">
    <i class="bi bi-search"></i>
    <input type="search" class="form-control form-control-sm qc-sidebar-filter" placeholder="Filter menu..." aria-label="Filter admin menu">
  </div>

  <div class="qc-sidebar-nav" data-portal="superadmin">
    <?php
      $anyActiveSection = false;
      $sectionBlocks = [];
      foreach ($qc_admin_sections as $section => $links) {
        $visible = [];
        $hasActive = false;
        $sectionCount = 0;
        foreach ($links as $l) {
          $perm = $l['perm'] ?? null;
          if ($perm === null || has_permission($perm)) {
            $isActive = ($qc_admin_page === $l['href']);
            if ($isActive) { $hasActive = true; $anyActiveSection = true; }
            $sectionCount += (int)($l['count'] ?? 0);
            $l['_active'] = $isActive;
            $visible[] = $l;
          }
        }
        if ($visible) {
          $sectionBlocks[] = ['title' => $section, 'links' => $visible, 'active' => $hasActive, 'count' => $sectionCount];
        }
      }
      foreach ($sectionBlocks as $idx => $blk):
        $isOpen = $blk['active'] || (!$anyActiveSection && $idx === 0);
    ?>
      <div class="qc-nav-group <?= $isOpen ? 'is-open' : '' ?>">
        <button type="button" class="qc-nav-toggle" aria-expanded="<?= $isOpen ? 'true' : 'false' ?>">
          <span class="d-flex align-items-center gap-2">
            <span><?= e($blk['title']) ?></span>
            <?php if ($blk['count'] > 0): ?>
              <span class="badge bg-danger rounded-pill" style="font-size:0.62rem;"><?= (int)$blk['count'] ?></span>
            <?php endif; ?>
          </span>
          <i class="bi bi-chevron-down qc-chevron"></i>
        </button>
        <div class="qc-nav-items">
          <?php foreach ($blk['links'] as $l): ?>
            <a href="<?= e(base_url('superadmin/' . $l['href'])) ?>" class="<?= $l['_active'] ? 'active' : '' ?>">
              <i class="bi <?= e($l['icon']) ?>"></i>
              <span class="flex-grow-1"><?= e($l['label']) ?></span>
              <?php if (!empty($l['count'])): ?>
                <span class="badge bg-danger rounded-pill ms-auto"><?= (int)$l['count'] ?></span>
              <?php elseif (!empty($l['badge'])): ?>
                <span class="badge <?= e($l['badge_class'] ?? 'bg-primary') ?> ms-auto" style="font-size:0.65rem"><?= e($l['badge']) ?></span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>

    <?php $quickOpen = ($qc_admin_page === 'verify_certificate.php'); ?>
    <div class="qc-nav-group <?= $quickOpen ? 'is-open' : '' ?>">
      <button type="button" class="qc-nav-toggle" aria-expanded="<?= $quickOpen ? 'true' : 'false' ?>">
        <span>Quick Access</span>
        <i class="bi bi-chevron-down qc-chevron"></i>
      </button>
      <div class="qc-nav-items">
        <a href="<?= e(base_url('superadmin/verify_certificate.php')) ?>" class="<?= $qc_admin_page === 'verify_certificate.php' ? 'active' : '' ?>">
          <i class="bi bi-patch-check"></i>
          <span>Verify Certificate</span>
        </a>
        <a href="<?= e(base_url('index.php?public=1')) ?>" target="_blank">
          <i class="bi bi-box-arrow-up-right"></i>
          <span>Public Portal</span>
        </a>
        <a href="<?= e(base_url('profile.php')) ?>">
          <i class="bi bi-person"></i>
          <span>Admin Profile</span>
        </a>
        <a href="<?= e(base_url('logout.php')) ?>" class="text-danger">
          <i class="bi bi-box-arrow-right"></i>
          <span>Log Out</span>
        </a>
      </div>
    </div>
  </div>
</aside>

