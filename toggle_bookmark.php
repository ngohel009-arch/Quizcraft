<?php
/**
 * QuizCraft - AJAX endpoint to toggle question bookmark status.
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

header('Content-Type: application/json');

$user = current_user();
$questionId = (int) ($_POST['question_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Invalid request method.']);
    exit;
}

csrf_verify();

if ($questionId <= 0) {
    echo json_encode(['ok' => false, 'error' => 'Invalid question ID.']);
    exit;
}

$quiz = db_one($conn, 'SELECT q.* FROM quizzes q JOIN questions x ON x.quiz_id=q.id WHERE x.id=?', 'i', [$questionId]);
$inActiveAttempt = $quiz ? (bool)db_one($conn, 'SELECT id FROM quiz_attempts WHERE user_id=? AND quiz_id=? AND status="in_progress" LIMIT 1', 'ii', [(int)$user['id'], (int)$quiz['id']]) : false;
if (!$quiz || (!$inActiveAttempt && !qc_can_review_question($conn, $user, $quiz))) { http_response_code(403); echo json_encode(['ok'=>false,'error'=>'Question unavailable for review.']); exit; }

// Check if already bookmarked
$isBookmarked = (int) db_scalar($conn, 'SELECT COUNT(*) FROM bookmarked_questions WHERE user_id = ? AND question_id = ?', 'ii', [(int) $user['id'], $questionId]);

if ($isBookmarked > 0) {
    // Remove bookmark
    db_exec($conn, 'DELETE FROM bookmarked_questions WHERE user_id = ? AND question_id = ?', 'ii', [(int) $user['id'], $questionId]);
    $newCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM bookmarked_questions WHERE user_id = ?', 'i', [(int) $user['id']]);
    echo json_encode([
        'ok' => true,
        'bookmarked' => false,
        'status' => 'removed',
        'count' => $newCount,
        'message' => 'Bookmark removed.'
    ]);
} else {
    // Add bookmark
    db_exec($conn, 'INSERT IGNORE INTO bookmarked_questions (user_id, question_id) VALUES (?, ?)', 'ii', [(int) $user['id'], $questionId]);
    $newCount = (int) db_scalar($conn, 'SELECT COUNT(*) FROM bookmarked_questions WHERE user_id = ?', 'i', [(int) $user['id']]);
    echo json_encode([
        'ok' => true,
        'bookmarked' => true,
        'status' => 'added',
        'count' => $newCount,
        'message' => 'Question saved to bookmarks for review!'
    ]);
}

exit;