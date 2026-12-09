<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CreateSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());

        // 10 March at 00:30 in Asia/Gaza, while it is still 9 March in UTC.
        $this->travelTo(CarbonImmutable::parse('2026-03-09 22:30:00', 'UTC'));

        $this->member = Member::factory()->create();
        $this->plan = Plan::factory()->create(['price' => 1500, 'billing_interval_months' => 3]);
    }

    #[TestWith(['2026-03-10', '2026-06-10'])]
    #[TestWith(['2025-11-30', '2026-02-28'])]
    public function test_create_adds_an_active_subscription_and_its_first_debt(string $start, string $end): void
    {
        $response = $this->postJson('/api/subscriptions', $this->input(['start_date' => $start]))->assertCreated();

        $subscription = Subscription::sole();

        $response->assertExactJson(['data' => [
            'id' => $subscription->id,
            'member_id' => $this->member->id,
            'plan_id' => $this->plan->id,
            'start_date' => $start,
            'price' => 1500,
            'currency' => 'USD',
            'billing_interval_months' => 3,
            'status' => 'active',
            'created_at' => $subscription->created_at->toJSON(),
            'updated_at' => $subscription->updated_at->toJSON(),
        ]]);
        // Created after 00:05, so only periods from tomorrow are left to the billing run.
        $this->assertSame('2026-03-11', $subscription->billable_from->toDateString());

        $debt = Debt::sole();

        $this->assertSame($subscription->id, $debt->subscription_id);
        $this->assertSame($this->member->id, $debt->member_id);
        $this->assertSame(1500, $debt->amount);
        $this->assertSame(1500, $debt->amount_owed);
        $this->assertSame('unpaid', $debt->status);
        $this->assertSame($start, $debt->due_date->toDateString());
        $this->assertSame($start, $debt->period_start->toDateString());
        $this->assertSame($end, $debt->period_end->toDateString());
    }

    public function test_the_earliest_start_date_is_accepted_and_billed(): void
    {
        $this->postJson('/api/subscriptions', $this->input(['start_date' => '0001-01-01']))
            ->assertCreated()
            ->assertJsonPath('data.start_date', '0001-01-01');

        $this->assertSame('0001-01-01', DB::table('subscriptions')->value('start_date'));

        $debt = Debt::sole();

        $this->assertSame(Subscription::sole()->id, $debt->subscription_id);
        $this->assertSame('0001-01-01', $debt->period_start->toDateString());
        $this->assertSame('0001-04-01', $debt->period_end->toDateString());
        $this->assertSame(1500, $debt->amount_owed);
    }

    public function test_a_member_with_unpaid_debts_can_subscribe_again(): void
    {
        $old = Subscription::factory()->cancelled()->create(['member_id' => $this->member->id]);
        Debt::factory()->create(['subscription_id' => $old->id]);

        $this->postJson('/api/subscriptions', $this->input())->assertCreated();

        $this->assertDatabaseCount('subscriptions', 2);
        $this->assertDatabaseCount('debts', 2);
    }

    public function test_form_data_accepts_digit_strings_and_spaces_around_the_date(): void
    {
        $this->post('/api/subscriptions', [
            'member_id' => (string) $this->member->id,
            'plan_id' => (string) $this->plan->id,
            'start_date' => ' 2026-03-01 ',
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame('2026-03-01', Subscription::sole()->start_date->toDateString());
    }

    #[TestWith(['member_id'])]
    #[TestWith(['plan_id'])]
    #[TestWith(['start_date'])]
    public function test_a_missing_field_is_rejected(string $field): void
    {
        $input = $this->input();
        unset($input[$field]);

        $this->assertRejected($input, $field);
    }

    #[TestWith(['member_id', 999_999])]
    #[TestWith(['plan_id', 999_999])]
    #[TestWith(['member_id', '1'])]
    #[TestWith(['plan_id', 1.5])]
    #[TestWith(['start_date', '2026-03-11'])]
    #[TestWith(['start_date', '10-03-2026'])]
    #[TestWith(['start_date', '2026-3-1'])]
    #[TestWith(['start_date', '2026-02-30'])]
    #[TestWith(['start_date', '0000-01-01'])]
    #[TestWith(['status', 'active'])]
    #[TestWith(['price', 1500])]
    #[TestWith(['currency', 'USD'])]
    #[TestWith(['billing_interval_months', 3])]
    #[TestWith(['status', null])]
    public function test_an_invalid_field_is_rejected(string $field, mixed $value): void
    {
        $this->assertRejected($this->input([$field => $value]), $field);
    }

    public function test_an_inactive_member_is_rejected(): void
    {
        $this->assertRejected($this->input(['member_id' => Member::factory()->inactive()->create()->id]), 'member_id');
    }

    public function test_an_inactive_plan_is_rejected(): void
    {
        $this->assertRejected($this->input(['plan_id' => Plan::factory()->inactive()->create()->id]), 'plan_id');
    }

    #[TestWith(['members', 'member_id'])]
    #[TestWith(['plans', 'plan_id'])]
    public function test_a_record_deactivated_after_validation_is_rejected_under_the_lock(string $table, string $field): void
    {
        Event::listen(TransactionBeginning::class, fn () => DB::table($table)->update(['status' => 'inactive']));

        $this->assertRejected($this->input(), $field);
    }

    #[TestWith(['active'])]
    #[TestWith(['frozen'])]
    public function test_a_member_with_a_current_subscription_gets_a_conflict(string $status): void
    {
        config(['app.debug' => true]);
        Subscription::factory()->create(['member_id' => $this->member->id, 'status' => $status]);

        $this->postJson('/api/subscriptions', $this->input())
            ->assertConflict()
            ->assertExactJson(['message' => 'The member already has an active or frozen subscription.']);

        $this->assertDatabaseCount('subscriptions', 1);
        $this->assertDatabaseCount('debts', 0);
    }

    public function test_a_subscription_added_concurrently_gives_a_conflict(): void
    {
        config(['app.debug' => true]);

        // Stands in for a create that commits between the check and the insert.
        Subscription::creating(function (Subscription $subscription): void {
            DB::table('subscriptions')->insert($subscription->getAttributes());
        });

        $this->postJson('/api/subscriptions', $this->input())
            ->assertConflict()
            ->assertExactJson(['message' => 'The member already has an active or frozen subscription.']);

        $this->assertDatabaseCount('debts', 0);
    }

    public function test_a_unique_violation_other_than_the_members_is_not_a_conflict(): void
    {
        config(['app.debug' => false]);
        Exceptions::fake();
        $existing = Subscription::factory()->cancelled()->create();

        // Reusing an ID breaks the primary key, not the one current subscription per member.
        Subscription::creating(function (Subscription $subscription) use ($existing): void {
            $subscription->id = $existing->id;
        });

        $this->postJson('/api/subscriptions', $this->input())
            ->assertInternalServerError()
            ->assertExactJson(['message' => 'Server Error']);

        Exceptions::assertReported(
            fn (UniqueConstraintViolationException $exception) => str_contains($exception->getMessage(), 'subscriptions_pkey'),
        );
        $this->assertDatabaseCount('subscriptions', 1);
        $this->assertDatabaseCount('debts', 0);
    }

    private function assertRejected(array $input, string $field): void
    {
        $this->postJson('/api/subscriptions', $input)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('subscriptions', 0);
        $this->assertDatabaseCount('debts', 0);
    }

    private function input(array $overrides = []): array
    {
        return [
            'member_id' => $this->member->id,
            'plan_id' => $this->plan->id,
            'start_date' => '2026-03-10',
            ...$overrides,
        ];
    }
}
