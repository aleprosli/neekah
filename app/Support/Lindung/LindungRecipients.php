<?php

namespace App\Support\Lindung;

use App\Enums\Lindung\StaffRole;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The people who assign leads and should hear about them.
 */
class LindungRecipients
{
    /**
     * Lindung admins and managers; Neekah admins when nobody has been
     * appointed yet, so an enquiry is never left unseen.
     *
     * @return Collection<int, User>
     */
    public static function managers(): Collection
    {
        $staff = User::query()
            ->whereNull('deactivated_at')
            ->whereHas('lindungStaff', fn ($query) => $query->whereIn('role', [StaffRole::Admin, StaffRole::Manager]))
            ->get();

        return $staff->isNotEmpty()
            ? $staff
            : User::query()->where('role', UserRole::Admin)->whereNull('deactivated_at')->get();
    }
}
