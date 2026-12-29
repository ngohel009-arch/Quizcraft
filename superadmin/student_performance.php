<?php
/**
 * QuizCraft - Admin: Individual Student Performance Report
 * Shows detailed statistics, weak spots, and performance trends for a selected student.
 */
require_once __DIR__ . '/../includes/auth.php';
require_permission('view_student_performance');
if (!is_admin()) { http_response_code(403); exit('Access denied. Use the teacher portal for teacher-scoped reports.'); }
$studentScope = get_college_scope_sql('u');

// --- Individual Student Performance ---
$allStudents = db_all($conn, 'SELECT u.id, u.name, u.email FROM users u WHERE u.role_id = 3 ' . $studentScope['sql'] . ' ORDER BY u.name', $studentScope['types'], $studentScope['params']);
$selectedStudentId = (int) ($_GET['student_id'] ?? 0);
$timeFilter = $_GET['time_filter'] ?? 'all_time'; // '7_days', '30_days', 'year', 'all_time'

$student = null;
$studentStats = null;
$studentWeakSpots = [];
$studentPerformanceTrend = [];
$studentResults = [];
$activeAttempts = [];

if ($selectedStudentId > 0) {
    $student = db_one($conn, 'SELECT u.id, u.name, u.email, u.class FROM users u WHERE u.id = ? AND u.role_id = 3 ' . $studentScope['sql'], 'i' . $studentScope['types'], array_merge([$selectedStudentId], $studentScope['params']));

    if ($student) {
        $dateWhere = '';
        $dateWhereCert = '';
        $dateParams = [];
        $dateTypes = '';

        switch ($timeFilter) {
            case '7_days':
                $dateWhere = ' AND r.attempted_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
                $dateWhereCert = ' AND c.issued_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
                break;
            case '30_days':
                $dateWhere = ' AND r.attempted_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
                $dateWhereCert = ' AND c.issued_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
                break;
            case 'year':
                $dateWhere = ' AND r.attempted_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)';
                $dateWhereCert = ' AND c.issued_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)';
                break;
            case 'all_time':
            default:
                // No date filter
                break;
        }

        // Student Stats
        $studentStats = db_one($conn, "
            SELECT
                COUNT(r.id) AS total_attempts,
                SUM(CASE WHEN r.status = 'PASS' THEN 1 ELSE 0 END) AS quizzes_passed,
                COALESCE(AVG(r.percentage), 0) AS avg_score,
                (SELECT COUNT(*) FROM certificates c WHERE c.user_id = u.id {$dateWhereCert}) AS certificates_earned
            FROM users u
            LEFT JOIN results r ON u.id = r.user_id
            WHERE u.id = ? {$dateWhere}
            GROUP BY u.id
        ", 'i' . $dateTypes, array_merge([$selectedStudentId], $dateParams));

        // Student Weak Spots
        $studentWeakSpots = db_all($conn, "
            SELECT
                q.question_text,
                COUNT(a.id) AS incorrect_attempts,
                GROUP_CONCAT(DISTINCT cat.name SEPARATOR ', ') AS categories_involved
            FROM answers a
            JOIN results r ON r.id = a.result_id
            JOIN questions q ON q.id = a.question_id
            LEFT JOIN quizzes qz ON qz.id = q.quiz_id
            LEFT JOIN categories cat ON cat.id = qz.category_id
            WHERE r.user_id = ? AND a.is_correct = 0 {$dateWhere}
            GROUP BY q.id, q.question_text
            HAVING incorrect_attempts > 1
            ORDER BY incorrect_attempts DESC
        ", 'i' . $dateTypes, array_merge([$selectedStudentId], $dateParams));

        // Student Performance Trend (Monthly for year/all_time, Weekly for 30_days, Daily for 7_days)
        $dateFormat = '%Y-%m'; // Default to monthly
        if ($timeFilter === '7_days') {
            $dateFormat = '%Y-%m-%d';
        } elseif ($timeFilter === '30_days') {
            $dateFormat = '%Y-%m-%d';
        }

        $studentPerformanceTrend = db_all($conn, "
            SELECT
                DATE_FORMAT(r.attempted_at, '{$dateFormat}') AS period,
                COALESCE(AVG(r.percentage), 0) AS avg_score
            FROM results r
            WHERE r.user_id = ? {$dateWhere}
            GROUP BY period
            ORDER BY period ASC
        ", 'i' . $dateTypes, array_merge([$selectedStudentId], $dateParams));

        $studentResults = db_all($conn, "
            SELECT r.*, q.title AS quiz_title,
                   (SELECT COUNT(*) FROM quiz_attempt_screenshots ss JOIN quiz_attempts qa ON qa.id=ss.attempt_id WHERE qa.result_id=r.id) AS screenshot_count,
                   (SELECT qa.id FROM quiz_attempts qa WHERE qa.result_id=r.id LIMIT 1) AS attempt_id
            FROM results r JOIN quizzes q ON q.id=r.quiz_id
            WHERE r.user_id = ? {$dateWhere}
            ORDER BY r.attempted_at DESC
        ", 'i' . $dateTypes, array_merge([$selectedStudentId], $dateParams));
        $activeAttempts = db_all($conn, "SELECT a.id AS attempt_id,a.started_at,a.deadline,q.title AS quiz_title,
                (SELECT COUNT(*) FROM quiz_attempt_screenshots ss WHERE ss.attempt_id=a.id) AS screenshot_count
            FROM quiz_attempts a JOIN quizzes q ON q.id=a.quiz_id
            WHERE a.user_id=? AND a.status='in_progress' ORDER BY a.started_at DESC", 'i', [$selectedStudentId]);
    }
}

$page_title = 'Student Performance';
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-lg-4 py-4">
    <div class="qc-admin-wrap">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        <main class="qc-admin-main">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h3 class="mb-0">Student Performance</h3>
                    <small class="text-muted">Detailed performance analysis for individual students.</small>
                </div>
            </div>

            <!-- Individual Student Performance -->
            <div class="qc-card mb-4">
                <div class="p-3 border-bottom"><h5 class="mb-0">Individual Student Performance</h5></div>
                <div class="p-3">
                    <?php if (!$allStudents): ?><div class="alert alert-warning">No student accounts with role_id = 3 were found in the connected database. Confirm the database name and import the supplied quiz_db.sql dump.</div><?php endif; ?>
                    <form method="get" class="row g-3 align-items-end mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Select Student <span class="text-muted fw-normal">(<?= count($allStudents) ?> available)</span></label>
                            <select name="student_id" class="form-select">
                                <option value="0">-- Select a Student --</option>
                                <?php foreach ($allStudents as $s): ?>
                                    <option value="<?= (int) $s['id'] ?>" <?= $selectedStudentId === (int) $s['id'] ? 'selected' : '' ?>>
                                        <?= e($s['name']) ?> (<?= e($s['email']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Time Filter</label>
                            <select name="time_filter" class="form-select">
                                <option value="all_time" <?= $timeFilter === 'all_time' ? 'selected' : '' ?>>All Time</option>
                                <option value="year" <?= $timeFilter === 'year' ? 'selected' : '' ?>>Last 12 Months</option>
                                <option value="30_days" <?= $timeFilter === '30_days' ? 'selected' : '' ?>>Last 30 Days</option>
                                <option value="7_days" <?= $timeFilter === '7_days' ? 'selected' : '' ?>>Last 7 Days</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn qc-btn w-100"><i class="bi bi-search me-1"></i> View</button>
                        </div>
                    </form>

                    <?php if ($selectedStudentId > 0 && $student): ?>
                        <h6 class="mb-3">Stats for <?= e($student['name']) ?> (<?= e($student['email']) ?>)</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-lg-3">
                                <div class="qc-card">
                                    <div class="qc-icon"><i class="bi bi-clipboard-check"></i></div>
                                    <div style="font-size:1.7rem;font-weight:800"><?= (int) ($studentStats['total_attempts'] ?? 0) ?></div>
                                    <div class="text-muted small">Total Attempts</div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="qc-card">
                                    <div class="qc-icon qc-icon-amber"><i class="bi bi-check-circle"></i></div>
                                    <div style="font-size:1.7rem;font-weight:800"><?= (int) ($studentStats['quizzes_passed'] ?? 0) ?></div>
                                    <div class="text-muted small">Quizzes Passed</div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="qc-card">
                                    <div class="qc-icon"><i class="bi bi-percent"></i></div>
                                    <div style="font-size:1.7rem;font-weight:800"><?= round($studentStats['avg_score'] ?? 0, 1) ?>%</div>
                                    <div class="text-muted small">Average Score</div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="qc-card">
                                    <div class="qc-icon qc-icon-amber"><i class="bi bi-award"></i></div>
                                    <div style="font-size:1.7rem;font-weight:800"><?= (int) ($studentStats['certificates_earned'] ?? 0) ?></div>
                                    <div class="text-muted small">Certificates Earned</div>
                                </div>
                            </div>
                        </div>

                        <h6 class="mb-3">Performance Trend (<?= e(ucwords(str_replace('_', ' ', $timeFilter))) ?>)</h6>
                        <?php if (empty($studentPerformanceTrend)): ?>
                            <div class="text-center text-muted py-4">No performance data for this student in the selected period.</div>
                        <?php else: ?>
                            <canvas id="studentPerformanceTrendChart"></canvas>
                        <?php endif; ?>

                        <h6 class="mt-4 mb-3">Weak Spots (<?= e(ucwords(str_replace('_', ' ', $timeFilter))) ?>)</h6>
                        <div class="table-responsive">
                            <table class="qc-table">
                                <thead><tr><th>Question / Topic</th><th class="text-center">Incorrect Attempts</th></tr></thead>
                                <tbody>
                                    <?php if (empty($studentWeakSpots)): ?>
                                        <tr><td colspan="2" class="text-center text-muted py-3">No recurring weak spots found for this student in the selected period.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($studentWeakSpots as $spot): ?>
                                            <tr>
                                                <td><?= e($spot['question_text']) ?><br><small class="text-muted">Category: <?= e($spot['categories_involved'] ?? 'N/A') ?></small></td>
                                                <td class="text-center fw-bold text-danger"><?= (int) $spot['incorrect_attempts'] ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if ($activeAttempts): ?><h6 class="mt-4 mb-3">Currently In Progress</h6><div class="table-responsive"><table class="qc-table"><thead><tr><th>Quiz</th><th>Started</th><th>Deadline</th><th>Screenshots</th></tr></thead><tbody><?php foreach($activeAttempts as $active): ?><tr><td><?= e($active['quiz_title']) ?></td><td><?= e($active['started_at']) ?></td><td><?= e($active['deadline']) ?></td><td><a class="btn btn-outline-info btn-sm" href="<?= e(base_url('attempt_screenshots.php?attempt_id='.(int)$active['attempt_id'])) ?>">View <?= (int)$active['screenshot_count'] ?></a></td></tr><?php endforeach; ?></tbody></table></div><small class="text-muted">These are not submissions yet; score and percentage are calculated only after quiz submission.</small><?php endif; ?>
                        <h6 class="mt-4 mb-3">Quiz Submissions</h6>
                        <div class="table-responsive"><table class="qc-table"><thead><tr><th>Quiz</th><th>Score</th><th>Percentage</th><th>Status</th><th>Submitted</th><th>Screenshots</th><th>Report</th></tr></thead><tbody>
                        <?php if (!$studentResults): ?><tr><td colspan="7" class="text-center text-muted py-3">No submissions for this student in the selected period.</td></tr><?php endif; ?>
                        <?php foreach ($studentResults as $r): ?><tr><td><?= e($r['quiz_title']) ?></td><td><?= (int)$r['score'] ?> / <?= (int)$r['total_marks'] ?></td><td><?= number_format((float)$r['percentage'],1) ?>%</td><td><?= e($r['status']) ?></td><td><?= e($r['attempted_at']) ?></td><td><?php if ((int)$r['screenshot_count']>0 && !empty($r['attempt_id'])): ?><a class="btn btn-outline-info btn-sm" href="<?= e(base_url('attempt_screenshots.php?attempt_id='.(int)$r['attempt_id'])) ?>">View <?= (int)$r['screenshot_count'] ?></a><?php else: ?><span class="text-muted">None</span><?php endif; ?></td><td><a class="btn btn-outline-primary btn-sm" target="_blank" href="<?= e(base_url('quiz_report.php?id='.(int)$r['id'])) ?>">HTML</a><form method="post" action="<?= e(base_url('send_quiz_report.php')) ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="result_id" value="<?= (int)$r['id'] ?>"><label class="small"><input type="checkbox" name="send_teacher" value="1"> Teacher</label><button class="btn btn-outline-secondary btn-sm"><i class="bi bi-envelope"></i></button></form></td></tr><?php endforeach; ?>
                        </tbody></table></div>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">Select a student from the dropdown above to view their individual performance.</div>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const studentTrendCtx = document.getElementById('studentPerformanceTrendChart');
    if (!studentTrendCtx) return;

    const trendData = <?= json_encode($studentPerformanceTrend) ?>;
    const labels = trendData.map(item => item.period);
    const avgScores = trendData.map(item => parseFloat(item.avg_score).toFixed(1));

    new Chart(studentTrendCtx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Average Score (%)',
                data: avgScores,
                borderColor: 'rgb(99, 102, 241)',
                backgroundColor: 'rgba(99, 102, 241, 0.2)',
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            if (context.parsed.y !== null) {
                                label += context.parsed.y + '%';
                            }
                            return label;
                        }
                    }
                }
            },
            scales: {
                x: {
                    ticks: {
                        color: '#a9accd'
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)'
                    }
                },
                y: {
                    beginAtZero: true,
                    max: 100,
                    ticks: {
                        color: '#a9accd',
                        callback: function(value) {
                            return value + '%'
                        }
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)'
                    }
                }
            }
        }
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
