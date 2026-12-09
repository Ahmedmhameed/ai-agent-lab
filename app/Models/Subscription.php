<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['member_id', 'plan_id', 'start_date', 'price', 'billing_interval_months', 'status', 'billable_from'])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'price' => 'integer',
            'billing_interval_months' => 'integer',
            'billable_from' => 'immutable_date',
        ];
    }

    /**
     * Today's date where billing happens, as a date-only value comparable with the date casts.
     */
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::parse(CarbonImmutable::now(config('billing.timezone'))->toDateString());
    }

    /**
     * The earliest period start that can be billed after a creation, resume, or cleared block happening now.
     * Once the time of the daily run has passed, today's period has already begun and is not billed.
     */
    public static function billableFromNow(): CarbonImmutable
    {
        // One reading, so the time and the date cannot fall on different sides of midnight.
        $now = CarbonImmutable::now(config('billing.timezone'));
        $today = CarbonImmutable::parse($now->toDateString());

        return $now->format('H:i') < config('billing.run_at') ? $today : $today->addDay();
    }

    /**
     * The first day of a period, counting from 0. It is always calculated from the start date,
     * so a short month does not move the billing day.
     */
    public function periodStart(int $index): CarbonImmutable
    {
        return $this->start_date->addMonthsNoOverflow($index * $this->billing_interval_months);
    }

    /**
     * The index of the last period that has started on the given date, or null before the start date.
     */
    public function latestStartedPeriod(CarbonImmutable $date): ?int
    {
        if ($date->lessThan($this->start_date)) {
            return null;
        }

        $months = ($date->year - $this->start_date->year) * 12 + $date->month - $this->start_date->month;
        $index = intdiv($months, $this->billing_interval_months);

        // The billing day of the last month may still be ahead.
        return $this->periodStart($index)->greaterThan($date) ? $index - 1 : $index;
    }

    /**
     * Read the subscription again under a lock, locking its member first as every subscription write does.
     * Call this inside a transaction.
     */
    public function lockWithMember(): self
    {
        Member::query()->lockForUpdate()->findOrFail($this->member_id);

        return self::query()->lockForUpdate()->findOrFail($this->id);
    }

    /**
     * Bill a period, counting from 0, at the recorded price.
     */
    public function addDebtForPeriod(int $index): Debt
    {
        return Debt::create([
            'member_id' => $this->member_id,
            'subscription_id' => $this->id,
            'amount' => $this->price,
            'amount_owed' => $this->price,
            'due_date' => $this->periodStart($index),
            'period_start' => $this->periodStart($index),
            'period_end' => $this->periodStart($index + 1),
            'status' => 'unpaid',
        ]);
    }
}
