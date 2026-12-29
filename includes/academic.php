<?php
/**
 * QuizCraft - Academic Session, Semester, Subject & Assignment Helpers
 * Core PHP + MySQLi prepared statements. Server timezone: Asia/Kolkata.
 */

/**
 * Returns active simulated test date (YYYY-MM-DD) if set by Admin, or null.
 */
function qc_get_test_date(?mysqli $conn = null): ?string
{
    if (!$conn && isset($GLOBALS['conn']) && $GLOBALS['conn'] instanceof mysqli) {
        $conn = $GLOBALS['conn'];
    }
    if (!$conn) return null;
    try {
        if (!table_exists($conn, 'academic_sessions')) return null;
        $row = db_one($conn, 'SELECT test_date FROM academic_sessions WHERE test_date IS NOT NULL ORDER BY is_current DESC, id DESC LIMIT 1');
        if ($row && !empty($row['test_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$row['test_date'])) {
            return (string)$row['test_date'];
        }
    } catch (Throwable $e) {
        return null;
    }
    return null;
}

/**
 * Returns the effective "today" date (simulated test date if active, otherwise server date in Asia/Kolkata).
 */
function qc_academic_today(?mysqli $conn = null): string
{
    return qc_get_test_date($conn) ?: date('Y-m-d');
}

/**
 * Computes effective semester status and timeline metrics from dates + manual_status.
 */
function qc_compute_semester_status(array $sem, ?string $today = null): array
{
    $today = $today ?: qc_academic_today();
    $manual = (string)($sem['manual_status'] ?? 'auto');
    $start = !empty($sem['start_date']) ? substr((string)$sem['start_date'], 0, 10) : null;
    $end = !empty($sem['end_date']) ? substr((string)$sem['end_date'], 0, 10) : null;

    $remainingDays = null;
    $daysUntilStart = null;
    $totalDays = null;
    $progressPct = 0;

    if ($start && $end) {
        $startTs = strtotime($start);
        $endTs = strtotime($end);
        $todayTs = strtotime($today);
        if ($startTs !== false && $endTs !== false && $todayTs !== false) {
            $totalDays = max(1, (int)round(($endTs - $startTs) / 86400) + 1);
            if ($todayTs < $startTs) {
                $daysUntilStart = (int)round(($startTs - $todayTs) / 86400);
                $remainingDays = $totalDays;
                $progressPct = 0;
            } elseif ($todayTs > $endTs) {
                $remainingDays = 0;
                $daysUntilStart = 0;
                $progressPct = 100;
            } else {
                $elapsed = (int)round(($todayTs - $startTs) / 86400) + 1;
                $remainingDays = max(0, (int)round(($endTs - $todayTs) / 86400));
                $daysUntilStart = 0;
                $progressPct = min(100, max(0, (int)round(($elapsed / $totalDays) * 100)));
            }
        }
    }

    if ($manual === 'inactive') {
        $effective = 'inactive';
    } elseif ($manual === 'archived') {
        $effective = 'archived';
    } elseif ($manual === 'active') {
        $effective = 'active';
    } else {
        // Automatic date-driven status
        if ($start && $today < $start) {
            $effective = 'upcoming';
        } elseif ($end && $today > $end) {
            $effective = 'completed';
        } elseif ($start || $end) {
            $effective = 'active';
        } else {
            $effective = (($sem['status'] ?? 'active') === 'active') ? 'active' : 'inactive';
        }
    }

    return [
        'effective_status' => $effective,
        'remaining_days' => $remainingDays,
        'days_until_start' => $daysUntilStart,
        'total_days' => $totalDays,
        'progress_pct' => $progressPct,
        'is_ongoing' => ($effective === 'active'),
    ];
}

/**
 * Computes effective academic session status from dates unless archived.
 */
function qc_compute_session_status(array $sess, ?string $today = null): string
{
    if (($sess['status'] ?? '') === 'archived') {
        return 'archived';
    }
    $today = $today ?: qc_academic_today();
    $start = !empty($sess['start_date']) ? substr((string)$sess['start_date'], 0, 10) : null;
    $end = !empty($sess['end_date']) ? substr((string)$sess['end_date'], 0, 10) : null;
    if ($start && $today < $start) return 'upcoming';
    if ($end && $today > $end) return 'completed';
    return 'active';
}

/**
 * Dynamically synchronizes stored semester & session statuses from server dates (once per request).
 */
function qc_sync_semester_statuses(mysqli $conn): void
{
    static $synced = false;
    if ($synced) return;
    $synced = true;

    try {
        if (!table_exists($conn, 'semesters') || !table_exists($conn, 'academic_sessions')) {
            return;
        }
        $today = qc_academic_today($conn);
        $sessions = db_all($conn, 'SELECT id, start_date, end_date, status FROM academic_sessions');
        foreach ($sessions as $s) {
            $computed = qc_compute_session_status($s, $today);
            if ($computed !== $s['status']) {
                db_exec($conn, 'UPDATE academic_sessions SET status = ? WHERE id = ?', 'si', [$computed, (int)$s['id']]);
            }
        }

        $semesters = db_all($conn, 'SELECT id, start_date, end_date, status, manual_status FROM semesters');
        foreach ($semesters as $sem) {
            $info = qc_compute_semester_status($sem, $today);
            $dbStatus = ($info['effective_status'] === 'active') ? 'active' : 'inactive';
            if ($dbStatus !== $sem['status']) {
                db_exec($conn, 'UPDATE semesters SET status = ? WHERE id = ?', 'si', [$dbStatus, (int)$sem['id']]);
            }
        }
    } catch (Throwable $e) {
        // Ignore during partial migrations
    }
}

function qc_semester_status_badge(string $effectiveStatus): string
{
    return match ($effectiveStatus) {
        'active'    => '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25"><i class="bi bi-broadcast me-1"></i>Active</span>',
        'upcoming'  => '<span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25"><i class="bi bi-clock me-1"></i>Upcoming</span>',
        'completed' => '<span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25"><i class="bi bi-check-circle me-1"></i>Completed</span>',
        'archived'  => '<span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25"><i class="bi bi-archive me-1"></i>Archived</span>',
        default     => '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25"><i class="bi bi-pause-circle me-1"></i>Inactive</span>',
    };
}

function qc_enrich_semester(array $sem, ?string $today = null): array
{
    $calc = qc_compute_semester_status($sem, $today);
    return array_merge($sem, $calc);
}

function qc_get_all_sessions(mysqli $conn): array
{
    qc_sync_semester_statuses($conn);
    return db_all($conn, 'SELECT * FROM academic_sessions ORDER BY is_current DESC, start_date DESC, id DESC');
}

function qc_get_current_session(mysqli $conn): ?array
{
    qc_sync_semester_statuses($conn);
    $row = db_one($conn, 'SELECT * FROM academic_sessions WHERE is_current = 1 ORDER BY id DESC LIMIT 1');
    if (!$row) {
        $row = db_one($conn, 'SELECT * FROM academic_sessions WHERE status = "active" ORDER BY start_date DESC, id DESC LIMIT 1');
    }
    return $row;
}

function qc_get_all_semesters(mysqli $conn, ?int $sessionId = null): array
{
    qc_sync_semester_statuses($conn);
    $sql = 'SELECT s.*, a.name AS session_name, a.academic_year
            FROM semesters s
            LEFT JOIN academic_sessions a ON a.id = s.session_id';
    $params = [];
    $types = '';
    if ($sessionId !== null && $sessionId > 0) {
        $sql .= ' WHERE s.session_id = ?';
        $params[] = $sessionId;
        $types .= 'i';
    }
    $sql .= ' ORDER BY s.number ASC, s.id ASC';
    $rows = db_all($conn, $sql, $types, $params);
    return array_map(static fn(array $r): array => qc_enrich_semester($r), $rows);
}

function qc_get_semester(mysqli $conn, int $semesterId): ?array
{
    if ($semesterId <= 0) return null;
    qc_sync_semester_statuses($conn);
    $row = db_one(
        $conn,
        'SELECT s.*, a.name AS session_name, a.academic_year
         FROM semesters s
         LEFT JOIN academic_sessions a ON a.id = s.session_id
         WHERE s.id = ?',
        'i',
        [$semesterId]
    );
    return $row ? qc_enrich_semester($row) : null;
}

/**
 * Maps a semester row to the matching classes.label (e.g. "Sem 1") if present, or falls back to semester name.
 */
function qc_semester_class_label(mysqli $conn, array $sem): string
{
    $norm = normalize_semester_name($sem['name'] ?? '');
    if ($norm !== '') {
        $classes = db_all($conn, 'SELECT label FROM classes WHERE status = "active" ORDER BY sort_order, id');
        foreach ($classes as $c) {
            if (normalize_semester_name($c['label']) === $norm) {
                return (string)$c['label'];
            }
        }
    }
    return (string)($sem['name'] ?? ('Sem ' . (int)($sem['number'] ?? 1)));
}

/**
 * Returns approved, active teacher-subject-semester assignments for a teacher.
 */
function qc_teacher_approved_assignments(mysqli $conn, int $teacherId, ?int $sessionId = null): array
{
    qc_sync_semester_statuses($conn);
    $sql = 'SELECT tsa.*, s.name AS semester_name, s.number AS semester_number, s.start_date, s.end_date,
                   s.status AS semester_status, s.manual_status,
                   sub.name AS subject_name, sub.code AS subject_code,
                   a.name AS session_name, a.academic_year
            FROM teacher_subject_assignments tsa
            JOIN semesters s ON s.id = tsa.semester_id
            JOIN subjects sub ON sub.id = tsa.subject_id
            JOIN academic_sessions a ON a.id = tsa.session_id
            WHERE tsa.teacher_id = ? AND tsa.status = "active" AND sub.status = "active"';
    $params = [$teacherId];
    $types = 'i';
    if ($sessionId !== null && $sessionId > 0) {
        $sql .= ' AND tsa.session_id = ?';
        $params[] = $sessionId;
        $types .= 'i';
    }
    $sql .= ' ORDER BY a.is_current DESC, s.number ASC, sub.name ASC';
    $rows = db_all($conn, $sql, $types, $params);
    foreach ($rows as &$r) {
        $calc = qc_compute_semester_status($r);
        $r['effective_status'] = $calc['effective_status'];
        $r['remaining_days'] = $calc['remaining_days'];
    }
    unset($r);
    return $rows;
}

function qc_teacher_approved_semester_ids(mysqli $conn, int $teacherId, ?int $sessionId = null): array
{
    $rows = qc_teacher_approved_assignments($conn, $teacherId, $sessionId);
    $ids = [];
    foreach ($rows as $r) {
        $ids[(int)$r['semester_id']] = (int)$r['semester_id'];
    }
    return array_values($ids);
}

function qc_teacher_can_access_semester_subject(mysqli $conn, int $teacherId, int $semesterId, int $subjectId): bool
{
    if ($teacherId <= 0 || $semesterId <= 0 || $subjectId <= 0) return false;
    return (bool)db_one(
        $conn,
        'SELECT tsa.id
         FROM teacher_subject_assignments tsa
         JOIN subjects sub ON sub.id = tsa.subject_id
         WHERE tsa.teacher_id = ? AND tsa.semester_id = ? AND tsa.subject_id = ?
           AND tsa.status = "active" AND sub.status = "active"
         LIMIT 1',
        'iii',
        [$teacherId, $semesterId, $subjectId]
    );
}

/**
 * Returns deduplicated students belonging to the teacher's approved semesters.
 */
function qc_teacher_assigned_students(mysqli $conn, int $teacherId, ?int $semesterId = null): array
{
    $teacher = db_one($conn, 'SELECT college_id, department_id FROM users WHERE id = ?', 'i', [$teacherId]);
    $semIds = qc_teacher_approved_semester_ids($conn, $teacherId);
    if ($semIds) {
        if ($semesterId !== null && $semesterId > 0) {
            if (!in_array($semesterId, $semIds, true)) return [];
            $semIds = [$semesterId];
        }
        $placeholders = implode(',', array_fill(0, count($semIds), '?'));
        $types = str_repeat('i', count($semIds));
        $params = $semIds;
        $scopeFilter = '';
        if (!empty($teacher['college_id'])) {
            $scopeFilter .= ' AND (u.college_id = ? OR u.college_id IS NULL)';
            $types .= 'i';
            $params[] = (int)$teacher['college_id'];
        }
        if (!empty($teacher['department_id'])) {
            $scopeFilter .= ' AND (u.department_id = ? OR u.department_id IS NULL)';
            $types .= 'i';
            $params[] = (int)$teacher['department_id'];
        }
        return db_all(
            $conn,
            "SELECT DISTINCT u.id, u.name, u.email, u.class, u.semester_id, u.session_id, u.progression_status,
                    u.quiz_blocked, u.quiz_block_reason,
                    u.college_id, u.department_id, u.device_info, u.created_at,
                    s.name AS semester_name, s.number AS semester_number,
                    d.name AS department_name, p.enrollment_number, COALESCE(p.avatar, 'default.png') AS avatar
             FROM users u
             LEFT JOIN semesters s ON s.id = u.semester_id
             LEFT JOIN departments d ON d.id = u.department_id
             LEFT JOIN user_profiles p ON p.user_id = u.id
             WHERE u.role_id = 3 AND u.account_status = 'approved'
               AND u.semester_id IN ($placeholders)$scopeFilter
             ORDER BY s.number ASC, u.name ASC",
            $types,
            $params
        );
    }

    // Fallback when teacher has no subject assignments yet: use class_teachers or department scope
    if (empty($teacher['department_id'])) return [];
    $params = [(int)($teacher['college_id'] ?? 0), (int)$teacher['department_id']];
    $types = 'ii';
    $semFilter = '';
    if ($semesterId !== null && $semesterId > 0) {
        $semFilter = ' AND u.semester_id = ?';
        $types .= 'i';
        $params[] = $semesterId;
    }
    return db_all(
        $conn,
        "SELECT DISTINCT u.id, u.name, u.email, u.class, u.semester_id, u.session_id, u.progression_status,
                u.quiz_blocked, u.quiz_block_reason,
                u.college_id, u.department_id, u.device_info, u.created_at,
                s.name AS semester_name, s.number AS semester_number,
                d.name AS department_name, p.enrollment_number, COALESCE(p.avatar, 'default.png') AS avatar
         FROM users u
         LEFT JOIN semesters s ON s.id = u.semester_id
         LEFT JOIN departments d ON d.id = u.department_id
         LEFT JOIN user_profiles p ON p.user_id = u.id
         WHERE u.role_id = 3 AND u.account_status = 'approved'
           AND (u.college_id = ? OR u.college_id IS NULL)
           AND u.department_id = ?$semFilter
         ORDER BY s.number ASC, u.name ASC",
        $types,
        $params
    );
}

/**
 * Resolves a student's effective semester record (from active enrollment, users.semester_id, or class label).
 */
function qc_student_effective_semester(mysqli $conn, array $student): ?array
{
    qc_sync_semester_statuses($conn);
    $studentId = (int)($student['id'] ?? 0);
    if ($studentId > 0) {
        $enrolled = db_one(
            $conn,
            'SELECT s.*, a.name AS session_name, a.academic_year, sse.session_id AS enrolled_session_id
             FROM student_semester_enrollments sse
             JOIN semesters s ON s.id = sse.semester_id
             LEFT JOIN academic_sessions a ON a.id = sse.session_id
             WHERE sse.student_id = ? AND sse.status = "active"
             ORDER BY sse.id DESC LIMIT 1',
            'i',
            [$studentId]
        );
        if ($enrolled) {
            return qc_enrich_semester($enrolled);
        }
    }
    if (!empty($student['semester_id'])) {
        return qc_get_semester($conn, (int)$student['semester_id']);
    }
    if (!empty($student['class'])) {
        $norm = normalize_semester_name((string)$student['class']);
        if ($norm !== '') {
            foreach (qc_get_all_semesters($conn) as $sem) {
                if (normalize_semester_name($sem['name']) === $norm) {
                    return $sem;
                }
            }
        }
    }
    return null;
}

/**
 * Returns all approved, active teachers assigned to a semester (with subject details and quiz counts).
 */
function qc_student_semester_teachers(mysqli $conn, int $semesterId, ?int $sessionId = null): array
{
    if ($semesterId <= 0) return [];
    $sql = 'SELECT tsa.id AS assignment_id, tsa.teacher_id, tsa.session_id, tsa.semester_id, tsa.subject_id,
                   u.name AS teacher_name, u.email AS teacher_email,
                   COALESCE(p.avatar, "default.png") AS avatar, p.bio, p.mobile_number,
                   d.name AS department_name,
                   sub.name AS subject_name, sub.code AS subject_code,
                   s.name AS semester_name, s.number AS semester_number,
                   (SELECT COUNT(*) FROM quizzes q
                    WHERE q.created_by = u.id AND q.status = "active"
                      AND (q.semester_id = tsa.semester_id OR q.subject_id = tsa.subject_id)) AS quiz_count
            FROM teacher_subject_assignments tsa
            JOIN users u ON u.id = tsa.teacher_id
            LEFT JOIN user_profiles p ON p.user_id = u.id
            LEFT JOIN departments d ON d.id = u.department_id
            JOIN subjects sub ON sub.id = tsa.subject_id
            JOIN semesters s ON s.id = tsa.semester_id
            WHERE tsa.semester_id = ? AND tsa.status = "active"
              AND sub.status = "active" AND u.role_id = 2 AND u.account_status = "approved"';
    $params = [$semesterId];
    $types = 'i';
    if ($sessionId !== null && $sessionId > 0) {
        $sql .= ' AND tsa.session_id = ?';
        $params[] = $sessionId;
        $types .= 'i';
    }
    $sql .= ' ORDER BY u.name ASC, sub.name ASC';
    return db_all($conn, $sql, $types, $params);
}

/**
 * Returns active subjects belonging to a semester.
 */
function qc_student_semester_subjects(mysqli $conn, int $semesterId, ?int $departmentId = null): array
{
    if ($semesterId <= 0) return [];
    $sql = 'SELECT sub.*, d.name AS department_name
            FROM subjects sub
            LEFT JOIN departments d ON d.id = sub.department_id
            WHERE (sub.semester_id = ? OR sub.semester_id IS NULL) AND sub.status = "active"';
    $params = [$semesterId];
    $types = 'i';
    if ($departmentId !== null && $departmentId > 0) {
        $sql .= ' AND (sub.department_id IS NULL OR sub.department_id = ?)';
        $params[] = $departmentId;
        $types .= 'i';
    }
    $sql .= ' ORDER BY sub.name ASC';
    return db_all($conn, $sql, $types, $params);
}

/**
 * Enrolls a student into a semester & session (used on initial approval or backfill).
 */
function qc_enroll_student_semester(mysqli $conn, int $studentId, int $sessionId, int $semesterId, ?int $actorId = null): void
{
    $sem = qc_get_semester($conn, $semesterId);
    if (!$sem) {
        throw new InvalidArgumentException('Target semester not found.');
    }
    $classLabel = qc_semester_class_label($conn, $sem);
    db_exec($conn, 'UPDATE student_semester_enrollments SET status = "transferred" WHERE student_id = ? AND status = "active"', 'i', [$studentId]);
    db_exec(
        $conn,
        'INSERT INTO student_semester_enrollments (student_id, session_id, semester_id, status, enrolled_by, enrolled_at)
         VALUES (?, ?, ?, "active", ?, NOW())
         ON DUPLICATE KEY UPDATE status = "active", enrolled_by = VALUES(enrolled_by), enrolled_at = NOW()',
        'iiii',
        [$studentId, $sessionId, $semesterId, $actorId]
    );
    db_exec($conn, 'UPDATE users SET semester_id = ?, session_id = ?, class = ? WHERE id = ?', 'iisi', [$semesterId, $sessionId, $classLabel, $studentId]);
}

/**
 * Atomically transfers one or multiple students to a new semester/session while preserving all historical data.
 */
function qc_transfer_students_semester(mysqli $conn, array $studentIds, int $toSessionId, int $toSemesterId, int $adminId, string $reason = ''): int
{
    $studentIds = array_values(array_unique(array_filter(array_map('intval', $studentIds), static fn($v) => $v > 0)));
    if (!$studentIds) {
        throw new InvalidArgumentException('Select at least one student to transfer.');
    }
    $toSession = db_one($conn, 'SELECT * FROM academic_sessions WHERE id = ?', 'i', [$toSessionId]);
    $toSem = qc_get_semester($conn, $toSemesterId);
    if (!$toSession || !$toSem) {
        throw new InvalidArgumentException('Select a valid destination academic session and semester.');
    }

    $classLabel = qc_semester_class_label($conn, $toSem);
    $reasonClean = mb_substr(trim($reason), 0, 255);
    $transferred = 0;

    $conn->begin_transaction();
    try {
        foreach ($studentIds as $sid) {
            $student = db_one($conn, 'SELECT id, name, semester_id, session_id, class FROM users WHERE id = ? AND role_id = 3 FOR UPDATE', 'i', [$sid]);
            if (!$student) continue;

            $fromSemId = $student['semester_id'] ? (int)$student['semester_id'] : null;
            $fromSessId = $student['session_id'] ? (int)$student['session_id'] : null;

            if ($fromSemId === $toSemesterId && $fromSessId === $toSessionId) {
                continue;
            }

            db_exec($conn, 'UPDATE student_semester_enrollments SET status = "transferred" WHERE student_id = ? AND status = "active"', 'i', [$sid]);
            db_exec(
                $conn,
                'INSERT INTO student_semester_enrollments (student_id, session_id, semester_id, status, enrolled_by, enrolled_at)
                 VALUES (?, ?, ?, "active", ?, NOW())
                 ON DUPLICATE KEY UPDATE status = "active", enrolled_by = VALUES(enrolled_by), enrolled_at = NOW()',
                'iiii',
                [$sid, $toSessionId, $toSemesterId, $adminId]
            );
            db_exec(
                $conn,
                'UPDATE users SET semester_id = ?, session_id = ?, class = ? WHERE id = ?',
                'iisi',
                [$toSemesterId, $toSessionId, $classLabel, $sid]
            );
            db_exec(
                $conn,
                'INSERT INTO semester_transfer_history (student_id, from_session_id, to_session_id, from_semester_id, to_semester_id, transferred_by, reason, transferred_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
                'iiiiiis',
                [$sid, $fromSessId, $toSessionId, $fromSemId, $toSemesterId, $adminId, ($reasonClean !== '' ? $reasonClean : null)]
            );
            audit_log(
                $conn,
                'STUDENT_SEMESTER_TRANSFER',
                $adminId,
                'user',
                $sid,
                'Transferred student ' . $student['name'] . ' to ' . $toSem['name'] . ($reasonClean !== '' ? ' (' . $reasonClean . ')' : '')
            );
            $transferred++;
        }
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }

    return $transferred;
}

/**
 * Repairs any approved student missing semester_id/session_id by matching their class (e.g. "Sem 1").
 */
function qc_sync_student_semester_links(mysqli $conn): int
{
    $currSess = qc_get_current_session($conn);
    $sessId = $currSess ? (int)$currSess['id'] : 0;
    $sems = qc_get_all_semesters($conn, $sessId ?: null);
    if (!$sems) $sems = qc_get_all_semesters($conn);

    $semByNum = [];
    foreach ($sems as $s) {
        $n = (int)($s['number'] ?? 0);
        if ($n > 0 && !isset($semByNum[$n])) {
            $semByNum[$n] = $s;
        }
    }
    if (!$semByNum) return 0;

    $students = db_all($conn, 'SELECT id, class, semester_id, session_id FROM users WHERE role_id = 3 AND (semester_id IS NULL OR session_id IS NULL)');
    $fixed = 0;
    foreach ($students as $st) {
        $norm = normalize_semester_name((string)($st['class'] ?? ''));
        $num = 1;
        if (preg_match('/(\d+)/', $norm, $m)) {
            $num = max(1, min(6, (int)$m[1]));
        }
        if (!isset($semByNum[$num])) continue;
        $targetSem = $semByNum[$num];
        $targetSid = (int)$targetSem['id'];
        $targetSess = (int)($targetSem['session_id'] ?: $sessId);
        $targetClass = qc_semester_class_label($conn, $targetSem);
        db_exec(
            $conn,
            'UPDATE users SET semester_id = ?, session_id = ?, class = COALESCE(NULLIF(class, ""), ?) WHERE id = ?',
            'iisi',
            [$targetSid, $targetSess ?: null, $targetClass, (int)$st['id']]
        );
        $fixed++;
    }
    return $fixed;
}

/**
 * Automatically advances all eligible active students to the next semester (+1) and graduates Sem 6 students if enabled.
 * Returns ['promoted' => int, 'graduated' => int, 'skipped' => int].
 */
function qc_auto_shuffle_students_to_next_semester(mysqli $conn, int $adminId, ?int $targetSessionId = null, bool $graduateSem6 = true, string $reason = ''): array
{
    qc_sync_student_semester_links($conn);
    $currSess = $targetSessionId ? db_one($conn, 'SELECT * FROM academic_sessions WHERE id = ?', 'i', [$targetSessionId]) : qc_get_current_session($conn);
    $sessId = $currSess ? (int)$currSess['id'] : 0;

    $allSems = qc_get_all_semesters($conn, $sessId ?: null);
    if (!$allSems) $allSems = qc_get_all_semesters($conn);
    $semByNum = [];
    foreach ($allSems as $s) {
        $n = (int)($s['number'] ?? 0);
        if ($n > 0 && !isset($semByNum[$n])) {
            $semByNum[$n] = $s;
        }
    }

    $students = db_all(
        $conn,
        'SELECT u.id, u.name, u.class, u.semester_id, u.session_id, u.progression_status, COALESCE(s.number, 0) AS sem_num
         FROM users u
         LEFT JOIN semesters s ON s.id = u.semester_id
         WHERE u.role_id = 3 AND u.account_status = "approved"
         ORDER BY COALESCE(s.number, 0) DESC, u.id ASC'
    );

    $promoted = 0;
    $graduated = 0;
    $skipped = 0;
    $noteBase = trim($reason) !== '' ? trim($reason) : 'Semester auto-shuffle';

    foreach ($students as $stu) {
        $sid = (int)$stu['id'];
        $pStat = (string)($stu['progression_status'] ?? 'active');
        if (in_array($pStat, ['detained', 'repeating', 'graduation_completed', 'inactive'], true)) {
            $skipped++;
            continue;
        }

        $curNum = (int)($stu['sem_num'] ?? 0);
        if ($curNum <= 0 && preg_match('/(\d+)/', (string)($stu['class'] ?? ''), $m)) {
            $curNum = (int)$m[1];
        }
        if ($curNum <= 0) $curNum = 1;

        if ($curNum >= 6) {
            if ($graduateSem6) {
                $fromSemId = !empty($stu['semester_id']) ? (int)$stu['semester_id'] : null;
                $fromSessId = !empty($stu['session_id']) ? (int)$stu['session_id'] : $sessId;
                db_exec($conn, 'UPDATE users SET progression_status = "graduation_completed" WHERE id = ?', 'i', [$sid]);
                db_exec($conn, 'UPDATE student_semester_enrollments SET status = "completed", effective_to = CURDATE(), progression_status = "graduation_completed" WHERE student_id = ? AND status = "active"', 'i', [$sid]);
                db_exec(
                    $conn,
                    'INSERT INTO semester_progression_history (student_id, from_session_id, to_session_id, from_semester_id, to_semester_id, from_status, to_status, promotion_type, reason, changed_by, approved_by)
                     VALUES (?, ?, ?, ?, NULL, ?, "graduation_completed", "graduation", ?, ?, ?)',
                    'iiiissii',
                    [$sid, $fromSessId ?: null, $fromSessId ?: null, $fromSemId, $pStat, $noteBase . ' (Sem 6 completed)', $adminId ?: null, $adminId ?: null]
                );
                audit_log($conn, 'STUDENT_GRADUATED', $adminId, 'user', $sid, $noteBase . ' (Sem 6 completed)');
                notify_user($conn, $sid, 'Graduation Completed', 'Congratulations! You have completed Semester 6 (' . $noteBase . '). Your full academic report PDF has been generated.', base_url('student/index.php'), 'success');
                require_once __DIR__ . '/graduation_report.php';
                qc_send_graduation_report_email($conn, $sid, $noteBase . ' (Sem 6 completed)');
                $graduated++;
            } else {
                $skipped++;
            }
            continue;
        }

        $nextNum = $curNum + 1;
        if (!isset($semByNum[$nextNum])) {
            $skipped++;
            continue;
        }
        $destSem = $semByNum[$nextNum];
        $destSemId = (int)$destSem['id'];
        $destSessId = (int)($destSem['session_id'] ?: $sessId);
        if ($destSessId <= 0) {
            $skipped++;
            continue;
        }

        $moved = qc_transfer_students_semester($conn, [$sid], $destSessId, $destSemId, $adminId, $noteBase . " (Sem $curNum -> Sem $nextNum)");
        if ($moved > 0) {
            db_exec($conn, 'UPDATE users SET progression_status = "promoted" WHERE id = ?', 'i', [$sid]);
            notify_user($conn, $sid, 'Promoted to ' . $destSem['name'], "You have been moved to {$destSem['name']} ($noteBase).", base_url('student/index.php'), 'success');
            $promoted++;
        } else {
            $skipped++;
        }
    }

    return ['promoted' => $promoted, 'graduated' => $graduated, 'skipped' => $skipped];
}

/**
 * Generates and stores a PDF summary archive of an academic session's students, semesters, quizzes, and results.
 */
function qc_generate_session_archive_pdf(mysqli $conn, int $sessionId): ?string
{
    require_once __DIR__ . '/simple_pdf.php';
    require_once __DIR__ . '/quiz_access.php';

    $sess = db_one($conn, 'SELECT * FROM academic_sessions WHERE id = ?', 'i', [$sessionId]);
    if (!$sess) return null;

    $dir = qc_private_storage_root() . '/academic-archives';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('Could not create academic archive directory.');
    }

    $totalStudents = (int)db_scalar($conn, 'SELECT COUNT(*) FROM users WHERE role_id = 3 AND account_status = "approved"');
    $enrolledInSess = (int)db_scalar($conn, 'SELECT COUNT(DISTINCT student_id) FROM student_semester_enrollments WHERE session_id = ?', 'i', [$sessionId]);
    $totalQuizzes = (int)db_scalar($conn, 'SELECT COUNT(*) FROM quizzes WHERE session_id = ? OR session_id IS NULL', 'i', [$sessionId]);
    $totalResults = (int)db_scalar($conn, 'SELECT COUNT(*) FROM results');
    $passedResults = (int)db_scalar($conn, 'SELECT COUNT(*) FROM results WHERE status = "PASS"');
    $totalCerts = (int)db_scalar($conn, 'SELECT COUNT(*) FROM certificates');

    $lines = [
        'QUIZCRAFT - ACADEMIC CALENDAR ARCHIVE REPORT',
        str_repeat('=', 62),
        'Session Name   : ' . ($sess['name'] ?? 'N/A'),
        'Academic Year  : ' . ($sess['academic_year'] ?? 'N/A'),
        'Calendar Range : ' . ($sess['start_date'] ?? '') . ' to ' . ($sess['end_date'] ?? ''),
        'Archived At    : ' . date('Y-m-d H:i:s') . ' (' . date_default_timezone_get() . ')',
        '',
        'PLATFORM & SESSION SUMMARY',
        str_repeat('-', 40),
        'Approved Students (Total)      : ' . $totalStudents,
        'Enrolled Students (Session)    : ' . $enrolledInSess,
        'Quizzes Linked to Session      : ' . $totalQuizzes,
        'Recorded Quiz Attempts/Results : ' . $totalResults . ' (Passed: ' . $passedResults . ')',
        'Certificates Issued            : ' . $totalCerts,
        '',
        'SEMESTER SCHEDULE SNAPSHOT (SEMESTERS 1 - 6)',
        str_repeat('-', 40),
    ];

    $sems = db_all($conn, 'SELECT s.*, (SELECT COUNT(*) FROM users u WHERE u.role_id = 3 AND u.semester_id = s.id) AS stu_count FROM semesters s ORDER BY s.number ASC, s.id ASC');
    foreach ($sems as $s) {
        $lines[] = sprintf(
            '%-12s | %s to %s | Status: %-9s | Students: %d',
            substr((string)$s['name'], 0, 12),
            substr((string)($s['start_date'] ?? 'N/A'), 0, 10),
            substr((string)($s['end_date'] ?? 'N/A'), 0, 10),
            (string)($s['status'] ?? 'active'),
            (int)($s['stu_count'] ?? 0)
        );
    }

    $lines[] = '';
    $lines[] = 'STUDENT RESULTS & PROGRESSION SNAPSHOT (RECENT 35)';
    $lines[] = str_repeat('-', 40);
    $resRows = db_all(
        $conn,
        'SELECT u.name AS student_name, COALESCE(p.enrollment_number, "-") AS enroll, COALESCE(u.class, "-") AS cls,
                r.quiz_title, r.score, r.total_marks, r.percentage, r.status
         FROM results r
         JOIN users u ON u.id = r.user_id
         LEFT JOIN user_profiles p ON p.user_id = u.id
         ORDER BY r.attempted_at DESC
         LIMIT 35'
    );
    if (!$resRows) {
        $lines[] = 'No quiz results recorded yet.';
    } else {
        foreach ($resRows as $rr) {
            $lines[] = substr(
                sprintf(
                    '%s (%s, %s) | %s | %d/%d (%.0f%%) %s',
                    $rr['student_name'],
                    $rr['enroll'],
                    $rr['cls'],
                    substr((string)$rr['quiz_title'], 0, 22),
                    (int)$rr['score'],
                    (int)$rr['total_marks'],
                    (float)$rr['percentage'],
                    $rr['status']
                ),
                0,
                84
            );
        }
    }

    $pdfBytes = ql_pdf($lines);
    $relPath = 'academic-archives/session_' . $sessionId . '.pdf';
    $fullPath = qc_private_storage_root() . '/' . $relPath;
    if (file_put_contents($fullPath, $pdfBytes, LOCK_EX) === false) {
        throw new RuntimeException('Failed to write session archive PDF.');
    }
    db_exec($conn, 'UPDATE academic_sessions SET archive_pdf_path = ? WHERE id = ?', 'si', [$relPath, $sessionId]);
    return $relPath;
}

