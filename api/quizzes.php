<?php
/**
 * QuizCraft - Standardized REST API Endpoint for Quizzes
 * Supports GET (paginated list or ?id=), POST (create), PATCH (update), DELETE (remove).
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/api_core.php';
require_once __DIR__ . '/../includes/quiz_access.php';

qc_api_handle(function () use ($conn): void {
    $method = qc_api_require_method(['GET', 'POST', 'PATCH', 'DELETE']);
    if (!is_logged_in()) {
        throw new QcApiError(401, 'Authentication required.', 'UNAUTHORIZED');
    }
    $user = current_user();
    if (!$user) {
        throw new QcApiError(401, 'Invalid session.', 'UNAUTHORIZED');
    }
    $uid = (int)$user['id'];
    $roleId = (int)$user['role_id'];

    if ($method === 'GET') {
        if (isset($_GET['id'])) {
            $qid = qc_api_int($_GET['id'], 'id', 1);
            $quiz = db_one(
                $conn,
                'SELECT q.id, q.title, q.description, q.difficulty, q.class, q.timer_minutes, q.pass_percentage,
                        q.status, q.category_id, c.name AS category_name, q.created_by, q.created_at
                 FROM quizzes q
                 LEFT JOIN categories c ON c.id = q.category_id
                 WHERE q.id = ?',
                'i',
                [$qid]
            );
            if (!$quiz) {
                throw new QcApiError(404, 'Quiz not found.', 'QUIZ_NOT_FOUND');
            }
            if ($roleId === 3 && !is_student_eligible_for_quiz($user, db_one($conn, 'SELECT * FROM quizzes WHERE id=?', 'i', [$qid]))) {
                throw new QcApiError(403, 'You do not have access to this quiz.', 'FORBIDDEN');
            }
            if ($roleId === 2 && !qc_teacher_can_view_quiz($conn, $uid, $qid)) {
                throw new QcApiError(403, 'You do not have access to this quiz.', 'FORBIDDEN');
            }
            qc_api_ok($quiz);
            return;
        }

        $page = qc_api_int($_GET['page'] ?? null, 'page', 1, 10000, 1);
        $limit = qc_api_int($_GET['limit'] ?? null, 'limit', 1, 100, 10);
        $search = isset($_GET['search']) ? trim((string)$_GET['search']) : '';
        $offset = ($page - 1) * $limit;

        $where = ['1=1'];
        $params = [];
        $types = '';
        if ($roleId === 2) {
            $where[] = qc_teacher_quiz_scope_sql('q');
            $params[] = $uid;
            $params[] = $uid;
            $types .= 'ii';
        } elseif ($roleId === 3) {
            $where[] = 'q.status = "active"';
            if (!empty($user['college_id'])) { $where[] = 'q.college_id = ?'; $params[] = (int)$user['college_id']; $types .= 'i'; }
            if (!empty($user['department_id'])) { $where[] = 'q.department_id = ?'; $params[] = (int)$user['department_id']; $types .= 'i'; }
            if (!empty($user['class'])) { $where[] = 'q.class = ?'; $params[] = (string)$user['class']; $types .= 's'; }
        }
        if ($search !== '') {
            $where[] = 'q.title LIKE ?';
            $params[] = '%' . $search . '%';
            $types .= 's';
        }
        $whereSql = implode(' AND ', $where);
        $total = (int)db_scalar($conn, "SELECT COUNT(*) FROM quizzes q WHERE $whereSql", $types, $params);
        $listParams = array_merge($params, [$limit, $offset]);
        $rows = db_all(
            $conn,
            "SELECT q.id, q.title, q.description, q.difficulty, q.class, q.timer_minutes, q.pass_percentage,
                    q.status, q.category_id, c.name AS category_name, q.created_at
             FROM quizzes q
             LEFT JOIN categories c ON c.id = q.category_id
             WHERE $whereSql
             ORDER BY q.id DESC
             LIMIT ? OFFSET ?",
            $types . 'ii',
            $listParams
        );
        qc_api_paginated($rows, $page, $limit, $total);
        return;
    }

    // Mutating requests require Teacher or Super Admin + CSRF verification
    if (!in_array($roleId, [1, 2], true)) {
        throw new QcApiError(403, 'Staff access required.', 'FORBIDDEN');
    }
    $body = qc_api_json_body();
    $csrf = (string)($body['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if ($csrf === '' || !hash_equals(csrf_token(), $csrf)) {
        throw new QcApiError(403, 'Invalid or missing CSRF token.', 'INVALID_CSRF');
    }

    if ($method === 'POST') {
        $title = qc_api_string($body['title'] ?? null, 'title', 2, 180);
        $desc = qc_api_string($body['description'] ?? null, 'description', 0, 1000, '');
        $catId = qc_api_int($body['category_id'] ?? null, 'category_id', 1);
        $diff = qc_api_enum($body['difficulty'] ?? null, 'difficulty', ['Easy', 'Medium', 'Hard'], 'Medium');
        $timer = qc_api_int($body['timer_minutes'] ?? null, 'timer_minutes', 1, 240, 15);
        $passPct = qc_api_int($body['pass_percentage'] ?? null, 'pass_percentage', 0, 100, 40);
        $classVal = qc_api_string($body['class'] ?? null, 'class', 1, 60, (string)($user['class'] ?: 'Sem 1'));

        $cat = db_one($conn, 'SELECT id FROM categories WHERE id=?', 'i', [$catId]);
        if (!$cat) {
            throw new QcApiValidationError([['field' => 'category_id', 'message' => 'Category not found.']]);
        }
        $newId = db_exec(
            $conn,
            'INSERT INTO quizzes (college_id, department_id, category_id, title, description, difficulty, class, timer_minutes, pass_percentage, status, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "inactive", ?, NOW())',
            'iiissssiii',
            [$user['college_id'] ? (int)$user['college_id'] : null, $user['department_id'] ? (int)$user['department_id'] : null, $catId, $title, $desc, $diff, $classVal, $timer, $passPct, $uid]
        );
        $created = db_one($conn, 'SELECT id, title, description, difficulty, class, timer_minutes, pass_percentage, status, category_id, created_at FROM quizzes WHERE id=?', 'i', [$newId]);
        qc_api_created($created, 'Quiz created successfully');
        return;
    }

    $qid = qc_api_int($_GET['id'] ?? ($body['id'] ?? null), 'id', 1);
    $existing = db_one($conn, 'SELECT * FROM quizzes WHERE id=?', 'i', [$qid]);
    if (!$existing) {
        throw new QcApiError(404, 'Quiz not found.', 'QUIZ_NOT_FOUND');
    }
    if ($roleId === 2 && (int)$existing['created_by'] !== $uid) {
        throw new QcApiError(403, 'You can only modify your own quizzes.', 'FORBIDDEN');
    }

    if ($method === 'PATCH') {
        $updates = [];
        $params = [];
        $types = '';
        if (array_key_exists('title', $body)) {
            $updates[] = 'title = ?';
            $params[] = qc_api_string($body['title'], 'title', 2, 180);
            $types .= 's';
        }
        if (array_key_exists('status', $body)) {
            $updates[] = 'status = ?';
            $params[] = qc_api_enum($body['status'], 'status', ['active', 'inactive']);
            $types .= 's';
        }
        if (array_key_exists('timer_minutes', $body)) {
            $updates[] = 'timer_minutes = ?';
            $params[] = qc_api_int($body['timer_minutes'], 'timer_minutes', 1, 240);
            $types .= 'i';
        }
        if (!$updates) {
            throw new QcApiValidationError([['field' => 'body', 'message' => 'At least one updatable field must be provided.']]);
        }
        $params[] = $qid;
        $types .= 'i';
        db_exec($conn, 'UPDATE quizzes SET ' . implode(', ', $updates) . ' WHERE id = ?', $types, $params);
        $updated = db_one($conn, 'SELECT id, title, description, difficulty, class, timer_minutes, pass_percentage, status, category_id, created_at FROM quizzes WHERE id=?', 'i', [$qid]);
        qc_api_ok($updated, 'Quiz updated successfully');
        return;
    }

    if ($method === 'DELETE') {
        db_exec($conn, 'DELETE FROM quizzes WHERE id=?', 'i', [$qid]);
        qc_api_ok(null, 'Quiz deleted successfully');
    }
});
