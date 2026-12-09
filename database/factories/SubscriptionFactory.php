<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'plan_id' => Plan::factory(),
            'start_date' => '2026-01-15',
            'price' => 500,
            'billing_interval_months' => 1,
            'status' => 'active',
            'billable_from' => fn (array $attributes) => $attributes['start_date'],
        ];
    }

    public function frozen(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'frozen',
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }
}
