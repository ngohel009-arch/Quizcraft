<?php
// battle_decline.php
require_once __DIR__ . '/includes/auth.php';
require_role('Student');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('my_battles.php'));
}
csrf_verify();

$battle_id = (int)($_POST['battle_id'] ?? 0);
$battle = db_one($conn, '
    SELECT b.*, q.title AS quiz_title 
    FROM battles b 
    JOIN quizzes q ON q.id = b.quiz_id 
    WHERE b.id = ?
', 'i', [$battle_id]);

$audienceQuiz = $battle ? db_one($conn, 'SELECT * FROM quizzes WHERE id=?', 'i', [(int)$battle['quiz_id']]) : null;
if (!$battle || !$audienceQuiz || !qc_can_compete(current_user(), $audienceQuiz)) {
    set_flash('danger', 'Battle not found.');
    redirect(base_url('my_battles.php'));
}

$userId = (int)$_SESSION['user_id'];
$isOpponent = $userId === (int)$battle['opponent_id'];
$isChallenger = $userId === (int)$battle['challenger_id'];

if (!$isOpponent && !$isChallenger) {
    set_flash('danger', 'You are not part of this battle.');
    redirect(base_url('my_battles.php'));
}

if ($battle['status'] === 'pending') {
    db_exec($conn,
        'UPDATE battles SET status = "declined", completed_at = NOW() WHERE id = ?',
        'i', [$battle_id]
    );

    if ($isOpponent) {
        $oppName = current_user()['name'];
        notify_user(
            $conn,
            (int)$battle['challenger_id'],
            'Battle declined',
            e($oppName) . ' declined your battle challenge on "' . e($battle['quiz_title']) . '".',
            base_url('my_battles.php'),
            'battle'
        );
        set_flash('info', 'You declined the battle challenge.');
    } else {
        set_flash('info', 'Battle challenge cancelled.');
    }
}

redirect(base_url('my_battles.php'));
