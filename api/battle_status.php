<?php
// api/battle_status.php - Live polling endpoint for battle status
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$battleId = (int) ($_GET['battle_id'] ?? 0);
if ($battleId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid battle ID']);
    exit;
}

$userId = (int) current_user()['id'];

$battle = db_one($conn, '
    SELECT b.*,
           q.title AS quiz_title,
           c.name AS challenger_name,
           o.name AS opponent_name
    FROM battles b
    JOIN quizzes q ON q.id = b.quiz_id
    JOIN users c ON c.id = b.challenger_id
    JOIN users o ON o.id = b.opponent_id
    WHERE b.id = ?
', 'i', [$battleId]);

$audienceQuiz = $battle ? db_one($conn, 'SELECT * FROM quizzes WHERE id=?', 'i', [(int)$battle['quiz_id']]) : null;
if (!$battle || !$audienceQuiz || !qc_can_compete(current_user(), $audienceQuiz)) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Battle not found']);
    exit;
}

if ($userId !== (int)$battle['challenger_id'] && $userId !== (int)$battle['opponent_id']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

// Check attempt statuses
$challengerAttempt = db_one($conn, 'SELECT id, score, time_seconds FROM battle_attempts WHERE battle_id = ? AND user_id = ?', 'ii', [$battleId, (int)$battle['challenger_id']]);
$opponentAttempt = db_one($conn, 'SELECT id, score, time_seconds FROM battle_attempts WHERE battle_id = ? AND user_id = ?', 'ii', [$battleId, (int)$battle['opponent_id']]);

echo json_encode([
    'success' => true,
    'battle_id' => (int)$battle['id'],
    'status' => $battle['status'],
    'quiz_title' => $battle['quiz_title'],
    'challenger_id' => (int)$battle['challenger_id'],
    'opponent_id' => (int)$battle['opponent_id'],
    'challenger_name' => $battle['challenger_name'],
    'opponent_name' => $battle['opponent_name'],
    'is_anonymous' => (bool)$battle['is_anonymous'],
    'challenger_done' => !empty($challengerAttempt),
    'opponent_done' => !empty($opponentAttempt),
    'challenger_score' => $battle['challenger_score'],
    'opponent_score' => $battle['opponent_score'],
    'winner_user_id' => $battle['winner_user_id'] ? (int)$battle['winner_user_id'] : null,
]);
