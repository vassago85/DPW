<?php

namespace App\Domain\Audit;

/**
 * Fractional index helper for ordering areas, items, lines, marks and
 * photos (DOMAIN §3.4, B2 step 10).
 *
 * Keys are compact base-62 strings using the alphabet
 * "0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz"
 * (ASCII-ordered, so string comparison matches ordinal position
 * character by character).
 *
 * Normal form: a key never leads with '0' and never trails with '0'.
 * That keeps keys short and canonical. The alphabet's working range
 * for leading / trailing chars is therefore '1'..'z'.
 *
 * Rules:
 *   - between(null, null)   -> midpoint ("U")
 *   - between(null, b)      -> a key k with k < b
 *   - between(a, null)      -> a key k with a < k
 *   - between(a, b)         -> a key k with a < k < b
 *
 * The caller must always pass normal-form keys (or null); between()
 * also returns normal form.
 */
final class FractionalIndex
{
    public const ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';

    private const BASE = 62;

    private const FIRST = 1;   // index of '1'

    private const LAST = 61;   // index of 'z'

    private const MID = 30;    // index of 'U'

    public static function between(?string $a, ?string $b): string
    {
        if ($a !== null && ! self::isValid($a)) {
            throw new \InvalidArgumentException("Invalid fractional index: a=$a");
        }
        if ($b !== null && ! self::isValid($b)) {
            throw new \InvalidArgumentException("Invalid fractional index: b=$b");
        }
        if ($a !== null && $b !== null && strcmp($a, $b) >= 0) {
            throw new \InvalidArgumentException("Fractional index out of order: a=$a, b=$b");
        }

        if ($a === null && $b === null) {
            return self::ALPHABET[self::MID];
        }

        if ($a === null) {
            return self::leftOf($b);
        }

        if ($b === null) {
            return self::rightOf($a);
        }

        return self::midpoint($a, $b);
    }

    /**
     * Highest key in ASCII order. Postgres ORDER BY uses the database
     * collation, which is not always byte order, so callers that need
     * the last sibling should pick the max in PHP.
     *
     * @param  iterable<int, string|null>  $keys
     */
    public static function max(iterable $keys): ?string
    {
        $max = null;
        foreach ($keys as $key) {
            if (! is_string($key) || $key === '') {
                continue;
            }
            if ($max === null || strcmp($key, $max) > 0) {
                $max = $key;
            }
        }

        return $max;
    }

    public static function isValid(string $key): bool
    {
        if ($key === '') {
            return false;
        }

        $len = strlen($key);
        if ($key[0] === '0' || $key[$len - 1] === '0') {
            return false;
        }

        return strspn($key, self::ALPHABET) === $len;
    }

    /**
     * Pick a key strictly less than b. Because leading '0' is illegal
     * we halve b's first character; if the first character is '1' we
     * emit '1' + leftOf(tail of b) recursively.
     */
    private static function leftOf(string $b): string
    {
        $firstIdx = self::indexOf($b[0]);

        if ($firstIdx > self::FIRST) {
            $newIdx = intdiv($firstIdx, 2);
            if ($newIdx >= $firstIdx) {
                $newIdx = $firstIdx - 1;
            }

            return self::ALPHABET[$newIdx];
        }

        // first char is '1': keep it and recurse on the tail
        $tail = substr($b, 1);
        if ($tail === '') {
            // b == "1": pick "1" + midpoint and declare the result <b
            // not possible with the normal-form rule. Fall back to
            // "1" + leftOf of an implicit midpoint ('U').
            return '1'.self::ALPHABET[intdiv(self::MID, 2)];
        }

        return '1'.self::leftOf($tail);
    }

    /**
     * Pick a key strictly greater than a.
     */
    private static function rightOf(string $a): string
    {
        $firstIdx = self::indexOf($a[0]);

        if ($firstIdx < self::LAST) {
            $newIdx = $firstIdx + intdiv(self::LAST - $firstIdx + 1, 2);
            if ($newIdx <= $firstIdx) {
                $newIdx = $firstIdx + 1;
            }

            return self::ALPHABET[$newIdx];
        }

        // first char is 'z': keep it and recurse on the tail
        $tail = substr($a, 1);
        if ($tail === '') {
            return 'z'.self::ALPHABET[self::MID];
        }

        return 'z'.self::rightOf($tail);
    }

    /**
     * Pick a key strictly between a and b where a < b.
     */
    private static function midpoint(string $a, string $b): string
    {
        $maxLen = max(strlen($a), strlen($b));
        $prefix = '';

        for ($i = 0; $i < $maxLen; $i++) {
            $aIdx = $i < strlen($a) ? self::indexOf($a[$i]) : 0;
            $bIdx = $i < strlen($b) ? self::indexOf($b[$i]) : self::BASE;

            if ($bIdx - $aIdx > 1) {
                $mid = intdiv($aIdx + $bIdx, 2);

                return $prefix.self::ALPHABET[$mid];
            }

            if ($aIdx === $bIdx) {
                $prefix .= self::ALPHABET[$aIdx];

                continue;
            }

            // aIdx + 1 == bIdx: keep aChar and walk out past a
            $prefix .= self::ALPHABET[$aIdx];
            $aTail = substr($a, $i + 1);

            return $prefix.self::rightOf($aTail === '' ? self::ALPHABET[0] : $aTail);
        }

        // reachable when b is a strict prefix of a's padded tail; same remedy
        return $prefix.self::rightOf(self::ALPHABET[0]);
    }

    private static function indexOf(string $ch): int
    {
        $idx = strpos(self::ALPHABET, $ch);
        if ($idx === false) {
            throw new \InvalidArgumentException("Character outside alphabet: $ch");
        }

        return $idx;
    }
}
