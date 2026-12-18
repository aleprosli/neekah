<?php

namespace App\Actions\Lindung;

use App\Enums\Lindung\AppointmentStatus;
use App\Enums\Lindung\StaffRole;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\Staff;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Appoint a Neekah account as a consultant, or update one. A new consultant
 * also gets the Consultant role in the panel if they have no role yet, so
 * they can sign in and see the leads they are given.
 */
class SaveConsultant
{
    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @param  array{consultant_code: string, full_name: string, phone: string, email: string, appointment_status?: string}  $details
     */
    public function create(User $actor, User $account, array $details): Consultant
    {
        return DB::transaction(function () use ($actor, $account, $details): Consultant {
            Staff::firstOrCreate(['user_id' => $account->id], ['role' => StaffRole::Consultant, 'added_by' => $actor->id]);

            $consultant = Consultant::create([
                ...Arr::only($details, ['consultant_code', 'full_name', 'phone', 'email']),
                'user_id' => $account->id,
                'appointment_status' => AppointmentStatus::Pending,
            ]);

            $this->audit->handle($actor, 'consultant.added', $consultant, new: ['code' => $consultant->consultant_code]);

            return $consultant;
        });
    }

    /**
     * @param  array{consultant_code: string, full_name: string, phone: string, email: string, appointment_status: string}  $details
     */
    public function update(User $actor, Consultant $consultant, array $details): void
    {
        $status = AppointmentStatus::from($details['appointment_status']);

        $consultant->fill([
            ...Arr::only($details, ['consultant_code', 'full_name', 'phone', 'email']),
            'appointment_status' => $status,
            'appointed_at' => $status === AppointmentStatus::Active ? ($consultant->appointed_at ?? today()) : $consultant->appointed_at,
            'suspended_at' => in_array($status, [AppointmentStatus::Suspended, AppointmentStatus::Terminated], true) ? ($consultant->suspended_at ?? today()) : null,
        ]);

        $changed = array_keys(Arr::except($consultant->getDirty(), ['appointed_at', 'suspended_at']));

        if ($changed === []) {
            return;
        }

        $old = Arr::only($consultant->getOriginal(), $changed);
        $consultant->save();

        $this->audit->handle($actor, 'consultant.updated', $consultant,
            array_map(fn ($value) => $value instanceof \BackedEnum ? $value->value : $value, $old),
            Arr::only($consultant->getAttributes(), $changed));
    }
}
