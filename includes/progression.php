<?php
/**
 * QuizCraft - Student Semester Progression, Automatic Promotion, Detention & Reversal Engine
 */

function qc_progression_statuses(): array
{
    return [
        'active'                 => ['label' => 'Active', 'class' => 'bg-primary-subtle text-primary border border-primary border-opacity-25'],
        'eligible_for_promotion' => ['label' => 'Eligible for Promotion', 'class' => 'bg-info-subtle text-info border border-info border-opacity-25'],
        'promoted'               => ['label' => 'Promoted', 'class' => 'bg-success-subtle text-success border border-success border-opacity-25'],
        'detained'               => ['label' => 'Detained', 'class' => 'bg-danger-subtle text-danger border border-danger border-opacity-25'],
        'repeating'              => ['label' => 'Repeating', 'class' => 'bg-warning-subtle text-warning border border-warning border-opacity-25'],
        'graduation_completed'   => ['label' => 'Graduation Completed', 'class' => 'bg-success text-white'],
        'inactive'               => ['label' => 'Inactive', 'class' => 'bg-secondary-subtle text-secondary'],
    ];
}

function qc_progression_badge(?string $status): string
{
    $key = $status ?: 'active';
    $map = qc_progression_statuses();
    $meta = $map[$key] ?? ['label' => ucfirst(str_replace('_', ' ', $key)), 'class' => 'bg-secondary-subtle text-secondary'];
    return '<span class="badge ' . $meta['class'] . '">' . e($meta['label']) . '</span>';
}

function qc_get_promotion_rules(mysqli $conn): array
{
    $defaults = [
        'id' => 1,
        'auto_promotion_enabled' => 1,
        'require_admin_approval' => 0,
        'min_pass_percentage' => 0.00,
        'allow_teacher_manual_promotion' => 1,
        'allow_teacher_detention_recommend' => 1,
        'allow_teacher_repromotion' => 0,
        'auto_graduate_final_semester' => 1,
    ];
    try {
        if (!table_exists($conn, 'promotion_rules')) return $defaults;
        $row = db_one($conn, 'SELECT * FROM promotion_rules WHERE id = 1');
        return $row ? array_merge($defaults, $row) : $defaults;
    } catch (Throwable $e) {
        return $defaults;
    }
}

function qc_is_student_eligible_for_promotion(mysqli $conn, array $student, array $rules): bool
{
    if (($student['account_status'] ?? 'approved') !== 'approved') return false;
    $status = (string)($student['progression_status'] ?? 'active');
    if (in_array($status, ['detained', 'repeating', 'graduation_completed', 'inactive'], true)) {
        return false;
    }
    $minPct = (float)($rules['min_pass_percentage'] ?? 0);
    if ($minPct > 0) {
        $avg = (float)db_scalar($conn, 'SELECT COALESCE(AVG(percentage), -1) FROM results WHERE user_id = ?', 'i', [(int)$student['id']]);
        if ($avg < $minPct) {
            return false;
        }
    }
    return true;
}

/**
 * Finds the next sequential semester (number + 1) for promotion, supporting cross-session progression
 * (e.g. 2026-27 Sem 2 -> 2027-28 Sem 3).
 */
function qc_find_next_semester(mysqli $conn, array $fromSem): ?array
{
    $nextNum = (int)$fromSem['number'] + 1;
    $fromSessId = (int)($fromSem['session_id'] ?? 0);
    $fromEnd = !empty($fromSem['end_date']) ? substr((string)$fromSem['end_date'], 0, 10) : null;

    $candidates = db_all(
        $conn,
        'SELECT s.*, a.start_date AS sess_start, a.is_current AS sess_current
         FROM semesters s
         LEFT JOIN academic_sessions a ON a.id = s.session_id
         WHERE s.number = ? AND s.manual_status NOT IN ("inactive", "archived")
         ORDER BY s.start_date ASC, s.id ASC',
        'i',
        [$nextNum]
    );
    if (!$candidates) return null;

    usort($candidates, static function (array $a, array $b) use ($fromSessId, $fromEnd): int {
        $score = static function (array $row) use ($fromSessId, $fromEnd): int {
            $s = 0;
            $rStart = !empty($row['start_date']) ? substr((string)$row['start_date'], 0, 10) : null;
            // Strongly prefer a semester whose start_date is on/after the completed semester's end_date
            if ($fromEnd && $rStart && $rStart >= $fromEnd) $s += 100;
            // Prefer current/active session or same session when dates are sequential
            if ((int)($row['sess_current'] ?? 0) === 1) $s += 20;
            if ((int)($row['session_id'] ?? 0) === $fromSessId) $s += 10;
            if (!empty($row['is_current'])) $s += 5;
            return $s;
        };
        $diff = $score($b) <=> $score($a);
        if ($diff !== 0) return $diff;
        return strcmp((string)($a['start_date'] ?? ''), (string)($b['start_date'] ?? '')) ?: ((int)$a['id'] <=> (int)$b['id']);
    });

    return qc_enrich_semester($candidates[0]);
}

/**
 * Automatically promotes eligible students from completed semesters when the next semester's start date has arrived.
 */
function qc_run_automatic_promotions(mysqli $conn, bool $force = false): int
{
    static $ran = false;
    if ($ran && !$force) return 0;
    $ran = true;

    try {
        if (!table_exists($conn, 'promotion_rules') || !table_exists($conn, 'semester_progression_history')) {
            return 0;
        }
        $rules = qc_get_promotion_rules($conn);
        if ((int)$rules['auto_promotion_enabled'] !== 1) {
            return 0;
        }

        // Always repair any student missing semester_id / session_id before evaluating promotions
        if (function_exists('qc_sync_student_semester_links')) {
            qc_sync_student_semester_links($conn);
        }

        $today = qc_academic_today($conn);
        $semesters = qc_get_all_semesters($conn);
        $promotedCount = 0;

        foreach ($semesters as $fromSem) {
            if ($fromSem['effective_status'] !== 'completed') {
                continue;
            }
            if (in_array($fromSem['manual_status'] ?? 'auto', ['inactive', 'archived'], true)) {
                continue;
            }

            $fromSemId = (int)$fromSem['id'];
            $isFinalSem = ((int)$fromSem['number'] >= 6);
            $nextSem = $isFinalSem ? null : qc_find_next_semester($conn, $fromSem);

            if (!$isFinalSem) {
                if (!$nextSem) continue;
                if (in_array($nextSem['manual_status'] ?? 'auto', ['inactive', 'archived'], true)) {
                    continue;
                }
            } elseif ((int)$rules['auto_graduate_final_semester'] !== 1) {
                continue;
            }

            $students = db_all(
                $conn,
                'SELECT id, name, semester_id, session_id, class, account_status, progression_status
                 FROM users
                 WHERE role_id = 3 AND semester_id = ? AND account_status = "approved"',
                'i',
                [$fromSemId]
            );

            foreach ($students as $stu) {
                if (!qc_is_student_eligible_for_promotion($conn, $stu, $rules)) {
                    continue;
                }
                $sid = (int)$stu['id'];
                if ((int)$rules['require_admin_approval'] === 1) {
                    if ($stu['progression_status'] !== 'eligible_for_promotion') {
                        db_exec($conn, 'UPDATE users SET progression_status = "eligible_for_promotion" WHERE id = ?', 'i', [$sid]);
                        db_exec($conn, 'UPDATE student_semester_enrollments SET progression_status = "eligible_for_promotion" WHERE student_id = ? AND status = "active"', 'i', [$sid]);
                    }
                    continue;
                }

                $toSemId = $nextSem ? (int)$nextSem['id'] : null;
                $dup = db_one(
                    $conn,
                    'SELECT id FROM semester_progression_history
                     WHERE student_id = ? AND from_semester_id = ? AND (to_semester_id <=> ?) AND promotion_type IN ("automatic","graduation") AND is_reversed = 0
                     LIMIT 1',
                    'iii',
                    [$sid, $fromSemId, $toSemId]
                );
                if ($dup) continue;

                $conn->begin_transaction();
                try {
                    $locked = db_one($conn, 'SELECT id, name, semester_id, session_id, progression_status FROM users WHERE id = ? FOR UPDATE', 'i', [$sid]);
                    if (!$locked || (int)$locked['semester_id'] !== $fromSemId || in_array($locked['progression_status'], ['detained', 'repeating', 'graduation_completed', 'inactive'], true)) {
                        $conn->rollback();
                        continue;
                    }

                    $fromSessId = $locked['session_id'] ? (int)$locked['session_id'] : null;
                    $fromStatus = (string)$locked['progression_status'];

                    if ($isFinalSem) {
                        db_exec($conn, 'UPDATE student_semester_enrollments SET status = "completed", effective_to = ?, progression_status = "graduation_completed" WHERE student_id = ? AND status = "active"', 'si', [$today, $sid]);
                        db_exec($conn, 'UPDATE users SET progression_status = "graduation_completed" WHERE id = ?', 'i', [$sid]);
                        db_exec(
                            $conn,
                            'INSERT INTO semester_progression_history (student_id, from_session_id, to_session_id, from_semester_id, to_semester_id, from_status, to_status, promotion_type, reason)
                             VALUES (?, ?, ?, ?, NULL, ?, "graduation_completed", "graduation", "Automatic graduation on final semester completion")',
                            'iiiis',
                            [$sid, $fromSessId, $fromSessId, $fromSemId, $fromStatus]
                        );
                    } else {
                        $toSessId = (int)($nextSem['session_id'] ?? $fromSessId ?: 0) ?: $fromSessId;
                        $classLabel = qc_semester_class_label($conn, $nextSem);
                        db_exec($conn, 'UPDATE student_semester_enrollments SET status = "completed", effective_to = ?, progression_status = "promoted" WHERE student_id = ? AND status = "active"', 'si', [$today, $sid]);
                        db_exec(
                            $conn,
                            'INSERT INTO student_semester_enrollments (student_id, session_id, semester_id, status, effective_from, progression_status, enrolled_at)
                             VALUES (?, ?, ?, "active", ?, "promoted", NOW())
                             ON DUPLICATE KEY UPDATE status = "active", effective_from = VALUES(effective_from), effective_to = NULL, progression_status = "promoted", enrolled_at = NOW()',
                            'iiis',
                            [$sid, $toSessId, $toSemId, $today]
                        );
                        db_exec($conn, 'UPDATE users SET semester_id = ?, session_id = ?, class = ?, progression_status = "promoted" WHERE id = ?', 'iisi', [$toSemId, $toSessId, $classLabel, $sid]);
                        db_exec(
                            $conn,
                            'INSERT INTO semester_progression_history (student_id, from_session_id, to_session_id, from_semester_id, to_semester_id, from_status, to_status, promotion_type, reason)
                             VALUES (?, ?, ?, ?, ?, ?, "promoted", "automatic", "Automatic promotion on semester completion")',
                            'iiiiis',
                            [$sid, $fromSessId, $toSessId, $fromSemId, $toSemId, $fromStatus]
                        );
                    }
                    $conn->commit();
                    if ($isFinalSem) {
                        require_once __DIR__ . '/graduation_report.php';
                        qc_send_graduation_report_email($conn, $sid, 'Automatic graduation on final semester completion');
                    }
                    $promotedCount++;
                } catch (Throwable $e) {
                    $conn->rollback();
                }
            }
        }
        return $promotedCount;
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Manually promotes or re-promotes (after detention) one or multiple students inside a transaction.
 */
function qc_manual_promote_students(mysqli $conn, array $studentIds, int $toSessionId, int $toSemesterId, int $actorId, string $reason = '', bool $isAdmin = false): int
{
    $rules = qc_get_promotion_rules($conn);
    if (!$isAdmin && (int)$rules['allow_teacher_manual_promotion'] !== 1) {
        throw new InvalidArgumentException('Manual semester promotion is currently restricted to Administrators.');
    }
    $studentIds = array_values(array_unique(array_filter(array_map('intval', $studentIds), static fn($v) => $v > 0)));
    if (!$studentIds) throw new InvalidArgumentException('Select at least one student.');

    $toSem = qc_get_semester($conn, $toSemesterId);
    $toSess = db_one($conn, 'SELECT * FROM academic_sessions WHERE id = ?', 'i', [$toSessionId]);
    if (!$toSem || !$toSess) throw new InvalidArgumentException('Select a valid destination academic session and semester.');

    $today = qc_academic_today($conn);
    $classLabel = qc_semester_class_label($conn, $toSem);
    $reasonClean = mb_substr(trim($reason), 0, 255);
    $count = 0;

    $conn->begin_transaction();
    try {
        foreach ($studentIds as $sid) {
            $stu = db_one($conn, 'SELECT id, name, semester_id, session_id, progression_status FROM users WHERE id = ? AND role_id = 3 FOR UPDATE', 'i', [$sid]);
            if (!$stu) continue;

            $fromStatus = (string)($stu['progression_status'] ?? 'active');
            $isDetained = in_array($fromStatus, ['detained', 'repeating'], true);
            if ($isDetained && !$isAdmin && (int)$rules['allow_teacher_repromotion'] !== 1) {
                throw new InvalidArgumentException("Student {$stu['name']} is detained/repeating; only an Administrator may approve re-promotion.");
            }

            $fromSemId = $stu['semester_id'] ? (int)$stu['semester_id'] : null;
            $fromSessId = $stu['session_id'] ? (int)$stu['session_id'] : null;
            if ($fromSemId === $toSemesterId && $fromSessId === $toSessionId && !$isDetained) {
                continue;
            }

            $promType = $isDetained ? 're_promotion' : 'manual';
            db_exec($conn, 'UPDATE student_semester_enrollments SET status = "transferred", effective_to = ?, progression_status = "promoted" WHERE student_id = ? AND status = "active"', 'si', [$today, $sid]);
            db_exec(
                $conn,
                'INSERT INTO student_semester_enrollments (student_id, session_id, semester_id, status, effective_from, progression_status, enrolled_by, enrolled_at)
                 VALUES (?, ?, ?, "active", ?, "promoted", ?, NOW())
                 ON DUPLICATE KEY UPDATE status = "active", effective_from = VALUES(effective_from), effective_to = NULL, progression_status = "promoted", enrolled_by = VALUES(enrolled_by), enrolled_at = NOW()',
                'iiisi',
                [$sid, $toSessionId, $toSemesterId, $today, $actorId]
            );
            db_exec($conn, 'UPDATE users SET semester_id = ?, session_id = ?, class = ?, progression_status = "promoted" WHERE id = ?', 'iisi', [$toSemesterId, $toSessionId, $classLabel, $sid]);
            db_exec(
                $conn,
                'INSERT INTO semester_progression_history (student_id, from_session_id, to_session_id, from_semester_id, to_semester_id, from_status, to_status, promotion_type, reason, changed_by, approved_by)
                 VALUES (?, ?, ?, ?, ?, ?, "promoted", ?, ?, ?, ?)',
                'iiiiisssii',
                [$sid, $fromSessId, $toSessionId, $fromSemId, $toSemesterId, $fromStatus, $promType, ($reasonClean !== '' ? $reasonClean : null), $actorId, $actorId]
            );
            audit_log($conn, 'STUDENT_PROMOTED_MANUAL', $actorId, 'user', $sid, "Promoted {$stu['name']} to {$toSem['name']} ($promType)");
            $count++;
        }
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }

    return $count;
}

/**
 * Marks a student as Detained or Repeating in their current semester without deleting any records.
 */
function qc_detain_student(mysqli $conn, int $studentId, int $actorId, string $detainStatus, string $reason, int $approvedBy): void
{
    if (!in_array($detainStatus, ['detained', 'repeating'], true)) {
        throw new InvalidArgumentException('Invalid detention status.');
    }
    $reasonClean = mb_substr(trim($reason), 0, 255);
    if ($reasonClean === '') throw new InvalidArgumentException('Provide a reason for detention.');

    $conn->begin_transaction();
    try {
        $stu = db_one($conn, 'SELECT id, name, semester_id, session_id, progression_status FROM users WHERE id = ? AND role_id = 3 FOR UPDATE', 'i', [$studentId]);
        if (!$stu) throw new InvalidArgumentException('Student not found.');

        $semId = $stu['semester_id'] ? (int)$stu['semester_id'] : null;
        $sessId = $stu['session_id'] ? (int)$stu['session_id'] : null;
        $fromStatus = (string)($stu['progression_status'] ?? 'active');

        db_exec($conn, 'UPDATE users SET progression_status = ? WHERE id = ?', 'si', [$detainStatus, $studentId]);
        db_exec($conn, 'UPDATE student_semester_enrollments SET progression_status = ? WHERE student_id = ? AND status = "active"', 'si', [$detainStatus, $studentId]);
        db_exec(
            $conn,
            'INSERT INTO semester_progression_history (student_id, from_session_id, to_session_id, from_semester_id, to_semester_id, from_status, to_status, promotion_type, reason, changed_by, approved_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, "detention", ?, ?, ?)',
            'iiiiisssii',
            [$studentId, $sessId, $sessId, $semId, $semId, $fromStatus, $detainStatus, $reasonClean, $actorId, $approvedBy]
        );
        audit_log($conn, 'STUDENT_DETAINED', $approvedBy, 'user', $studentId, "Marked {$stu['name']} as $detainStatus: $reasonClean");
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/**
 * Marks final-semester students as Graduation Completed.
 */
function qc_graduate_students(mysqli $conn, array $studentIds, int $actorId, string $reason = ''): int
{
    $studentIds = array_values(array_unique(array_filter(array_map('intval', $studentIds), static fn($v) => $v > 0)));
    if (!$studentIds) throw new InvalidArgumentException('Select at least one student.');
    $today = qc_academic_today($conn);
    $reasonClean = mb_substr(trim($reason), 0, 255) ?: 'Graduation completed';
    $count = 0;
    $graduatedIds = [];

    $conn->begin_transaction();
    try {
        foreach ($studentIds as $sid) {
            $stu = db_one($conn, 'SELECT id, name, semester_id, session_id, progression_status FROM users WHERE id = ? AND role_id = 3 FOR UPDATE', 'i', [$sid]);
            if (!$stu || $stu['progression_status'] === 'graduation_completed') continue;
            $semId = $stu['semester_id'] ? (int)$stu['semester_id'] : null;
            $sessId = $stu['session_id'] ? (int)$stu['session_id'] : null;
            db_exec($conn, 'UPDATE student_semester_enrollments SET status = "completed", effective_to = ?, progression_status = "graduation_completed" WHERE student_id = ? AND status = "active"', 'si', [$today, $sid]);
            db_exec($conn, 'UPDATE users SET progression_status = "graduation_completed" WHERE id = ?', 'i', [$sid]);
            db_exec(
                $conn,
                'INSERT INTO semester_progression_history (student_id, from_session_id, to_session_id, from_semester_id, to_semester_id, from_status, to_status, promotion_type, reason, changed_by, approved_by)
                 VALUES (?, ?, ?, ?, NULL, ?, "graduation_completed", "graduation", ?, ?, ?)',
                'iiiissii',
                [$sid, $sessId, $sessId, $semId, $stu['progression_status'], $reasonClean, $actorId, $actorId]
            );
            audit_log($conn, 'STUDENT_GRADUATED', $actorId, 'user', $sid, "Marked {$stu['name']} as Graduation Completed");
            $graduatedIds[] = $sid;
            $count++;
        }
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }

    if ($graduatedIds) {
        require_once __DIR__ . '/graduation_report.php';
        foreach ($graduatedIds as $gid) {
            qc_send_graduation_report_email($conn, $gid, $reasonClean);
        }
    }
    return $count;
}

/**
 * Controlled Admin reversal of an incorrect progression history record.
 */
function qc_reverse_progression(mysqli $conn, int $historyId, int $adminId, string $reason = ''): void
{
    $reasonClean = mb_substr(trim($reason), 0, 255) ?: 'Reversed by Administrator';
    $conn->begin_transaction();
    try {
        $h = db_one($conn, 'SELECT * FROM semester_progression_history WHERE id = ? AND is_reversed = 0 FOR UPDATE', 'i', [$historyId]);
        if (!$h) throw new InvalidArgumentException('Progression record not found or already reversed.');
        if ($h['promotion_type'] === 'reversal') throw new InvalidArgumentException('Cannot reverse a reversal entry.');

        $sid = (int)$h['student_id'];
        $stu = db_one($conn, 'SELECT id, name, semester_id, session_id, progression_status FROM users WHERE id = ? FOR UPDATE', 'i', [$sid]);
        if (!$stu) throw new InvalidArgumentException('Student not found.');

        $restoreSemId = $h['from_semester_id'] ? (int)$h['from_semester_id'] : null;
        $restoreSessId = $h['from_session_id'] ? (int)$h['from_session_id'] : null;
        $restoreStatus = (string)$h['from_status'];
        $restoreSem = $restoreSemId ? qc_get_semester($conn, $restoreSemId) : null;
        $restoreClass = $restoreSem ? qc_semester_class_label($conn, $restoreSem) : null;

        db_exec($conn, 'UPDATE student_semester_enrollments SET status = "transferred", effective_to = CURDATE() WHERE student_id = ? AND status = "active"', 'i', [$sid]);
        if ($restoreSemId && $restoreSessId) {
            db_exec(
                $conn,
                'INSERT INTO student_semester_enrollments (student_id, session_id, semester_id, status, progression_status, enrolled_by, enrolled_at)
                 VALUES (?, ?, ?, "active", ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE status = "active", effective_to = NULL, progression_status = VALUES(progression_status)',
                'iiisi',
                [$sid, $restoreSessId, $restoreSemId, $restoreStatus, $adminId]
            );
        }
        db_exec(
            $conn,
            'UPDATE users SET semester_id = ?, session_id = ?, class = COALESCE(?, class), progression_status = ? WHERE id = ?',
            'iissi',
            [$restoreSemId, $restoreSessId, $restoreClass, $restoreStatus, $sid]
        );
        db_exec($conn, 'UPDATE semester_progression_history SET is_reversed = 1, reversed_by = ?, reversed_at = NOW() WHERE id = ?', 'ii', [$adminId, $historyId]);
        db_exec(
            $conn,
            'INSERT INTO semester_progression_history (student_id, from_session_id, to_session_id, from_semester_id, to_semester_id, from_status, to_status, promotion_type, reason, changed_by, approved_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, "reversal", ?, ?, ?)',
            'iiiiisssii',
            [$sid, $stu['session_id'], $restoreSessId, $stu['semester_id'], $restoreSemId, $stu['progression_status'], $restoreStatus, $reasonClean, $adminId, $adminId]
        );
        audit_log($conn, 'PROGRESSION_REVERSED', $adminId, 'semester_progression_history', $historyId, "Reversed progression #$historyId for {$stu['name']}: $reasonClean");
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}
