<?php

namespace App\Enums\Lindung;

enum LeadActivityType: string
{
    case Submitted = 'submitted';
    case Resubmitted = 'resubmitted';
    case Assigned = 'assigned';
    case Accepted = 'accepted';
    case ReassignmentRequested = 'reassignment_requested';
    case StatusChanged = 'status_changed';
    case Call = 'call';
    case WhatsApp = 'whatsapp';
    case Meeting = 'meeting';
    case Note = 'note';
    case ConsultationScheduled = 'consultation_scheduled';
    case ConsultationCompleted = 'consultation_completed';
    case ConsultationCancelled = 'consultation_cancelled';
    case FollowUpCompleted = 'followup_completed';
    case ApplicationOpened = 'application_opened';
    case ApplicationStatusChanged = 'application_status_changed';

    /**
     * What a consultant writes down by hand. Everything else is recorded by
     * the action that caused it.
     *
     * @return list<self>
     */
    public static function manual(): array
    {
        return [self::Call, self::WhatsApp, self::Meeting, self::Note];
    }

    /** Reaching the customer, which moves an Assigned lead on to Contacted. */
    public function isContact(): bool
    {
        return in_array($this, [self::Call, self::WhatsApp, self::Meeting], true);
    }

    public function label(): string
    {
        return __('lindung.enums.lead_activity_type.'.$this->value);
    }
}
