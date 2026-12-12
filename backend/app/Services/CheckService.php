<?php

namespace App\Services;

use App\Enums\EntityType;
use App\Models\Check;
use App\Models\ReportedEntity;
use App\Models\User;
use App\Services\Ai\AiAnalysis;
use App\Services\Ai\AiAnalyzer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Checks a pasted message. Flow (CLAUDE.md §3), always in this order:
 *   0. mask OTP/PIN codes (before anything is stored or sent to the AI);
 *   1. extract phone numbers, accounts, and links;
 *   2. match them against APPROVED reports only (pending/rejected never count);
 *   3. AI pattern analysis (optional — failures fall back to the database result);
 *   4. score the risk and save the check.
 */
class CheckService
{
    public function __construct(
        private readonly EntityExtractor $extractor,
        private readonly RiskScorer $scorer,
        private readonly SensitiveDataMasker $masker,
        private readonly AiAnalyzer $ai,
    ) {}

    public function check(string $text, ?User $user = null): Check
    {
        $text = $this->masker->mask($text);
        $entities = $this->extractor->extract($text);
        $matches = $this->findVerifiedMatches($entities); // database first
        $analysis = $this->ai->analyze($text);              // then AI
        $assessment = $this->scorer->assess($matches, $entities !== [], $analysis);

        return DB::transaction(function () use ($text, $user, $assessment, $matches, $analysis) {
            $check = Check::create([
                'user_id' => $user?->id,
                'input_text' => $text,
                'risk_level' => $assessment->level,
                'source' => $assessment->source,
                'ai_result' => $analysis?->toArray(),
            ]);

            $check->entities()->attach($matches->modelKeys());

            return $check;
        });
    }

    /**
     * Rebuild the full result of a saved check. The stored risk level and source
     * stay authoritative; the explanation is rebuilt from the linked reports.
     */
    public function result(Check $check): CheckResult
    {
        $entities = $this->extractor->extract($check->input_text);
        $matches = $check->entities()->withCount('approvedReports')->get();
        $assessment = $this->scorer->assess($matches, $entities !== [], $this->storedAnalysis($check));

        return new CheckResult(
            $check,
            $entities,
            $matches,
            new RiskAssessment(
                $check->risk_level,
                $check->source,
                $assessment->reasons,
                $assessment->advice,
                $assessment->signals,
                $assessment->aiAvailable,
            ),
        );
    }

    private function storedAnalysis(Check $check): ?AiAnalysis
    {
        if (! is_array($check->ai_result)) {
            return null;
        }

        try {
            return AiAnalysis::fromArray($check->ai_result);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /**
     * Reported entities that match the extracted ones AND have at least one approved report.
     *
     * Links match on the exact normalized link, or on the whole domain when the
     * approved report is about the whole site (value_normalized == domain).
     * A report on "bit.ly/abc" therefore never flags other bit.ly links.
     *
     * @param  list<ExtractedEntity>  $entities
     * @return Collection<int, ReportedEntity>
     */
    public function findVerifiedMatches(array $entities): Collection
    {
        if ($entities === []) {
            return new Collection;
        }

        return ReportedEntity::query()
            ->whereHas('approvedReports')
            ->withCount('approvedReports')
            ->where(function (Builder $query) use ($entities) {
                foreach ($entities as $entity) {
                    $query->orWhere(fn (Builder $q) => $q
                        ->where('type', $entity->type)
                        ->where('value_normalized', $entity->value));

                    if ($entity->type === EntityType::Link && $entity->domain && $entity->domain !== $entity->value) {
                        $query->orWhere(fn (Builder $q) => $q
                            ->where('type', EntityType::Link)
                            ->where('value_normalized', $entity->domain));
                    }
                }
            })
            ->orderBy('id')
            ->get();
    }

    /** Whether a stored reported entity corresponds to an extracted one (same rules as above). */
    public static function matches(ReportedEntity $reported, ExtractedEntity $entity): bool
    {
        if ($reported->type !== $entity->type) {
            return false;
        }

        return $reported->value_normalized === $entity->value
            || ($entity->type === EntityType::Link && $reported->value_normalized === $entity->domain);
    }
}
