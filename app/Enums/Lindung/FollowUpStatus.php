<?php

namespace App\Enums\Lindung;

enum FollowUpStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('lindung.enums.followup_status.'.$this->value);
    }
}
