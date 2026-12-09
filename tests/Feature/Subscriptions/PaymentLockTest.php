<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PaymentLockTest extends TestCase
{
    // Not RefreshDatabase: a second connection can only see and lock a committed row.
    use DatabaseMigrations;

    #[TestWith(['members', 'member_id'])]
    #[TestWith(['debts', 'id'])]
    public function test_the_row_is_locked_while_the_payment_is_recorded(string $table, string $key): void
    {
        Sanctum::actingAs(User::factory()->create());
        $debt = Debt::factory()->create();

        config(['database.connections.second' => config('database.connections.pgsql')]);
        $sqlState = null;

        // NOWAIT fails at once, instead of waiting, if the payment holds a lock on the row.
        Payment::creating(function () use ($table, $key, $debt, &$sqlState): void {
            try {
                DB::connection('second')->select("select id from {$table} where id = ? for update nowait", [$debt->{$key}]);
            } catch (QueryException $exception) {
                $sqlState = $exception->getCode();
            }
        });

        $this->postJson("/api/subscriptions/{$debt->subscription_id}/payments", ['amount' => 100])->assertCreated();

        DB::purge('second');

        // 55P03 is PostgreSQL's lock_not_available.
        $this->assertSame('55P03', $sqlState);
    }
}
