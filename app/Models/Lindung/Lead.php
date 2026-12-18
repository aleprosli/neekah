<?php

namespace App\Models\Lindung;

use App\Enums\Lindung\AppointmentStatus;
use App\Enums\Lindung\BudgetRange;
use App\Enums\Lindung\ContactTime;
use App\Enums\Lindung\LeadActivityType;
use App\Enums\Lindung\LeadPriority;
use App\Enums\Lindung\LeadSource;
use App\Enums\Lindung\LeadStatus;
use App\Models\User;
use App\Policies\Lindung\LeadPolicy;
use Database\Factories\Lindung\LeadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One consultation request. Addressed everywhere by lead_reference, never by
 * its id, and it never holds medical history: the message is free text a
 * customer may still fill with health details, so it is encrypted at rest.
 */
#[UsePolicy(LeadPolicy::class)]
#[Table('lindung_leads')]
#[Fillable([
    'lead_reference', 'customer_id', 'category_id', 'source', 'budget_range', 'enquiry_purpose',
    'preferred_contact_time', 'status', 'priority', 'assigned_consultant_id', 'utm_source', 'utm_medium', 'utm_campaign',
    'utm_content', 'landing_page', 'referrer_url', 'submitted_at',
])]
class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory;

    /** Letters and digits that cannot be misread over the phone (no 0/O, 1/I/L). */
    private const REFERENCE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => LeadSource::class,
            'budget_range' => BudgetRange::class,
            'preferred_contact_time' => ContactTime::class,
            'enquiry_purpose' => 'encrypted',
            'status' => LeadStatus::class,
            'priority' => LeadPriority::class,
            'submitted_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'lead_reference';
    }

    /**
     * A reference nobody has used yet, e.g. NL-7KQ2M9XA.
     */
    public static function newReference(): string
    {
        do {
            $reference = 'NL-'.self::randomCode(8);
        } while (self::where('lead_reference', $reference)->exists());

        return $reference;
    }

    /** Letters and digits that read back cleanly over the phone. */
    public static function randomCode(int $length): string
    {
        return collect(range(1, $length))
            ->map(fn (): string => self::REFERENCE_ALPHABET[random_int(0, strlen(self::REFERENCE_ALPHABET) - 1)])
            ->implode('');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function assignedConsultant(): BelongsTo
    {
        return $this->belongsTo(Consultant::class, 'assigned_consultant_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(LeadAssignment::class);
    }

    /** The assignment in force, if the lead is with someone. */
    public function currentAssignment(): HasOne
    {
        return $this->hasOne(LeadAssignment::class)->whereNull('unassigned_at')->latestOfMany('assigned_at');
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

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    /**
     * Add a line to the timeline.
     */
    public function recordActivity(LeadActivityType $type, ?User $by, ?string $description = null): LeadActivity
    {
        return $this->activities()->create([
            'user_id' => $by?->id,
            'activity_type' => $type,
            'description' => $description,
            'activity_at' => now(),
        ]);
    }

    /**
     * Move the status forward, never back: logging a call on a lead that
     * already has a consultation booked leaves it where it is.
     */
    public function advanceTo(LeadStatus $status): void
    {
        $this->update(['status' => $this->status->advancedTo($status)]);
    }

    /** Whether $user is the consultant this lead is with, and still active. */
    public function isAssignedTo(User $user): bool
    {
        $consultant = $user->lindungConsultant;

        return $consultant !== null
            && $consultant->id === $this->assigned_consultant_id
            && $consultant->appointment_status === AppointmentStatus::Active;
    }

    #[Scope]
    protected function open(Builder $query): Builder
    {
        return $query->whereIn('status', LeadStatus::open());
    }
}
