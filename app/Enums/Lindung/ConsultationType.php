<?php

namespace App\Enums\Lindung;

enum ConsultationType: string
{
    case Phone = 'phone';
    case Online = 'online';
    case InPerson = 'in_person';

    public function label(): string
    {
        return __('lindung.enums.consultation_type.'.$this->value);
    }
}
