<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BillingLockTest extends TestCase
{
    // Not RefreshDatabase: a second connection can only see and lock a committed row.
    use DatabaseMigrations;

    #[TestWith(['members', 'member_id'])]
    #[TestWith(['subscriptions', 'id'])]
    public function test_the_row_is_locked_while_the_subscription_is_billed(string $table, string $key): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-15 00:05:00', 'Asia/Gaza')->utc());
        $subscription = Subscription::factory()->create();

        config(['database.connections.second' => config('database.connections.pgsql')]);
        $sqlState = null;

        // NOWAIT fails at once, instead of waiting, if the run holds a lock on the row.
        Debt::creating(function () use ($table, $key, $subscription, &$sqlState): void {
            try {
                DB::connection('second')->select("select id from {$table} where id = ? for update nowait", [$subscription->{$key}]);
            } catch (QueryException $exception) {
                $sqlState = $exception->getCode();
            }
        });

        $this->artisan('subscriptions:bill')->assertSuccessful();

        DB::purge('second');

        // 55P03 is PostgreSQL's lock_not_available.
        $this->assertSame('55P03', $sqlState);
        $this->assertDatabaseCount('debts', 1);
    }

    public function test_the_state_is_checked_again_under_the_lock(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-15 00:05:00', 'Asia/Gaza')->utc());
        Subscription::factory()->create();

        // Stands in for a freeze that commits after the run has listed the subscription.
        Event::listen(TransactionBeginning::class, fn () => DB::table('subscriptions')->update(['status' => 'frozen']));

        $this->artisan('subscriptions:bill')->assertSuccessful();
        Event::forget(TransactionBeginning::class);

        $this->assertDatabaseCount('debts', 0);
    }
}
