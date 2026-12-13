<?php

namespace App\Enums\Lindung;

/**
 * What a person does inside Neekah Lindung. Separate from App\Enums\UserRole:
 * a Lindung consultant may also be a couple or a vendor on the wedding side,
 * and their Neekah account must keep working exactly as before.
 *
 * A Neekah admin is the Super Admin and is treated as Admin here without a row
 * in lindung_staff.
 */
enum StaffRole: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Editor = 'editor';
    case Consultant = 'consultant';

    /** Every enquiry, not only the ones assigned to them. */
    public function canViewAllLeads(): bool
    {
        return in_array($this, [self::Admin, self::Manager], true);
    }

    /** Appoint consultants and verify their registrations. */
    public function canManageConsultants(): bool
    {
        return $this === self::Admin;
    }

    public function canManageStaff(): bool
    {
        return $this === self::Admin;
    }

    public function canViewAuditLog(): bool
    {
        return $this === self::Admin;
    }

    public function canManageSettings(): bool
    {
        return $this === self::Admin;
    }

    public function label(): string
    {
        return __('lindung.enums.staff_role.'.$this->value);
    }

    public function description(): string
    {
        return __('lindung.enums.staff_role_description.'.$this->value);
    }
}
