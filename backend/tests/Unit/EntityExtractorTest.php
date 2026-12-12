<?php

namespace Tests\Unit;

use App\Services\EntityExtractor;
use App\Services\EntityNormalizer;
use App\Services\ExtractedEntity;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EntityExtractorTest extends TestCase
{
    private EntityExtractor $extractor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->extractor = new EntityExtractor(new EntityNormalizer);
    }

    /** @return list<string> e.g. ["phone:628123456789", "account:12345678"] */
    private function extract(string $text): array
    {
        return array_map(
            fn (ExtractedEntity $e) => $e->type->value.':'.$e->value,
            $this->extractor->extract($text),
        );
    }

    /**
     * Realistic WhatsApp-style messages and the entities expected in them.
     */
    public static function messageProvider(): array
    {
        return [
            'hadiah + rekening (seed example)' => [
                "Selamat!! Anda pemenang undian BRI senilai Rp10.000.000 🎉\n"
                ."Untuk pencairan, transfer biaya admin Rp250.000 ke rek BRI 12345678 a/n Hadiah Resmi.",
                ['account:12345678'],
            ],
            'kurir palsu + link apk' => [
                'Halo kak, paket anda tertahan. Cek resi di https://jnt-cek-paket.xyz/lacak.apk ya kak 🙏',
                ['link:jnt-cek-paket.xyz/lacak.apk'],
            ],
            'investasi + WA number' => [
                "INVESTASI AMAN 100%!!! Modal 500rb jadi 5jt dalam 1 minggu.\n"
                .'Minat? Chat admin WA 0812-3456-7890 sekarang, kuota terbatas!',
                ['phone:6281234567890'],
            ],
            'phone with +62 and spaces' => [
                'Mama ini aku, hp ku rusak. Pakai nomor baru ini ya +62 857 1234 5678',
                ['phone:6285712345678'],
            ],
            'account and phone in one message' => [
                'Transfer ke BCA 1234567890 a/n Budi, lalu konfirmasi ke WA 08123456789.',
                ['account:1234567890', 'phone:628123456789'],
            ],
            'shortlink without scheme' => [
                'Klaim saldo DANA kaget kamu di bit.ly/DanaKaget2026 sebelum hangus!',
                ['link:bit.ly/DanaKaget2026'],
            ],
            'www link' => [
                'Login ulang akun anda di www.bca-verifikasi.com agar tidak diblokir.',
                ['link:bca-verifikasi.com'],
            ],
            'OTP code is ignored' => [
                'JANGAN BERIKAN kode ini kepada siapapun. Kode OTP: 482913',
                [],
            ],
            'kode OTP sent to a phone' => [
                'Tolong kirim kode OTP yang masuk ke 081298765432 ya, salah kirim tadi',
                ['phone:6281298765432'],
            ],
            'money amounts are ignored' => [
                'Biaya pengiriman Rp 15000000 dan pajak IDR 2500000, total Rp10.000.000',
                [],
            ],
            'money with "Rp." and spaces is ignored' => [
                'Bayar Rp. 10 000 000 sekarang juga',
                [],
            ],
            'bank cue on previous line does not apply' => [
                "rek BRI\n08123456789",
                ['phone:628123456789'],
            ],
            'date and time are ignored' => [
                'Promo berlaku sampai 31-12-2026 pukul 23:59, pengundian 2026-12-31.',
                [],
            ],
            'NIK is ignored' => [
                'Data pemenang: NIK 3201234567890001, silakan konfirmasi.',
                [],
            ],
            'e-mail is not a link' => [
                'Kirim bukti ke cs.hadiah2026@gmail.com sekarang',
                [],
            ],
            'duplicates are merged' => [
                "Hubungi 0812-3456-789 atau +62 812 3456 789\nWA: 628123456789",
                ['phone:628123456789'],
            ],
            'phone after bank word is an account' => [
                'Silakan transfer ke rekening Mandiri 0812345678901 a/n PT Hadiah',
                ['account:0812345678901'],
            ],
            'phone cue after bank cue stays phone' => [
                'Hadiah dari BRI, hubungi 081234567890',
                ['phone:6281234567890'],
            ],
            'space separated numbers are split' => [
                'Nomor 08123456789 12345678901',
                ['phone:628123456789', 'account:12345678901'],
            ],
            'account with spaces kept together' => [
                'No rek BNI: 1234 5678 9012',
                ['account:123456789012'],
            ],
            'digits inside link are not numbers' => [
                'Cek https://promo-123456789.site/klaim?id=081234567890 sekarang',
                ['link:promo-123456789.site/klaim?id=081234567890'],
            ],
            'link with trailing punctuation' => [
                'Daftar di (https://lowongan-kerja.online/daftar).',
                ['link:lowongan-kerja.online/daftar'],
            ],
            'just a pasted number' => ['0812-3456-789', ['phone:628123456789']],
            'just a pasted account' => ['12345678', ['account:12345678']],
            'just a pasted link' => ['https://BRI-hadiah.xyz/', ['link:bri-hadiah.xyz']],
            'normal message has nothing' => [
                'Assalamualaikum bu, besok arisan jam 10 di rumah Bu RT ya. Bawa kue 2 kotak 😊',
                [],
            ],
            'multiple links and phone' => [
                "Belanja murah meriah!\nKatalog: tokobaju-murah.shop\nPesan: https://wa.me/6281234567890\nAdmin: 0857-1111-2222",
                ['link:tokobaju-murah.shop', 'link:wa.me/6281234567890', 'phone:6285711112222'],
            ],
        ];
    }

    #[DataProvider('messageProvider')]
    public function test_extracts_expected_entities(string $message, array $expected): void
    {
        $this->assertSame($expected, $this->extract($message));
    }

    public function test_bank_name_is_detected_for_accounts(): void
    {
        $entities = $this->extractor->extract('Transfer biaya admin ke rek BRI 12345678 a/n Hadiah');

        $this->assertCount(1, $entities);
        $this->assertSame('BRI', $entities[0]->bankName);
        $this->assertSame('12345678', $entities[0]->raw);
    }

    public function test_bank_name_belongs_to_its_own_number(): void
    {
        $entities = $this->extractor->extract('BCA 1234567890 atau Mandiri 0987654321');

        $this->assertSame(['BCA', 'Mandiri'], array_map(fn ($e) => $e->bankName, $entities));
    }

    public function test_link_keeps_domain(): void
    {
        $entities = $this->extractor->extract('Klik https://www.Shopee-Hadiah.com/klaim/ sekarang');

        $this->assertSame('shopee-hadiah.com', $entities[0]->domain);
        $this->assertSame('shopee-hadiah.com/klaim', $entities[0]->value);
    }

    public function test_to_array_shape(): void
    {
        $entity = $this->extractor->extract('rek BCA 1234567890')[0];

        $this->assertSame([
            'type' => 'account',
            'value' => '1234567890',
            'raw' => '1234567890',
            'domain' => null,
            'bank_name' => 'BCA',
        ], $entity->toArray());
    }

    public function test_empty_text_returns_nothing(): void
    {
        $this->assertSame([], $this->extractor->extract(''));
        $this->assertSame([], $this->extractor->extract("   \n  "));
    }
}
