<?php

namespace App\Models\Lindung;

use App\Enums\Lindung\StaffRole;
use App\Models\User;
use App\Policies\Lindung\StaffPolicy;
use Database\Factories\Lindung\StaffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A Neekah account given a job in Lindung. One row per account; removing the
 * row takes the access away and leaves the account itself untouched.
 */
#[UsePolicy(StaffPolicy::class)]
#[Table('lindung_staff')]
#[Fillable(['user_id', 'role', 'added_by'])]
class Staff extends Model
{
    /** @use HasFactory<StaffFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => StaffRole::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }
}
