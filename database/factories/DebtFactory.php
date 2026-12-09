<?php

namespace Database\Factories;

use App\Models\Debt;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Debt>
 */
class DebtFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subscription_id' => Subscription::factory(),
            'member_id' => fn (array $attributes) => Subscription::findOrFail($attributes['subscription_id'])->member_id,
            'amount' => 500,
            'amount_owed' => fn (array $attributes) => $attributes['amount'],
            'period_start' => '2026-01-15',
            'due_date' => fn (array $attributes) => $attributes['period_start'],
            'period_end' => fn (array $attributes) => CarbonImmutable::parse($attributes['period_start'])->addMonthNoOverflow()->toDateString(),
            'status' => 'unpaid',
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'amount_owed' => 0,
            'status' => 'paid',
        ]);
    }
}
