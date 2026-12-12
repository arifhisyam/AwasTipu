<?php

namespace App\Models;

use App\Enums\Modus;
use App\Enums\ReportStatus;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// status / reviewed_* are not fillable: only the admin review flow may change them.
#[Fillable(['user_id', 'entity_id', 'description', 'modus'])]
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'modus' => Modus::class,
            'status' => ReportStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<ReportedEntity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(ReportedEntity::class, 'entity_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** @return HasMany<ReportEvidence, $this> */
    public function evidences(): HasMany
    {
        return $this->hasMany(ReportEvidence::class);
    }

    /** @param Builder<Report> $query */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', ReportStatus::Approved);
    }

    /** @param Builder<Report> $query */
    public function scopePending(Builder $query): void
    {
        $query->where('status', ReportStatus::Pending);
    }
}
