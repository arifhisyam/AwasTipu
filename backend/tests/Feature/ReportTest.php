<?php

namespace Tests\Feature;

use App\Enums\EntityType;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportedEntity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->user = User::factory()->create();
    }

    private function payload(array $overrides = []): array
    {
        return [
            'entity_type' => 'account',
            'entity_value' => '1234-5678-90',
            'bank_name' => 'BCA',
            'modus' => 'hadiah',
            'description' => 'Saya diminta transfer biaya admin untuk mencairkan hadiah undian.',
            'evidences' => [UploadedFile::fake()->image('bukti.jpg', 600, 1200)],
            ...$overrides,
        ];
    }

    private function report(array $overrides = [])
    {
        return $this->post('/api/reports', $this->payload($overrides), ['Accept' => 'application/json']);
    }

    public function test_guest_cannot_report(): void
    {
        $this->report()->assertUnauthorized();
        $this->assertSame(0, Report::count());
    }

    public function test_logged_in_user_can_report_with_evidence(): void
    {
        Sanctum::actingAs($this->user);

        $this->report()
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.status_label', 'Menunggu verifikasi')
            ->assertJsonPath('data.entity.value', '1234567890')
            ->assertJsonPath('data.entity.bank_name', 'BCA')
            ->assertJsonPath('data.evidence_count', 1);

        $report = Report::with('evidences', 'entity')->firstOrFail();
        $this->assertSame(ReportStatus::Pending, $report->status);
        $this->assertSame(0, $report->entity->verified_report_count);

        $evidence = $report->evidences->first();
        $this->assertSame('image/jpeg', $evidence->mime_type);
        $this->assertStringStartsWith("evidences/{$report->id}/", $evidence->file_path);
        Storage::disk('local')->assertExists($evidence->file_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_status_cannot_be_set_by_reporter(): void
    {
        Sanctum::actingAs($this->user);

        $this->report(['status' => 'approved'])->assertCreated()->assertJsonPath('data.status', 'pending');
    }

    public function test_pending_report_does_not_affect_checks(): void
    {
        Sanctum::actingAs($this->user);
        $this->report()->assertCreated();

        $this->postJson('/api/checks', ['text' => 'transfer ke rek BCA 1234567890'])
            ->assertJsonPath('data.risk_level', 'low');
    }

    public function test_phone_formats_are_normalized_to_one_entity(): void
    {
        Sanctum::actingAs($this->user);
        $this->report(['entity_type' => 'phone', 'entity_value' => '0812-3456-789', 'bank_name' => 'BCA'])->assertCreated();

        Sanctum::actingAs(User::factory()->create());
        $this->report(['entity_type' => 'phone', 'entity_value' => '+62 812 3456 789'])->assertCreated();

        $this->assertSame(1, ReportedEntity::count());
        $entity = ReportedEntity::first();
        $this->assertSame('628123456789', $entity->value_normalized);
        $this->assertNull($entity->bank_name); // bank name only applies to accounts
        $this->assertSame(2, $entity->reports()->count());
    }

    public function test_link_report_stores_domain(): void
    {
        Sanctum::actingAs($this->user);

        $this->report(['entity_type' => 'link', 'entity_value' => 'https://WWW.Bri-Hadiah.xyz/klaim/'])
            ->assertCreated()
            ->assertJsonPath('data.entity.value', 'bri-hadiah.xyz/klaim');

        $this->assertSame('bri-hadiah.xyz', ReportedEntity::first()->domain);
    }

    public function test_invalid_value_is_rejected_per_type(): void
    {
        Sanctum::actingAs($this->user);

        $this->report(['entity_type' => 'phone', 'entity_value' => '12345'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.entity_value.0', 'Nomor HP tidak valid. Contoh: 0812-3456-7890 atau +62 812 3456 7890.');

        $this->report(['entity_type' => 'account', 'entity_value' => '123'])
            ->assertJsonPath('errors.entity_value.0', 'Nomor rekening tidak valid. Isi 8–20 angka.');

        $this->assertSame(0, ReportedEntity::count());
    }

    public function test_same_user_cannot_report_same_entity_twice(): void
    {
        Sanctum::actingAs($this->user);
        $this->report()->assertCreated();

        $this->report(['entity_value' => '1234567890'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.entity_value.0', 'Anda sudah pernah melaporkan nomor rekening ini.');

        $this->assertSame(1, Report::count());
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_user_may_report_again_after_rejection(): void
    {
        $entity = ReportedEntity::factory()->create(['type' => EntityType::Account, 'value_normalized' => '1234567890']);
        Report::factory()->rejected()->create(['user_id' => $this->user->id, 'entity_id' => $entity->id]);
        Sanctum::actingAs($this->user);

        $this->report()->assertCreated();
    }

    public function test_evidence_is_required(): void
    {
        Sanctum::actingAs($this->user);

        $this->report(['evidences' => []])
            ->assertUnprocessable()
            ->assertJsonPath('errors.evidences.0', 'Lampirkan minimal 1 tangkapan layar sebagai bukti.');
    }

    public function test_evidence_must_be_allowed_image_type(): void
    {
        Sanctum::actingAs($this->user);

        $files = [
            UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            UploadedFile::fake()->create('bukti.svg', 10, 'image/svg+xml'),
            UploadedFile::fake()->image('bukti.gif'),
            UploadedFile::fake()->create('palsu.jpg', 10, 'text/plain'), // wrong content behind a .jpg name
        ];

        foreach ($files as $file) {
            $this->report(['evidences' => [$file]])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['evidences.0']);
        }

        $this->assertSame(0, Report::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_png_and_webp_are_accepted(): void
    {
        Sanctum::actingAs($this->user);

        $this->report(['evidences' => [
            UploadedFile::fake()->image('a.png'),
            UploadedFile::fake()->image('b.webp'),
        ]])->assertCreated()->assertJsonPath('data.evidence_count', 2);
    }

    public function test_evidence_max_size_is_5mb(): void
    {
        Sanctum::actingAs($this->user);

        $this->report(['evidences' => [UploadedFile::fake()->image('besar.jpg')->size(5 * 1024 + 1)]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['evidences.0' => 'Ukuran setiap gambar maksimal 5 MB.']);

        $this->report(['evidences' => [UploadedFile::fake()->image('pas.jpg')->size(5 * 1024)]])
            ->assertCreated();
    }

    public function test_at_most_three_evidences(): void
    {
        Sanctum::actingAs($this->user);

        $this->report(['evidences' => array_map(fn ($i) => UploadedFile::fake()->image("$i.jpg"), range(1, 4))])
            ->assertUnprocessable()
            ->assertJsonPath('errors.evidences.0', 'Maksimal 3 gambar bukti.');
    }

    public function test_required_fields_have_indonesian_messages(): void
    {
        Sanctum::actingAs($this->user);

        $this->report(['entity_type' => 'email', 'modus' => 'judi', 'description' => 'pendek'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.entity_type.0', 'Jenis yang dilaporkan tidak valid.')
            ->assertJsonPath('errors.modus.0', 'Jenis penipuan tidak valid.')
            ->assertJsonPath('errors.description.0', 'Ceritakan kejadiannya minimal 20 karakter.');
    }

    public function test_me_reports_lists_only_own_reports(): void
    {
        Report::factory()->count(2)->create(); // other people's reports
        Sanctum::actingAs($this->user);
        $this->report()->assertCreated();

        $this->getJson('/api/me/reports')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status_label', 'Menunggu verifikasi')
            ->assertJsonPath('data.0.evidence_count', 1)
            ->assertJsonMissingPath('data.0.user_id')
            ->assertJsonMissingPath('data.0.reviewed_by');
    }

    public function test_me_reports_requires_login(): void
    {
        $this->getJson('/api/me/reports')->assertUnauthorized();
    }

    public function test_rejection_reason_is_shown_to_reporter(): void
    {
        Report::factory()->rejected(reason: 'Bukti tidak jelas.')->create(['user_id' => $this->user->id]);
        Sanctum::actingAs($this->user);

        $this->getJson('/api/me/reports')
            ->assertJsonPath('data.0.status_label', 'Ditolak')
            ->assertJsonPath('data.0.rejection_reason', 'Bukti tidak jelas.');
    }

    public function test_reports_are_rate_limited(): void
    {
        Sanctum::actingAs($this->user);

        for ($i = 0; $i < 10; $i++) {
            $this->report(['entity_value' => (string) (1000000000 + $i)])->assertCreated();
        }

        $this->report(['entity_value' => '1999999999'])->assertStatus(429);
    }
}
