<?php

namespace App\Policies\Lindung;

use App\Models\Lindung\Consultant;
use App\Models\User;

/**
 * Managers see the roster and its workload to assign leads; only an admin
 * appoints consultants and verifies their registrations.
 */
class ConsultantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->lindungRole()?->canViewAllLeads() ?? false;
    }

    public function view(User $user, Consultant $consultant): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->lindungRole()?->canManageConsultants() ?? false;
    }

    public function update(User $user, Consultant $consultant): bool
    {
        return $this->create($user);
    }
}
