<?php

namespace App\Policies\Lindung;

use App\Models\Lindung\Lead;
use App\Models\User;

/**
 * Who may see and work an enquiry. Admins and managers (and Neekah admins as
 * Super Admin) see every lead; a consultant sees only the leads assigned to
 * them, and only while their appointment is active.
 */
class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return ($user->lindungRole()?->canViewAllLeads() ?? false) || $user->activeLindungConsultant() !== null;
    }

    public function view(User $user, Lead $lead): bool
    {
        return $this->assign($user) || $lead->isAssignedTo($user);
    }

    /** Give the lead to a consultant, or take it to another. */
    public function assign(User $user): bool
    {
        return $user->lindungRole()?->canViewAllLeads() ?? false;
    }

    /** Log contact, change the status, book consultations and follow-ups. */
    public function work(User $user, Lead $lead): bool
    {
        return $this->view($user, $lead);
    }

    /** Accept the lead or ask for it to go to someone else: its consultant only. */
    public function respond(User $user, Lead $lead): bool
    {
        return $lead->isAssignedTo($user);
    }
}
