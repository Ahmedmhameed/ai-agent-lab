<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class FreezeSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_an_active_subscription_is_frozen(bool $withDebt): void
    {
        $subscription = Subscription::factory()->create();

        if ($withDebt) {
            Debt::factory()->create(['subscription_id' => $subscription->id]);
        }

        $debts = DB::table('debts')->get()->toJson();

        $this->postJson("/api/subscriptions/{$subscription->id}/freeze")
            ->assertOk()
            ->assertJsonPath('data.id', $subscription->id)
            ->assertJsonPath('data.status', 'frozen');

        $this->assertSame('frozen', $subscription->refresh()->status);
        $this->assertSame($debts, DB::table('debts')->get()->toJson());
    }

    #[TestWith(['frozen'])]
    #[TestWith(['cancelled'])]
    public function test_a_subscription_that_is_not_active_cannot_be_frozen(string $status): void
    {
        config(['app.debug' => true]);
        $subscription = Subscription::factory()->create(['status' => $status]);
        Debt::factory()->create(['subscription_id' => $subscription->id]);
        $before = $this->stored();

        $this->travel(1)->minutes();

        $this->postJson("/api/subscriptions/{$subscription->id}/freeze")
            ->assertConflict()
            ->assertExactJson(['message' => 'Only an active subscription can be frozen.']);

        $this->assertSame($before, $this->stored());
    }

    private function stored(): string
    {
        return DB::table('subscriptions')->get()->toJson().DB::table('debts')->get()->toJson();
    }
}
