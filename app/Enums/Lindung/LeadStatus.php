<?php

namespace App\Enums\Lindung;

enum LeadStatus: string
{
    case New = 'new';
    case Assigned = 'assigned';
    case Contacted = 'contacted';
    case ConsultationScheduled = 'consultation_scheduled';
    case ConsultationCompleted = 'consultation_completed';
    case ApplicationInProgress = 'application_in_progress';
    case Submitted = 'submitted';
    case Issued = 'issued';
    case Closed = 'closed';
    case NotProceeding = 'not_proceeding';

    /**
     * Statuses still being worked on. A second enquiry from the same customer
     * for the same category while one of these is open joins that lead
     * instead of starting another.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return array_values(array_filter(self::cases(), fn (self $status): bool => $status->isOpen()));
    }

    /**
     * The statuses a consultant may set by hand on a lead assigned to them.
     * Scheduling or completing a consultation moves the status on its own.
     *
     * @return list<self>
     */
    public static function settableByConsultant(): array
    {
        return [self::Contacted, self::NotProceeding];
    }

    /**
     * The statuses an admin or manager may set by hand. The application
     * statuses wait for application tracking, where they are verified.
     *
     * @return list<self>
     */
    public static function settableByManager(): array
    {
        return [
            self::New, self::Assigned, self::Contacted, self::ConsultationScheduled,
            self::ConsultationCompleted, self::Closed, self::NotProceeding,
        ];
    }

    /**
     * Move forward to $target if the lead is not already past it. Automatic
     * moves (a call logged, a consultation booked) never pull a lead back.
     */
    public function advancedTo(self $target): self
    {
        $order = array_flip(array_map(fn (self $status): string => $status->value, self::cases()));

        return $this->isOpen() && $order[$target->value] > $order[$this->value] ? $target : $this;
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Issued, self::Closed, self::NotProceeding], true);
    }

    public function label(): string
    {
        return __('lindung.enums.lead_status.'.$this->value);
    }
}
