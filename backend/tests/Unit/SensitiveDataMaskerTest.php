<?php

namespace Tests\Unit;

use App\Services\SensitiveDataMasker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SensitiveDataMaskerTest extends TestCase
{
    public static function maskedProvider(): array
    {
        return [
            ['Kode OTP Anda adalah 482913. JANGAN berikan', 'Kode OTP Anda adalah [kode disamarkan]. JANGAN berikan'],
            ['OTP: 1234', 'OTP: [kode disamarkan]'],
            ['PIN saya 654321 ya', 'PIN saya [kode disamarkan] ya'],
            ['Kode verifikasi: 99887766', 'Kode verifikasi: [kode disamarkan]'],
            ['token=123456', 'token=[kode disamarkan]'],
            ['password: rahasia123 jangan', 'password: [kode disamarkan] jangan'],
            ['kata sandi: Abc!2026', 'kata sandi: [kode disamarkan]'],
        ];
    }

    #[DataProvider('maskedProvider')]
    public function test_masks_codes(string $input, string $expected): void
    {
        $this->assertSame($expected, (new SensitiveDataMasker)->mask($input));
    }

    public static function untouchedProvider(): array
    {
        return [
            ['kirim kode OTP ke 081298765432'],
            ['rek BRI 12345678'],
            ['kode bank 014'],
            ['Kode 12345678901'],
            ['Besok arisan jam 10 ya'],
        ];
    }

    #[DataProvider('untouchedProvider')]
    public function test_leaves_phone_numbers_and_accounts_alone(string $input): void
    {
        $this->assertSame($input, (new SensitiveDataMasker)->mask($input));
    }
}
