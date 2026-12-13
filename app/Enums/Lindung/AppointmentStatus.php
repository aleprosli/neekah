<?php

namespace App\Enums\Lindung;

enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';
    case Terminated = 'terminated';

    public function label(): string
    {
        return __('lindung.enums.appointment_status.'.$this->value);
    }
}
