<?php

namespace Tests\Feature;

use App\Enums\EntityType;
use App\Models\Report;
use App\Models\ReportedEntity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Cross-cutting checks for CLAUDE.md §9 (security & privacy). */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_responses_have_security_headers(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_errors_are_friendly_json_in_indonesian(): void
    {
        $this->getJson('/api/tidak-ada')->assertNotFound()->assertExactJson(['message' => 'Data tidak ditemukan.']);
        $this->deleteJson('/api/health')->assertStatus(405)->assertExactJson(['message' => 'Permintaan ini tidak didukung.']);
    }

    public function test_public_check_result_never_reveals_reporter_identity(): void
    {
        $reporter = User::factory()->create(['name' => 'Budi Pelapor', 'email' => 'budi.pelapor@example.com']);
        $entity = ReportedEntity::factory()->create([
            'type' => EntityType::Account, 'value_normalized' => '9876543210', 'bank_name' => 'BCA', 'domain' => null,
            'verified_report_count' => 1,
        ]);
        Report::factory()->approved()->create(['user_id' => $reporter->id, 'entity_id' => $entity->id]);

        $response = $this->postJson('/api/checks', ['text' => 'Transfer ke BCA 9876543210 sekarang.'])
            ->assertCreated()
            ->assertJsonPath('data.risk_level', 'high');

        $body = $response->getContent();
        $this->assertStringNotContainsString('budi.pelapor@example.com', $body);
        $this->assertStringNotContainsString('Budi Pelapor', $body);

        $this->getJson('/api/checks/'.$response->json('data.id'))
            ->assertOk()
            ->assertDontSee('budi.pelapor@example.com');
    }

    public function test_pending_report_is_not_shown_as_reported_publicly(): void
    {
        $entity = ReportedEntity::factory()->create([
            'type' => EntityType::Account, 'value_normalized' => '1122334455', 'bank_name' => null, 'domain' => null,
        ]);
        Report::factory()->create(['entity_id' => $entity->id]); // pending

        $this->postJson('/api/checks', ['text' => 'Rek 1122334455 ya kak.'])
            ->assertCreated()
            ->assertJsonPath('data.risk_level', 'low')
            ->assertJsonPath('data.entities.0.verified', false)
            ->assertJsonPath('data.entities.0.verified_report_count', 0);
    }

    public function test_otp_is_masked_before_it_is_stored(): void
    {
        $response = $this->postJson('/api/checks', ['text' => 'Kode OTP kamu 482913, jangan kasih ke siapapun. Kirim ke saya ya.'])
            ->assertCreated();

        $this->assertStringNotContainsString('482913', $response->getContent());
        $this->assertDatabaseMissing('checks', ['input_text' => 'Kode OTP kamu 482913, jangan kasih ke siapapun. Kirim ke saya ya.']);
    }

    public function test_evidence_files_are_not_on_a_public_disk(): void
    {
        $this->assertFalse((bool) config('filesystems.disks.local.serve'));
        $this->assertStringNotContainsString('public', config('filesystems.disks.local.root'));
    }
}
