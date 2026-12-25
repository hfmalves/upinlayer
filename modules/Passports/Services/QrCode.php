<?php

namespace Modules\Passports\Services;

use InvalidArgumentException;

/** QR code of a short text (ISO/IEC 18004), with medium error correction: versions 1 to 10, up to 213 bytes. */
final class QrCode
{
    /** Version => error correction bytes per block, blocks and total bytes. */
    private const VERSIONS = [
        1 => [10, 1, 26],
        [16, 1, 44],
        [26, 1, 70],
        [18, 2, 100],
        [24, 2, 134],
        [16, 4, 172],
        [18, 4, 196],
        [22, 4, 242],
        [22, 5, 292],
        [26, 5, 346],
    ];
    private const ALIGNMENT = [1 => [], [6, 18], [6, 22], [6, 26], [6, 30], [6, 34], [6, 22, 38], [6, 24, 42], [6, 26, 46], [6, 28, 50]];
    private const MARGIN = 4;

    private int $version;
    private int $size;

    /** @var list<list<bool>> Rows of dark (true) and light modules. */
    private array $modules;

    /** @var list<list<bool>> Modules that do not carry data. */
    private array $fixed;

    public function __construct(string $text)
    {
        foreach (self::VERSIONS as $version => [$correction, $blocks, $total]) {
            $capacity = $total - $correction * $blocks;
            if (strlen($text) + ($version < 10 ? 2 : 3) <= $capacity) {
                $this->version = $version;
                break;
            }
        }
        if (!isset($this->version)) {
            throw new InvalidArgumentException('The text is too long for the QR code.');
        }
        $this->size = 17 + 4 * $this->version;
        $this->modules = $this->fixed = array_fill(0, $this->size, array_fill(0, $this->size, false));
        $this->patterns();
        $this->place($this->protect($this->data($text, $capacity)));
        $this->mask();
    }

    public function svg(): string
    {
        $side = $this->size + 2 * self::MARGIN;
        $path = '';
        foreach ($this->modules as $y => $row) {
            foreach ($row as $x => $dark) {
                $path .= $dark ? 'M' . ($x + self::MARGIN) . ' ' . ($y + self::MARGIN) . 'h1v1h-1z' : '';
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $side . ' ' . $side . '" shape-rendering="crispEdges">'
            . '<path fill="#fff" d="M0 0h' . $side . 'v' . $side . 'H0z"/><path d="' . $path . '"/></svg>';
    }

    public function png(int $scale = 16): string
    {
        $side = ($this->size + 2 * self::MARGIN) * $scale;
        $image = imagecreate($side, $side);
        imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        foreach ($this->modules as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $left = ($x + self::MARGIN) * $scale;
                    $top = ($y + self::MARGIN) * $scale;
                    imagefilledrectangle($image, $left, $top, $left + $scale - 1, $top + $scale - 1, $black);
                }
            }
        }
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    /** @return list<int> Bytes of the text with its header, filled up to the capacity. */
    private function data(string $text, int $capacity): array
    {
        $bits = '0100' . sprintf($this->version < 10 ? '%08b' : '%016b', strlen($text));
        foreach (str_split($text) as $char) {
            $bits .= sprintf('%08b', ord($char));
        }
        $bits .= str_repeat('0', min(4, $capacity * 8 - strlen($bits)));
        $bits = str_pad($bits, (int) ceil(strlen($bits) / 8) * 8, '0');
        $bytes = array_map(bindec(...), str_split($bits, 8));
        for ($fill = 0xEC; count($bytes) < $capacity; $fill ^= 0xEC ^ 0x11) {
            $bytes[] = $fill;
        }

        return $bytes;
    }

    /** Splits the bytes in blocks, adds the error correction and mixes them. @return list<int> */
    private function protect(array $data): array
    {
        [$correction, $total, $bytes] = self::VERSIONS[$this->version];
        $short = $total - $bytes % $total;
        $length = intdiv($bytes, $total) - $correction;
        $divisor = self::divisor($correction);
        $blocks = $extra = [];
        for ($i = 0, $from = 0; $i < $total; $i++) {
            $block = array_slice($data, $from, $length + ($i < $short ? 0 : 1));
            $from += count($block);
            $blocks[] = $block;
            $extra[] = self::remainder($block, $divisor);
        }
        $result = [];
        for ($i = 0; $i <= $length; $i++) {
            foreach ($blocks as $block) {
                if (isset($block[$i])) {
                    $result[] = $block[$i];
                }
            }
        }
        for ($i = 0; $i < $correction; $i++) {
            foreach ($extra as $block) {
                $result[] = $block[$i];
            }
        }

        return $result;
    }

    /** @return list<int> */
    private static function divisor(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::multiply($result[$j], $root) ^ ($result[$j + 1] ?? 0);
            }
            $root = self::multiply($root, 2);
        }

        return $result;
    }

    /** @return list<int> */
    private static function remainder(array $data, array $divisor): array
    {
        $result = array_fill(0, count($divisor), 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($result);
            $result[] = 0;
            foreach ($divisor as $i => $value) {
                $result[$i] ^= self::multiply($value, $factor);
            }
        }

        return $result;
    }

    /** Product in the field GF(2^8) of the QR codes. */
    private static function multiply(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }

        return $z;
    }

    private function patterns(): void
    {
        for ($i = 0; $i < $this->size; $i++) {
            $this->fix(6, $i, $i % 2 === 0);
            $this->fix($i, 6, $i % 2 === 0);
        }
        $last = $this->size - 4;
        foreach ([[3, 3], [$last, 3], [3, $last]] as [$x, $y]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    if ($x + $dx >= 0 && $x + $dx < $this->size && $y + $dy >= 0 && $y + $dy < $this->size) {
                        $distance = max(abs($dx), abs($dy));
                        $this->fix($x + $dx, $y + $dy, $distance !== 2 && $distance !== 4);
                    }
                }
            }
        }
        $positions = self::ALIGNMENT[$this->version];
        $end = count($positions) - 1;
        foreach ($positions as $i => $x) {
            foreach ($positions as $j => $y) {
                // These three corners already have the big squares.
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $end) || ($i === $end && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->fix($x + $dx, $y + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        $this->format(0);
        if ($this->version >= 7) {
            $rest = $this->version;
            for ($i = 0; $i < 12; $i++) {
                $rest = ($rest << 1) ^ (($rest >> 11) * 0x1F25);
            }
            $bits = $this->version << 12 | $rest;
            for ($i = 0; $i < 18; $i++) {
                $a = $this->size - 11 + $i % 3;
                $b = intdiv($i, 3);
                $this->fix($a, $b, (bool) (($bits >> $i) & 1));
                $this->fix($b, $a, (bool) (($bits >> $i) & 1));
            }
        }
    }

    /** Medium correction and the mask, written twice. */
    private function format(int $mask): void
    {
        $rest = $mask;
        for ($i = 0; $i < 10; $i++) {
            $rest = ($rest << 1) ^ (($rest >> 9) * 0x537);
        }
        $bits = ($mask << 10 | $rest) ^ 0x5412;
        $bit = static fn (int $i): bool => (bool) (($bits >> $i) & 1);
        for ($i = 0; $i <= 5; $i++) {
            $this->fix(8, $i, $bit($i));
        }
        $this->fix(8, 7, $bit(6));
        $this->fix(8, 8, $bit(7));
        $this->fix(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $this->fix(14 - $i, 8, $bit($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $this->fix($this->size - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->fix(8, $this->size - 15 + $i, $bit($i));
        }
        $this->fix(8, $this->size - 8, true);
    }

    private function fix(int $x, int $y, bool $dark): void
    {
        $this->modules[$y][$x] = $dark;
        $this->fixed[$y][$x] = true;
    }

    /** Writes the bytes in pairs of columns, from right to left, going up and down. */
    private function place(array $bytes): void
    {
        $i = 0;
        $total = count($bytes) * 8;
        for ($right = $this->size - 1; $right >= 1; $right -= 2) {
            $right = $right === 6 ? 5 : $right;
            for ($step = 0; $step < $this->size; $step++) {
                foreach ([$right, $right - 1] as $x) {
                    $y = (($right + 1) & 2) === 0 ? $this->size - 1 - $step : $step;
                    if (!$this->fixed[$y][$x] && $i < $total) {
                        $this->modules[$y][$x] = (bool) (($bytes[$i >> 3] >> (7 - ($i & 7))) & 1);
                        $i++;
                    }
                }
            }
        }
    }

    /** Uses the mask that is easiest to read. */
    private function mask(): void
    {
        $plain = $this->modules;
        $best = null;
        foreach (range(0, 7) as $mask) {
            $this->modules = $plain;
            foreach ($plain as $y => $row) {
                foreach ($row as $x => $dark) {
                    if (!$this->fixed[$y][$x]) {
                        $this->modules[$y][$x] = $dark !== self::masked($mask, $x, $y);
                    }
                }
            }
            $this->format($mask);
            $penalty = $this->penalty();
            if ($best === null || $penalty < $best[0]) {
                $best = [$penalty, $this->modules];
            }
        }
        $this->modules = $best[1];
    }

    private static function masked(int $mask, int $x, int $y): bool
    {
        return match ($mask) {
            0 => ($x + $y) % 2,
            1 => $y % 2,
            2 => $x % 3,
            3 => ($x + $y) % 3,
            4 => (intdiv($x, 3) + intdiv($y, 2)) % 2,
            5 => $x * $y % 2 + $x * $y % 3,
            6 => ($x * $y % 2 + $x * $y % 3) % 2,
            7 => (($x + $y) % 2 + $x * $y % 3) % 2,
        } === 0;
    }

    private function penalty(): int
    {
        $penalty = $dark = 0;
        $lines = [];
        foreach ($this->modules as $row) {
            $lines[] = implode('', array_map(intval(...), $row));
            $dark += count(array_filter($row));
        }
        for ($x = 0; $x < $this->size; $x++) {
            $lines[] = implode('', array_map(intval(...), array_column($this->modules, $x)));
        }
        foreach ($lines as $line) {
            preg_match_all('/0{5,}|1{5,}/', $line, $runs);
            foreach ($runs[0] as $run) {
                $penalty += strlen($run) - 2;
            }
            $penalty += 40 * preg_match_all('/(?=00001011101|10111010000)/', $line);
        }
        for ($y = 1; $y < $this->size; $y++) {
            for ($x = 1; $x < $this->size; $x++) {
                $color = $this->modules[$y][$x];
                if ($color === $this->modules[$y - 1][$x] && $color === $this->modules[$y][$x - 1] && $color === $this->modules[$y - 1][$x - 1]) {
                    $penalty += 3;
                }
            }
        }

        return $penalty + 10 * (int) floor(abs($dark * 100 / $this->size ** 2 - 50) / 5);
    }
}
