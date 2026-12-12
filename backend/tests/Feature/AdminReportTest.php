<?php

namespace Tests\Feature;

use App\Enums\EntityType;
use App\Enums\ReportStatus;
use App\Models\Check;
use App\Models\Report;
use App\Models\ReportedEntity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
    }

    private function account(string $value = '9876543210'): ReportedEntity
    {
        return ReportedEntity::factory()->create([
            'type' => EntityType::Account,
            'value_normalized' => $value,
            'bank_name' => 'BCA',
            'domain' => null,
        ]);
    }

    private function pendingReport(?ReportedEntity $entity = null): Report
    {
        return Report::factory()->create(['entity_id' => ($entity ?? $this->account())->id]);
    }

    /** @return array<string, array{string, string}> */
    public static function adminRoutes(): array
    {
        return [
            'list' => ['get', '/api/admin/reports'],
            'detail' => ['get', '/api/admin/reports/{id}'],
            'approve' => ['patch', '/api/admin/reports/{id}/approve'],
            'reject' => ['patch', '/api/admin/reports/{id}/reject'],
            'evidence' => ['get', '/api/admin/evidences/{evidence}'],
            'stats' => ['get', '/api/admin/stats'],
        ];
    }

    private function adminUrl(string $url, Report $report): string
    {
        $evidence = $report->evidences()->create(['file_path' => 'evidences/x.png', 'mime_type' => 'image/png']);

        return str_replace(['{id}', '{evidence}'], [$report->id, $evidence->id], $url);
    }

    // --- Authorization ---------------------------------------------------------

    #[DataProvider('adminRoutes')]
    public function test_guest_gets_401_on_admin_routes(string $method, string $url): void
    {
        $report = $this->pendingReport();

        $this->json($method, $this->adminUrl($url, $report), ['reason' => 'Bukti palsu.'])
            ->assertUnauthorized();
    }

    #[DataProvider('adminRoutes')]
    public function test_regular_user_gets_403_on_admin_routes(string $method, string $url): void
    {
        $report = $this->pendingReport();
        Sanctum::actingAs(User::factory()->create());

        $this->json($method, $this->adminUrl($url, $report), ['reason' => 'Bukti palsu.'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak punya akses ke halaman ini.');

        $this->assertSame(ReportStatus::Pending, $report->fresh()->status);
        $this->assertSame(0, $report->entity->fresh()->verified_report_count);
    }

    public function test_user_cannot_become_admin_through_registration(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Penyusup',
            'email' => 'penyusup@example.com',
            'password' => 'rahasia-sekali',
            'password_confirmation' => 'rahasia-sekali',
            'role' => 'admin',
        ])->assertCreated()->assertJsonPath('data.user.is_admin', false);

        $this->assertFalse(User::where('email', 'penyusup@example.com')->first()->isAdmin());
    }

    // --- Listing & detail --------------------------------------------------------

    public function test_list_defaults_to_pending_oldest_first(): void
    {
        $older = $this->pendingReport();
        $older->forceFill(['created_at' => now()->subDay()])->save();
        $newer = $this->pendingReport($this->account('1111222233'));
        Report::factory()->approved($this->admin)->create();
        Report::factory()->rejected($this->admin)->create();

        Sanctum::actingAs($this->admin);

        $this->getJson('/api/admin/reports')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $older->id)
            ->assertJsonPath('data.1.id', $newer->id)
            ->assertJsonPath('data.0.status', 'pending');

        $this->getJson('/api/admin/reports?status=approved')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/admin/reports?status=rejected')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/admin/reports?status=ngawur')->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_detail_shows_reporter_evidence_and_entity_counts(): void
    {
        $entity = $this->account();
        $report = $this->pendingReport($entity);
        $report->evidences()->create(['file_path' => 'evidences/1/a.png', 'mime_type' => 'image/png']);
        $this->pendingReport($entity);
        Report::factory()->rejected($this->admin)->create(['entity_id' => $entity->id]);

        Sanctum::actingAs($this->admin);

        $this->getJson("/api/admin/reports/{$report->id}")
            ->assertOk()
            ->assertJsonPath('data.reporter.email', $report->user->email)
            ->assertJsonPath('data.entity.display', '9876543210')
            ->assertJsonPath('data.entity.pending_report_count', 2)
            ->assertJsonPath('data.entity.rejected_report_count', 1)
            ->assertJsonPath('data.evidence_count', 1)
            ->assertJsonPath('data.evidences.0.mime_type', 'image/png');
    }

    public function test_admin_can_view_private_evidence_file(): void
    {
        $report = $this->pendingReport();
        $path = UploadedFile::fake()->image('bukti.png')->store("evidences/{$report->id}", 'local');
        $evidence = $report->evidences()->create(['file_path' => $path, 'mime_type' => 'image/png']);

        Sanctum::actingAs($this->admin);

        $response = $this->get("/api/admin/evidences/{$evidence->id}");
        $response->assertOk();
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        Storage::disk('local')->delete($path);
        $this->getJson("/api/admin/evidences/{$evidence->id}")->assertNotFound();
    }

    // --- Approve / reject ------------------------------------------------------

    public function test_approve_increments_verified_count_and_records_reviewer(): void
    {
        $report = $this->pendingReport();
        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/admin/reports/{$report->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.reviewer.name', $this->admin->name)
            ->assertJsonPath('data.entity.verified_report_count', 1);

        $report->refresh();
        $this->assertSame(ReportStatus::Approved, $report->status);
        $this->assertSame($this->admin->id, $report->reviewed_by);
        $this->assertNotNull($report->reviewed_at);
        $this->assertSame(1, $report->entity->verified_report_count);
    }

    public function test_reject_requires_reason_and_does_not_change_count(): void
    {
        $report = $this->pendingReport();
        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/admin/reports/{$report->id}/reject", ['reason' => '  '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason' => 'Tuliskan alasan penolakan.']);

        $this->patchJson("/api/admin/reports/{$report->id}/reject", ['reason' => 'Bukti tidak menunjukkan penipuan.'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Bukti tidak menunjukkan penipuan.');

        $this->assertSame(ReportStatus::Rejected, $report->fresh()->status);
        $this->assertSame(0, $report->entity->fresh()->verified_report_count);
    }

    public function test_a_report_can_only_be_reviewed_once(): void
    {
        $report = $this->pendingReport();
        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/admin/reports/{$report->id}/approve")->assertOk();
        $this->patchJson("/api/admin/reports/{$report->id}/approve")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
        $this->patchJson("/api/admin/reports/{$report->id}/reject", ['reason' => 'Berubah pikiran.'])
            ->assertUnprocessable();

        $this->assertSame(1, $report->entity->fresh()->verified_report_count);
        $this->assertSame(ReportStatus::Approved, $report->fresh()->status);
    }

    public function test_reporter_sees_rejection_reason_in_own_reports(): void
    {
        $report = $this->pendingReport();
        Sanctum::actingAs($this->admin);
        $this->patchJson("/api/admin/reports/{$report->id}/reject", ['reason' => 'Gambar tidak terbaca.'])->assertOk();

        Sanctum::actingAs($report->user);
        $this->getJson('/api/me/reports')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'rejected')
            ->assertJsonPath('data.0.rejection_reason', 'Gambar tidak terbaca.');
    }

    // --- Effect on checks (Phase 8 "done" criterion) ---------------------------

    public function test_approving_a_report_immediately_makes_the_next_check_high_risk(): void
    {
        $text = 'Selamat! Hadiah Anda bisa dicairkan, transfer biaya admin ke rekening BCA 9876543210.';
        $report = $this->pendingReport();

        // While pending: no effect.
        $this->postJson('/api/checks', ['text' => $text])
            ->assertCreated()
            ->assertJsonPath('data.risk_level', 'low');

        Sanctum::actingAs($this->admin);
        $this->patchJson("/api/admin/reports/{$report->id}/approve")->assertOk();

        $this->postJson('/api/checks', ['text' => $text])
            ->assertCreated()
            ->assertJsonPath('data.risk_level', 'high')
            ->assertJsonPath('data.source', 'database');
    }

    public function test_rejecting_a_report_keeps_the_next_check_low_risk(): void
    {
        $report = $this->pendingReport();
        Sanctum::actingAs($this->admin);
        $this->patchJson("/api/admin/reports/{$report->id}/reject", ['reason' => 'Nomor ini milik toko resmi.'])->assertOk();

        $this->postJson('/api/checks', ['text' => 'Silakan transfer ke rekening BCA 9876543210 ya kak.'])
            ->assertCreated()
            ->assertJsonPath('data.risk_level', 'low');
    }

    // --- Stats -------------------------------------------------------------------

    public function test_stats_counts_reports_checks_and_verified_entities(): void
    {
        $this->pendingReport();
        $approved = $this->pendingReport($this->account('5555666677'));
        Report::factory()->rejected($this->admin)->create();
        Check::factory()->count(2)->create(['risk_level' => 'high']);
        Check::factory()->create(['risk_level' => 'low']);

        Sanctum::actingAs($this->admin);
        $this->patchJson("/api/admin/reports/{$approved->id}/approve")->assertOk();

        $this->getJson('/api/admin/stats')
            ->assertOk()
            ->assertJsonPath('data.reports.pending', 1)
            ->assertJsonPath('data.reports.approved', 1)
            ->assertJsonPath('data.reports.rejected', 1)
            ->assertJsonPath('data.reports.total', 3)
            ->assertJsonPath('data.checks.total', 3)
            ->assertJsonPath('data.checks.by_risk.2.level', 'high')
            ->assertJsonPath('data.checks.by_risk.2.total', 2)
            ->assertJsonPath('data.verified_entities', 1);
    }
}
