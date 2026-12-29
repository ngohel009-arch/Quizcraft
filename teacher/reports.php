<?php
/**
 * QuizCraft - Teacher: Reports & Analytics
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/portal.php';
require_role('Teacher');
require_permission('view_reports');

$currentUser = current_user();
$teacherId = (int) $currentUser['id'];
$departmentId = (int) $currentUser['department_id'];

$stats = db_one($conn, "
    SELECT
        (SELECT COUNT(*) FROM quizzes WHERE created_by = ?) AS total_quizzes,
        (SELECT COUNT(*) FROM users WHERE role_id=3 AND department_id = ?) AS total_students,
        (SELECT COUNT(*) FROM results r JOIN quizzes q ON r.quiz_id = q.id WHERE q.created_by = ?) AS total_attempts,
        (SELECT COALESCE(AVG(r.percentage), 0) FROM results r JOIN quizzes q ON r.quiz_id = q.id WHERE q.created_by = ?) AS avg_score
", 'iiii', [$teacherId, $departmentId, $teacherId, $teacherId]);

$quiz_reports = db_all($conn, "
    SELECT
        q.title, c.name AS category_name, COUNT(r.id) AS attempt_count,
        COALESCE(AVG(r.percentage), 0) AS avg_percentage,
        COALESCE(SUM(CASE WHEN r.status = 'PASS' THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(r.id), 0), 0) AS pass_rate
    FROM quizzes q
    LEFT JOIN results r ON q.id = r.quiz_id
    LEFT JOIN categories c ON c.id = q.category_id
    WHERE q.created_by = ?
    GROUP BY q.id
    ORDER BY attempt_count DESC, q.id DESC
    LIMIT 10
", 'i', [$teacherId]);

$category_performance = db_all($conn, "
    SELECT
        c.name AS category_name, COALESCE(AVG(r.percentage), 0) AS avg_score, COUNT(r.id) AS total_attempts
    FROM categories c
    JOIN quizzes q ON c.id = q.category_id
    LEFT JOIN results r ON q.id = r.quiz_id
    JOIN users u ON r.user_id = u.id
    WHERE q.created_by = ? AND u.department_id = ?
    GROUP BY c.id
    ORDER BY total_attempts DESC
", 'ii', [$teacherId, $departmentId]);

$page_title = 'Reports & Analytics';
portal_header($page_title, 'teacher');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div><h3 class="mb-0">Reports & Analytics</h3><small class="text-muted">Performance insights for your quizzes and students.</small></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="qc-card"><div class="qc-icon"><i class="bi bi-ui-checks-grid"></i></div><div style="font-size:1.7rem;font-weight:800"><?= (int) ($stats['total_quizzes'] ?? 0) ?></div><div class="text-muted small">My Quizzes</div></div></div>
    <div class="col-6 col-lg-3"><div class="qc-card"><div class="qc-icon qc-icon-amber"><i class="bi bi-people"></i></div><div style="font-size:1.7rem;font-weight:800"><?= (int) ($stats['total_students'] ?? 0) ?></div><div class="text-muted small">My Students</div></div></div>
    <div class="col-6 col-lg-3"><div class="qc-card"><div class="qc-icon"><i class="bi bi-clipboard-list"></i></div><div style="font-size:1.7rem;font-weight:800"><?= (int) ($stats['total_attempts'] ?? 0) ?></div><div class="text-muted small">Total Attempts</div></div></div>
    <div class="col-6 col-lg-3"><div class="qc-card"><div class="qc-icon qc-icon-amber"><i class="bi bi-percent"></i></div><div style="font-size:1.7rem;font-weight:800"><?= round($stats['avg_score'] ?? 0, 1) ?>%</div><div class="text-muted small">Average Score</div></div></div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="qc-card p-0" style="overflow:hidden">
            <div class="p-3 border-bottom"><h5 class="mb-0">My Top Quizzes by Attempts</h5></div>
            <div class="table-responsive">
                <table class="qc-table">
                    <thead><tr><th>Quiz Title</th><th class="text-center">Attempts</th><th class="text-center">Avg. Score</th><th class="text-center">Pass Rate</th></tr></thead>
                    <tbody>
                        <?php if (empty($quiz_reports)): ?><tr><td colspan="4" class="text-center text-muted py-4">No quiz attempts yet.</td></tr><?php endif; ?>
                        <?php foreach ($quiz_reports as $report): ?>
                        <tr>
                            <td class="small"><?= e($report['title']) ?><br><small class="text-muted"><?= e($report['category_name'] ?? 'N/A') ?></small></td>
                            <td class="text-center fw-bold"><?= (int) $report['attempt_count'] ?></td>
                            <td class="text-center"><?= round($report['avg_percentage'] ?? 0, 1) ?>%</td>
                            <td class="text-center"><span class="qc-badge <?= $report['pass_rate'] >= 50 ? 'badge-pass' : 'badge-fail' ?>"><?= round($report['pass_rate'] ?? 0, 1) ?>%</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="qc-card">
            <h5 class="mb-3">Performance by Category</h5>
            <?php if (empty($category_performance)): ?><div class="text-center text-muted py-4">No data to show.</div><?php else: ?><canvas id="categoryChart"></canvas><?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('categoryChart');
    if (!ctx) return;
    const chartData = <?= json_encode($category_performance) ?>;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: chartData.map(item => item.category_name),
            datasets: [{
                label: 'Average Score (%)',
                data: chartData.map(item => parseFloat(item.avg_score).toFixed(1)),
                backgroundColor: 'rgba(251, 191, 36, 0.6)',
                borderColor: 'rgba(251, 191, 36, 1)',
                borderWidth: 1
            }]
        },
        options: {
            indexAxis: 'y', responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                x: { beginAtZero: true, max: 100, ticks: { color: '#a9accd', callback: (v) => v + '%' }, grid: { color: 'rgba(255, 255, 255, 0.1)' } },
                y: { ticks: { color: '#a9accd' }, grid: { display: false } }
            }
        }
    });
});
</script>
<?php portal_footer(); ?>