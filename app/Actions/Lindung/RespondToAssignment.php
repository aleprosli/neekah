<?php

namespace App\Actions\Lindung;

use App\Enums\Lindung\AssignmentStatus;
use App\Enums\Lindung\LeadActivityType;
use App\Models\Lindung\Lead;
use App\Models\User;
use App\Notifications\Lindung\ReassignmentRequested;
use App\Support\Lindung\LindungRecipients;
use Illuminate\Support\Facades\Notification;

/**
 * The assigned consultant's answer to a new lead: take it on, or ask a
 * manager to give it to someone else. Asking does not let go of the lead;
 * it stays with them until a manager moves it, so it is never unowned.
 */
class RespondToAssignment
{
    public function accept(User $consultant, Lead $lead): void
    {
        $lead->currentAssignment?->update([
            'accepted_at' => now(),
            'assignment_status' => AssignmentStatus::Accepted,
        ]);

        $lead->recordActivity(LeadActivityType::Accepted, $consultant);
    }

    public function requestReassignment(User $consultant, Lead $lead, string $reason): void
    {
        $lead->recordActivity(LeadActivityType::ReassignmentRequested, $consultant, $reason);

        Notification::send(LindungRecipients::managers(), new ReassignmentRequested($lead));
    }
}
