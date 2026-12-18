<?php

namespace Database\Factories\Lindung;

use App\Enums\Lindung\StaffRole;
use App\Models\Lindung\Staff;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Staff>
 */
class StaffFactory extends Factory
{
    protected $model = Staff::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'role' => StaffRole::Consultant,
        ];
    }

    public function role(StaffRole $role): static
    {
        return $this->state(fn (array $attributes) => ['role' => $role]);
    }
}
