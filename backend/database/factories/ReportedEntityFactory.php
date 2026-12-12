<?php

namespace Database\Factories;

use App\Enums\EntityType;
use App\Models\ReportedEntity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportedEntity>
 */
class ReportedEntityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => EntityType::Account,
            'value_normalized' => fake()->unique()->numerify('##########'),
            'bank_name' => fake()->randomElement(['BRI', 'BCA', 'Mandiri', 'BNI']),
            'verified_report_count' => 0,
        ];
    }

    public function phone(): static
    {
        return $this->state(fn () => [
            'type' => EntityType::Phone,
            'value_normalized' => fake()->unique()->numerify('628##########'),
            'bank_name' => null,
        ]);
    }

    public function link(): static
    {
        return $this->state(function () {
            $domain = fake()->unique()->domainWord().'-hadiah.xyz';

            return [
                'type' => EntityType::Link,
                'value_normalized' => $domain.'/klaim',
                'domain' => $domain,
                'bank_name' => null,
            ];
        });
    }
}
