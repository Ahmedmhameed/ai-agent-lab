<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CreateSubscriptionLockTest extends TestCase
{
    // Not RefreshDatabase: a second connection can only see and lock a committed row.
    use DatabaseMigrations;

    #[TestWith(['members'])]
    #[TestWith(['plans'])]
    public function test_the_row_is_locked_while_the_subscription_is_created(string $table): void
    {
        Sanctum::actingAs(User::factory()->create());
        $ids = [
            'members' => Member::factory()->create()->id,
            'plans' => Plan::factory()->create()->id,
        ];

        config(['database.connections.second' => config('database.connections.pgsql')]);
        $sqlState = null;

        // NOWAIT fails at once, instead of waiting, if the create holds a lock on the row.
        Subscription::creating(function () use ($table, $ids, &$sqlState): void {
            try {
                DB::connection('second')->select("select id from {$table} where id = ? for update nowait", [$ids[$table]]);
            } catch (QueryException $exception) {
                $sqlState = $exception->getCode();
            }
        });

        $this->postJson('/api/subscriptions', [
            'member_id' => $ids['members'],
            'plan_id' => $ids['plans'],
            'start_date' => '2026-01-15',
        ])->assertCreated();

        DB::purge('second');

        // 55P03 is PostgreSQL's lock_not_available.
        $this->assertSame('55P03', $sqlState);
    }
}
