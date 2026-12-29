<?php
/**
 * QuizCraft - Pure-PHP Vector Landscape PDF Certificate Generator (%PDF-1.4)
 * Navy & Gold QuizCraft Certificate template with:
 *   - Golden trophy cup + laurel wreaths + curved navy/gold banner ribbons
 *   - Tilted QUIZ clipboard & glowing lightbulb illustrations
 *   - Plain upright signatory name ONLY (Subject Teacher or Administrator)
 *   - Gold scalloped star seal with navy ribbons
 *   - Embedded offline scannable vector QR code pointing to verify.php?code=...
 */

require_once __DIR__ . '/qr_matrix.php';

function qc_pdf_escape(string $text): string
{
    $clean = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
    if ($clean === false) {
        $clean = preg_replace('/[^\x20-\x7E]/', '', $text) ?? '';
    }
    $clean = str_replace(["\r", "\n", "\t"], ' ', $clean);
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
}

function qc_pdf_wrap(string $text, int $maxChars = 66): array
{
    $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');
    if ($text === '') {
        return [];
    }
    return explode("\n", wordwrap($text, $maxChars, "\n", true));
}

function qc_pdf_rgb(float $r, float $g, float $b, bool $stroke = false): string
{
    return sprintf("%.3F %.3F %.3F %s\n", $r, $g, $b, $stroke ? 'RG' : 'rg');
}

function qc_pdf_approx_w(string $font, float $size, string $text): float
{
    $isAllCaps = ($text !== '' && strtoupper($text) === $text && preg_match('/[A-Z]/', $text));
    $factor = match ($font) {
        'F2' => $isAllCaps ? 0.650 : 0.555, // Helvetica-Bold
        'F3' => 0.485,                       // Times-BoldItalic
        'F4' => 0.455,                       // Times-Italic
        'F5' => $isAllCaps ? 0.695 : 0.530, // Times-Bold (caps wider!)
        default => $isAllCaps ? 0.620 : 0.495,
    };
    return strlen($text) * $size * $factor;
}

function qc_pdf_text_center(string $font, float $size, float $cx, float $y, string $text, float $r, float $g, float $b): string
{
    $esc = qc_pdf_escape($text);
    $x = $cx - (qc_pdf_approx_w($font, $size, $text) / 2.0);
    return "BT /{$font} " . sprintf('%.1F', $size) . " Tf\n"
        . qc_pdf_rgb($r, $g, $b)
        . sprintf("%.2F %.2F Td (%s) Tj ET\n", $x, $y, $esc);
}

function qc_pdf_text_left(string $font, float $size, float $x, float $y, string $text, float $r, float $g, float $b): string
{
    $esc = qc_pdf_escape($text);
    return "BT /{$font} " . sprintf('%.1F', $size) . " Tf\n"
        . qc_pdf_rgb($r, $g, $b)
        . sprintf("%.2F %.2F Td (%s) Tj ET\n", $x, $y, $esc);
}

function qc_pdf_circle(float $cx, float $cy, float $r, bool $stroke = false): string
{
    $k = 0.5522847498 * $r;
    $op = $stroke ? 'S' : 'f';
    return sprintf(
        "%.2F %.2F m\n%.2F %.2F %.2F %.2F %.2F %.2F c\n%.2F %.2F %.2F %.2F %.2F %.2F c\n%.2F %.2F %.2F %.2F %.2F %.2F c\n%.2F %.2F %.2F %.2F %.2F %.2F c\n%s\n",
        $cx + $r, $cy,
        $cx + $r, $cy + $k, $cx + $k, $cy + $r, $cx, $cy + $r,
        $cx - $k, $cy + $r, $cx - $r, $cy + $k, $cx - $r, $cy,
        $cx - $r, $cy - $k, $cx - $k, $cy - $r, $cx, $cy - $r,
        $cx + $k, $cy - $r, $cx + $r, $cy - $k, $cx + $r, $cy,
        $op
    );
}

function qc_pdf_star(float $cx, float $cy, float $outerR, float $innerR, float $angleOffsetDeg = 90.0): string
{
    $out = '';
    for ($i = 0; $i < 10; $i++) {
        $r = ($i % 2 === 0) ? $outerR : $innerR;
        $a = deg2rad($angleOffsetDeg + $i * 36.0);
        $px = $cx + cos($a) * $r;
        $py = $cy + sin($a) * $r;
        $out .= ($i === 0 ? sprintf("%.2F %.2F m\n", $px, $py) : sprintf("%.2F %.2F l\n", $px, $py));
    }
    return $out . "h f\n";
}

function qc_pdf_laurel_leaf(float $cx, float $cy, float $len, float $wid, float $angleDeg): string
{
    $a = deg2rad($angleDeg);
    $ca = cos($a);
    $sa = sin($a);
    $nx = -$sa;
    $ny = $ca;

    $tx = $cx + $ca * $len;
    $ty = $cy + $sa * $len;
    $m1x = $cx + $ca * ($len * 0.42) + $nx * $wid;
    $m1y = $cy + $sa * ($len * 0.42) + $ny * $wid;
    $m2x = $cx + $ca * ($len * 0.42) - $nx * $wid;
    $m2y = $cy + $sa * ($len * 0.42) - $ny * $wid;

    return sprintf(
        "%.2F %.2F m %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F %.2F %.2F %.2F %.2F c h f\n",
        $cx, $cy,
        $m1x, $m1y, $m1x, $m1y, $tx, $ty,
        $m2x, $m2y, $m2x, $m2y, $cx, $cy
    );
}

/**
 * Generates raw PDF binary string for a QuizCraft Navy & Gold Certificate with scannable QR code.
 */
function qc_build_certificate_pdf(array $cert, array $user = [], array $signer = []): string
{
    $name = trim((string)($user['name'] ?? $cert['student_name'] ?? 'Student'));
    if ($name === '') {
        $name = 'Student';
    }
    $signerName = trim((string)($signer['name'] ?? $cert['signer_name'] ?? 'Administrator')) ?: 'Administrator';
    $signerRole = trim((string)($signer['role'] ?? $cert['signer_role'] ?? 'Administrator')) ?: 'Administrator';
    $enrollment = trim((string)($user['enrollment_number'] ?? $cert['enrollment_number'] ?? ''));
    $title = trim((string)($cert['title'] ?? 'Quiz Achievement'));
    $subtitle = trim((string)($cert['subtitle'] ?? ''));
    $scoreText = trim((string)($cert['score_text'] ?? ''));
    $code = trim((string)($cert['certificate_code'] ?? 'QC-CERT'));
    $date = date('d M Y', strtotime((string)($cert['issued_at'] ?? 'now')));
    $type = (string)($cert['type'] ?? 'quiz');

    $verifyUrl = function_exists('cert_verify_url')
        ? cert_verify_url($code)
        : (function_exists('base_url') ? base_url('verify.php?code=' . urlencode($code)) : 'verify.php?code=' . urlencode($code));

    $goldRibbonText = match ($type) {
        'tournament_champion'    => 'OF CHAMPIONSHIP',
        'tournament_participant' => 'OF PARTICIPATION',
        'battle'                 => 'OF VICTORY',
        default                  => 'OF ACHIEVEMENT',
    };

    $actionLine = match ($type) {
        'tournament_champion'    => 'won the Champion title in',
        'tournament_participant' => 'successfully participated in',
        'battle'                 => 'won the 1v1 Quiz Battle in',
        default                  => 'successfully completed the quiz',
    };

    $instParts = array_filter([
        trim((string)($cert['department_name'] ?? '')),
        trim((string)($cert['college_name'] ?? '')),
    ]);
    $instText = implode(' | ', $instParts);

    $detailParts = [];
    if ($scoreText !== '') {
        $detailParts[] = rtrim($scoreText, '. ');
    } elseif ($subtitle !== '') {
        $detailParts[] = rtrim($subtitle, '. ');
    }
    if ($enrollment !== '') {
        $detailParts[] = 'Enrollment: ' . $enrollment;
    }
    if ($instText !== '') {
        $detailParts[] = $instText;
    }
    $detailLine = implode('  |  ', $detailParts);

    // Palette
    $navy = [0.039, 0.133, 0.255];      // Deep rich navy #0A2241
    $navyMid = [0.075, 0.200, 0.365];   // Mid navy accent
    $gold = [0.851, 0.678, 0.267];      // Warm bright gold #D9AD44
    $goldDark = [0.690, 0.502, 0.133];  // Deep burnished gold #B08022
    $goldLight = [0.957, 0.831, 0.455]; // Shimmer gold #F4D474
    $goldPale = [0.976, 0.902, 0.659];
    $ivory = [0.992, 0.988, 0.969];     // Warm cream parchment #FCFBF7
    $softQ = [0.680, 0.785, 0.895];     // Soft floating blue '?'

    $s = '';

    // 1. Warm ivory cream background + subtle flowing parchment arcs
    $s .= qc_pdf_rgb($ivory[0], $ivory[1], $ivory[2]) . "0 0 842 595 re f\n";
    $s .= qc_pdf_rgb(0.965, 0.960, 0.941);
    $s .= "0 180 m 220 340 420 500 590 595 c 0 595 l h f\n";
    $s .= qc_pdf_rgb(0.958, 0.956, 0.945);
    $s .= "842 420 m 640 240 460 110 310 0 c 842 0 l h f\n";

    // 2. Top-Left sweeping Deep Navy & Gold corner waves
    $s .= qc_pdf_rgb($navyMid[0], $navyMid[1], $navyMid[2]);
    $s .= "0 415 m 95 495 215 555 340 595 c 0 595 l h f\n";
    $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2]);
    $s .= "0 448 m 82 512 190 562 308 595 c 0 595 l h f\n";
    // Flowing gold wave ribbon cutting across top-left
    $s .= qc_pdf_rgb($goldDark[0], $goldDark[1], $goldDark[2]);
    $s .= "0 400 m 88 486 196 544 300 595 c 272 595 l 174 548 76 492 0 422 c h f\n";
    $s .= qc_pdf_rgb($goldLight[0], $goldLight[1], $goldLight[2]);
    $s .= "0 412 m 82 492 184 548 282 595 c 264 595 l 168 552 74 498 0 426 c h f\n";

    // 3. Bottom-Right sweeping Deep Navy & Gold corner waves
    // Kept cleanly to right of Date column (x=660, y=94 stays well in cream!)
    $s .= qc_pdf_rgb($navyMid[0], $navyMid[1], $navyMid[2]);
    $s .= "505 0 m 628 48 742 124 842 246 c 842 0 l h f\n";
    $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2]);
    $s .= "540 0 m 656 42 758 112 842 214 c 842 0 l h f\n";
    // Gold ribbon sweeping along bottom-right edge
    $s .= qc_pdf_rgb($goldDark[0], $goldDark[1], $goldDark[2]);
    $s .= "518 0 m 642 46 750 120 842 242 c 842 266 l 744 138 630 58 492 0 c h f\n";
    $s .= qc_pdf_rgb($goldLight[0], $goldLight[1], $goldLight[2]);
    $s .= "508 0 m 636 52 746 128 842 252 c 842 262 l 746 142 634 62 498 0 c h f\n";

    // 4. Outer crisp Gold Border Frame
    $s .= qc_pdf_rgb($gold[0], $gold[1], $gold[2], true) . "1.8 w\n";
    $s .= "12 12 818 571 re S\n";

    // 5. Top-Right QuizCraft Brand Badge (clean margin from gold border)
    $bx = 696.0;
    $by = 524.0;
    $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2]) . sprintf("%.2F %.2F 30 30 re f\n", $bx, $by);
    $s .= qc_pdf_rgb($goldLight[0], $goldLight[1], $goldLight[2]) . qc_pdf_circle($bx + 15, $by + 15, 10.2);
    $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2]) . qc_pdf_circle($bx + 15, $by + 15, 5.5);
    $s .= qc_pdf_rgb($ivory[0], $ivory[1], $ivory[2]) . sprintf("%.2F %.2F 6.2 3.5 re f\n", $bx + 17.8, $by + 6.2);
    $s .= qc_pdf_text_left('F2', 11.5, $bx + 36, $by + 15.5, 'Quiz', $navy[0], $navy[1], $navy[2]);
    $s .= qc_pdf_text_left('F2', 11.5, $bx + 36 + 25.0, $by + 15.5, 'Craft', $goldDark[0], $goldDark[1], $goldDark[2]);
    $s .= qc_pdf_text_left('F1', 6.8, $bx + 36, $by + 5.5, 'VERIFIED CREDENTIAL', 0.42, 0.48, 0.56);

    // 6. Top-Center Golden Trophy Cup + Laurel Wreaths + Gold Stars
    $cx = 421.0;

    // Gold flanking stars
    $s .= qc_pdf_rgb($gold[0], $gold[1], $gold[2]);
    $s .= qc_pdf_star(274, 514, 7.5, 3.2);
    $s .= qc_pdf_star(306, 518, 9.5, 4.0);
    $s .= qc_pdf_star(536, 518, 9.5, 4.0);
    $s .= qc_pdf_star(568, 514, 7.5, 3.2);

    // Laurel wreath stems
    $s .= qc_pdf_rgb($goldDark[0], $goldDark[1], $goldDark[2], true) . "1.6 w\n";
    $s .= "374 470 m 344 484 334 514 342 544 c S\n";
    $s .= "468 470 m 498 484 508 514 500 544 c S\n";

    // Laurel leaves (left & right symmetrical)
    $s .= qc_pdf_rgb($gold[0], $gold[1], $gold[2]);
    $leafPts = [
        [366, 474, 15, 3.5, 165], [357, 480, 15, 3.5, 145], [349, 489, 15, 3.5, 128],
        [343, 500, 14, 3.4, 112], [339, 512, 14, 3.4, 98],  [338, 524, 13, 3.2, 86],
        [340, 536, 12, 3.0, 72],
        [368, 476, 14, 3.3, 125], [359, 485, 14, 3.3, 108], [352, 496, 13, 3.2, 92],
        [347, 509, 13, 3.1, 78],  [346, 521, 12, 3.0, 62],  [347, 533, 11, 2.8, 48],
    ];
    foreach ($leafPts as [$lx, $ly, $ll, $lw, $la]) {
        $s .= qc_pdf_laurel_leaf($lx, $ly, $ll, $lw, $la);
        // Mirror around cx=421
        $s .= qc_pdf_laurel_leaf(2 * $cx - $lx, $ly, $ll, $lw, 180.0 - $la);
    }

    // Trophy Cup (centered at cx=421, resting above banner at y=476)
    // Handles
    $s .= qc_pdf_rgb($goldDark[0], $goldDark[1], $goldDark[2], true) . "2.8 w\n";
    $s .= "395 544 m 374 544 374 514 396 510 c S\n";
    $s .= "447 544 m 468 544 468 514 446 510 c S\n";
    // Pedestal base
    $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2]) . "398 475 46 13 re f\n";
    $s .= qc_pdf_rgb($goldDark[0], $goldDark[1], $goldDark[2]) . "403 488 36 5 re f\n";
    // Stem
    $s .= qc_pdf_rgb($gold[0], $gold[1], $gold[2]);
    $s .= "416 493 m 426 493 l 429 506 l 413 506 l h f\n";
    $s .= qc_pdf_rgb($goldDark[0], $goldDark[1], $goldDark[2]) . "408 492 26 4 re f\n";
    // Bowl
    $s .= qc_pdf_rgb($gold[0], $gold[1], $gold[2]);
    $s .= "391 558 m 451 558 l 451 524 440 503 421 503 c 402 503 391 524 391 558 c h f\n";
    // Glossy left highlight & right shade on cup bowl
    $s .= qc_pdf_rgb($goldLight[0], $goldLight[1], $goldLight[2]);
    $s .= "398 556 m 411 556 l 412 522 414 509 418 506 c 405 508 397 526 398 556 c h f\n";
    $s .= qc_pdf_rgb($goldDark[0], $goldDark[1], $goldDark[2]);
    $s .= "437 556 m 449 556 l 449 526 440 508 426 505 c 433 511 436 527 437 556 c h f\n";
    // Top rim ellipse bar
    $s .= qc_pdf_rgb($goldPale[0], $goldPale[1], $goldPale[2]) . "389 556 64 5 re f\n";
    $s .= qc_pdf_rgb($goldDark[0], $goldDark[1], $goldDark[2], true) . "0.8 w\n389 556 64 5 re S\n";

    // 7. Curved Navy & Gold Banner Ribbons (Heart of the Template!)
    // Swallowtail navy side tails (drawn behind main curved banner)
    $s .= qc_pdf_rgb(0.025, 0.090, 0.180);
    $s .= "180 446 m 236 456 l 236 402 l 180 392 l 200 419 l h f\n";
    $s .= "662 446 m 606 456 l 606 402 l 662 392 l 642 419 l h f\n";
    // Main curved navy banner
    $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2]);
    $s .= "224 460 m 345 480 497 480 618 460 c 618 400 l 497 420 345 420 224 400 c h f\n";
    // Crisp white/gold hairline trim inside navy banner
    $s .= qc_pdf_rgb($gold[0], $gold[1], $gold[2], true) . "0.9 w\n";
    $s .= "228 456 m 346 475 496 475 614 456 c S\n";
    $s .= "228 405 m 346 424 496 424 614 405 c S\n";

    // Banner title: CERTIFICATE (optically dead-center inside curved navy banner)
    $s .= qc_pdf_text_center('F5', 42.0, $cx + 17.0, 428.0, 'CERTIFICATE', 1.0, 1.0, 1.0);

    // Swallowtail gold side tails (behind lower gold ribbon)
    $s .= qc_pdf_rgb($goldDark[0], $goldDark[1], $goldDark[2]);
    $s .= "242 392 m 288 398 l 288 362 l 242 356 l 256 374 l h f\n";
    $s .= "600 392 m 554 398 l 554 362 l 600 356 l 586 374 l h f\n";
    // Main curved gold sub-ribbon
    $s .= qc_pdf_rgb($gold[0], $gold[1], $gold[2]);
    $s .= "278 398 m 362 412 480 412 564 398 c 564 362 l 480 376 362 376 278 362 c h f\n";
    $s .= qc_pdf_rgb($goldPale[0], $goldPale[1], $goldPale[2], true) . "0.8 w\n";
    $s .= "282 394 m 362 407 480 407 560 394 c S\n";
    $s .= qc_pdf_text_center('F5', 16.0, $cx, 381.0, $goldRibbonText, $navy[0], $navy[1], $navy[2]);

    // 8. Left Illustration: Tilted QUIZ Clipboard + Floating '?' & Star
    $s .= "q\n";
    $ang = deg2rad(12.0);
    $s .= sprintf("%.4F %.4F %.4F %.4F 110.00 288.00 cm\n", cos($ang), sin($ang), -sin($ang), cos($ang));
    // Soft shadow
    $s .= qc_pdf_rgb(0.87, 0.87, 0.85) . "-42 -58 90 120 re f\n";
    // Navy board
    $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2]) . "-46 -54 92 118 re f\n";
    // Inner cream paper
    $s .= qc_pdf_rgb(0.99, 0.99, 0.98) . "-39 -47 78 104 re f\n";
    // Top metal clip
    $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2]) . "-18 52 36 16 re f\n";
    $s .= qc_pdf_rgb($ivory[0], $ivory[1], $ivory[2]) . qc_pdf_circle(0, 62, 4.2);
    // QUIZ heading
    $s .= qc_pdf_text_center('F2', 14.5, 0, 32, 'QUIZ', $navy[0], $navy[1], $navy[2]);
    // 3 checkbox rows
    for ($i = 0; $i < 3; $i++) {
        $ry = 6 - ($i * 22);
        $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2], true) . "1.3 w\n";
        $s .= sprintf("-31 %.1F 13 13 re S\n", $ry);
        // Answer lines
        $s .= qc_pdf_rgb(0.70, 0.73, 0.77) . sprintf("-12 %.1F 42 3 re f\n", $ry + 8);
        $s .= qc_pdf_rgb(0.78, 0.80, 0.83) . sprintf("-12 %.1F 28 3 re f\n", $ry + 2);
        if ($i < 2) {
            // Crisp checkmark
            $s .= qc_pdf_rgb(0.145, 0.435, 0.745, true) . "2.1 w\n";
            $s .= sprintf("-28 %.1F m -25 %.1F l -16 %.1F l S\n", $ry + 6, $ry + 2.5, $ry + 14.5);
        }
    }
    $s .= "Q\n";

    // Floating '?' and stars on left
    $s .= qc_pdf_text_center('F2', 36, 128, 405, '?', $softQ[0], $softQ[1], $softQ[2]);
    $s .= qc_pdf_text_center('F2', 34, 54, 210, '?', $softQ[0], $softQ[1], $softQ[2]);
    $s .= qc_pdf_rgb($gold[0], $gold[1], $gold[2]);
    $s .= qc_pdf_star(70, 376, 6.2, 2.7);
    $s .= qc_pdf_star(102, 168, 7.5, 3.3);

    // 9. Right Illustration: Glowing Golden Lightbulb + Floating '?' & Star
    $bxBulb = 735.0;
    $byBulb = 352.0;
    // Soft glow halo
    $s .= qc_pdf_rgb(0.992, 0.965, 0.840) . qc_pdf_circle($bxBulb, $byBulb, 37);
    // Radiating gold rays
    $s .= qc_pdf_rgb($gold[0], $gold[1], $gold[2], true) . "2.2 w\n";
    foreach ([20, 52, 90, 128, 160, 198, -18] as $deg) {
        $ar = deg2rad($deg);
        $s .= sprintf(
            "%.2F %.2F m %.2F %.2F l S\n",
            $bxBulb + cos($ar) * 34, $byBulb + sin($ar) * 34,
            $bxBulb + cos($ar) * 46, $byBulb + sin($ar) * 46
        );
    }
    // Bulb glass body
    $s .= qc_pdf_rgb($goldLight[0], $goldLight[1], $goldLight[2]) . qc_pdf_circle($bxBulb, $byBulb, 27);
    $s .= qc_pdf_rgb($goldLight[0], $goldLight[1], $goldLight[2]);
    $s .= sprintf("%.2F %.2F m %.2F %.2F l %.2F %.2F l %.2F %.2F l h f\n",
        $bxBulb - 18, $byBulb - 18, $bxBulb + 18, $byBulb - 18,
        $bxBulb + 12, $byBulb - 38, $bxBulb - 12, $byBulb - 38
    );
    // Gloss highlight inside glass
    $s .= qc_pdf_rgb(0.998, 0.945, 0.720) . qc_pdf_circle($bxBulb - 8, $byBulb + 8, 9.5);
    // Bulb outline
    $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2], true) . "1.6 w\n" . qc_pdf_circle($bxBulb, $byBulb, 27, true);
    // Filament
    $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2], true) . "1.3 w\n";
    $s .= sprintf("%.2F %.2F m %.2F %.2F l %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F l S\n",
        $bxBulb - 6, $byBulb - 35, $bxBulb - 6, $byBulb - 6,
        $bxBulb - 6, $byBulb + 6, $bxBulb + 6, $byBulb + 6, $bxBulb + 6, $byBulb - 6,
        $bxBulb + 6, $byBulb - 35
    );
    // Screw base
    $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2]);
    $s .= sprintf("%.2F %.2F 26 5 re f\n", $bxBulb - 13, $byBulb - 43);
    $s .= sprintf("%.2F %.2F 24 5 re f\n", $bxBulb - 12, $byBulb - 49);
    $s .= qc_pdf_rgb(0.32, 0.45, 0.62) . sprintf("%.2F %.2F 18 4 re f\n", $bxBulb - 9, $byBulb - 53);

    // Floating '?' and stars on right
    $s .= qc_pdf_text_center('F2', 36, 682, 412, '?', $softQ[0], $softQ[1], $softQ[2]);
    $s .= qc_pdf_text_center('F2', 42, 748, 428, '?', $navy[0], $navy[1], $navy[2]);
    $s .= qc_pdf_text_center('F2', 34, 782, 290, '?', $softQ[0], $softQ[1], $softQ[2]);
    $s .= qc_pdf_text_center('F2', 40, 728, 224, '?', $navy[0], $navy[1], $navy[2]);
    $s .= qc_pdf_rgb($gold[0], $gold[1], $gold[2]);
    $s .= qc_pdf_star(696, 304, 5.8, 2.5);
    $s .= qc_pdf_star(712, 210, 4.5, 2.0);

    // 10. Center Typography Block
    $s .= qc_pdf_text_center('F4', 18.0, $cx, 332.0, 'This is to certify that', $navy[0], $navy[1], $navy[2]);

    // Recipient Name (bold navy italic serif, auto-scaled for long names)
    $nameSize = strlen($name) > 26 ? 26.0 : (strlen($name) > 19 ? 32.0 : 38.0);
    $s .= qc_pdf_text_center('F3', $nameSize, $cx, 286.0, $name, $navy[0], $navy[1], $navy[2]);

    // Crisp horizontal navy underline under student name
    $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2], true) . "1.6 w\n";
    $s .= "224 276 m 618 276 l S\n";

    // Achievement statement
    $line1 = 'has ' . $actionLine . ' ';
    $titleShort = mb_strimwidth($title, 0, 38, '...');
    $fullLead = $line1 . $titleShort;
    $leadLines = array_slice(qc_pdf_wrap($fullLead, 54), 0, 2);
    $ly = 250.0;
    foreach ($leadLines as $li => $ll) {
        $s .= qc_pdf_text_center($li === 0 ? 'F4' : 'F5', 14.5, $cx, $ly, $ll, $navy[0], $navy[1], $navy[2]);
        $ly -= 18.0;
    }

    // Score / Enrollment / Institution metadata line
    if ($detailLine !== '') {
        $dLines = array_slice(qc_pdf_wrap($detailLine, 68), 0, 2);
        foreach ($dLines as $dl) {
            $s .= qc_pdf_text_center('F1', 9.6, $cx, $ly - 2.0, $dl, 0.28, 0.34, 0.44);
            $ly -= 13.0;
        }
    }

    // "Well Done!" flanked by crisp gold horizontal rules
    $wdY = 176.0;
    $s .= qc_pdf_rgb($gold[0], $gold[1], $gold[2], true) . "1.3 w\n";
    $s .= "188 " . ($wdY + 6) . " m 334 " . ($wdY + 6) . " l S\n";
    $s .= "508 " . ($wdY + 6) . " m 654 " . ($wdY + 6) . " l S\n";
    $s .= qc_pdf_text_center('F3', 28.0, $cx, $wdY - 2.0, 'Well Done!', $navy[0], $navy[1], $navy[2]);

    // 11. Bottom Footer Row: Scannable Vector QR Code | Signer (plain name) | Gold Star Seal | Date

    // A) Bottom-Left Scannable Vector QR Verification Card
    $qrCardX = 40.0;
    $qrCardY = 34.0;
    $qrCardW = 94.0;
    $qrCardH = 114.0;
    $s .= qc_pdf_rgb(1.0, 1.0, 1.0) . sprintf("%.2F %.2F %.2F %.2F re f\n", $qrCardX, $qrCardY, $qrCardW, $qrCardH);
    $s .= qc_pdf_rgb($gold[0], $gold[1], $gold[2], true) . "1.1 w\n";
    $s .= sprintf("%.2F %.2F %.2F %.2F re S\n", $qrCardX, $qrCardY, $qrCardW, $qrCardH);
    $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2]) . sprintf("%.2F %.2F %.2F 14 re f\n", $qrCardX, $qrCardY + $qrCardH - 14, $qrCardW);
    $s .= qc_pdf_text_center('F2', 6.4, $qrCardX + $qrCardW / 2.0, $qrCardY + $qrCardH - 9.5, 'SCAN TO VERIFY', 1.0, 1.0, 1.0);

    // Draw real offline vector QR matrix (76x76 pt!)
    $qrDraw = qc_qr_pdf_draw($verifyUrl, $qrCardX + 9.0, $qrCardY + 21.0, 76.0, $navy);
    if ($qrDraw !== '') {
        $s .= $qrDraw;
    }
    $s .= qc_pdf_text_center('F2', 5.8, $qrCardX + $qrCardW / 2.0, $qrCardY + 10.5, mb_strimwidth($code, 0, 22, '..'), $navy[0], $navy[1], $navy[2]);
    $s .= qc_pdf_text_center('F1', 5.0, $qrCardX + $qrCardW / 2.0, $qrCardY + 3.5, 'OFFICIAL AUTHORIZATION', 0.42, 0.47, 0.54);

    // B) Signer Column — PLAIN UPRIGHT NAME ONLY (NO cursive/design signature!)
    $sigX = 252.0;
    $lineY = 86.0;
    $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2], true) . "1.2 w\n";
    $s .= "170 {$lineY} m 334 {$lineY} l S\n";
    $s .= qc_pdf_text_center('F2', 13.0, $sigX, $lineY + 10.0, mb_strimwidth($signerName, 0, 24, '...'), $navy[0], $navy[1], $navy[2]);
    $s .= qc_pdf_text_center('F1', 10.0, $sigX, $lineY - 14.5, $signerRole, 0.24, 0.30, 0.40);

    // C) Center Gold Scalloped Star Seal with Navy Swallowtail Ribbons
    $sx = $cx;
    $sy = 98.0;
    // Navy ribbons hanging underneath seal
    $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2]);
    $s .= ($sx - 18) . " " . ($sy - 20) . " m " . ($sx - 34) . " " . ($sy - 56) . " l " . ($sx - 20) . " " . ($sy - 50) . " l " . ($sx - 10) . " " . ($sy - 58) . " l " . ($sx - 4) . " " . ($sy - 22) . " l h f\n";
    $s .= ($sx + 18) . " " . ($sy - 20) . " m " . ($sx + 34) . " " . ($sy - 56) . " l " . ($sx + 20) . " " . ($sy - 50) . " l " . ($sx + 10) . " " . ($sy - 58) . " l " . ($sx + 4) . " " . ($sy - 22) . " l h f\n";

    // Scalloped starburst edge
    $s .= qc_pdf_rgb($goldDark[0], $goldDark[1], $goldDark[2]);
    $spikes = 22;
    for ($i = 0; $i < $spikes; $i++) {
        $a1 = ($i / $spikes) * 2.0 * M_PI;
        $aMid = (($i + 0.5) / $spikes) * 2.0 * M_PI;
        $a2 = (($i + 1) / $spikes) * 2.0 * M_PI;
        $x1 = $sx + cos($a1) * 32;
        $y1 = $sy + sin($a1) * 32;
        $xm = $sx + cos($aMid) * 37.5;
        $ym = $sy + sin($aMid) * 37.5;
        $x2 = $sx + cos($a2) * 32;
        $y2 = $sy + sin($a2) * 32;
        $s .= ($i === 0 ? sprintf("%.2F %.2F m\n", $x1, $y1) : sprintf("%.2F %.2F l\n", $x1, $y1));
        $s .= sprintf("%.2F %.2F l\n%.2F %.2F l\n", $xm, $ym, $x2, $y2);
    }
    $s .= "f\n";
    // Inner concentric gold rings
    $s .= qc_pdf_rgb($goldLight[0], $goldLight[1], $goldLight[2]) . qc_pdf_circle($sx, $sy, 31.5);
    $s .= qc_pdf_rgb($gold[0], $gold[1], $gold[2]) . qc_pdf_circle($sx, $sy, 26.5);
    $s .= qc_pdf_rgb($goldPale[0], $goldPale[1], $goldPale[2]) . qc_pdf_circle($sx, $sy, 22.0);
    // Center 5-point star
    $s .= qc_pdf_rgb($goldDark[0], $goldDark[1], $goldDark[2]) . qc_pdf_star($sx, $sy, 14.5, 6.2);

    // D) Date Column (generous clear margin from bottom-right navy/gold wave!)
    $dateX = 562.0;
    $s .= qc_pdf_rgb($navy[0], $navy[1], $navy[2], true) . "1.2 w\n";
    $s .= "486 {$lineY} m 638 {$lineY} l S\n";
    $s .= qc_pdf_text_center('F2', 12.2, $dateX, $lineY + 10.0, $date, $navy[0], $navy[1], $navy[2]);
    $s .= qc_pdf_text_center('F1', 10.0, $dateX, $lineY - 14.5, 'Date', 0.24, 0.30, 0.40);

    // Subtle portal verification caption clearly inside cream space (clear of gold wave!)
    $s .= qc_pdf_text_left('F1', 6.4, 148.0, 22.0, 'QuizCraft Official Authenticated Record  |  Scan QR or verify at verify.php?code=' . $code, 0.44, 0.48, 0.56);

    // Assemble standards-compliant %PDF-1.4 with 5 standard Type1 fonts
    $objects = [];
    $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
    $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
    $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] "
        . "/Resources << /Font << /F1 4 0 R /F2 5 0 R /F3 6 0 R /F4 7 0 R /F5 8 0 R >> >> "
        . "/Contents 9 0 R >>\nendobj\n";
    $objects[] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>\nendobj\n";
    $objects[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>\nendobj\n";
    $objects[] = "6 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Times-BoldItalic /Encoding /WinAnsiEncoding >>\nendobj\n";
    $objects[] = "7 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Times-Italic /Encoding /WinAnsiEncoding >>\nendobj\n";
    $objects[] = "8 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>\nendobj\n";
    $objects[] = "9 0 obj\n<< /Length " . strlen($s) . " >>\nstream\n" . $s . "endstream\nendobj\n";

    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [0];
    foreach ($objects as $obj) {
        $offsets[] = strlen($pdf);
        $pdf .= $obj;
    }
    $xrefPos = strlen($pdf);
    $count = count($objects) + 1;
    $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
    for ($i = 1; $i < $count; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

    return $pdf;
}
