<?php

namespace App\Actions\Lindung;

use App\Enums\Lindung\LeadActivityType;
use App\Enums\Lindung\LeadStatus;
use App\Models\Lindung\Lead;
use App\Models\User;

/**
 * Set a lead's status by hand. Which statuses each person may choose is
 * decided by ChangeLeadStatusRequest; this records the move on the timeline
 * and in the audit trail.
 */
class ChangeLeadStatus
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(User $by, Lead $lead, LeadStatus $status, ?string $note): void
    {
        $from = $lead->status;

        if ($from === $status) {
            return;
        }

        $lead->update(['status' => $status]);

        $lead->recordActivity(LeadActivityType::StatusChanged, $by, trim(
            __('lindung.panel.work.status_moved', ['from' => $from->label(), 'to' => $status->label()])."\n".$note
        ));

        $this->audit->handle($by, 'lead.status_changed', $lead, ['status' => $from->value], ['status' => $status->value]);
    }
}
