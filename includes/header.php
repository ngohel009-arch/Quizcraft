<?php
require_once __DIR__ . '/auth.php';
$qc_user = current_user();
$qc_title = isset($page_title) ? $page_title . ' &middot; ' . APP_NAME : APP_NAME . ' &middot; ' . APP_TAGLINE;
$qc_current = basename($_SERVER['SCRIPT_NAME']);
$qc_uri = $_SERVER['REQUEST_URI'] ?? '';

// Determine User Role
$is_logged_in = is_logged_in();
$user_role_id = (int)($qc_user['role_id'] ?? 0);
$user_role_str = strtolower((string)($qc_user['role'] ?? ''));
$is_superadmin = $is_logged_in && ($user_role_id === 1 || $user_role_str === 'admin' || (function_exists('is_admin') && is_admin()));
$is_teacher = $is_logged_in && !$is_superadmin && ($user_role_id === 2 || (function_exists('has_role') && has_role('Teacher')));
$is_student = $is_logged_in && !$is_superadmin && !$is_teacher;

// Track website surf / page view early once per request
if (isset($conn) && function_exists('track_visit')) {
    try {
        track_visit($conn, $qc_user ?: null);
    } catch (Throwable $e) {
        // ignore counter failure
    }
}

// Pending counts for badges
$nav_pending_students = 0;
$nav_pending_faculty = 0;
if ($is_superadmin) {
    if (function_exists('has_permission') && has_permission('view_pending_registrations')) {
        $nav_pending_students = (int) db_scalar($conn, 'SELECT COUNT(*) FROM pending_registrations WHERE status = "pending" AND role_id = 3');
    }
    if (function_exists('has_permission') && has_permission('approve_users')) {
        $nav_pending_faculty = (int) db_scalar($conn, 'SELECT COUNT(*) FROM pending_registrations WHERE status = "pending" AND role_id = 2');
    }
} elseif ($is_teacher) {
    require_once __DIR__ . '/class_assignments.php';
    $nav_pending_students = qc_pending_registration_count($conn, $qc_user);
}

$qc_body_class = $is_student ? 'qc-student' : ($is_teacher ? 'qc-teacher' : ($is_superadmin ? 'qc-admin' : ''));
$qc_body_class = trim($qc_body_class . ' ' . ($page_body_class ?? ''));
$qc_initial_theme = $_COOKIE['qc-theme'] ?? 'dark';
if (!in_array($qc_initial_theme, ['light', 'dark'], true)) {
    $qc_initial_theme = 'dark';
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= e($qc_initial_theme) ?>" class="<?= $qc_initial_theme === 'dark' ? 'dark-mode' : '' ?>">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(html_entity_decode($qc_title, ENT_QUOTES, 'UTF-8')) ?></title>
  <meta name="description"
    content="QuizCraft - online quiz management system with instant results, leaderboards and certificates.">
  <script>
    (function(){
      try {
        var s = localStorage.getItem('qc-theme');
        var t = (s === 'light' || s === 'dark') ? s : (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
        document.documentElement.setAttribute('data-bs-theme', t);
        if (t === 'dark') {
          document.documentElement.classList.add('dark-mode');
        } else {
          document.documentElement.classList.remove('dark-mode');
        }
      } catch(e) {}
    })();
  </script>
  <link href="<?= e(base_url('assets/vendor/bootstrap.min.css')) ?>" rel="stylesheet">
  <link href="<?= e(base_url('assets/vendor/bootstrap-icons.min.css')) ?>" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
  <link
    href="https://fonts.googleapis.com/css2?family=Sora:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap"
    rel="stylesheet">
  <link href="<?= e(base_url('assets/css/style.css')) ?>?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<link rel="stylesheet" href="<?= e(base_url('assets/css/platform.css')) ?>?v=<?= filemtime(__DIR__ . '/../assets/css/platform.css') ?>">
<link rel="stylesheet" href="<?= e(base_url('assets/css/learning.css')) ?>?v=<?= filemtime(__DIR__ . '/../assets/css/learning.css') ?>">
<link rel="stylesheet" href="<?= e(base_url('assets/css/responsive.css')) ?>?v=<?= filemtime(__DIR__ . '/../assets/css/responsive.css') ?>">
<script>
(function(){const original=window.fetch;window.fetch=function(input,options){const opts=Object.assign({},options||{});const url=new URL(typeof input==='string'?input:input.url,location.href);if(url.origin===location.origin){const headers=new Headers(opts.headers||(input instanceof Request?input.headers:undefined));headers.set('X-CSRF-Token',document.querySelector('meta[name="csrf-token"]').content);opts.headers=headers;}return original.call(window,input,opts);};})();
</script>
</head>

<body class="<?= e($qc_body_class) ?>"><a class="qc-skip" href="#main-content">Skip to content</a>
  <!-- Modern Navigation Bar -->
  <nav class="navbar navbar-expand-lg qc-navbar sticky-top" aria-label="Main navigation">
    <div class="container-fluid px-lg-3">
      <!-- Brand Logo -->
      <a class="navbar-brand d-flex align-items-center gap-2 me-2" href="<?= e(base_url($is_superadmin ? 'superadmin/index.php' : ($is_teacher ? 'teacher/index.php' : ($is_student ? 'student/index.php' : 'index.php')))) ?>">
        <span class="qc-logo"><i class="bi bi-patch-question-fill"></i></span>
        <span class="fw-bold tracking-tight">Quiz<span class="text-amber">Craft</span></span>
        <?php if ($is_superadmin): ?>
          <span class="badge qc-role-badge bg-warning text-dark ms-1 d-none d-xl-inline-flex"><i class="bi bi-shield-fill-check me-1"></i>Admin</span>
        <?php elseif ($is_teacher): ?>
          <span class="badge qc-role-badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 ms-1 d-none d-xl-inline-flex"><i class="bi bi-person-video3 me-1"></i>Teacher</span>
        <?php elseif ($is_student): ?>
          <span class="badge qc-role-badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 ms-1 d-none d-xl-inline-flex"><i class="bi bi-mortarboard me-1"></i>Student</span>
        <?php endif; ?>
      </a>

      <!-- Mobile/Tablet Controls (Notif + Toggle) -->
      <div class="d-flex align-items-center gap-2 d-lg-none ms-auto me-2">
        <?php if ($is_logged_in): 
          $__uid = (int) $qc_user['id'];
          $__unread = notifications_unread_count($conn, $__uid);
        ?>
          <a class="nav-link qc-nav-icon-btn position-relative text-muted" href="<?= e(base_url('notifications.php')) ?>" title="Notifications" aria-label="Notifications">
            <i class="bi bi-bell fs-5"></i>
            <?php if ($__unread > 0): ?>
              <span class="qc-notif-badge rounded-pill bg-danger text-white">
                <?= $__unread > 9 ? '9+' : $__unread ?>
              </span>
            <?php endif; ?>
          </a>
        <?php endif; ?>

        <button id="themeToggleMobile" class="btn btn-link qc-nav-icon-btn text-muted" aria-label="Toggle theme">
          <i class="bi bi-moon-fill fs-5 themeIconSync"></i>
        </button>
      </div>

      <button class="navbar-toggler border-0 shadow-none p-2" type="button" data-bs-toggle="collapse" data-bs-target="#qcNav" aria-controls="qcNav" aria-expanded="false" aria-label="Toggle navigation">
        <i class="bi bi-list fs-3 text-muted"></i>
      </button>

      <div class="collapse navbar-collapse" id="qcNav">
        <!-- ROLE SPECIFIC NAVIGATION LINKS -->
        <ul class="navbar-nav me-auto align-items-lg-center gap-lg-1 ps-lg-2 my-2 my-lg-0">
          <?php if ($is_logged_in): ?>
            <li class="nav-item">
              <a class="nav-link <?= strpos($qc_uri, '/learning/') !== false ? 'active' : '' ?>" href="<?= e(base_url('learning/index.php')) ?>" title="Learning workspace">
                <i class="bi bi-calendar-check me-1 text-info"></i>Workspace
              </a>
            </li>
          <?php endif; ?>

          <?php if ($is_superadmin): ?>
            <!-- ================= SUPER ADMIN NAVIGATION ================= -->
            <li class="nav-item">
              <a class="nav-link <?= strpos($qc_uri, 'superadmin/index.php') !== false || $qc_current === 'index.php' ? 'active' : '' ?>" href="<?= e(base_url('superadmin/index.php')) ?>">
                <i class="bi bi-speedometer2 me-1"></i>Dashboard
              </a>
            </li>

            <!-- Quizzes & Content Dropdown -->
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle <?= in_array($qc_current, ['admin_quizzes.php', 'quiz_audiences.php', 'ai_quiz.php', 'import_quiz.php', 'questions.php', 'categories.php'], true) ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">
                <i class="bi bi-ui-checks-grid me-1"></i>Quizzes
              </a>
              <ul class="dropdown-menu shadow border-0">
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/admin_quizzes.php')) ?>"><i class="bi bi-list-check me-2 text-primary"></i>All Quizzes</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/quiz_audiences.php')) ?>"><i class="bi bi-people me-2 text-secondary"></i>Quiz Audiences</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/ai_quiz.php')) ?>"><i class="bi bi-robot me-2 text-amber"></i>AI Quiz Generator</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/questions.php')) ?>"><i class="bi bi-question-square me-2 text-info"></i>Question Bank</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/categories.php')) ?>"><i class="bi bi-folder me-2 text-warning"></i>Categories</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/import_quiz.php')) ?>"><i class="bi bi-upload me-2 text-success"></i>Import Quizzes</a></li>
              </ul>
            </li>

            <!-- Academics & Semester Structure Dropdown -->
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle <?= in_array($qc_current, ['manage_colleges.php', 'departments.php', 'classes.php', 'academic_sessions.php', 'subjects.php', 'teacher_assignments.php', 'semester_shuffle.php', 'semester_progression.php'], true) ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">
                <i class="bi bi-building me-1"></i>Academics
              </a>
              <ul class="dropdown-menu shadow border-0">
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/academic_sessions.php')) ?>"><i class="bi bi-calendar-range me-2 text-amber"></i>Sessions &amp; Semesters</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/subjects.php')) ?>"><i class="bi bi-book me-2 text-info"></i>Subjects</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/teacher_assignments.php')) ?>"><i class="bi bi-person-check me-2 text-success"></i>Teacher Assignments</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/semester_shuffle.php')) ?>"><i class="bi bi-arrow-left-right me-2 text-primary"></i>Teacher Semester Shuffle</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/semester_progression.php')) ?>"><i class="bi bi-graph-up-arrow me-2 text-warning"></i>Promotion &amp; Detention</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/manage_colleges.php')) ?>"><i class="bi bi-bank me-2 text-amber"></i>Colleges</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/departments.php')) ?>"><i class="bi bi-diagram-2 me-2 text-info"></i>Departments</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/classes.php')) ?>"><i class="bi bi-mortarboard me-2 text-primary"></i>Classes &amp; Sections</a></li>
              </ul>
            </li>

            <!-- Users & Approvals Dropdown -->
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle <?= in_array($qc_current, ['users.php', 'pending_users.php', 'pending_faculty.php', 'teacher_rollback.php', 'payments.php'], true) ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">
                <i class="bi bi-people me-1"></i>Users
                <?php if (($nav_pending_students + $nav_pending_faculty) > 0): ?>
                  <span class="badge bg-danger rounded-pill ms-1"><?= ($nav_pending_students + $nav_pending_faculty) ?></span>
                <?php endif; ?>
              </a>
              <ul class="dropdown-menu shadow border-0">
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/users.php')) ?>"><i class="bi bi-people-fill me-2 text-primary"></i>User Directory</a></li>
                <li>
                  <a class="dropdown-item d-flex justify-content-between align-items-center" href="<?= e(base_url('superadmin/pending_users.php')) ?>">
                    <span><i class="bi bi-person-plus me-2 text-warning"></i>Pending Students</span>
                    <?php if ($nav_pending_students > 0): ?>
                      <span class="badge bg-danger rounded-pill"><?= $nav_pending_students ?></span>
                    <?php endif; ?>
                  </a>
                </li>
                <li>
                  <a class="dropdown-item d-flex justify-content-between align-items-center" href="<?= e(base_url('superadmin/pending_faculty.php')) ?>">
                    <span><i class="bi bi-person-badge me-2 text-info"></i>Pending Faculty</span>
                    <?php if ($nav_pending_faculty > 0): ?>
                      <span class="badge bg-danger rounded-pill"><?= $nav_pending_faculty ?></span>
                    <?php endif; ?>
                  </a>
                </li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/teacher_rollback.php')) ?>"><i class="bi bi-arrow-counterclockwise me-2 text-secondary"></i>Teacher Rollback</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/payments.php')) ?>"><i class="bi bi-wallet2 me-2 text-success"></i>Payment Approvals</a></li>
              </ul>
            </li>

            <!-- Competitions & Arena Dropdown -->
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle <?= in_array($qc_current, ['battles.php', 'tournaments.php', 'certificates.php', 'verify_certificate.php', 'cosmetics.php'], true) ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">
                <i class="bi bi-trophy me-1"></i>Arena
              </a>
              <ul class="dropdown-menu shadow border-0">
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/tournaments.php')) ?>"><i class="bi bi-diagram-3 me-2 text-amber"></i>Knockout Tournaments</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/battles.php')) ?>"><i class="bi bi-lightning-charge me-2 text-danger"></i>Student Battles</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/certificates.php')) ?>"><i class="bi bi-award me-2 text-success"></i>Certificates</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/verify_certificate.php')) ?>"><i class="bi bi-patch-check me-2 text-warning"></i>Verify Certificate</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/cosmetics.php')) ?>"><i class="bi bi-stars me-2 text-info"></i>Rewards &amp; Cosmetics</a></li>
              </ul>
            </li>

            <!-- Analytics & Audit Logs -->
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle <?= in_array($qc_current, ['results.php', 'reports.php', 'student_performance.php', 'student_weak_spots.php', 'audit_log.php', 'exam_security_events.php', 'feedback.php', 'mail_settings.php'], true) ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">
                <i class="bi bi-graph-up-arrow me-1"></i>Analytics
              </a>
              <ul class="dropdown-menu shadow border-0">
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/results.php')) ?>"><i class="bi bi-bar-chart me-2 text-primary"></i>Quiz Results</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/reports.php')) ?>"><i class="bi bi-clipboard-data me-2 text-info"></i>Performance Reports</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/student_performance.php')) ?>"><i class="bi bi-person-lines-fill me-2 text-success"></i>Student Metrics</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/student_weak_spots.php')) ?>"><i class="bi bi-bullseye me-2 text-danger"></i>Weak Spot Analysis</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/exam_security_events.php')) ?>"><i class="bi bi-shield-exclamation me-2 text-danger"></i>Exam Security Events</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/audit_log.php')) ?>"><i class="bi bi-shield-check me-2 text-warning"></i>Audit &amp; Security Logs</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/feedback.php')) ?>"><i class="bi bi-chat-left-quote me-2 text-muted"></i>User Feedback</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('superadmin/mail_settings.php')) ?>"><i class="bi bi-envelope-gear me-2 text-muted"></i>Email Settings</a></li>
              </ul>
            </li>

          <?php elseif ($is_teacher): ?>
            <!-- ================= TEACHER NAVIGATION ================= -->
            <li class="nav-item">
              <a class="nav-link <?= strpos($qc_uri, 'teacher/index.php') !== false || ($qc_current === 'index.php' && strpos($qc_uri, 'teacher') !== false) ? 'active' : '' ?>" href="<?= e(base_url('teacher/index.php')) ?>">
                <i class="bi bi-speedometer2 me-1"></i>Dashboard
              </a>
            </li>

            <!-- My Quizzes & Content -->
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle <?= in_array($qc_current, ['quizzes.php', 'questions.php', 'exam_security_events.php'], true) && strpos($qc_uri, 'teacher') !== false ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">
                <i class="bi bi-ui-checks-grid me-1"></i>Quizzes
              </a>
              <ul class="dropdown-menu shadow border-0">
                <li><a class="dropdown-item" href="<?= e(base_url('teacher/quizzes.php')) ?>"><i class="bi bi-journal-text me-2 text-primary"></i>My Quizzes</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('teacher/questions.php')) ?>"><i class="bi bi-question-square me-2 text-info"></i>Question Bank</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('teacher/exam_security_events.php')) ?>"><i class="bi bi-shield-exclamation me-2 text-danger"></i>Exam Security Events</a></li>
              </ul>
            </li>

            <!-- Students & Academics -->
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle <?= in_array($qc_current, ['users.php', 'pending_users.php', 'assignments.php', 'progression.php'], true) && strpos($qc_uri, 'teacher') !== false ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">
                <i class="bi bi-people me-1"></i>Students
                <?php if ($nav_pending_students > 0): ?>
                  <span class="badge bg-danger rounded-pill ms-1"><?= $nav_pending_students ?></span>
                <?php endif; ?>
              </a>
              <ul class="dropdown-menu shadow border-0">
                <li><a class="dropdown-item" href="<?= e(base_url('teacher/users.php')) ?>"><i class="bi bi-people-fill me-2 text-primary"></i>Enrolled Students</a></li>
                <li>
                  <a class="dropdown-item d-flex justify-content-between align-items-center" href="<?= e(base_url('teacher/pending_users.php')) ?>">
                    <span><i class="bi bi-person-plus me-2 text-warning"></i>Pending Approvals</span>
                    <?php if ($nav_pending_students > 0): ?>
                      <span class="badge bg-danger rounded-pill"><?= $nav_pending_students ?></span>
                    <?php endif; ?>
                  </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= e(base_url('teacher/assignments.php')) ?>"><i class="bi bi-book-half me-2 text-info"></i>Semesters &amp; Subjects</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('teacher/progression.php')) ?>"><i class="bi bi-graph-up-arrow me-2 text-success"></i>Promotion &amp; Detention</a></li>
              </ul>
            </li>

            <!-- Results & Reports -->
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle <?= in_array($qc_current, ['results.php', 'battles.php', 'reports.php', 'student_performance.php', 'student_weak_spots.php'], true) && strpos($qc_uri, 'teacher') !== false ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">
                <i class="bi bi-bar-chart me-1"></i>Reports
              </a>
              <ul class="dropdown-menu shadow border-0">
                <li><a class="dropdown-item" href="<?= e(base_url('teacher/results.php')) ?>"><i class="bi bi-card-checklist me-2 text-success"></i>Quiz Submissions</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('teacher/student_performance.php')) ?>"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Class Performance</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('teacher/student_weak_spots.php')) ?>"><i class="bi bi-bullseye me-2 text-danger"></i>Weak Spot Analysis</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('teacher/reports.php')) ?>"><i class="bi bi-file-earmark-bar-graph me-2 text-info"></i>Summary Reports</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= e(base_url('teacher/battles.php')) ?>"><i class="bi bi-lightning-charge me-2 text-danger"></i>Student Battles</a></li>
              </ul>
            </li>

            <!-- More Tools -->
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle <?= in_array($qc_current, ['announcements.php', 'verify_certificate.php', 'cosmetics.php'], true) && strpos($qc_uri, 'teacher') !== false ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">
                <i class="bi bi-grid me-1"></i>Tools
              </a>
              <ul class="dropdown-menu shadow border-0">
                <li><a class="dropdown-item" href="<?= e(base_url('teacher/announcements.php')) ?>"><i class="bi bi-megaphone me-2 text-warning"></i>Announcements</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('teacher/verify_certificate.php')) ?>"><i class="bi bi-patch-check me-2 text-info"></i>Verify Certificate</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('teacher/cosmetics.php')) ?>"><i class="bi bi-stars me-2 text-primary"></i>Department Rewards</a></li>
              </ul>
            </li>

          <?php elseif ($is_student): ?>
            <!-- ================= STUDENT NAVIGATION ================= -->
            <li class="nav-item">
              <a class="nav-link <?= strpos($qc_uri, 'student/index.php') !== false || $qc_current === 'dashboard.php' ? 'active' : '' ?>" href="<?= e(base_url('student/index.php')) ?>">
                <i class="bi bi-speedometer2 me-1"></i>Dashboard
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link <?= $qc_current === 'quizzes.php' ? 'active' : '' ?>" href="<?= e(base_url('quizzes.php')) ?>">
                <i class="bi bi-ui-checks-grid me-1"></i>Quizzes
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link <?= $qc_current === 'results.php' ? 'active' : '' ?>" href="<?= e(base_url('results.php')) ?>">
                <i class="bi bi-bar-chart-line me-1"></i>Results
              </a>
            </li>

            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle <?= in_array($qc_current, ['my_battles.php', 'tournaments.php', 'leaderboard.php'], true) ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">
                <i class="bi bi-trophy me-1 text-amber"></i>Compete
              </a>
              <ul class="dropdown-menu shadow border-0">
                <li><a class="dropdown-item" href="<?= e(base_url('my_battles.php')) ?>"><i class="bi bi-lightning-charge me-2 text-danger"></i>1v1 Battles</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('tournaments.php')) ?>"><i class="bi bi-trophy me-2 text-amber"></i>Tournaments</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('leaderboard.php')) ?>"><i class="bi bi-award me-2 text-primary"></i>Leaderboard</a></li>
              </ul>
            </li>

            <li class="nav-item">
              <a class="nav-link <?= $qc_current === 'ai_tutor.php' ? 'active' : '' ?>" href="<?= e(base_url('ai_tutor.php')) ?>">
                <i class="bi bi-robot me-1 text-info"></i>AI Tutor
              </a>
            </li>

            <!-- Gamification / Rewards Dropdown -->
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle <?= in_array($qc_current, ['gamification.php', 'mastery.php', 'achievements.php', 'shop.php', 'inventory.php', 'verify_certificate.php'], true) ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">
                <i class="bi bi-controller me-1 text-primary"></i>Rewards
              </a>
              <ul class="dropdown-menu shadow border-0">
                <li><a class="dropdown-item" href="<?= e(base_url('gamification.php')) ?>"><i class="bi bi-graph-up me-2 text-primary"></i>Learning Progress</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('mastery.php')) ?>"><i class="bi bi-patch-check me-2 text-success"></i>Mastery Levels</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('achievements.php')) ?>"><i class="bi bi-trophy me-2 text-amber"></i>Achievements</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('student/verify_certificate.php')) ?>"><i class="bi bi-patch-check me-2 text-info"></i>Verify Certificate</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= e(base_url('shop.php')) ?>"><i class="bi bi-shop me-2 text-warning"></i>Coin Shop</a></li>
                <li><a class="dropdown-item" href="<?= e(base_url('inventory.php')) ?>"><i class="bi bi-bag-check me-2 text-info"></i>My Inventory</a></li>
              </ul>
            </li>

          <?php else: ?>
            <!-- ================= GUEST / PUBLIC NAVIGATION ================= -->
            <li class="nav-item">
              <a class="nav-link <?= $qc_current === 'index.php' ? 'active' : '' ?>" href="<?= e(base_url('index.php')) ?>">
                <i class="bi bi-house-door me-1"></i> Home
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $qc_current === 'quizzes.php' ? 'active' : '' ?>" href="<?= e(base_url('quizzes.php')) ?>">
                <i class="bi bi-ui-checks-grid me-1"></i> Quizzes
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $qc_current === 'leaderboard.php' ? 'active' : '' ?>" href="<?= e(base_url('leaderboard.php')) ?>">
                <i class="bi bi-trophy me-1"></i> Leaderboard
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $qc_current === 'verify.php' ? 'active' : '' ?>" href="<?= e(base_url('verify.php')) ?>">
                <i class="bi bi-patch-check me-1"></i> Verify Certificate
              </a>
            </li>
          <?php endif; ?>

        </ul>

        <!-- RIGHT CONTROLS (NOTIFICATIONS, PROFILE, THEME) -->
        <ul class="navbar-nav ms-auto align-items-lg-center qc-nav-right-controls gap-2 pt-2 pt-lg-0">

          <?php if ($is_logged_in): 
            $__uid = (int) $qc_user['id'];
            $__unread = notifications_unread_count($conn, $__uid);
            $__latest = notifications_latest($conn, $__uid, 8);
          ?>
            <!-- Desktop Notifications Dropdown -->
            <li class="nav-item dropdown d-none d-lg-flex align-items-center">
              <a class="nav-link qc-nav-icon-btn position-relative" href="#" id="navNotif" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications" aria-label="Notifications">
                <i class="bi bi-bell fs-6"></i>
                <?php if ($__unread > 0): ?>
                  <span class="qc-notif-badge rounded-pill bg-danger text-white" id="notifBadge">
                    <?= $__unread > 9 ? '9+' : $__unread ?>
                  </span>
                <?php else: ?>
                  <span class="d-none" id="notifBadge"></span>
                <?php endif; ?>
              </a>
              <div class="dropdown-menu dropdown-menu-end p-0 shadow-lg border-0 qc-dropdown-card" style="width:min(380px,94vw)">
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                  <span class="fw-bold small d-flex align-items-center gap-2">
                    <i class="bi bi-bell-fill text-amber"></i> Notifications
                    <?php if ($__unread > 0): ?>
                      <span class="badge bg-danger rounded-pill"><?= $__unread ?> new</span>
                    <?php endif; ?>
                  </span>
                  <form method="post" action="<?= e(base_url('notifications.php')) ?>" class="m-0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="mark_all">
                    <button type="submit" class="btn btn-link btn-sm p-0 small text-amber text-decoration-none">Mark all read</button>
                  </form>
                </div>
                <div style="max-height:350px;overflow-y:auto" id="notifList">
                  <?php if (!$__latest): ?>
                    <div class="px-3 py-4 text-center text-muted small">
                      <i class="bi bi-bell-slash fs-4 d-block mb-1 opacity-50"></i>
                      No notifications yet
                    </div>
                  <?php else: foreach ($__latest as $n): ?>
                    <a href="<?= e(base_url('notifications.php?go=' . (int)$n['id'])) ?>"
                       class="dropdown-item py-2 px-3 border-bottom <?= $n['is_read'] ? '' : 'qc-notif-unread' ?>">
                      <div class="d-flex gap-2 align-items-start">
                        <i class="bi <?= e(notification_icon($n['type'])) ?> text-amber mt-1"></i>
                        <div class="flex-grow-1 min-w-0">
                          <div class="small fw-semibold text-truncate"><?= e($n['title']) ?></div>
                          <div class="small text-muted text-wrap line-clamp-2" style="font-size:0.82rem;line-height:1.3;"><?= e($n['message']) ?></div>
                          <div class="text-muted" style="font-size:0.7rem;margin-top:2px"><?= e(date('d M, h:i A', strtotime($n['created_at']))) ?></div>
                        </div>
                        <?php if (!$n['is_read']): ?>
                          <span class="rounded-circle bg-primary flex-shrink-0" style="width:7px;height:7px;margin-top:6px"></span>
                        <?php endif; ?>
                      </div>
                    </a>
                  <?php endforeach; endif; ?>
                </div>
                <div class="border-top text-center p-2 bg-body-tertiary rounded-bottom">
                  <a href="<?= e(base_url('notifications.php')) ?>" class="small text-amber fw-semibold text-decoration-none">
                    View all notifications <i class="bi bi-arrow-right ms-1"></i>
                  </a>
                </div>
              </div>
            </li>

            <!-- User Profile Dropdown -->
            <li class="nav-item dropdown d-flex align-items-center">
              <a class="nav-link dropdown-toggle d-inline-flex align-items-center rounded-pill qc-user-pill" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                <?= render_avatar($qc_user, 26, ['frame' => $qc_user['avatar_frame'] ?? '', 'show_badge' => false]) ?>
                <div class="d-none d-sm-flex flex-column text-start qc-user-pill-meta">
                  <span class="fw-semibold text-truncate qc-user-pill-name"><?= e(explode(' ', $qc_user['name'])[0]) ?></span>
                  <span class="text-muted qc-user-pill-role">
                    <?= $is_superadmin ? 'Super Admin' : ($is_teacher ? 'Teacher' : 'Student') ?>
                  </span>
                </div>
              </a>
              <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 qc-dropdown-card p-2" style="min-width:min(240px, calc(100vw - 1.5rem)); max-width:calc(100vw - 1rem);">
                <!-- Profile Header -->
                <li class="px-3 py-2 mb-1 border-bottom">
                  <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="fw-bold text-truncate"><?= e($qc_user['name']) ?></div>
                    <?php if (!empty($qc_user['active_badge_name'])): ?>
                      <?= render_user_badge($qc_user, ['size' => 'sm', 'show_icon_only' => true]) ?>
                    <?php endif; ?>
                  </div>
                  <div class="text-muted small text-truncate" style="font-size:0.78rem;"><?= e($qc_user['email']) ?></div>
                  <div class="mt-1 d-flex align-items-center gap-1">
                    <?php if ($is_superadmin): ?>
                      <span class="badge bg-warning text-dark" style="font-size:0.68rem;"><i class="bi bi-shield-check me-1"></i>Super Admin</span>
                    <?php elseif ($is_teacher): ?>
                      <span class="badge bg-info text-dark" style="font-size:0.68rem;"><i class="bi bi-person-video3 me-1"></i>Teacher</span>
                    <?php else: ?>
                      <span class="badge bg-primary" style="font-size:0.68rem;"><i class="bi bi-trophy me-1"></i><?= (int)($qc_user['xp'] ?? 0) ?> XP</span>
                      <span class="badge bg-warning text-dark" style="font-size:0.68rem;"><i class="bi bi-coin me-1"></i><?= (int)($qc_user['coins'] ?? 0) ?></span>
                    <?php endif; ?>
                  </div>
                </li>

                <!-- Links based on Role -->
                <?php if ($is_superadmin): ?>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('superadmin/index.php')) ?>"><i class="bi bi-speedometer2 me-2 text-warning"></i> Admin Center</a></li>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('superadmin/users.php')) ?>"><i class="bi bi-people me-2 text-primary"></i> Manage Users</a></li>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('superadmin/admin_quizzes.php')) ?>"><i class="bi bi-ui-checks-grid me-2 text-info"></i> Manage Quizzes</a></li>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('superadmin/verify_certificate.php')) ?>"><i class="bi bi-patch-check me-2 text-warning"></i> Verify Certificate</a></li>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('profile.php')) ?>"><i class="bi bi-person-gear me-2 text-success"></i> My Profile</a></li>
                <?php elseif ($is_teacher): ?>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('teacher/index.php')) ?>"><i class="bi bi-speedometer2 me-2 text-info"></i> Teacher Dashboard</a></li>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('teacher/quizzes.php')) ?>"><i class="bi bi-journal-text me-2 text-primary"></i> My Quizzes</a></li>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('teacher/users.php')) ?>"><i class="bi bi-people me-2 text-success"></i> My Students</a></li>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('teacher/verify_certificate.php')) ?>"><i class="bi bi-patch-check me-2 text-info"></i> Verify Certificate</a></li>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('feedback.php')) ?>"><i class="bi bi-chat-left-quote me-2 text-amber"></i> Send Feedback</a></li>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('teacher/profile.php')) ?>"><i class="bi bi-person-gear me-2 text-warning"></i> My Profile</a></li>
                <?php else: ?>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('student/index.php')) ?>"><i class="bi bi-grid me-2 text-primary"></i> Student Dashboard</a></li>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('profile.php')) ?>"><i class="bi bi-person me-2 text-info"></i> My Profile</a></li>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('results.php')) ?>"><i class="bi bi-bar-chart-line me-2 text-success"></i> My Results</a></li>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('student/verify_certificate.php')) ?>"><i class="bi bi-patch-check me-2 text-amber"></i> Verify Certificate</a></li>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('bookmarked_questions.php')) ?>"><i class="bi bi-bookmark me-2 text-warning"></i> Bookmarked Questions</a></li>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('achievements.php')) ?>"><i class="bi bi-trophy me-2 text-amber"></i> Achievements</a></li>
                  <li><a class="dropdown-item rounded py-2" href="<?= e(base_url('feedback.php')) ?>"><i class="bi bi-chat-left-quote me-2 text-info"></i> Send Feedback</a></li>
                <?php endif; ?>

                <li><hr class="dropdown-divider my-1"></li>
                <li><a class="dropdown-item rounded py-2 text-danger" href="<?= e(base_url('logout.php')) ?>"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
              </ul>
            </li>

          <?php else: ?>
            <!-- Guest Controls -->
            <li class="nav-item"><a class="nav-link px-3" href="<?= e(base_url('login.php')) ?>">Log in</a></li>
            <li class="nav-item"><a class="btn qc-btn btn-sm px-3" href="<?= e(base_url('register.php')) ?>"><i class="bi bi-person-plus me-1"></i> Get Started</a></li>
          <?php endif; ?>

          <!-- Desktop Theme Switch -->
          <li id="themeToggle-item" class="nav-item d-none d-lg-flex align-items-center">
            <button id="themeToggle" class="btn btn-link qc-nav-icon-btn text-muted" aria-label="Toggle theme">
              <i id="themeIcon" class="bi bi-moon-fill fs-6 themeIconSync"></i>
            </button>
          </li>

          <!-- Mobile Theme Switch inside menu -->
          <li class="nav-item d-lg-none mt-2 pt-2 border-top border-surface">
            <button type="button" class="btn btn-link nav-link theme-toggle-btn w-100 text-start d-flex align-items-center justify-content-between p-2" aria-label="Toggle theme" title="Toggle theme">
              <span class="d-flex align-items-center"><i class="bi bi-circle-half me-2 text-amber"></i><span>Appearance / Theme</span></span>
              <i class="bi bi-moon-fill fs-5 themeIconSync"></i>
            </button>
          </li>

        </ul>
      </div>
    </div>
  </nav>

  <!-- Global Theme Switcher Engine -->
  <script>
    (function(){
      const root = document.documentElement;
      const storageKey = 'qc-theme';

      function syncUI(theme){
        const isDark = (theme === 'dark');
        const icons = document.querySelectorAll('.themeIconSync');
        icons.forEach(function(icon){
          if(isDark){
            icon.className = 'bi bi-moon-fill fs-5 themeIconSync';
          } else {
            icon.className = 'bi bi-sun-fill fs-5 themeIconSync text-warning';
          }
        });

        const allButtons = document.querySelectorAll('#themeToggle, #themeToggleMobile, .theme-toggle-btn');
        allButtons.forEach(function(btn){
          btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
          btn.setAttribute('title', isDark ? 'Switch to Light Theme' : 'Switch to Dark Theme');
        });
      }

      function setTheme(theme, save){
        const targetTheme = (theme === 'light') ? 'light' : 'dark';
        root.setAttribute('data-bs-theme', targetTheme);
        
        if(targetTheme === 'dark'){
          root.classList.add('dark-mode');
          if(document.body) document.body.classList.add('dark-mode');
        } else {
          root.classList.remove('dark-mode');
          if(document.body) document.body.classList.remove('dark-mode');
        }

        syncUI(targetTheme);

        if(save){
          try {
            localStorage.setItem(storageKey, targetTheme);
            document.cookie = 'qc-theme=' + encodeURIComponent(targetTheme) + ';path=/;max-age=31536000;SameSite=Lax';
          } catch(err){}
        }
      }

      function getSavedTheme(){
        try {
          const stored = localStorage.getItem(storageKey);
          if(stored === 'light' || stored === 'dark') return stored;
          if(window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) return 'light';
        } catch(e){}
        return root.getAttribute('data-bs-theme') || 'dark';
      }

      function toggleTheme(e){
        if(e) {
          e.preventDefault();
          e.stopPropagation();
        }
        const current = root.getAttribute('data-bs-theme') || 'dark';
        const next = (current === 'dark') ? 'light' : 'dark';
        setTheme(next, true);
      }

      // Initial Sync
      const initial = getSavedTheme();
      setTheme(initial, false);

      // Event delegation for all theme toggle elements
      document.addEventListener('click', function(e){
        const target = e.target.closest('#themeToggle, #themeToggleMobile, .theme-toggle-btn');
        if(target){
          toggleTheme(e);
        }
      });

      // Sync on DOMContentLoaded
      if(document.readyState === 'loading'){
        document.addEventListener('DOMContentLoaded', function(){
          setTheme(getSavedTheme(), false);
        });
      } else {
        setTheme(getSavedTheme(), false);
      }

      // Global window helpers
      window.qcSetTheme = setTheme;
      window.qcToggleTheme = toggleTheme;
    })();
  </script>

  <!-- Flash Alerts Notification -->
  <?php $qc_flash = get_flash(); ?>
  <?php if ($qc_flash): ?>
    <div class="container-fluid px-lg-4 mt-3">
      <div class="alert alert-<?= e($qc_flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
        <?= e($qc_flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    </div>
  <?php endif; ?>

  <main id="main-content" tabindex="-1">
