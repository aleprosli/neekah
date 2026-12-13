<?php

namespace Database\Factories\Lindung;

use App\Enums\Lindung\ConsultationStatus;
use App\Enums\Lindung\ConsultationType;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\Consultation;
use App\Models\Lindung\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consultation>
 */
class ConsultationFactory extends Factory
{
    protected $model = Consultation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory(),
            'consultant_id' => Consultant::factory(),
            'scheduled_at' => now()->addDays(2)->setTime(10, 0),
            'consultation_type' => ConsultationType::Phone,
            'status' => ConsultationStatus::Scheduled,
        ];
    }
}
