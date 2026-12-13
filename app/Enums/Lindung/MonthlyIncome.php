<?php

namespace App\Enums\Lindung;

/**
 * A band, never the figure: enough for a consultant to suggest a sensible
 * contribution, and the customer may decline to say.
 */
enum MonthlyIncome: string
{
    case Below2000 = 'below_2000';
    case From2000To4000 = '2000_4000';
    case From4000To6000 = '4000_6000';
    case From6000To10000 = '6000_10000';
    case Above10000 = 'above_10000';
    case PreferNotToSay = 'prefer_not_to_say';

    public function label(): string
    {
        return __('lindung.enums.monthly_income.'.$this->value);
    }
}
