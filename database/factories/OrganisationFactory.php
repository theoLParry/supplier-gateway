<?php

namespace Database\Factories;

use App\Enums\OrganisationType;
use App\Models\Organisation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organisation>
 */
class OrganisationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'type' => OrganisationType::Supplier,
        ];
    }

    public function operator(): static
    {
        return $this->state(['type' => OrganisationType::Operator]);
    }

    public function supplier(): static
    {
        return $this->state(['type' => OrganisationType::Supplier]);
    }

    public function buyer(): static
    {
        return $this->state(['type' => OrganisationType::Buyer]);
    }
}
