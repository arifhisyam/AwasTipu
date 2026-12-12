<?php

namespace App\Models;

use App\Enums\EntityType;
use App\Enums\ReportStatus;
use Database\Factories\ReportedEntityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A phone number, bank account, or link that has been reported at least once.
 * `value_normalized` must always be produced by the same normalizer used for matching.
 */
#[Fillable(['type', 'value_normalized', 'domain', 'bank_name'])]
class ReportedEntity extends Model
{
    /** @use HasFactory<ReportedEntityFactory> */
    use HasFactory;

    protected $attributes = [
        'verified_report_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'type' => EntityType::class,
            'verified_report_count' => 'integer',
        ];
    }

    /** @return HasMany<Report, $this> */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'entity_id');
    }

    /**
     * Only approved reports may influence check results.
     *
     * @return HasMany<Report, $this>
     */
    public function approvedReports(): HasMany
    {
        return $this->reports()->where('status', ReportStatus::Approved);
    }

    /** @return BelongsToMany<Check, $this> */
    public function checks(): BelongsToMany
    {
        return $this->belongsToMany(Check::class, 'check_entities', 'entity_id', 'check_id');
    }
}
