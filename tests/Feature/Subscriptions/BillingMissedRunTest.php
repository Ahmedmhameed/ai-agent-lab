<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class BillingMissedRunTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_a_missed_period_is_billed_late(): void
    {
        $this->paidSubscription();

        $this->runAt('2026-02-20 00:05:00');

        $this->assertSame(['2026-01-15', '2026-02-15'], $this->periodStarts());
    }

    public function test_only_the_latest_of_several_missed_periods_is_billed(): void
    {
        $this->paidSubscription();

        $this->runAt('2026-04-20 00:05:00');

        $this->assertSame(['2026-01-15', '2026-04-15'], $this->periodStarts());

        // Marked paid directly, so that only the period selection keeps the earlier periods unbilled.
        Debt::query()->update(['amount_owed' => 0, 'status' => 'paid']);
        $this->runAt('2026-04-21 00:05:00');

        $this->assertSame(['2026-01-15', '2026-04-15'], $this->periodStarts());
    }

    public function test_repeated_runs_bill_a_period_once(): void
    {
        $this->paidSubscription();

        $this->runAt('2026-02-15 00:05:00');
        Debt::query()->update(['amount_owed' => 0, 'status' => 'paid']);
        $this->runAt('2026-02-15 00:05:00');

        $this->assertSame(['2026-01-15', '2026-02-15'], $this->periodStarts());
    }

    public function test_a_missed_run_does_not_bill_a_blocked_period(): void
    {
        $subscription = $this->paidSubscription();
        Debt::query()->update(['amount_owed' => 500, 'status' => 'unpaid']);
        $this->at('2026-02-20 12:00:00');
        $this->postJson("/api/subscriptions/{$subscription->id}/payments", ['amount' => 500])->assertCreated();

        $this->runAt('2026-02-21 00:05:00');

        $this->assertSame(['2026-01-15'], $this->periodStarts());
    }

    public function test_a_missed_run_does_not_bill_a_frozen_period(): void
    {
        $subscription = $this->paidSubscription();
        $subscription->update(['status' => 'frozen']);
        $this->at('2026-02-20 12:00:00');
        $this->postJson("/api/subscriptions/{$subscription->id}/resume")->assertOk();

        $this->runAt('2026-02-21 00:05:00');

        $this->assertSame(['2026-01-15'], $this->periodStarts());
    }

    // The freeze starts after the missed period began, and ends before the next run.
    #[TestWith(['2026-02-18 00:04:59'])]
    #[TestWith(['2026-02-18 12:00:00'])]
    public function test_a_freeze_after_a_missed_run_excludes_that_period(string $resumedAt): void
    {
        $subscription = $this->paidSubscription();
        $url = "/api/subscriptions/{$subscription->id}";

        // The run on 15 February did not happen.
        $this->at('2026-02-17 12:00:00');
        $this->postJson("{$url}/freeze")->assertOk();
        $this->at($resumedAt);
        $this->postJson("{$url}/resume")->assertOk();

        $this->runAt('2026-02-19 00:05:00');

        $this->assertSame(['2026-01-15'], $this->periodStarts());

        $this->runAt('2026-03-15 00:05:00');

        $this->assertSame(['2026-01-15', '2026-03-15'], $this->periodStarts());
    }

    public function test_a_failure_is_logged_and_does_not_stop_the_others(): void
    {
        $failing = $this->paidSubscription();
        $other = $this->paidSubscription();
        Debt::creating(function (Debt $debt) use ($failing): void {
            if ($debt->subscription_id === $failing->id) {
                throw new RuntimeException('Cannot write.');
            }
        });
        Log::spy();
        $this->at('2026-02-15 00:05:00');

        $this->artisan('subscriptions:bill')->assertFailed();

        Log::shouldHaveReceived('error')
            ->once()
            ->withArgs(fn (string $message, array $context) => $context['subscription_id'] === $failing->id);
        $this->assertSame(1, Debt::query()->where('subscription_id', $failing->id)->count());
        $this->assertSame(2, Debt::query()->where('subscription_id', $other->id)->count());
    }

    private function paidSubscription(): Subscription
    {
        $subscription = Subscription::factory()->create();
        Debt::factory()->paid()->create(['subscription_id' => $subscription->id]);

        return $subscription;
    }

    private function at(string $localTime): void
    {
        $this->travelTo(CarbonImmutable::parse($localTime, 'Asia/Gaza')->utc());
    }

    private function runAt(string $localTime): void
    {
        $this->at($localTime);
        $this->artisan('subscriptions:bill')->assertSuccessful();
    }

    private function periodStarts(): array
    {
        return Debt::query()->orderBy('period_start')->get()->map(fn (Debt $debt) => $debt->period_start->toDateString())->all();
    }
}
