<?php
/** Every assessment has an explicit audience; class-teacher assignment controls approvals only. */
function qc_validate_quiz_target(mysqli $conn, array $teacher, string $class): bool {
    if (empty($teacher['college_id']) || empty($teacher['department_id']) || $class === '' || $class === 'All') return false;
    return (bool)db_one($conn, 'SELECT c.id FROM classes c JOIN departments d ON d.id=? AND d.college_id=? WHERE c.label=? AND c.status="active" AND d.status="active"', 'iis', [(int)$teacher['department_id'], (int)$teacher['college_id'], $class]);
}
