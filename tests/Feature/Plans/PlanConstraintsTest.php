<?php

namespace Tests\Feature\Plans;

use App\Models\Plan;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PlanConstraintsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_database_accepts_plans_at_the_limits(): void
    {
        $this->insertPlan(['name' => 'a', 'price' => 1, 'billing_interval_months' => 1]);
        $this->insertPlan(['name' => str_repeat('b', 120), 'price' => 10_000_000, 'billing_interval_months' => 12, 'status' => 'inactive']);

        $this->assertDatabaseCount('plans', 2);
    }

    public function test_the_unique_index_rejects_names_that_differ_only_in_case(): void
    {
        Plan::factory()->inactive()->create(['name' => 'Monthly']);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('plans_name_lower_unique');

        $this->insertPlan(['name' => 'MONTHLY']);
    }

    #[TestWith([['name' => ''], 'plans_name_length_check'])]
    #[TestWith([['price' => 0], 'plans_price_check'])]
    #[TestWith([['price' => 10_000_001], 'plans_price_check'])]
    #[TestWith([['billing_interval_months' => 0], 'plans_billing_interval_months_check'])]
    #[TestWith([['billing_interval_months' => 13], 'plans_billing_interval_months_check'])]
    #[TestWith([['status' => 'frozen'], 'plans_status_check'])]
    public function test_the_database_rejects_an_invalid_value(array $overrides, string $constraint): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage($constraint);

        $this->insertPlan($overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function insertPlan(array $overrides): void
    {
        DB::table('plans')->insert([
            'name' => 'Direct Insert',
            'price' => 1000,
            'billing_interval_months' => 1,
            'status' => 'active',
            ...$overrides,
        ]);
    }
}
