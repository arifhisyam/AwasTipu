<?php

namespace App\Http\Resources;

use App\Enums\ReportStatus;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A report as seen by its own reporter. Never includes other reporters' identities.
 *
 * @mixin Report
 */
class ReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'entity' => [
                'type' => $this->entity->type->value,
                'type_label' => $this->entity->type->label(),
                'value' => $this->entity->value_normalized,
                'display' => $this->entity->type->display($this->entity->value_normalized),
                'bank_name' => $this->entity->bank_name,
            ],
            'modus' => $this->modus->value,
            'modus_label' => $this->modus->label(),
            'description' => $this->description,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'rejection_reason' => $this->status === ReportStatus::Rejected ? $this->rejection_reason : null,
            'evidence_count' => $this->evidences_count ?? $this->evidences->count(),
            'created_at' => $this->created_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
        ];
    }
}
