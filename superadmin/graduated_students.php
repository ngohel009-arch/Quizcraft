<?php
/**
 * QuizCraft - Super Admin: Graduated / Pass-Out Student History (Alumni Directory)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/graduation_report.php';
require_admin();

$adminId = (int)(current_user()['id'] ?? 0);

// Download full academic report PDF for any graduated student
if (isset($_GET['download_report'])) {
    $dlStudentId = (int)$_GET['download_report'];
    $built = qc_build_student_academic_pdf($conn, $dlStudentId);
    if (!empty($built['ok'])) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $built['filename'] . '"');
        header('Content-Length: ' . strlen($built['pdf_bytes']));
        echo $built['pdf_bytes'];
        exit;
    }
    set_flash('danger', $built['error'] ?? 'Could not generate academic report PDF.');
    redirect(base_url('superadmin/graduated_students.php'));
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $postAction = $_POST['action'] ?? '';
    if ($postAction === 'send_graduation_report') {
        $targetStudentId = (int)($_POST['student_id'] ?? 0);
        $res = qc_send_graduation_report_email($conn, $targetStudentId);
        if (!empty($res['ok'])) {
            set_flash('success', 'Full Academic Report PDF (' . ($res['filename'] ?? 'report.pdf') . ') sent to the student\'s email!');
        } else {
            set_flash('warning', 'PDF report was generated, but email could not be sent: ' . ($res['message'] ?? 'Check Email Settings.'));
        }
        redirect(base_url('superadmin/graduated_students.php'));
    }
    if ($postAction === 'restore_student') {
        $historyId = (int)($_POST['history_id'] ?? 0);
        $reason = trim((string)($_POST['reverse_reason'] ?? 'Restored from Pass-Out / Alumni list by Admin'));
        try {
            if ($historyId <= 0) {
                throw new InvalidArgumentException('No graduation history record found to reverse.');
            }
            qc_reverse_progression($conn, $historyId, $adminId, $reason);
            set_flash('success', 'Student restored to their previous semester and active status.');
        } catch (Throwable $e) {
            set_flash('danger', $e->getMessage());
        }
        redirect(base_url('superadmin/graduated_students.php'));
    }
}

// Filters
$search = trim((string)($_GET['q'] ?? ''));
$filterDept = (int)($_GET['department_id'] ?? 0);
$filterSession = (int)($_GET['session_id'] ?? 0);

$where = ['u.role_id = 3', 'u.progression_status = "graduation_completed"'];
$params = [];
$types = '';

if ($filterDept > 0) {
    $where[] = 'u.department_id = ?';
    $params[] = $filterDept;
    $types .= 'i';
}
if ($filterSession > 0) {
    $where[] = 'u.session_id = ?';
    $params[] = $filterSession;
    $types .= 'i';
}
if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(u.name LIKE ? OR u.email LIKE ? OR COALESCE(p.enrollment_number, "") LIKE ? OR COALESCE(u.class, "") LIKE ?)';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'ssss';
}

$whereSql = implode(' AND ', $where);

$graduated = db_all(
    $conn,
    "SELECT u.id, u.name, u.email, u.class, u.created_at, u.semester_id, u.session_id,
            u.college_id, c.name AS college_name,
            u.department_id, d.name AS department_name,
            s.name AS semester_name, a.name AS session_name,
            COALESCE(p.avatar, 'default.png') AS avatar, p.enrollment_number, p.mobile_number,
            (SELECT ROUND(AVG(r.percentage), 1) FROM results r WHERE r.user_id = u.id) AS avg_pct,
            (SELECT COUNT(*) FROM results r WHERE r.user_id = u.id) AS quiz_attempts,
            (SELECT COUNT(*) FROM certificates ct WHERE ct.user_id = u.id) AS cert_count,
            gh.id AS grad_history_id,
            gh.created_at AS graduated_at,
            gh.reason AS graduation_reason,
            gh.from_sem_name AS completed_sem_name,
            gh.changed_by_name AS graduated_by_name
     FROM users u
     LEFT JOIN user_profiles p ON p.user_id = u.id
     LEFT JOIN colleges c ON c.id = u.college_id
     LEFT JOIN departments d ON d.id = u.department_id
     LEFT JOIN semesters s ON s.id = u.semester_id
     LEFT JOIN academic_sessions a ON a.id = u.session_id
     LEFT JOIN (
         SELECT h1.student_id, h1.id, h1.created_at, h1.reason, fs.name AS from_sem_name, cb.name AS changed_by_name
         FROM semester_progression_history h1
         LEFT JOIN semesters fs ON fs.id = h1.from_semester_id
         LEFT JOIN users cb ON cb.id = h1.changed_by
         INNER JOIN (
             SELECT student_id, MAX(id) AS max_id
             FROM semester_progression_history
             WHERE promotion_type = 'graduation' AND is_reversed = 0
             GROUP BY student_id
         ) latest ON latest.max_id = h1.id
     ) gh ON gh.student_id = u.id
     WHERE $whereSql
     ORDER BY COALESCE(gh.created_at, u.created_at) DESC, u.name ASC",
    $types,
    $params
);

// CSV Export
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="quizcraft_graduated_alumni_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Name', 'Email', 'Enrollment No.', 'College', 'Department', 'Session', 'Completed Semester', 'Graduated Date', 'Quizzes Taken', 'Avg Score (%)', 'Certificates', 'Reason']);
    foreach ($graduated as $row) {
        fputcsv($out, [
            $row['name'],
            $row['email'],
            $row['enrollment_number'] ?: '',
            $row['college_name'] ?: '',
            $row['department_name'] ?: '',
            $row['session_name'] ?: '',
            $row['completed_sem_name'] ?: ($row['semester_name'] ?: ($row['class'] ?: '')),
            $row['graduated_at'] ? date('Y-m-d', strtotime($row['graduated_at'])) : '',
            (int)$row['quiz_attempts'],
            $row['avg_pct'] !== null ? $row['avg_pct'] : '',
            (int)$row['cert_count'],
            $row['graduation_reason'] ?: 'Graduation completed',
        ]);
    }
    fclose($out);
    exit;
}

$departments = db_all($conn, 'SELECT id, name FROM departments ORDER BY name');
$sessions = db_all($conn, 'SELECT id, name FROM academic_sessions ORDER BY start_date DESC, id DESC');

// KPIs across matching graduated students
$totalAlumni = count($graduated);
$totalQuizAttempts = 0;
$totalCerts = 0;
$avgScores = [];
foreach ($graduated as $g) {
    $totalQuizAttempts += (int)$g['quiz_attempts'];
    $totalCerts += (int)$g['cert_count'];
    if ($g['avg_pct'] !== null) {
        $avgScores[] = (float)$g['avg_pct'];
    }
}
$overallAvgScore = $avgScores ? round(array_sum($avgScores) / count($avgScores), 1) : 0;

// Full graduation audit log
$gradHistoryLog = db_all(
    $conn,
    'SELECT h.*, stu.name AS student_name, stu.email AS student_email,
            fs.name AS from_sem_name, cb.name AS changed_by_name
     FROM semester_progression_history h
     JOIN users stu ON stu.id = h.student_id
     LEFT JOIN semesters fs ON fs.id = h.from_semester_id
     LEFT JOIN users cb ON cb.id = h.changed_by
     WHERE h.promotion_type = "graduation"
     ORDER BY h.created_at DESC, h.id DESC
     LIMIT 100'
);

$hasFilters = ($search !== '' || $filterDept > 0 || $filterSession > 0);
$exportQuery = http_build_query(array_filter([
    'q' => $search !== '' ? $search : null,
    'department_id' => $filterDept > 0 ? $filterDept : null,
    'session_id' => $filterSession > 0 ? $filterSession : null,
    'export' => 'csv',
]));

$page_title = 'Pass-Out & Alumni Students';
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-lg-4 py-4">
  <div class="qc-admin-wrap">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <main class="qc-admin-main">
      <!-- Hero Header -->
      <section class="qc-qstudio-hero mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
          <div>
            <div class="qc-qstudio-breadcrumb">
              <a href="<?= e(base_url('superadmin/semester_progression.php')) ?>"><i class="bi bi-graph-up-arrow me-1"></i>Promotion &amp; Detention</a>
              <i class="bi bi-chevron-right opacity-50"></i>
              <span>Pass-Out &amp; Alumni</span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
              <h1 class="qc-qstudio-title mb-0"><i class="bi bi-mortarboard-fill text-amber me-2"></i>Pass-Out &amp; Alumni Students</h1>
              <span class="qc-qstudio-chip is-success"><i class="bi bi-patch-check-fill"></i> Graduation History</span>
            </div>
            <p class="text-muted small mb-0">Every student who graduates (automatically or manually) is permanently archived here with their complete academic record and certificates.</p>
          </div>

          <div class="qc-qstudio-actions">
            <a href="<?= e(base_url('superadmin/graduated_students.php?' . $exportQuery)) ?>" class="btn qc-btn">
              <i class="bi bi-download me-1"></i> Export CSV
            </a>
            <a href="<?= e(base_url('superadmin/semester_progression.php')) ?>" class="btn qc-btn-ghost">
              <i class="bi bi-arrow-left me-1"></i> Promotion Controls
            </a>
          </div>
        </div>

        <!-- KPI Strip -->
        <div class="qc-qstudio-kpi-grid">
          <div class="qc-qstudio-kpi">
            <div class="qc-qstudio-kpi-icon is-teal"><i class="bi bi-mortarboard-fill"></i></div>
            <div>
              <div class="qc-qstudio-kpi-val"><?= $totalAlumni ?></div>
              <div class="qc-qstudio-kpi-label">Graduated Alumni</div>
            </div>
          </div>
          <div class="qc-qstudio-kpi">
            <div class="qc-qstudio-kpi-icon is-emerald"><i class="bi bi-graph-up"></i></div>
            <div>
              <div class="qc-qstudio-kpi-val"><?= $overallAvgScore ?>%</div>
              <div class="qc-qstudio-kpi-label">Avg Final Score</div>
            </div>
          </div>
          <div class="qc-qstudio-kpi">
            <div class="qc-qstudio-kpi-icon is-indigo"><i class="bi bi-card-checklist"></i></div>
            <div>
              <div class="qc-qstudio-kpi-val"><?= number_format($totalQuizAttempts) ?></div>
              <div class="qc-qstudio-kpi-label">Quiz Attempts</div>
            </div>
          </div>
          <div class="qc-qstudio-kpi">
            <div class="qc-qstudio-kpi-icon is-amber"><i class="bi bi-award-fill"></i></div>
            <div>
              <div class="qc-qstudio-kpi-val"><?= number_format($totalCerts) ?></div>
              <div class="qc-qstudio-kpi-label">Certificates</div>
            </div>
          </div>
        </div>
      </section>

      <?php if ($flash = get_flash()): ?>
        <div class="alert alert-<?= e($flash['type']) ?> border-0 shadow-sm mb-4 rounded-3">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>

      <!-- Filter & View Switcher Bar -->
      <div class="qc-qstudio-card mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <h5 class="mb-0 fw-bold"><i class="bi bi-people-fill text-amber me-2"></i>Pass-Out Student Directory</h5>
            <span class="qc-qstudio-chip is-success"><?= $totalAlumni ?> Record<?= $totalAlumni === 1 ? '' : 's' ?></span>
          </div>
          <div class="d-flex align-items-center gap-2">
            <span class="small text-muted d-none d-sm-inline">View:</span>
            <div class="btn-group btn-group-sm p-1 rounded-3 bg-surface-2 border" role="group" aria-label="Switch alumni view">
              <button type="button" class="btn btn-sm qc-btn active py-1 px-2" id="alumniViewGridBtn" onclick="switchAlumniView('grid')" title="Card Grid View">
                <i class="bi bi-grid-fill me-1"></i> Cards
              </button>
              <button type="button" class="btn btn-sm qc-btn-ghost border-0 py-1 px-2" id="alumniViewTableBtn" onclick="switchAlumniView('table')" title="Compact Table View">
                <i class="bi bi-table me-1"></i> Table
              </button>
            </div>
          </div>
        </div>

        <form method="get" class="row g-2 align-items-end">
          <div class="col-md-5">
            <label class="form-label small fw-semibold" for="alumniSearch">Search Alumni</label>
            <div class="position-relative">
              <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted small"></i>
              <input id="alumniSearch" name="q" class="form-control ps-5" value="<?= e($search) ?>" placeholder="Name, email, enrollment #, or semester...">
            </div>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold" for="alumniDept">Department</label>
            <select id="alumniDept" name="department_id" class="form-select">
              <option value="0">All Departments</option>
              <?php foreach ($departments as $d): ?>
                <option value="<?= (int)$d['id'] ?>" <?= $filterDept === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-semibold" for="alumniSession">Batch</label>
            <select id="alumniSession" name="session_id" class="form-select">
              <option value="0">All Sessions</option>
              <?php foreach ($sessions as $sess): ?>
                <option value="<?= (int)$sess['id'] ?>" <?= $filterSession === (int)$sess['id'] ? 'selected' : '' ?>><?= e($sess['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn qc-btn flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
            <?php if ($hasFilters): ?>
              <a href="<?= e(base_url('superadmin/graduated_students.php')) ?>" class="btn qc-btn-ghost" title="Reset"><i class="bi bi-x-lg"></i></a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <!-- VIEW 1: SHOWCASE ALUMNI CARD GRID (Zero Clipping & Super Clean) -->
      <div id="alumniGridView" class="row g-3 mb-4">
        <?php if (!$graduated): ?>
          <div class="col-12">
            <div class="qc-qstudio-card text-center py-5 text-muted">
              <i class="bi bi-mortarboard display-5 d-block mb-2 opacity-50"></i>
              <div class="fw-semibold mb-1">No graduated students match this filter</div>
              <small>When students graduate from Semester 6 (automatically or manually), they appear here.</small>
            </div>
          </div>
        <?php else: ?>
          <?php foreach ($graduated as $g):
            $quizCnt = (int)$g['quiz_attempts'];
            $certCnt = (int)$g['cert_count'];
            $scoreVal = $g['avg_pct'] !== null ? (float)$g['avg_pct'] : null;
            $scoreTone = $scoreVal === null ? 'secondary' : ($scoreVal >= 75 ? 'success' : ($scoreVal >= 40 ? 'warning' : 'danger'));
            $scoreChip = $scoreVal === null ? '' : ($scoreVal >= 75 ? 'is-success' : ($scoreVal >= 40 ? 'is-warning' : 'is-danger'));
            $semLabel = $g['completed_sem_name'] ?: ($g['semester_name'] ?: ($g['class'] ?: 'Semester 6'));
            $gradDateText = !empty($g['graduated_at']) ? date('d M Y', strtotime($g['graduated_at'])) : 'Archived';
          ?>
            <div class="col-md-6 col-xl-4">
              <article class="qc-alumni-card h-100 d-flex flex-column">
                <div class="qc-alumni-card-accent"></div>
                <div class="p-3 p-md-4 d-flex flex-column flex-grow-1">
                  <!-- Top Identity Row -->
                  <div class="d-flex align-items-start gap-3 mb-3">
                    <div class="qc-alumni-avatar-wrap flex-shrink-0">
                      <img src="<?= e(avatar_url($g['avatar'], $g['name'])) ?>" class="rounded-circle" width="52" height="52" alt="<?= e($g['name']) ?>">
                      <span class="qc-alumni-cap-pip" title="Graduated Alumni"><i class="bi bi-mortarboard-fill"></i></span>
                    </div>
                    <div class="min-w-0 flex-grow-1">
                      <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <h6 class="fw-bold mb-0 text-truncate" title="<?= e($g['name']) ?>"><?= e($g['name']) ?></h6>
                        <span class="qc-qstudio-chip is-success flex-shrink-0" style="font-size:0.68rem;">Pass-Out</span>
                      </div>
                      <div class="small text-muted text-truncate mb-1" title="<?= e($g['email']) ?>"><?= e($g['email']) ?></div>
                      <?php if (!empty($g['enrollment_number'])): ?>
                        <span class="qc-alumni-enroll"><i class="bi bi-hash"></i><?= e($g['enrollment_number']) ?></span>
                      <?php endif; ?>
                    </div>
                  </div>

                  <!-- Academic Meta Chips -->
                  <div class="d-flex flex-wrap gap-1 mb-3">
                    <span class="qc-qstudio-chip is-indigo"><i class="bi bi-layers"></i> <?= e($semLabel) ?></span>
                    <span class="qc-qstudio-chip"><i class="bi bi-building"></i> <?= e($g['department_name'] ?: 'General') ?><?= !empty($g['college_name']) ? ' &middot; ' . e($g['college_name']) : '' ?></span>
                    <?php if (!empty($g['session_name'])): ?>
                      <span class="qc-qstudio-chip"><i class="bi bi-calendar-range"></i> <?= e($g['session_name']) ?></span>
                    <?php endif; ?>
                  </div>

                  <!-- Mini Academic Metrics Box -->
                  <div class="qc-alumni-metrics mb-3">
                    <div class="qc-alumni-metric">
                      <div class="qc-alumni-metric-val <?= $scoreVal !== null ? 'text-' . $scoreTone : 'text-muted' ?>">
                        <?= $scoreVal !== null ? e(rtrim(rtrim(number_format($scoreVal, 1), '0'), '.')) . '%' : '—' ?>
                      </div>
                      <div class="qc-alumni-metric-lbl">Avg Score</div>
                    </div>
                    <div class="qc-alumni-metric-div"></div>
                    <div class="qc-alumni-metric">
                      <div class="qc-alumni-metric-val"><?= $quizCnt ?></div>
                      <div class="qc-alumni-metric-lbl"><?= $quizCnt === 1 ? 'Quiz' : 'Quizzes' ?></div>
                    </div>
                    <div class="qc-alumni-metric-div"></div>
                    <div class="qc-alumni-metric">
                      <div class="qc-alumni-metric-val text-amber"><?= $certCnt ?></div>
                      <div class="qc-alumni-metric-lbl"><?= $certCnt === 1 ? 'Cert' : 'Certs' ?></div>
                    </div>
                  </div>

                  <!-- Progress Bar + Graduation Info -->
                  <div class="small text-muted mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <span><i class="bi bi-patch-check text-success me-1"></i>Graduated: <strong class="text-body"><?= e($gradDateText) ?></strong></span>
                      <?php if ($scoreVal !== null): ?>
                        <span class="qc-qstudio-chip <?= $scoreChip ?>" style="padding:0.1rem 0.45rem;font-size:0.68rem;">
                          <?= $scoreVal >= 75 ? 'Distinction' : ($scoreVal >= 40 ? 'Passed' : 'Completed') ?>
                        </span>
                      <?php endif; ?>
                    </div>
                    <?php if (!empty($g['graduation_reason'])): ?>
                      <div class="text-truncate opacity-75" style="font-size:0.75rem;" title="<?= e($g['graduation_reason']) ?>">
                        <?= e($g['graduation_reason']) ?>
                      </div>
                    <?php endif; ?>
                  </div>

                  <!-- Action Footer -->
                  <div class="mt-auto pt-3 border-top d-flex align-items-center gap-2">
                    <a href="<?= e(base_url('superadmin/graduated_students.php?download_report=' . (int)$g['id'])) ?>" class="btn btn-sm btn-outline-danger flex-grow-1" title="Download Full Academic PDF Report">
                      <i class="bi bi-file-earmark-pdf me-1"></i> PDF
                    </a>
                    <form method="post" class="flex-grow-1 m-0" onsubmit="return confirm('Email full academic graduation report PDF to <?= e(addslashes($g['email'])) ?>?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="send_graduation_report">
                      <input type="hidden" name="student_id" value="<?= (int)$g['id'] ?>">
                      <button type="submit" class="btn btn-sm qc-btn w-100" title="Email Academic Report PDF">
                        <i class="bi bi-envelope-paper me-1"></i> Email
                      </button>
                    </form>
                    <div class="dropdown">
                      <button class="btn btn-sm qc-btn-ghost px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="More actions">
                        <i class="bi bi-three-dots-vertical"></i>
                      </button>
                      <ul class="dropdown-menu dropdown-menu-end shadow-lg border">
                        <li>
                          <a class="dropdown-item" href="<?= e(base_url('profile.php?id=' . (int)$g['id'])) ?>">
                            <i class="bi bi-person-badge text-primary me-2"></i> View Profile
                          </a>
                        </li>
                        <li>
                          <a class="dropdown-item" href="<?= e(base_url('superadmin/student_performance.php?student=' . (int)$g['id'])) ?>">
                            <i class="bi bi-bar-chart text-info me-2"></i> Performance Report
                          </a>
                        </li>
                        <?php if (!empty($g['grad_history_id'])): ?>
                          <li><hr class="dropdown-divider"></li>
                          <li>
                            <form method="post" class="m-0" onsubmit="return confirm('Restore <?= e(addslashes($g['name'])) ?> back to active student status?');">
                              <?= csrf_field() ?>
                              <input type="hidden" name="action" value="restore_student">
                              <input type="hidden" name="history_id" value="<?= (int)$g['grad_history_id'] ?>">
                              <button type="submit" class="dropdown-item text-warning">
                                <i class="bi bi-arrow-counterclockwise me-2"></i> Restore to Active
                              </button>
                            </form>
                          </li>
                        <?php endif; ?>
                      </ul>
                    </div>
                  </div>
                </div>
              </article>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- VIEW 2: COMPACT NON-CLIPPING TABLE -->
      <div id="alumniTableView" class="qc-qstudio-card p-0 mb-4 overflow-hidden d-none">
        <div class="table-responsive">
          <table class="qc-table align-middle mb-0">
            <thead>
              <tr>
                <th class="ps-4">Alumni Student</th>
                <th>Academic Info</th>
                <th>Graduated &amp; Score</th>
                <th class="text-end pe-4">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$graduated): ?>
                <tr>
                  <td colspan="4" class="text-center py-5 text-muted">
                    <i class="bi bi-mortarboard display-5 d-block mb-2 opacity-50"></i>
                    <div class="fw-semibold mb-1">No graduated students match this filter</div>
                    <small>When students graduate from Semester 6, they appear here.</small>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($graduated as $g):
                  $quizCnt = (int)$g['quiz_attempts'];
                  $certCnt = (int)$g['cert_count'];
                  $scoreVal = $g['avg_pct'] !== null ? (float)$g['avg_pct'] : null;
                  $scoreChip = $scoreVal === null ? '' : ($scoreVal >= 75 ? 'is-success' : ($scoreVal >= 40 ? 'is-warning' : 'is-danger'));
                  $semLabel = $g['completed_sem_name'] ?: ($g['semester_name'] ?: ($g['class'] ?: 'Semester 6'));
                  $gradDateText = !empty($g['graduated_at']) ? date('d M Y', strtotime($g['graduated_at'])) : 'Archived';
                ?>
                  <tr>
                    <td class="ps-4">
                      <div class="d-flex align-items-center gap-3">
                        <div class="qc-alumni-avatar-wrap flex-shrink-0">
                          <img src="<?= e(avatar_url($g['avatar'], $g['name'])) ?>" class="rounded-circle" width="42" height="42" alt="">
                          <span class="qc-alumni-cap-pip is-sm"><i class="bi bi-mortarboard-fill"></i></span>
                        </div>
                        <div class="min-w-0">
                          <div class="fw-bold d-flex align-items-center gap-2 flex-wrap">
                            <span><?= e($g['name']) ?></span>
                            <span class="qc-qstudio-chip is-success" style="font-size:0.66rem;padding:0.12rem 0.45rem;">Pass-Out</span>
                          </div>
                          <div class="small text-muted text-truncate" style="max-width:250px;"><?= e($g['email']) ?></div>
                          <?php if (!empty($g['enrollment_number'])): ?>
                            <span class="qc-alumni-enroll mt-1"><i class="bi bi-hash"></i><?= e($g['enrollment_number']) ?></span>
                          <?php endif; ?>
                        </div>
                      </div>
                    </td>
                    <td>
                      <div class="d-flex flex-wrap gap-1 mb-1">
                        <span class="qc-qstudio-chip is-indigo"><?= e($semLabel) ?></span>
                      </div>
                      <div class="small fw-semibold"><?= e($g['department_name'] ?: 'General') ?><?= !empty($g['college_name']) ? ' <span class="text-muted fw-normal">&middot; ' . e($g['college_name']) . '</span>' : '' ?></div>
                      <?php if (!empty($g['session_name'])): ?>
                        <div class="small text-muted"><?= e($g['session_name']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="fw-semibold small"><?= e($gradDateText) ?></span>
                        <?php if ($scoreVal !== null): ?>
                          <span class="qc-qstudio-chip <?= $scoreChip ?>" style="font-size:0.68rem;padding:0.12rem 0.48rem;">
                            <?= e(rtrim(rtrim(number_format($scoreVal, 1), '0'), '.')) ?>%
                          </span>
                        <?php endif; ?>
                      </div>
                      <div class="small text-muted">
                        <?= $quizCnt ?> <?= $quizCnt === 1 ? 'quiz' : 'quizzes' ?> &middot; <?= $certCnt ?> <?= $certCnt === 1 ? 'cert' : 'certs' ?>
                      </div>
                    </td>
                    <td class="text-end pe-4 text-nowrap">
                      <div class="d-inline-flex gap-1 align-items-center">
                        <a href="<?= e(base_url('superadmin/graduated_students.php?download_report=' . (int)$g['id'])) ?>" class="btn btn-sm btn-outline-danger py-1 px-2" title="Download Full Academic PDF Report">
                          <i class="bi bi-file-earmark-pdf"></i>
                        </a>
                        <form method="post" class="d-inline m-0" onsubmit="return confirm('Email full academic graduation report PDF to <?= e(addslashes($g['email'])) ?>?');">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="send_graduation_report">
                          <input type="hidden" name="student_id" value="<?= (int)$g['id'] ?>">
                          <button type="submit" class="btn btn-sm qc-btn py-1 px-2" title="Email Academic Report PDF">
                            <i class="bi bi-envelope-paper"></i>
                          </button>
                        </form>
                        <div class="dropdown d-inline">
                          <button class="btn btn-sm qc-btn-ghost py-1 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="More actions">
                            <i class="bi bi-three-dots-vertical"></i>
                          </button>
                          <ul class="dropdown-menu dropdown-menu-end shadow-lg border">
                            <li>
                              <a class="dropdown-item" href="<?= e(base_url('profile.php?id=' . (int)$g['id'])) ?>">
                                <i class="bi bi-person-badge text-primary me-2"></i> View Profile
                              </a>
                            </li>
                            <li>
                              <a class="dropdown-item" href="<?= e(base_url('superadmin/student_performance.php?student=' . (int)$g['id'])) ?>">
                                <i class="bi bi-bar-chart text-info me-2"></i> Performance Report
                              </a>
                            </li>
                            <?php if (!empty($g['grad_history_id'])): ?>
                              <li><hr class="dropdown-divider"></li>
                              <li>
                                <form method="post" class="m-0" onsubmit="return confirm('Restore <?= e(addslashes($g['name'])) ?> back to active student status?');">
                                  <?= csrf_field() ?>
                                  <input type="hidden" name="action" value="restore_student">
                                  <input type="hidden" name="history_id" value="<?= (int)$g['grad_history_id'] ?>">
                                  <button type="submit" class="dropdown-item text-warning">
                                    <i class="bi bi-arrow-counterclockwise me-2"></i> Restore to Active
                                  </button>
                                </form>
                              </li>
                            <?php endif; ?>
                          </ul>
                        </div>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Graduation History Audit Log (Compact, Zero Clipping) -->
      <div class="qc-qstudio-card p-0 overflow-hidden">
        <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center">
          <div>
            <h5 class="mb-0 fw-bold"><i class="bi bi-clock-history text-info me-2"></i>Graduation Event Audit Log</h5>
            <small class="text-muted">Official record of automatic and manual graduation events</small>
          </div>
          <span class="qc-qstudio-chip"><?= count($gradHistoryLog) ?></span>
        </div>
        <div class="table-responsive">
          <table class="qc-table align-middle mb-0">
            <thead>
              <tr>
                <th class="ps-4">Student</th>
                <th>Semester &amp; Date</th>
                <th>Reason &amp; Recorded By</th>
                <th class="text-end pe-4">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$gradHistoryLog): ?>
                <tr><td colspan="4" class="text-center py-4 text-muted">No graduation events recorded yet.</td></tr>
              <?php else: ?>
                <?php foreach ($gradHistoryLog as $hl): ?>
                  <tr>
                    <td class="ps-4">
                      <div class="fw-semibold small"><?= e($hl['student_name']) ?></div>
                      <div class="small text-muted"><?= e($hl['student_email']) ?></div>
                    </td>
                    <td class="small">
                      <span class="qc-qstudio-chip is-indigo mb-1"><?= e($hl['from_sem_name'] ?: 'Final Sem') ?></span>
                      <div class="text-muted"><?= e(nice_date($hl['created_at'])) ?></div>
                    </td>
                    <td class="small">
                      <div><?= e($hl['reason'] ?: 'Graduation completed') ?></div>
                      <div class="text-muted">By: <?= e($hl['changed_by_name'] ?: 'Automatic') ?></div>
                    </td>
                    <td class="text-end pe-4 text-nowrap">
                      <?php if ((int)$hl['is_reversed'] === 1): ?>
                        <span class="qc-qstudio-chip is-warning">Reversed</span>
                      <?php else: ?>
                        <span class="qc-qstudio-chip is-success">Graduated</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>

<style>
.qc-alumni-card {
  position: relative;
  overflow: hidden;
  background: var(--qc-surface);
  border: 1px solid var(--qc-line);
  border-radius: var(--qc-radius);
  box-shadow: var(--qc-shadow-sm);
  transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
}
.qc-alumni-card:hover {
  transform: translateY(-3px);
  border-color: var(--qc-primary);
  box-shadow: var(--qc-shadow);
}
.qc-alumni-card-accent {
  height: 4px;
  background: linear-gradient(90deg, var(--qc-primary), var(--qc-indigo), #10b981);
}
.qc-alumni-avatar-wrap {
  position: relative;
  display: inline-block;
}
.qc-alumni-avatar-wrap img {
  object-fit: cover;
  border: 2px solid rgba(16, 185, 129, 0.55);
  padding: 1px;
  background: var(--qc-surface-2);
}
.qc-alumni-cap-pip {
  position: absolute;
  right: -2px;
  bottom: -2px;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  background: #10b981;
  color: #ffffff;
  font-size: 0.65rem;
  border: 2px solid var(--qc-surface);
}
.qc-alumni-cap-pip.is-sm {
  width: 18px;
  height: 18px;
  font-size: 0.56rem;
}
.qc-alumni-enroll {
  display: inline-flex;
  align-items: center;
  gap: 0.15rem;
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  font-size: 0.72rem;
  font-weight: 600;
  padding: 0.14rem 0.5rem;
  border-radius: 6px;
  background: var(--qc-surface-2);
  border: 1px solid var(--qc-line);
  color: var(--qc-muted);
}
.qc-alumni-metrics {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: var(--qc-surface-2);
  border: 1px solid var(--qc-line);
  border-radius: 12px;
  padding: 0.65rem 0.75rem;
}
.qc-alumni-metric {
  flex: 1 1 0;
  text-align: center;
}
.qc-alumni-metric-val {
  font-size: 1.05rem;
  font-weight: 800;
  line-height: 1.15;
  color: var(--qc-text-heading);
}
.qc-alumni-metric-lbl {
  font-size: 0.68rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--qc-muted);
}
.qc-alumni-metric-div {
  width: 1px;
  height: 28px;
  background: var(--qc-line);
}
</style>

<script>
function switchAlumniView(mode, save = true) {
  const gridEl = document.getElementById('alumniGridView');
  const tableEl = document.getElementById('alumniTableView');
  const gridBtn = document.getElementById('alumniViewGridBtn');
  const tableBtn = document.getElementById('alumniViewTableBtn');

  if (mode === 'table') {
    if (gridEl) gridEl.classList.add('d-none');
    if (tableEl) tableEl.classList.remove('d-none');
    if (gridBtn) { gridBtn.classList.remove('active', 'qc-btn'); gridBtn.classList.add('qc-btn-ghost', 'border-0'); }
    if (tableBtn) { tableBtn.classList.add('active', 'qc-btn'); tableBtn.classList.remove('qc-btn-ghost', 'border-0'); }
  } else {
    if (gridEl) gridEl.classList.remove('d-none');
    if (tableEl) tableEl.classList.add('d-none');
    if (gridBtn) { gridBtn.classList.add('active', 'qc-btn'); gridBtn.classList.remove('qc-btn-ghost', 'border-0'); }
    if (tableBtn) { tableBtn.classList.remove('active', 'qc-btn'); tableBtn.classList.add('qc-btn-ghost', 'border-0'); }
  }
  if (save) {
    try { localStorage.setItem('qc_alumni_view_mode', mode); } catch (e) {}
  }
}

document.addEventListener('DOMContentLoaded', () => {
  try {
    const saved = localStorage.getItem('qc_alumni_view_mode');
    if (saved === 'table' || saved === 'grid') {
      switchAlumniView(saved, false);
    }
  } catch (e) {}
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
