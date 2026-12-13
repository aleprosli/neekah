<?php

namespace App\Models\Lindung;

use App\Enums\Lindung\ConsentType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Evidence of one choice a customer made: which notice version, a hash of the
 * exact sentence they saw, and whether they said yes. Written once and never
 * edited; a changed mind is a new row.
 */
#[Table('lindung_consents')]
#[WithoutTimestamps]
#[Fillable([
    'customer_id', 'lead_id', 'consent_type', 'consent_version', 'consent_text_hash', 'locale',
    'accepted', 'ip_address', 'user_agent', 'accepted_at',
])]
class Consent extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'consent_type' => ConsentType::class,
            'accepted' => 'boolean',
            'accepted_at' => 'datetime',
        ];
    }

    public static function hashText(string $text): string
    {
        return hash('sha256', $text);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }
}
