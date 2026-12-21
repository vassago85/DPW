<?php

namespace App\Domain\History;

/**
 * Deterministic JSON encoding for chain-hashed events (DOMAIN §3.5).
 *
 * Object keys are sorted recursively, slashes and unicode are left as
 * literal characters, and floats use the stringified bit-exact form so
 * the hash we compute on the server is the same hash a verifier (or a
 * Kotlin port) can recompute from the stored row.
 */
final class CanonicalJson
{
    public static function encode(mixed $value): string
    {
        $prepared = self::prepare($value);
        $encoded = json_encode(
            $prepared,
            JSON_UNESCAPED_SLASHES
                | JSON_UNESCAPED_UNICODE
                | JSON_PRESERVE_ZERO_FRACTION
                | JSON_THROW_ON_ERROR
        );

        return $encoded;
    }

    private static function prepare(mixed $value): mixed
    {
        if (is_array($value)) {
            if (self::isList($value)) {
                return array_map(fn ($v) => self::prepare($v), $value);
            }

            ksort($value, SORT_STRING);
            $out = [];
            foreach ($value as $k => $v) {
                $out[(string) $k] = self::prepare($v);
            }

            return (object) $out;
        }

        return $value;
    }

    /**
     * array_is_list without PHP 8.1's quirks on integer-like keys.
     *
     * @param  array<mixed>  $arr
     */
    private static function isList(array $arr): bool
    {
        if ($arr === []) {
            return true;
        }

        $i = 0;
        foreach ($arr as $k => $_) {
            if ($k !== $i) {
                return false;
            }
            $i++;
        }

        return true;
    }
}
