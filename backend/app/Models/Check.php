<?php

namespace App\Models;

use App\Enums\CheckSource;
use App\Enums\RiskLevel;
use Database\Factories\CheckFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['user_id', 'input_text', 'risk_level', 'source', 'ai_result'])]
class Check extends Model
{
    /** @use HasFactory<CheckFactory> */
    use HasFactory, HasUlids;

    /** public_id is generated automatically; the numeric id stays the primary key. */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    protected function casts(): array
    {
        return [
            'risk_level' => RiskLevel::class,
            'source' => CheckSource::class,
            'ai_result' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Reported entities found in this check's message.
     *
     * @return BelongsToMany<ReportedEntity, $this>
     */
    public function entities(): BelongsToMany
    {
        return $this->belongsToMany(ReportedEntity::class, 'check_entities', 'check_id', 'entity_id');
    }
}
