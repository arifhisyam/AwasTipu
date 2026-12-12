<?php

namespace Tests\Feature;

use App\Enums\CheckSource;
use App\Enums\EntityType;
use App\Enums\Modus;
use App\Enums\ReportStatus;
use App\Enums\RiskLevel;
use App\Enums\UserRole;
use App\Models\Check;
use App\Models\Report;
use App\Models\ReportedEntity;
use App\Models\ReportEvidence;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_user_defaults_to_user_role_and_role_is_not_mass_assignable(): void
    {
        $user = User::create([
            'name' => 'Budi',
            'email' => 'budi@example.test',
            'password' => 'rahasia123',
            'role' => 'admin', // must be ignored
        ]);

        $this->assertSame(UserRole::User, $user->fresh()->role);
        $this->assertFalse($user->fresh()->isAdmin());
        $this->assertTrue(User::factory()->admin()->create()->isAdmin());
    }

    public function test_report_belongs_to_user_entity_and_reviewer(): void
    {
        $admin = User::factory()->admin()->create();
        $report = Report::factory()->approved($admin)->create();

        $this->assertInstanceOf(User::class, $report->user);
        $this->assertInstanceOf(ReportedEntity::class, $report->entity);
        $this->assertTrue($report->reviewer->is($admin));
        $this->assertTrue($admin->reviewedReports->first()->is($report));
        $this->assertTrue($report->user->reports->first()->is($report));
        $this->assertSame(ReportStatus::Approved, $report->status);
        $this->assertInstanceOf(Modus::class, $report->modus);
    }

    public function test_new_report_is_pending_and_status_is_not_mass_assignable(): void
    {
        $report = Report::create([
            'user_id' => User::factory()->create()->id,
            'entity_id' => ReportedEntity::factory()->create()->id,
            'description' => 'Penipuan hadiah',
            'modus' => Modus::Hadiah,
            'status' => 'approved', // must be ignored
        ]);

        $this->assertSame(ReportStatus::Pending, $report->fresh()->status);
    }

    public function test_entity_approved_reports_only_include_approved_status(): void
    {
        $entity = ReportedEntity::factory()->create();
        Report::factory()->approved()->create(['entity_id' => $entity->id]);
        Report::factory()->create(['entity_id' => $entity->id]); // pending
        Report::factory()->rejected()->create(['entity_id' => $entity->id]);

        $this->assertCount(3, $entity->reports);
        $this->assertCount(1, $entity->approvedReports);
        $this->assertSame(1, Report::approved()->count());
        $this->assertSame(1, Report::pending()->count());
    }

    public function test_report_has_many_evidences(): void
    {
        $report = Report::factory()->create();
        $report->evidences()->create(['file_path' => 'evidences/a.jpg', 'mime_type' => 'image/jpeg']);
        $report->evidences()->create(['file_path' => 'evidences/b.png', 'mime_type' => 'image/png']);

        $this->assertCount(2, $report->evidences);
        $this->assertTrue(ReportEvidence::first()->report->is($report));
    }

    public function test_check_links_to_entities_and_casts_values(): void
    {
        $user = User::factory()->create();
        $entity = ReportedEntity::factory()->phone()->create();
        $check = Check::factory()->create([
            'user_id' => $user->id,
            'risk_level' => RiskLevel::High,
            'source' => CheckSource::Both,
            'ai_result' => ['risk_level' => 'high', 'signals' => ['nada mendesak']],
        ]);
        $check->entities()->attach($entity);

        $check = $check->fresh();
        $this->assertSame(RiskLevel::High, $check->risk_level);
        $this->assertSame(CheckSource::Both, $check->source);
        $this->assertSame(['nada mendesak'], $check->ai_result['signals']);
        $this->assertTrue($check->entities->first()->is($entity));
        $this->assertTrue($entity->checks->first()->is($check));
        $this->assertTrue($user->checks->first()->is($check));
    }

    public function test_check_can_be_made_without_login(): void
    {
        $check = Check::factory()->create(['user_id' => null]);

        $this->assertNull($check->user);
    }

    public function test_entity_type_and_value_must_be_unique(): void
    {
        ReportedEntity::factory()->create(['type' => EntityType::Account, 'value_normalized' => '12345678']);
        // Same value with a different type is allowed.
        ReportedEntity::factory()->phone()->create(['value_normalized' => '12345678']);

        $this->expectException(QueryException::class);
        ReportedEntity::factory()->create(['type' => EntityType::Account, 'value_normalized' => '12345678']);
    }

    public function test_seeder_creates_accounts_and_verified_sample_report(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(User::where('email', 'admin@awastipu.test')->first()->isAdmin());
        $this->assertFalse(User::where('email', 'user@awastipu.test')->first()->isAdmin());

        $account = ReportedEntity::where('type', EntityType::Account)
            ->where('value_normalized', '12345678')->firstOrFail();
        $this->assertSame(1, $account->verified_report_count);
        $this->assertSame(Modus::Hadiah, $account->approvedReports->first()->modus);

        // The pending sample report must not count as verified.
        $phone = ReportedEntity::where('type', EntityType::Phone)->firstOrFail();
        $this->assertSame(0, $phone->verified_report_count);
        $this->assertCount(0, $phone->approvedReports);
    }
}
