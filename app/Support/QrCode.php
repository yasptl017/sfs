<?php

namespace App\Support;

/**
 * QR code (model 2, byte mode, error correction M, versions 1-6 = up to 106 characters) as an inline SVG - for printing a voucher's code.
 * Self-contained: no library and no image extension needed.
 */
class QrCode
{
    /** [data codewords, EC codewords per block, blocks] for versions 1..6 at level M */
    private const VERSIONS = [1 => [16, 10, 1], 2 => [28, 16, 1], 3 => [44, 26, 1], 4 => [64, 18, 2], 5 => [86, 24, 2], 6 => [108, 16, 4]];

    private int $size;

    /** @var array<int, array<int, bool>> */
    private array $modules = [];

    /** @var array<int, array<int, bool>> */
    private array $isFunction = [];

    private function __construct(private int $version)
    {
        $this->size = 17 + 4 * $version;
        for ($y = 0; $y < $this->size; $y++) {
            $this->modules[$y] = array_fill(0, $this->size, false);
            $this->isFunction[$y] = array_fill(0, $this->size, false);
        }
    }

    /** Dark (true) / light (false) modules, row by row. Returns [] when the text is too long or empty. */
    public static function matrix(string $text): array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        if (! $bytes) {
            return [];
        }
        $version = null;
        foreach (self::VERSIONS as $v => [$data]) {
            if (count($bytes) <= $data - 2) {
                $version = $v;
                break;
            }
        }
        if ($version === null) {
            return [];
        }
        $qr = new self($version);
        $qr->drawFunctionPatterns();
        $qr->drawCodewords($qr->addEcAndInterleave($qr->dataCodewords($bytes)));
        $qr->applyBestMask();

        return $qr->modules;
    }

    public static function svg(string $text, int $pixels = 120): string
    {
        $m = self::matrix($text);
        if (! $m) {
            return '';
        }
        $n = count($m);
        $quiet = 4;
        $total = $n + 2 * $quiet;
        $path = '';
        foreach ($m as $y => $row) {
            $x = 0;
            while ($x < $n) {
                if ($row[$x]) {
                    $start = $x;
                    while ($x < $n && $row[$x]) {
                        $x++;
                    }
                    $path .= 'M'.($start + $quiet).','.($y + $quiet).'h'.($x - $start).'v1h-'.($x - $start).'z';
                } else {
                    $x++;
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$pixels.'" height="'.$pixels.'" viewBox="0 0 '.$total.' '.$total.'" shape-rendering="crispEdges" role="img" aria-label="QR code '.e($text).'"><rect width="100%" height="100%" fill="#fff"/><path d="'.$path.'" fill="#000"/></svg>';
    }

    // ---------------------------------------------------------------- data

    /** @param int[] $bytes */
    private function dataCodewords(array $bytes): array
    {
        [$capacity] = self::VERSIONS[$this->version];
        $bits = '0100'.str_pad(decbin(count($bytes)), 8, '0', STR_PAD_LEFT);
        foreach ($bytes as $b) {
            $bits .= str_pad(decbin($b), 8, '0', STR_PAD_LEFT);
        }
        $bits .= str_repeat('0', min(4, $capacity * 8 - strlen($bits)));
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
        $words = array_map('bindec', str_split($bits, 8));
        for ($pad = 0xEC; count($words) < $capacity; $pad ^= 0xEC ^ 0x11) {
            $words[] = $pad;
        }

        return $words;
    }

    private function addEcAndInterleave(array $data): array
    {
        [, $eccLen, $blocks] = self::VERSIONS[$this->version];
        $perBlock = intdiv(count($data), $blocks);
        $divisor = $this->rsDivisor($eccLen);
        $dataBlocks = $eccBlocks = [];
        for ($b = 0; $b < $blocks; $b++) {
            $chunk = array_slice($data, $b * $perBlock, $perBlock);
            $dataBlocks[] = $chunk;
            $eccBlocks[] = $this->rsRemainder($chunk, $divisor);
        }
        $out = [];
        for ($i = 0; $i < $perBlock; $i++) {
            foreach ($dataBlocks as $blk) {
                $out[] = $blk[$i];
            }
        }
        for ($i = 0; $i < $eccLen; $i++) {
            foreach ($eccBlocks as $blk) {
                $out[] = $blk[$i];
            }
        }

        return $out;
    }

    private static function gfMul(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }

        return $z;
    }

    private function rsDivisor(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::gfMul($result[$j], $root);
                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = self::gfMul($root, 0x02);
        }

        return $result;
    }

    private function rsRemainder(array $data, array $divisor): array
    {
        $result = array_fill(0, count($divisor), 0);
        foreach ($data as $b) {
            $factor = $b ^ array_shift($result);
            $result[] = 0;
            foreach ($divisor as $i => $coef) {
                $result[$i] ^= self::gfMul($coef, $factor);
            }
        }

        return $result;
    }

    // ---------------------------------------------------------------- drawing

    private function setFunction(int $x, int $y, bool $dark): void
    {
        $this->modules[$y][$x] = $dark;
        $this->isFunction[$y][$x] = true;
    }

    private function drawFunctionPatterns(): void
    {
        for ($i = 0; $i < $this->size; $i++) {
            $this->setFunction(6, $i, $i % 2 === 0);
            $this->setFunction($i, 6, $i % 2 === 0);
        }
        foreach ([[3, 3], [$this->size - 4, 3], [3, $this->size - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $x = $cx + $dx;
                    $y = $cy + $dy;
                    if ($x >= 0 && $x < $this->size && $y >= 0 && $y < $this->size) {
                        $d = max(abs($dx), abs($dy));
                        $this->setFunction($x, $y, $d !== 2 && $d !== 4);
                    }
                }
            }
        }
        if ($this->version >= 2) {   // one alignment pattern, bottom right
            $c = $this->size - 7;
            for ($dy = -2; $dy <= 2; $dy++) {
                for ($dx = -2; $dx <= 2; $dx++) {
                    $this->setFunction($c + $dx, $c + $dy, max(abs($dx), abs($dy)) !== 1);
                }
            }
        }
        $this->drawFormat(0);   // reserves the format areas
    }

    private function drawFormat(int $mask): void
    {
        $data = $mask;   // level M = 00
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;
        $bit = fn (int $i) => (($bits >> $i) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) {
            $this->setFunction(8, $i, $bit($i));
        }
        $this->setFunction(8, 7, $bit(6));
        $this->setFunction(8, 8, $bit(7));
        $this->setFunction(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $this->setFunction(14 - $i, 8, $bit($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $this->setFunction($this->size - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->setFunction(8, $this->size - 15 + $i, $bit($i));
        }
        $this->setFunction(8, $this->size - 8, true);   // the always-dark module
    }

    private function drawCodewords(array $words): void
    {
        $total = count($words) * 8;
        $i = 0;
        for ($right = $this->size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $this->size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? $this->size - 1 - $vert : $vert;
                    if (! $this->isFunction[$y][$x] && $i < $total) {
                        $this->modules[$y][$x] = (($words[$i >> 3] >> (7 - ($i & 7))) & 1) === 1;
                        $i++;
                    }
                }
            }
        }
    }

    private function applyMask(int $mask): void
    {
        for ($y = 0; $y < $this->size; $y++) {
            for ($x = 0; $x < $this->size; $x++) {
                $invert = match ($mask) {
                    0 => ($x + $y) % 2 === 0, 1 => $y % 2 === 0, 2 => $x % 3 === 0, 3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0, 5 => $x * $y % 2 + $x * $y % 3 === 0,
                    6 => ($x * $y % 2 + $x * $y % 3) % 2 === 0, default => (($x + $y) % 2 + $x * $y % 3) % 2 === 0,
                };
                if (! $this->isFunction[$y][$x] && $invert) {
                    $this->modules[$y][$x] = ! $this->modules[$y][$x];
                }
            }
        }
    }

    private function applyBestMask(): void
    {
        $best = 0;
        $bestScore = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $this->applyMask($mask);
            $this->drawFormat($mask);
            $score = $this->penalty();
            if ($score < $bestScore) {
                $best = $mask;
                $bestScore = $score;
            }
            $this->applyMask($mask);   // undo
        }
        $this->applyMask($best);
        $this->drawFormat($best);
    }

    private function penalty(): int
    {
        $n = $this->size;
        $score = 0;
        $lines = [];
        for ($i = 0; $i < $n; $i++) {
            $row = $col = '';
            for ($j = 0; $j < $n; $j++) {
                $row .= $this->modules[$i][$j] ? '1' : '0';
                $col .= $this->modules[$j][$i] ? '1' : '0';
            }
            $lines[] = $row;
            $lines[] = $col;
        }
        foreach ($lines as $s) {
            if (preg_match_all('/(.)\1{4,}/', $s, $m)) {
                foreach ($m[0] as $run) {
                    $score += 3 + strlen($run) - 5;
                }
            }
            $score += 40 * (preg_match_all('/(?=10111010000|00001011101)/', $s));
        }
        for ($y = 0; $y < $n - 1; $y++) {
            for ($x = 0; $x < $n - 1; $x++) {
                $c = $this->modules[$y][$x];
                if ($c === $this->modules[$y][$x + 1] && $c === $this->modules[$y + 1][$x] && $c === $this->modules[$y + 1][$x + 1]) {
                    $score += 3;
                }
            }
        }
        $dark = 0;
        foreach ($this->modules as $row) {
            $dark += count(array_filter($row));
        }
        $total = $n * $n;
        $score += (int) (ceil(abs($dark * 20 - $total * 10) / $total) - 1) * 10;

        return $score;
    }
}
