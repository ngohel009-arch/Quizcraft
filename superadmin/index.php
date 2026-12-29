<?php
/**
 * QuizCraft - Admin / Principal dashboard
 */
require_once __DIR__ . '/../includes/auth.php';
require_permission('view_dashboard');

$me = current_user();
$isPrincipal = false;
$collegeId = get_accessible_college_id();

$userScope = get_college_scope_sql('u');
$quizScope = get_college_scope_sql('q');
$deptScope = get_college_scope_sql('d');

$studentSql = "SELECT COUNT(*) FROM users u WHERE u.role_id = 3" . $userScope['sql'];
$facultySql = "SELECT COUNT(*) FROM users u WHERE u.role_id = 2" . $userScope['sql'];
$deptSql    = "SELECT COUNT(*) FROM departments d WHERE 1=1" . $deptScope['sql'];
$quizSql    = "SELECT COUNT(*) FROM quizzes q WHERE 1=1" . $quizScope['sql'];
$qCountSql  = "SELECT COUNT(*) FROM questions qs JOIN quizzes q ON q.id = qs.quiz_id WHERE 1=1" . $quizScope['sql'];
$attemptSql = "SELECT COUNT(*) FROM results r JOIN users u ON u.id = r.user_id WHERE 1=1" . $userScope['sql'];
$avgSql     = "SELECT COALESCE(AVG(r.percentage),0) FROM results r JOIN users u ON u.id = r.user_id WHERE 1=1" . $userScope['sql'];

$siteStats = function_exists('track_visit') ? track_visit($conn, $me) : [0, 0, 0, 0, 0];
[$siteTotalSurfs, $siteUniqueSurfs, $siteStudentSurfs, $siteTeacherSurfs] = $siteStats;

$stats = [
    ['bi-people', 'Students', (int) db_scalar($conn, $studentSql, $userScope['types'], $userScope['params']), ''],
    ['bi-person-badge', 'Teachers', (int) db_scalar($conn, $facultySql, $userScope['types'], $userScope['params']), 'qc-icon-amber'],
    ['bi-building', 'Departments', (int) db_scalar($conn, $deptSql, $deptScope['types'], $deptScope['params']), ''],
    ['bi-ui-checks-grid', 'Quizzes', (int) db_scalar($conn, $quizSql, $quizScope['types'], $quizScope['params']), 'qc-icon-amber'],
    ['bi-question-square', 'Questions', (int) db_scalar($conn, $qCountSql, $quizScope['types'], $quizScope['params']), ''],
    ['bi-bar-chart', 'Attempts', (int) db_scalar($conn, $attemptSql, $userScope['types'], $userScope['params']), 'qc-icon-amber'],
    ['bi-percent', 'Average score', round((float) db_scalar($conn, $avgSql, $userScope['types'], $userScope['params']), 1) . '%', ''],
    ['bi-eye', 'Site Surfs (Stu: ' . number_format($siteStudentSurfs) . ' · Tchr: ' . number_format($siteTeacherSurfs) . ')', number_format($siteTotalSurfs), 'qc-icon-amber'],
];

$recent = db_all(
    $conn,
    'SELECT r.*, u.name AS student, COALESCE(p.avatar, "default.png") AS avatar, q.title
     FROM results r
     JOIN users u ON u.id = r.user_id
     LEFT JOIN user_profiles p ON p.user_id = u.id
     JOIN quizzes q ON q.id = r.quiz_id
     WHERE 1=1 ' . $userScope['sql'] . '
     ORDER BY r.attempted_at DESC LIMIT 8',
    $userScope['types'],
    $userScope['params']
);

$perQuiz = db_all(
    $conn,
    'SELECT q.title, COUNT(r.id) AS attempts, COALESCE(AVG(r.percentage),0) AS avg_pct,
            SUM(r.status = "PASS") AS passes
     FROM quizzes q
     LEFT JOIN results r ON r.quiz_id = q.id
     WHERE 1=1 ' . $quizScope['sql'] . '
     GROUP BY q.id, q.title ORDER BY attempts DESC',
    $quizScope['types'],
    $quizScope['params']
);

$maxAttempts = max(1, (int) max(array_column($perQuiz, 'attempts') ?: [1]));

$deptPerf = db_all(
    $conn,
    'SELECT d.name AS department,
            (SELECT COUNT(*) FROM users u2 WHERE u2.department_id = d.id AND u2.role_id = 3) AS students,
            COALESCE(AVG(r.percentage), 0) AS avg_score,
            COUNT(r.id) AS attempts
     FROM departments d
     LEFT JOIN users u ON u.department_id = d.id
     LEFT JOIN results r ON r.user_id = u.id
     WHERE 1=1 ' . $deptScope['sql'] . '
     GROUP BY d.id, d.name
     ORDER BY avg_score DESC',
    $deptScope['types'],
    $deptScope['params']
);

$page_title = $isPrincipal ? 'Principal Dashboard' : 'Admin Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
    <div class="qc-admin-wrap">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        <main class="qc-admin-main">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <div class="eyebrow-text"><?= $isPrincipal ? 'Principal Portal' : 'Super Admin' ?></div>
                    <h1 class="hero-title mb-0" style="font-size:2.3rem;"><?= e($page_title) ?></h1>
                    <p class="text-muted mb-0">
                        <?php if ($isPrincipal): ?>
                            Managing <?= e($me['college_name'] ?? 'your college') ?>
                        <?php else: ?>
                            Live snapshot of the QuizCraft platform.
                        <?php endif; ?>
                    </p>
                </div>
                <?php if (has_permission('manage_quizzes')): ?>
                    <a href="<?= e(base_url('superadmin/admin_quizzes.php')) ?>" class="btn qc-btn"><i class="bi bi-plus-lg"></i> Quizzes</a>
                <?php endif; ?>
            </div>

            <div class="row g-3 mb-4">
                <?php foreach ($stats as $s): ?>
                    <div class="col-6 col-lg-3">
                        <div class="qc-card h-100">
                            <div class="qc-icon <?= e($s[3]) ?>"><i class="bi <?= e($s[0]) ?>"></i></div>
                            <div style="font-family:Sora,sans-serif;font-size:1.7rem;font-weight:800"><?= e((string)$s[2]) ?></div>
                            <div class="text-muted small"><?= e($s[1]) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php
            $acadCurrSession = qc_get_current_session($conn);
            $acadSemesters = qc_get_all_semesters($conn, $acadCurrSession ? (int)$acadCurrSession['id'] : null);
            $acadPendingReqs = (int)db_scalar($conn, 'SELECT COUNT(*) FROM teacher_subject_requests WHERE status = "pending"');
            $acadActiveCount = count(array_filter($acadSemesters, static fn($x) => $x['effective_status'] === 'active'));
            $acadUpcomingCount = count(array_filter($acadSemesters, static fn($x) => $x['effective_status'] === 'upcoming'));
            $acadCompletedCount = count(array_filter($acadSemesters, static fn($x) => $x['effective_status'] === 'completed'));
            ?>
            <div class="qc-card mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="mb-0"><i class="bi bi-calendar-range text-amber me-2"></i>Academic Calendar &amp; Semesters 1–6</h5>
                        <small class="text-muted">
                            <?= $acadCurrSession ? e($acadCurrSession['name'] . ' (' . $acadCurrSession['academic_year'] . ')') : 'No active calendar' ?>
                            · Active: <strong class="text-success"><?= $acadActiveCount ?></strong>
                            · Upcoming: <strong class="text-warning"><?= $acadUpcomingCount ?></strong>
                            · Completed: <strong class="text-info"><?= $acadCompletedCount ?></strong>
                            · Pending Subject Requests: <strong class="text-danger"><?= $acadPendingReqs ?></strong>
                        </small>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="<?= e(base_url('superadmin/academic_sessions.php')) ?>" class="btn btn-sm qc-btn-ghost">Calendar &amp; PDFs</a>
                        <a href="<?= e(base_url('superadmin/subjects.php')) ?>" class="btn btn-sm qc-btn-ghost">Subjects</a>
                        <a href="<?= e(base_url('superadmin/teacher_assignments.php')) ?>" class="btn btn-sm qc-btn-ghost">Approvals<?= $acadPendingReqs ? ' (' . $acadPendingReqs . ')' : '' ?></a>
                        <a href="<?= e(base_url('superadmin/semester_shuffle.php')) ?>" class="btn btn-sm qc-btn-ghost">Teacher Shuffle</a>
                        <a href="<?= e(base_url('superadmin/semester_progression.php')) ?>" class="btn btn-sm qc-btn">Student Promotion</a>
                    </div>
                </div>
                <div class="row g-2">
                    <?php foreach ($acadSemesters as $as):
                        $semStu = (int)db_scalar($conn, 'SELECT COUNT(*) FROM users WHERE role_id = 3 AND semester_id = ?', 'i', [(int)$as['id']]);
                    ?>
                        <div class="col-md-4 col-lg-2">
                            <div class="p-2 rounded border border-secondary border-opacity-25 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="small"><?= e($as['name']) ?></strong>
                                    <?= qc_semester_status_badge($as['effective_status']) ?>
                                </div>
                                <div class="text-muted" style="font-size:0.72rem;">
                                    <?= $as['start_date'] ? e(date('d M', strtotime($as['start_date']))) : '—' ?> - <?= $as['end_date'] ? e(date('d M Y', strtotime($as['end_date']))) : '—' ?>
                                </div>
                                <div class="small mt-1"><strong><?= $semStu ?></strong> students</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="qc-card p-0" style="overflow:hidden">
                        <div class="p-3 border-bottom"><h5 class="mb-0">Recent Attempts</h5></div>
                        <?php if (!$recent): ?>
                            <div class="text-center py-5 text-muted">No attempts yet.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="qc-table align-middle">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Quiz</th>
                                            <th class="text-center">Score</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent as $r): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <img src="<?= e(avatar_url($r['avatar'], $r['student'])) ?>" class="qc-avatar-sm" alt="">
                                                        <?= e($r['student']) ?>
                                                    </div>
                                                </td>
                                                <td class="small"><?= e($r['title']) ?></td>
                                                <td class="text-center">
                                                    <span class="badge <?= ($r['status'] ?? '') === 'PASS' ? 'bg-success' : 'bg-danger' ?>">
                                                        <?= round((float)($r['percentage'] ?? 0), 1) ?>%
                                                    </span>
                                                </td>
                                                <td class="text-muted small"><?= e(format_datetime($r['attempted_at'] ?? '')) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-4">
                    <?php if ($deptPerf): ?>
                        <div class="qc-card mb-4">
                            <h5 class="mb-3"><i class="bi bi-building me-1"></i> Department Performance</h5>
                            <div class="table-responsive">
                                <table class="qc-table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Dept.</th>
                                            <th class="text-center">Avg Score</th>
                                            <th class="text-center">Attempts</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($deptPerf as $dp): ?>
                                            <tr>
                                                <td><?= e($dp['department']) ?></td>
                                                <td class="text-center"><?= round((float)$dp['avg_score'], 1) ?>%</td>
                                                <td class="text-center"><?= (int)$dp['attempts'] ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="qc-card">
                        <h5 class="mb-3">Quiz Activity</h5>
                        <?php if (!$perQuiz): ?>
                            <p class="text-muted small mb-0">No quizzes attempted yet.</p>
                        <?php else: ?>
                            <?php foreach (array_slice($perQuiz, 0, 5) as $pq): ?>
                                <?php $pct = min(100, ((int)$pq['attempts'] / $maxAttempts) * 100); ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between small mb-1">
                                        <span class="text-truncate" style="max-width: 60%;"><?= e($pq['title']) ?></span>
                                        <span class="text-muted"><?= (int)$pq['attempts'] ?> attempts</span>
                                    </div>
                                    <div class="progress" style="height:6px">
                                        <div class="progress-bar" style="width:<?= $pct ?>%"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>


