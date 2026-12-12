<?php

namespace App\Services;

use App\Models\Check;
use App\Models\ReportedEntity;
use Illuminate\Database\Eloquent\Collection;

/** Everything the API needs to show a check result. */
final readonly class CheckResult
{
    /**
     * @param  list<ExtractedEntity>  $entities  everything found in the message
     * @param  Collection<int, ReportedEntity>  $matches  entities with approved reports
     */
    public function __construct(
        public Check $check,
        public array $entities,
        public Collection $matches,
        public RiskAssessment $assessment,
    ) {}

    /** The verified report that matches an extracted entity, if any. */
    public function matchFor(ExtractedEntity $entity): ?ReportedEntity
    {
        return $this->matches->first(fn (ReportedEntity $match) => CheckService::matches($match, $entity));
    }
}
