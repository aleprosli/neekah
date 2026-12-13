<?php

namespace App\Support\Lindung;

use App\Support\SettingGroup;

/**
 * Neekah Lindung's own switches, edited in the Lindung panel (Tetapan).
 *
 * The public pages stay closed until `enabled` is on, because they may only go
 * live once the agency arrangement and the legal review are confirmed. Staff
 * can still open them to check them before that.
 */
class LindungSettings extends SettingGroup
{
    public function isEnabled(): bool
    {
        return (bool) $this->value('enabled');
    }

    /**
     * Stored with every consent, so a change to the privacy notice is a new
     * version and older consents still say which one they agreed to.
     */
    public function noticeVersion(): string
    {
        return $this->string('notice_version');
    }

    /** The appointed agency named on the public pages; blank until confirmed. */
    public function agencyName(): string
    {
        return $this->string('agency_name');
    }

    /** Registration or licence line printed under the agency name. */
    public function agencyRegistration(): string
    {
        return $this->string('agency_registration');
    }

    /**
     * @return array<string, string|bool>
     */
    public static function defaults(): array
    {
        return [
            'enabled' => false,
            'notice_version' => '2026-12',
            'agency_name' => '',
            'agency_registration' => '',
        ];
    }

    protected static function prefix(): string
    {
        return 'lindung';
    }
}
