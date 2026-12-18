<?php

namespace Database\Factories\Lindung;

use App\Enums\Lindung\AppointmentStatus;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\ConsultantLicense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consultant>
 */
class ConsultantFactory extends Factory
{
    protected $model = Consultant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'consultant_code' => 'NLC-'.fake()->unique()->numerify('#####'),
            'full_name' => fake()->name(),
            'phone' => '+6012'.fake()->numerify('#######'),
            'email' => fake()->unique()->safeEmail(),
            'appointment_status' => AppointmentStatus::Pending,
            'appointed_at' => null,
        ];
    }

    /**
     * Active with a verified registration in force: can be given leads.
     */
    public function assignable(): static
    {
        return $this
            ->state(['appointment_status' => AppointmentStatus::Active, 'appointed_at' => today()->subMonth()])
            ->has(ConsultantLicense::factory()->verified(), 'licenses');
    }
}
