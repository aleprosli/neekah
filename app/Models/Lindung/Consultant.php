<?php

namespace App\Models\Lindung;

use App\Enums\Lindung\AppointmentStatus;
use App\Models\User;
use App\Policies\Lindung\ConsultantPolicy;
use Database\Factories\Lindung\ConsultantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A consultant appointed by the agency, with the registrations that let them
 * advise. Only an active consultant holding a verified registration that is
 * in force today can be given a lead.
 */
#[UsePolicy(ConsultantPolicy::class)]
#[Table('lindung_consultants')]
#[Fillable(['user_id', 'consultant_code', 'full_name', 'phone', 'email', 'appointment_status', 'appointed_at', 'suspended_at'])]
class Consultant extends Model
{
    /** @use HasFactory<ConsultantFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'appointment_status' => AppointmentStatus::class,
            'appointed_at' => 'date',
            'suspended_at' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(ConsultantLicense::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'assigned_consultant_id');
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class);
    }

    /**
     * Active, and holding a verified registration in force today.
     */
    #[Scope]
    protected function assignable(Builder $query): Builder
    {
        return $query
            ->where('appointment_status', AppointmentStatus::Active)
            ->whereHas('licenses', fn (Builder $license) => $license->inForce());
    }

    public function isAssignable(): bool
    {
        return self::query()->assignable()->whereKey($this->getKey())->exists();
    }
}
