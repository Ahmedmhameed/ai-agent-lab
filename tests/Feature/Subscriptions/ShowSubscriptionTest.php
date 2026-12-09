<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ShowSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    #[TestWith(['active'])]
    #[TestWith(['frozen'])]
    #[TestWith(['cancelled'])]
    public function test_show_returns_the_stored_values(string $status): void
    {
        $subscription = Subscription::factory()->create([
            'status' => $status,
            'start_date' => '2026-01-31',
            'price' => 1234,
            'billing_interval_months' => 6,
        ]);

        $this->getJson("/api/subscriptions/{$subscription->id}")
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $subscription->id,
                'member_id' => $subscription->member_id,
                'plan_id' => $subscription->plan_id,
                'start_date' => '2026-01-31',
                'price' => 1234,
                'currency' => 'USD',
                'billing_interval_months' => 6,
                'status' => $status,
                'created_at' => $subscription->created_at->toJSON(),
                'updated_at' => $subscription->updated_at->toJSON(),
            ]]);
    }

    #[TestWith(['abc'])]
    #[TestWith(['1234567890123456789'])]
    public function test_a_value_that_is_not_an_id_is_not_found(string $id): void
    {
        $this->getJson("/api/subscriptions/{$id}")->assertNotFound();
    }
}
