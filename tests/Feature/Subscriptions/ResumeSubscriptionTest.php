<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ResumeSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_a_frozen_subscription_is_resumed(bool $withDebt): void
    {
        $subscription = Subscription::factory()->frozen()->create(['start_date' => '2026-01-31']);

        if ($withDebt) {
            Debt::factory()->create(['subscription_id' => $subscription->id, 'period_start' => '2026-01-31']);
        }

        $debts = DB::table('debts')->get()->toJson();
        $this->travelTo(CarbonImmutable::parse('2026-04-10 12:00:00', 'Asia/Gaza'));

        $this->postJson("/api/subscriptions/{$subscription->id}/resume")
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.start_date', '2026-01-31');

        $subscription->refresh();

        $this->assertSame('active', $subscription->status);
        $this->assertSame('2026-04-11', $subscription->billable_from->toDateString());
        // The billing day is still the 31st.
        $this->assertSame('2026-05-31', $subscription->periodStart(4)->toDateString());
        $this->assertSame($debts, DB::table('debts')->get()->toJson());
    }

    #[TestWith(['active'])]
    #[TestWith(['cancelled'])]
    public function test_a_subscription_that_is_not_frozen_cannot_be_resumed(string $status): void
    {
        config(['app.debug' => true]);
        $subscription = Subscription::factory()->create(['status' => $status]);
        Debt::factory()->create(['subscription_id' => $subscription->id]);
        $before = $this->stored();

        $this->travel(1)->minutes();

        $this->postJson("/api/subscriptions/{$subscription->id}/resume")
            ->assertConflict()
            ->assertExactJson(['message' => 'Only a frozen subscription can be resumed.']);

        $this->assertSame($before, $this->stored());
    }

    private function stored(): string
    {
        return DB::table('subscriptions')->get()->toJson().DB::table('debts')->get()->toJson();
    }
}
