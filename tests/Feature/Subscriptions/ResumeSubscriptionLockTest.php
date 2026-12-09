<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ResumeSubscriptionLockTest extends TestCase
{
    // Not RefreshDatabase: a second connection can only see and lock a committed row.
    use DatabaseMigrations;

    #[TestWith(['members', 'member_id'])]
    #[TestWith(['subscriptions', 'id'])]
    public function test_the_row_is_locked_while_the_subscription_is_resumed(string $table, string $key): void
    {
        Sanctum::actingAs(User::factory()->create());
        $subscription = Subscription::factory()->frozen()->create();

        config(['database.connections.second' => config('database.connections.pgsql')]);
        $sqlState = null;

        // NOWAIT fails at once, instead of waiting, if the resume holds a lock on the row.
        Subscription::updating(function () use ($table, $key, $subscription, &$sqlState): void {
            try {
                DB::connection('second')->select("select id from {$table} where id = ? for update nowait", [$subscription->{$key}]);
            } catch (QueryException $exception) {
                $sqlState = $exception->getCode();
            }
        });

        $this->postJson("/api/subscriptions/{$subscription->id}/resume")->assertOk();

        DB::purge('second');

        // 55P03 is PostgreSQL's lock_not_available.
        $this->assertSame('55P03', $sqlState);
    }
}
