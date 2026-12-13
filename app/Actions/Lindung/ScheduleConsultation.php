<?php

namespace App\Actions\Lindung;

use App\Enums\Lindung\ConsultationStatus;
use App\Enums\Lindung\ConsultationType;
use App\Enums\Lindung\LeadActivityType;
use App\Enums\Lindung\LeadStatus;
use App\Models\Lindung\Consultation;
use App\Models\Lindung\Lead;
use App\Models\User;
use App\Notifications\Lindung\ConsultationBooked;
use Carbon\CarbonInterface;

/**
 * Book, complete or cancel a consultation. It always belongs to the
 * consultant the lead is with, whoever books it.
 */
class ScheduleConsultation
{
    public function book(User $by, Lead $lead, CarbonInterface $at, ConsultationType $type, ?string $meetingLink): Consultation
    {
        $consultation = $lead->consultations()->create([
            'consultant_id' => $lead->assigned_consultant_id,
            'scheduled_at' => $at,
            'consultation_type' => $type,
            'status' => ConsultationStatus::Scheduled,
            'meeting_link' => $meetingLink,
        ]);

        $lead->advanceTo(LeadStatus::ConsultationScheduled);
        $lead->recordActivity(LeadActivityType::ConsultationScheduled, $by, $type->label().' · '.$at->translatedFormat('j M Y, g:i A'));

        $lead->customer->contactable()?->notify(new ConsultationBooked($consultation));

        return $consultation;
    }

    public function complete(User $by, Consultation $consultation, ?string $notes): void
    {
        $consultation->update([
            'status' => ConsultationStatus::Completed,
            'completed_at' => now(),
            'notes' => $notes,
        ]);

        $consultation->lead->advanceTo(LeadStatus::ConsultationCompleted);
        $consultation->lead->recordActivity(LeadActivityType::ConsultationCompleted, $by, $notes);
    }

    public function cancel(User $by, Consultation $consultation, ?string $reason): void
    {
        $consultation->update(['status' => ConsultationStatus::Cancelled]);

        $consultation->lead->recordActivity(LeadActivityType::ConsultationCancelled, $by, $reason);
    }
}
