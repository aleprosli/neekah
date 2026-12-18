<?php

namespace App\Models\Lindung;

use App\Enums\Lindung\AssignmentStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Who held a lead, and when. A reassignment ends the current row and starts a
 * new one, so the history of who could see the customer is never lost.
 */
#[Table('lindung_lead_assignments')]
#[WithoutTimestamps]
#[Fillable(['lead_id', 'consultant_id', 'assigned_by', 'assigned_at', 'accepted_at', 'unassigned_at', 'assignment_status'])]
class LeadAssignment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'accepted_at' => 'datetime',
            'unassigned_at' => 'datetime',
            'assignment_status' => AssignmentStatus::class,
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

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
