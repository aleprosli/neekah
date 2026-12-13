<?php

namespace Database\Factories\Lindung;

use App\Enums\Lindung\FollowUpStatus;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\FollowUp;
use App\Models\Lindung\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FollowUp>
 */
class FollowUpFactory extends Factory
{
    protected $model = FollowUp::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory(),
            'consultant_id' => Consultant::factory(),
            'title' => fake()->sentence(4),
            'due_at' => now()->addDay(),
            'status' => FollowUpStatus::Pending,
        ];
    }
}
