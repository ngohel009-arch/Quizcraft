<?php
/**
 * QuizCraft - Vector A4 Portrait PDF Quiz Result Report Generator
 * Uses QCReportPDF from includes/pdf_core.php.
 * Plain-name signatory only (Subject Teacher for teacher quizzes, Admin for admin quizzes).
 */
require_once __DIR__ . '/pdf_core.php';

function qc_build_quiz_result_pdf(array $data, array $signer, bool $revealAnswers = false): string
{
    $navy      = [0.094, 0.149, 0.349];
    $royal     = [0.141, 0.231, 0.580];
    $cyan      = [0.184, 0.569, 0.812];
    $sky       = [0.329, 0.725, 0.875];
    $emerald   = [0.063, 0.541, 0.369];
    $emeraldBg = [0.878, 0.969, 0.925];
    $crimson   = [0.725, 0.110, 0.165];
    $crimsonBg = [0.992, 0.914, 0.918];
    $amber     = [0.761, 0.490, 0.043];
    $amberBg   = [0.996, 0.953, 0.824];
    $ink       = [0.118, 0.161, 0.231];
    $muted     = [0.392, 0.455, 0.545];
    $line      = [0.835, 0.867, 0.914];
    $softBg    = [0.961, 0.973, 0.992];
    $altRow    = [0.976, 0.984, 0.996];
    $white     = [1.0, 1.0, 1.0];

    $resultId   = (int)($data['id'] ?? 0);
    $reportRef  = 'QC-RES-' . $resultId . '-' . date('Ymd');
    $student    = (string)($data['student_name'] ?? 'Student');
    $email      = (string)($data['student_email'] ?? '');
    $class      = (string)($data['student_class'] ?: 'Not specified');
    $college    = (string)($data['college_name'] ?: 'Not specified');
    $dept       = (string)($data['department_name'] ?: 'Not specified');
    $quizTitle  = (string)($data['quiz_title_current'] ?: ($data['quiz_title'] ?? 'Quiz'));
    $ownerName  = (string)($signer['name'] ?? 'Administrator');
    $ownerRole  = (string)($signer['role'] ?? 'Administrator');
    $score      = (string)($data['score'] ?? 0);
    $totalMarks = (string)($data['total_marks'] ?? 0);
    $pct        = number_format((float)($data['percentage'] ?? 0), 2) . '%';
    $correct    = (int)($data['correct_answers'] ?? 0);
    $totalQ     = (int)($data['total_questions'] ?? 0);
    $negMarks   = number_format((float)($data['negative_marks'] ?? 0), 2);
    $minutes    = (int)($data['time_spent_minutes'] ?? 0);
    $status     = strtoupper((string)($data['status'] ?? 'FAIL'));
    $isPass     = ($status === 'PASS');
    $submitted  = !empty($data['attempted_at']) ? date('d M Y, h:i A', strtotime((string)$data['attempted_at'])) . ' IST' : date('d M Y, h:i A') . ' IST';
    $passPct    = (int)($data['pass_percentage'] ?? 40);
    $enrollment = trim((string)($data['enrollment_number'] ?? ''));

    $pdf = new QCReportPDF($reportRef, 'QuizCraft Official Quiz Result Report');
    $cw = $pdf->contentWidth();
    $ml = $pdf->ML;

    // Header Banner
    $bannerH = 82.0;
    $bannerY = $pdf->H - $bannerH;
    $pdf->rect(0, $bannerY, $pdf->W, $bannerH, $navy);
    $pdf->rect(0, $bannerY - 3.5, $pdf->W, 3.5, $cyan);
    $pdf->rect(0, $bannerY - 3.5, $pdf->W * 0.55, 3.5, $royal);

    $lx = $ml;
    $ly = $bannerY + 24.0;
    $pdf->rect($lx, $ly, 34, 34, $white);
    $pdf->circle($lx + 17, $ly + 17, 11.2, $royal);
    $pdf->circle($lx + 17, $ly + 17, 6.0, $white);
    $pdf->rect($lx + 19.5, $ly + 7.2, 6.8, 3.8, $sky);

    $pdf->text('F2', 7.8, $ml + 44, $bannerY + 52, 'QUIZCRAFT ONLINE ASSESSMENT SYSTEM', $sky);
    $pdf->text('F2', 16.5, $ml + 44, $bannerY + 33, 'Official Quiz Result Report', $white);
    $pdf->text('F1', 8.3, $ml + 44, $bannerY + 19, mb_strimwidth($quizTitle, 0, 52, '...') . '  |  Submission #' . $resultId, [0.78, 0.85, 0.96]);

    $pdf->drawBadge($pdf->W - $pdf->MR - 94, $bannerY + 46, 94, 18, $status, $isPass ? $emerald : $crimson, $white, 8.2);
    $pdf->text('F4', 7.6, $pdf->W - $pdf->MR, $bannerY + 31, 'REF: ' . $reportRef, $sky, 'right');
    $pdf->text('F1', 7.2, $pdf->W - $pdf->MR, $bannerY + 19, 'Pass Mark: ' . $passPct . '%', [0.78, 0.85, 0.96], 'right');

    $pdf->y = $bannerY - 12.0;

    // Section 1: Student & Assessment Details
    $pdf->sectionHeader('1', 'Student & Assessment Details');
    $pairs = [
        ['Student Name',     $student,                                 'Student ID / Enr.', '#' . (int)($data['user_id'] ?? 0) . ($enrollment !== '' ? ' / ' . $enrollment : '')],
        ['Email Address',    $email,                                   'Semester / Class',  $class],
        ['College / Campus', $college,                                 'Department',        $dept],
        ['Quiz Title',       $quizTitle,                               $ownerRole,          $ownerName],
        ['Submitted On',     $submitted,                               'Time Spent',        $minutes . ' min  |  Neg. Marks: ' . $negMarks],
    ];
    $colHalf = $cw / 2.0;
    $rowH = 22.0;
    $boxH = count($pairs) * $rowH;
    $boxTop = $pdf->y;
    $pdf->rect($ml, $boxTop - $boxH, $cw, $boxH, $white, $line, 0.7);

    foreach ($pairs as $idx => $pair) {
        $ry = $boxTop - ($idx * $rowH);
        if ($idx % 2 === 0) {
            $pdf->rect($ml + 0.5, $ry - $rowH + 0.5, $cw - 1.0, $rowH - 0.5, $softBg);
        }
        $pdf->text('F2', 6.4, $ml + 9, $ry - 8.2, strtoupper($pair[0]), $muted);
        $pdf->text('F2', 8.8, $ml + 9, $ry - 17.5, mb_strimwidth((string)$pair[1], 0, 38, '...'), $ink);
        $pdf->line($ml + $colHalf, $ry, $ml + $colHalf, $ry - $rowH, $line, 0.5);
        $pdf->text('F2', 6.4, $ml + $colHalf + 9, $ry - 8.2, strtoupper($pair[2]), $muted);
        $pdf->text('F2', 8.8, $ml + $colHalf + 9, $ry - 17.5, mb_strimwidth((string)$pair[3], 0, 38, '...'), $ink);
        if ($idx < count($pairs) - 1) {
            $pdf->line($ml, $ry - $rowH, $ml + $cw, $ry - $rowH, $line, 0.5);
        }
    }
    $pdf->y = $boxTop - $boxH - 8.0;

    // Section 2: Score & Performance Summary
    $pdf->sectionHeader('2', 'Score & Performance Summary');
    $kpiGap = 8.0;
    $kpiW = ($cw - ($kpiGap * 3)) / 4.0;
    $kpiH = 48.0;
    $kpis = [
        ['TOTAL SCORE',     $score . ' / ' . $totalMarks, 'Negative: ' . $negMarks, $royal],
        ['PERCENTAGE',      $pct,                         'Pass Threshold: ' . $passPct . '%', $isPass ? $emerald : $crimson],
        ['CORRECT ANSWERS', $correct . ' / ' . $totalQ,   'Wrong / Unans.: ' . max(0, $totalQ - $correct), $cyan],
        ['FINAL STATUS',    $status,                      $isPass ? 'Passed Assessment' : 'Needs Improvement', $isPass ? $emerald : $crimson],
    ];
    $ky = $pdf->y - $kpiH;
    foreach ($kpis as $i => $k) {
        $kx = $ml + $i * ($kpiW + $kpiGap);
        $pdf->rect($kx, $ky, $kpiW, $kpiH, $softBg, $line, 0.6);
        $pdf->rect($kx, $ky + $kpiH - 3.0, $kpiW, 3.0, $k[3]);
        $pdf->text('F2', 6.2, $kx + 8, $ky + $kpiH - 12.0, $k[0], $muted);
        $pdf->text('F2', 14.5, $kx + 8, $ky + 16.5, $k[1], $k[3]);
        $pdf->text('F1', 7.0, $kx + 8, $ky + 6.0, $k[2], $muted);
    }
    $pdf->y = $ky - 10.0;

    // Section 3: Question-wise Answer Review
    $pdf->sectionHeader('3', 'Question-wise Answer Review');
    if (!$revealAnswers) {
        $pdf->rect($ml, $pdf->y - 44, $cw, 44, $amberBg, $amber, 0.7);
        $pdf->text('F2', 9.0, $ml + 14, $pdf->y - 18, 'Answer Review Locked', $amber);
        $pdf->text('F1', 8.0, $ml + 14, $pdf->y - 31, 'Question-wise answers, correct options, and explanations remain locked until your teacher releases them.', $ink);
        $pdf->y -= 54.0;
    } else {
        $drawHeader = function (QCReportPDF $p) use ($ml, $cw, $royal, $white) {
            $h = 18.0;
            $y = $p->y - $h;
            $p->rect($ml, $y, $cw, $h, $royal);
            $p->text('F2', 7.5, $ml + 8, $y + 5.8, '#', $white);
            $p->text('F2', 7.5, $ml + 28, $y + 5.8, 'QUESTION', $white);
            $p->text('F2', 7.5, $ml + 322, $y + 5.8, 'YOUR ANS', $white, 'center');
            $p->text('F2', 7.5, $ml + 378, $y + 5.8, 'CORRECT', $white, 'center');
            $p->text('F2', 7.5, $ml + 432, $y + 5.8, 'MARKS', $white, 'center');
            $p->text('F2', 7.5, $ml + $cw - 8, $y + 5.8, 'RESULT', $white, 'right');
            $p->y = $y;
        };
        $answers = $data['question_answers'] ?? [];
        if (!$answers) {
            $pdf->rect($ml, $pdf->y - 24, $cw, 24, $softBg, $line, 0.5);
            $pdf->text('F1', 8.3, $ml + 12, $pdf->y - 15, 'No question details recorded for this submission.', $muted);
            $pdf->y -= 34.0;
        } else {
            $pdf->ensureSpace(42.0);
            $drawHeader($pdf);
            foreach ($answers as $idx => $ans) {
                $qText = trim(preg_replace('/\s+/', ' ', (string)($ans['question_text'] ?? '')) ?? '');
                $qLines = qc_pdf_wrap_line($qText, 58);
                $rH = max(21.0, count($qLines) * 9.8 + 8.0);
                $pdf->ensureSpace($rH, $drawHeader);
                $ry = $pdf->y - $rH;
                $bg = ($idx % 2 === 1) ? $altRow : $white;
                $pdf->rect($ml, $ry, $cw, $rH, $bg, $line, 0.45);
                $topY = $ry + $rH - 12.0;
                $pdf->text('F1', 7.8, $ml + 8, $topY, (string)($idx + 1), $muted);
                $lyTxt = $topY;
                foreach ($qLines as $ql) {
                    $pdf->text('F1', 7.7, $ml + 28, $lyTxt, $ql, $ink);
                    $lyTxt -= 9.5;
                }
                $uAns = strtoupper(trim((string)($ans['user_answer'] ?? '')));
                $rAns = strtoupper(trim((string)($ans['correct_option'] ?? '')));
                $isOk = !empty($ans['is_correct']);
                $awarded = ($ans['awarded_marks'] !== null && $ans['awarded_marks'] !== '') ? (string)$ans['awarded_marks'] : ($isOk ? (string)($ans['marks_possible'] ?? $ans['marks'] ?? 1) : '0');
                $possible = (string)($ans['marks_possible'] ?? $ans['marks'] ?? 1);
                $pdf->text('F2', 8.0, $ml + 322, $topY, $uAns !== '' ? $uAns : '-', $uAns === '' ? $muted : ($isOk ? $emerald : $crimson), 'center');
                $pdf->text('F2', 8.0, $ml + 378, $topY, $rAns !== '' ? $rAns : '-', $royal, 'center');
                $pdf->text('F1', 7.8, $ml + 432, $topY, $awarded . '/' . $possible, $ink, 'center');
                $resLabel = $uAns === '' ? 'SKIP' : ($isOk ? 'RIGHT' : 'WRONG');
                $resBg = $uAns === '' ? $softBg : ($isOk ? $emeraldBg : $crimsonBg);
                $resFg = $uAns === '' ? $muted : ($isOk ? $emerald : $crimson);
                $pdf->drawBadge($ml + $cw - 48, $ry + ($rH - 12) / 2.0, 41, 12, $resLabel, $resBg, $resFg, 6.0);
                $pdf->y = $ry;
            }
            $pdf->y -= 10.0;
        }
    }

    // Plain-Name Official Signatory Block (NO cursive/design signature)
    $pdf->ensureSpace(64.0);
    $sigBoxY = $pdf->y - 54.0;
    $pdf->rect($ml, $sigBoxY, $cw, 50.0, $softBg, $line, 0.6);

    $pdf->text('F2', 9.0, $ml + 85, $sigBoxY + 26, date('d M Y'), $royal, 'center');
    $pdf->line($ml + 26, $sigBoxY + 20, $ml + 144, $sigBoxY + 20, $muted, 0.7);
    $pdf->text('F1', 7.2, $ml + 85, $sigBoxY + 10, 'Date of Report', $muted, 'center');

    $pdf->text('F2', 7.5, $ml + $cw / 2.0, $sigBoxY + 30, 'OFFICIALLY RECORDED RESULT', $royal, 'center');
    $pdf->text('F1', 7.0, $ml + $cw / 2.0, $sigBoxY + 19, 'Submission #' . $resultId . '  |  Quiz #' . (int)($data['quiz_id'] ?? 0), $muted, 'center');

    // PLAIN upright bold name (F2 = Helvetica-Bold, NOT italic script!)
    $pdf->text('F2', 10.5, $ml + $cw - 85, $sigBoxY + 26, mb_strimwidth($ownerName, 0, 26, '...'), $ink, 'center');
    $pdf->line($ml + $cw - 144, $sigBoxY + 20, $ml + $cw - 26, $sigBoxY + 20, $muted, 0.7);
    $pdf->text('F1', 7.2, $ml + $cw - 85, $sigBoxY + 10, $ownerRole, $muted, 'center');

    return $pdf->output();
}
