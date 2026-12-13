<?php

namespace App\Actions\Lindung;

use App\Enums\Lindung\AssignmentStatus;
use App\Enums\Lindung\LeadActivityType;
use App\Enums\Lindung\LeadStatus;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\Lead;
use App\Models\User;
use App\Notifications\Lindung\LeadAssigned;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Give a lead to a consultant, or move it from one to another. The previous
 * assignment is ended rather than overwritten, so the record of who could see
 * the customer, and when, stays complete.
 */
class AssignLead
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(User $actor, Lead $lead, Consultant $consultant): void
    {
        if (! $consultant->isAssignable()) {
            throw ValidationException::withMessages(['consultant_id' => __('lindung.panel.work.not_assignable')]);
        }

        if ($lead->assigned_consultant_id === $consultant->id) {
            throw ValidationException::withMessages(['consultant_id' => __('lindung.panel.work.already_assigned')]);
        }

        DB::transaction(function () use ($actor, $lead, $consultant): void {
            $previous = $lead->assignedConsultant;

            $lead->assignments()->whereNull('unassigned_at')->update([
                'unassigned_at' => now(),
                'assignment_status' => AssignmentStatus::Ended,
            ]);

            $lead->assignments()->create([
                'consultant_id' => $consultant->id,
                'assigned_by' => $actor->id,
                'assigned_at' => now(),
                'assignment_status' => AssignmentStatus::Pending,
            ]);

            $lead->update(['assigned_consultant_id' => $consultant->id]);
            $lead->advanceTo(LeadStatus::Assigned);

            $lead->recordActivity(LeadActivityType::Assigned, $actor, $previous
                ? __('lindung.panel.work.reassigned_from', ['from' => $previous->full_name, 'to' => $consultant->full_name])
                : $consultant->full_name);

            $this->audit->handle($actor, 'lead.assigned', $lead,
                ['consultant' => $previous?->consultant_code],
                ['consultant' => $consultant->consultant_code]);
        });

        $consultant->user->notify(new LeadAssigned($lead));
    }
}
