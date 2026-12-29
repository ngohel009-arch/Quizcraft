<?php
/**
 * QuizCraft - Pure-PHP QR Code Matrix Generator (ISO/IEC 18004, Model 2)
 * Byte mode, ECC Level L (7% recovery), Versions 1..10 (up to 271 bytes).
 * Zero external libraries or network calls required.
 *
 * Returns a square 2D boolean array [row][col] (true = dark module) or null if too long.
 */

function qc_qr_gf_init(): array
{
    static $tables = null;
    if ($tables !== null) {
        return $tables;
    }
    $exp = array_fill(0, 512, 0);
    $log = array_fill(0, 256, 0);
    $x = 1;
    for ($i = 0; $i < 255; $i++) {
        $exp[$i] = $x;
        $log[$x] = $i;
        $x <<= 1;
        if ($x & 0x100) {
            $x ^= 0x11D;
        }
    }
    for ($i = 255; $i < 512; $i++) {
        $exp[$i] = $exp[$i - 255];
    }
    $tables = ['exp' => $exp, 'log' => $log];
    return $tables;
}

function qc_qr_gf_mul(int $a, int $b): int
{
    if ($a === 0 || $b === 0) {
        return 0;
    }
    $t = qc_qr_gf_init();
    return $t['exp'][$t['log'][$a] + $t['log'][$b]];
}

function qc_qr_rs_gen(int $ecLen): array
{
    $poly = [1];
    $t = qc_qr_gf_init();
    for ($i = 0; $i < $ecLen; $i++) {
        $next = array_fill(0, count($poly) + 1, 0);
        $root = $t['exp'][$i];
        foreach ($poly as $j => $coef) {
            $next[$j] ^= $coef;
            $next[$j + 1] ^= qc_qr_gf_mul($coef, $root);
        }
        $poly = $next;
    }
    return $poly;
}

function qc_qr_rs_encode(array $data, int $ecLen): array
{
    $gen = qc_qr_rs_gen($ecLen);
    $res = array_fill(0, $ecLen, 0);
    foreach ($data as $byte) {
        $factor = $byte ^ array_shift($res);
        $res[] = 0;
        if ($factor !== 0) {
            for ($i = 0; $i < $ecLen; $i++) {
                $res[$i] ^= qc_qr_gf_mul($gen[$i + 1], $factor);
            }
        }
    }
    return $res;
}

/**
 * ISO/IEC 18004 ECC Level M specification for Versions 1..10:
 * [version => [totalCodewords, ecPerBlock, g1Blocks, g1Data, g2Blocks, g2Data, alignCenters]]
 * Level M offers 15% error correction — reliable on mobile cameras & printed certificates.
 */
function qc_qr_spec_m(int $len): ?array
{
    $specs = [
        1  => [26,  10, 1, 16, 0, 0,  []],
        2  => [44,  16, 1, 28, 0, 0,  [6, 18]],
        3  => [70,  26, 1, 44, 0, 0,  [6, 22]],
        4  => [100, 18, 2, 32, 0, 0,  [6, 26]],
        5  => [134, 24, 2, 43, 0, 0,  [6, 30]],
        6  => [172, 16, 4, 27, 0, 0,  [6, 34]],
        7  => [196, 18, 4, 31, 0, 0,  [6, 22, 38]],
        8  => [242, 22, 2, 38, 2, 39, [6, 24, 42]],
        9  => [292, 22, 3, 36, 2, 37, [6, 26, 46]],
        10 => [346, 26, 4, 43, 1, 44, [6, 28, 50]],
    ];
    foreach ($specs as $ver => $s) {
        $dataCw = $s[2] * $s[3] + $s[4] * $s[5];
        $ccBits = $ver <= 9 ? 8 : 16;
        // Total bits needed: 4 (mode) + ccBits + len*8 <= dataCw*8
        if (4 + $ccBits + ($len * 8) <= $dataCw * 8) {
            return [
                'ver'      => $ver,
                'size'     => 17 + 4 * $ver,
                'totalCw'  => $s[0],
                'ecPerBlk' => $s[1],
                'g1Blocks' => $s[2],
                'g1Data'   => $s[3],
                'g2Blocks' => $s[4],
                'g2Data'   => $s[5],
                'dataCw'   => $dataCw,
                'ccBits'   => $ccBits,
                'align'    => $s[6],
            ];
        }
    }
    return null;
}

function qc_qr_bch_format(int $mask): int
{
    // ECC Level M indicator = 00 (binary)
    $data = (0b00 << 3) | ($mask & 7);
    $rem = $data << 10;
    for ($i = 14; $i >= 10; $i--) {
        if ($rem & (1 << $i)) {
            $rem ^= (0x537 << ($i - 10));
        }
    }
    return (($data << 10) | $rem) ^ 0x5412;
}

function qc_qr_bch_version(int $ver): int
{
    $rem = $ver << 12;
    for ($i = 17; $i >= 12; $i--) {
        if ($rem & (1 << $i)) {
            $rem ^= (0x1F25 << ($i - 12));
        }
    }
    return ($ver << 12) | $rem;
}

function qc_qr_place_finder(array &$mat, array &$res, int $r0, int $c0, int $size): void
{
    for ($r = -1; $r <= 7; $r++) {
        for ($c = -1; $c <= 7; $c++) {
            $rr = $r0 + $r;
            $cc = $c0 + $c;
            if ($rr < 0 || $rr >= $size || $cc < 0 || $cc >= $size) {
                continue;
            }
            $isBorder = ($r === -1 || $r === 7 || $c === -1 || $c === 7);
            $dark = false;
            if (!$isBorder) {
                if ($r === 0 || $r === 6 || $c === 0 || $c === 6) {
                    $dark = true;
                } elseif ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4) {
                    $dark = true;
                }
            }
            $mat[$rr][$cc] = $dark;
            $res[$rr][$cc] = true;
        }
    }
}

function qc_qr_place_align(array &$mat, array &$res, int $cr, int $cc): void
{
    for ($r = -2; $r <= 2; $r++) {
        for ($c = -2; $c <= 2; $c++) {
            $dark = (max(abs($r), abs($c)) !== 1);
            $mat[$cr + $r][$cc + $c] = $dark;
            $res[$cr + $r][$cc + $c] = true;
        }
    }
}

function qc_qr_place_format(array &$mat, int $size, int $mask): void
{
    $fmt = qc_qr_bch_format($mask);
    // Bit 14 (MSB) down to Bit 0 (LSB)
    $getBit = static fn(int $i): bool => (($fmt >> $i) & 1) === 1;

    // Around top-left finder
    for ($i = 0; $i <= 5; $i++) {
        $mat[8][$i] = $getBit(14 - $i);
    }
    $mat[8][7] = $getBit(8);
    $mat[8][8] = $getBit(7);
    $mat[7][8] = $getBit(6);
    for ($i = 0; $i <= 5; $i++) {
        $mat[5 - $i][8] = $getBit(5 - $i);
    }

    // Bottom-left & top-right
    for ($i = 0; $i <= 6; $i++) {
        $mat[$size - 1 - $i][8] = $getBit(14 - $i);
    }
    for ($i = 0; $i <= 7; $i++) {
        $mat[8][$size - 8 + $i] = $getBit(7 - $i);
    }
}

function qc_qr_penalty(array $mat, int $size): int
{
    $score = 0;
    // Rule 1: runs of 5+ same color in rows and cols
    for ($r = 0; $r < $size; $r++) {
        $run = 1;
        for ($c = 1; $c < $size; $c++) {
            if ($mat[$r][$c] === $mat[$r][$c - 1]) {
                $run++;
            } else {
                if ($run >= 5) $score += 3 + ($run - 5);
                $run = 1;
            }
        }
        if ($run >= 5) $score += 3 + ($run - 5);
    }
    for ($c = 0; $c < $size; $c++) {
        $run = 1;
        for ($r = 1; $r < $size; $r++) {
            if ($mat[$r][$c] === $mat[$r - 1][$c]) {
                $run++;
            } else {
                if ($run >= 5) $score += 3 + ($run - 5);
                $run = 1;
            }
        }
        if ($run >= 5) $score += 3 + ($run - 5);
    }
    // Rule 2: 2x2 blocks
    for ($r = 0; $r < $size - 1; $r++) {
        for ($c = 0; $c < $size - 1; $c++) {
            $v = $mat[$r][$c];
            if ($v === $mat[$r][$c + 1] && $v === $mat[$r + 1][$c] && $v === $mat[$r + 1][$c + 1]) {
                $score += 3;
            }
        }
    }
    // Rule 3: finder-like patterns
    $p1 = [true, false, true, true, true, false, true, false, false, false, false];
    $p2 = [false, false, false, false, true, false, true, true, true, false, true];
    for ($r = 0; $r < $size; $r++) {
        for ($c = 0; $c <= $size - 11; $c++) {
            $rowSlice = array_slice($mat[$r], $c, 11);
            if ($rowSlice === $p1 || $rowSlice === $p2) $score += 40;
        }
    }
    for ($c = 0; $c < $size; $c++) {
        for ($r = 0; $r <= $size - 11; $r++) {
            $colSlice = [];
            for ($k = 0; $k < 11; $k++) $colSlice[] = $mat[$r + $k][$c];
            if ($colSlice === $p1 || $colSlice === $p2) $score += 40;
        }
    }
    // Rule 4: dark ratio
    $dark = 0;
    for ($r = 0; $r < $size; $r++) {
        for ($c = 0; $c < $size; $c++) {
            if ($mat[$r][$c]) $dark++;
        }
    }
    $pct = ($dark * 100.0) / ($size * $size);
    $score += (int)(floor(abs($pct - 50.0) / 5.0) * 10);
    return $score;
}

/**
 * Generates a QR Code matrix (ECC Level M, Byte mode) for the given text/URL.
 *
 * @return array<int, array<int, bool>>|null
 */
function qc_qr_matrix(string $text): ?array
{
    $bytes = array_values(unpack('C*', $text));
    $len = count($bytes);
    $spec = qc_qr_spec_m($len);
    if (!$spec) {
        return null;
    }

    // 1. Build bit stream: Mode 0100 (byte), length, payload, terminator, byte pad, EC pad bytes
    $bits = [];
    $pushBits = static function (int $val, int $cnt) use (&$bits): void {
        for ($i = $cnt - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    };
    $pushBits(0b0100, 4);
    $pushBits($len, $spec['ccBits']);
    foreach ($bytes as $b) {
        $pushBits($b, 8);
    }
    $maxBits = $spec['dataCw'] * 8;
    $term = min(4, $maxBits - count($bits));
    $pushBits(0, $term);
    while (count($bits) % 8 !== 0) {
        $bits[] = 0;
    }
    $dataCw = [];
    for ($i = 0; $i < count($bits); $i += 8) {
        $v = 0;
        for ($j = 0; $j < 8; $j++) {
            $v = ($v << 1) | $bits[$i + $j];
        }
        $dataCw[] = $v;
    }
    $pads = [0xEC, 0x11];
    $pi = 0;
    while (count($dataCw) < $spec['dataCw']) {
        $dataCw[] = $pads[$pi % 2];
        $pi++;
    }

    // 2. Split into blocks and compute Reed-Solomon EC codewords
    $dataBlocks = [];
    $ecBlocks = [];
    $pos = 0;
    for ($i = 0; $i < $spec['g1Blocks']; $i++) {
        $blk = array_slice($dataCw, $pos, $spec['g1Data']);
        $pos += $spec['g1Data'];
        $dataBlocks[] = $blk;
        $ecBlocks[] = qc_qr_rs_encode($blk, $spec['ecPerBlk']);
    }
    for ($i = 0; $i < $spec['g2Blocks']; $i++) {
        $blk = array_slice($dataCw, $pos, $spec['g2Data']);
        $pos += $spec['g2Data'];
        $dataBlocks[] = $blk;
        $ecBlocks[] = qc_qr_rs_encode($blk, $spec['ecPerBlk']);
    }

    // 3. Interleave data and EC codewords
    $final = [];
    $maxDataLen = max($spec['g1Data'], $spec['g2Data']);
    for ($i = 0; $i < $maxDataLen; $i++) {
        foreach ($dataBlocks as $blk) {
            if ($i < count($blk)) $final[] = $blk[$i];
        }
    }
    for ($i = 0; $i < $spec['ecPerBlk']; $i++) {
        foreach ($ecBlocks as $ec) {
            if ($i < count($ec)) $final[] = $ec[$i];
        }
    }

    // 4. Build base function matrix
    $size = $spec['size'];
    $mat = array_fill(0, $size, array_fill(0, $size, false));
    $res = array_fill(0, $size, array_fill(0, $size, false));

    qc_qr_place_finder($mat, $res, 0, 0, $size);
    qc_qr_place_finder($mat, $res, 0, $size - 7, $size);
    qc_qr_place_finder($mat, $res, $size - 7, 0, $size);

    // Timing patterns
    for ($i = 8; $i < $size - 8; $i++) {
        $dark = ($i % 2 === 0);
        if (!$res[6][$i]) {
            $mat[6][$i] = $dark;
            $res[6][$i] = true;
        }
        if (!$res[$i][6]) {
            $mat[$i][6] = $dark;
            $res[$i][6] = true;
        }
    }

    // Alignment patterns
    $align = $spec['align'];
    if (count($align) > 0) {
        foreach ($align as $r) {
            foreach ($align as $c) {
                if ($res[$r][$c]) continue;
                qc_qr_place_align($mat, $res, $r, $c);
            }
        }
    }

    // Reserve format info areas + dark module
    for ($i = 0; $i <= 8; $i++) {
        if ($i !== 6) {
            $res[8][$i] = true;
            $res[$i][8] = true;
        }
    }
    for ($i = 0; $i < 8; $i++) {
        $res[8][$size - 1 - $i] = true;
    }
    for ($i = 0; $i < 7; $i++) {
        $res[$size - 1 - $i][8] = true;
    }
    $mat[4 * $spec['ver'] + 9][8] = true;
    $res[4 * $spec['ver'] + 9][8] = true;

    // Version info for versions >= 7
    if ($spec['ver'] >= 7) {
        $vInfo = qc_qr_bch_version($spec['ver']);
        for ($i = 0; $i < 18; $i++) {
            $bit = (($vInfo >> $i) & 1) === 1;
            $r = intdiv($i, 3);
            $c = $size - 11 + ($i % 3);
            $mat[$r][$c] = $bit;
            $res[$r][$c] = true;
            $mat[$c][$r] = $bit;
            $res[$c][$r] = true;
        }
    }

    // 5. Place data bits in zigzag column pairs
    $streamBits = [];
    foreach ($final as $cw) {
        for ($i = 7; $i >= 0; $i--) {
            $streamBits[] = (($cw >> $i) & 1) === 1;
        }
    }
    $bi = 0;
    $totalBits = count($streamBits);
    $up = true;
    for ($col = $size - 1; $col > 0; $col -= 2) {
        if ($col === 6) {
            $col--;
        }
        for ($step = 0; $step < $size; $step++) {
            $row = $up ? ($size - 1 - $step) : $step;
            for ($dx = 0; $dx < 2; $dx++) {
                $cc = $col - $dx;
                if (!$res[$row][$cc]) {
                    $mat[$row][$cc] = ($bi < $totalBits) ? $streamBits[$bi] : false;
                    $bi++;
                }
            }
        }
        $up = !$up;
    }

    // 6. Pick best mask pattern (0..7) by ISO penalty score
    $bestMask = 0;
    $bestScore = PHP_INT_MAX;
    $bestMat = $mat;
    for ($mask = 0; $mask < 8; $mask++) {
        $cand = $mat;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($res[$r][$c]) continue;
                $inv = match ($mask) {
                    0 => (($r + $c) % 2) === 0,
                    1 => ($r % 2) === 0,
                    2 => ($c % 3) === 0,
                    3 => (($r + $c) % 3) === 0,
                    4 => ((intdiv($r, 2) + intdiv($c, 3)) % 2) === 0,
                    5 => (($r * $c) % 2 + ($r * $c) % 3) === 0,
                    6 => ((($r * $c) % 2 + ($r * $c) % 3) % 2) === 0,
                    default => ((($r + $c) % 2 + ($r * $c) % 3) % 2) === 0,
                };
                if ($inv) {
                    $cand[$r][$c] = !$cand[$r][$c];
                }
            }
        }
        qc_qr_place_format($cand, $size, $mask);
        $sc = qc_qr_penalty($cand, $size);
        if ($sc < $bestScore) {
            $bestScore = $sc;
            $bestMask = $mask;
            $bestMat = $cand;
        }
    }

    return $bestMat;
}

/**
 * Renders the QR matrix directly into PDF vector drawing commands.
 * Draws a crisp white quiet-zone box + dark modules.
 */
function qc_qr_pdf_draw(string $text, float $x, float $yBottom, float $boxSize, array $darkRgb = [0.06, 0.14, 0.28]): string
{
    $mat = qc_qr_matrix($text);
    if (!$mat) {
        return '';
    }
    $n = count($mat);
    $quiet = 2;
    $mod = $boxSize / ($n + 2 * $quiet);

    // Crisp white quiet zone background
    $out = "1.000 1.000 1.000 rg\n" . sprintf("%.2F %.2F %.2F %.2F re f\n", $x, $yBottom, $boxSize, $boxSize);
    $out .= sprintf("%.3F %.3F %.3F rg\n", $darkRgb[0], $darkRgb[1], $darkRgb[2]);

    // Merge consecutive dark modules per row for tiny, super-fast PDF streams
    for ($r = 0; $r < $n; $r++) {
        $c = 0;
        while ($c < $n) {
            if ($mat[$r][$c]) {
                $start = $c;
                while ($c < $n && $mat[$r][$c]) {
                    $c++;
                }
                $runLen = $c - $start;
                $rx = $x + ($start + $quiet) * $mod;
                // Flip row index because PDF Y increases upward
                $ry = $yBottom + ($n + $quiet - 1 - $r) * $mod;
                $rw = $runLen * $mod + 0.08;
                $rh = $mod + 0.08;
                $out .= sprintf("%.2F %.2F %.2F %.2F re f\n", $rx, $ry, $rw, $rh);
            } else {
                $c++;
            }
        }
    }
    return $out;
}

/**
 * Renders an offline inline SVG QR code for web views (certificate.php).
 */
function qc_qr_svg(string $text, int $pxSize = 96, string $darkHex = '#0A2241'): string
{
    $mat = qc_qr_matrix($text);
    if (!$mat) {
        return '';
    }
    $n = count($mat);
    $quiet = 2;
    $vb = $n + 2 * $quiet;
    $rects = '';
    for ($r = 0; $r < $n; $r++) {
        $c = 0;
        while ($c < $n) {
            if ($mat[$r][$c]) {
                $start = $c;
                while ($c < $n && $mat[$r][$c]) {
                    $c++;
                }
                $len = $c - $start;
                $x = $start + $quiet;
                $y = $r + $quiet;
                $rects .= '<rect x="' . $x . '" y="' . $y . '" width="' . $len . '" height="1"/>';
            } else {
                $c++;
            }
        }
    }
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $vb . ' ' . $vb . '" width="' . $pxSize . '" height="' . $pxSize . '" shape-rendering="crispEdges" style="display:block;margin:0 auto;background:#fff;">'
        . '<rect width="' . $vb . '" height="' . $vb . '" fill="#ffffff"/>'
        . '<g fill="' . htmlspecialchars($darkHex, ENT_QUOTES, 'UTF-8') . '">' . $rects . '</g></svg>';
}
