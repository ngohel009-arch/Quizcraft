<?php
/**
 * QuizCraft - Teacher Portal Dashboard
 * Showcase Grade Faculty Command Center
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/portal.php';
require_role('Teacher');

$user = current_user();
$uid = (int) $user['id'];
$cid = (int) ($user['college_id'] ?? 0);
$did = (int) ($user['department_id'] ?? 0);

// Key Stats
$quizCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM quizzes WHERE created_by = ?', 'i', [$uid]);
$questionCount = (int) db_scalar($conn, '
    SELECT COUNT(*) FROM questions q 
    JOIN quizzes qz ON q.quiz_id = qz.id 
    WHERE qz.created_by = ?', 'i', [$uid]);

$studentCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM users WHERE role_id = 3 AND college_id=? AND department_id=?', 'ii', [$cid,$did]);

require_once __DIR__ . '/../includes/class_assignments.php';
$pendingStudents = qc_pending_registration_count($conn, $user);

$attemptCount = (int) db_scalar($conn, '
    SELECT COUNT(r.id) FROM results r 
    JOIN quizzes q ON q.id = r.quiz_id 
    WHERE q.created_by = ?', 'i', [$uid]);

// Recent Submissions on Teacher's Quizzes
$recentResults = db_all($conn, '
    SELECT r.*, u.name AS student_name, COALESCE(p.avatar, "default.png") AS avatar, q.title AS quiz_title
    FROM results r
    JOIN users u ON u.id = r.user_id
    LEFT JOIN user_profiles p ON p.user_id = u.id
    JOIN quizzes q ON q.id = r.quiz_id
    WHERE q.created_by = ?
    ORDER BY r.attempted_at DESC LIMIT 6', 'i', [$uid]);

$siteStats = function_exists('track_visit') ? track_visit($conn, $user) : [0, 0, 0, 0, 0];
[$siteTotalSurfs, $siteUniqueSurfs, $siteStudentSurfs, $siteTeacherSurfs] = $siteStats;

$page_title = 'Teacher Dashboard';
portal_header($page_title, 'teacher');
?>

<!-- Header Title & Quick Actions -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <div class="d-flex align-items-center gap-2 mb-1">
      <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2 py-1">FACULTY PORTAL</span>
      <span class="text-muted small"><?= e($user['department_name'] ?? 'Academic Department') ?></span>
      <?php if (!empty($user['class'])): ?>
        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1">
          <i class="bi bi-mortarboard me-1"></i><?= e($user['class'] === 'All' ? 'All Semesters' : $user['class']) ?>
        </span>
      <?php endif; ?>
    </div>
    <h2 class="mb-0 fw-bold">Welcome back, <?= e($user['name']) ?> 👋</h2>
    <p class="text-muted small mb-0">Manage quizzes, track student performance, and evaluate learning outcomes.</p>
  </div>

  <div class="d-flex flex-wrap gap-2">
    <a href="<?= e(base_url('teacher/quizzes.php')) ?>" class="btn qc-btn btn-sm">
      <i class="bi bi-plus-lg me-1"></i> Create Quiz
    </a>
    <a href="<?= e(base_url('teacher/questions.php')) ?>" class="btn qc-btn-ghost btn-sm">
      <i class="bi bi-question-square me-1"></i> Question Bank
    </a>
    <?php if ($pendingStudents > 0): ?>
      <a href="<?= e(base_url('teacher/pending_users.php')) ?>" class="btn btn-warning btn-sm text-dark fw-semibold">
        <i class="bi bi-person-plus-fill me-1"></i> <?= $pendingStudents ?> Approvals
      </a>
    <?php endif; ?>
    <span class="badge bg-surface-2 text-body border d-inline-flex align-items-center gap-2 px-3 py-2" title="Website Surf Counter (Total / Teacher / Student)">
      <i class="bi bi-activity text-amber"></i>
      <span>Site Surfs: <strong><?= number_format($siteTotalSurfs) ?></strong></span>
      <span class="text-muted">(Teacher: <?= number_format($siteTeacherSurfs) ?> · Student: <?= number_format($siteStudentSurfs) ?>)</span>
    </span>
  </div>
</div>

<!-- 5 Statistics Tiles Grid -->
<div class="row g-3 mb-4">
  
  <!-- Stat 1: My Quizzes -->
  <div class="col-6 col-lg-4 col-xl">
    <div class="qc-card qc-card-hover p-3 h-100 d-flex align-items-center gap-3">
      <div class="qc-icon mb-0 flex-shrink-0 bg-primary bg-opacity-10 text-primary">
        <i class="bi bi-ui-checks-grid"></i>
      </div>
      <div>
        <div class="fs-3 fw-bold"><?= $quizCount ?></div>
        <div class="text-muted small">My Quizzes</div>
      </div>
    </div>
  </div>

  <!-- Stat 2: Questions Bank -->
  <div class="col-6 col-lg-4 col-xl">
    <div class="qc-card qc-card-hover p-3 h-100 d-flex align-items-center gap-3">
      <div class="qc-icon mb-0 flex-shrink-0 qc-icon-amber">
        <i class="bi bi-question-square"></i>
      </div>
      <div>
        <div class="fs-3 fw-bold"><?= $questionCount ?></div>
        <div class="text-muted small">My Questions</div>
      </div>
    </div>
  </div>

  <!-- Stat 3: Enrolled Students -->
  <div class="col-6 col-lg-4 col-xl">
    <div class="qc-card qc-card-hover p-3 h-100 d-flex align-items-center gap-3">
      <div class="qc-icon mb-0 flex-shrink-0 bg-success bg-opacity-10 text-success">
        <i class="bi bi-people"></i>
      </div>
      <div>
        <div class="fs-3 fw-bold"><?= $studentCount ?></div>
        <div class="text-muted small">Enrolled Students</div>
      </div>
    </div>
  </div>

  <!-- Stat 4: Total Attempts -->
  <div class="col-6 col-lg-4 col-xl">
    <div class="qc-card qc-card-hover p-3 h-100 d-flex align-items-center gap-3">
      <div class="qc-icon mb-0 flex-shrink-0 bg-danger bg-opacity-10 text-danger">
        <i class="bi bi-card-checklist"></i>
      </div>
      <div>
        <div class="fs-3 fw-bold"><?= $attemptCount ?></div>
        <div class="text-muted small">Quiz Attempts</div>
      </div>
    </div>
  </div>

  <!-- Stat 5: Pending Approvals -->
  <div class="col-12 col-lg-4 col-xl">
    <div class="qc-card qc-card-hover p-3 h-100 d-flex align-items-center gap-3 <?= $pendingStudents > 0 ? 'border-warning' : '' ?>">
      <div class="qc-icon mb-0 flex-shrink-0 bg-warning bg-opacity-10 text-warning">
        <i class="bi bi-person-badge"></i>
      </div>
      <div>
        <div class="fs-3 fw-bold <?= $pendingStudents > 0 ? 'text-amber' : '' ?>"><?= $pendingStudents ?></div>
        <div class="text-muted small">Pending Approvals</div>
      </div>
    </div>
  </div>

</div>

<!-- Recent Submissions & Quick Navigation -->
<div class="row g-4">
  
  <!-- Left: Recent Submissions Table -->
  <div class="col-lg-8">
    <div class="qc-card p-0 shadow-sm overflow-hidden h-100 d-flex flex-column">
      <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-surface-2">
        <h6 class="mb-0 fw-bold d-flex align-items-center gap-2">
          <i class="bi bi-clock-history text-amber"></i> Recent Student Submissions
        </h6>
        <a href="<?= e(base_url('teacher/results.php')) ?>" class="small text-amber text-decoration-none fw-semibold">
          View All <i class="bi bi-arrow-right ms-1"></i>
        </a>
      </div>

      <div class="p-0 flex-grow-1">
        <?php if (!$recentResults): ?>
          <div class="text-center py-5 text-muted">
            <i class="bi bi-clipboard-x display-6 d-block mb-2 opacity-50"></i>
            No student quiz submissions recorded yet.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.9rem;">
              <thead class="bg-surface-2 text-muted small">
                <tr>
                  <th class="ps-4">Student</th>
                  <th>Quiz</th>
                  <th class="text-center">Score</th>
                  <th class="text-end pe-4">Date</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recentResults as $r): 
                  $isPass = (($r['status'] ?? '') === 'PASS' || (float)($r['percentage'] ?? 0) >= 40);
                ?>
                  <tr>
                    <td class="ps-4">
                      <div class="d-flex align-items-center gap-2">
                        <img src="<?= e(avatar_url($r['avatar'], $r['student_name'])) ?>" class="qc-avatar-sm" alt="">
                        <span class="fw-semibold text-white text-truncate"><?= e($r['student_name']) ?></span>
                      </div>
                    </td>
                    <td class="text-muted text-truncate" style="max-width: 180px;">
                      <?= e($r['quiz_title']) ?>
                    </td>
                    <td class="text-center">
                      <span class="badge <?= $isPass ? 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' : 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25' ?>">
                        <?= round((float)($r['percentage'] ?? 0), 1) ?>% &middot; <?= $isPass ? 'PASS' : 'FAIL' ?>
                      </span>
                    </td>
                    <td class="text-end pe-4 text-muted small">
                      <?= date('d M, h:i A', strtotime($r['attempted_at'] ?? 'now')) ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Right: Quick Faculty Tools & Analytics Hub -->
  <div class="col-lg-4">
    <div class="qc-card p-4 shadow-sm h-100 d-flex flex-column">
      <h6 class="fw-bold mb-3 d-flex align-items-center gap-2">
        <i class="bi bi-lightning-charge-fill text-amber"></i> Quick Studio Tools
      </h6>

      <div class="d-flex flex-column gap-2 mb-4 flex-grow-1">
        <a href="<?= e(base_url('teacher/student_performance.php')) ?>" class="btn qc-btn-ghost btn-sm text-start p-3 rounded-3 d-flex align-items-center justify-content-between">
          <div>
            <div class="fw-semibold text-white"><i class="bi bi-person-lines-fill text-primary me-2"></i>Class Performance</div>
            <small class="text-muted">Student-wise marks & completion</small>
          </div>
          <i class="bi bi-chevron-right text-muted"></i>
        </a>

        <a href="<?= e(base_url('teacher/student_weak_spots.php')) ?>" class="btn qc-btn-ghost btn-sm text-start p-3 rounded-3 d-flex align-items-center justify-content-between">
          <div>
            <div class="fw-semibold text-white"><i class="bi bi-bullseye text-danger me-2"></i>Weak Spots Analysis</div>
            <small class="text-muted">Topics students struggle with</small>
          </div>
          <i class="bi bi-chevron-right text-muted"></i>
        </a>

        <a href="<?= e(base_url('teacher/battles.php')) ?>" class="btn qc-btn-ghost btn-sm text-start p-3 rounded-3 d-flex align-items-center justify-content-between">
          <div>
            <div class="fw-semibold text-white"><i class="bi bi-sword text-warning me-2"></i>Student Battles</div>
            <small class="text-muted">Review 1v1 match results</small>
          </div>
          <i class="bi bi-chevron-right text-muted"></i>
        </a>

        <a href="<?= e(base_url('teacher/reports.php')) ?>" class="btn qc-btn-ghost btn-sm text-start p-3 rounded-3 d-flex align-items-center justify-content-between">
          <div>
            <div class="fw-semibold text-white"><i class="bi bi-clipboard-data text-info me-2"></i>Export Summary</div>
            <small class="text-muted">Download class marks report</small>
          </div>
          <i class="bi bi-chevron-right text-muted"></i>
        </a>
      </div>

      <div class="p-3 rounded-3 bg-surface-2 border text-center mt-auto">
        <small class="text-muted d-block mb-2">Need to announce an upcoming quiz?</small>
        <a href="<?= e(base_url('teacher/announcements.php')) ?>" class="btn qc-btn btn-sm w-100">
          <i class="bi bi-megaphone me-1"></i> Post Announcement
        </a>
      </div>

    </div>
  </div>
</div>

<?php
$myApproved = qc_teacher_approved_assignments($conn, $uid);
$myPendingReqCount = (int)db_scalar($conn, 'SELECT COUNT(*) FROM teacher_subject_requests WHERE teacher_id = ? AND status = "pending"', 'i', [$uid]);
$myAssignedStudents = qc_teacher_assigned_students($conn, $uid);
$mySemStats = [];
foreach ($myApproved as $ma) {
    $sid = (int)$ma['semester_id'];
    if (!isset($mySemStats[$sid])) {
        $mySemStats[$sid] = [
            'name' => $ma['semester_name'],
            'status' => $ma['effective_status'],
            'remaining_days' => $ma['remaining_days'],
            'subjects' => [],
            'students' => count(qc_teacher_assigned_students($conn, $uid, $sid)),
        ];
    }
    $mySemStats[$sid]['subjects'][] = $ma['subject_name'];
}
$myQuizzesAll = db_all($conn, 'SELECT id, title, status, is_scheduled, schedule_start, schedule_end FROM quizzes WHERE created_by = ? ORDER BY id DESC LIMIT 20', 'i', [$uid]);
$upcomingQuizzes = [];
$completedOrActiveQuizzes = [];
foreach ($myQuizzesAll as $mq) {
    $st = get_quiz_schedule_status($mq);
    if ($st === 'upcoming') $upcomingQuizzes[] = $mq;
    elseif (in_array($st, ['ended', 'regular_active', 'live'], true)) $completedOrActiveQuizzes[] = $mq;
}
?>
<div class="row g-4 mt-1">
  <div class="col-lg-6">
    <div class="qc-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-book-half text-info me-2"></i>Approved Semesters &amp; Subjects</h6>
        <div class="d-flex align-items-center gap-2">
          <?php if ($myPendingReqCount > 0): ?>
            <span class="badge bg-warning text-dark"><?= $myPendingReqCount ?> Pending</span>
          <?php endif; ?>
          <a href="<?= e(base_url('teacher/assignments.php')) ?>" class="btn btn-sm qc-btn-ghost">Manage</a>
        </div>
      </div>
      <?php if (!$mySemStats): ?>
        <div class="alert alert-info small mb-0">No approved semesters yet. <a href="<?= e(base_url('teacher/assignments.php')) ?>">Request semester &amp; subject assignments</a>.</div>
      <?php else: ?>
        <div class="list-group list-group-flush">
          <?php foreach ($mySemStats as $semInfo): ?>
            <div class="list-group-item bg-transparent px-0">
              <div class="d-flex justify-content-between align-items-center">
                <strong><?= e($semInfo['name']) ?></strong>
                <div class="d-flex align-items-center gap-2">
                  <span class="badge bg-primary-subtle text-primary"><?= (int)$semInfo['students'] ?> students</span>
                  <?= qc_semester_status_badge($semInfo['status']) ?>
                </div>
              </div>
              <div class="small text-muted mt-1">Subjects: <?= e(implode(', ', $semInfo['subjects'])) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="qc-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-people text-success me-2"></i>Assigned Students (<?= count($myAssignedStudents) ?>)</h6>
        <a href="<?= e(base_url('teacher/assignments.php')) ?>" class="small text-amber text-decoration-none">Full List &rarr;</a>
      </div>
      <?php if (!$myAssignedStudents): ?>
        <p class="text-muted small mb-0">Students in your approved semesters will appear here without duplicates.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="qc-table">
            <thead><tr><th>Student</th><th>Semester</th><th>Department</th></tr></thead>
            <tbody>
              <?php foreach (array_slice($myAssignedStudents, 0, 6) as $as): ?>
                <tr>
                  <td><div class="fw-semibold small"><?= e($as['name']) ?></div><small class="text-muted"><?= e($as['email']) ?></small></td>
                  <td><span class="badge bg-info-subtle text-info"><?= e($as['semester_name'] ?: $as['class']) ?></span> <?= qc_progression_badge($as['progression_status'] ?? 'active') ?></td>
                  <td class="small text-muted"><?= e($as['department_name'] ?: '—') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
  </div>

</div>

<?php portal_footer(); ?>