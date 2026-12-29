<?php
// battle_join.php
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
if ($userId !== (int)$battle['opponent_id']) {
    set_flash('danger', 'Only the challenged student can accept.');
    redirect(base_url('my_battles.php'));
}

if ($battle['status'] === 'pending') {
    db_exec($conn, 'UPDATE battles SET status = "active" WHERE id = ?', 'i', [$battle_id]);
    $oppName = current_user()['name'];
    notify_user(
        $conn,
        (int)$battle['challenger_id'],
        'Battle accepted!',
        e($oppName) . ' accepted your battle challenge on "' . e($battle['quiz_title']) . '". Starting battle now!',
        base_url('take_quiz_battle.php?battle_id=' . $battle_id),
        'battle'
    );
    set_flash('success', 'Battle accepted! Good luck!');
}

redirect(base_url('take_quiz_battle.php?battle_id=' . $battle_id));
