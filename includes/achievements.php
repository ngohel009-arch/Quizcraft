<?php
/**
 * QuizCraft - Achievement / streak engine (computed from results, no extra tables).
 */

/** All badge definitions with an unlocked flag for the given user. */
function user_achievements(mysqli $conn, $userId)
{
    $stats = user_progress_stats($conn, $userId);

    $defs = [
        ['first-quiz',  'First Steps',      'bi-rocket-takeoff', 'Complete your first quiz',            $stats['attempts'] >= 1],
        ['five-quiz',   'Getting Serious',  'bi-lightning-charge', 'Complete 5 quizzes',                $stats['attempts'] >= 5],
        ['ten-quiz',    'Quiz Marathon',    'bi-fire',           'Complete 10 quizzes',                 $stats['attempts'] >= 10],
        ['first-pass',  'Certified',        'bi-award',          'Earn your first certificate',         $stats['certificates'] >= 1],
        ['perfect',     'Flawless',         'bi-stars',          'Score 100% in any quiz',              $stats['best'] >= 100],
        ['high-flyer',  'High Flyer',       'bi-graph-up-arrow', 'Keep an average above 75%',           $stats['average'] >= 75 && $stats['attempts'] >= 3],
        ['streak-3',    'On a Roll',        'bi-calendar-check', 'Practise on 3 different days',        $stats['active_days'] >= 3],
        ['streak-7',    'Study Habit',      'bi-calendar-heart', 'Practise on 7 different days',        $stats['active_days'] >= 7],
        ['explorer',    'Explorer',         'bi-compass',        'Attempt quizzes in 3 categories',     $stats['categories'] >= 3],
        ['top-class',   'Class Champion',   'bi-trophy',         'Rank #1 on your class leaderboard',   $stats['class_rank'] === 1],
    ];

    $badges = [];
    foreach ($defs as $d) {
        $badges[] = ['key' => $d[0], 'title' => $d[1], 'icon' => $d[2], 'desc' => $d[3], 'unlocked' => (bool) $d[4]];
    }
    return ['badges' => $badges, 'stats' => $stats];
}

/** Aggregate learning statistics for a student. */
function user_progress_stats(mysqli $conn, $userId)
{
    $userId = (int) $userId;
    $row = db_one($conn, '
        SELECT COUNT(*) AS attempts,
               COALESCE(AVG(percentage),0) AS average,
               COALESCE(MAX(percentage),0) AS best,
               COUNT(DISTINCT DATE(attempted_at)) AS active_days
        FROM results WHERE user_id = ?', 'i', [$userId]);

    $categories = (int) db_scalar($conn, '
        SELECT COUNT(DISTINCT q.category_id) FROM results r
        JOIN quizzes q ON q.id = r.quiz_id WHERE r.user_id = ?', 'i', [$userId]);

    $certificates = (int) db_scalar($conn, 'SELECT COUNT(*) FROM certificates WHERE user_id = ?', 'i', [$userId]);

    $me = db_one($conn, 'SELECT class FROM users WHERE id = ?', 'i', [$userId]);
    $classRank = class_rank($conn, $userId, $me['class'] ?? null);

    return [
        'attempts'     => (int) $row['attempts'],
        'average'      => round((float) $row['average'], 1),
        'best'         => round((float) $row['best'], 1),
        'active_days'  => (int) $row['active_days'],
        'streak'       => current_streak($conn, $userId),
        'categories'   => $categories,
        'certificates' => $certificates,
        'class_rank'   => $classRank,
    ];
}

/** Consecutive-day practice streak ending today or yesterday. */
function current_streak(mysqli $conn, $userId)
{
    $days = db_all($conn, '
        SELECT DISTINCT DATE(attempted_at) AS d FROM results
        WHERE user_id = ? ORDER BY d DESC LIMIT 60', 'i', [(int) $userId]);
    if (!$days) {
        return 0;
    }
    $today  = new DateTime('today');
    $first  = new DateTime($days[0]['d']);
    $gap    = (int) $today->diff($first)->days;
    if ($gap > 1) {
        return 0;
    }
    $streak = 1;
    for ($i = 1; $i < count($days); $i++) {
        $prev = new DateTime($days[$i - 1]['d']);
        $cur  = new DateTime($days[$i]['d']);
        if ((int) $prev->diff($cur)->days === 1) {
            $streak++;
        } else {
            break;
        }
    }
    return $streak;
}

/** Leaderboard rows limited to one class. */
function class_leaderboard(mysqli $conn, $class, $limit = 10)
{
    if (!$class) {
        return [];
    }
    $rows = db_all($conn, '
        SELECT u.id, u.name, COALESCE(p.avatar, "default.png") AS avatar, u.class,
               COUNT(r.id) AS attempts,
               ROUND(AVG(r.percentage),1) AS avg_pct,
               SUM(r.score) AS total_score
        FROM users u 
        LEFT JOIN user_profiles p ON p.user_id = u.id
        JOIN results r ON r.user_id = u.id
        WHERE u.role = "user" AND u.class = ?
        GROUP BY u.id, u.name, p.avatar, u.class
        ORDER BY total_score DESC, avg_pct DESC
        LIMIT ' . (int) $limit, 's', [$class]);
    return $rows;
}

/** 1-based rank of a student inside their class, or null. */
function class_rank(mysqli $conn, $userId, $class)
{
    if (!$class) {
        return null;
    }
    $rows = class_leaderboard($conn, $class, 500);
    foreach ($rows as $i => $r) {
        if ((int) $r['id'] === (int) $userId) {
            return $i + 1;
        }
    }
    return null;
}
