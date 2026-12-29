<?php
/** HTML quiz result reports and email delivery. Uses the project's configured send_mail() transport. */
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/quiz_access.php';
require_once __DIR__ . '/pdf_core.php';
require_once __DIR__ . '/quiz_result_pdf.php';
require_once __DIR__ . '/certificate_pdf.php';

function qc_report_escape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function qc_get_result_report_data(mysqli $conn, int $resultId): ?array
{
    $result = db_one($conn, '
        SELECT r.*, q.title AS quiz_title_current, q.pass_percentage, q.timer_minutes,
               q.created_by AS quiz_owner_id, q.class AS quiz_class, q.allow_student_review,
               u.name AS student_name, u.email AS student_email,
               u.class AS student_class, co.name AS college_name, d.name AS department_name,
               p.enrollment_number,
               q.college_id AS quiz_college_id, q.department_id AS quiz_department_id,
               t.name AS teacher_name, t.email AS teacher_email, t.role_id AS teacher_role_id
        FROM results r
        JOIN users u ON u.id = r.user_id
        LEFT JOIN user_profiles p ON p.user_id = u.id
        JOIN quizzes q ON q.id = r.quiz_id
        LEFT JOIN users t ON t.id = q.created_by AND t.role_id = 2
        LEFT JOIN colleges co ON co.id = u.college_id
        LEFT JOIN departments d ON d.id = u.department_id
        WHERE r.id = ? LIMIT 1', 'i', [$resultId]);
    if (!$result) return null;

    // Include every teacher explicitly assigned to the quiz's class, plus its teacher owner.
    $teacherRecipients = [];
    if (!empty($result['teacher_email']) && filter_var($result['teacher_email'], FILTER_VALIDATE_EMAIL)) {
        $teacherRecipients[strtolower((string)$result['teacher_email'])] = [
            'name' => (string)$result['teacher_name'], 'email' => (string)$result['teacher_email']
        ];
    }
    if (!empty($result['quiz_class'])) {
        $assignedTeachers = db_all($conn, "SELECT DISTINCT staff.name, staff.email
            FROM class_teachers ct
            JOIN classes c ON c.id=ct.class_id
            JOIN users staff ON staff.id=ct.teacher_id AND staff.role_id=2
            WHERE ct.college_id=? AND ct.department_id=?
              AND (c.label=? OR c.name=? OR CONCAT(c.name, ' ', NULLIF(c.section,''))=?)",
            'iisss', [(int)$result['quiz_college_id'], (int)$result['quiz_department_id'], (string)$result['quiz_class'], (string)$result['quiz_class'], (string)$result['quiz_class']]);
        foreach ($assignedTeachers as $assignedTeacher) {
            if (filter_var((string)$assignedTeacher['email'], FILTER_VALIDATE_EMAIL)) {
                $teacherRecipients[strtolower((string)$assignedTeacher['email'])] = [
                    'name' => (string)$assignedTeacher['name'], 'email' => (string)$assignedTeacher['email']
                ];
            }
        }
    }
    $result['teacher_recipients'] = array_values($teacherRecipients);
    if (empty($result['teacher_name']) && !empty($result['teacher_recipients'][0]['name'])) {
        $result['teacher_name'] = $result['teacher_recipients'][0]['name'];
    }

    $attempt = db_one($conn, 'SELECT snapshot_json FROM quiz_attempts WHERE result_id=? ORDER BY id DESC LIMIT 1', 'i', [$resultId]);
    $answerRows = db_all($conn, 'SELECT question_id,user_answer,is_correct,awarded_marks,marks_possible FROM answers WHERE result_id=?', 'i', [$resultId]);
    $answerMap = [];
    foreach ($answerRows as $answerRow) $answerMap[(int)$answerRow['question_id']] = $answerRow;
    $snapshot = $attempt ? json_decode((string)$attempt['snapshot_json'], true) : null;
    $snapshotQuestions = is_array($snapshot['questions'] ?? null) ? $snapshot['questions'] : null;
    if ($snapshotQuestions !== null) {
        $answers = [];
        foreach ($snapshotQuestions as $question) {
            $qid = (int)($question['id'] ?? 0);
            $saved = $answerMap[$qid] ?? [];
            $answers[] = [
                'question_id'=>$qid, 'question_text'=>$question['question_text'] ?? '',
                'option_a'=>$question['option_a'] ?? '', 'option_b'=>$question['option_b'] ?? '',
                'option_c'=>$question['option_c'] ?? '', 'option_d'=>$question['option_d'] ?? '',
                'correct_option'=>$question['correct_option'] ?? '', 'explanation'=>$question['explanation'] ?? '',
                'marks'=>$question['marks'] ?? 0, 'negative_marks'=>$question['negative_marks'] ?? 0,
                'marks_possible'=>$saved['marks_possible'] ?? ($question['marks'] ?? 0),
                'awarded_marks'=>$saved['awarded_marks'] ?? null,
                'user_answer'=>$saved['user_answer'] ?? null, 'is_correct'=>$saved['is_correct'] ?? 0,
            ];
        }
    } else {
        $answers = db_all($conn, '
            SELECT q.id AS question_id, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d,
                   q.correct_option, q.explanation, q.marks, q.negative_marks,
                   a.user_answer, a.is_correct, a.awarded_marks, a.marks_possible
            FROM questions q
            LEFT JOIN answers a ON a.question_id = q.id AND a.result_id = ?
            WHERE q.quiz_id = ?
            ORDER BY q.id ASC', 'ii', [$resultId, (int)$result['quiz_id']]);
    }
    $result['question_answers'] = $answers;
    return $result;
}

function qc_render_result_report_html(array $data, bool $revealAnswers = true): string
{
    $resultId = (int)($data['id'] ?? 0);
    $student = qc_report_escape($data['student_name']);
    $email = qc_report_escape($data['student_email']);
    $quiz = qc_report_escape($data['quiz_title_current'] ?: $data['quiz_title']);
    $class = qc_report_escape($data['student_class'] ?: 'Not specified');
    $college = qc_report_escape($data['college_name'] ?: 'Not specified');
    $department = qc_report_escape($data['department_name'] ?: 'Not specified');
    $studentId = (int)$data['user_id'];
    $quizId = (int)$data['quiz_id'];
    $status = qc_report_escape($data['status']);
    $submitted = qc_report_escape($data['attempted_at']);
    $score = qc_report_escape($data['score']);
    $total = qc_report_escape($data['total_marks']);
    $percentage = number_format((float)$data['percentage'], 2);
    $correct = (int)$data['correct_answers'];
    $totalQuestions = (int)$data['total_questions'];
    $minutes = (int)($data['time_spent_minutes'] ?? 0);
    $teacher = qc_report_escape($data['teacher_name'] ?: 'QuizCraft');
    $rows = '';
    foreach (($revealAnswers ? ($data['question_answers'] ?? []) : []) as $index => $answer) {
        $qText = nl2br(qc_report_escape($answer['question_text']));
        $userLetter = strtoupper((string)($answer['user_answer'] ?? ''));
        $rightLetter = strtoupper((string)($answer['correct_option'] ?? ''));
        $optionText = static function (array $row, string $letter): string {
            if (!in_array($letter, ['A','B','C','D'], true)) return 'Not answered';
            return (string)($row['option_' . strtolower($letter)] ?? '');
        };
        $chosen = $userLetter !== '' ? $userLetter . '. ' . qc_report_escape($optionText($answer, $userLetter)) : 'Not answered';
        $right = $rightLetter . '. ' . qc_report_escape($optionText($answer, $rightLetter));
        $isCorrect = (int)($answer['is_correct'] ?? 0) === 1;
        $awarded = isset($answer['awarded_marks']) ? (float)$answer['awarded_marks'] : ($isCorrect ? (float)$answer['marks'] : ($userLetter !== '' ? -(float)$answer['negative_marks'] : 0.0));
        $possible = (float)($answer['marks_possible'] ?? $answer['marks'] ?? 0);
        $state = $isCorrect ? 'Correct' : ($userLetter === '' ? 'Unanswered' : 'Incorrect');
        $stateColor = $isCorrect ? '#15803d' : ($userLetter === '' ? '#64748b' : '#b91c1c');
        $explanation = trim((string)($answer['explanation'] ?? ''));
        $rows .= '<tr><td style="padding:14px;border-bottom:1px solid #e2e8f0;vertical-align:top">'
            . '<strong>Q' . ($index + 1) . '.</strong> ' . $qText
            . '<div style="margin-top:9px;color:#334155"><strong>Your answer:</strong> ' . $chosen . '</div>'
            . '<div style="color:#334155"><strong>Correct answer:</strong> ' . $right . '</div>'
            . ($explanation !== '' ? '<div style="margin-top:6px;color:#64748b"><strong>Explanation:</strong> ' . nl2br(qc_report_escape($explanation)) . '</div>' : '')
            . '</td><td style="padding:14px;border-bottom:1px solid #e2e8f0;white-space:nowrap;color:' . $stateColor . ';font-weight:700">'
            . qc_report_escape($state) . '<br><small style="color:#475569;font-weight:400">' . number_format($awarded, 2) . ' / ' . number_format($possible, 2) . ' marks</small></td></tr>';
    }
    if ($rows === '' && !$revealAnswers) $rows = '<tr><td colspan="2" style="padding:18px;color:#64748b">Question-wise answers, correct options and explanations are locked until the teacher releases them.</td></tr>';
    elseif ($rows === '') $rows = '<tr><td colspan="2" style="padding:18px;color:#64748b">Question-level answers are unavailable for this result.</td></tr>';

    $statusBg = $status === 'PASS' ? '#dcfce7' : '#fee2e2';
    $statusColor = $status === 'PASS' ? '#15803d' : '#b91c1c';

    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>QuizCraft Result - ' . $quiz . '</title>'
        . '<style>body{margin:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a}.qc-metric-cell{width:25%;vertical-align:top;padding:4px}@media(max-width:650px){.qc-metric-cell{display:block!important;width:100%!important;box-sizing:border-box}}</style></head>'
        . '<body style="margin:0;padding:24px 12px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:860px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;border-collapse:separate;">'
        . '<tr><td style="padding:24px 28px;background:#14213d;color:#ffffff;">'
        . '<div style="font-size:24px;font-weight:800;letter-spacing:-0.02em;">Quiz<span style="color:#f59e0b;">Craft</span></div>'
        . '<div style="color:#cbd5e1;font-size:13px;margin-top:4px;">Official Quiz Result Report &middot; Submission #' . $resultId . '</div>'
        . '</td></tr>'
        . '<tr><td style="padding:24px 28px;">'
        . '<h1 style="font-size:22px;margin:0 0 8px;color:#0f172a;">' . $quiz . '</h1>'
        . '<p style="margin:0 0 18px;color:#475569;font-size:13px;line-height:1.6;">'
        . '<strong>Student:</strong> ' . $student . ' (' . $email . ') &middot; Student ID #' . $studentId . '<br>'
        . '<strong>Semester / Class:</strong> ' . $class . ' &middot; <strong>Department:</strong> ' . $department . ' &middot; <strong>College:</strong> ' . $college . '<br>'
        . '<strong>Faculty / Owner:</strong> ' . $teacher . ' &middot; <strong>Quiz ID:</strong> #' . $quizId
        . '</p>'
        . '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:0 -4px 18px;border-collapse:collapse;"><tr>'
        . '<td class="qc-metric-cell" width="25%" style="padding:4px;"><div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px;"><div style="font-size:12px;color:#64748b;">Score</div><div style="font-size:20px;font-weight:800;margin-top:4px;color:#0f172a;">' . $score . ' / ' . $total . '</div></div></td>'
        . '<td class="qc-metric-cell" width="25%" style="padding:4px;"><div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px;"><div style="font-size:12px;color:#64748b;">Percentage</div><div style="font-size:20px;font-weight:800;margin-top:4px;color:#0f172a;">' . $percentage . '%</div></div></td>'
        . '<td class="qc-metric-cell" width="25%" style="padding:4px;"><div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px;"><div style="font-size:12px;color:#64748b;">Correct</div><div style="font-size:20px;font-weight:800;margin-top:4px;color:#0f172a;">' . $correct . ' / ' . $totalQuestions . '</div></div></td>'
        . '<td class="qc-metric-cell" width="25%" style="padding:4px;"><div style="background:' . $statusBg . ';border:1px solid #e2e8f0;border-radius:10px;padding:12px;"><div style="font-size:12px;color:#475569;">Status</div><div style="font-size:20px;font-weight:800;margin-top:4px;color:' . $statusColor . ';">' . $status . '</div></div></td>'
        . '</tr></table>'
        . '<p style="margin:0 0 22px;color:#64748b;font-size:13px;">Submitted: ' . $submitted . ' &middot; Time spent: ' . $minutes . ' min &middot; Negative marks: ' . number_format((float)($data['negative_marks'] ?? 0), 2) . '</p>'
        . '<h2 style="font-size:17px;margin:0 0 12px;color:#0f172a;">Question-wise Answer Review</h2>'
        . '<table cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;border:1px solid #e2e8f0;"><thead><tr>'
        . '<th align="left" style="background:#f8fafc;padding:12px 14px;border-bottom:1px solid #cbd5e1;font-size:13px;color:#334155;">Question &amp; Answers</th>'
        . '<th align="left" style="background:#f8fafc;padding:12px 14px;border-bottom:1px solid #cbd5e1;font-size:13px;color:#334155;width:130px;">Result</th>'
        . '</tr></thead><tbody>' . $rows . '</tbody></table>'
        . '<p style="margin:22px 0 0;color:#64748b;font-size:12px;">Generated by QuizCraft. This report reflects the result stored by the assessment system at submission time.</p>'
        . '</td></tr></table></body></html>';
}

/** Generate and persist an HTML report, then email the student and optionally assigned teachers. */
function qc_send_quiz_result_report(mysqli $conn, int $resultId, bool $sendTeacher = false): array
{
    $data = qc_get_result_report_data($conn, $resultId);
    if (!$data) return ['success'=>false, 'message'=>'Result not found.'];

    // Preserve QuizCraft's existing answer-release policy for students. Staff copies always show the full review.
    $studentMayReview = (int)($data['allow_student_review'] ?? 0) === 1 || (int)($data['answers_approved'] ?? 0) === 1;
    $studentHtml = qc_render_result_report_html($data, $studentMayReview);
    $staffHtml = qc_render_result_report_html($data, true);
    try {
        $dir = qc_private_storage_root() . '/quiz-reports';
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            return ['success'=>false, 'message'=>'Could not create the private report directory.'];
        }
    } catch (Throwable $storageError) {
        return ['success'=>false, 'message'=>'Private report storage is unavailable.'];
    }
    $fileName = 'quiz-result-' . $resultId . '.html';
    $fullPath = $dir . '/' . $fileName;
    if (file_put_contents($fullPath, $staffHtml, LOCK_EX) === false) {
        return ['success'=>false, 'message'=>'Could not write the HTML report.'];
    }
    $relativePath = 'quiz-reports/' . $fileName;
    db_exec($conn, 'INSERT INTO quiz_result_reports (result_id, report_path, created_at, updated_at) VALUES (?, ?, NOW(), NOW()) ON DUPLICATE KEY UPDATE report_path=VALUES(report_path), updated_at=NOW()', 'is', [$resultId, $relativePath]);

    $studentSent = false;
    $teacherSent = false;
    $errors = [];
    $teacherErrors = [];

    // Resolve plain-name signatory (Subject Teacher for teacher-owned quiz, Admin otherwise).
    $signer = qc_resolve_signatory($conn, [
        'quiz_id' => (int)$data['quiz_id'],
        'teacher_name' => (string)($data['teacher_name'] ?? ''),
        'type' => 'quiz',
    ]);

    $safeStu = preg_replace('/[^A-Za-z0-9]+/', '_', trim((string)$data['student_name'])) ?: 'Student';
    $safeStu = trim($safeStu, '_');
    $resultPdfFilename = 'QuizCraft_Result_Report_' . $safeStu . '_R' . $resultId . '.pdf';
    $studentResultPdf = qc_build_quiz_result_pdf($data, $signer, $studentMayReview);
    $staffResultPdf = qc_build_quiz_result_pdf($data, $signer, true);

    $studentAttachments = [[
        'bytes' => $studentResultPdf,
        'filename' => $resultPdfFilename,
        'mime' => 'application/pdf',
    ]];

    // Also attach the downloadable Certificate PDF directly when student passed & cert exists.
    $resultCert = null;
    if (strtoupper((string)($data['status'] ?? '')) === 'PASS') {
        $resultCert = db_one(
            $conn,
            'SELECT c.*, col.name AS college_name, d.name AS department_name, p.enrollment_number
             FROM certificates c
             LEFT JOIN users u ON u.id = c.user_id
             LEFT JOIN user_profiles p ON p.user_id = c.user_id
             LEFT JOIN colleges col ON col.id = u.college_id
             LEFT JOIN departments d ON d.id = u.department_id
             WHERE c.user_id = ? AND (c.result_id = ? OR (c.type = "quiz" AND c.ref_id = ?))
             ORDER BY (c.result_id = ?) DESC, c.id DESC
             LIMIT 1',
            'iiii',
            [(int)$data['user_id'], $resultId, (int)$data['quiz_id'], $resultId]
        );
    }

    $attachedListText = '<strong>' . qc_report_escape($resultPdfFilename) . '</strong>';
    $emailSubject = 'Your QuizCraft Result Report PDF: ' . (string)$data['quiz_title_current'];
    if ($resultCert && function_exists('qc_build_certificate_pdf')) {
        $stuForPdf = [
            'id' => (int)$data['user_id'],
            'name' => (string)$data['student_name'],
            'email' => (string)$data['student_email'],
            'enrollment_number' => (string)($data['enrollment_number'] ?? ''),
        ];
        $certPdfBytes = qc_build_certificate_pdf($resultCert, $stuForPdf, $signer);
        $safeCode = preg_replace('/[^A-Za-z0-9-]+/', '_', (string)($resultCert['certificate_code'] ?? 'CERT'));
        $certPdfName = 'QuizCraft_Certificate_' . $safeStu . '_' . trim($safeCode, '_') . '.pdf';
        $studentAttachments[] = [
            'bytes' => $certPdfBytes,
            'filename' => $certPdfName,
            'mime' => 'application/pdf',
        ];
        $attachedListText .= ' &amp; <strong>' . qc_report_escape($certPdfName) . '</strong>';
        $emailSubject = 'Your QuizCraft Result Report & Certificate PDF: ' . (string)$data['quiz_title_current'];
    }

    // Add clear attachment banner at the top of the student email body
    $banner = '<div style="max-width:860px;margin:0 auto 14px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:11px 16px;font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#1e3a8a;text-align:center;">'
        . '&#128206; <strong>PDF Attached:</strong> ' . $attachedListText . ' &mdash; download below for easy viewing, saving, or printing.'
        . '</div>';
    $studentEmailHtml = preg_replace('/(<body[^>]*>)/i', '$1' . $banner, $studentHtml, 1) ?: ($banner . $studentHtml);

    if (function_exists('send_mail_with_attachments')) {
        [$studentSent, $studentMessage] = send_mail_with_attachments(
            (string)$data['student_email'],
            $emailSubject,
            $studentEmailHtml,
            $studentAttachments
        );
    } else {
        [$studentSent, $studentMessage] = send_mail_with_attachment(
            (string)$data['student_email'],
            $emailSubject,
            $studentEmailHtml,
            $studentResultPdf,
            $resultPdfFilename,
            'application/pdf'
        );
    }
    if ($studentSent) {
        db_exec($conn, 'UPDATE quiz_result_reports SET student_email_sent_at=NOW(), last_error=NULL, updated_at=NOW() WHERE result_id=?', 'i', [$resultId]);
    } else {
        $errors[] = 'Student email: ' . $studentMessage;
    }

    // Send the full report + PDF copy only to actual teacher-role accounts assigned to this quiz/class.
    if ($sendTeacher) {
        $teacherBanner = '<div style="max-width:860px;margin:0 auto 14px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:11px 16px;font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#1e3a8a;text-align:center;">'
            . '&#128206; <strong>Full Teacher Copy PDF Attached:</strong> <strong>' . qc_report_escape($resultPdfFilename) . '</strong>'
            . '</div>';
        $staffEmailHtml = preg_replace('/(<body[^>]*>)/i', '$1' . $teacherBanner, $staffHtml, 1) ?: ($teacherBanner . $staffHtml);

        foreach (($data['teacher_recipients'] ?? []) as $teacherRecipient) {
            $teacherEmail = (string)($teacherRecipient['email'] ?? '');
            if (!filter_var($teacherEmail, FILTER_VALIDATE_EMAIL)
                || strcasecmp($teacherEmail, (string)$data['student_email']) === 0) continue;
            [$sentToTeacher, $teacherMessage] = send_mail_with_attachment(
                $teacherEmail,
                'Student quiz result PDF: ' . (string)$data['quiz_title_current'],
                $staffEmailHtml,
                $staffResultPdf,
                $resultPdfFilename,
                'application/pdf'
            );
            if ($sentToTeacher) $teacherSent = true;
            else $teacherErrors[] = $teacherEmail . ': ' . $teacherMessage;
        }
        if ($teacherSent) {
            db_exec($conn, 'UPDATE quiz_result_reports SET teacher_email_sent_at=NOW(), updated_at=NOW() WHERE result_id=?', 'i', [$resultId]);
        } elseif ($teacherErrors) {
            $errors[] = 'Teacher email: ' . implode('; ', $teacherErrors);
        } else {
            $errors[] = 'No teacher-role account is assigned to this quiz/class.';
        }
    }
    if ($errors) {
        db_exec($conn, 'UPDATE quiz_result_reports SET last_error=?, updated_at=NOW() WHERE result_id=?', 'si', [substr(implode(' | ', $errors), 0, 1000), $resultId]);
    }
    $teacherCopyOk = !$sendTeacher || $teacherSent;
    $success = $studentSent && $teacherCopyOk;
    $message = $studentSent ? 'Student report email sent.' : 'Student report email failed.';
    if ($sendTeacher && !$teacherSent) {
        $message .= ' Teacher copy was not sent: ' . (
            $teacherErrors ? implode('; ', $teacherErrors) : 'no teacher-role account is assigned to this quiz/class.'
        );
    }
    if (!$studentSent && $errors) $message .= ' ' . implode(' ', $errors);
    return ['success'=>$success, 'student_sent'=>$studentSent, 'teacher_sent'=>$teacherSent, 'report_path'=>$relativePath,
            'message'=>$message];
}
