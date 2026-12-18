<?php

namespace App\Actions\Lindung;

use App\Models\Lindung\Staff;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Take an account's Lindung role away. Its access ends on its next request;
 * the Neekah account itself is not touched.
 */
class RemoveStaff
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(Staff $staff, User $actor): void
    {
        DB::transaction(function () use ($staff, $actor): void {
            $this->audit->handle($actor, 'staff.removed', $staff, ['user_id' => $staff->user_id, 'role' => $staff->role->value]);

            $staff->delete();
        });
    }
}
