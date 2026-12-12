<?php

namespace App\Services;

use App\Enums\CheckSource;
use App\Enums\RiskLevel;

/** The outcome of scoring a message: level, where it came from, and why. */
final readonly class RiskAssessment
{
    /**
     * @param  list<string>  $reasons
     * @param  list<string>  $advice
     * @param  list<string>  $signals  suspicious patterns found by the AI
     */
    public function __construct(
        public RiskLevel $level,
        public CheckSource $source,
        public array $reasons,
        public array $advice,
        public array $signals = [],
        public bool $aiAvailable = false,
    ) {}
}
