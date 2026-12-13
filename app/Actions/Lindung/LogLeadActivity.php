<?php

namespace App\Actions\Lindung;

use App\Enums\Lindung\LeadActivityType;
use App\Enums\Lindung\LeadStatus;
use App\Models\Lindung\Lead;
use App\Models\User;

/**
 * Write down a call, a WhatsApp message, a meeting or a note. Reaching the
 * customer moves a lead that was only assigned on to Contacted.
 */
class LogLeadActivity
{
    public function handle(User $by, Lead $lead, LeadActivityType $type, ?string $description): void
    {
        $lead->recordActivity($type, $by, $description);

        if ($type->isContact()) {
            $lead->advanceTo(LeadStatus::Contacted);
        }
    }
}
