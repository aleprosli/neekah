<?php

namespace Database\Factories\Lindung;

use App\Enums\Lindung\LeadSource;
use App\Enums\Lindung\LeadStatus;
use App\Models\Lindung\Category;
use App\Models\Lindung\Customer;
use App\Models\Lindung\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    protected $model = Lead::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lead_reference' => fn (): string => Lead::newReference(),
            'customer_id' => Customer::factory(),
            'category_id' => Category::factory(),
            'source' => LeadSource::Website,
            'status' => LeadStatus::New,
            'submitted_at' => now(),
        ];
    }

    public function status(LeadStatus $status): static
    {
        return $this->state(fn (array $attributes) => ['status' => $status]);
    }
}
