<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\Member;
use App\Models\Subscription;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SubscriptionConstraintsTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([['price' => 0]])]
    #[TestWith([['price' => 10_000_001]])]
    #[TestWith([['billing_interval_months' => 0]])]
    #[TestWith([['billing_interval_months' => 13]])]
    #[TestWith([['status' => 'expired']])]
    #[TestWith([['member_id' => 999_999]])]
    #[TestWith([['plan_id' => 999_999]])]
    public function test_an_invalid_subscription_is_rejected(array $attributes): void
    {
        $this->expectException(QueryException::class);

        Subscription::factory()->create($attributes);
    }

    #[TestWith(['active'])]
    #[TestWith(['frozen'])]
    public function test_a_member_cannot_have_two_current_subscriptions(string $status): void
    {
        $subscription = Subscription::factory()->create(['status' => $status]);

        $this->expectException(QueryException::class);

        Subscription::factory()->create(['member_id' => $subscription->member_id]);
    }

    public function test_cancelled_subscriptions_do_not_count_towards_the_limit(): void
    {
        $member = Member::factory()->create();
        Subscription::factory()->cancelled()->count(2)->create(['member_id' => $member->id]);
        Subscription::factory()->create(['member_id' => $member->id]);

        $this->assertDatabaseCount('subscriptions', 3);
    }

    #[TestWith([['amount' => 0, 'amount_owed' => 0, 'status' => 'paid']])]
    #[TestWith([['amount_owed' => 501]])]
    #[TestWith([['amount_owed' => -1]])]
    #[TestWith([['amount_owed' => 0]])]
    #[TestWith([['status' => 'paid']])]
    #[TestWith([['status' => 'void']])]
    #[TestWith([['due_date' => '2026-01-16']])]
    #[TestWith([['period_end' => '2026-01-15']])]
    public function test_an_invalid_debt_is_rejected(array $attributes): void
    {
        $this->expectException(QueryException::class);

        Debt::factory()->create($attributes);
    }

    public function test_a_period_cannot_be_billed_twice(): void
    {
        $debt = Debt::factory()->create();

        $this->expectException(QueryException::class);

        Debt::factory()->create(['subscription_id' => $debt->subscription_id]);
    }

    public function test_a_debt_must_belong_to_the_member_of_its_subscription(): void
    {
        $other = Member::factory()->create();

        $this->expectException(QueryException::class);

        Debt::factory()->create(['member_id' => $other->id]);
    }

    #[TestWith([0])]
    #[TestWith([-1])]
    public function test_a_payment_must_be_at_least_one_cent(int $amount): void
    {
        $subscription = Subscription::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('payments')->insert(['subscription_id' => $subscription->id, 'amount' => $amount]);
    }

    public function test_a_payment_for_an_unknown_subscription_is_rejected(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('payments_subscription_id_foreign');

        DB::table('payments')->insert(['subscription_id' => 999_999, 'amount' => 100]);
    }

    public function test_a_subscription_with_a_debt_cannot_be_deleted(): void
    {
        $debt = Debt::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('subscriptions')->where('id', $debt->subscription_id)->delete();
    }
}
