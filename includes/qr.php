<?php
// Small QR code generator (byte mode, error correction M, versions 1-6)

class LunarQR
{
    // version => [data codewords, error codewords per block, blocks]
    private const SIZES = [
        1 => [16, 10, 1], 2 => [28, 16, 1], 3 => [44, 26, 1],
        4 => [64, 18, 2], 5 => [86, 24, 2], 6 => [108, 16, 4]
    ];

    // Returns a square grid: true = dark module
    public static function matrix($text)
    {
        $length = strlen($text);
        $version = 0;

        foreach (self::SIZES as $v => $info) {
            if ($length + 2 <= $info[0]) {
                $version = $v;
                break;
            }
        }

        if (!$version) {
            throw new InvalidArgumentException('Text is too long for this QR generator.');
        }

        [$capacity, $eccLength, $blockCount] = self::SIZES[$version];

        // Data bits: mode, length, text, terminator, padding
        $bits = '0100' . sprintf('%08b', $length);
        for ($i = 0; $i < $length; $i++) {
            $bits .= sprintf('%08b', ord($text[$i]));
        }
        $bits .= str_repeat('0', min(4, $capacity * 8 - strlen($bits)));
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
        $data = array_map('bindec', str_split($bits, 8));
        for ($pad = 0; count($data) < $capacity; $pad++) {
            $data[] = $pad % 2 ? 0x11 : 0xEC;
        }

        // Split into blocks, add Reed-Solomon codes, interleave
        $blocks = array_chunk($data, intdiv($capacity, $blockCount));
        $eccBlocks = array_map(fn($b) => self::reedSolomon($b, $eccLength), $blocks);
        $codewords = [];
        for ($i = 0; $i < count($blocks[0]); $i++) {
            foreach ($blocks as $b) $codewords[] = $b[$i];
        }
        for ($i = 0; $i < $eccLength; $i++) {
            foreach ($eccBlocks as $b) $codewords[] = $b[$i];
        }

        $size = 17 + 4 * $version;
        $grid = array_fill(0, $size, array_fill(0, $size, false));
        $fixed = $grid;
        $set = function ($x, $y, $dark) use (&$grid, &$fixed, $size) {
            if ($x >= 0 && $y >= 0 && $x < $size && $y < $size) {
                $grid[$y][$x] = $dark;
                $fixed[$y][$x] = true;
            }
        };

        // Timing patterns
        for ($i = 0; $i < $size; $i++) {
            $set(6, $i, $i % 2 === 0);
            $set($i, 6, $i % 2 === 0);
        }
        // Finder patterns with separators
        foreach ([[3, 3], [$size - 4, 3], [3, $size - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $d = max(abs($dx), abs($dy));
                    $set($cx + $dx, $cy + $dy, $d !== 2 && $d !== 4);
                }
            }
        }
        // Alignment pattern
        if ($version > 1) {
            $c = $size - 7;
            for ($dy = -2; $dy <= 2; $dy++) {
                for ($dx = -2; $dx <= 2; $dx++) {
                    $set($c + $dx, $c + $dy, max(abs($dx), abs($dy)) !== 1);
                }
            }
        }
        self::format($set, $size, 0);   // reserve the format areas

        // Place the codewords in the zig-zag order
        $bit = 0;
        $total = count($codewords) * 8;
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) $right = 5;
            for ($i = 0; $i < $size; $i++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $y = (($right + 1) & 2) === 0 ? $size - 1 - $i : $i;
                    if (!$fixed[$y][$x] && $bit < $total) {
                        $grid[$y][$x] = (($codewords[$bit >> 3] >> (7 - ($bit & 7))) & 1) === 1;
                        $bit++;
                    }
                }
            }
        }

        // Try all 8 masks and keep the easiest one to read
        $best = null;
        $bestScore = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $trial = $grid;
            for ($y = 0; $y < $size; $y++) {
                for ($x = 0; $x < $size; $x++) {
                    if (!$fixed[$y][$x] && self::masked($mask, $x, $y)) {
                        $trial[$y][$x] = !$trial[$y][$x];
                    }
                }
            }
            self::format(function ($x, $y, $dark) use (&$trial) {
                $trial[$y][$x] = $dark;
            }, $size, $mask);
            $score = self::penalty($trial);
            if ($score < $bestScore) {
                $bestScore = $score;
                $best = $trial;
            }
        }

        return $best;
    }

    // Black and white PNG image (needs no GD extension)
    public static function png($text, $scale = 8)
    {
        $grid = self::matrix($text);
        $modules = count($grid) + 8;     // 4-module quiet zone
        $pixels = $modules * $scale;
        $raw = '';

        for ($y = 0; $y < $modules; $y++) {
            $row = "\x00";
            for ($x = 0; $x < $modules; $x++) {
                $dark = $grid[$y - 4][$x - 4] ?? false;
                $row .= str_repeat($dark ? "\x00" : "\xFF", $scale);
            }
            $raw .= str_repeat($row, $scale);
        }

        $chunk = fn($type, $body) => pack('N', strlen($body)) . $type . $body
            . pack('N', crc32($type . $body));

        return "\x89PNG\r\n\x1a\n"
            . $chunk('IHDR', pack('NNCCCCC', $pixels, $pixels, 8, 0, 0, 0, 0))
            . $chunk('IDAT', gzcompress($raw))
            . $chunk('IEND', '');
    }

    private static function multiply($a, $b)
    {
        $result = 0;
        for ($i = 7; $i >= 0; $i--) {
            $result = (($result << 1) ^ (($result >> 7) * 0x11D)) & 0xFF;
            if (($b >> $i) & 1) $result ^= $a;
        }
        return $result;
    }

    private static function reedSolomon($data, $length)
    {
        // Build the generator polynomial
        $divisor = array_fill(0, $length, 0);
        $divisor[$length - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $length; $i++) {
            for ($j = 0; $j < $length; $j++) {
                $divisor[$j] = self::multiply($divisor[$j], $root);
                if ($j + 1 < $length) $divisor[$j] ^= $divisor[$j + 1];
            }
            $root = self::multiply($root, 2);
        }

        $remainder = array_fill(0, $length, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($remainder);
            $remainder[] = 0;
            foreach ($divisor as $i => $c) {
                $remainder[$i] ^= self::multiply($c, $factor);
            }
        }
        return $remainder;
    }

    private static function format($set, $size, $mask)
    {
        $data = $mask;                    // level M is 00
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;
        $get = fn($i) => (($bits >> $i) & 1) === 1;

        for ($i = 0; $i <= 5; $i++) $set(8, $i, $get($i));
        $set(8, 7, $get(6));
        $set(8, 8, $get(7));
        $set(7, 8, $get(8));
        for ($i = 9; $i < 15; $i++) $set(14 - $i, 8, $get($i));
        for ($i = 0; $i < 8; $i++) $set($size - 1 - $i, 8, $get($i));
        for ($i = 8; $i < 15; $i++) $set(8, $size - 15 + $i, $get($i));
        $set(8, $size - 8, true);
    }

    private static function masked($mask, $x, $y)
    {
        switch ($mask) {
            case 0: return ($x + $y) % 2 === 0;
            case 1: return $y % 2 === 0;
            case 2: return $x % 3 === 0;
            case 3: return ($x + $y) % 3 === 0;
            case 4: return (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0;
            case 5: return $x * $y % 2 + $x * $y % 3 === 0;
            case 6: return ($x * $y % 2 + $x * $y % 3) % 2 === 0;
            default: return (($x + $y) % 2 + $x * $y % 3) % 2 === 0;
        }
    }

    private static function penalty($grid)
    {
        $size = count($grid);
        $score = 0;
        $dark = 0;
        $lines = [];

        for ($i = 0; $i < $size; $i++) {
            $row = '';
            $column = '';
            for ($j = 0; $j < $size; $j++) {
                $row .= $grid[$i][$j] ? '1' : '0';
                $column .= $grid[$j][$i] ? '1' : '0';
            }
            $lines[] = $row;
            $lines[] = $column;
            $dark += substr_count($row, '1');
        }

        foreach ($lines as $line) {
            preg_match_all('/0{5,}|1{5,}/', $line, $runs);
            foreach ($runs[0] as $run) $score += strlen($run) - 2;
            // The light border around the code counts too
            $edged = '0000' . $line . '0000';
            $score += 40 * (substr_count($edged, '10111010000') + substr_count($edged, '00001011101'));
        }

        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $a = $grid[$y][$x];
                if ($a === $grid[$y][$x + 1] && $a === $grid[$y + 1][$x] && $a === $grid[$y + 1][$x + 1]) {
                    $score += 3;
                }
            }
        }

        return $score + 10 * intdiv((int)abs($dark * 100 / ($size * $size) - 50), 5);
    }
}
