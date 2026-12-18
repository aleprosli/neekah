<?php

namespace App\Enums\Lindung;

/**
 * What a customer agreed to on the consultation form. The first two are needed
 * to handle the enquiry at all; marketing is optional and recorded either way,
 * so a "no" is as provable as a "yes".
 */
enum ConsentType: string
{
    case PrivacyNotice = 'privacy_notice';
    case ConsultationContact = 'consultation_contact';
    case Marketing = 'marketing';

    public function isRequired(): bool
    {
        return $this !== self::Marketing;
    }

    /** The form field that carries this choice. */
    public function field(): string
    {
        return 'consent_'.$this->value;
    }

    /** The sentence the customer was shown, in the language they read it in. */
    public function text(): string
    {
        return __('lindung.consents.'.$this->value);
    }

    public function label(): string
    {
        return __('lindung.enums.consent_type.'.$this->value);
    }
}
