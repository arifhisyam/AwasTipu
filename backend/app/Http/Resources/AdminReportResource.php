<?php

namespace App\Http\Resources;

use App\Models\Report;
use App\Models\ReportEvidence;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A report as seen by an ADMIN. Includes the reporter's name/email so the admin
 * can verify it; this resource must never be used on public endpoints (CLAUDE.md §9).
 *
 * @mixin Report
 */
class AdminReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $entity = $this->entity;

        return [
            'id' => $this->id,
            'entity' => [
                'type' => $entity->type->value,
                'type_label' => $entity->type->label(),
                'value' => $entity->value_normalized,
                'display' => $entity->type->display($entity->value_normalized),
                'domain' => $entity->domain,
                'bank_name' => $entity->bank_name,
                'verified_report_count' => $entity->verified_report_count,
                'pending_report_count' => $this->whenNotNull($entity->pending_reports_count ?? null),
                'rejected_report_count' => $this->whenNotNull($entity->rejected_reports_count ?? null),
            ],
            'modus' => $this->modus->value,
            'modus_label' => $this->modus->label(),
            'description' => $this->description,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'rejection_reason' => $this->rejection_reason,
            'reporter' => [
                'name' => $this->user?->name,
                'email' => $this->user?->email,
            ],
            'reviewer' => $this->reviewer ? ['name' => $this->reviewer->name] : null,
            'evidence_count' => $this->evidences_count ?? $this->evidences->count(),
            'evidences' => $this->whenLoaded('evidences', fn () => $this->evidences->map(fn (ReportEvidence $evidence) => [
                'id' => $evidence->id,
                'mime_type' => $evidence->mime_type,
            ])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
        ];
    }
}
