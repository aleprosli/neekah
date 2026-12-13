<?php

namespace App\Enums\Lindung;

enum ContactTime: string
{
    case Morning = 'morning';
    case Afternoon = 'afternoon';
    case Evening = 'evening';
    case Anytime = 'anytime';

    public function label(): string
    {
        return __('lindung.enums.contact_time.'.$this->value);
    }
}
