<?php

namespace Tests\Feature\Plans;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ShowPlanTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['active'])]
    #[TestWith(['inactive'])]
    public function test_it_shows_a_plan_with_its_stored_values(string $status): void
    {
        Sanctum::actingAs(User::factory()->create());
        $plan = Plan::factory()->create([
            'name' => 'Quarterly',
            'description' => 'Hot desk',
            'price' => 12_000,
            'billing_interval_months' => 3,
            'status' => $status,
        ]);

        $response = $this->getJson("/api/plans/{$plan->id}");

        $response->assertOk()->assertExactJson(['data' => [
            'id' => $plan->id,
            'name' => 'Quarterly',
            'description' => 'Hot desk',
            'price' => 12_000,
            'currency' => 'USD',
            'billing_interval_months' => 3,
            'status' => $status,
            'created_at' => $plan->created_at->toJSON(),
            'updated_at' => $plan->updated_at->toJSON(),
        ]]);
        $this->assertSame(12_000, $response->json('data.price'));
        $this->assertSame(3, $response->json('data.billing_interval_months'));
    }
}
