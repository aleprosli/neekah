<?php

namespace App\Enums\Lindung;

enum LicenseStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function label(): string
    {
        return __('lindung.enums.license_status.'.$this->value);
    }
}
