<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Category;
use App\Models\Organisation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organisation_id' => Organisation::factory()->supplier(),
            'category_id' => Category::factory(),
            'company_reg_number' => strtoupper(fake()->bothify('??######')),
            'insurance_expires_at' => now()->addYear()->toDateString(),
            'statement' => fake()->paragraph(),
            'status' => ApplicationStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state([
            'status' => ApplicationStatus::Approved,
            'decided_at' => now(),
        ]);
    }

    public function rejected(string $reason = 'Insufficient evidence of experience.'): static
    {
        return $this->state([
            'status' => ApplicationStatus::Rejected,
            'rejection_reason' => $reason,
            'decided_at' => now(),
        ]);
    }

    public function insuranceExpired(): static
    {
        return $this->state([
            'insurance_expires_at' => now()->subDay()->toDateString(),
        ]);
    }
}
