<?php

namespace Database\Factories;

use App\Enums\CheckSource;
use App\Enums\RiskLevel;
use App\Models\Check;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Check>
 */
class CheckFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => null,
            'input_text' => fake()->sentence(15),
            'risk_level' => RiskLevel::Low,
            'source' => CheckSource::Database,
            'ai_result' => null,
        ];
    }
}
