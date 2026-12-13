<?php

namespace App\Enums\Lindung;

enum MaritalStatus: string
{
    case Single = 'single';
    case Married = 'married';
    case Divorced = 'divorced';
    case Widowed = 'widowed';

    public function label(): string
    {
        return __('lindung.enums.marital_status.'.$this->value);
    }
}
