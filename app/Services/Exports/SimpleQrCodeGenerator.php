<?php

namespace App\Services\Exports;

/**
 * Generator QR Code deterministik tanpa dependensi eksternal (ISO 18004 Byte Mode v3-L / v4-L).
 * Menghasilkan matriks modul boolean yang dapat dirender ke SVG (HTML preview) maupun vector PDF.
 */
class SimpleQrCodeGenerator
{
    /**
     * Hasilkan matriks boolean QR Code 29x29 (Version 3-L, hingga 53 byte payload) dengan format valid.
     *
     * @return array<int, array<int, bool>>
     */
    public function matrix(string $payload): array
    {
        $bytes = array_values(unpack('C*', substr($payload, 0, 52)) ?: []);
        $size = 29;
        $grid = array_fill(0, $size, array_fill(0, $size, null));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        // 1. Finder patterns (7x7) + separators
        $this->placeFinder($grid, $reserved, 0, 0);
        $this->placeFinder($grid, $reserved, 0, $size - 7);
        $this->placeFinder($grid, $reserved, $size - 7, 0);

        // 2. Alignment pattern for Version 3 centered at (22, 22)
        $this->placeAlignment($grid, $reserved, 22, 22);

        // 3. Timing patterns
        for ($i = 8; $i < $size - 8; $i++) {
            $bit = ($i % 2) === 0;
            $grid[6][$i] = $bit;
            $reserved[6][$i] = true;
            $grid[$i][6] = $bit;
            $reserved[$i][6] = true;
        }

        // 4. Dark module + format info reservation
        $grid[(4 * 3) + 9][8] = true;
        $reserved[(4 * 3) + 9][8] = true;
        $this->reserveFormatInfo($reserved, $size);

        // 5. Encode Data Codewords (55 data + 15 EC = 70 bytes for Version 3-L)
        $codewords = $this->encodeDataAndEc($bytes, 55, 15);
        $bits = [];
        foreach ($codewords as $cw) {
            for ($b = 7; $b >= 0; $b--) {
                $bits[] = (($cw >> $b) & 1) === 1;
            }
        }

        // Place data bits in zig-zag order + apply mask 0 ((row + col) % 2 == 0)
        $bitIdx = 0;
        $dirUp = true;
        for ($col = $size - 1; $col > 0; $col -= 2) {
            if ($col === 6) {
                $col--;
            }
            for ($step = 0; $step < $size; $step++) {
                $row = $dirUp ? ($size - 1 - $step) : $step;
                for ($offset = 0; $offset < 2; $offset++) {
                    $c = $col - $offset;
                    if ($reserved[$row][$c]) {
                        continue;
                    }
                    $bit = $bits[$bitIdx] ?? false;
                    $bitIdx++;
                    $grid[$row][$c] = (($row + $c) % 2 === 0) ? ! $bit : $bit;
                }
            }
            $dirUp = ! $dirUp;
        }

        // 6. Write Format Info for EC Level L (01) + Mask 0 (000) => precomputed 15-bit sequence 0x77C4 = 111011111000100
        $this->writeFormatInfo($grid, $size, 0x77C4);

        return array_map(
            fn (array $row): array => array_map(fn (?bool $cell): bool => (bool) $cell, $row),
            $grid
        );
    }

    /**
     * Render SVG vector QR Code siap pakai di pratinjau HTML & halaman cetak.
     */
    public function toSvg(string $payload, int $pixelSize = 96): string
    {
        $matrix = $this->matrix($payload);
        $count = count($matrix);
        $quiet = 2;
        $total = $count + ($quiet * 2);

        $rects = '';
        for ($r = 0; $r < $count; $r++) {
            for ($c = 0; $c < $count; $c++) {
                if ($matrix[$r][$c]) {
                    $x = $c + $quiet;
                    $y = $r + $quiet;
                    $rects .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"1\" height=\"1\" fill=\"#0E2046\"/>";
                }
            }
        }

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$total} {$total}\" width=\"{$pixelSize}\" height=\"{$pixelSize}\" shape-rendering=\"crispEdges\" role=\"img\" aria-label=\"QR Validasi Digital\"><rect width=\"{$total}\" height=\"{$total}\" fill=\"#FFFFFF\"/>{$rects}</svg>";
    }

    /**
     * @param  array<int, array<int, ?bool>>  $grid
     * @param  array<int, array<int, bool>>  $reserved
     */
    protected function placeFinder(array &$grid, array &$reserved, int $top, int $left): void
    {
        $size = count($grid);
        for ($r = -1; $r <= 7; $r++) {
            for ($c = -1; $c <= 7; $c++) {
                $rr = $top + $r;
                $cc = $left + $c;
                if ($rr < 0 || $rr >= $size || $cc < 0 || $cc >= $size) {
                    continue;
                }
                $isBorder = ($r === -1 || $r === 7 || $c === -1 || $c === 7);
                $isDark = ! $isBorder && (
                    $r === 0 || $r === 6 || $c === 0 || $c === 6 || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4)
                );
                $grid[$rr][$cc] = $isDark;
                $reserved[$rr][$cc] = true;
            }
        }
    }

    /**
     * @param  array<int, array<int, ?bool>>  $grid
     * @param  array<int, array<int, bool>>  $reserved
     */
    protected function placeAlignment(array &$grid, array &$reserved, int $centerR, int $centerC): void
    {
        for ($r = -2; $r <= 2; $r++) {
            for ($c = -2; $c <= 2; $c++) {
                $isDark = (abs($r) === 2 || abs($c) === 2 || ($r === 0 && $c === 0));
                $grid[$centerR + $r][$centerC + $c] = $isDark;
                $reserved[$centerR + $r][$centerC + $c] = true;
            }
        }
    }

    /**
     * @param  array<int, array<int, bool>>  $reserved
     */
    protected function reserveFormatInfo(array &$reserved, int $size): void
    {
        for ($i = 0; $i <= 8; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
        for ($i = $size - 8; $i < $size; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
    }

    /**
     * @param  array<int, array<int, ?bool>>  $grid
     */
    protected function writeFormatInfo(array &$grid, int $size, int $formatBits): void
    {
        $coordsA = [
            [8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8],
            [7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8],
        ];
        $coordsB = [
            [$size - 1, 8], [$size - 2, 8], [$size - 3, 8], [$size - 4, 8], [$size - 5, 8], [$size - 6, 8], [$size - 7, 8],
            [8, $size - 8], [8, $size - 7], [8, $size - 6], [8, $size - 5], [8, $size - 4], [8, $size - 3], [8, $size - 2], [8, $size - 1],
        ];

        for ($i = 0; $i < 15; $i++) {
            $bit = (($formatBits >> (14 - $i)) & 1) === 1;
            $grid[$coordsA[$i][0]][$coordsA[$i][1]] = $bit;
            $grid[$coordsB[$i][0]][$coordsB[$i][1]] = $bit;
        }
    }

    /**
     * @param  array<int, int>  $bytes
     * @return array<int, int>
     */
    protected function encodeDataAndEc(array $bytes, int $dataCount, int $ecCount): array
    {
        $bitStream = '';
        // Mode: 0100 (Byte mode), Length: 8 bits
        $bitStream .= '0100'.str_pad(decbin(count($bytes)), 8, '0', STR_PAD_LEFT);
        foreach ($bytes as $b) {
            $bitStream .= str_pad(decbin($b), 8, '0', STR_PAD_LEFT);
        }

        $maxBits = $dataCount * 8;
        $terminatorLen = min(4, $maxBits - strlen($bitStream));
        $bitStream .= str_repeat('0', $terminatorLen);

        while ((strlen($bitStream) % 8) !== 0) {
            $bitStream .= '0';
        }

        $padBytes = ['11101100', '00010001'];
        $padIdx = 0;
        while (strlen($bitStream) < $maxBits) {
            $bitStream .= $padBytes[$padIdx % 2];
            $padIdx++;
        }

        $dataCodewords = [];
        for ($i = 0; $i < $dataCount; $i++) {
            $dataCodewords[] = (int) bindec(substr($bitStream, $i * 8, 8));
        }

        $ecCodewords = $this->reedSolomonEc($dataCodewords, $ecCount);

        return array_merge($dataCodewords, $ecCodewords);
    }

    /**
     * @param  array<int, int>  $data
     * @return array<int, int>
     */
    protected function reedSolomonEc(array $data, int $ecCount): array
    {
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

        // Build generator polynomial
        $gen = [1];
        for ($i = 0; $i < $ecCount; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $factor = $exp[$i];
            for ($j = 0; $j < count($gen); $j++) {
                $next[$j] ^= $gen[$j];
                if ($gen[$j] !== 0) {
                    $next[$j + 1] ^= $exp[$log[$gen[$j]] + $log[$factor]];
                }
            }
            $gen = $next;
        }

        $work = array_merge($data, array_fill(0, $ecCount, 0));
        for ($i = 0; $i < count($data); $i++) {
            $coef = $work[$i];
            if ($coef !== 0) {
                for ($j = 0; $j < count($gen); $j++) {
                    if ($gen[$j] !== 0) {
                        $work[$i + $j] ^= $exp[$log[$gen[$j]] + $log[$coef]];
                    }
                }
            }
        }

        return array_slice($work, count($data));
    }
}
