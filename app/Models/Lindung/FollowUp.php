<?php

namespace App\Models\Lindung;

use App\Enums\Lindung\FollowUpStatus;
use Database\Factories\Lindung\FollowUpFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A reminder a consultant sets themselves on a lead. The description is free
 * text and may hold personal details, so it is encrypted at rest.
 */
#[Table('lindung_followups')]
#[Fillable(['lead_id', 'consultant_id', 'title', 'description', 'due_at', 'status', 'completed_at'])]
class FollowUp extends Model
{
    /** @use HasFactory<FollowUpFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'description' => 'encrypted',
            'due_at' => 'datetime',
            'status' => FollowUpStatus::class,
            'completed_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function consultant(): BelongsTo
    {
        return $this->belongsTo(Consultant::class);
    }

    #[Scope]
    protected function pending(Builder $query): Builder
    {
        return $query->where('status', FollowUpStatus::Pending);
    }

    public function isOverdue(): bool
    {
        return $this->status === FollowUpStatus::Pending && $this->due_at->isPast();
    }
}
