<?php

namespace App\Actions\Lindung;

use App\Enums\Lindung\StaffRole;
use App\Models\Lindung\Staff;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Give an existing Neekah account a Lindung role, or change the one it has.
 * The account keeps its own UserRole: a couple stays a couple.
 */
class AddStaff
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(User $user, StaffRole $role, User $actor): Staff
    {
        return DB::transaction(function () use ($user, $role, $actor): Staff {
            $staff = Staff::firstOrNew(['user_id' => $user->id]);
            $previous = $staff->exists ? $staff->role : null;

            $staff->fill(['role' => $role, 'added_by' => $staff->added_by ?? $actor->id])->save();

            $this->audit->handle(
                $actor,
                $previous ? 'staff.role_changed' : 'staff.added',
                $staff,
                $previous ? ['role' => $previous->value] : [],
                ['user_id' => $user->id, 'role' => $role->value],
            );

            return $staff;
        });
    }
}
