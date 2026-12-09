<?php

namespace App\Console\Commands;

use App\Models\Debt;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class BillSubscriptions extends Command
{
    protected $signature = 'subscriptions:bill';

    protected $description = 'Add the debt of each active subscription whose period is due';

    public function handle(): int
    {
        $status = self::SUCCESS;

        foreach (Subscription::query()->where('status', 'active')->lazyById() as $subscription) {
            try {
                // One transaction each, so a failure does not undo or stop the others.
                DB::transaction(fn () => $this->bill($subscription));
            } catch (Throwable $exception) {
                Log::error('Billing a subscription failed.', [
                    'subscription_id' => $subscription->id,
                    'exception' => $exception,
                ]);

                $status = self::FAILURE;
            }
        }

        return $status;
    }

    /**
     * Bill the latest period that has started, if it may still be billed. Earlier missed periods never are.
     */
    private function bill(Subscription $subscription): void
    {
        $locked = $subscription->lockWithMember();

        // A subscription must not renew while any debt of its member is unpaid.
        if ($locked->status !== 'active'
            || Debt::query()->where('member_id', $locked->member_id)->where('status', 'unpaid')->exists()) {
            return;
        }

        $index = $locked->latestStartedPeriod(Subscription::today());

        if ($index === null) {
            return;
        }

        $periodStart = $locked->periodStart($index);

        if ($periodStart->lessThan($locked->billable_from)
            || Debt::query()->where('subscription_id', $locked->id)->where('period_start', $periodStart->toDateString())->exists()) {
            return;
        }

        $locked->addDebtForPeriod($index);
    }
}
