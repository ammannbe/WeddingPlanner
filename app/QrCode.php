<?php

declare(strict_types=1);

/**
 * Minimaler QR-Encoder (Byte-Modus, Fehlerkorrektur M) ohne externe Abhängigkeiten.
 * Ausgelegt auf die Swiss QR Bill, die zwingend Version 25 mit Level M verlangt.
 */
final class QrCode
{
    private const ALIGNMENT_POSITIONS = [
        25 => [6, 32, 58, 84, 110],
    ];

    /** Datenwörter und EC-Blöcke je Version bei Fehlerkorrektur M. */
    private const CAPACITY = [
        25 => ['data_words' => 1000, 'ec_per_block' => 28, 'blocks' => [[8, 47], [13, 48]]],
    ];

    /** @var array<int, int> */
    private static array $expTable = [];
    /** @var array<int, int> */
    private static array $logTable = [];

    /**
     * Liefert die Modul-Matrix (true = dunkel) für den Text.
     *
     * @return array<int, array<int, bool>>
     */
    public static function matrix(string $text, int $version = 25): array
    {
        if (!isset(self::CAPACITY[$version])) {
            throw new InvalidArgumentException('Nicht unterstützte QR-Version.');
        }
        self::initTables();

        $bits = self::encodeData($text, $version);
        $codewords = self::interleave($bits, $version);
        return self::render($codewords, $version);
    }

    public static function svg(string $text, int $size = 256, int $quietZone = 4, int $version = 25): string
    {
        $matrix = self::matrix($text, $version);
        $modules = count($matrix);
        $total = $modules + 2 * $quietZone;

        $path = '';
        foreach ($matrix as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $path .= sprintf('M%d %dh1v1h-1z', $x + $quietZone, $y + $quietZone);
                }
            }
        }

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" width="%2$d" height="%2$d" shape-rendering="crispEdges">'
            . '<rect width="%1$d" height="%1$d" fill="#ffffff"/><path d="%3$s" fill="#000000"/></svg>',
            $total,
            $size,
            $path
        );
    }

    private static function initTables(): void
    {
        if (self::$expTable !== []) {
            return;
        }
        $x = 1;
        for ($i = 0; $i < 256; $i++) {
            self::$expTable[$i] = $x;
            self::$logTable[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
    }

    private static function multiply(int $a, int $b): int
    {
        if ($a === 0 || $b === 0) {
            return 0;
        }
        return self::$expTable[(self::$logTable[$a] + self::$logTable[$b]) % 255];
    }

    /** @return array<int, int> Bitfolge als 0/1-Werte. */
    private static function encodeData(string $text, int $version): array
    {
        $capacity = self::CAPACITY[$version];
        $length = strlen($text);
        $maxBytes = $capacity['data_words'] - 3;
        if ($length > $maxBytes) {
            throw new InvalidArgumentException('Der Inhalt ist für einen QR-Code zu lang.');
        }

        $bits = [];
        self::pushBits($bits, 0b0100, 4);
        self::pushBits($bits, $length, 16);
        foreach (str_split($text) as $char) {
            self::pushBits($bits, ord($char), 8);
        }

        $totalBits = $capacity['data_words'] * 8;
        $terminator = min(4, $totalBits - count($bits));
        self::pushBits($bits, 0, $terminator);
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $pad = [0xEC, 0x11];
        $index = 0;
        while (count($bits) < $totalBits) {
            self::pushBits($bits, $pad[$index % 2], 8);
            $index++;
        }

        return $bits;
    }

    /** @param array<int, int> $bits */
    private static function pushBits(array &$bits, int $value, int $length): void
    {
        for ($i = $length - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    }

    /**
     * @param array<int, int> $bits
     * @return array<int, int>
     */
    private static function interleave(array $bits, int $version): array
    {
        $capacity = self::CAPACITY[$version];
        $dataWords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;
            for ($b = 0; $b < 8; $b++) {
                $byte = ($byte << 1) | ($bits[$i + $b] ?? 0);
            }
            $dataWords[] = $byte;
        }

        $blocks = [];
        $offset = 0;
        foreach ($capacity['blocks'] as [$count, $size]) {
            for ($i = 0; $i < $count; $i++) {
                $blocks[] = array_slice($dataWords, $offset, $size);
                $offset += $size;
            }
        }

        $ecBlocks = array_map(
            static fn(array $block): array => self::errorCorrection($block, $capacity['ec_per_block']),
            $blocks
        );

        $result = [];
        $maxData = max(array_map('count', $blocks));
        for ($i = 0; $i < $maxData; $i++) {
            foreach ($blocks as $block) {
                if (isset($block[$i])) {
                    $result[] = $block[$i];
                }
            }
        }
        for ($i = 0; $i < $capacity['ec_per_block']; $i++) {
            foreach ($ecBlocks as $block) {
                $result[] = $block[$i];
            }
        }

        return $result;
    }

    /**
     * @param array<int, int> $data
     * @return array<int, int>
     */
    private static function errorCorrection(array $data, int $ecLength): array
    {
        $generator = [1];
        for ($i = 0; $i < $ecLength; $i++) {
            $next = array_fill(0, count($generator) + 1, 0);
            foreach ($generator as $index => $coefficient) {
                $next[$index] ^= $coefficient;
                $next[$index + 1] ^= self::multiply($coefficient, self::$expTable[$i]);
            }
            $generator = $next;
        }

        $remainder = array_merge($data, array_fill(0, $ecLength, 0));
        $dataCount = count($data);
        for ($i = 0; $i < $dataCount; $i++) {
            $factor = $remainder[$i];
            if ($factor === 0) {
                continue;
            }
            foreach ($generator as $index => $coefficient) {
                $remainder[$i + $index] ^= self::multiply($coefficient, $factor);
            }
        }

        return array_slice($remainder, $dataCount, $ecLength);
    }

    /**
     * @param array<int, int> $codewords
     * @return array<int, array<int, bool>>
     */
    private static function render(array $codewords, int $version): array
    {
        $size = $version * 4 + 17;
        $matrix = array_fill(0, $size, array_fill(0, $size, false));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        self::placeFinders($matrix, $reserved, $size);
        self::placeAlignment($matrix, $reserved, $version, $size);
        self::placeTiming($matrix, $reserved, $size);
        self::reserveFormat($reserved, $size);
        self::reserveVersion($reserved, $size);

        self::placeData($matrix, $reserved, $codewords, $size);
        self::applyMask($matrix, $reserved, $size);
        self::placeFormat($matrix, $size);
        self::placeVersion($matrix, $version, $size);

        return $matrix;
    }

    /**
     * @param array<int, array<int, bool>> $matrix
     * @param array<int, array<int, bool>> $reserved
     */
    private static function placeFinders(array &$matrix, array &$reserved, int $size): void
    {
        foreach ([[0, 0], [$size - 7, 0], [0, $size - 7]] as [$ox, $oy]) {
            for ($y = -1; $y <= 7; $y++) {
                for ($x = -1; $x <= 7; $x++) {
                    $px = $ox + $x;
                    $py = $oy + $y;
                    if ($px < 0 || $py < 0 || $px >= $size || $py >= $size) {
                        continue;
                    }
                    $inRing = ($x === 0 || $x === 6) && $y >= 0 && $y <= 6;
                    $inRing = $inRing || (($y === 0 || $y === 6) && $x >= 0 && $x <= 6);
                    $inCore = $x >= 2 && $x <= 4 && $y >= 2 && $y <= 4;
                    $matrix[$py][$px] = $inRing || $inCore;
                    $reserved[$py][$px] = true;
                }
            }
        }
    }

    /**
     * @param array<int, array<int, bool>> $matrix
     * @param array<int, array<int, bool>> $reserved
     */
    private static function placeAlignment(array &$matrix, array &$reserved, int $version, int $size): void
    {
        $positions = self::ALIGNMENT_POSITIONS[$version] ?? [];
        foreach ($positions as $cy) {
            foreach ($positions as $cx) {
                if (($cx <= 8 && $cy <= 8) || ($cx >= $size - 9 && $cy <= 8) || ($cx <= 8 && $cy >= $size - 9)) {
                    continue;
                }
                for ($y = -2; $y <= 2; $y++) {
                    for ($x = -2; $x <= 2; $x++) {
                        $matrix[$cy + $y][$cx + $x] = max(abs($x), abs($y)) !== 1;
                        $reserved[$cy + $y][$cx + $x] = true;
                    }
                }
            }
        }
    }

    /**
     * @param array<int, array<int, bool>> $matrix
     * @param array<int, array<int, bool>> $reserved
     */
    private static function placeTiming(array &$matrix, array &$reserved, int $size): void
    {
        for ($i = 8; $i < $size - 8; $i++) {
            $dark = $i % 2 === 0;
            $matrix[6][$i] = $dark;
            $reserved[6][$i] = true;
            $matrix[$i][6] = $dark;
            $reserved[$i][6] = true;
        }
        $matrix[$size - 8][8] = true;
        $reserved[$size - 8][8] = true;
    }

    /** @param array<int, array<int, bool>> $reserved */
    private static function reserveFormat(array &$reserved, int $size): void
    {
        for ($i = 0; $i <= 8; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[8][$size - 1 - $i] = true;
            $reserved[$size - 1 - $i][8] = true;
        }
    }

    /** @param array<int, array<int, bool>> $reserved */
    private static function reserveVersion(array &$reserved, int $size): void
    {
        for ($y = 0; $y < 6; $y++) {
            for ($x = 0; $x < 3; $x++) {
                $reserved[$y][$size - 11 + $x] = true;
                $reserved[$size - 11 + $x][$y] = true;
            }
        }
    }

    /**
     * @param array<int, array<int, bool>> $matrix
     * @param array<int, array<int, bool>> $reserved
     * @param array<int, int> $codewords
     */
    private static function placeData(array &$matrix, array $reserved, array $codewords, int $size): void
    {
        $bitIndex = 0;
        $total = count($codewords) * 8;
        $upward = true;

        for ($right = $size - 1; $right > 0; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($step = 0; $step < $size; $step++) {
                $y = $upward ? $size - 1 - $step : $step;
                foreach ([0, 1] as $offset) {
                    $x = $right - $offset;
                    if ($reserved[$y][$x]) {
                        continue;
                    }
                    $bit = 0;
                    if ($bitIndex < $total) {
                        $bit = ($codewords[$bitIndex >> 3] >> (7 - ($bitIndex & 7))) & 1;
                    }
                    $matrix[$y][$x] = $bit === 1;
                    $bitIndex++;
                }
            }
            $upward = !$upward;
        }
    }

    /**
     * Maske 0 genügt; die Swiss QR Bill schreibt keine bestimmte Maske vor.
     *
     * @param array<int, array<int, bool>> $matrix
     * @param array<int, array<int, bool>> $reserved
     */
    private static function applyMask(array &$matrix, array $reserved, int $size): void
    {
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if (!$reserved[$y][$x] && ($y + $x) % 2 === 0) {
                    $matrix[$y][$x] = !$matrix[$y][$x];
                }
            }
        }
    }

    /** @param array<int, array<int, bool>> $matrix */
    private static function placeFormat(array &$matrix, int $size): void
    {
        // Fehlerkorrektur M (0b00), Maske 0 (0b000), inklusive BCH-Rest und XOR-Maske.
        $format = 0b101010000010010;
        for ($i = 0; $i <= 5; $i++) {
            $matrix[8][$i] = (bool) (($format >> (14 - $i)) & 1);
        }
        $matrix[8][7] = (bool) (($format >> 8) & 1);
        $matrix[8][8] = (bool) (($format >> 7) & 1);
        $matrix[7][8] = (bool) (($format >> 6) & 1);
        for ($i = 9; $i <= 14; $i++) {
            $matrix[14 - $i][8] = (bool) (($format >> (14 - $i)) & 1);
        }
        // Zweite Kopie: Bits 0-7 rechts neben dem oberen Finder, Bits 8-14 unter dem linken.
        for ($i = 0; $i <= 7; $i++) {
            $matrix[8][$size - 1 - $i] = (bool) (($format >> $i) & 1);
        }
        for ($i = 8; $i <= 14; $i++) {
            $matrix[$size - 15 + $i][8] = (bool) (($format >> $i) & 1);
        }
    }

    /** @param array<int, array<int, bool>> $matrix */
    private static function placeVersion(array &$matrix, int $version, int $size): void
    {
        if ($version < 7) {
            return;
        }
        $remainder = $version;
        for ($i = 0; $i < 12; $i++) {
            $remainder <<= 1;
            if ($remainder & 0x1000) {
                $remainder ^= 0x1F25;
            }
        }
        $bits = ($version << 12) | $remainder;

        for ($i = 0; $i < 18; $i++) {
            $bit = (bool) (($bits >> $i) & 1);
            $x = intdiv($i, 3);
            $y = $i % 3;
            $matrix[$x][$size - 11 + $y] = $bit;
            $matrix[$size - 11 + $y][$x] = $bit;
        }
    }
}
