<?php

namespace App\Enums\Lindung;

enum BudgetRange: string
{
    case UpTo100 = 'up_to_100';
    case From100To200 = '100_200';
    case From200To500 = '200_500';
    case Above500 = 'above_500';
    case NotSure = 'not_sure';

    public function label(): string
    {
        return __('lindung.enums.budget_range.'.$this->value);
    }
}
