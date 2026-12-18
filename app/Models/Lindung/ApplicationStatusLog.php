<?php

namespace App\Models\Lindung;

use App\Enums\Lindung\ApplicationStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One move of an application. The note may quote what the operator said about
 * the customer, so it is encrypted at rest.
 */
#[Table('lindung_application_status_logs')]
#[WithoutTimestamps]
#[Fillable(['application_id', 'from_status', 'to_status', 'operator_confirmed', 'note', 'changed_by', 'changed_at'])]
class ApplicationStatusLog extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => ApplicationStatus::class,
            'to_status' => ApplicationStatus::class,
            'operator_confirmed' => 'boolean',
            'note' => 'encrypted',
            'changed_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
