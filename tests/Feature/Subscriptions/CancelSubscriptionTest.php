<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CancelSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    #[TestWith(['active'])]
    #[TestWith(['frozen'])]
    public function test_cancel_keeps_the_subscription_with_its_debts_and_payments(string $status): void
    {
        $subscription = Subscription::factory()->create(['status' => $status]);
        Debt::factory()->create(['subscription_id' => $subscription->id]);
        Payment::create(['subscription_id' => $subscription->id, 'amount' => 100]);
        $before = $this->debtsAndPayments();

        $this->postJson("/api/subscriptions/{$subscription->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame('cancelled', $subscription->refresh()->status);
        $this->assertSame($before, $this->debtsAndPayments());
    }

    public function test_cancelling_again_changes_nothing(): void
    {
        $subscription = Subscription::factory()->cancelled()->create();
        $before = DB::table('subscriptions')->get()->toJson();

        $this->travel(1)->minutes();

        $this->postJson("/api/subscriptions/{$subscription->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame($before, DB::table('subscriptions')->get()->toJson());
    }

    #[TestWith(['freeze'])]
    #[TestWith(['resume'])]
    public function test_a_cancelled_subscription_stays_cancelled(string $action): void
    {
        $subscription = Subscription::factory()->create();
        $this->postJson("/api/subscriptions/{$subscription->id}/cancel")->assertOk();

        $this->postJson("/api/subscriptions/{$subscription->id}/{$action}")->assertConflict();

        $this->assertSame('cancelled', $subscription->refresh()->status);
    }

    private function debtsAndPayments(): string
    {
        return DB::table('debts')->get()->toJson().DB::table('payments')->get()->toJson();
    }
}
