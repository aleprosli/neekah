<?php

namespace App\Enums\Lindung;

enum SmokerStatus: string
{
    case NonSmoker = 'non_smoker';
    case Smoker = 'smoker';

    public function label(): string
    {
        return __('lindung.enums.smoker_status.'.$this->value);
    }
}
