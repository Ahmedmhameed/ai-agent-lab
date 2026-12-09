<?php

namespace Tests\Unit;

use App\Models\Subscription;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BillingDatesTest extends TestCase
{
    #[TestWith(['2026-01-31', 1, ['2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30', '2026-05-31']])]
    #[TestWith(['2028-01-31', 1, ['2028-01-31', '2028-02-29', '2028-03-31']])]
    #[TestWith(['2026-01-29', 1, ['2026-01-29', '2026-02-28', '2026-03-29']])]
    #[TestWith(['2026-01-30', 1, ['2026-01-30', '2026-02-28', '2026-03-30']])]
    #[TestWith(['2025-11-30', 3, ['2025-11-30', '2026-02-28', '2026-05-30', '2026-08-30']])]
    #[TestWith(['2028-02-29', 12, ['2028-02-29', '2029-02-28', '2030-02-28', '2031-02-28', '2032-02-29']])]
    public function test_billing_dates_keep_the_day_of_the_start_date(string $start, int $interval, array $expected): void
    {
        $subscription = $this->subscription($start, $interval);

        $actual = array_map(
            fn (int $index) => $subscription->periodStart($index)->toDateString(),
            array_keys($expected),
        );

        $this->assertSame($expected, $actual);
    }

    #[TestWith(['2026-01-31', 1, '2026-01-30', null])]
    #[TestWith(['2026-01-31', 1, '2026-01-31', 0])]
    #[TestWith(['2026-01-31', 1, '2026-02-27', 0])]
    #[TestWith(['2026-01-31', 1, '2026-02-28', 1])]
    #[TestWith(['2026-01-31', 1, '2026-03-30', 1])]
    #[TestWith(['2026-01-31', 1, '2026-03-31', 2])]
    #[TestWith(['2026-01-15', 3, '2026-04-14', 0])]
    #[TestWith(['2026-01-15', 3, '2026-04-15', 1])]
    #[TestWith(['2026-01-15', 12, '2028-06-01', 2])]
    public function test_the_latest_started_period(string $start, int $interval, string $date, ?int $expected): void
    {
        $subscription = $this->subscription($start, $interval);

        $this->assertSame($expected, $subscription->latestStartedPeriod(CarbonImmutable::parse($date)));
    }

    // Asia/Gaza is ahead of UTC, so in the first two cases the UTC date is still 9 March.
    #[TestWith(['2026-03-10 00:00:00', '2026-03-10', '2026-03-10'])]
    #[TestWith(['2026-03-10 00:04:59', '2026-03-10', '2026-03-10'])]
    #[TestWith(['2026-03-10 00:05:00', '2026-03-10', '2026-03-11'])]
    #[TestWith(['2026-03-10 23:59:59', '2026-03-10', '2026-03-11'])]
    public function test_today_and_billable_from_follow_the_billing_time_zone(string $localTime, string $today, string $billableFrom): void
    {
        $this->travelTo(CarbonImmutable::parse($localTime, 'Asia/Gaza')->utc());

        $this->assertSame($today, Subscription::today()->toDateString());
        $this->assertSame($billableFrom, Subscription::billableFromNow()->toDateString());
    }

    public function test_billable_from_is_not_skewed_when_midnight_passes_while_it_is_calculated(): void
    {
        $midnight = CarbonImmutable::parse('2026-03-10 00:00:00', 'Asia/Gaza');
        $reads = 0;

        // The first reading of the clock is just before midnight, and any later one is exactly midnight.
        CarbonImmutable::setTestNow(function () use ($midnight, &$reads): CarbonImmutable {
            return $reads++ === 0 ? $midnight->subMicrosecond() : $midnight;
        });

        // Read at 23:59 on 9 March, after that day's run, so the next day is the first that can be billed.
        $this->assertSame('2026-03-10', Subscription::billableFromNow()->toDateString());
    }

    private function subscription(string $start, int $interval): Subscription
    {
        return new Subscription(['start_date' => $start, 'billing_interval_months' => $interval]);
    }
}
