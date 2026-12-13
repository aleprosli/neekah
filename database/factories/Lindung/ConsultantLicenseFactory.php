<?php

namespace Database\Factories\Lindung;

use App\Enums\Lindung\LicenseStatus;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\ConsultantLicense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConsultantLicense>
 */
class ConsultantLicenseFactory extends Factory
{
    protected $model = ConsultantLicense::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'consultant_id' => Consultant::factory(),
            'operator_name' => fake()->company().' Takaful',
            'registration_number' => fake()->bothify('TA-######'),
            'qualification_type' => 'PCEFT',
            'valid_from' => today()->subYear(),
            'valid_until' => today()->addYear(),
            'verification_status' => LicenseStatus::Pending,
        ];
    }

    public function verified(): static
    {
        return $this->state(['verification_status' => LicenseStatus::Verified, 'verified_at' => now()]);
    }

    public function expired(): static
    {
        return $this->state(['valid_from' => today()->subYears(2), 'valid_until' => today()->subDay()]);
    }
}
