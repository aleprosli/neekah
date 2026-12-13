<?php

namespace App\Models\Lindung;

use App\Models\User;
use App\Policies\Lindung\AuditLogPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Who did what to which Lindung record. Append-only: the model refuses to be
 * updated or deleted, so no screen can be built that rewrites history.
 */
#[UsePolicy(AuditLogPolicy::class)]
#[Table('lindung_audit_logs')]
#[Fillable(['user_id', 'action', 'record_type', 'record_id', 'old_values', 'new_values', 'ip_address'])]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Lindung audit records cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Lindung audit records cannot be deleted.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
