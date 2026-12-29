    
    <?php
/**
 * QuizCraft - AJAX endpoint: explain a quiz question with AI.
 * POST: csrf_token, question_id, result_id
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ai.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Please log in.']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'POST required.']);
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
    http_response_code(419);
    echo json_encode(['ok' => false, 'error' => 'Invalid form token, please reload the page.']);
    exit;
}

$user       = current_user();
$questionId = (int) ($_POST['question_id'] ?? 0);
$resultId   = (int) ($_POST['result_id'] ?? 0);

$row = db_one($conn, '
    SELECT q.*, r.user_id, r.answers_approved, a.user_answer, qz.allow_student_review, qz.created_by AS quiz_teacher_id
    FROM answers a
    JOIN results r   ON r.id = a.result_id
    JOIN quizzes qz  ON qz.id = r.quiz_id
    JOIN questions q ON q.id = a.question_id
    WHERE a.result_id = ? AND a.question_id = ?', 'ii', [$resultId, $questionId]);

$isStaff = is_admin() || ((int)($user['role_id'] ?? 0) === 2 && $row && (int)$row['quiz_teacher_id'] === (int)$user['id']);

if (!$row || ((int) $row['user_id'] !== (int) $user['id'] && !$isStaff)) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Question not found.']);
    exit;
}

$reviewAllowed = ((int)($row['answers_approved'] ?? 0) === 1) || ((int)($row['allow_student_review'] ?? 0) === 1);
if (!$isStaff && !$reviewAllowed) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Answers and explanations for this quiz have not been approved by your teacher yet.']);
    exit;
}

$usage = ai_get_usage_info($conn, $user['id']);
if (!$usage['can_ask']) {
    echo json_encode([
        'ok'            => false,
        'limit_reached' => true,
        'error'         => "Daily AI limit reached ({$usage['used']}/{$usage['total_limit']} questions). You can unlock extra questions with coins in AI Tutor."
    ]);
    exit;
}

$prompt = "Question: {$row['question_text']}\n"
    . "A) {$row['option_a']}\nB) {$row['option_b']}\nC) {$row['option_c']}\nD) {$row['option_d']}\n"
    . "Correct option: {$row['correct_option']}\n"
    . 'The student chose: ' . ($row['user_answer'] ?: 'nothing') . "\n\n"
    . 'Explain in under 120 words why the correct option is right, why the student\'s choice is wrong '
    . '(if it was wrong), and give one tip to remember this.';

$res = ai_chat([
    ['role' => 'system', 'content' => 'You are QuizCraft AI Tutor for ' . ($user['class'] ?: 'school') . ' students. Be encouraging, concrete and brief. Use markdown.'],
    ['role' => 'user',   'content' => $prompt],
]);

if (!$res['ok']) {
    echo json_encode(['ok' => false, 'error' => $res['error']]);
    exit;
}

ai_log($conn, $user['id'], 'user', 'Explain question #' . $questionId, 'explain-answer');
ai_log($conn, $user['id'], 'assistant', $res['text'], 'explain-answer');
ai_record_usage($conn, $user['id']);

echo json_encode(['ok' => true, 'demo' => $res['demo'], 'html' => ai_markdown($res['text'])]);
