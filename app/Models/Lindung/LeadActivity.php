<?php

namespace App\Models\Lindung;

use App\Enums\Lindung\LeadActivityType;
use App\Models\User;
use Database\Factories\Lindung\LeadActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of a lead's timeline. Internal notes: never shown to the customer.
 * A consultant's note may mention health, so it is encrypted at rest.
 */
#[Table('lindung_lead_activities')]
#[Fillable(['lead_id', 'user_id', 'activity_type', 'description', 'activity_at'])]
class LeadActivity extends Model
{
    /** @use HasFactory<LeadActivityFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activity_type' => LeadActivityType::class,
            'description' => 'encrypted',
            'activity_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
