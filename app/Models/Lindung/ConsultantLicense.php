<?php

namespace App\Models\Lindung;

use App\Enums\Lindung\LicenseStatus;
use App\Models\User;
use Database\Factories\Lindung\ConsultantLicenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A consultant's registration with a takaful operator. It counts only once an
 * admin has checked it against the operator's record and marked it verified.
 */
#[Table('lindung_consultant_licenses')]
#[Fillable([
    'consultant_id', 'operator_name', 'registration_number', 'qualification_type',
    'valid_from', 'valid_until', 'verification_status', 'verified_by', 'verified_at',
])]
class ConsultantLicense extends Model
{
    /** @use HasFactory<ConsultantLicenseFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valid_from' => 'date',
            'valid_until' => 'date',
            'verification_status' => LicenseStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function consultant(): BelongsTo
    {
        return $this->belongsTo(Consultant::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Verified, already started, and not yet expired.
     */
    #[Scope]
    protected function inForce(Builder $query): Builder
    {
        return $query
            ->where('verification_status', LicenseStatus::Verified)
            ->whereDate('valid_from', '<=', today())
            ->where(fn (Builder $until) => $until->whereNull('valid_until')->orWhereDate('valid_until', '>=', today()));
    }

    public function isInForce(): bool
    {
        return $this->verification_status === LicenseStatus::Verified
            && $this->valid_from->lte(today())
            && ($this->valid_until === null || $this->valid_until->gte(today()));
    }
}
