<?php

namespace Tests\Feature\Plans;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UpdatePlanLockTest extends TestCase
{
    // Not RefreshDatabase: a second connection can only see and lock a committed row.
    use DatabaseMigrations;

    public function test_the_plan_row_is_locked_while_it_is_updated(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $plan = Plan::factory()->create();

        config(['database.connections.second' => config('database.connections.pgsql')]);
        $sqlState = null;

        // NOWAIT fails at once, instead of waiting, if the update holds a lock on the row.
        Plan::updating(function (Plan $plan) use (&$sqlState): void {
            try {
                DB::connection('second')->select('select id from plans where id = ? for update nowait', [$plan->id]);
            } catch (QueryException $exception) {
                $sqlState = $exception->getCode();
            }
        });

        $this->patchJson("/api/plans/{$plan->id}", ['name' => 'New Name'])->assertOk();

        DB::purge('second');

        // 55P03 is PostgreSQL's lock_not_available.
        $this->assertSame('55P03', $sqlState);
    }
}
