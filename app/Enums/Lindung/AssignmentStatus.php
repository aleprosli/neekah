<?php

namespace App\Enums\Lindung;

enum AssignmentStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Ended = 'ended';

    public function label(): string
    {
        return __('lindung.enums.assignment_status.'.$this->value);
    }
}
