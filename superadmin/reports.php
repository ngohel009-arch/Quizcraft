<?php
/**
 * QuizCraft - Admin Reports & Analytics
 */
require_once __DIR__ . '/../includes/auth.php';
require_permission('view_reports');

$collegeScope = get_college_scope_sql('u');
$collegeScopeQuizzes = get_college_scope_sql('q');

$stats = db_one($conn, "
    SELECT
        (SELECT COUNT(*) FROM quizzes q WHERE 1=1 {$collegeScopeQuizzes['sql']}) AS total_quizzes,
        (SELECT COUNT(*) FROM users u WHERE u.role_id=3 {$collegeScope['sql']}) AS total_students,
        (SELECT COUNT(*) FROM results r JOIN users u ON r.user_id = u.id WHERE 1=1 {$collegeScope['sql']}) AS total_attempts,
        (SELECT COALESCE(AVG(r.percentage), 0) FROM results r JOIN users u ON r.user_id = u.id WHERE 1=1 {$collegeScope['sql']}) AS avg_score
", $collegeScopeQuizzes['types'] . $collegeScope['types'] . $collegeScope['types'] . $collegeScope['types'],
array_merge($collegeScopeQuizzes['params'], $collegeScope['params'], $collegeScope['params'], $collegeScope['params']));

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
    WHERE 1=1 {$collegeScopeQuizzes['sql']}
    GROUP BY q.id
    ORDER BY attempt_count DESC, q.id DESC
    LIMIT 10
", $collegeScopeQuizzes['types'], $collegeScopeQuizzes['params']);

$category_performance = db_all($conn, "
    SELECT
        c.name AS category_name,
        COALESCE(AVG(r.percentage), 0) AS avg_score,
        COUNT(r.id) AS total_attempts
    FROM categories c
    LEFT JOIN quizzes q ON c.id = q.category_id
    LEFT JOIN results r ON q.id = r.quiz_id
    WHERE 1=1 AND (c.college_id IS NULL " . str_replace('c.college_id', 'q.college_id', $collegeScopeQuizzes['sql']) . ")
    GROUP BY c.id
    ORDER BY total_attempts DESC
", $collegeScopeQuizzes['types'], $collegeScopeQuizzes['params']);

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
