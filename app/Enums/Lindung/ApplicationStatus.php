<?php

namespace App\Enums\Lindung;

/**
 * Where an application to a takaful operator stands. The agency's own
 * progress (draft, in progress, submitted, withdrawn) is recorded by the
 * consultant; anything only the operator can decide is recorded by an admin
 * or manager who has confirmed it with the operator, and is marked so.
 */
enum ApplicationStatus: string
{
    case Draft = 'draft';
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case InfoRequired = 'info_required';
    case Approved = 'approved';
    case Issued = 'issued';
    case Declined = 'declined';
    case Withdrawn = 'withdrawn';

    /** Decided by the operator, so it must be confirmed with them before it is recorded. */
    public function needsOperatorConfirmation(): bool
    {
        return in_array($this, [self::UnderReview, self::InfoRequired, self::Approved, self::Issued, self::Declined], true);
    }

    /**
     * @return list<self>
     */
    public static function settableBy(bool $isManager): array
    {
        return $isManager
            ? self::cases()
            : array_values(array_filter(self::cases(), fn (self $status): bool => ! $status->needsOperatorConfirmation()));
    }

    /** Nothing moves after this. */
    public function isFinal(): bool
    {
        return in_array($this, [self::Issued, self::Declined, self::Withdrawn], true);
    }

    /** The customer sees an application once it is more than the consultant's draft. */
    public function isVisibleToCustomer(): bool
    {
        return $this !== self::Draft;
    }

    /**
     * The lead status this application carries its lead to. Declined and
     * withdrawn leave the lead where it is: there may be another plan to try.
     */
    public function leadStatus(): ?LeadStatus
    {
        return match ($this) {
            self::Draft, self::InProgress => LeadStatus::ApplicationInProgress,
            self::Submitted, self::UnderReview, self::InfoRequired, self::Approved => LeadStatus::Submitted,
            self::Issued => LeadStatus::Issued,
            self::Declined, self::Withdrawn => null,
        };
    }

    /**
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return array_values(array_map(fn (self $status): string => $status->value, array_filter(self::cases(), fn (self $status): bool => ! $status->isFinal())));
    }

    public function tone(): string
    {
        return match ($this) {
            self::Issued, self::Approved => 'emerald',
            self::InfoRequired => 'amber',
            self::Declined => 'red',
            self::Withdrawn, self::Draft => 'muted',
            default => 'sky',
        };
    }

    public function label(): string
    {
        return __('lindung.enums.application_status.'.$this->value);
    }
}
