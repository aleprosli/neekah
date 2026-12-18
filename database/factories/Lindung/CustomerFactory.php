<?php

namespace Database\Factories\Lindung;

use App\Enums\Lindung\MonthlyIncome;
use App\Enums\Lindung\SmokerStatus;
use App\Models\Lindung\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'phone' => '+6012'.fake()->unique()->numerify('#######'),
            'email' => fake()->safeEmail(),
            'date_of_birth' => fake()->dateTimeBetween('-50 years', '-20 years')->format('Y-m-d'),
            'smoker_status' => SmokerStatus::NonSmoker,
            'state' => 'Selangor',
            'monthly_income' => MonthlyIncome::From4000To6000,
        ];
    }
}
