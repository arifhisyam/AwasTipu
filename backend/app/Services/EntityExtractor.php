<?php

namespace App\Services;

use App\Enums\EntityType;

/**
 * Finds phone numbers, bank accounts, and links in a pasted message.
 *
 * Order of work:
 *   1. Links are extracted first, then blanked out (with e-mail addresses) so
 *      digits inside a URL are never mistaken for a phone or account number.
 *   2. Digit runs are found. Digits may be separated by single spaces or "-".
 *   3. Each run is classified with the rules below.
 *
 * PHONE vs ACCOUNT rules (in this order):
 *   a. Skip the number if it is directly preceded by "Rp"/"IDR" (money),
 *      or by "NIK", "KTP", "NPWP", "resi", "OTP", "PIN", "kode" (not an account/phone),
 *      or if it looks like a date (12-12-2026, 2026-12-12).
 *   b. If it is a valid Indonesian mobile number (08…, 62 8…, +62 8… — see
 *      EntityNormalizer::phone) → PHONE, UNLESS an account cue (bank name, "rek",
 *      "rekening", "norek", "bank", "a/n") appears just before it and after any
 *      phone cue ("WA", "HP", "telp", "hubungi", "SMS"…) — then the sender
 *      clearly calls it an account → ACCOUNT. "Just before" = same line, after
 *      the previous number or sentence end, max 40 characters.
 *   c. A number written with "+" that is not a mobile number is ignored.
 *   d. Otherwise, 8–20 digits → ACCOUNT.
 *   e. Fewer than 8 digits (OTP codes, prices, years) are ignored.
 *
 * A space-separated run is split into separate numbers when EVERY part has at
 * least 8 digits ("08123456789 1234567890" = phone + account); otherwise the
 * spaces are treated as formatting ("0812 3456 789", "1234 5678 9012").
 */
class EntityExtractor
{
    /** How many characters before a number are inspected for context words. */
    private const CONTEXT_CHARS = 40;

    /** Bank names shown to users (key = lowercase keyword). */
    private const BANKS = [
        'bri' => 'BRI',
        'bca' => 'BCA',
        'bni' => 'BNI',
        'mandiri' => 'Mandiri',
        'bsi' => 'BSI',
        'btn' => 'BTN',
        'cimb' => 'CIMB Niaga',
        'permata' => 'Permata',
        'danamon' => 'Danamon',
        'ocbc' => 'OCBC',
        'maybank' => 'Maybank',
        'panin' => 'Panin',
        'muamalat' => 'Muamalat',
        'bjb' => 'BJB',
        'mega' => 'Bank Mega',
        'jago' => 'Bank Jago',
        'seabank' => 'SeaBank',
        'jenius' => 'Jenius',
        'btpn' => 'BTPN',
    ];

    /** Words that say the next number is a phone / WhatsApp number. */
    private const PHONE_CUES = '/\b(?:wa|whatsapp|hp|telp|telepon|tlp|hubungi|sms|call|telegram|no\.?\s*hp|nomor\s+hp)\b/u';

    /** Common top-level domains used to detect links written without "http" / "www". */
    private const TLDS = 'com|net|org|info|biz|id|co|xyz|top|site|online|store|shop|club|vip|live|link|click|icu|buzz|cc|me|ly|io|app|tk|ml|ga|cf|gq|pw|ru|cn|us|website|space|fun|win|bid|loan|asia|today|cloud|digital|world|pro|tech';

    public function __construct(private readonly EntityNormalizer $normalizer) {}

    /**
     * @return list<ExtractedEntity> unique by (type, value), in order of appearance
     */
    public function extract(string $text): array
    {
        $found = [];
        $working = $text;

        foreach ($this->findLinks($text) as [$raw, $offset]) {
            $value = $this->normalizer->link($raw);
            if ($value !== null) {
                $found[] = new ExtractedEntity(EntityType::Link, $value, $raw, $this->normalizer->domain($raw));
            }
            $working = $this->blank($working, $offset, strlen($raw));
        }

        // E-mail addresses are not links and their digits are not numbers.
        if (preg_match_all('/[\w.+\-]+@[\w\-]+(?:\.[\w\-]+)+/u', $working, $emails, PREG_OFFSET_CAPTURE)) {
            foreach ($emails[0] as [$email, $offset]) {
                $working = $this->blank($working, $offset, strlen($email));
            }
        }

        preg_match_all(
            '/(?<![\p{L}\d+])(\+?\d(?:[ \x{00A0}\-]?\d)+)/u',
            $working,
            $numbers,
            PREG_OFFSET_CAPTURE,
        );

        foreach ($numbers[1] as [$raw, $offset]) {
            $window = $this->windowBefore($working, $offset);

            foreach ($this->splitRun($raw) as $part) {
                $entity = $this->classifyNumber($part, $window);
                if ($entity !== null) {
                    $found[] = $entity;
                }
            }
        }

        return $this->unique($found);
    }

    /**
     * @return list<array{0: string, 1: int}> raw link text and byte offset
     */
    private function findLinks(string $text): array
    {
        $pattern = '~
            (?:https?://|www\.)[^\s<>"\'`]+                       # with scheme or www.
          | (?<![@\w.\-])                                        # bare domain, not part of an e-mail
            (?:[a-z0-9](?:[a-z0-9\-]*[a-z0-9])?\.)+(?:'.self::TLDS.')
            (?![a-z0-9\-])(?::\d{2,5})?(?:/[^\s<>"\'`]*)?
        ~xiu';

        preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE);

        $links = [];
        foreach ($matches[0] as [$raw, $offset]) {
            $raw = rtrim($raw, '.,;:!?\'")]}>');
            if ($raw !== '') {
                $links[] = [$raw, $offset];
            }
        }

        return $links;
    }

    /** @return list<string> */
    private function splitRun(string $raw): array
    {
        $parts = preg_split('/[ \x{00A0}]+/u', $raw);

        if (count($parts) < 2) {
            return [$raw];
        }

        foreach ($parts as $part) {
            if (strlen(preg_replace('/\D+/', '', $part)) < EntityNormalizer::ACCOUNT_MIN_DIGITS) {
                return [$raw];
            }
        }

        return $parts;
    }

    private function classifyNumber(string $raw, string $window): ?ExtractedEntity
    {
        $window = mb_strtolower($window);

        if ($this->isExcludedByContext($window) || $this->looksLikeDate($raw)) {
            return null;
        }

        $context = $this->cueContext($window);

        $bankName = $this->bankNameIn($context);
        $accountContext = $this->lastMatchPosition($this->accountCuePattern(), $context)
            > $this->lastMatchPosition(self::PHONE_CUES, $context);

        $phone = $this->normalizer->phone($raw);
        if ($phone !== null && ! $accountContext) {
            return new ExtractedEntity(EntityType::Phone, $phone, $raw);
        }

        if (str_starts_with($raw, '+')) {
            return null;
        }

        $account = $this->normalizer->account($raw);
        if ($account !== null) {
            return new ExtractedEntity(EntityType::Account, $account, $raw, bankName: $bankName);
        }

        return null;
    }

    /** True when the number is directly preceded by a money / ID / code word. */
    private function isExcludedByContext(string $context): bool
    {
        return (bool) preg_match('/(?:\brp|\bidr|\bnik|\bktp|\bnpwp|\bresi|\botp|\bpin|\bkode)\s*[.:\-]?\s*$/u', $context);
    }

    private function looksLikeDate(string $raw): bool
    {
        return (bool) preg_match('/^(?:\d{1,2}-\d{1,2}-\d{2,4}|\d{4}-\d{1,2}-\d{1,2})$/', $raw);
    }

    /** Words that say the next number is a bank account (bank names are added at runtime). */
    private function accountCuePattern(): string
    {
        return '/\b(?:no\.?\s*rek|norek|rek(?:ening)?|bank|a\/n|'.implode('|', array_keys(self::BANKS)).')\b/u';
    }

    /** Byte position of the last match of $pattern in $context, or -1 when absent. */
    private function lastMatchPosition(string $pattern, string $context): int
    {
        if (! preg_match_all($pattern, $context, $matches, PREG_OFFSET_CAPTURE)) {
            return -1;
        }

        return end($matches[0])[1];
    }

    /** The last bank name mentioned in the context, if any. */
    private function bankNameIn(string $context): ?string
    {
        $pattern = '/\b(?:bank\s+)?('.implode('|', array_keys(self::BANKS)).')\b/u';

        if (! preg_match_all($pattern, $context, $matches)) {
            return null;
        }

        return self::BANKS[end($matches[1])];
    }

    /** Up to CONTEXT_CHARS characters before the offset, on the same line only. */
    private function windowBefore(string $text, int $offset): string
    {
        $before = mb_substr(substr($text, 0, $offset), -self::CONTEXT_CHARS);
        $lineStart = strrpos($before, "\n");

        return $lineStart === false ? $before : substr($before, $lineStart + 1);
    }

    /**
     * The part of the window after the previous number or sentence end, so a bank
     * name that belongs to an earlier number does not affect this one.
     */
    private function cueContext(string $window): string
    {
        return preg_match('/[\d.!?;]([^\d.!?;]*)$/u', $window, $match) ? $match[1] : $window;
    }

    /** Replace a byte range with spaces, keeping all other offsets intact. */
    private function blank(string $text, int $offset, int $length): string
    {
        return substr_replace($text, str_repeat(' ', $length), $offset, $length);
    }

    /**
     * @param  list<ExtractedEntity>  $entities
     * @return list<ExtractedEntity>
     */
    private function unique(array $entities): array
    {
        $unique = [];
        foreach ($entities as $entity) {
            $unique[$entity->type->value.'|'.$entity->value] ??= $entity;
        }

        return array_values($unique);
    }
}
