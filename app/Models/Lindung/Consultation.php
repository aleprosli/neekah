<?php

namespace App\Models\Lindung;

use App\Enums\Lindung\ConsultationStatus;
use App\Enums\Lindung\ConsultationType;
use Database\Factories\Lindung\ConsultationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A booked conversation with the customer. Notes are the consultant's own
 * record and may touch on health, so they are encrypted at rest.
 */
#[Table('lindung_consultations')]
#[Fillable(['lead_id', 'consultant_id', 'scheduled_at', 'consultation_type', 'status', 'meeting_link', 'notes', 'completed_at'])]
class Consultation extends Model
{
    /** @use HasFactory<ConsultationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'consultation_type' => ConsultationType::class,
            'status' => ConsultationStatus::class,
            'notes' => 'encrypted',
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
}
