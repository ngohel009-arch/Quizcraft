<?php
/**
 * QuizCraft - Shared Vector PDF Engine & Signatory Resolver
 * Used by:
 *   - Graduation & Full Academic Report PDF
 *   - Quiz Result Report PDF
 *   - Certificate of Achievement PDF (signatory resolution)
 */

if (!function_exists('qc_pdf_wrap_line')) {
    function qc_pdf_wrap_line(string $text, int $maxLen = 78): array
    {
        $clean = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        if ($clean === '') return [''];
        return explode("\n", wordwrap($clean, $maxLen, "\n", true));
    }
}

/**
 * Returns the primary Admin plain display name from the database.
 */
function qc_get_admin_signer_name(mysqli $conn): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    try {
        $row = db_one($conn, 'SELECT name FROM users WHERE role_id = 1 ORDER BY id ASC LIMIT 1');
        $name = trim((string)($row['name'] ?? ''));
        $cached = $name !== '' ? $name : 'Administrator';
    } catch (Throwable $e) {
        $cached = 'Administrator';
    }
    return $cached;
}

/**
 * Resolves the plain-name signatory (NO cursive/design signature).
 *   - Teacher-owned subject/quiz -> Teacher's name ('Subject Teacher')
 *   - Admin / Battle / Tournament / Graduation -> Admin's name ('Administrator')
 *
 * @return array{name:string,role:string}
 */
function qc_resolve_signatory(mysqli $conn, array $context = []): array
{
    $quizId = (int)($context['quiz_id'] ?? 0);
    $type = (string)($context['type'] ?? '');

    // If explicitly a teacher-owned quiz or subject certificate/report
    if (!empty($context['teacher_name']) && ($type === '' || $type === 'quiz')) {
        return [
            'name' => trim((string)$context['teacher_name']),
            'role' => 'Subject Teacher',
        ];
    }

    if ($quizId > 0 && ($type === '' || $type === 'quiz')) {
        try {
            $owner = db_one(
                $conn,
                'SELECT u.name, u.role_id FROM quizzes q JOIN users u ON u.id = q.created_by WHERE q.id = ? LIMIT 1',
                'i',
                [$quizId]
            );
            if ($owner && (int)($owner['role_id'] ?? 0) === 2 && trim((string)($owner['name'] ?? '')) !== '') {
                return [
                    'name' => trim((string)$owner['name']),
                    'role' => 'Subject Teacher',
                ];
            }
        } catch (Throwable $e) {
            // Fall through to Admin name
        }
    }

    return [
        'name' => qc_get_admin_signer_name($conn),
        'role' => 'Administrator',
    ];
}

if (!class_exists('QCReportPDF')) {
    /**
     * Lightweight pure-PHP multi-page A4 Portrait vector PDF builder.
     */
    class QCReportPDF
    {
        public float $W = 595.28;
        public float $H = 841.89;
        public float $ML = 36.0;
        public float $MR = 36.0;
        public float $y = 805.0;

        /** @var string[] */
        public array $pages = [];
        private string $cur = '';
        private string $footerRef = '';
        private string $footerLabel = 'QuizCraft Official Computer-Generated Record';

        public function __construct(string $footerRef = '', string $footerLabel = 'QuizCraft Official Computer-Generated Record')
        {
            $this->footerRef = $footerRef;
            $this->footerLabel = $footerLabel;
            $this->addPage();
        }

        public function contentWidth(): float
        {
            return $this->W - $this->ML - $this->MR;
        }

        public function addPage(): void
        {
            if ($this->cur !== '') {
                $this->pages[] = $this->cur;
            }
            $this->cur = '';
            $this->y = $this->H - 34.0;
            $this->rect(0, 0, $this->W, $this->H, [1.0, 1.0, 1.0]);
        }

        public function ensureSpace(float $needed, ?callable $onNewPage = null): bool
        {
            $bottomLimit = 52.0;
            if ($this->y - $needed < $bottomLimit) {
                $this->addPage();
                $this->rect(0, $this->H - 6, $this->W, 6, [0.141, 0.231, 0.580]);
                $this->rect($this->W * 0.62, $this->H - 6, $this->W * 0.38, 6, [0.184, 0.569, 0.812]);
                $this->y = $this->H - 32.0;
                if ($onNewPage) {
                    $onNewPage($this);
                }
                return true;
            }
            return false;
        }

        private function esc(string $text): string
        {
            $clean = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
            if ($clean === false) {
                $clean = preg_replace('/[^\x20-\x7E]/', '', $text) ?? '';
            }
            $clean = str_replace(["\r", "\n", "\t"], ' ', $clean);
            return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
        }

        private function rgb(array $c, bool $stroke = false): string
        {
            return sprintf("%.3F %.3F %.3F %s\n", $c[0], $c[1], $c[2], $stroke ? 'RG' : 'rg');
        }

        public function rect(float $x, float $y, float $w, float $h, ?array $fill = null, ?array $stroke = null, float $lw = 0.6): void
        {
            if ($fill !== null) {
                $this->cur .= $this->rgb($fill, false);
                $this->cur .= sprintf("%.2F %.2F %.2F %.2F re f\n", $x, $y, $w, $h);
            }
            if ($stroke !== null) {
                $this->cur .= sprintf("%.2F w\n", $lw);
                $this->cur .= $this->rgb($stroke, true);
                $this->cur .= sprintf("%.2F %.2F %.2F %.2F re S\n", $x, $y, $w, $h);
            }
        }

        public function line(float $x1, float $y1, float $x2, float $y2, array $color, float $lw = 0.7): void
        {
            $this->cur .= sprintf("%.2F w\n", $lw);
            $this->cur .= $this->rgb($color, true);
            $this->cur .= sprintf("%.2F %.2F m %.2F %.2F l S\n", $x1, $y1, $x2, $y2);
        }

        public function circle(float $cx, float $cy, float $r, array $fill): void
        {
            $k = 0.5522847498 * $r;
            $this->cur .= $this->rgb($fill, false);
            $this->cur .= sprintf(
                "%.2F %.2F m %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F %.2F %.2F %.2F %.2F c f\n",
                $cx + $r, $cy,
                $cx + $r, $cy + $k, $cx + $k, $cy + $r, $cx, $cy + $r,
                $cx - $k, $cy + $r, $cx - $r, $cy + $k, $cx - $r, $cy,
                $cx - $r, $cy - $k, $cx - $k, $cy - $r, $cx, $cy - $r,
                $cx + $k, $cy - $r, $cx + $r, $cy - $k, $cx + $r, $cy
            );
        }

        public function approxWidth(string $text, float $size, string $font = 'F1'): float
        {
            $factor = match ($font) {
                'F2' => 0.535,
                'F3' => 0.50,
                'F4' => 0.58,
                default => 0.49,
            };
            return strlen($text) * $size * $factor;
        }

        public function text(string $font, float $size, float $x, float $y, string $text, array $color, string $align = 'left'): void
        {
            $drawX = $x;
            if ($align === 'center') {
                $drawX = $x - ($this->approxWidth($text, $size, $font) / 2.0);
            } elseif ($align === 'right') {
                $drawX = $x - $this->approxWidth($text, $size, $font);
            }
            $this->cur .= 'BT /' . $font . ' ' . sprintf('%.1F', $size) . ' Tf '
                . $this->rgb($color, false)
                . sprintf('%.2F %.2F Td (%s) Tj ET', $drawX, $y, $this->esc($text)) . "\n";
        }

        public function sectionHeader(string $num, string $title): void
        {
            $this->ensureSpace(52.0);
            $this->y -= 5.0;
            $barY = $this->y - 16.0;
            $cw = $this->contentWidth();
            $this->rect($this->ML, $barY + 2, 18, 14.5, [0.141, 0.231, 0.580]);
            $this->text('F2', 8.2, $this->ML + 9.0, $barY + 6.2, $num, [1, 1, 1], 'center');
            $this->text('F2', 10.2, $this->ML + 24.0, $barY + 5.8, strtoupper($title), [0.11, 0.17, 0.36]);
            $this->line($this->ML, $barY - 1, $this->ML + $cw, $barY - 1, [0.80, 0.85, 0.92], 0.75);
            $this->line($this->ML, $barY - 1, $this->ML + 115, $barY - 1, [0.184, 0.569, 0.812], 1.5);
            $this->y = $barY - 7.0;
        }

        public function drawBadge(float $x, float $y, float $w, float $h, string $label, array $bg, array $fg, float $fontSize = 6.8): void
        {
            $this->rect($x, $y, $w, $h, $bg);
            $this->text('F2', $fontSize, $x + ($w / 2.0), $y + ($h / 2.0) - ($fontSize * 0.34), $label, $fg, 'center');
        }

        public function output(): string
        {
            if ($this->cur !== '') {
                $this->pages[] = $this->cur;
                $this->cur = '';
            }

            $totalPages = count($this->pages);
            for ($i = 0; $i < $totalPages; $i++) {
                $footer = '';
                $lineY = 36.0;
                $footer .= sprintf("0.60 w\n0.820 0.860 0.910 RG\n%.2F %.2F m %.2F %.2F l S\n", $this->ML, $lineY, $this->W - $this->MR, $lineY);
                $leftTxt = $this->footerLabel . ($this->footerRef !== '' ? '  |  Ref: ' . $this->footerRef : '');
                $rightTxt = 'Page ' . ($i + 1) . ' of ' . $totalPages;
                $footer .= 'BT /F1 7.8 Tf 0.420 0.470 0.550 rg ' . sprintf('%.2F %.2F Td (%s) Tj ET', $this->ML, 22.0, $this->esc($leftTxt)) . "\n";
                $rw = $this->approxWidth($rightTxt, 7.8, 'F2');
                $footer .= 'BT /F2 7.8 Tf 0.240 0.300 0.420 rg ' . sprintf('%.2F %.2F Td (%s) Tj ET', $this->W - $this->MR - $rw, 22.0, $this->esc($rightTxt)) . "\n";
                $this->pages[$i] .= $footer;
            }

            $objs = [];
            $objs[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
            $kids = [];
            $nextId = 7;
            for ($i = 0; $i < $totalPages; $i++) {
                $kids[] = $nextId . ' 0 R';
                $nextId += 2;
            }
            $objs[] = '2 0 obj' . "\n<< /Type /Pages /Kids [" . implode(' ', $kids) . "] /Count {$totalPages} >>\nendobj\n";
            $objs[] = "3 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>\nendobj\n";
            $objs[] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>\nendobj\n";
            $objs[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Times-BoldItalic /Encoding /WinAnsiEncoding >>\nendobj\n";
            $objs[] = "6 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding /WinAnsiEncoding >>\nendobj\n";

            $id = 7;
            foreach ($this->pages as $stream) {
                $contentId = $id + 1;
                $objs[] = "{$id} 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] "
                    . "/Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R /F4 6 0 R >> >> "
                    . "/Contents {$contentId} 0 R >>\nendobj\n";
                $objs[] = "{$contentId} 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n{$stream}endstream\nendobj\n";
                $id += 2;
            }

            $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
            $offsets = [0];
            foreach ($objs as $o) {
                $offsets[] = strlen($pdf);
                $pdf .= $o;
            }
            $xrefPos = strlen($pdf);
            $cnt = count($objs) + 1;
            $pdf .= "xref\n0 {$cnt}\n0000000000 65535 f \n";
            for ($i = 1; $i < $cnt; $i++) {
                $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
            }
            $pdf .= "trailer\n<< /Size {$cnt} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";
            return $pdf;
        }
    }
}
