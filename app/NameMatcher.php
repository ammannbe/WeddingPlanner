<?php

declare(strict_types=1);

/**
 * Tolerant comparison of household names for the guest login.
 *
 * The household name is the only guest credential, so the tolerance is deliberately small:
 * - Case, spaces, accents and ligatures are ignored (é = e, ß = ss, æ = ae), also decomposed
 *   accents and invisible characters from copy and paste (zero-width space, soft hyphen, NBSP).
 * - "und", "and", "&" and "+" are the same connector; a lone "u" is not (usually an initial).
 * - Spelling keys fold common variants to the same word: ä/ae/a, ö/oe/o, ü/ue/u (repeated until
 *   stable), ph/f, th/t, y/i, x/ks, ai/ei, ie/i, c/k/z, tz/z, an inner j/i and double letters.
 *   These variants (Meier/Meyer/Maier, Stefan/Stephan, Katja/Katia) need no edit at all.
 * - On top of that, at most one edit (insert, delete, substitute or swap of neighbours) over the
 *   whole name, only in a word whose key has at least six letters, never on the first letter and
 *   never on the last letter, except swapping the last two letters.
 * - Token count and order must match, and the result must point to exactly one household.
 * Pure PHP (no ext-intl), so the behaviour is the same on every host.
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

    /** Maximum number of edits over the whole name (all words together). */
    private const MAX_TOTAL_EDITS = 1;

    /** Words with a shorter spelling key must match exactly; longer ones may contain one edit. */
    private const MIN_EDIT_LENGTH = 6;

    /** Longer inputs are never compared tolerantly (the login form allows 190 characters). */
    private const MAX_INPUT_LENGTH = 200;

    /** Words that join two names; "u" is deliberately missing, it is usually an initial ("Hans U."). */
    private const CONJUNCTIONS = ['&', 'und', 'and'];

    /**
     * Case-, whitespace- and accent-insensitive ASCII form ("Irène  Müller" -> "irene muller").
     * Combining marks (decomposed accents) and invisible format characters (zero-width space,
     * soft hyphen, BOM, ...) are dropped and every Unicode space counts as a normal space.
     * Characters outside the transliteration table (other scripts) are kept as they are.
     */
    public static function fold(string $value): string
    {
        $value = Security::normalizeLogin($value);
        $value = preg_replace('/[\p{Mn}\p{Cf}]+/u', '', $value) ?? $value;
        $value = preg_replace('/[\s\p{Z}]+/u', ' ', $value) ?? $value;
        $value = strtr($value, self::ASCII_MAP);
        $value = str_replace('&', ' & ', $value);
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;
        return trim($value);
    }

    /**
     * Comparison tokens: folded words with "und"/"and" unified to "&" and each word reduced to a
     * spelling key. Returns null when the name is too long or contains characters this matcher
     * cannot fold (then only the exact login applies).
     *
     * @return list<string>|null
     */
    public static function tokens(string $value): ?array
    {
        if (preg_match('//u', $value) !== 1 || mb_strlen($value, 'UTF-8') > self::MAX_INPUT_LENGTH) {
            return null;
        }
        $folded = self::fold($value);
        if ($folded === '' || preg_match('/[^a-z0-9& ]/', $folded) === 1) {
            return null;
        }
        $tokens = [];
        foreach (explode(' ', $folded) as $word) {
            $tokens[] = in_array($word, self::CONJUNCTIONS, true) ? '&' : self::key($word);
        }
        return $tokens;
    }

    /**
     * Spelling key of one ASCII word, so common variants (Meyer/Meier, Stephan/Stefan, Müller/Mueller)
     * coincide. The reductions are repeated until nothing changes, so the key is idempotent
     * (key(key(x)) === key(x)) and "Mueeller" ends up like "Mueller" and "Müller".
     */
    public static function key(string $word): string
    {
        // Every pass shortens the word or replaces y, x, c, j or "ai" for good, so this ends quickly.
        for ($pass = 0; $pass < 64; $pass++) {
            $next = self::keyPass($word);
            if ($next === $word) {
                break;
            }
            $word = $next;
        }
        return $word;
    }

    private static function keyPass(string $word): string
    {
        // Umlauts typed as ae/oe/ue are the same letter as ä/ö/ü folded to a/o/u.
        $word = str_replace(['ae', 'oe', 'ue'], ['a', 'o', 'u'], $word);
        $word = str_replace(['ph', 'th', 'y', 'x'], ['f', 't', 'i', 'ks'], $word);
        $word = str_replace(['ai', 'ie'], ['ei', 'i'], $word);
        $word = str_replace('cz', 'z', $word);
        $word = preg_replace('/c(?=[ei])/', 'z', $word) ?? $word;
        $word = str_replace(['c', 'tz'], ['k', 'z'], $word);
        // A j inside a word is usually an i sound (Katja/Katia); a leading j stays.
        $word = $word === '' ? $word : $word[0] . str_replace('j', 'i', substr($word, 1));
        return preg_replace('/(.)\1+/', '$1', $word) ?? $word;
    }

    /**
     * Whether two spelling keys differ by one allowed typo: both keys have at least
     * MIN_EDIT_LENGTH letters, the first letter is the same, and the edit does not touch the last
     * letter (Daniel/Daniela, Andrea/Andreas, Maria/Marie stay different), except that the last two
     * letters may be swapped (a typing slip like "...ei" for "...ie").
     */
    private static function oneTypoApart(string $a, string $b): bool
    {
        $lengthA = strlen($a);
        $lengthB = strlen($b);
        if ($a === '&' || $b === '&' || min($lengthA, $lengthB) < self::MIN_EDIT_LENGTH || $a[0] !== $b[0]) {
            return false;
        }
        if ($a[$lengthA - 1] !== $b[$lengthB - 1]) {
            return $lengthA === $lengthB
                && substr($a, 0, -2) === substr($b, 0, -2)
                && $a[$lengthA - 1] === $b[$lengthB - 2]
                && $a[$lengthA - 2] === $b[$lengthB - 1];
        }
        return self::distance($a, $b, 1) <= 1;
    }

    /**
     * Whether two token lists count as the same household: same token count and order, every
     * word equal after folding, except for at most one word with one allowed typo.
     *
     * @param list<string> $a
     * @param list<string> $b
     */
    private static function tokensClose(array $a, array $b): bool
    {
        if (count($a) !== count($b)) {
            return false;
        }
        $edits = 0;
        foreach ($a as $index => $token) {
            if ($token === $b[$index]) {
                continue;
            }
            if (++$edits > self::MAX_TOTAL_EDITS || !self::oneTypoApart($token, $b[$index])) {
                return false;
            }
        }
        return true;
    }

    /** Whether two names are close enough to count as the same household (see the class docblock). */
    public static function isClose(string $input, string $candidate): bool
    {
        $a = self::tokens($input);
        $b = self::tokens($candidate);
        return $a !== null && $b !== null && self::tokensClose($a, $b);
    }

    /**
     * Returns the id of the single household that is close to the input, or null when none or
     * several are close. Inactive households count for the ambiguity check but are never returned.
     *
     * @param iterable<array{id:int|string, normalized_login:string, active?:int|string|bool}> $households
     */
    public static function uniqueMatch(string $input, iterable $households): ?int
    {
        $tokens = self::tokens($input);
        if ($tokens === null) {
            return null;
        }
        $match = null;
        $count = 0;
        foreach ($households as $household) {
            $candidate = self::tokens((string) $household['normalized_login']);
            if ($candidate === null || !self::tokensClose($tokens, $candidate)) {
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
        $tokens = self::tokens($name);
        if ($tokens === null) {
            return [];
        }
        $similar = [];
        foreach ($households as $household) {
            if ((int) $household['id'] === $exceptId) {
                continue;
            }
            $candidate = self::tokens((string) $household['normalized_login']);
            if ($candidate !== null && self::tokensClose($tokens, $candidate)) {
                $similar[] = (string) $household['display_name'];
            }
        }
        return $similar;
    }

    /**
     * Optimal string alignment distance (Damerau-Levenshtein with adjacent transpositions) on ASCII.
     * With $max, any result above $max may be returned as $max + 1 (cheap early exit on length).
     */
    public static function distance(string $a, string $b, ?int $max = null): int
    {
        $lengthA = strlen($a);
        $lengthB = strlen($b);
        if ($max !== null && abs($lengthA - $lengthB) > $max) {
            return $max + 1;
        }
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
