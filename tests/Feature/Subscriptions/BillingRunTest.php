<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BillingRunTest extends TestCase
{
    use RefreshDatabase;

    private Subscription $subscription;

    protected function setUp(): void
    {
        parent::setUp();

        // The run on 15 February in Gaza, while it is still 14 February in UTC.
        $this->travelTo(CarbonImmutable::parse('2026-02-15 00:05:00', 'Asia/Gaza')->utc());

        $this->subscription = Subscription::factory()->create(['start_date' => '2026-01-15', 'price' => 700]);
        Debt::factory()->paid()->create(['subscription_id' => $this->subscription->id, 'amount' => 700]);
    }

    #[TestWith(['nothing'])]
    #[TestWith(['plan changed'])]
    #[TestWith(['plan deactivated'])]
    #[TestWith(['member deactivated'])]
    public function test_a_due_subscription_is_billed_once_at_its_recorded_price(string $change): void
    {
        match ($change) {
            'plan changed' => Plan::query()->update(['price' => 9999, 'billing_interval_months' => 12]),
            'plan deactivated' => Plan::query()->update(['status' => 'inactive']),
            'member deactivated' => Member::query()->update(['status' => 'inactive']),
            default => null,
        };

        $this->artisan('subscriptions:bill')->assertSuccessful();

        $this->assertDatabaseCount('debts', 2);

        $debt = Debt::query()->orderByDesc('id')->first();

        $this->assertSame($this->subscription->id, $debt->subscription_id);
        $this->assertSame($this->subscription->member_id, $debt->member_id);
        $this->assertSame(700, $debt->amount);
        $this->assertSame(700, $debt->amount_owed);
        $this->assertSame('unpaid', $debt->status);
        $this->assertSame('2026-02-15', $debt->period_start->toDateString());
        $this->assertSame('2026-02-15', $debt->due_date->toDateString());
        $this->assertSame('2026-03-15', $debt->period_end->toDateString());
    }

    public function test_nothing_is_billed_before_the_period_starts(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-02-14 00:05:00', 'Asia/Gaza'));

        $this->artisan('subscriptions:bill')->assertSuccessful();

        $this->assertDatabaseCount('debts', 1);
    }

    #[TestWith([700, 'same'])]
    #[TestWith([1, 'same'])]
    #[TestWith([700, 'cancelled'])]
    #[TestWith([1, 'cancelled'])]
    public function test_any_unpaid_debt_of_the_member_blocks_renewal(int $owed, string $source): void
    {
        $source = $source === 'same'
            ? $this->subscription
            : Subscription::factory()->cancelled()->create(['member_id' => $this->subscription->member_id]);
        Debt::factory()->create([
            'subscription_id' => $source->id,
            'amount' => 700,
            'amount_owed' => $owed,
            'period_start' => '2025-12-15',
        ]);

        $this->artisan('subscriptions:bill')->assertSuccessful();

        $this->assertDatabaseCount('debts', 2);
    }

    public function test_the_debt_of_another_member_does_not_block_renewal(): void
    {
        Debt::factory()->create(['subscription_id' => Subscription::factory()->frozen()->create()->id]);

        $this->artisan('subscriptions:bill')->assertSuccessful();

        $this->assertDatabaseCount('debts', 3);
    }

    #[TestWith(['frozen'])]
    #[TestWith(['cancelled'])]
    public function test_a_subscription_that_is_not_active_is_not_billed(string $status): void
    {
        $this->subscription->update(['status' => $status]);

        $this->artisan('subscriptions:bill')->assertSuccessful();

        $this->assertDatabaseCount('debts', 1);
    }
}
