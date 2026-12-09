<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PaymentAllocationConstraintsTest extends TestCase
{
    use RefreshDatabase;

    private Debt $debt;

    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->debt = Debt::factory()->create(['amount' => 500]);
        $this->payment = Payment::create(['subscription_id' => $this->debt->subscription_id, 'amount' => 800]);
    }

    public function test_allocations_up_to_both_amounts_are_accepted(): void
    {
        $other = $this->otherDebt();

        $this->allocate(200);
        $this->allocate(300);
        $this->allocate(300, ['debt_id' => $other->id]);

        $this->assertDatabaseCount('payment_allocations', 3);
    }

    #[TestWith([['amount_cents' => 0]])]
    #[TestWith([['amount_cents' => -1]])]
    #[TestWith([['payment_id' => 999_999]])]
    #[TestWith([['debt_id' => 999_999]])]
    public function test_an_invalid_allocation_is_rejected(array $attributes): void
    {
        $this->expectException(QueryException::class);

        $this->allocate(100, $attributes);
    }

    public function test_allocations_cannot_exceed_the_payment_amount(): void
    {
        $other = $this->otherDebt();
        $this->allocate(500);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('allocations exceed the amount of payment');

        $this->allocate(301, ['debt_id' => $other->id]);
    }

    public function test_an_allocation_cannot_exceed_what_the_debt_still_owes(): void
    {
        $this->allocate(200);
        $later = Payment::create(['subscription_id' => $this->debt->subscription_id, 'amount' => 800]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('allocations exceed the amount of debt');

        $this->allocate(301, ['payment_id' => $later->id]);
    }

    public function test_a_payment_cannot_be_allocated_to_the_debt_of_another_member(): void
    {
        $foreign = Debt::factory()->create();
        $this->assertNotSame($this->debt->member_id, $foreign->member_id);

        // In a savepoint, so the database can still be read after the rejection.
        $this->assertThrows(
            fn () => DB::transaction(fn () => DB::table('payment_allocations')->insert([
                'payment_id' => $this->payment->id,
                'debt_id' => $foreign->id,
                'amount_cents' => 100,
            ])),
            QueryException::class,
            'belongs to a different member',
        );

        $this->assertDatabaseCount('payment_allocations', 0);
    }

    public function test_a_payment_with_allocations_cannot_be_deleted(): void
    {
        $this->allocate(100);

        $this->expectException(QueryException::class);

        $this->payment->delete();
    }

    private function otherDebt(): Debt
    {
        return Debt::factory()->create([
            'subscription_id' => $this->debt->subscription_id,
            'period_start' => '2026-02-15',
        ]);
    }

    private function allocate(int $amount, array $attributes = []): PaymentAllocation
    {
        return PaymentAllocation::create([
            'payment_id' => $this->payment->id,
            'debt_id' => $this->debt->id,
            'amount_cents' => $amount,
            ...$attributes,
        ]);
    }
}
