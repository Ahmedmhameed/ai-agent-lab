<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentAllocationTest extends TestCase
{
    use RefreshDatabase;

    private Subscription $subscription;

    private Debt $first;

    private Debt $second;

    private Debt $third;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());

        $this->subscription = Subscription::factory()->create();
        $this->first = $this->debt('2026-01-15');
        $this->second = $this->debt('2026-02-15');
        $this->third = $this->debt('2026-03-15');
    }

    public function test_the_allocations_match_what_each_debt_was_paid(): void
    {
        $url = "/api/subscriptions/{$this->subscription->id}/payments";

        $this->postJson($url, ['amount' => 700])->assertCreated();
        $this->postJson($url, ['amount' => 600])->assertCreated();

        [$earlier, $later] = Payment::query()->orderBy('id')->get()->all();

        $this->assertSame([[$this->first->id, 500], [$this->second->id, 200]], $this->allocations($earlier));
        // The second debt only owed 300 by now.
        $this->assertSame([[$this->second->id, 300], [$this->third->id, 300]], $this->allocations($later));
        $this->assertSame(200, $this->third->refresh()->amount_owed);
    }

    public function test_a_rejected_payment_creates_no_allocation(): void
    {
        $this->postJson("/api/subscriptions/{$this->subscription->id}/payments", ['amount' => 1501])
            ->assertUnprocessable();

        $this->assertDatabaseCount('payment_allocations', 0);
    }

    /**
     * @return array<int, array{int, int}>
     */
    private function allocations(Payment $payment): array
    {
        return PaymentAllocation::query()
            ->where('payment_id', $payment->id)
            ->orderBy('id')
            ->get()
            ->map(fn (PaymentAllocation $allocation) => [$allocation->debt_id, $allocation->amount_cents])
            ->all();
    }

    private function debt(string $periodStart): Debt
    {
        return Debt::factory()->create(['subscription_id' => $this->subscription->id, 'period_start' => $periodStart]);
    }
}
