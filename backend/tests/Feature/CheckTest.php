<?php

namespace Tests\Feature;

use App\Enums\CheckSource;
use App\Enums\EntityType;
use App\Enums\RiskLevel;
use App\Models\Check;
use App\Models\Report;
use App\Models\ReportedEntity;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckTest extends TestCase
{
    use RefreshDatabase;

    private function entity(EntityType $type, string $value, array $extra = []): ReportedEntity
    {
        return ReportedEntity::factory()->create(['type' => $type, 'value_normalized' => $value, 'bank_name' => null, ...$extra]);
    }

    public function test_seeded_account_12345678_gives_high_risk_with_reason(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->postJson('/api/checks', [
            'text' => 'Selamat! Anda menang hadiah Rp10 juta. Transfer biaya admin ke rek BRI 12345678 ya.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.risk_level', 'high')
            ->assertJsonPath('data.risk_label', 'Risiko Tinggi')
            ->assertJsonPath('data.source', 'database')
            ->assertJsonPath('data.reasons.0', 'Nomor rekening 12345678 (BRI) sudah dilaporkan 1 orang dan diverifikasi admin.')
            ->assertJsonPath('data.entities.0.verified', true)
            ->assertJsonPath('data.entities.0.verified_report_count', 1)
            ->assertJsonPath('data.advice.0', 'Jangan transfer uang ke nomor atau rekening ini.');
    }

    public function test_pending_report_does_not_affect_result(): void
    {
        $entity = $this->entity(EntityType::Account, '1234567890');
        Report::factory()->create(['entity_id' => $entity->id]); // pending

        $this->postJson('/api/checks', ['text' => 'Transfer ke 1234567890'])
            ->assertCreated()
            ->assertJsonPath('data.risk_level', 'low')
            ->assertJsonPath('data.entities.0.verified', false);

        $this->assertSame(0, Check::first()->entities()->count());
    }

    public function test_rejected_report_does_not_affect_result(): void
    {
        $entity = $this->entity(EntityType::Phone, '628123456789');
        Report::factory()->rejected()->create(['entity_id' => $entity->id]);

        $this->postJson('/api/checks', ['text' => 'WA 0812-3456-789'])
            ->assertJsonPath('data.risk_level', 'low');
    }

    public function test_counter_alone_without_approved_report_does_not_match(): void
    {
        // verified_report_count is informational; approved reports are the source of truth.
        $entity = $this->entity(EntityType::Account, '1234567890', ['verified_report_count' => 5]);
        Report::factory()->create(['entity_id' => $entity->id]); // pending

        $this->postJson('/api/checks', ['text' => '1234567890'])
            ->assertJsonPath('data.risk_level', 'low');
    }

    public function test_any_phone_format_matches_verified_report(): void
    {
        $entity = $this->entity(EntityType::Phone, '628123456789');
        Report::factory()->approved()->count(3)->create(['entity_id' => $entity->id]);

        foreach (['0812-3456-789', '+62 812 3456 789', '628123456789'] as $format) {
            $this->postJson('/api/checks', ['text' => "Hubungi saya di $format"])
                ->assertJsonPath('data.risk_level', 'high')
                ->assertJsonPath('data.reasons.0', 'Nomor HP 0812-3456-789 sudah dilaporkan 3 orang dan diverifikasi admin.');
        }
    }

    public function test_whole_domain_report_matches_any_path(): void
    {
        $entity = $this->entity(EntityType::Link, 'bri-hadiah.xyz', ['domain' => 'bri-hadiah.xyz']);
        Report::factory()->approved()->create(['entity_id' => $entity->id]);

        $this->postJson('/api/checks', ['text' => 'Klaim di https://www.BRI-hadiah.xyz/klaim/123'])
            ->assertJsonPath('data.risk_level', 'high')
            ->assertJsonPath('data.entities.0.verified', true);
    }

    public function test_specific_link_report_does_not_flag_other_links_on_same_domain(): void
    {
        $entity = $this->entity(EntityType::Link, 'bit.ly/PenipuanX', ['domain' => 'bit.ly']);
        Report::factory()->approved()->create(['entity_id' => $entity->id]);

        $this->postJson('/api/checks', ['text' => 'Materi rapat: bit.ly/MateriRapat'])
            ->assertJsonPath('data.risk_level', 'low');

        $this->postJson('/api/checks', ['text' => 'Klaim: https://bit.ly/PenipuanX/'])
            ->assertJsonPath('data.risk_level', 'high');
    }

    public function test_unreported_message_is_low_with_warning(): void
    {
        $this->postJson('/api/checks', ['text' => 'Halo, besok arisan jam 10 ya bu'])
            ->assertCreated()
            ->assertJsonPath('data.risk_level', 'low')
            ->assertJsonPath('data.source', 'database')
            ->assertJsonPath('data.reasons.0', 'Kami tidak menemukan nomor HP, nomor rekening, atau link di pesan ini.')
            ->assertJsonPath('data.entities', []);
    }

    public function test_check_is_saved_with_source_database_and_pivot(): void
    {
        $matched = $this->entity(EntityType::Account, '12345678');
        Report::factory()->approved()->create(['entity_id' => $matched->id]);

        $response = $this->postJson('/api/checks', ['text' => 'rek 12345678 atau WA 081299998888']);

        $check = Check::firstOrFail();
        $this->assertSame(RiskLevel::High, $check->risk_level);
        $this->assertSame(CheckSource::Database, $check->source);
        $this->assertNull($check->user_id);
        $this->assertSame([$matched->id], $check->entities->modelKeys());
        // The unreported phone is shown in the result but not stored as a reported entity.
        $response->assertJsonCount(2, 'data.entities');
        $this->assertSame(1, ReportedEntity::count());
    }

    public function test_logged_in_user_is_attached_to_check(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/checks', ['text' => 'cek nomor 081234567890'])->assertCreated();

        $this->assertTrue(Check::first()->user->is($user));
    }

    public function test_show_returns_saved_result_by_public_id(): void
    {
        $id = $this->postJson('/api/checks', ['text' => 'cek 081234567890'])->json('data.id');

        $this->assertMatchesRegularExpression('/^[0-9a-z]{26}$/i', $id);
        $this->getJson("/api/checks/$id")
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.risk_level', 'low')
            ->assertJsonPath('data.entities.0.display', '0812-3456-7890');
    }

    public function test_show_cannot_be_opened_by_numeric_id(): void
    {
        $this->postJson('/api/checks', ['text' => 'cek 081234567890']);

        $this->getJson('/api/checks/1')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Data tidak ditemukan.']);
    }

    public function test_show_keeps_stored_risk_level(): void
    {
        $check = Check::factory()->create(['input_text' => 'pesan lama', 'risk_level' => RiskLevel::Medium]);

        $this->getJson("/api/checks/{$check->public_id}")
            ->assertJsonPath('data.risk_level', 'medium');
    }

    public function test_validation_error_has_consistent_format(): void
    {
        $this->postJson('/api/checks', ['text' => '  '])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['text']])
            ->assertJsonPath('errors.text.0', 'Tempel pesan, link, nomor HP, atau nomor rekening yang ingin dicek.');

        $this->postJson('/api/checks', ['text' => str_repeat('a', 5001)])
            ->assertUnprocessable();
    }

    public function test_post_checks_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/checks', ['text' => "pesan ke $i"])->assertCreated();
        }

        $this->postJson('/api/checks', ['text' => 'pesan ke 11'])
            ->assertStatus(429)
            ->assertJsonPath('message', 'Terlalu banyak permintaan. Silakan tunggu sebentar lalu coba lagi.');
    }
}
