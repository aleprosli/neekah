<?php

namespace App\Actions\Lindung;

use App\Enums\Lindung\FollowUpStatus;
use App\Enums\Lindung\LeadActivityType;
use App\Models\Lindung\FollowUp;
use App\Models\Lindung\Lead;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Reminders on a lead. Like consultations, they belong to the consultant the
 * lead is with, so they show on that consultant's agenda.
 */
class ManageFollowUp
{
    public function add(Lead $lead, string $title, CarbonInterface $dueAt, ?string $description): FollowUp
    {
        return $lead->followUps()->create([
            'consultant_id' => $lead->assigned_consultant_id,
            'title' => $title,
            'description' => $description,
            'due_at' => $dueAt,
            'status' => FollowUpStatus::Pending,
        ]);
    }

    public function complete(User $by, FollowUp $followUp): void
    {
        $followUp->update(['status' => FollowUpStatus::Completed, 'completed_at' => now()]);

        $followUp->lead->recordActivity(LeadActivityType::FollowUpCompleted, $by, $followUp->title);
    }
}
