<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Plan '.fake()->unique()->numberBetween(1, 1_000_000),
            'description' => null,
            'price' => fake()->numberBetween(1, 10_000_000),
            'billing_interval_months' => fake()->numberBetween(1, 12),
            'status' => 'active',
        ];
    }

    /**
     * Indicate that the plan has been deactivated.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }
}
