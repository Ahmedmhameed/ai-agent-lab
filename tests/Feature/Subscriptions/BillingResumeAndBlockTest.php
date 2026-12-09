<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BillingResumeAndBlockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    #[TestWith(['resume'])]
    #[TestWith(['payment'])]
    public function test_nothing_is_billed_until_the_next_billing_date(string $lift): void
    {
        $subscription = $this->stoppedSubscription($lift);
        $this->at('2026-03-20 12:00:00');
        $this->lift($lift, $subscription);

        $this->assertDebtsAfterRun('2026-03-21 00:05:00', ['2026-01-15']);
        $this->assertDebtsAfterRun('2026-04-14 00:05:00', ['2026-01-15']);
        $this->assertDebtsAfterRun('2026-04-15 00:05:00', ['2026-01-15', '2026-04-15']);
    }

    // The run starts late, at 00:30, so only the time of the resume or payment decides.
    #[TestWith(['resume', '2026-03-15 00:04:59', ['2026-01-15', '2026-03-15']])]
    #[TestWith(['resume', '2026-03-15 00:05:00', ['2026-01-15']])]
    #[TestWith(['payment', '2026-03-15 00:04:59', ['2026-01-15', '2026-03-15']])]
    #[TestWith(['payment', '2026-03-15 00:05:00', ['2026-01-15']])]
    public function test_the_time_of_the_run_decides_a_lift_on_a_billing_date(string $lift, string $time, array $expected): void
    {
        $subscription = $this->stoppedSubscription($lift);
        $this->at($time);
        $this->lift($lift, $subscription);

        $this->assertDebtsAfterRun('2026-03-15 00:30:00', $expected);
    }

    public function test_a_past_start_date_bills_no_elapsed_period(): void
    {
        $this->at('2026-03-20 12:00:00');
        $this->postJson('/api/subscriptions', [
            'member_id' => Member::factory()->create()->id,
            'plan_id' => Plan::factory()->create(['price' => 500, 'billing_interval_months' => 1])->id,
            'start_date' => '2026-01-15',
        ])->assertCreated();
        $this->lift('payment', Subscription::sole());

        $this->assertDebtsAfterRun('2026-03-21 00:05:00', ['2026-01-15']);
        $this->assertDebtsAfterRun('2026-04-15 00:05:00', ['2026-01-15', '2026-04-15']);
    }

    /**
     * A subscription with its first period billed, then frozen, or blocked by that unpaid debt.
     */
    private function stoppedSubscription(string $lift): Subscription
    {
        $subscription = Subscription::factory()->create([
            'status' => $lift === 'resume' ? 'frozen' : 'active',
        ]);
        $debt = Debt::factory();

        ($lift === 'resume' ? $debt->paid() : $debt)->create(['subscription_id' => $subscription->id]);

        return $subscription;
    }

    private function lift(string $lift, Subscription $subscription): void
    {
        $url = "/api/subscriptions/{$subscription->id}";

        $lift === 'resume'
            ? $this->postJson("{$url}/resume")->assertOk()
            : $this->postJson("{$url}/payments", ['amount' => 500])->assertCreated();
    }

    private function at(string $localTime): void
    {
        $this->travelTo(CarbonImmutable::parse($localTime, 'Asia/Gaza')->utc());
    }

    private function assertDebtsAfterRun(string $localTime, array $periodStarts): void
    {
        $this->at($localTime);
        $this->artisan('subscriptions:bill')->assertSuccessful();

        $this->assertSame(
            $periodStarts,
            Debt::query()->orderBy('period_start')->get()->map(fn (Debt $debt) => $debt->period_start->toDateString())->all(),
        );
    }
}
