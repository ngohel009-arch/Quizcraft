<?php
/**
 * QuizCraft - Admin Reports & Analytics
 */
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$stats = db_one($conn, "
    SELECT
        (SELECT COUNT(*) FROM quizzes) AS total_quizzes,
        (SELECT COUNT(*) FROM users WHERE role='user') AS total_students,
        (SELECT COUNT(*) FROM results) AS total_attempts,
        (SELECT COALESCE(AVG(percentage), 0) FROM results) AS avg_score
");

$quiz_reports = db_all($conn, "
    SELECT
        q.title,
        c.name AS category_name,
        COUNT(r.id) AS attempt_count,
        COALESCE(AVG(r.percentage), 0) AS avg_percentage,
        COALESCE(SUM(CASE WHEN r.status = 'PASS' THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(r.id), 0), 0) AS pass_rate
    FROM quizzes q
    LEFT JOIN results r ON q.id = r.quiz_id
    LEFT JOIN categories c ON c.id = q.category_id
    GROUP BY q.id
    ORDER BY attempt_count DESC, q.id DESC
    LIMIT 10
");

$category_performance = db_all($conn, "
    SELECT
        c.name AS category_name,
        COALESCE(AVG(r.percentage), 0) AS avg_score,
        COUNT(r.id) AS total_attempts
    FROM categories c
    LEFT JOIN quizzes q ON c.id = q.category_id
    LEFT JOIN results r ON q.id = r.quiz_id
    GROUP BY c.id
    ORDER BY total_attempts DESC
");

// --- Individual Student Performance ---
$allStudents = db_all($conn, 'SELECT id, name, email FROM users WHERE role = "user" ORDER BY name');
$selectedStudentId = (int) ($_GET['student_id'] ?? 0);
$timeFilter = $_GET['time_filter'] ?? 'all_time'; // '7_days', '30_days', 'year', 'all_time'

$student = null;
$studentStats = null;
$studentWeakSpots = [];
$studentPerformanceTrend = [];

if ($selectedStudentId > 0) {
    $student = db_one($conn, 'SELECT id, name, email, class FROM users WHERE id = ? AND role = "user"', 'i', [$selectedStudentId]);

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
    }
}

// --- Global Weak Spots Overview ---
$globalWeakSpots = db_all($conn, "
    SELECT
        q.question_text,
        COUNT(a.id) AS incorrect_attempts,
        COUNT(DISTINCT a.result_id) AS total_attempts_on_question
    FROM answers a
    JOIN questions q ON q.id = a.question_id
    WHERE a.is_correct = 0
    GROUP BY q.id, q.question_text
    ORDER BY incorrect_attempts DESC
    LIMIT 10
");

$page_title = 'Reports & Analytics';
include __DIR__ . '/../includes/header.php';
?>

<style>
@media print {
    body * { visibility: hidden; }
    .printable-area, .printable-area * { visibility: visible; }
    .printable-area { position: absolute; left: 0; top: 0; width: 100%; }
    .no-print { display: none; }
    .qc-card { box-shadow: none !important; border: 1px solid #ddd; }
}
</style>

<div class="container-fluid px-lg-4 py-4">
    <div class="qc-admin-wrap">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        <main class="qc-admin-main">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h3 class="mb-0">Reports & Analytics</h3>
                    <small class="text-muted">Platform-wide performance and insights</small>
                </div>
                <button class="btn qc-btn no-print" onclick="window.print()">
                    <i class="bi bi-printer"></i> Print / Save as PDF
                </button>
            </div>

            <div class="printable-area">
                <!-- Stat Cards Row -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-lg-3">
                        <div class="qc-card">
                            <div class="qc-icon"><i class="bi bi-ui-checks-grid"></i></div>
                            <div style="font-size:1.7rem;font-weight:800"><?= (int) ($stats['total_quizzes'] ?? 0) ?></div>
                            <div class="text-muted small">Total Quizzes</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="qc-card">
                            <div class="qc-icon qc-icon-amber"><i class="bi bi-people"></i></div>
                            <div style="font-size:1.7rem;font-weight:800"><?= (int) ($stats['total_students'] ?? 0) ?></div>
                            <div class="text-muted small">Total Students</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="qc-card">
                            <div class="qc-icon"><i class="bi bi-clipboard-list"></i></div>
                            <div style="font-size:1.7rem;font-weight:800"><?= (int) ($stats['total_attempts'] ?? 0) ?></div>
                            <div class="text-muted small">Total Attempts</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="qc-card">
                            <div class="qc-icon qc-icon-amber"><i class="bi bi-percent"></i></div>
                            <div style="font-size:1.7rem;font-weight:800"><?= round($stats['avg_score'] ?? 0, 1) ?>%</div>
                            <div class="text-muted small">Average Score</div>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <!-- Quiz Performance Table -->
                    <div class="col-lg-7">
                        <div class="qc-card p-0" style="overflow:hidden">
                            <div class="p-3 border-bottom"><h5 class="mb-0">Top 10 Quizzes by Attempts</h5></div>
                            <div class="table-responsive">
                                <table class="qc-table">
                                    <thead>
                                        <tr>
                                            <th>Quiz Title</th>
                                            <th class="text-center">Attempts</th>
                                            <th class="text-center">Avg. Score</th>
                                            <th class="text-center">Pass Rate</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($quiz_reports)): ?>
                                            <tr><td colspan="4" class="text-center text-muted py-4">No quiz attempts yet.</td></tr>
                                        <?php endif; ?>
                                        <?php foreach ($quiz_reports as $report): ?>
                                        <tr>
                                            <td class="small">
                                                <?= e($report['title']) ?><br>
                                                <small class="text-muted"><?= e($report['category_name'] ?? 'N/A') ?></small>
                                            </td>
                                            <td class="text-center fw-bold"><?= (int) $report['attempt_count'] ?></td>
                                            <td class="text-center"><?= round($report['avg_percentage'] ?? 0, 1) ?>%</td>
                                            <td class="text-center">
                                                <span class="qc-badge <?= $report['pass_rate'] >= 50 ? 'badge-pass' : 'badge-fail' ?>">
                                                    <?= round($report['pass_rate'] ?? 0, 1) ?>%
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Category Performance Chart -->
                    <div class="col-lg-5">
                        <div class="qc-card">
                            <h5 class="mb-3">Performance by Category</h5>
                            <?php if (empty($category_performance)): ?>
                                <div class="text-center text-muted py-4">No data to show.</div>
                            <?php else: ?>
                                <canvas id="categoryChart"></canvas>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <!-- New: Individual Student Performance -->
            <div class="qc-card mb-4 mt-4">
                <div class="p-3 border-bottom"><h5 class="mb-0">Individual Student Performance</h5></div>
                <div class="p-3">
                    <form method="get" class="row g-3 align-items-end mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Select Student</label>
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
                    <?php else: ?>
                        <div class="text-center text-muted py-4">Select a student from the dropdown above to view their individual performance.</div>
                    <?php endif; ?>
                    </div>
                </div>

                <!-- New: Global Weak Spots Overview -->
                <div class="qc-card mb-4">
                    <div class="p-3 border-bottom"><h5 class="mb-0">Top 10 Global Weak Spots (All Students)</h5></div>
                    <div class="p-3">
                        <div class="table-responsive">
                            <table class="qc-table">
                                <thead><tr><th>Question Text</th><th class="text-center">Incorrect Attempts</th><th class="text-center">Total Attempts on Question</th></tr></thead>
                                <tbody>
                                    <?php if (empty($globalWeakSpots)): ?>
                                        <tr><td colspan="3" class="text-center text-muted py-3">No data on global weak spots yet.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($globalWeakSpots as $spot): ?>
                                            <tr>
                                                <td><?= e($spot['question_text']) ?></td>
                                                <td class="text-center fw-bold text-danger"><?= (int) $spot['incorrect_attempts'] ?></td>
                                                <td class="text-center"><?= (int) $spot['total_attempts_on_question'] ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('categoryChart');
    if (!ctx) return;

    const chartData = <?= json_encode($category_performance) ?>;
    const labels = chartData.map(item => item.category_name);
    const avgScores = chartData.map(item => parseFloat(item.avg_score).toFixed(1));

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Average Score (%)',
                data: avgScores,
                backgroundColor: 'rgba(251, 191, 36, 0.6)',
                borderColor: 'rgba(251, 191, 36, 1)',
                borderWidth: 1
            }]
        },
        options: {
            indexAxis: 'y',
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
                            if (context.parsed.x !== null) {
                                label += context.parsed.x + '%';
                            }
                            return label;
                        }
                    }
                }
            },
            scales: {
                x: {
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
                },
                y: {
                    ticks: {
                        color: '#a9accd'
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
