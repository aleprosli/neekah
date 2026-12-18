<?php

namespace App\Enums\Lindung;

enum LeadPriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';

    public function label(): string
    {
        return __('lindung.enums.lead_priority.'.$this->value);
    }
}
