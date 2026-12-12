<?php

namespace App\Http\Resources;

use App\Services\CheckResult;
use App\Services\ExtractedEntity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property CheckResult $resource
 */
class CheckResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $result = $this->resource;
        $check = $result->check;
        $assessment = $result->assessment;

        return [
            'id' => $check->public_id,
            'risk_level' => $assessment->level->value,
            'risk_label' => $assessment->level->label(),
            'source' => $assessment->source->value,
            'source_label' => $assessment->source->label(),
            'reasons' => $assessment->reasons,
            'signals' => $assessment->signals,
            'advice' => $assessment->advice,
            'ai_available' => $assessment->aiAvailable,
            // Found in the message; used for the result page and to prefill a report.
            'entities' => array_map(fn (ExtractedEntity $entity) => $this->entity($result, $entity), $result->entities),
            'input_text' => $check->input_text,
            'created_at' => $check->created_at?->toIso8601String(),
        ];
    }

    private function entity(CheckResult $result, ExtractedEntity $entity): array
    {
        $match = $result->matchFor($entity);

        return [
            'type' => $entity->type->value,
            'type_label' => $entity->type->label(),
            'value' => $entity->value,
            'display' => $entity->type->display($entity->value),
            'domain' => $entity->domain,
            'bank_name' => $match?->bank_name ?? $entity->bankName,
            'verified' => $match !== null,
            'verified_report_count' => $match?->approved_reports_count ?? 0,
        ];
    }
}
