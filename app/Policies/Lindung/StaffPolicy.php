<?php

namespace App\Policies\Lindung;

use App\Models\Lindung\Staff;
use App\Models\User;

class StaffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->lindungRole()?->canManageStaff() ?? false;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Nobody takes away their own access: a Lindung admin removing themselves
     * by mistake would need a Neekah admin to get back in.
     */
    public function delete(User $user, Staff $staff): bool
    {
        return $this->viewAny($user) && $staff->user_id !== $user->id;
    }
}
