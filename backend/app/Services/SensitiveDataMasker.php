<?php

namespace App\Services;

/**
 * Hides OTP codes, PINs, and passwords that people often paste along with a
 * scam message. Applied BEFORE the message is stored or sent to the AI.
 *
 * Only short codes (4–8 digits) right after a code word are masked, so phone
 * numbers and bank accounts (8+ digits, usually longer) stay intact:
 *   "Kode OTP Anda adalah 482913"        → "Kode OTP Anda adalah [kode disamarkan]"
 *   "kirim kode OTP ke 081298765432"     → unchanged (12 digits = phone number)
 */
class SensitiveDataMasker
{
    public const MASK = '[kode disamarkan]';

    /** Code word, then at most 3 short words, then the code itself. */
    private const CODE_PATTERN = '/\b(otp|pin|kode(?:\s+(?:verifikasi|rahasia|keamanan|aktivasi))?|token|one[\s-]time\s+password)'
        .'((?:\s*[:=\-]?\s*(?:[\p{L}]{1,12}\s+){0,3})?\s*[:=\-]?\s*)'
        .'(\d{4,8})(?!\d)/iu';

    /** "password: hunter2", "sandi: abc123" — mask the next token whatever it is. */
    private const PASSWORD_PATTERN = '/\b(password|kata\s+sandi|sandi|pwd)(\s*[:=]\s*)(\S+)/iu';

    public function mask(string $text): string
    {
        $text = preg_replace(self::CODE_PATTERN, '$1$2'.self::MASK, $text) ?? $text;

        return preg_replace(self::PASSWORD_PATTERN, '$1$2'.self::MASK, $text) ?? $text;
    }
}
