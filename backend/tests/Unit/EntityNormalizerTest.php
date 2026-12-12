<?php

namespace Tests\Unit;

use App\Enums\EntityType;
use App\Services\EntityNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EntityNormalizerTest extends TestCase
{
    private EntityNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->normalizer = new EntityNormalizer;
    }

    public static function phoneProvider(): array
    {
        return [
            '08 plain' => ['081234567890', '6281234567890'],
            '08 with dashes' => ['0812-3456-789', '628123456789'],
            '08 with spaces' => ['0812 3456 789', '628123456789'],
            '+62 with spaces' => ['+62 812 3456 789', '628123456789'],
            '+62 with dashes' => ['+62-812-3456-789', '628123456789'],
            '62 without plus' => ['628123456789', '628123456789'],
            '+62 0 typo' => ['+62 0812 3456 789', '628123456789'],
            'shortest (10 digits)' => ['0812345678', '62812345678'],
            'longest (13 digits)' => ['0812345678901', '62812345678901'],
            'with dots' => ['0812.3456.789', '628123456789'],
        ];
    }

    #[DataProvider('phoneProvider')]
    public function test_phone_is_normalized_to_62(string $raw, string $expected): void
    {
        $this->assertSame($expected, $this->normalizer->phone($raw));
    }

    public function test_all_phone_formats_become_the_same_value(): void
    {
        $values = array_map(
            fn ($raw) => $this->normalizer->phone($raw),
            ['0812-3456-789', '+62 812 3456 789', '628123456789', '08123456789'],
        );

        $this->assertCount(1, array_unique($values));
    }

    public static function invalidPhoneProvider(): array
    {
        return [
            'landline jakarta' => ['021-5551234'],
            '+62 landline' => ['+62 21 5551234'],
            'too short' => ['08123456'],
            'too long' => ['08123456789012'],
            'not starting with 0 or 62' => ['8123456789'],
            'bank account' => ['1234567890'],
            'empty' => [''],
        ];
    }

    #[DataProvider('invalidPhoneProvider')]
    public function test_invalid_phone_returns_null(string $raw): void
    {
        $this->assertNull($this->normalizer->phone($raw));
    }

    public static function accountProvider(): array
    {
        return [
            'plain 8 digits' => ['12345678', '12345678'],
            'dashes' => ['123-456-7890', '1234567890'],
            'spaces' => ['1234 5678 9012', '123456789012'],
            'BRI 15 digits' => ['0123-01-012345-50-1', '012301012345501'],
            'leading zero kept' => ['0123456789', '0123456789'],
        ];
    }

    #[DataProvider('accountProvider')]
    public function test_account_keeps_only_digits(string $raw, string $expected): void
    {
        $this->assertSame($expected, $this->normalizer->account($raw));
    }

    public function test_account_rejects_implausible_lengths(): void
    {
        $this->assertNull($this->normalizer->account('1234567'));
        $this->assertNull($this->normalizer->account(str_repeat('1', 21)));
    }

    public static function linkProvider(): array
    {
        return [
            'lowercase host, drop scheme' => ['https://BRI-Hadiah.XYZ', 'bri-hadiah.xyz', 'bri-hadiah.xyz'],
            'trailing slash removed' => ['http://bri-hadiah.xyz/', 'bri-hadiah.xyz', 'bri-hadiah.xyz'],
            'path trailing slash removed' => ['https://bri-hadiah.xyz/klaim/', 'bri-hadiah.xyz/klaim', 'bri-hadiah.xyz'],
            'www removed' => ['www.Shopee-Promo.com/login', 'shopee-promo.com/login', 'shopee-promo.com'],
            'no scheme' => ['bit.ly/HadiahBRI', 'bit.ly/HadiahBRI', 'bit.ly'],
            'path case kept' => ['https://bit.ly/AbC123', 'bit.ly/AbC123', 'bit.ly'],
            'query kept, fragment dropped' => ['https://x-promo.site/a?id=5#top', 'x-promo.site/a?id=5', 'x-promo.site'],
            'default port dropped' => ['https://x-promo.site:443/a', 'x-promo.site/a', 'x-promo.site'],
            'custom port kept' => ['http://x-promo.site:8080/a', 'x-promo.site:8080/a', 'x-promo.site'],
            'trailing punctuation' => ['https://bri-hadiah.xyz/klaim).', 'bri-hadiah.xyz/klaim', 'bri-hadiah.xyz'],
            'co.id domain' => ['https://www.bri.co.id/', 'bri.co.id', 'bri.co.id'],
        ];
    }

    #[DataProvider('linkProvider')]
    public function test_link_is_normalized(string $raw, string $expectedValue, string $expectedDomain): void
    {
        $this->assertSame($expectedValue, $this->normalizer->link($raw));
        $this->assertSame($expectedDomain, $this->normalizer->domain($raw));
    }

    public function test_link_variants_become_the_same_value(): void
    {
        $values = array_map(
            fn ($raw) => $this->normalizer->link($raw),
            ['https://bri-hadiah.xyz/klaim', 'http://BRI-HADIAH.xyz/klaim/', 'www.bri-hadiah.xyz/klaim', 'bri-hadiah.xyz/klaim'],
        );

        $this->assertCount(1, array_unique($values));
    }

    public function test_invalid_link_returns_null(): void
    {
        $this->assertNull($this->normalizer->link(''));
        $this->assertNull($this->normalizer->link('localhost'));
        $this->assertNull($this->normalizer->link('http://'));
    }

    public function test_normalize_dispatches_by_type(): void
    {
        $this->assertSame('628123456789', $this->normalizer->normalize(EntityType::Phone, '0812-3456-789'));
        $this->assertSame('12345678', $this->normalizer->normalize(EntityType::Account, '1234-5678'));
        $this->assertSame('bit.ly/x', $this->normalizer->normalize(EntityType::Link, 'https://bit.ly/x/'));
    }
}
