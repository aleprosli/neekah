<?php

namespace App\Policies\Lindung;

use App\Models\User;

class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->lindungRole()?->canViewAuditLog() ?? false;
    }
}
