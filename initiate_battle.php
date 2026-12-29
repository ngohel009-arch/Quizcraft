<?php
// c:\xampp\htdocs\quiz\initiate_battle.php
require_once __DIR__ . '/includes/auth.php';
require_role('Student');
require_once __DIR__ . '/includes/notifications.php'; // For notify_user function

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('quizzes.php'));
}

csrf_verify();

$challengerId = (int) current_user()['id'];
$quizId = (int) ($_POST['quiz_id'] ?? 0);
$opponentId = (int) ($_POST['opponent_id'] ?? 0);

if ($quizId <= 0 || $opponentId <= 0) {
    set_flash('danger', 'Invalid quiz or opponent selected.');
    redirect(base_url('quizzes.php'));
}

if ($challengerId === $opponentId) {
    set_flash('danger', 'You cannot challenge yourself.');
    redirect(base_url('quizzes.php'));
}

// Verify quiz exists and is active
$quiz = db_one($conn, 'SELECT * FROM quizzes WHERE id = ? AND status = "active"', 'i', [$quizId]);
if (!$quiz || !qc_can_compete(current_user(), $quiz)) {
    set_flash('danger', 'The selected quiz is not available.');
    redirect(base_url('quizzes.php'));
}

// Verify opponent exists and is a student
$opponent = db_one($conn, 'SELECT * FROM users WHERE id = ? AND role_id = 3', 'i', [$opponentId]);
if (!$opponent || !qc_can_compete($opponent, $quiz)) {
    set_flash('danger', 'The selected opponent is not a valid student.');
    redirect(base_url('quizzes.php'));
}

// Check if a pending battle already exists between these two for this quiz
$existingBattle = db_one(
    $conn,
    'SELECT id FROM battles WHERE quiz_id = ? AND ((challenger_id = ? AND opponent_id = ?) OR (challenger_id = ? AND opponent_id = ?)) AND status = "pending"',
    'iiiii',
    [$quizId, $challengerId, $opponentId, $opponentId, $challengerId]
);

if ($existingBattle) {
    set_flash('info', 'A pending battle with this opponent for this quiz already exists.');
    redirect(base_url('my_battles.php'));
}

// Create new battle
$battleId = db_exec(
    $conn,
    'INSERT INTO battles (quiz_id, challenger_id, opponent_id, status, created_at) VALUES (?, ?, ?, "pending", NOW())',
    'iii',
    [$quizId, $challengerId, $opponentId]
);

if ($battleId) {
    $challengerName = current_user()['name'];
    notify_user($conn, $opponentId, 'New battle challenge', e($challengerName) . ' challenged you on "' . e($quiz['title']) . '".', base_url('take_quiz_battle.php?battle_id=' . $battleId), 'battle');
    set_flash('success', 'Challenge sent to ' . e($opponent['name']) . '. Waiting for them to accept...');
    redirect(base_url('take_quiz_battle.php?battle_id=' . $battleId));
} else {
    set_flash('danger', 'Failed to initiate battle. Please try again.');
    redirect(base_url('quizzes.php'));
}