<?php

namespace Database\Factories\Lindung;

use App\Enums\Lindung\ApplicationStatus;
use App\Models\Lindung\Application;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    protected $model = Application::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_reference' => Application::newReference(),
            'lead_id' => Lead::factory(),
            'customer_id' => fn (array $attributes) => Lead::find($attributes['lead_id'])->customer_id,
            'consultant_id' => Consultant::factory(),
            'plan_name' => 'Pelan Hibah Keluarga',
            'status' => ApplicationStatus::InProgress,
        ];
    }

    public function status(ApplicationStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
            'submitted_at' => $status === ApplicationStatus::Draft || $status === ApplicationStatus::InProgress ? null : now()->subDays(3),
            'issued_at' => $status === ApplicationStatus::Issued ? now() : null,
        ]);
    }
}
