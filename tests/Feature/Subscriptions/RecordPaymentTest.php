<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RecordPaymentTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    private Subscription $old;

    private Subscription $current;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
        $this->travelTo(CarbonImmutable::parse('2026-03-10 12:00:00', 'Asia/Gaza'));

        $this->member = Member::factory()->create();
        $this->old = Subscription::factory()->cancelled()->create(['member_id' => $this->member->id]);
        $this->current = Subscription::factory()->create(['member_id' => $this->member->id]);
    }

    public function test_a_payment_returns_the_payment(): void
    {
        $this->debt($this->current, '2026-01-15');

        $response = $this->pay($this->current, 300)->assertCreated();

        $payment = Payment::sole();

        $response->assertExactJson(['data' => [
            'id' => $payment->id,
            'subscription_id' => $this->current->id,
            'amount' => 300,
            'currency' => 'USD',
            'created_at' => $payment->created_at->toJSON(),
            'updated_at' => $payment->updated_at->toJSON(),
        ]]);
    }

    public function test_debts_are_paid_by_due_date_then_id_across_subscriptions(): void
    {
        $latest = $this->debt($this->current, '2026-02-15');
        $tiedFirst = $this->debt($this->current, '2026-01-15');
        $tiedSecond = $this->debt($this->old, '2026-01-15');
        $oldest = $this->debt($this->old, '2025-12-15');
        $other = Debt::factory()->create(['period_start' => '2025-01-15']);

        $this->pay($this->current, 1200)->assertCreated();

        $this->assertOwed($oldest, 0, 'paid');
        $this->assertOwed($tiedFirst, 0, 'paid');
        $this->assertOwed($tiedSecond, 300, 'unpaid');
        $this->assertOwed($latest, 500, 'unpaid');
        $this->assertOwed($other, 500, 'unpaid');
    }

    #[TestWith([1, 499, 'unpaid'])]
    #[TestWith([500, 0, 'paid'])]
    public function test_a_payment_through_a_cancelled_subscription_is_applied(int $amount, int $owed, string $status): void
    {
        $debt = $this->debt($this->old, '2026-01-15');

        $this->pay($this->old, $amount)->assertCreated();

        $this->assertOwed($debt, $owed, $status);
        $this->assertSame('cancelled', $this->old->refresh()->status);
    }

    public function test_a_payment_is_accepted_while_frozen_and_the_subscription_stays_frozen(): void
    {
        $this->current->update(['status' => 'frozen']);
        $debt = $this->debt($this->current, '2026-01-15');

        $this->pay($this->current, 500)->assertCreated();

        $this->assertOwed($debt, 0, 'paid');
        $this->assertSame('frozen', $this->current->refresh()->status);
    }

    public function test_only_a_payment_that_clears_everything_moves_the_billing_floor(): void
    {
        $this->debt($this->old, '2025-12-15');
        $this->debt($this->current, '2026-01-15');
        $updatedAt = $this->current->updated_at->toJSON();
        $this->travel(1)->hours();

        $this->pay($this->current, 999)->assertCreated();

        $this->assertSame('2026-01-15', $this->current->refresh()->billable_from->toDateString());

        $this->pay($this->current, 1)->assertCreated();

        $this->assertSame('2026-03-11', $this->current->refresh()->billable_from->toDateString());
        $this->assertSame($updatedAt, $this->current->updated_at->toJSON());
    }

    #[TestWith(['{"amount":0}'])]
    #[TestWith(['{"amount":-1}'])]
    #[TestWith(['{"amount":501}'])]
    #[TestWith(['{"amount":"100"}'])]
    #[TestWith(['{"amount":100.0}'])]
    #[TestWith(['{"amount":1.5}'])]
    #[TestWith(['{"amount":100000000000000000000}'])]
    #[TestWith(['{"amount":null}'])]
    #[TestWith(['{}'])]
    public function test_an_invalid_amount_writes_nothing(string $body): void
    {
        $this->debt($this->current, '2026-01-15');

        $this->assertRejected($body);
    }

    public function test_a_payment_is_rejected_when_nothing_is_unpaid(): void
    {
        Debt::factory()->paid()->create(['subscription_id' => $this->current->id]);

        $this->assertRejected('{"amount":1}');
    }

    public function test_form_data_accepts_a_digit_string(): void
    {
        $this->debt($this->current, '2026-01-15');

        $this->post("/api/subscriptions/{$this->current->id}/payments", ['amount' => '200'], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.amount', 200);
    }

    private function assertRejected(string $body): void
    {
        $before = $this->stored();

        $this->call(
            'POST',
            "/api/subscriptions/{$this->current->id}/payments",
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            content: $body,
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('amount');

        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('payment_allocations', 0);
        $this->assertSame($before, $this->stored());
    }

    private function stored(): string
    {
        return DB::table('subscriptions')->orderBy('id')->get()->toJson().DB::table('debts')->orderBy('id')->get()->toJson();
    }

    private function pay(Subscription $subscription, int $amount): TestResponse
    {
        return $this->postJson("/api/subscriptions/{$subscription->id}/payments", ['amount' => $amount]);
    }

    private function debt(Subscription $subscription, string $periodStart): Debt
    {
        return Debt::factory()->create(['subscription_id' => $subscription->id, 'period_start' => $periodStart]);
    }

    private function assertOwed(Debt $debt, int $owed, string $status): void
    {
        $debt->refresh();

        $this->assertSame($owed, $debt->amount_owed);
        $this->assertSame($status, $debt->status);
    }
}
