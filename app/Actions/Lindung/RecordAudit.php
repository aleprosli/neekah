<?php

namespace App\Actions\Lindung;

use App\Models\Lindung\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Write one line of the Lindung audit trail. Values are what changed, never a
 * whole record: a customer's details are not copied into the log.
 */
class RecordAudit
{
    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function handle(?User $actor, string $action, ?Model $record = null, array $old = [], array $new = []): AuditLog
    {
        return AuditLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'record_type' => $record ? class_basename($record) : null,
            'record_id' => $record?->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => request()->ip(),
        ]);
    }
}
