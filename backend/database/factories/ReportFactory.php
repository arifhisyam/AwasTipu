<?php

namespace Database\Factories;

use App\Enums\Modus;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportedEntity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'entity_id' => ReportedEntity::factory(),
            'description' => fake()->sentence(12),
            'modus' => fake()->randomElement(Modus::cases()),
            'status' => ReportStatus::Pending,
        ];
    }

    public function approved(?User $admin = null): static
    {
        return $this->state(fn () => [
            'status' => ReportStatus::Approved,
            'reviewed_by' => $admin?->id ?? User::factory()->admin(),
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(?User $admin = null, string $reason = 'Bukti tidak cukup.'): static
    {
        return $this->state(fn () => [
            'status' => ReportStatus::Rejected,
            'reviewed_by' => $admin?->id ?? User::factory()->admin(),
            'reviewed_at' => now(),
            'rejection_reason' => $reason,
        ]);
    }
}
