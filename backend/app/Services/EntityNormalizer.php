<?php

namespace App\Services;

use App\Enums\EntityType;

/**
 * Turns phone numbers, bank accounts, and links into one canonical form.
 *
 * The SAME normalizer must be used when storing reports and when matching
 * checks, so that "0812-3456-789" and "+62 812 3456 789" are the same entity.
 */
class EntityNormalizer
{
    /** Minimum / maximum digits accepted as a bank account number. */
    public const ACCOUNT_MIN_DIGITS = 8;

    public const ACCOUNT_MAX_DIGITS = 20;

    /**
     * Indonesian mobile number → "62xxxxxxxxxx", or null if it is not one.
     *
     * Accepted prefixes: "08…", "62 8…", "+62 8…" (and the common typo "+62 08…").
     * After the country code the number must start with 8 and have 9–12 digits
     * in total (e.g. 812-3456-78 up to 812-3456-78901). Landlines (021…) are not phones here.
     */
    public function phone(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw);

        if (str_starts_with($digits, '62')) {
            $rest = substr($digits, 2);
            if (str_starts_with($rest, '0')) {
                $rest = substr($rest, 1); // "+62 0812…" typo
            }
        } elseif (str_starts_with($digits, '0')) {
            $rest = substr($digits, 1);
        } else {
            return null;
        }

        if (! preg_match('/^8\d{8,11}$/', $rest)) {
            return null;
        }

        return '62'.$rest;
    }

    /**
     * Bank account number → digits only, or null if the length is implausible.
     * Separators such as "-" and spaces are removed.
     */
    public function account(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw);
        $length = strlen($digits);

        if ($length < self::ACCOUNT_MIN_DIGITS || $length > self::ACCOUNT_MAX_DIGITS) {
            return null;
        }

        return $digits;
    }

    /**
     * Link → "host[:port]/path?query", or null if it has no valid host.
     *
     * - host is lowercased and a leading "www." is removed;
     * - the scheme is dropped, so http:// and https:// variants of the same fake site match;
     * - the path keeps its case (short links like bit.ly/AbC are case-sensitive);
     * - trailing slashes, "#fragment", and default ports are removed.
     */
    public function link(string $raw): ?string
    {
        $parts = $this->parseLink($raw);

        if ($parts === null) {
            return null;
        }

        $value = $parts['host'];

        if (isset($parts['port']) && ! in_array($parts['port'], [80, 443], true)) {
            $value .= ':'.$parts['port'];
        }

        $value .= rtrim($parts['path'] ?? '', '/');

        if (($parts['query'] ?? '') !== '') {
            $value .= '?'.$parts['query'];
        }

        return $value;
    }

    /** The host of a link without "www.", e.g. "bri-hadiah.xyz". */
    public function domain(string $raw): ?string
    {
        return $this->parseLink($raw)['host'] ?? null;
    }

    /** Normalize a value for the given entity type (used when saving reports). */
    public function normalize(EntityType $type, string $raw): ?string
    {
        return match ($type) {
            EntityType::Phone => $this->phone($raw),
            EntityType::Account => $this->account($raw),
            EntityType::Link => $this->link($raw),
        };
    }

    /**
     * @return array{host: string, port?: int, path?: string, query?: string}|null
     */
    private function parseLink(string $raw): ?array
    {
        $raw = rtrim(trim($raw), '.,;:!?\'")]}>');

        if ($raw === '') {
            return null;
        }

        if (! preg_match('#^[a-z][a-z0-9+.\-]*://#i', $raw)) {
            $raw = 'http://'.$raw;
        }

        $parts = parse_url($raw);

        if ($parts === false || empty($parts['host'])) {
            return null;
        }

        $host = rtrim(mb_strtolower($parts['host']), '.');
        $host = preg_replace('/^www\./', '', $host);

        if (! preg_match('/^[\p{L}\p{N}](?:[\p{L}\p{N}\-]*[\p{L}\p{N}])?(?:\.[\p{L}\p{N}](?:[\p{L}\p{N}\-]*[\p{L}\p{N}])?)+$/u', $host)) {
            return null;
        }

        $parts['host'] = $host;

        return $parts;
    }
}
