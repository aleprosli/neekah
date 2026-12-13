<?php

namespace App\Actions\Lindung;

use App\Enums\Lindung\LicenseStatus;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\ConsultantLicense;
use App\Models\User;
use Illuminate\Support\Arr;

/**
 * Record a consultant's registration, and mark it checked against the
 * operator's record. Only a verified registration in force lets the
 * consultant be given leads.
 */
class ReviewConsultantLicense
{
    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @param  array{operator_name: string, registration_number: string, qualification_type: string, valid_from: string, valid_until?: string|null}  $details
     */
    public function add(User $actor, Consultant $consultant, array $details): ConsultantLicense
    {
        $license = $consultant->licenses()->create([
            ...Arr::only($details, ['operator_name', 'registration_number', 'qualification_type', 'valid_from', 'valid_until']),
            'verification_status' => LicenseStatus::Pending,
        ]);

        $this->audit->handle($actor, 'license.added', $license, new: ['registration' => $license->registration_number]);

        return $license;
    }

    public function decide(User $actor, ConsultantLicense $license, LicenseStatus $decision): void
    {
        $from = $license->verification_status;

        $license->update([
            'verification_status' => $decision,
            'verified_by' => $actor->id,
            'verified_at' => now(),
        ]);

        $this->audit->handle($actor, 'license.'.$decision->value, $license, ['status' => $from->value], ['status' => $decision->value]);
    }
}
