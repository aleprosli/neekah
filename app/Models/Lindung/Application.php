<?php

namespace App\Models\Lindung;

use App\Enums\Lindung\ApplicationStatus;
use Database\Factories\Lindung\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An application to a takaful operator that came out of a lead. Addressed by
 * its reference, like the lead.
 */
#[Table('lindung_applications')]
#[Fillable([
    'application_reference', 'lead_id', 'customer_id', 'consultant_id', 'product_id', 'plan_name',
    'operator_reference', 'status', 'submitted_at', 'issued_at',
])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'submitted_at' => 'datetime',
            'issued_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'application_reference';
    }

    /**
     * A reference nobody has used yet, e.g. NLA-7KQ2M9XA.
     */
    public static function newReference(): string
    {
        do {
            $reference = 'NLA-'.Lead::randomCode(8);
        } while (self::where('application_reference', $reference)->exists());

        return $reference;
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function consultant(): BelongsTo
    {
        return $this->belongsTo(Consultant::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(ApplicationStatusLog::class);
    }

    /** What the plan is called, from the approved product or as typed. */
    public function planLabel(): ?string
    {
        return $this->product?->name ?? $this->plan_name;
    }

    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->whereIn('status', ApplicationStatus::activeValues());
    }
}
