<?php
// api/tournament_match_status.php - Live polling endpoint for tournament matches
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$matchId = (int) ($_GET['match_id'] ?? 0);
if ($matchId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid match ID']);
    exit;
}

$userId = (int) current_user()['id'];

$match = db_one($conn, '
    SELECT tm.*, t.title AS tournament_title, t.status AS tournament_status,
           u1.name AS p1_name, u2.name AS p2_name
    FROM tournament_matches tm
    JOIN tournaments t ON t.id = tm.tournament_id
    JOIN users u1 ON u1.id = tm.player1_id
    JOIN users u2 ON u2.id = tm.player2_id
    WHERE tm.id = ?
', 'i', [$matchId]);

$audienceQuiz = $match ? db_one($conn, 'SELECT * FROM quizzes WHERE id=?', 'i', [(int)$match['match_quiz_id']]) : null;
if (!$match || !$audienceQuiz || !qc_can_compete(current_user(), $audienceQuiz)) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Match not found']);
    exit;
}

if ($userId !== (int)$match['player1_id'] && $userId !== (int)$match['player2_id']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

$p1Attempt = db_one($conn, 'SELECT id, score, time_seconds FROM tournament_attempts WHERE match_id = ? AND user_id = ?', 'ii', [$matchId, (int)$match['player1_id']]);
$p2Attempt = db_one($conn, 'SELECT id, score, time_seconds FROM tournament_attempts WHERE match_id = ? AND user_id = ?', 'ii', [$matchId, (int)$match['player2_id']]);

$isCompleted = !empty($match['winner_id']) || (!empty($p1Attempt) && !empty($p2Attempt));

echo json_encode([
    'success' => true,
    'match_id' => (int)$match['id'],
    'tournament_id' => (int)$match['tournament_id'],
    'round_number' => (int)$match['round_number'],
    'player1_id' => (int)$match['player1_id'],
    'player2_id' => (int)$match['player2_id'],
    'p1_name' => $match['p1_name'],
    'p2_name' => $match['p2_name'],
    'p1_done' => !empty($p1Attempt),
    'p2_done' => !empty($p2Attempt),
    'p1_score' => $match['p1_score'],
    'p2_score' => $match['p2_score'],
    'winner_id' => $match['winner_id'] ? (int)$match['winner_id'] : null,
    'is_completed' => $isCompleted,
]);
