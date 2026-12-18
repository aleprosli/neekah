<?php

namespace Database\Factories\Lindung;

use App\Enums\Lindung\LeadActivityType;
use App\Models\Lindung\Lead;
use App\Models\Lindung\LeadActivity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeadActivity>
 */
class LeadActivityFactory extends Factory
{
    protected $model = LeadActivity::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory(),
            'activity_type' => LeadActivityType::Note,
            'description' => fake()->sentence(),
            'activity_at' => now(),
        ];
    }
}
