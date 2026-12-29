<?php
/**
 * QuizCraft - Complete Student Academic Graduation Report PDF & Email Helper
 * Generates a polished, multi-page vector A4 PDF official academic transcript
 * with structured tables, KPI cards, proper alignment, zero orphaned headers,
 * and running page numbers — then emails it to the student.
 */

require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/quiz_access.php';
require_once __DIR__ . '/pdf_core.php';

/**
 * Builds and saves a complete academic report PDF for a student.
 * Returns ['ok' => bool, 'error' => string, 'path' => string, 'filename' => string, 'pdf_bytes' => string, 'student' => array, 'summary' => array]
 */
function qc_build_student_academic_pdf(mysqli $conn, int $studentId): array
{
    if ($studentId <= 0) {
        return ['ok' => false, 'error' => 'Invalid student ID.'];
    }

    $student = db_one(
        $conn,
        'SELECT u.id, u.name, u.email, u.class, u.created_at, u.progression_status, u.account_status,
                c.name AS college_name, d.name AS department_name,
                s.name AS semester_name, a.name AS session_name,
                p.enrollment_number, p.mobile_number, p.dob, p.address,
                COALESCE(p.xp, 0) AS xp, COALESCE(p.coins, 0) AS coins, COALESCE(p.level, 1) AS level
         FROM users u
         LEFT JOIN user_profiles p ON p.user_id = u.id
         LEFT JOIN colleges c ON c.id = u.college_id
         LEFT JOIN departments d ON d.id = u.department_id
         LEFT JOIN semesters s ON s.id = u.semester_id
         LEFT JOIN academic_sessions a ON a.id = u.session_id
         WHERE u.id = ? AND u.role_id = 3',
        'i',
        [$studentId]
    );

    if (!$student) {
        return ['ok' => false, 'error' => 'Student record not found.'];
    }

    $gradRow = db_one(
        $conn,
        'SELECT h.*, fs.name AS from_sem_name, cb.name AS changed_by_name
         FROM semester_progression_history h
         LEFT JOIN semesters fs ON fs.id = h.from_semester_id
         LEFT JOIN users cb ON cb.id = h.changed_by
         WHERE h.student_id = ? AND h.promotion_type = "graduation" AND h.is_reversed = 0
         ORDER BY h.id DESC LIMIT 1',
        'i',
        [$studentId]
    );

    $progHistory = db_all(
        $conn,
        'SELECT h.*, fs.name AS from_sem_name, ts.name AS to_sem_name, cb.name AS changed_by_name
         FROM semester_progression_history h
         LEFT JOIN semesters fs ON fs.id = h.from_semester_id
         LEFT JOIN semesters ts ON ts.id = h.to_semester_id
         LEFT JOIN users cb ON cb.id = h.changed_by
         WHERE h.student_id = ?
         ORDER BY h.created_at ASC, h.id ASC',
        'i',
        [$studentId]
    );

    $results = db_all(
        $conn,
        'SELECT r.*, q.title AS quiz_title, q.class AS quiz_class, c.name AS category_name
         FROM results r
         LEFT JOIN quizzes q ON q.id = r.quiz_id
         LEFT JOIN categories c ON c.id = q.category_id
         WHERE r.user_id = ?
         ORDER BY r.attempted_at ASC, r.id ASC',
        'i',
        [$studentId]
    );

    $certs = db_all(
        $conn,
        'SELECT * FROM certificates WHERE user_id = ? ORDER BY issued_at ASC, id ASC',
        'i',
        [$studentId]
    );

    $battlesPlayed = (int)db_scalar($conn, 'SELECT COUNT(*) FROM battles WHERE (challenger_id = ? OR opponent_id = ?) AND status = "completed"', 'ii', [$studentId, $studentId]);
    $battlesWon = (int)db_scalar($conn, 'SELECT COUNT(*) FROM battles WHERE winner_user_id = ? AND status = "completed"', 'i', [$studentId]);

    $tournaments = db_all(
        $conn,
        'SELECT t.title, t.status, t.winner_user_id
         FROM tournament_participants tp
         JOIN tournaments t ON t.id = tp.tournament_id
         WHERE tp.user_id = ?
         ORDER BY t.created_at ASC',
        'i',
        [$studentId]
    );
    $tournWins = 0;
    foreach ($tournaments as $tItem) {
        if ((int)($tItem['winner_user_id'] ?? 0) === $studentId) $tournWins++;
    }

    $totalQuizzes = count($results);
    $passedQuizzes = 0;
    $failedQuizzes = 0;
    $sumPct = 0.0;
    $bestPct = 0.0;
    $sumScore = 0.0;
    $sumMarks = 0.0;
    foreach ($results as $r) {
        $pct = (float)($r['percentage'] ?? 0);
        $sumPct += $pct;
        if ($pct > $bestPct) $bestPct = $pct;
        if (strtoupper((string)($r['status'] ?? '')) === 'PASS' || $pct >= 40) $passedQuizzes++;
        else $failedQuizzes++;
        $sumScore += (float)($r['score'] ?? 0);
        $sumMarks += (float)($r['total_marks'] ?? 0);
    }
    $avgPct = $totalQuizzes > 0 ? round($sumPct / $totalQuizzes, 2) : 0.0;
    $passRate = $totalQuizzes > 0 ? round(($passedQuizzes / $totalQuizzes) * 100, 1) : 0.0;

    $gradDateStr = !empty($gradRow['created_at']) ? date('d M Y', strtotime($gradRow['created_at'])) : date('d M Y');
    $finalSemLabel = $gradRow['from_sem_name'] ?? ($student['semester_name'] ?: ($student['class'] ?: 'Semester 6'));
    $reportRef = 'QC-ACAD-' . $studentId . '-' . date('Ymd');
    $isGraduated = ($student['progression_status'] ?? '') === 'graduation_completed';

    // Color Palette (Matches Official QuizCraft Certificate: Royal Blue + Cyan + Emerald + Amber + Slate)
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

    $adminSignerName = qc_get_admin_signer_name($conn);
    $pdf = new QCReportPDF($reportRef, 'QuizCraft Official Computer-Generated Academic Transcript');
    $cw = $pdf->contentWidth();
    $ml = $pdf->ML;

    // ===================== TOP OFFICIAL HEADER BANNER =====================
    $bannerH = 82.0;
    $bannerY = $pdf->H - $bannerH;
    $pdf->rect(0, $bannerY, $pdf->W, $bannerH, $navy);
    // Right accent stripe
    $pdf->rect(0, $bannerY - 3.5, $pdf->W, 3.5, $cyan);
    $pdf->rect(0, $bannerY - 3.5, $pdf->W * 0.55, 3.5, $royal);

    // Vector QuizCraft 'Q' logo mark
    $lx = $ml;
    $ly = $bannerY + 24.0;
    $pdf->rect($lx, $ly, 34, 34, $white);
    $pdf->circle($lx + 17, $ly + 17, 11.2, $royal);
    $pdf->circle($lx + 17, $ly + 17, 6.0, $white);
    $pdf->rect($lx + 19.5, $ly + 7.2, 6.8, 3.8, $sky);

    // Title block
    $pdf->text('F2', 7.8, $ml + 44, $bannerY + 52, 'QUIZCRAFT ACADEMIC MANAGEMENT SYSTEM', $sky);
    $pdf->text('F2', 16.5, $ml + 44, $bannerY + 33, 'Official Graduation & Academic Report', $white);
    $instHeader = trim(implode('  |  ', array_filter([$student['department_name'] ?? '', $student['college_name'] ?? ''])));
    $pdf->text('F1', 8.2, $ml + 44, $bannerY + 19, $instHeader !== '' ? $instHeader : 'Permanent Student Assessment Transcript', [0.78, 0.85, 0.96]);

    // Right metadata box inside banner
    $statusLabel = $isGraduated ? 'ALUMNI · GRADUATED' : strtoupper(str_replace('_', ' ', (string)($student['progression_status'] ?: 'ACTIVE')));
    $statusBg = $isGraduated ? $emerald : $amber;
    $pdf->drawBadge($pdf->W - $pdf->MR - 124, $bannerY + 46, 124, 17, $statusLabel, $statusBg, $white, 7.2);
    $pdf->text('F4', 7.6, $pdf->W - $pdf->MR, $bannerY + 31, 'REF: ' . $reportRef, $sky, 'right');
    $pdf->text('F1', 7.2, $pdf->W - $pdf->MR, $bannerY + 19, 'Issued: ' . date('d M Y, h:i A') . ' IST', [0.78, 0.85, 0.96], 'right');

    $pdf->y = $bannerY - 12.0;

    // ===================== 1. STUDENT PROFILE & ENROLLMENT =====================
    $pdf->sectionHeader('1', 'Student Profile & Enrollment');
    $profilePairs = [
        ['Full Name',        $student['name'] ?: 'N/A',                       'Enrollment No.',   $student['enrollment_number'] ?: 'N/A'],
        ['Email Address',    $student['email'] ?: 'N/A',                      'Mobile Number',    $student['mobile_number'] ?: 'N/A'],
        ['College / Campus', $student['college_name'] ?: 'N/A',               'Department',       $student['department_name'] ?: 'N/A'],
        ['Academic Session', $student['session_name'] ?: 'N/A',               'Final Semester',   $finalSemLabel],
        ['Graduated On',     $gradDateStr,                                    'Joined Date',      !empty($student['created_at']) ? date('d M Y', strtotime($student['created_at'])) : 'N/A'],
    ];

    $colHalf = $cw / 2.0;
    $rowH = 22.0;
    $boxH = count($profilePairs) * $rowH + (!empty($gradRow['reason']) ? 22.0 : 0.0);
    $boxTop = $pdf->y;
    $pdf->rect($ml, $boxTop - $boxH, $cw, $boxH, $white, $line, 0.7);

    foreach ($profilePairs as $idx => $pair) {
        $ry = $boxTop - ($idx * $rowH);
        if ($idx % 2 === 0) {
            $pdf->rect($ml + 0.5, $ry - $rowH + 0.5, $cw - 1.0, $rowH - 0.5, $softBg);
        }
        // Left cell
        $pdf->text('F2', 6.4, $ml + 9, $ry - 8.2, strtoupper($pair[0]), $muted);
        $pdf->text('F2', 8.9, $ml + 9, $ry - 17.5, mb_strimwidth((string)$pair[1], 0, 38, '...'), $ink);
        // Right cell
        $pdf->line($ml + $colHalf, $ry, $ml + $colHalf, $ry - $rowH, $line, 0.5);
        $pdf->text('F2', 6.4, $ml + $colHalf + 9, $ry - 8.2, strtoupper($pair[2]), $muted);
        $pdf->text('F2', 8.9, $ml + $colHalf + 9, $ry - 17.5, mb_strimwidth((string)$pair[3], 0, 38, '...'), $ink);
        // Horizontal divider
        if ($idx < count($profilePairs) - 1 || !empty($gradRow['reason'])) {
            $pdf->line($ml, $ry - $rowH, $ml + $cw, $ry - $rowH, $line, 0.5);
        }
    }
    if (!empty($gradRow['reason'])) {
        $ry = $boxTop - (count($profilePairs) * $rowH);
        $pdf->text('F2', 6.4, $ml + 9, $ry - 8.2, 'GRADUATION REMARKS', $muted);
        $pdf->text('F1', 8.4, $ml + 9, $ry - 17.5, mb_strimwidth((string)$gradRow['reason'], 0, 96, '...'), $ink);
    }
    $pdf->y = $boxTop - $boxH - 8.0;

    // ===================== 2. OVERALL ACADEMIC & ARENA SUMMARY =====================
    $pdf->sectionHeader('2', 'Overall Academic & Arena Summary');
    $kpiGap = 8.0;
    $kpiW = ($cw - ($kpiGap * 3)) / 4.0;
    $kpiH = 46.0;
    $kpis = [
        ['QUIZZES TAKEN',       (string)$totalQuizzes, $passedQuizzes . ' Passed  |  ' . $failedQuizzes . ' Failed', $royal],
        ['PASS RATE',           number_format($passRate, 1) . '%', 'Cumulative: ' . (int)$sumScore . ' / ' . (int)$sumMarks, $emerald],
        ['AVERAGE SCORE',       number_format($avgPct, 1) . '%', 'Best Score: ' . number_format($bestPct, 1) . '%', $cyan],
        ['CERTIFICATES EARNED', (string)count($certs), 'Verified Credentials', $amber],
    ];
    $ky = $pdf->y - $kpiH;
    foreach ($kpis as $i => $k) {
        $kx = $ml + $i * ($kpiW + $kpiGap);
        $pdf->rect($kx, $ky, $kpiW, $kpiH, $softBg, $line, 0.6);
        $pdf->rect($kx, $ky + $kpiH - 3.0, $kpiW, 3.0, $k[3]);
        $pdf->text('F2', 6.2, $kx + 8, $ky + $kpiH - 12.0, $k[0], $muted);
        $pdf->text('F2', 15.0, $kx + 8, $ky + 16.0, $k[1], $k[3]);
        $pdf->text('F1', 7.0, $kx + 8, $ky + 6.0, $k[2], $muted);
    }
    $pdf->y = $ky - 6.0;

    // Secondary arena summary strip
    $stripH = 21.0;
    $sy = $pdf->y - $stripH;
    $pdf->rect($ml, $sy, $cw, $stripH, $white, $line, 0.6);
    $arenaItems = [
        'Tournaments: ' . count($tournaments) . ' (' . $tournWins . ' Won)',
        '1v1 Battles: ' . $battlesPlayed . ' (' . $battlesWon . ' Won)',
        'Level ' . (int)$student['level'] . '  |  ' . (int)$student['xp'] . ' XP',
        'Coins Balance: ' . (int)$student['coins'],
    ];
    $segW = $cw / 4.0;
    foreach ($arenaItems as $i => $txt) {
        if ($i > 0) $pdf->line($ml + $i * $segW, $sy + 4, $ml + $i * $segW, $sy + $stripH - 4, $line, 0.5);
        $pdf->text('F2', 7.6, $ml + $i * $segW + $segW / 2.0, $sy + 7.5, $txt, $ink, 'center');
    }
    $pdf->y = $sy - 8.0;

    // ===================== 3. SEMESTER PROGRESSION HISTORY TABLE =====================
    $drawProgHeader = function (QCReportPDF $p) use ($ml, $cw, $royal, $white) {
        $h = 18.0;
        $y = $p->y - $h;
        $p->rect($ml, $y, $cw, $h, $royal);
        $p->text('F2', 7.5, $ml + 8,   $y + 5.8, 'DATE', $white);
        $p->text('F2', 7.5, $ml + 78,  $y + 5.8, 'TYPE', $white);
        $p->text('F2', 7.5, $ml + 158, $y + 5.8, 'TRANSITION', $white);
        $p->text('F2', 7.5, $ml + 296, $y + 5.8, 'REMARKS / NOTES', $white);
        $p->y = $y;
    };

    $pdf->sectionHeader('3', 'Semester Progression & Promotion History');
    if (!$progHistory) {
        $pdf->rect($ml, $pdf->y - 22, $cw, 22, $softBg, $line, 0.5);
        $pdf->text('F1', 8.5, $ml + 12, $pdf->y - 14, 'No semester progression events recorded.', $muted);
        $pdf->y -= 28.0;
    } else {
        $pdf->ensureSpace(40.0);
        $drawProgHeader($pdf);
        foreach ($progHistory as $idx => $ph) {
            $dt = !empty($ph['created_at']) ? date('d M Y', strtotime($ph['created_at'])) : '-';
            $from = $ph['from_sem_name'] ?: 'Initial';
            $to = $ph['to_sem_name'] ?: ($ph['promotion_type'] === 'graduation' ? 'Graduated' : '-');
            $type = ucfirst(str_replace('_', ' ', (string)$ph['promotion_type']));
            $reasonLines = qc_pdf_wrap_line((string)($ph['reason'] ?: '-'), 46);
            $rH = max(19.0, count($reasonLines) * 9.5 + 8.0);
            if (!empty($ph['is_reversed'])) $rH = max($rH, 25.0);
            $pdf->ensureSpace($rH, $drawProgHeader);
            $ry = $pdf->y - $rH;
            $bg = ($idx % 2 === 1) ? $altRow : $white;
            $pdf->rect($ml, $ry, $cw, $rH, $bg, $line, 0.45);
            $midY = $ry + $rH - 11.5;
            $pdf->text('F1', 7.8, $ml + 8, $midY, $dt, $muted);
            $pdf->text('F2', 7.8, $ml + 78, $midY, mb_strimwidth($type, 0, 14, '..'), !empty($ph['is_reversed']) ? $crimson : ($ph['promotion_type'] === 'graduation' ? $emerald : $royal));
            $transTxt = mb_strimwidth($from . ' -> ' . $to, 0, 27, '..');
            $pdf->text('F1', 7.8, $ml + 158, $midY, $transTxt, $ink);
            if (!empty($ph['is_reversed'])) {
                $pdf->drawBadge($ml + 158, $ry + 3.0, 44, 9.5, 'REVERSED', $crimsonBg, $crimson, 5.4);
            }
            $ny = $ry + $rH - 11.5;
            foreach ($reasonLines as $rl) {
                $pdf->text('F1', 7.5, $ml + 296, $ny, $rl, $muted);
                $ny -= 9.5;
            }
            $pdf->y = $ry;
        }
        $pdf->y -= 6.0;
    }

    // ===================== 4. COMPLETE QUIZ ASSESSMENT TRANSCRIPT =====================
    $drawQuizHeader = function (QCReportPDF $p) use ($ml, $cw, $royal, $white) {
        $h = 18.0;
        $y = $p->y - $h;
        $p->rect($ml, $y, $cw, $h, $royal);
        $p->text('F2', 7.5, $ml + 8,   $y + 5.8, '#', $white);
        $p->text('F2', 7.5, $ml + 32,  $y + 5.8, 'QUIZ TITLE', $white);
        $p->text('F2', 7.5, $ml + 310, $y + 5.8, 'SCORE', $white, 'right');
        $p->text('F2', 7.5, $ml + 368, $y + 5.8, 'PCT', $white, 'right');
        $p->text('F2', 7.5, $ml + 412, $y + 5.8, 'STATUS', $white, 'center');
        $p->text('F2', 7.5, $ml + $cw - 8, $y + 5.8, 'DATE', $white, 'right');
        $p->y = $y;
    };

    $pdf->sectionHeader('4', 'Complete Quiz Assessment Transcript');
    if (!$results) {
        $pdf->rect($ml, $pdf->y - 22, $cw, 22, $softBg, $line, 0.5);
        $pdf->text('F1', 8.5, $ml + 12, $pdf->y - 14, 'No quiz attempts recorded during enrollment.', $muted);
        $pdf->y -= 28.0;
    } else {
        // Keep section heading + header + at least 1 row together!
        $pdf->ensureSpace(40.0);
        $drawQuizHeader($pdf);
        foreach ($results as $idx => $r) {
            $rH = 19.5;
            $pdf->ensureSpace($rH, $drawQuizHeader);
            $ry = $pdf->y - $rH;
            $bg = ($idx % 2 === 1) ? $altRow : $white;
            $pdf->rect($ml, $ry, $cw, $rH, $bg, $line, 0.45);
            $title = mb_strimwidth((string)($r['quiz_title'] ?: 'Quiz #' . (int)$r['quiz_id']), 0, 44, '...');
            $scoreTxt = (string)($r['score'] ?? 0) . ' / ' . (string)($r['total_marks'] ?? 0);
            $pctVal = (float)($r['percentage'] ?? 0);
            $pctTxt = number_format($pctVal, 1) . '%';
            $isPass = (strtoupper((string)($r['status'] ?? '')) === 'PASS' || $pctVal >= 40);
            $dtTxt = !empty($r['attempted_at']) ? date('d M Y', strtotime($r['attempted_at'])) : '-';

            $pdf->text('F1', 8.0, $ml + 8, $ry + 6.5, (string)($idx + 1), $muted);
            $pdf->text('F2', 8.2, $ml + 32, $ry + 6.5, $title, $ink);
            $pdf->text('F2', 8.0, $ml + 310, $ry + 6.5, $scoreTxt, $ink, 'right');
            $pdf->text('F2', 8.0, $ml + 368, $ry + 6.5, $pctTxt, $isPass ? $emerald : $crimson, 'right');
            $pdf->drawBadge($ml + 390, $ry + 3.8, 44, 12, $isPass ? 'PASS' : 'FAIL', $isPass ? $emeraldBg : $crimsonBg, $isPass ? $emerald : $crimson, 6.4);
            $pdf->text('F1', 7.8, $ml + $cw - 8, $ry + 6.5, $dtTxt, $muted, 'right');
            $pdf->y = $ry;
        }
        $pdf->y -= 6.0;
    }

    // ===================== 5. CERTIFICATES EARNED TABLE =====================
    $drawCertHeader = function (QCReportPDF $p) use ($ml, $cw, $royal, $white) {
        $h = 18.0;
        $y = $p->y - $h;
        $p->rect($ml, $y, $cw, $h, $royal);
        $p->text('F2', 7.5, $ml + 8,   $y + 5.8, '#', $white);
        $p->text('F2', 7.5, $ml + 28,  $y + 5.8, 'CERTIFICATE CODE', $white);
        $p->text('F2', 7.5, $ml + 146, $y + 5.8, 'TYPE', $white);
        $p->text('F2', 7.5, $ml + 258, $y + 5.8, 'TITLE / EVENT', $white);
        $p->text('F2', 7.5, $ml + $cw - 8, $y + 5.8, 'ISSUED', $white, 'right');
        $p->y = $y;
    };

    $pdf->sectionHeader('5', 'Verified Certificates Earned');
    if (!$certs) {
        $pdf->rect($ml, $pdf->y - 22, $cw, 22, $softBg, $line, 0.5);
        $pdf->text('F1', 8.5, $ml + 12, $pdf->y - 14, 'No certificates issued yet.', $muted);
        $pdf->y -= 28.0;
    } else {
        $pdf->ensureSpace(40.0);
        $drawCertHeader($pdf);
        foreach ($certs as $idx => $ct) {
            $rH = 19.5;
            $pdf->ensureSpace($rH, $drawCertHeader);
            $ry = $pdf->y - $rH;
            $bg = ($idx % 2 === 1) ? $altRow : $white;
            $pdf->rect($ml, $ry, $cw, $rH, $bg, $line, 0.45);
            $cDate = !empty($ct['issued_at']) ? date('d M Y', strtotime($ct['issued_at'])) : '-';
            $cType = ucwords(str_replace('_', ' ', (string)($ct['type'] ?? 'Certificate')));
            $cTitle = mb_strimwidth((string)($ct['title'] ?? 'Achievement'), 0, 34, '...');
            $cCode = (string)($ct['certificate_code'] ?? '');

            $pdf->text('F1', 8.0, $ml + 8, $ry + 6.5, (string)($idx + 1), $muted);
            $pdf->text('F4', 7.4, $ml + 28, $ry + 6.5, mb_strimwidth($cCode, 0, 20, '..'), $royal);
            $pdf->text('F1', 7.8, $ml + 146, $ry + 6.5, mb_strimwidth($cType, 0, 22, '..'), $ink);
            $pdf->text('F2', 8.0, $ml + 258, $ry + 6.5, $cTitle, $ink);
            $pdf->text('F1', 7.8, $ml + $cw - 8, $ry + 6.5, $cDate, $muted, 'right');
            $pdf->y = $ry;
        }
        $pdf->y -= 6.0;
    }

    // ===================== 6. TOURNAMENT PARTICIPATION TABLE =====================
    $drawTournHeader = function (QCReportPDF $p) use ($ml, $cw, $royal, $white) {
        $h = 18.0;
        $y = $p->y - $h;
        $p->rect($ml, $y, $cw, $h, $royal);
        $p->text('F2', 7.5, $ml + 8,   $y + 5.8, '#', $white);
        $p->text('F2', 7.5, $ml + 32,  $y + 5.8, 'TOURNAMENT NAME', $white);
        $p->text('F2', 7.5, $ml + 356, $y + 5.8, 'STANDING', $white, 'center');
        $p->text('F2', 7.5, $ml + $cw - 8, $y + 5.8, 'STATUS', $white, 'right');
        $p->y = $y;
    };

    $pdf->sectionHeader('6', 'Tournament Participation');
    if (!$tournaments) {
        $pdf->rect($ml, $pdf->y - 22, $cw, 22, $softBg, $line, 0.5);
        $pdf->text('F1', 8.5, $ml + 12, $pdf->y - 14, 'No tournament participation recorded.', $muted);
        $pdf->y -= 28.0;
    } else {
        $pdf->ensureSpace(40.0);
        $drawTournHeader($pdf);
        foreach ($tournaments as $idx => $tm) {
            $rH = 19.5;
            $pdf->ensureSpace($rH, $drawTournHeader);
            $ry = $pdf->y - $rH;
            $bg = ($idx % 2 === 1) ? $altRow : $white;
            $pdf->rect($ml, $ry, $cw, $rH, $bg, $line, 0.45);
            $isChamp = ((int)($tm['winner_user_id'] ?? 0) === $studentId);
            $tmTitle = mb_strimwidth((string)$tm['title'], 0, 48, '...');
            $tmStatus = ucfirst(str_replace('_', ' ', (string)$tm['status']));

            $pdf->text('F1', 8.0, $ml + 8, $ry + 6.5, (string)($idx + 1), $muted);
            $pdf->text('F2', 8.2, $ml + 32, $ry + 6.5, $tmTitle, $ink);
            $pdf->drawBadge($ml + 318, $ry + 3.8, 76, 12, $isChamp ? 'CHAMPION' : 'PARTICIPANT', $isChamp ? $amberBg : $softBg, $isChamp ? $amber : $muted, 6.2);
            $pdf->text('F1', 7.8, $ml + $cw - 8, $ry + 6.5, $tmStatus, $muted, 'right');
            $pdf->y = $ry;
        }
        $pdf->y -= 8.0;
    }

    // ===================== OFFICIAL ATTESTATION & SIGNATURE BLOCK =====================
    $pdf->ensureSpace(64.0);
    $sigBoxY = $pdf->y - 54.0;
    $pdf->rect($ml, $sigBoxY, $cw, 50.0, $softBg, $line, 0.6);

    // Date on left
    $pdf->text('F2', 9.2, $ml + 85, $sigBoxY + 26, $gradDateStr, $royal, 'center');
    $pdf->line($ml + 26, $sigBoxY + 20, $ml + 144, $sigBoxY + 20, $muted, 0.7);
    $pdf->text('F1', 7.2, $ml + 85, $sigBoxY + 10, 'Date of Issue', $muted, 'center');

    // Center verification notice
    $pdf->text('F2', 7.5, $ml + $cw / 2.0, $sigBoxY + 31, 'OFFICIALLY VERIFIED RECORD', $royal, 'center');
    $pdf->text('F1', 7.0, $ml + $cw / 2.0, $sigBoxY + 20.5, 'Verify any certificate code at:', $muted, 'center');
    $verifyUrl = function_exists('base_url') ? base_url('verify.php') : 'QuizCraft Online Portal';
    $pdf->text('F1', 6.8, $ml + $cw / 2.0, $sigBoxY + 11, mb_strimwidth($verifyUrl, 0, 48, '...'), $cyan, 'center');

    // Plain-name Admin Signatory on right (NO cursive/design signature)
    $pdf->text('F2', 11.0, $ml + $cw - 85, $sigBoxY + 26, mb_strimwidth($adminSignerName, 0, 26, '...'), $ink, 'center');
    $pdf->line($ml + $cw - 144, $sigBoxY + 20, $ml + $cw - 26, $sigBoxY + 20, $muted, 0.7);
    $pdf->text('F1', 7.2, $ml + $cw - 85, $sigBoxY + 10, 'Administrator', $muted, 'center');

    $pdfBytes = $pdf->output();
    $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string)$student['name']) ?: ('Student_' . $studentId);
    $filename = 'QuizCraft_Academic_Report_' . $safeName . '.pdf';

    // Save copy in private storage
    $relPath = '';
    if (function_exists('qc_private_storage_root')) {
        $dir = rtrim(qc_private_storage_root(), '/\\') . '/graduation_reports';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $fullPath = $dir . '/' . $filename;
        if (@file_put_contents($fullPath, $pdfBytes) !== false) {
            $relPath = 'graduation_reports/' . $filename;
        }
    }

    return [
        'ok' => true,
        'error' => '',
        'path' => $relPath,
        'filename' => $filename,
        'pdf_bytes' => $pdfBytes,
        'student' => $student,
        'summary' => [
            'final_semester' => $finalSemLabel,
            'graduated_date' => $gradDateStr,
            'total_quizzes' => $totalQuizzes,
            'passed_quizzes' => $passedQuizzes,
            'avg_pct' => $avgPct,
            'pass_rate' => $passRate,
            'certificates' => count($certs),
            'report_ref' => $reportRef,
        ],
    ];
}

/**
 * Generates and emails a student's complete graduation academic report PDF to their registered email.
 * Never throws so automated graduation transactions always complete cleanly.
 */
function qc_send_graduation_report_email(mysqli $conn, int $studentId, ?string $customReason = null): array
{
    try {
        $built = qc_build_student_academic_pdf($conn, $studentId);
        if (empty($built['ok'])) {
            return ['ok' => false, 'message' => $built['error'] ?? 'Could not build academic report PDF.'];
        }
        $stu = $built['student'];
        $sum = $built['summary'];
        $email = (string)($stu['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Student does not have a valid email address.'];
        }

        $details = [
            'Student Name' => $stu['name'],
            'Enrollment #' => $stu['enrollment_number'] ?: 'N/A',
            'Department' => $stu['department_name'] ?: 'N/A',
            'Final Semester' => $sum['final_semester'],
            'Graduation Date' => $sum['graduated_date'],
            'Quizzes Completed' => $sum['total_quizzes'] . ' (' . $sum['passed_quizzes'] . ' passed)',
            'Average Score' => $sum['avg_pct'] . '% (Pass Rate: ' . $sum['pass_rate'] . '%)',
            'Certificates Earned' => (string)$sum['certificates'],
            'Report Reference' => $sum['report_ref'],
        ];
        if ($customReason) {
            $details['Remarks'] = $customReason;
        }

        $rowsHtml = '';
        foreach ($details as $label => $value) {
            $rowsHtml .= '<tr>'
                . '<td style="padding:9px 12px;border-bottom:1px solid #1E293B;color:#94A3B8;font-size:12px;font-weight:600;width:40%;">' . htmlspecialchars((string)$label, ENT_QUOTES, 'UTF-8') . '</td>'
                . '<td style="padding:9px 12px;border-bottom:1px solid #1E293B;color:#F8FAFC;font-size:13px;font-weight:600;">' . htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') . '</td>'
                . '</tr>';
        }

        $safeFilename = htmlspecialchars($built['filename'], ENT_QUOTES, 'UTF-8');
        $bodyHtml = '<p style="margin:0 0 14px;color:#CBD5E1;font-size:14px;line-height:1.6;">'
            . 'Congratulations on completing <strong style="color:#F8FAFC;">' . htmlspecialchars((string)$sum['final_semester'], ENT_QUOTES, 'UTF-8') . '</strong>! '
            . 'Your complete official QuizCraft Academic &amp; Graduation Report has been generated as a downloadable PDF and attached to this email for your permanent records.'
            . '</p>'
            . '<div style="margin:14px 0 18px;padding:11px 14px;background:#0F172A;border:1px solid #0EA5E9;border-radius:10px;color:#7DD3FC;font-size:13px;">'
            . '&#128206; <strong>Attached PDF:</strong> <span style="color:#F8FAFC;">' . $safeFilename . '</span>'
            . '</div>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;background:#0F172A;border:1px solid #1E293B;border-radius:10px;overflow:hidden;">'
            . $rowsHtml
            . '</table>';

        $html = render_quizcraft_master_email([
            'badge' => 'GRADUATION & ALUMNI',
            'badge_color' => '#38BDF8',
            'recipient_name' => (string)$stu['name'],
            'headline' => 'Congratulations on Graduating!',
            'body_html' => $bodyHtml,
            'cta_text' => 'Open Student Portal',
            'cta_url' => function_exists('base_url') ? base_url('login.php') : '#',
            'footer_note' => 'Attached file: ' . $built['filename'] . ' — keep this PDF for your academic portfolio and verification.',
        ]);

        $subject = 'Congratulations ' . $stu['name'] . ' — Full Academic Graduation Report PDF | QuizCraft';
        [$sent, $msg] = send_mail_with_attachment($email, $subject, $html, $built['pdf_bytes'], $built['filename'], 'application/pdf');

        if (function_exists('audit_log')) {
            audit_log(
                $conn,
                $sent ? 'GRADUATION_REPORT_EMAILED' : 'GRADUATION_REPORT_EMAIL_FAILED',
                (int)(function_exists('current_user') ? (current_user()['id'] ?? 0) : 0) ?: null,
                'user',
                $studentId,
                ($sent ? 'Emailed ' : 'Failed emailing ') . $built['filename'] . ' to ' . $email . ' — ' . $msg
            );
        }

        return ['ok' => $sent, 'message' => $msg, 'filename' => $built['filename']];
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}
