<?php
/**
 * QuizCraft - Super Admin: Unified Academic Calendar, Auto-Promotion & Student Semester CRUD
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/quiz_access.php';
require_once __DIR__ . '/../includes/graduation_report.php';
require_admin();

$adminId = (int)(current_user()['id'] ?? 0);

// Ensure every student has valid semester_id / session_id links matching their class
qc_sync_student_semester_links($conn);

// Download full academic report PDF for an individual student
if (isset($_GET['download_student_pdf'])) {
    $dlStudentId = (int)$_GET['download_student_pdf'];
    $built = qc_build_student_academic_pdf($conn, $dlStudentId);
    if (!empty($built['ok'])) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $built['filename'] . '"');
        header('Content-Length: ' . strlen($built['pdf_bytes']));
        echo $built['pdf_bytes'];
        exit;
    }
    set_flash('danger', $built['error'] ?? 'Could not generate student PDF report.');
    redirect(base_url('superadmin/academic_sessions.php'));
}

// Download archived session PDF report
if (isset($_GET['download_pdf'])) {
    $dlSid = (int)$_GET['download_pdf'];
    $sessRow = db_one($conn, 'SELECT * FROM academic_sessions WHERE id = ?', 'i', [$dlSid]);
    if (!$sessRow) {
        set_flash('danger', 'Academic session not found.');
        redirect(base_url('superadmin/academic_sessions.php'));
    }
    $rel = (string)($sessRow['archive_pdf_path'] ?? '');
    $full = $rel !== '' ? qc_private_storage_root() . '/' . ltrim($rel, '/') : '';
    if ($full === '' || !is_file($full)) {
        $rel = qc_generate_session_archive_pdf($conn, $dlSid);
        $full = qc_private_storage_root() . '/' . ltrim((string)$rel, '/');
    }
    if (is_file($full)) {
        $safeYear = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string)($sessRow['academic_year'] ?: $dlSid));
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="QuizCraft_Academic_Archive_' . $safeYear . '.pdf"');
        header('Content-Length: ' . filesize($full));
        readfile($full);
        exit;
    }
    set_flash('danger', 'Unable to read or generate PDF archive.');
    redirect(base_url('superadmin/academic_sessions.php'));
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $redirectQs = '';
    if (!empty($_POST['keep_sem'])) {
        $redirectQs = '?sem=' . (int)$_POST['keep_sem'] . '#students-panel';
    }

    // --- 1. Save Automatic Semester Promotion Rules & Run Immediately ---
    if ($action === 'save_auto_rules') {
        $autoOn = !empty($_POST['auto_promotion_enabled']) ? 1 : 0;
        $minPct = max(0, min(100, (float)($_POST['min_pass_percentage'] ?? 0)));
        $autoGrad = !empty($_POST['auto_graduate_final_semester']) ? 1 : 0;
        db_exec(
            $conn,
            'UPDATE promotion_rules SET auto_promotion_enabled = ?, require_admin_approval = 0, min_pass_percentage = ?, auto_graduate_final_semester = ?, updated_by = ? WHERE id = 1',
            'idii',
            [$autoOn, $minPct, $autoGrad, $adminId]
        );
        $moved = 0;
        if ($autoOn === 1) {
            $moved = qc_run_automatic_promotions($conn, true);
        }
        audit_log($conn, 'AUTO_PROMOTION_RULES_UPDATED', $adminId, 'promotion_rules', 1, "Auto=$autoOn, MinPct=$minPct, Grad=$autoGrad, PromotedNow=$moved");
        set_flash('success', $autoOn
            ? "Auto-promotion saved (Min Score: {$minPct}%). Checked all semesters — {$moved} student(s) automatically updated."
            : 'Automatic semester promotion paused.');
        redirect(base_url('superadmin/academic_sessions.php'));
    }

    // --- 2. Test Date Simulator (Runs Auto-Promotion Immediately!) ---
    if ($action === 'set_test_date') {
        $testDate = trim($_POST['test_date'] ?? '');
        if ($testDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $testDate)) {
            db_exec($conn, 'UPDATE academic_sessions SET test_date = ?', 's', [$testDate]);
            qc_sync_semester_statuses($conn);
            $moved = qc_run_automatic_promotions($conn, true);
            audit_log($conn, 'ACADEMIC_TEST_DATE_SET', $adminId, 'academic_session', 0, "Test date $testDate; promoted=$moved");
            set_flash('info', "Simulated date set to $testDate. Automatic check promoted {$moved} eligible student(s).");
        } else {
            set_flash('danger', 'Please select a valid date.');
        }
        redirect(base_url('superadmin/academic_sessions.php'));
    }

    if ($action === 'reset_test_date') {
        db_exec($conn, 'UPDATE academic_sessions SET test_date = NULL');
        qc_sync_semester_statuses($conn);
        audit_log($conn, 'ACADEMIC_TEST_DATE_RESET', $adminId, 'academic_session', 0, 'Reset simulated test date');
        set_flash('success', 'Reset to live server date (' . date('d M Y') . ').');
        redirect(base_url('superadmin/academic_sessions.php'));
    }

    // --- 3. Start New Academic Year (Auto PDF Archive + Reuse Sems 1..6 + Optional Student Auto-Advance) ---
    if ($action === 'start_new_calendar') {
        $name = clean_input($_POST['name'] ?? '');
        $year = clean_input($_POST['academic_year'] ?? '');
        $start = trim($_POST['start_date'] ?? '');
        $end = trim($_POST['end_date'] ?? '');

        if ($name === '' || $year === '' || !$start || !$end || $start > $end) {
            set_flash('danger', 'Please enter a valid calendar name, academic year, and start/end dates.');
            redirect(base_url('superadmin/academic_sessions.php'));
        }

        $oldCurrent = qc_get_current_session($conn);
        $oldPdfMsg = '';
        if ($oldCurrent) {
            try {
                qc_generate_session_archive_pdf($conn, (int)$oldCurrent['id']);
                $oldPdfMsg = ' Old calendar archived with PDF report.';
            } catch (Throwable $pdfErr) {
                error_log('Archive PDF error: ' . $pdfErr->getMessage());
            }
        }

        $conn->begin_transaction();
        try {
            if ($oldCurrent) {
                db_exec($conn, 'UPDATE academic_sessions SET is_current = 0, status = "archived", archived_at = NOW() WHERE id = ?', 'i', [(int)$oldCurrent['id']]);
            } else {
                db_exec($conn, 'UPDATE academic_sessions SET is_current = 0');
            }

            $newStatus = qc_compute_session_status(['start_date' => $start, 'end_date' => $end]);
            $newSid = db_exec(
                $conn,
                'INSERT INTO academic_sessions (name, academic_year, start_date, end_date, is_current, status) VALUES (?, ?, ?, ?, 1, ?)',
                'sssss',
                [$name, $year, $start, $end, $newStatus]
            );

            $startTs = strtotime($start);
            $endTs = strtotime($end);
            $midTs = (int)floor(($startTs + $endTs) / 2);
            $midEnd = date('Y-m-d', $midTs);
            $midNext = date('Y-m-d', min($endTs, $midTs + 86400));

            for ($num = 1; $num <= 6; $num++) {
                $isOdd = ($num % 2 === 1);
                $sDate = $isOdd ? $start : $midNext;
                $eDate = $isOdd ? $midEnd : $end;
                $calc = qc_compute_semester_status(['start_date' => $sDate, 'end_date' => $eDate, 'manual_status' => 'auto']);
                $dbSt = $calc['effective_status'] === 'active' ? 'active' : 'inactive';

                $existingSem = db_one($conn, 'SELECT id FROM semesters WHERE number = ? ORDER BY id ASC LIMIT 1', 'i', [$num]);
                if ($existingSem) {
                    db_exec(
                        $conn,
                        'UPDATE semesters SET session_id = ?, start_date = ?, end_date = ?, status = ?, manual_status = "auto" WHERE id = ?',
                        'isssi',
                        [$newSid, $sDate, $eDate, $dbSt, (int)$existingSem['id']]
                    );
                } else {
                    db_exec(
                        $conn,
                        'INSERT INTO semesters (session_id, name, number, start_date, end_date, is_current, status, manual_status) VALUES (?, ?, ?, ?, ?, ?, ?, "auto")',
                        'isissis',
                        [$newSid, 'Semester ' . $num, $num, $sDate, $eDate, $num === 1 ? 1 : 0, $dbSt]
                    );
                }
            }

            audit_log($conn, 'NEW_ACADEMIC_CALENDAR_STARTED', $adminId, 'academic_session', $newSid, "Started $name ($year); reused Semesters 1-6");
            $conn->commit();
            $stuShuffleMsg = '';
            if (!empty($_POST['auto_shuffle_students'])) {
                $shufRes = qc_auto_shuffle_students_to_next_semester($conn, $adminId, (int)$newSid, true, "New Academic Year $year");
                $stuShuffleMsg = " Auto-shuffled {$shufRes['promoted']} student(s) (+1 sem) and graduated {$shufRes['graduated']}.";
            }
            set_flash('success', "Started new academic calendar \"$name\" and updated Semesters 1–6.$oldPdfMsg$stuShuffleMsg");
        } catch (Throwable $e) {
            $conn->rollback();
            set_flash('danger', 'Could not start new academic calendar (ensure name & year are unique).');
        }
        redirect(base_url('superadmin/academic_sessions.php'));
    }

    // --- 4. Advance All Students (+1 Sem) ---
    if ($action === 'auto_shuffle_students_now') {
        $currSess = qc_get_current_session($conn);
        $res = qc_auto_shuffle_students_to_next_semester($conn, $adminId, $currSess ? (int)$currSess['id'] : null, true, 'Academic Calendar Student Shuffle');
        set_flash('success', "All eligible students advanced: {$res['promoted']} promoted (+1 semester), {$res['graduated']} graduated, {$res['skipped']} skipped.");
        redirect(base_url('superadmin/academic_sessions.php'));
    }

    // --- 5. Advance Single Semester -> Next ---
    if ($action === 'advance_single_semester') {
        $fromSemId = (int)($_POST['from_semester_id'] ?? 0);
        $fromSem = $fromSemId > 0 ? qc_get_semester($conn, $fromSemId) : null;
        if (!$fromSem) {
            set_flash('danger', 'Semester not found.');
        } else {
            $fromNum = (int)$fromSem['number'];
            $stuRows = db_all($conn, 'SELECT id, name, progression_status FROM users WHERE role_id = 3 AND account_status = "approved" AND semester_id = ?', 'i', [$fromSemId]);
            $moved = 0; $grad = 0;
            if ($fromNum >= 6) {
                $gradIds = [];
                foreach ($stuRows as $sr) {
                    if (in_array($sr['progression_status'], ['detained', 'repeating', 'graduation_completed'], true)) continue;
                    $gradIds[] = (int)$sr['id'];
                }
                if ($gradIds) {
                    $grad = qc_graduate_students($conn, $gradIds, $adminId, "Graduated from {$fromSem['name']}");
                }
                set_flash('success', "Graduated {$grad} Semester 6 student(s) and sent their Full Academic Report PDFs to their emails. View them in Pass-Out / Alumni.");
            } else {
                $nextSem = qc_find_next_semester($conn, $fromSem);
                if (!$nextSem) {
                    set_flash('danger', 'No destination semester found for ' . $fromSem['name'] . '.');
                } else {
                    $ids = [];
                    foreach ($stuRows as $sr) {
                        if (!in_array($sr['progression_status'], ['detained', 'repeating', 'graduation_completed'], true)) {
                            $ids[] = (int)$sr['id'];
                        }
                    }
                    if ($ids) {
                        $destSessId = (int)($nextSem['session_id'] ?: $fromSem['session_id']);
                        $moved = qc_transfer_students_semester($conn, $ids, $destSessId, (int)$nextSem['id'], $adminId, "Advanced from {$fromSem['name']} to {$nextSem['name']}");
                        foreach ($ids as $idMoved) {
                            db_exec($conn, 'UPDATE users SET progression_status = "promoted" WHERE id = ?', 'i', [$idMoved]);
                        }
                    }
                    set_flash('success', "Advanced {$moved} student(s) from {$fromSem['name']} to {$nextSem['name']}.");
                }
            }
        }
        redirect(base_url('superadmin/academic_sessions.php'));
    }

    // --- 6. Update Current Calendar Dates ---
    if ($action === 'update_current_calendar') {
        $sid = (int)($_POST['session_id'] ?? 0);
        $name = clean_input($_POST['name'] ?? '');
        $year = clean_input($_POST['academic_year'] ?? '');
        $start = trim($_POST['start_date'] ?? '');
        $end = trim($_POST['end_date'] ?? '');
        $syncSems = !empty($_POST['sync_semester_dates']);

        if ($sid <= 0 || $name === '' || $year === '' || !$start || !$end || $start > $end) {
            set_flash('danger', 'Provide valid academic calendar details and dates.');
        } else {
            $conn->begin_transaction();
            try {
                $status = qc_compute_session_status(['start_date' => $start, 'end_date' => $end]);
                db_exec($conn, 'UPDATE academic_sessions SET name = ?, academic_year = ?, start_date = ?, end_date = ?, status = ? WHERE id = ?', 'sssssi', [$name, $year, $start, $end, $status, $sid]);
                if ($syncSems) {
                    $startTs = strtotime($start);
                    $endTs = strtotime($end);
                    $midTs = (int)floor(($startTs + $endTs) / 2);
                    $midEnd = date('Y-m-d', $midTs);
                    $midNext = date('Y-m-d', min($endTs, $midTs + 86400));
                    foreach (db_all($conn, 'SELECT id, number, manual_status FROM semesters WHERE session_id = ?', 'i', [$sid]) as $sr) {
                        $sDate = ((int)$sr['number'] % 2 === 1) ? $start : $midNext;
                        $eDate = ((int)$sr['number'] % 2 === 1) ? $midEnd : $end;
                        $calc = qc_compute_semester_status(['start_date' => $sDate, 'end_date' => $eDate, 'manual_status' => $sr['manual_status']]);
                        $dbSt = $calc['effective_status'] === 'active' ? 'active' : 'inactive';
                        db_exec($conn, 'UPDATE semesters SET start_date = ?, end_date = ?, status = ? WHERE id = ?', 'sssi', [$sDate, $eDate, $dbSt, (int)$sr['id']]);
                    }
                }
                audit_log($conn, 'SESSION_UPDATED', $adminId, 'academic_session', $sid, "Updated academic calendar $name ($year)");
                $conn->commit();
                $moved = qc_run_automatic_promotions($conn, true);
                set_flash('success', "Active academic calendar updated. Auto-promotion check moved {$moved} student(s).");
            } catch (Throwable $e) {
                $conn->rollback();
                set_flash('danger', 'Failed to update academic calendar.');
            }
        }
        redirect(base_url('superadmin/academic_sessions.php'));
    }

    // --- 7. Update Single Semester Dates/Status (CRUD Update) ---
    if ($action === 'update_semester') {
        $semId = (int)($_POST['semester_id'] ?? 0);
        $start = trim($_POST['start_date'] ?? '');
        $end = trim($_POST['end_date'] ?? '');
        $manualStatus = in_array($_POST['manual_status'] ?? 'auto', ['auto', 'active', 'inactive', 'archived'], true) ? $_POST['manual_status'] : 'auto';

        if ($semId <= 0 || !$start || !$end || $start > $end) {
            set_flash('danger', 'Provide valid semester start and end dates.');
        } else {
            $calc = qc_compute_semester_status(['start_date' => $start, 'end_date' => $end, 'manual_status' => $manualStatus]);
            $dbSt = $calc['effective_status'] === 'active' ? 'active' : 'inactive';
            db_exec($conn, 'UPDATE semesters SET start_date = ?, end_date = ?, status = ?, manual_status = ? WHERE id = ?', 'ssssi', [$start, $end, $dbSt, $manualStatus, $semId]);
            $moved = qc_run_automatic_promotions($conn, true);
            audit_log($conn, 'SEMESTER_UPDATED', $adminId, 'semester', $semId, "Updated dates $start to $end ($manualStatus); auto-moved=$moved");
            set_flash('success', "Semester schedule updated. Auto-promotion check moved {$moved} student(s).");
        }
        redirect(base_url('superadmin/academic_sessions.php'));
    }

    // --- 8. Student CRUD: Create Student ---
    if ($action === 'create_student') {
        $name = clean_input($_POST['name'] ?? '');
        $email = clean_input($_POST['email'] ?? '');
        $pass = (string)($_POST['password'] ?? '');
        $enrollment = trim((string)($_POST['enrollment_number'] ?? ''));
        $collegeId = (int)($_POST['college_id'] ?? 0);
        $deptId = (int)($_POST['department_id'] ?? 0);
        $semId = (int)($_POST['semester_id'] ?? 0);
        $mobile = mb_substr(preg_replace('/[^0-9+\-\s]/', '', trim((string)($_POST['mobile_number'] ?? ''))), 0, 20);

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
            set_flash('danger', 'Enter a valid name, email, and password (min 6 characters).');
        } elseif (db_one($conn, 'SELECT id FROM users WHERE email = ?', 's', [$email])) {
            set_flash('danger', 'A user with that email already exists.');
        } elseif ($enrollment !== '' && db_one($conn, 'SELECT user_id FROM user_profiles WHERE enrollment_number = ?', 's', [$enrollment])) {
            set_flash('danger', 'That enrollment number is already assigned.');
        } else {
            $semRow = $semId > 0 ? qc_get_semester($conn, $semId) : null;
            $classLabel = $semRow ? qc_semester_class_label($conn, $semRow) : 'Sem 1';
            $sessId = $semRow ? (int)($semRow['session_id'] ?? 0) : (int)(qc_get_current_session($conn)['id'] ?? 0);
            $newUid = db_exec(
                $conn,
                'INSERT INTO users (name, email, password, role, role_id, college_id, department_id, class, semester_id, session_id, account_status, progression_status, created_at)
                 VALUES (?, ?, ?, "user", 3, ?, ?, ?, ?, ?, "approved", "active", NOW())',
                'sssiisii',
                [$name, $email, password_hash($pass, PASSWORD_BCRYPT), $collegeId ?: null, $deptId ?: null, $classLabel, $semId ?: null, $sessId ?: null]
            );
            db_exec(
                $conn,
                'INSERT INTO user_profiles (user_id, enrollment_number, mobile_number) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE enrollment_number = VALUES(enrollment_number), mobile_number = VALUES(mobile_number)',
                'iss',
                [$newUid, $enrollment !== '' ? $enrollment : null, $mobile !== '' ? $mobile : null]
            );
            if ($semId > 0 && $sessId > 0) {
                qc_enroll_student_semester($conn, $newUid, $sessId, $semId, $adminId);
            }
            audit_log($conn, 'STUDENT_CREATED_CALENDAR', $adminId, 'user', $newUid, "Created student $name in $classLabel");
            set_flash('success', "Student \"$name\" created and enrolled in $classLabel.");
        }
        redirect(base_url('superadmin/academic_sessions.php' . $redirectQs));
    }

    // --- 9. Student CRUD: Update Student ---
    if ($action === 'update_student') {
        $sid = (int)($_POST['student_id'] ?? 0);
        $name = clean_input($_POST['name'] ?? '');
        $email = clean_input($_POST['email'] ?? '');
        $enrollment = trim((string)($_POST['enrollment_number'] ?? ''));
        $collegeId = (int)($_POST['college_id'] ?? 0);
        $deptId = (int)($_POST['department_id'] ?? 0);
        $semId = (int)($_POST['semester_id'] ?? 0);
        $progStatus = in_array($_POST['progression_status'] ?? '', ['active', 'eligible_for_promotion', 'promoted', 'detained', 'repeating', 'graduation_completed', 'inactive'], true) ? $_POST['progression_status'] : 'active';
        $accStatus = in_array($_POST['account_status'] ?? '', ['approved', 'pending', 'suspended', 'inactive'], true) ? $_POST['account_status'] : 'approved';
        $mobile = mb_substr(preg_replace('/[^0-9+\-\s]/', '', trim((string)($_POST['mobile_number'] ?? ''))), 0, 20);

        if ($sid <= 0 || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Please provide a valid name and email.');
        } elseif (db_one($conn, 'SELECT id FROM users WHERE email = ? AND id != ?', 'si', [$email, $sid])) {
            set_flash('danger', 'That email is already used by another account.');
        } elseif ($enrollment !== '' && db_one($conn, 'SELECT user_id FROM user_profiles WHERE enrollment_number = ? AND user_id != ?', 'si', [$enrollment, $sid])) {
            set_flash('danger', 'That enrollment number is already used by another student.');
        } else {
            $semRow = $semId > 0 ? qc_get_semester($conn, $semId) : null;
            $classLabel = $semRow ? qc_semester_class_label($conn, $semRow) : null;
            $sessId = $semRow ? (int)($semRow['session_id'] ?? 0) : null;
            db_exec(
                $conn,
                'UPDATE users SET name = ?, email = ?, college_id = ?, department_id = ?, semester_id = ?, session_id = ?, class = COALESCE(?, class), progression_status = ?, account_status = ? WHERE id = ? AND role_id = 3',
                'ssiiiisssi',
                [$name, $email, $collegeId ?: null, $deptId ?: null, $semId ?: null, $sessId ?: null, $classLabel, $progStatus, $accStatus, $sid]
            );
            db_exec(
                $conn,
                'INSERT INTO user_profiles (user_id, enrollment_number, mobile_number) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE enrollment_number = COALESCE(NULLIF(VALUES(enrollment_number), ""), enrollment_number), mobile_number = VALUES(mobile_number)',
                'iss',
                [$sid, $enrollment !== '' ? $enrollment : null, $mobile !== '' ? $mobile : null]
            );
            if ($semId > 0 && $sessId > 0) {
                db_exec($conn, 'UPDATE student_semester_enrollments SET status = "transferred" WHERE student_id = ? AND status = "active" AND semester_id != ?', 'ii', [$sid, $semId]);
                db_exec(
                    $conn,
                    'INSERT INTO student_semester_enrollments (student_id, session_id, semester_id, status, progression_status, enrolled_by, enrolled_at)
                     VALUES (?, ?, ?, "active", ?, ?, NOW())
                     ON DUPLICATE KEY UPDATE status = "active", progression_status = VALUES(progression_status), enrolled_by = VALUES(enrolled_by)',
                    'iiisi',
                    [$sid, $sessId, $semId, $progStatus, $adminId]
                );
            }
            audit_log($conn, 'STUDENT_UPDATED_CALENDAR', $adminId, 'user', $sid, "Updated student $name ($classLabel / $progStatus)");
            set_flash('success', "Updated student \"$name\" successfully.");
        }
        redirect(base_url('superadmin/academic_sessions.php' . $redirectQs));
    }

    // --- 10. Student CRUD: Quick Move +1 Semester ---
    if ($action === 'quick_promote_student') {
        $sid = (int)($_POST['student_id'] ?? 0);
        $stu = db_one($conn, 'SELECT id, name, semester_id, session_id FROM users WHERE id = ? AND role_id = 3', 'i', [$sid]);
        if ($stu && !empty($stu['semester_id'])) {
            $curSem = qc_get_semester($conn, (int)$stu['semester_id']);
            if ($curSem && (int)$curSem['number'] >= 6) {
                qc_graduate_students($conn, [$sid], $adminId, "Graduated from {$curSem['name']}");
                set_flash('success', "Graduated {$stu['name']} and emailed their Full Academic Report PDF! View them in Pass-Out / Alumni.");
            } elseif ($curSem) {
                $nextSem = qc_find_next_semester($conn, $curSem);
                if ($nextSem) {
                    $destSess = (int)($nextSem['session_id'] ?: $stu['session_id']);
                    qc_transfer_students_semester($conn, [$sid], $destSess, (int)$nextSem['id'], $adminId, 'Quick promote from Academic Calendar');
                    db_exec($conn, 'UPDATE users SET progression_status = "promoted" WHERE id = ?', 'i', [$sid]);
                    set_flash('success', "Moved {$stu['name']} from {$curSem['name']} to {$nextSem['name']}.");
                }
            }
        }
        redirect(base_url('superadmin/academic_sessions.php' . $redirectQs));
    }

    // --- 11. Student CRUD: Delete Student ---
    if ($action === 'delete_student') {
        $sid = (int)($_POST['student_id'] ?? 0);
        $stu = db_one($conn, 'SELECT id, name FROM users WHERE id = ? AND role_id = 3', 'i', [$sid]);
        if ($stu) {
            $rids = array_column(db_all($conn, 'SELECT id FROM results WHERE user_id = ?', 'i', [$sid]), 'id');
            if ($rids) {
                $ph = implode(',', array_fill(0, count($rids), '?'));
                db_exec($conn, "DELETE FROM answers WHERE result_id IN ($ph)", str_repeat('i', count($rids)), $rids);
                db_exec($conn, 'DELETE FROM results WHERE user_id = ?', 'i', [$sid]);
            }
            db_exec($conn, 'DELETE FROM student_semester_enrollments WHERE student_id = ?', 'i', [$sid]);
            db_exec($conn, 'DELETE FROM bookmarked_questions WHERE user_id = ?', 'i', [$sid]);
            db_exec($conn, 'DELETE FROM users WHERE id = ?', 'i', [$sid]);
            audit_log($conn, 'STUDENT_DELETED_CALENDAR', $adminId, 'user', $sid, 'Deleted student ' . $stu['name']);
            set_flash('success', 'Student "' . e($stu['name']) . '" deleted permanently.');
        }
        redirect(base_url('superadmin/academic_sessions.php' . $redirectQs));
    }

    // --- 12. Send Student Academic Report PDF Manually ---
    if ($action === 'email_student_pdf') {
        $sid = (int)($_POST['student_id'] ?? 0);
        $res = qc_send_graduation_report_email($conn, $sid);
        if (!empty($res['ok'])) {
            set_flash('success', 'Full Academic Report PDF emailed to the student successfully!');
        } else {
            set_flash('warning', 'PDF generated, but email could not be sent: ' . ($res['message'] ?? 'Check Email Settings.'));
        }
        redirect(base_url('superadmin/academic_sessions.php' . $redirectQs));
    }

    if ($action === 'regenerate_pdf') {
        $sid = (int)($_POST['session_id'] ?? 0);
        if ($sid > 0) {
            try {
                qc_generate_session_archive_pdf($conn, $sid);
                set_flash('success', 'Archive PDF regenerated successfully.');
            } catch (Throwable $e) {
                set_flash('danger', 'Could not generate PDF: ' . $e->getMessage());
            }
        }
        redirect(base_url('superadmin/academic_sessions.php'));
    }
}

$activeTestDate = qc_get_test_date($conn);
$effectiveToday = qc_academic_today($conn);
$currentSession = qc_get_current_session($conn);
$allSessions = qc_get_all_sessions($conn);
$archivedSessions = array_values(array_filter($allSessions, static fn($s) => ($s['status'] ?? '') === 'archived' || ($currentSession && (int)$s['id'] !== (int)$currentSession['id'])));
$promoRules = qc_get_promotion_rules($conn);

$allSemesters = qc_get_all_semesters($conn, $currentSession ? (int)$currentSession['id'] : null);
if (!$allSemesters) $allSemesters = qc_get_all_semesters($conn);

$semStuCounts = [];
foreach (db_all($conn, 'SELECT semester_id, COUNT(*) AS cnt FROM users WHERE role_id = 3 GROUP BY semester_id') as $sc) {
    $semStuCounts[(int)$sc['semester_id']] = (int)$sc['cnt'];
}

$colleges = db_all($conn, 'SELECT id, name FROM colleges WHERE status = "active" ORDER BY name');
$departments = db_all($conn, 'SELECT id, name, college_id FROM departments WHERE status = "active" ORDER BY name');

// Filter Student Directory
$filterSem = (int)($_GET['sem'] ?? 0);
$filterStatus = trim((string)($_GET['status'] ?? ''));
$search = trim((string)($_GET['q'] ?? ''));

$sWhere = ['u.role_id = 3'];
$sParams = [];
$sTypes = '';
if ($filterSem > 0) { $sWhere[] = 'u.semester_id = ?'; $sParams[] = $filterSem; $sTypes .= 'i'; }
if ($filterStatus !== '') { $sWhere[] = 'u.progression_status = ?'; $sParams[] = $filterStatus; $sTypes .= 's'; }
if ($search !== '') {
    $like = "%$search%";
    $sWhere[] = '(u.name LIKE ? OR u.email LIKE ? OR COALESCE(p.enrollment_number, "") LIKE ?)';
    $sParams[] = $like; $sParams[] = $like; $sParams[] = $like; $sTypes .= 'sss';
}
$studentsList = db_all(
    $conn,
    'SELECT u.id, u.name, u.email, u.class, u.semester_id, u.session_id, u.college_id, u.department_id,
            u.account_status, u.progression_status,
            s.name AS semester_name, s.number AS semester_number,
            c.name AS college_name, d.name AS department_name,
            p.enrollment_number, p.mobile_number, COALESCE(p.avatar, "default.png") AS avatar,
            (SELECT ROUND(AVG(r.percentage), 1) FROM results r WHERE r.user_id = u.id) AS avg_pct
     FROM users u
     LEFT JOIN semesters s ON s.id = u.semester_id
     LEFT JOIN colleges c ON c.id = u.college_id
     LEFT JOIN departments d ON d.id = u.department_id
     LEFT JOIN user_profiles p ON p.user_id = u.id
     WHERE ' . implode(' AND ', $sWhere) . '
     ORDER BY COALESCE(s.number, 99) ASC, u.name ASC',
    $sTypes,
    $sParams
);

$totalStudentsAll = array_sum($semStuCounts);
$graduatedCount = (int)db_scalar($conn, 'SELECT COUNT(*) FROM users WHERE role_id = 3 AND progression_status = "graduation_completed"');
$activeSemCount = 0;
foreach ($allSemesters as $smCheck) {
    if (($smCheck['effective_status'] ?? '') === 'active') $activeSemCount++;
}

// Auto-pick the active tab: open Students tab when filtering by sem / status / search
$requestedTab = $_GET['tab'] ?? '';
if (in_array($requestedTab, ['overview', 'students', 'archives'], true)) {
    $activeCalTab = $requestedTab;
} elseif ($filterSem > 0 || $filterStatus !== '' || $search !== '') {
    $activeCalTab = 'students';
} else {
    $activeCalTab = 'overview';
}

$page_title = 'Academic Year & Semesters';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
  <div class="qc-admin-wrap">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <main class="qc-admin-main">
      <!-- Hero Header -->
      <section class="qc-qstudio-hero mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
          <div>
            <div class="qc-qstudio-breadcrumb">
              <a href="<?= e(base_url('superadmin/index.php')) ?>"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a>
              <i class="bi bi-chevron-right opacity-50"></i>
              <span>Academic Year &amp; Semesters</span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
              <h1 class="qc-qstudio-title mb-0"><i class="bi bi-calendar-range text-amber me-2"></i>Academic Year &amp; Semesters</h1>
              <?php if ($activeTestDate): ?>
                <span class="qc-qstudio-chip is-warning"><i class="bi bi-clock-history"></i> Simulated: <?= e(date('d M Y', strtotime($effectiveToday))) ?></span>
              <?php else: ?>
                <span class="qc-qstudio-chip is-success"><i class="bi bi-calendar-check"></i> Today: <?= e(date('d M Y', strtotime($effectiveToday))) ?></span>
              <?php endif; ?>
            </div>
            <p class="text-muted small mb-0">
              <?php if ($currentSession): ?>
                Active Year: <strong><?= e($currentSession['name']) ?></strong> (<?= e(date('d M Y', strtotime($currentSession['start_date']))) ?> – <?= e(date('d M Y', strtotime($currentSession['end_date']))) ?>)
              <?php else: ?>
                Set up your academic year, manage Semesters 1–6, and promote or graduate students easily.
              <?php endif; ?>
            </p>
          </div>
          <div class="qc-qstudio-actions">
            <button type="button" class="btn qc-btn" data-bs-toggle="modal" data-bs-target="#addStudentModal">
              <i class="bi bi-person-plus-fill me-1"></i> Add Student
            </button>
            <form method="post" class="m-0" onsubmit="return confirm('Advance all eligible active students by +1 semester? Sem 6 students will graduate and receive their full academic PDF by email.');">
              <?= csrf_field() ?><input type="hidden" name="action" value="auto_shuffle_students_now">
              <button type="submit" class="btn qc-btn-ghost">
                <i class="bi bi-fast-forward-fill text-info me-1"></i> Promote All (+1 Sem)
              </button>
            </form>
            <button type="button" class="btn qc-btn-ghost" data-bs-toggle="modal" data-bs-target="#newCalendarModal">
              <i class="bi bi-calendar-plus text-amber me-1"></i> New Year
            </button>
          </div>
        </div>

        <!-- KPI Strip -->
        <div class="qc-qstudio-kpi-grid">
          <div class="qc-qstudio-kpi">
            <div class="qc-qstudio-kpi-icon is-teal"><i class="bi bi-people-fill"></i></div>
            <div>
              <div class="qc-qstudio-kpi-val"><?= $totalStudentsAll ?></div>
              <div class="qc-qstudio-kpi-label">Total Students</div>
            </div>
          </div>
          <div class="qc-qstudio-kpi">
            <div class="qc-qstudio-kpi-icon is-emerald"><i class="bi bi-layers-fill"></i></div>
            <div>
              <div class="qc-qstudio-kpi-val"><?= $activeSemCount ?> / <?= count($allSemesters) ?></div>
              <div class="qc-qstudio-kpi-label">Active Semesters</div>
            </div>
          </div>
          <a href="<?= e(base_url('superadmin/graduated_students.php')) ?>" class="qc-qstudio-kpi text-decoration-none">
            <div class="qc-qstudio-kpi-icon is-amber"><i class="bi bi-mortarboard-fill"></i></div>
            <div>
              <div class="qc-qstudio-kpi-val"><?= $graduatedCount ?></div>
              <div class="qc-qstudio-kpi-label">Pass-Out Alumni &rarr;</div>
            </div>
          </a>
          <div class="qc-qstudio-kpi">
            <div class="qc-qstudio-kpi-icon is-indigo"><i class="bi bi-archive-fill"></i></div>
            <div>
              <div class="qc-qstudio-kpi-val"><?= count($archivedSessions) ?></div>
              <div class="qc-qstudio-kpi-label">Archived Years</div>
            </div>
          </div>
        </div>
      </section>

      <?php if ($flash = get_flash()): ?>
        <div class="alert alert-<?= e($flash['type']) ?> border-0 shadow-sm mb-4 rounded-3">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>

      <!-- Simple 3-Step Quick Guide -->
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <div class="qc-qstudio-card p-3 h-100 d-flex align-items-start gap-3">
            <span class="qc-qstudio-qnum flex-shrink-0">1</span>
            <div class="small">
              <div class="fw-bold mb-1">Set Semester Dates</div>
              <span class="text-muted">Click <strong>Edit Dates</strong> on any semester (Sem 1–6) to control when each term starts and ends.</span>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="qc-qstudio-card p-3 h-100 d-flex align-items-start gap-3">
            <span class="qc-qstudio-qnum flex-shrink-0">2</span>
            <div class="small">
              <div class="fw-bold mb-1">Pick a Semester to View Students</div>
              <span class="text-muted">Click <strong>Students</strong> on any semester card to add, edit, move, or export that batch.</span>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="qc-qstudio-card p-3 h-100 d-flex align-items-start gap-3">
            <span class="qc-qstudio-qnum flex-shrink-0">3</span>
            <div class="small">
              <div class="fw-bold mb-1">Auto-Promote &amp; Graduate PDF</div>
              <span class="text-muted">Sem 6 graduates move to <strong>Pass-Out / Alumni</strong> and get their <strong>Full Academic Report PDF</strong> by email.</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Clean 3-Tab Navigation -->
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <ul class="nav qc-qstudio-tabs" id="academicTabs" role="tablist">
          <li class="nav-item" role="presentation">
            <button class="nav-link <?= $activeCalTab === 'overview' ? 'active' : '' ?>" id="acad-overview-tab" data-bs-toggle="pill" data-bs-target="#acad-overview" type="button" role="tab">
              <i class="bi bi-grid-1x2"></i> Semesters 1–6
              <span class="qc-tab-count"><?= count($allSemesters) ?></span>
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link <?= $activeCalTab === 'students' ? 'active' : '' ?>" id="acad-students-tab" data-bs-toggle="pill" data-bs-target="#acad-students" type="button" role="tab">
              <i class="bi bi-people"></i> Students
              <span class="qc-tab-count"><?= count($studentsList) ?></span>
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link <?= $activeCalTab === 'archives' ? 'active' : '' ?>" id="acad-archives-tab" data-bs-toggle="pill" data-bs-target="#acad-archives" type="button" role="tab">
              <i class="bi bi-archive"></i> Past Years &amp; PDFs
              <span class="qc-tab-count"><?= count($archivedSessions) ?></span>
            </button>
          </li>
        </ul>

        <a href="<?= e(base_url('superadmin/graduated_students.php')) ?>" class="btn btn-sm qc-btn-ghost">
          <i class="bi bi-mortarboard-fill text-amber me-1"></i> Open Pass-Out / Alumni (<?= $graduatedCount ?>)
        </a>
      </div>

      <div class="tab-content" id="academicTabContent">
        <!-- ===================== TAB 1: SEMESTERS & CALENDAR ===================== -->
        <div class="tab-pane fade <?= $activeCalTab === 'overview' ? 'show active' : '' ?>" id="acad-overview" role="tabpanel">
          <!-- Active Year + Auto Rules Row -->
          <div class="row g-4 mb-4">
            <div class="col-lg-6">
              <div class="qc-qstudio-card h-100">
                <div class="qc-qstudio-card-head">
                  <h5 class="qc-qstudio-card-title">
                    <span class="qc-qstudio-card-icon"><i class="bi bi-calendar-check"></i></span>
                    Current Academic Year
                  </h5>
                  <?php if ($currentSession): ?>
                    <span class="qc-qstudio-chip is-success"><?= e(ucfirst($currentSession['status'])) ?></span>
                  <?php endif; ?>
                </div>
                <?php if ($currentSession): ?>
                  <h4 class="fw-bold mb-1"><?= e($currentSession['name']) ?></h4>
                  <p class="small text-muted mb-3">
                    Academic Year <strong><?= e($currentSession['academic_year']) ?></strong> &middot;
                    <?= e(date('d M Y', strtotime($currentSession['start_date']))) ?> to <?= e(date('d M Y', strtotime($currentSession['end_date']))) ?>
                  </p>
                  <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm qc-btn" data-bs-toggle="modal" data-bs-target="#editCurrentModal">
                      <i class="bi bi-pencil me-1"></i> Edit Year Dates
                    </button>
                    <a class="btn btn-sm qc-btn-ghost" href="?download_pdf=<?= (int)$currentSession['id'] ?>">
                      <i class="bi bi-file-earmark-pdf text-danger me-1"></i> Download Year PDF
                    </a>
                  </div>
                <?php else: ?>
                  <p class="text-muted small mb-3">No active academic year yet. Create one to get started.</p>
                  <button type="button" class="btn qc-btn btn-sm" data-bs-toggle="modal" data-bs-target="#newCalendarModal">
                    <i class="bi bi-calendar-plus me-1"></i> Start First Academic Year
                  </button>
                <?php endif; ?>
              </div>
            </div>

            <div class="col-lg-6">
              <div class="qc-qstudio-card h-100">
                <div class="qc-qstudio-card-head">
                  <h5 class="qc-qstudio-card-title">
                    <span class="qc-qstudio-card-icon is-indigo"><i class="bi bi-robot"></i></span>
                    Automatic Promotion Settings
                  </h5>
                  <span class="qc-qstudio-chip <?= !empty($promoRules['auto_promotion_enabled']) ? 'is-success' : 'is-warning' ?>">
                    <?= !empty($promoRules['auto_promotion_enabled']) ? 'Auto ON' : 'Paused' ?>
                  </span>
                </div>
                <form method="post" class="row g-3 align-items-end">
                  <?= csrf_field() ?><input type="hidden" name="action" value="save_auto_rules">
                  <div class="col-sm-6">
                    <div class="form-check form-switch">
                      <input class="form-check-input" type="checkbox" role="switch" name="auto_promotion_enabled" id="autoPromoSwitch" value="1" <?= !empty($promoRules['auto_promotion_enabled']) ? 'checked' : '' ?>>
                      <label class="form-check-label small fw-semibold" for="autoPromoSwitch">Auto-move students on end date</label>
                    </div>
                  </div>
                  <div class="col-sm-6">
                    <div class="form-check form-switch">
                      <input class="form-check-input" type="checkbox" role="switch" name="auto_graduate_final_semester" id="autoGradSwitch" value="1" <?= !empty($promoRules['auto_graduate_final_semester']) ? 'checked' : '' ?>>
                      <label class="form-check-label small fw-semibold" for="autoGradSwitch">Auto-graduate Sem 6 + Email PDF</label>
                    </div>
                  </div>
                  <div class="col-sm-6">
                    <label class="form-label small fw-semibold mb-1" for="minAvgPct">Minimum Avg Score % (0 = All)</label>
                    <input id="minAvgPct" type="number" step="1" min="0" max="100" name="min_pass_percentage" class="form-control" value="<?= (int)($promoRules['min_pass_percentage'] ?? 0) ?>">
                  </div>
                  <div class="col-sm-6">
                    <button type="submit" class="btn qc-btn w-100"><i class="bi bi-check2-circle me-1"></i> Save &amp; Run Check</button>
                  </div>
                </form>
              </div>
            </div>
          </div>

          <!-- Semesters 1-6 Cards -->
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h5 class="fw-bold mb-0">Semesters 1–6</h5>
            <small class="text-muted">Click <strong>View Students</strong> to jump straight to that semester's student list</small>
          </div>

          <div class="row g-3 mb-4">
            <?php foreach ($allSemesters as $sem):
              $stuCnt = $semStuCounts[(int)$sem['id']] ?? 0;
              $pct = (int)($sem['progress_pct'] ?? 0);
              $eff = $sem['effective_status'] ?? 'active';
              $isSelected = ($filterSem === (int)$sem['id']);
              $isFinal = ((int)$sem['number'] >= 6);
            ?>
              <div class="col-md-6 col-xl-4">
                <div class="qc-qstudio-card h-100 d-flex flex-column <?= $isSelected ? 'border-warning border-2' : '' ?>">
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div>
                      <h5 class="fw-bold mb-0"><?= e($sem['name']) ?></h5>
                      <span class="small text-muted">
                        <?= ((int)$sem['number'] % 2 === 1) ? 'Odd Term' : 'Even Term' ?>
                        <?= $isFinal ? ' &middot; <strong>Final Year</strong>' : '' ?>
                      </span>
                    </div>
                    <?= qc_semester_status_badge($eff) ?>
                  </div>

                  <div class="d-flex align-items-center justify-content-between small mb-2">
                    <span class="text-muted">
                      <i class="bi bi-calendar3 me-1"></i>
                      <?= !empty($sem['start_date']) ? e(date('d M Y', strtotime($sem['start_date']))) : 'Not set' ?> – <?= !empty($sem['end_date']) ? e(date('d M Y', strtotime($sem['end_date']))) : 'Not set' ?>
                    </span>
                  </div>

                  <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted">Term progress</span>
                    <span class="fw-semibold"><?= $pct ?>%</span>
                  </div>
                  <div class="progress mb-3" style="height:7px; border-radius:999px;">
                    <div class="progress-bar <?= $eff === 'active' ? 'bg-success' : ($eff === 'completed' ? 'bg-info' : 'bg-warning') ?>" style="width:<?= $pct ?>%"></div>
                  </div>

                  <div class="d-flex flex-wrap gap-2 mt-auto pt-2 border-top justify-content-between align-items-center">
                    <a href="?sem=<?= (int)$sem['id'] ?>&tab=students#students-panel" class="btn btn-sm qc-btn">
                      <i class="bi bi-people-fill me-1"></i>Students (<?= $stuCnt ?>)
                    </a>
                    <div class="d-flex gap-1">
                      <button type="button" class="btn btn-sm qc-btn-ghost" data-bs-toggle="modal" data-bs-target="#editSemModal<?= (int)$sem['id'] ?>" title="Edit Dates & Status">
                        <i class="bi bi-pencil me-1"></i>Dates
                      </button>
                      <?php if ($stuCnt > 0): ?>
                        <form method="post" class="m-0" onsubmit="return confirm('<?= $isFinal ? 'Graduate all eligible Semester 6 students and email their Full Academic Report PDF?' : 'Move all eligible students in ' . e($sem['name']) . ' to the next semester?' ?>');">
                          <?= csrf_field() ?><input type="hidden" name="action" value="advance_single_semester"><input type="hidden" name="from_semester_id" value="<?= (int)$sem['id'] ?>">
                          <button type="submit" class="btn btn-sm <?= $isFinal ? 'btn-warning text-dark fw-semibold' : 'btn-outline-success' ?>" title="<?= $isFinal ? 'Graduate Sem 6 & Send PDF' : 'Advance to Next Semester' ?>">
                            <i class="bi bi-<?= $isFinal ? 'mortarboard-fill' : 'arrow-right-circle' ?> me-1"></i><?= $isFinal ? 'Graduate' : 'Next' ?>
                          </button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- Advanced: Optional Future Date Simulator (collapsed by default so UI stays simple) -->
          <details class="qc-qstudio-card" <?= $activeTestDate ? 'open' : '' ?>>
            <summary class="fw-bold small text-muted" style="cursor:pointer;">
              <i class="bi bi-sliders text-amber me-1"></i> Advanced Tool: Simulate a Future Date (For Testing Automatic Promotion)
              <?= $activeTestDate ? '<span class="qc-qstudio-chip is-warning ms-2">Currently Active</span>' : '' ?>
            </summary>
            <div class="pt-3 mt-3 border-top">
              <p class="small text-muted mb-3">Want to preview what happens when a semester ends without waiting? Pick a future date below to simulate automatic promotions and graduations.</p>
              <form method="post" class="d-flex flex-wrap gap-2 align-items-center">
                <?= csrf_field() ?><input type="hidden" name="action" value="set_test_date">
                <input type="date" name="test_date" class="form-control" style="max-width:220px;" value="<?= e($effectiveToday) ?>" required>
                <button type="submit" class="btn btn-warning text-dark fw-semibold">Simulate &amp; Run</button>
              </form>
              <?php if ($activeTestDate): ?>
                <form method="post" class="mt-3">
                  <?= csrf_field() ?><input type="hidden" name="action" value="reset_test_date">
                  <button type="submit" class="btn btn-sm qc-btn-ghost"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset to Real Server Date (<?= date('d M Y') ?>)</button>
                </form>
              <?php endif; ?>
            </div>
          </details>
        </div>

        <!-- ===================== TAB 2: STUDENTS BY SEMESTER ===================== -->
        <div class="tab-pane fade <?= $activeCalTab === 'students' ? 'show active' : '' ?>" id="acad-students" role="tabpanel">
          <div class="qc-qstudio-card p-0 overflow-hidden" id="students-panel">
            <!-- Quick Semester Pill Bar -->
            <div class="p-3 px-4 border-bottom bg-surface-2">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                  <h5 class="mb-0 fw-bold"><i class="bi bi-people-fill text-amber me-2"></i>Students Directory (<?= count($studentsList) ?>)</h5>
                  <small class="text-muted">Click a semester pill below to filter quickly, or use the buttons to edit, promote, graduate, or download a student's full PDF report.</small>
                </div>
                <button type="button" class="btn btn-sm qc-btn" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                  <i class="bi bi-person-plus-fill me-1"></i> Add Student
                </button>
              </div>

              <div class="d-flex flex-wrap gap-2 mb-3">
                <a href="?tab=students#students-panel" class="btn btn-sm rounded-pill <?= $filterSem === 0 ? 'qc-btn' : 'qc-btn-ghost' ?>">
                  All Semesters (<?= $totalStudentsAll ?>)
                </a>
                <?php foreach ($allSemesters as $sPill):
                  $cntPill = $semStuCounts[(int)$sPill['id']] ?? 0;
                  $isActivePill = ($filterSem === (int)$sPill['id']);
                ?>
                  <a href="?sem=<?= (int)$sPill['id'] ?>&tab=students#students-panel" class="btn btn-sm rounded-pill <?= $isActivePill ? 'qc-btn' : 'qc-btn-ghost' ?>">
                    <?= e($sPill['name']) ?> (<?= $cntPill ?>)
                  </a>
                <?php endforeach; ?>
              </div>

              <!-- Search & Status Filter -->
              <form method="get" action="#students-panel" class="row g-2 align-items-center">
                <input type="hidden" name="tab" value="students">
                <?php if ($filterSem > 0): ?><input type="hidden" name="sem" value="<?= $filterSem ?>"><?php endif; ?>
                <div class="col-md-5">
                  <div class="position-relative">
                    <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted small"></i>
                    <input name="q" class="form-control form-control-sm ps-5" style="min-height:38px;" value="<?= e($search) ?>" placeholder="Search by name, email, or enrollment #...">
                  </div>
                </div>
                <div class="col-md-4">
                  <select name="status" class="form-select form-select-sm" style="min-height:38px;" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <?php foreach (['active'=>'Active','promoted'=>'Promoted','detained'=>'Detained','repeating'=>'Repeating','graduation_completed'=>'Graduated'] as $pk=>$pv): ?>
                      <option value="<?= e($pk) ?>" <?= $filterStatus === $pk ? 'selected' : '' ?>><?= e($pv) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                  <button class="btn btn-sm qc-btn flex-grow-1" style="min-height:38px;" type="submit"><i class="bi bi-funnel me-1"></i> Filter</button>
                  <?php if ($filterSem || $filterStatus || $search !== ''): ?>
                    <a href="academic_sessions.php?tab=students#students-panel" class="btn btn-sm qc-btn-ghost" style="min-height:38px;" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                  <?php endif; ?>
                </div>
              </form>
            </div>

            <div class="table-responsive">
              <table class="qc-table mb-0 align-middle">
                <thead>
                  <tr>
                    <th class="ps-4">Student</th>
                    <th>Enrollment #</th>
                    <th>Department</th>
                    <th>Semester</th>
                    <th class="text-center">Avg %</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (!$studentsList): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">
                      <i class="bi bi-people fs-2 d-block mb-2 opacity-50"></i>
                      No students found in this filter.
                    </td></tr>
                  <?php else: foreach ($studentsList as $stu):
                    $isGrad = (($stu['progression_status'] ?? '') === 'graduation_completed');
                    $isSem6 = ((int)($stu['semester_number'] ?? 0) >= 6);
                  ?>
                    <tr>
                      <td class="ps-4">
                        <div class="d-flex align-items-center gap-2">
                          <img src="<?= e(avatar_url($stu['avatar'], $stu['name'])) ?>" class="rounded-circle flex-shrink-0" width="34" height="34" alt="">
                          <div class="min-w-0">
                            <div class="fw-semibold small"><?= e($stu['name']) ?></div>
                            <small class="text-muted"><?= e($stu['email']) ?></small>
                          </div>
                        </div>
                      </td>
                      <td><code class="small"><?= e($stu['enrollment_number'] ?: '—') ?></code></td>
                      <td class="small">
                        <div><?= e($stu['department_name'] ?: '—') ?></div>
                        <small class="text-muted"><?= e($stu['college_name'] ?: '') ?></small>
                      </td>
                      <td><span class="qc-qstudio-chip is-indigo"><?= e($stu['semester_name'] ?: ($stu['class'] ?: 'Unassigned')) ?></span></td>
                      <td class="text-center small fw-bold"><?= $stu['avg_pct'] !== null ? e($stu['avg_pct']) . '%' : '—' ?></td>
                      <td><?= qc_progression_badge($stu['progression_status'] ?? 'active') ?></td>
                      <td class="text-end pe-4 text-nowrap">
                        <div class="d-inline-flex gap-1 align-items-center">
                          <button type="button" class="btn btn-sm qc-btn-ghost py-1 px-2" data-bs-toggle="modal" data-bs-target="#editCalStuModal<?= (int)$stu['id'] ?>" title="Edit Student">
                            <i class="bi bi-pencil"></i>
                          </button>
                          <a href="?download_student_pdf=<?= (int)$stu['id'] ?>" class="btn btn-sm qc-btn-ghost py-1 px-2 text-danger" title="Download Full Academic PDF Report">
                            <i class="bi bi-file-earmark-pdf"></i>
                          </a>
                          <?php if ($isGrad): ?>
                            <form method="post" class="m-0" onsubmit="return confirm('Send Full Academic Report PDF to <?= e(addslashes($stu['email'])) ?>?');">
                              <?= csrf_field() ?><input type="hidden" name="action" value="email_student_pdf"><input type="hidden" name="student_id" value="<?= (int)$stu['id'] ?>"><input type="hidden" name="keep_sem" value="<?= $filterSem ?>">
                              <button type="submit" class="btn btn-sm btn-outline-success py-1 px-2" title="Email Graduation Report PDF"><i class="bi bi-envelope-paper-fill"></i></button>
                            </form>
                          <?php else: ?>
                            <form method="post" class="m-0" onsubmit="return confirm('<?= $isSem6 ? 'Graduate ' . e(addslashes($stu['name'])) . ' and email their Full Academic Report PDF?' : 'Move ' . e(addslashes($stu['name'])) . ' to the next semester?' ?>');">
                              <?= csrf_field() ?><input type="hidden" name="action" value="quick_promote_student"><input type="hidden" name="student_id" value="<?= (int)$stu['id'] ?>"><input type="hidden" name="keep_sem" value="<?= $filterSem ?>">
                              <button type="submit" class="btn btn-sm <?= $isSem6 ? 'btn-warning text-dark' : 'btn-outline-success' ?> py-1 px-2" title="<?= $isSem6 ? 'Graduate & Email PDF' : 'Promote +1 Semester' ?>">
                                <i class="bi bi-<?= $isSem6 ? 'mortarboard-fill' : 'arrow-up-circle' ?>"></i>
                              </button>
                            </form>
                          <?php endif; ?>
                          <form method="post" class="m-0" onsubmit="return confirm('Permanently delete <?= e(addslashes($stu['name'])) ?> and all their quiz records?');">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete_student"><input type="hidden" name="student_id" value="<?= (int)$stu['id'] ?>"><input type="hidden" name="keep_sem" value="<?= $filterSem ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Delete Student"><i class="bi bi-trash"></i></button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- ===================== TAB 3: ARCHIVED ACADEMIC YEARS ===================== -->
        <div class="tab-pane fade <?= $activeCalTab === 'archives' ? 'show active' : '' ?>" id="acad-archives" role="tabpanel">
          <div class="qc-qstudio-card p-0 overflow-hidden">
            <div class="p-3 px-4 border-bottom">
              <h5 class="mb-0 fw-bold"><i class="bi bi-archive text-info me-2"></i>Archived Academic Years &amp; PDF Summaries</h5>
              <small class="text-muted">Every time you start a new academic year, the previous year is automatically saved here with a downloadable PDF report.</small>
            </div>
            <div class="table-responsive">
              <table class="qc-table mb-0 align-middle">
                <thead><tr><th class="ps-4">Academic Year</th><th>Year Code</th><th>Date Range</th><th>Status</th><th class="text-end pe-4">Archive PDF</th></tr></thead>
                <tbody>
                  <?php if (!$archivedSessions): ?>
                    <tr><td colspan="5" class="text-center text-muted py-5">No archived academic years yet.</td></tr>
                  <?php else: foreach ($archivedSessions as $as): ?>
                    <tr>
                      <td class="ps-4"><strong><?= e($as['name']) ?></strong></td>
                      <td><?= e($as['academic_year']) ?></td>
                      <td class="small text-muted"><?= e($as['start_date']) ?> to <?= e($as['end_date']) ?></td>
                      <td><span class="qc-qstudio-chip"><?= e(ucfirst($as['status'])) ?></span></td>
                      <td class="text-end pe-4">
                        <a href="?download_pdf=<?= (int)$as['id'] ?>" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i>Download PDF</a>
                        <form method="post" class="d-inline">
                          <?= csrf_field() ?><input type="hidden" name="action" value="regenerate_pdf"><input type="hidden" name="session_id" value="<?= (int)$as['id'] ?>">
                          <button type="submit" class="btn btn-sm qc-btn-ghost" title="Regenerate PDF"><i class="bi bi-arrow-clockwise"></i></button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Edit Semester Modals (kept outside tabs so Bootstrap modals work cleanly) -->
      <?php foreach ($allSemesters as $sem): ?>
        <div class="modal fade" id="editSemModal<?= (int)$sem['id'] ?>" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered">
            <form method="post" class="modal-content">
              <?= csrf_field() ?><input type="hidden" name="action" value="update_semester"><input type="hidden" name="semester_id" value="<?= (int)$sem['id'] ?>">
              <div class="modal-header"><h5 class="modal-title fw-bold">Edit <?= e($sem['name']) ?> Dates</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
              <div class="modal-body row g-3">
                <div class="col-6"><label class="form-label small fw-semibold">Start Date *</label><input type="date" name="start_date" class="form-control" value="<?= e(substr((string)($sem['start_date'] ?? ''), 0, 10)) ?>" required></div>
                <div class="col-6"><label class="form-label small fw-semibold">End Date *</label><input type="date" name="end_date" class="form-control" value="<?= e(substr((string)($sem['end_date'] ?? ''), 0, 10)) ?>" required></div>
                <div class="col-12">
                  <label class="form-label small fw-semibold">Status Mode</label>
                  <select name="manual_status" class="form-select">
                    <option value="auto" <?= ($sem['manual_status'] ?? 'auto') === 'auto' ? 'selected' : '' ?>>Automatic (by Start/End Dates)</option>
                    <option value="active" <?= ($sem['manual_status'] ?? '') === 'active' ? 'selected' : '' ?>>Force Active</option>
                    <option value="inactive" <?= ($sem['manual_status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Force Inactive</option>
                  </select>
                  <div class="form-text small">Setting an End Date in the past triggers automatic promotion when Auto-Promotion is ON.</div>
                </div>
              </div>
              <div class="modal-footer"><button type="button" class="btn qc-btn-ghost" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn qc-btn">Save Dates</button></div>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </main>
  </div>
</div>

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="post" class="modal-content">
      <?= csrf_field() ?><input type="hidden" name="action" value="create_student"><input type="hidden" name="keep_sem" value="<?= $filterSem ?>">
      <div class="modal-header"><h5 class="modal-title"><i class="bi bi-person-plus text-amber me-2"></i>Add New Student</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body row g-3">
        <div class="col-md-6"><label class="form-label small">Full Name *</label><input name="name" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label small">Email Address *</label><input type="email" name="email" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label small">Password *</label><input type="password" name="password" class="form-control" minlength="6" required placeholder="Min 6 characters"></div>
        <div class="col-md-6"><label class="form-label small">Enrollment Number</label><input name="enrollment_number" class="form-control" maxlength="50"></div>
        <div class="col-md-4"><label class="form-label small">College</label><select name="college_id" class="form-select"><option value="0">-- Unassigned --</option><?php foreach($colleges as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label small">Department</label><select name="department_id" class="form-select"><option value="0">-- Unassigned --</option><?php foreach($departments as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label small">Semester *</label><select name="semester_id" class="form-select" required><?php foreach($allSemesters as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $filterSem===(int)$s['id']?'selected':'' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-6"><label class="form-label small">Mobile Number</label><input name="mobile_number" class="form-control" maxlength="20"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn qc-btn">Create Student</button></div>
    </form>
  </div>
</div>

<!-- Edit Student Modals -->
<?php foreach ($studentsList as $stu): ?>
<div class="modal fade" id="editCalStuModal<?= (int)$stu['id'] ?>" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="post" class="modal-content">
      <?= csrf_field() ?><input type="hidden" name="action" value="update_student"><input type="hidden" name="student_id" value="<?= (int)$stu['id'] ?>"><input type="hidden" name="keep_sem" value="<?= $filterSem ?>">
      <div class="modal-header"><h5 class="modal-title">Edit Student: <?= e($stu['name']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body row g-3">
        <div class="col-md-6"><label class="form-label small">Full Name *</label><input name="name" class="form-control" value="<?= e($stu['name']) ?>" required></div>
        <div class="col-md-6"><label class="form-label small">Email *</label><input type="email" name="email" class="form-control" value="<?= e($stu['email']) ?>" required></div>
        <div class="col-md-6"><label class="form-label small">Enrollment #</label><input name="enrollment_number" class="form-control" value="<?= e($stu['enrollment_number'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label small">Mobile #</label><input name="mobile_number" class="form-control" value="<?= e($stu['mobile_number'] ?? '') ?>"></div>
        <div class="col-md-4"><label class="form-label small">College</label><select name="college_id" class="form-select"><option value="0">-- Unassigned --</option><?php foreach($colleges as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$stu['college_id']===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label small">Department</label><select name="department_id" class="form-select"><option value="0">-- Unassigned --</option><?php foreach($departments as $d): ?><option value="<?= (int)$d['id'] ?>" <?= (int)$stu['department_id']===(int)$d['id']?'selected':'' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label small">Semester</label><select name="semester_id" class="form-select"><option value="0">-- Keep Current --</option><?php foreach($allSemesters as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$stu['semester_id']===(int)$s['id']?'selected':'' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-6">
          <label class="form-label small">Progression Status</label>
          <select name="progression_status" class="form-select">
            <?php foreach (['active'=>'Active','eligible_for_promotion'=>'Eligible for Promotion','promoted'=>'Promoted','detained'=>'Detained','repeating'=>'Repeating','graduation_completed'=>'Graduated'] as $pk=>$pv): ?>
              <option value="<?= e($pk) ?>" <?= ($stu['progression_status']??'active')===$pk?'selected':'' ?>><?= e($pv) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label small">Account Status</label>
          <select name="account_status" class="form-select">
            <?php foreach (['approved'=>'Approved','pending'=>'Pending','suspended'=>'Suspended','inactive'=>'Inactive'] as $ak=>$av): ?>
              <option value="<?= e($ak) ?>" <?= ($stu['account_status']??'approved')===$ak?'selected':'' ?>><?= e($av) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn qc-btn">Save Student</button></div>
    </form>
  </div>
</div>
<?php endforeach; ?>

<!-- Start New Academic Year Modal -->
<div class="modal fade" id="newCalendarModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <?= csrf_field() ?><input type="hidden" name="action" value="start_new_calendar">
      <div class="modal-header"><h5 class="modal-title"><i class="bi bi-calendar-plus text-amber me-2"></i>Start New Academic Year</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body row g-3">
        <div class="col-12">
          <div class="alert alert-info small mb-0">
            Creates the new calendar, saves a PDF archive of the old year, updates Semesters 1–6 dates, and optionally auto-advances all active students (+1 semester).
          </div>
        </div>
        <div class="col-12"><label class="form-label small">New Calendar Name *</label><input name="name" class="form-control" required placeholder="e.g. Academic Session 2027-28"></div>
        <div class="col-12"><label class="form-label small">Academic Year *</label><input name="academic_year" class="form-control" required placeholder="e.g. 2027-2028"></div>
        <div class="col-6"><label class="form-label small">Start Date *</label><input type="date" name="start_date" class="form-control" value="<?= date('Y-07-01', strtotime('+1 year')) ?>" required></div>
        <div class="col-6"><label class="form-label small">End Date *</label><input type="date" name="end_date" class="form-control" value="<?= date('Y-06-30', strtotime('+2 years')) ?>" required></div>
        <div class="col-12">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="auto_shuffle_students" id="autoShufNewCal" value="1" checked>
            <label class="form-check-label small" for="autoShufNewCal">Automatically advance all eligible active students (+1 semester) and graduate Sem 6</label>
          </div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn qc-btn">Archive Old &amp; Start New Year</button></div>
    </form>
  </div>
</div>

<?php if ($currentSession): ?>
<!-- Edit Current Calendar Modal -->
<div class="modal fade" id="editCurrentModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <?= csrf_field() ?><input type="hidden" name="action" value="update_current_calendar"><input type="hidden" name="session_id" value="<?= (int)$currentSession['id'] ?>">
      <div class="modal-header"><h5 class="modal-title">Edit Active Academic Calendar</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body row g-3">
        <div class="col-12"><label class="form-label small">Calendar Name *</label><input name="name" class="form-control" value="<?= e($currentSession['name']) ?>" required></div>
        <div class="col-12"><label class="form-label small">Academic Year *</label><input name="academic_year" class="form-control" value="<?= e($currentSession['academic_year']) ?>" required></div>
        <div class="col-6"><label class="form-label small">Start Date *</label><input type="date" name="start_date" class="form-control" value="<?= e($currentSession['start_date']) ?>" required></div>
        <div class="col-6"><label class="form-label small">End Date *</label><input type="date" name="end_date" class="form-control" value="<?= e($currentSession['end_date']) ?>" required></div>
        <div class="col-12">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="sync_semester_dates" id="syncSemsChk" value="1" checked>
            <label class="form-check-label small" for="syncSemsChk">Automatically recalculate Odd (1,3,5) &amp; Even (2,4,6) semester dates</label>
          </div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn qc-btn">Save &amp; Run Check</button></div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
