<?php

namespace App\Models\Lindung;

use App\Enums\Lindung\MaritalStatus;
use App\Enums\Lindung\MonthlyIncome;
use App\Enums\Lindung\SmokerStatus;
use App\Models\User;
use Database\Factories\Lindung\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

/**
 * The person an enquiry is about. A guest has no user_id; a signed-in visitor
 * is linked to their own Neekah account, and to nobody else's.
 */
#[Table('lindung_customers')]
#[Fillable(['user_id', 'full_name', 'phone', 'email', 'date_of_birth', 'smoker_status', 'state', 'monthly_income', 'marital_status'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'marital_status' => MaritalStatus::class,
            'date_of_birth' => 'date',
            'smoker_status' => SmokerStatus::class,
            'monthly_income' => MonthlyIncome::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * Who to tell about their own request: their Neekah account if they were
     * signed in, otherwise the email they gave, otherwise nobody.
     */
    public function contactable(): User|AnonymousNotifiable|null
    {
        if ($this->user && $this->user->deactivated_at === null) {
            return $this->user;
        }

        return $this->email ? Notification::route('mail', $this->email) : null;
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }
}
