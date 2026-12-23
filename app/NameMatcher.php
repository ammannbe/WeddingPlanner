<?php

declare(strict_types=1);

/**
 * Tolerant comparison of household names for the guest login.
 *
 * The household name is the only guest credential, so the tolerance is deliberately small:
 * accents and case are ignored, a few spelling variants are folded together (c/k/z, ph/f,
 * y/i, double letters, ...), and on top of that a short Damerau-Levenshtein distance per token
 * is allowed. Token count and order must match. Pure PHP (no ext-intl), so the behaviour is the
 * same on every host.
 */
final class NameMatcher
{
    /** Lower-case Latin letters with diacritics and ligatures mapped to plain ASCII. */
    private const ASCII_MAP = [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'ā' => 'a', 'ă' => 'a', 'ą' => 'a',
        'æ' => 'ae', 'ç' => 'c', 'ć' => 'c', 'ĉ' => 'c', 'ċ' => 'c', 'č' => 'c', 'ď' => 'd', 'đ' => 'd', 'ð' => 'd',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ē' => 'e', 'ĕ' => 'e', 'ė' => 'e', 'ę' => 'e', 'ě' => 'e',
        'ĝ' => 'g', 'ğ' => 'g', 'ġ' => 'g', 'ģ' => 'g', 'ĥ' => 'h', 'ħ' => 'h',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ĩ' => 'i', 'ī' => 'i', 'ĭ' => 'i', 'į' => 'i', 'ı' => 'i',
        'ĳ' => 'ij', 'ĵ' => 'j', 'ķ' => 'k', 'ĺ' => 'l', 'ļ' => 'l', 'ľ' => 'l', 'ŀ' => 'l', 'ł' => 'l',
        'ñ' => 'n', 'ń' => 'n', 'ņ' => 'n', 'ň' => 'n',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o', 'ō' => 'o', 'ŏ' => 'o', 'ő' => 'o',
        'œ' => 'oe', 'ŕ' => 'r', 'ŗ' => 'r', 'ř' => 'r', 'ś' => 's', 'ŝ' => 's', 'ş' => 's', 'š' => 's', 'ș' => 's',
        'ß' => 'ss', 'ţ' => 't', 'ť' => 't', 'ț' => 't', 'þ' => 'th',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ũ' => 'u', 'ū' => 'u', 'ŭ' => 'u', 'ů' => 'u', 'ű' => 'u', 'ų' => 'u',
        'ŵ' => 'w', 'ý' => 'y', 'ÿ' => 'y', 'ŷ' => 'y', 'ź' => 'z', 'ż' => 'z', 'ž' => 'z',
        // Punctuation that only separates or decorates names.
        '-' => ' ', '‐' => ' ', '‑' => ' ', '–' => ' ', '—' => ' ', '/' => ' ', ',' => ' ', ';' => ' ',
        '(' => ' ', ')' => ' ', '.' => ' ', "'" => '', '’' => '', '‘' => '', '`' => '', '´' => '', '"' => '',
        '＋' => '&', '＆' => '&', '+' => '&',
    ];

    /** Maximum total edit distance over all tokens. */
    private const MAX_TOTAL_DISTANCE = 2;

    /**
     * Case-, whitespace- and accent-insensitive ASCII form ("Irène  Müller" -> "irene muller").
     * Characters outside the transliteration table (other scripts) are kept as they are.
     */
    public static function fold(string $value): string
    {
        $value = strtr(Security::normalizeLogin($value), self::ASCII_MAP);
        $value = str_replace('&', ' & ', $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        return trim($value);
    }

    /**
     * Comparison tokens: folded words with "und"/"and" unified to "&" and each word reduced to a
     * spelling key. Returns null when the name contains characters this matcher cannot fold
     * (then only the exact login applies).
     *
     * @return list<string>|null
     */
    public static function tokens(string $value): ?array
    {
        $folded = self::fold($value);
        if ($folded === '' || preg_match('/[^a-z0-9& ]/', $folded) === 1) {
            return null;
        }
        $tokens = [];
        foreach (explode(' ', $folded) as $word) {
            $tokens[] = in_array($word, ['&', 'und', 'and', 'u'], true) ? '&' : self::key($word);
        }
        return $tokens;
    }

    /** Spelling key of one ASCII word, so common variants (Meyer/Meier, Stephan/Stefan) coincide. */
    public static function key(string $word): string
    {
        // Umlauts typed as ae/oe/ue are the same letter as ä/ö/ü folded to a/o/u.
        $word = str_replace(['ae', 'oe', 'ue'], ['a', 'o', 'u'], $word);
        $word = str_replace(['ph', 'th', 'y'], ['f', 't', 'i'], $word);
        $word = str_replace(['ai', 'ie'], ['ei', 'i'], $word);
        $word = str_replace('cz', 'z', $word);
        $word = preg_replace('/c(?=[ei])/', 'z', $word) ?? $word;
        $word = str_replace(['c', 'tz'], ['k', 'z'], $word);
        // A j inside a word is usually an i sound (Katja/Katia); a leading j stays.
        $word = $word === '' ? $word : $word[0] . str_replace('j', 'i', substr($word, 1));
        return preg_replace('/(.)\1+/', '$1', $word) ?? $word;
    }

    /** Allowed edit distance for a token pair, based on the shorter key. */
    private static function tokenAllowance(string $a, string $b): int
    {
        $length = min(strlen($a), strlen($b));
        if ($length <= 3) {
            return 0;
        }
        return $length <= 8 ? 1 : 2;
    }

    /**
     * Whether two names are close enough to count as the same household (same token count and
     * order, per-token limit, a total limit of two edits, and a changed token must keep its first letter).
     */
    public static function isClose(string $input, string $candidate): bool
    {
        $a = self::tokens($input);
        $b = self::tokens($candidate);
        if ($a === null || $b === null || count($a) !== count($b)) {
            return false;
        }

        $total = 0;
        foreach ($a as $index => $token) {
            $other = $b[$index];
            if ($token === $other) {
                continue;
            }
            if ($token === '&' || $other === '&' || $token === '' || $other === '' || $token[0] !== $other[0]) {
                return false;
            }
            $distance = self::distance($token, $other);
            if ($distance > self::tokenAllowance($token, $other)) {
                return false;
            }
            $total += $distance;
            if ($total > self::MAX_TOTAL_DISTANCE) {
                return false;
            }
        }
        return true;
    }

    /**
     * Returns the id of the single household that is close to the input, or null when none or
     * several are close. Inactive households count for the ambiguity check but are never returned.
     *
     * @param iterable<array{id:int|string, normalized_login:string, active?:int|string|bool}> $households
     */
    public static function uniqueMatch(string $input, iterable $households): ?int
    {
        $match = null;
        $count = 0;
        foreach ($households as $household) {
            if (!self::isClose($input, (string) $household['normalized_login'])) {
                continue;
            }
            $count++;
            if ((int) ($household['active'] ?? 1) === 1) {
                $match = (int) $household['id'];
            }
        }
        return $count === 1 ? $match : null;
    }

    /**
     * Other households that a guest could no longer reach with a typo because the names are too similar.
     *
     * @param iterable<array{id:int|string, display_name:string, normalized_login:string}> $households
     * @return list<string> display names
     */
    public static function similarNames(string $name, iterable $households, ?int $exceptId = null): array
    {
        $similar = [];
        foreach ($households as $household) {
            if ((int) $household['id'] !== $exceptId && self::isClose($name, (string) $household['normalized_login'])) {
                $similar[] = (string) $household['display_name'];
            }
        }
        return $similar;
    }

    /** Optimal string alignment distance (Damerau-Levenshtein with adjacent transpositions) on ASCII. */
    public static function distance(string $a, string $b): int
    {
        $lengthA = strlen($a);
        $lengthB = strlen($b);
        if ($lengthA === 0 || $lengthB === 0) {
            return max($lengthA, $lengthB);
        }

        $previousPrevious = [];
        $previous = range(0, $lengthB);
        for ($i = 1; $i <= $lengthA; $i++) {
            $current = [$i];
            for ($j = 1; $j <= $lengthB; $j++) {
                $cost = $a[$i - 1] === $b[$j - 1] ? 0 : 1;
                $value = min($previous[$j] + 1, $current[$j - 1] + 1, $previous[$j - 1] + $cost);
                if ($i > 1 && $j > 1 && $a[$i - 1] === $b[$j - 2] && $a[$i - 2] === $b[$j - 1]) {
                    $value = min($value, $previousPrevious[$j - 2] + 1);
                }
                $current[$j] = $value;
            }
            $previousPrevious = $previous;
            $previous = $current;
        }
        return $previous[$lengthB];
    }
}
