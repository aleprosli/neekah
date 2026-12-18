<?php

namespace App\Enums\Lindung;

enum ConsultationStatus: string
{
    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('lindung.enums.consultation_status.'.$this->value);
    }
}
