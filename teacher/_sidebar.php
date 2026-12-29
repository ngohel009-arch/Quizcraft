<?php
/**
 * QuizCraft - Teacher Portal Sidebar Navigation
 */
global $conn;
$qc_teacher_page = basename($_SERVER['SCRIPT_NAME']);
$currentUser = current_user();

require_once __DIR__ . '/../includes/class_assignments.php';
$pending_student_count = $currentUser ? qc_pending_registration_count($conn,$currentUser) : 0;

$qc_teacher_sections = [
  'Overview' => [
    ['icon'=>'bi-calendar-check','label'=>'Learning workspace','href'=>'../learning/index.php','perm'=>null],
    ['icon' => 'bi-speedometer2', 'label' => 'Dashboard', 'href' => 'index.php', 'perm' => 'view_dashboard'],
    ['icon' => 'bi-book-half', 'label' => 'Semesters & Subjects', 'href' => 'assignments.php', 'perm' => null],
  ],
  'Quiz Studio' => [
    ['icon' => 'bi-journal-text', 'label' => 'My Quizzes', 'href' => 'quizzes.php', 'perm' => 'manage_quizzes'],
    ['icon' => 'bi-question-square', 'label' => 'Question Bank', 'href' => 'questions.php', 'perm' => 'manage_questions'],
    ['icon' => 'bi-shield-exclamation', 'label' => 'Exam Security Events', 'href' => 'exam_security_events.php', 'perm' => 'manage_quizzes'],
  ],
  'Student Management' => [
    ['icon' => 'bi-people', 'label' => 'Enrolled Students', 'href' => 'users.php', 'perm' => 'manage_users'],
    ['icon' => 'bi-graph-up-arrow', 'label' => 'Promotion & Detention', 'href' => 'progression.php', 'perm' => null],
    ['icon' => 'bi-person-plus', 'label' => 'Pending Approvals', 'href' => 'pending_users.php', 'perm' => 'manage_users', 'count' => $pending_student_count],
  ],
  'Submissions & Battles' => [
    ['icon' => 'bi-card-checklist', 'label' => 'Quiz Submissions', 'href' => 'results.php', 'perm' => 'view_results'],
    ['icon' => 'bi-trophy', 'label' => 'My Tournaments', 'href' => 'tournaments.php', 'perm' => null],
    ['icon' => 'bi-lightning-charge', 'label' => 'Student Battles', 'href' => 'battles.php', 'perm' => 'manage_battles'],
    ['icon' => 'bi-patch-check', 'label' => 'Verify Certificate', 'href' => 'verify_certificate.php', 'perm' => null],
    ['icon' => 'bi-stars', 'label' => 'Department Rewards', 'href' => 'cosmetics.php', 'perm' => 'view_dashboard'],
    ['icon' => 'bi-megaphone', 'label' => 'Announcements', 'href' => 'announcements.php', 'perm' => 'manage_announcements'],
  ],
  'Analytics & Reports' => [
    ['icon' => 'bi-person-lines-fill', 'label' => 'Student Performance', 'href' => 'student_performance.php', 'perm' => 'view_student_performance'],
    ['icon' => 'bi-bullseye', 'label' => 'Weak Spot Analytics', 'href' => 'student_weak_spots.php', 'perm' => 'view_student_weak_spots'],
    ['icon' => 'bi-clipboard-data', 'label' => 'General Reports', 'href' => 'reports.php', 'perm' => 'view_reports'],
  ],
];
?>
<aside class="qc-sidebar">
  <!-- Teacher Role Header Card -->
  <div class="p-3 mb-2 rounded-3 text-start qc-sidebar-role-card">
    <div class="d-flex align-items-center gap-2">
      <span class="qc-sidebar-role-icon bg-info text-dark"><i class="bi bi-person-video3"></i></span>
      <div class="min-w-0">
        <div class="fw-bold small text-white text-truncate">Teacher Portal</div>
        <div class="text-muted text-truncate" style="font-size:0.72rem;"><?= e($currentUser['name'] ?? 'Faculty Member') ?></div>
      </div>
    </div>
  </div>

  <div class="qc-sidebar-search">
    <i class="bi bi-search"></i>
    <input type="search" class="form-control form-control-sm qc-sidebar-filter" placeholder="Filter menu..." aria-label="Filter teacher menu">
  </div>

  <div class="qc-sidebar-nav" data-portal="teacher">
    <?php
      $anyActiveSection = false;
      $sectionBlocks = [];
      foreach ($qc_teacher_sections as $section => $links) {
        $visible = [];
        $hasActive = false;
        $sectionCount = 0;
        foreach ($links as $l) {
          $perm = $l['perm'] ?? null;
          if ($perm === null || has_permission($perm) || has_role('Teacher')) {
            $isActive = ($qc_teacher_page === $l['href']);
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
            <a href="<?= e(base_url('teacher/' . $l['href'])) ?>" class="<?= $l['_active'] ? 'active' : '' ?>">
              <i class="bi <?= e($l['icon']) ?>"></i>
              <span class="flex-grow-1"><?= e($l['label']) ?></span>
              <?php if (!empty($l['count'])): ?>
                <span class="badge bg-danger rounded-pill ms-auto"><?= (int)$l['count'] ?></span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>

    <?php $acctOpen = in_array($qc_teacher_page, ['verify_certificate.php', 'profile.php', 'leave_account.php', 'feedback.php'], true); ?>
    <div class="qc-nav-group <?= $acctOpen ? 'is-open' : '' ?>">
      <button type="button" class="qc-nav-toggle" aria-expanded="<?= $acctOpen ? 'true' : 'false' ?>">
        <span>Account</span>
        <i class="bi bi-chevron-down qc-chevron"></i>
      </button>
      <div class="qc-nav-items">
        <a href="<?= e(base_url('teacher/verify_certificate.php')) ?>" class="<?= $qc_teacher_page === 'verify_certificate.php' ? 'active' : '' ?>">
          <i class="bi bi-patch-check"></i>
          <span>Verify Certificate</span>
        </a>
        <a href="<?= e(base_url('feedback.php')) ?>" class="<?= $qc_teacher_page === 'feedback.php' ? 'active' : '' ?>">
          <i class="bi bi-chat-left-quote"></i>
          <span>Send Feedback</span>
        </a>
        <a href="<?= e(base_url('teacher/profile.php')) ?>" class="<?= $qc_teacher_page === 'profile.php' ? 'active' : '' ?>">
          <i class="bi bi-person-gear"></i>
          <span>My Profile</span>
        </a>
        <a href="<?= e(base_url('teacher/leave_account.php')) ?>" class="<?= $qc_teacher_page === 'leave_account.php' ? 'active text-danger' : 'text-danger' ?>">
          <i class="bi bi-box-arrow-left"></i>
          <span>Handover &amp; Leave</span>
        </a>
        <a href="<?= e(base_url('logout.php')) ?>" class="text-danger">
          <i class="bi bi-box-arrow-right"></i>
          <span>Log Out</span>
        </a>
      </div>
    </div>
  </div>
</aside>