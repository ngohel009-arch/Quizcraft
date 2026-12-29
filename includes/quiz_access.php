<?php
/** Shared quiz visibility rules for teachers. */

function qc_teacher_quiz_scope_sql(string $quizAlias = 'q'): string
{
    if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $quizAlias)) {
        throw new InvalidArgumentException('Invalid SQL alias.');
    }
    return "({$quizAlias}.created_by = ? OR EXISTS (
        SELECT 1
        FROM class_teachers qc_ct
        JOIN classes qc_c ON qc_c.id = qc_ct.class_id
        WHERE qc_ct.teacher_id = ?
          AND qc_ct.college_id = {$quizAlias}.college_id
          AND qc_ct.department_id = {$quizAlias}.department_id
          AND (qc_c.label = {$quizAlias}.class OR qc_c.name = {$quizAlias}.class
               OR CONCAT(qc_c.name, ' ', NULLIF(qc_c.section, '')) = {$quizAlias}.class)
    ))";
}

function qc_teacher_can_view_quiz(mysqli $conn, int $teacherId, int $quizId): bool
{
    if ($teacherId < 1 || $quizId < 1) return false;
    $sql = 'SELECT q.id FROM quizzes q WHERE q.id = ? AND ' . qc_teacher_quiz_scope_sql('q') . ' LIMIT 1';
    return (bool) db_one($conn, $sql, 'iii', [$quizId, $teacherId, $teacherId]);
}

function qc_teacher_student_scope_sql(string $studentAlias = 'u'): string
{
    if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $studentAlias)) {
        throw new InvalidArgumentException('Invalid SQL alias.');
    }
    return "(
        ({$studentAlias}.college_id = ? AND {$studentAlias}.department_id = ?)
        OR EXISTS (
            SELECT 1 FROM class_teachers qc_ct
            JOIN classes qc_c ON qc_c.id = qc_ct.class_id
            WHERE qc_ct.teacher_id = ?
              AND qc_ct.college_id = {$studentAlias}.college_id
              AND qc_ct.department_id = {$studentAlias}.department_id
              AND (qc_c.label = {$studentAlias}.class OR qc_c.name = {$studentAlias}.class
                   OR CONCAT(qc_c.name, ' ', NULLIF(qc_c.section, '')) = {$studentAlias}.class)
        )
        OR EXISTS (
            SELECT 1 FROM results qc_r JOIN quizzes qc_q ON qc_q.id = qc_r.quiz_id
            WHERE qc_r.user_id = {$studentAlias}.id AND qc_q.created_by = ?
        )
    )";
}


function qc_private_storage_root(): string
{
    $configured = trim((string)(getenv('QC_PRIVATE_PATH') ?: ''));
    if ($configured !== '') {
        $absolute = str_starts_with($configured, '/') || (bool)preg_match('#^[A-Za-z]:[\\\\/]#', $configured);
        if (!$absolute) throw new RuntimeException('QC_PRIVATE_PATH must be an absolute path.');
        $dir = $configured;
    } else {
        $dir = dirname(__DIR__) . '/storage/private';
    }
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('Private storage directory is unavailable.');
    }
    $real = realpath($dir);
    if ($real === false || !is_dir($real)) throw new RuntimeException('Private storage directory is unavailable.');
    return $real;
}
