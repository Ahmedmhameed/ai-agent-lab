<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\Member;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class MemberDebtsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    #[TestWith(['active'])]
    #[TestWith(['inactive'])]
    public function test_only_the_debts_of_the_member_are_listed(string $memberStatus): void
    {
        $member = Member::factory()->create(['status' => $memberStatus]);
        $old = Subscription::factory()->cancelled()->create(['member_id' => $member->id]);
        $current = Subscription::factory()->create(['member_id' => $member->id]);
        $paid = Debt::factory()->paid()->create(['subscription_id' => $old->id]);
        $unpaid = Debt::factory()->create(['subscription_id' => $current->id, 'amount_owed' => 200, 'period_start' => '2026-02-15']);
        Debt::factory()->create();

        $response = $this->getJson("/api/members/{$member->id}/debts")->assertOk();

        $this->assertSame([$paid->id, $unpaid->id], $response->json('data.*.id'));
        $this->assertSame([
            'id' => $unpaid->id,
            'member_id' => $member->id,
            'subscription_id' => $current->id,
            'amount' => 500,
            'currency' => 'USD',
            'amount_owed' => 200,
            'due_date' => '2026-02-15',
            'period_start' => '2026-02-15',
            'period_end' => '2026-03-15',
            'status' => 'unpaid',
            'created_at' => $unpaid->created_at->toJSON(),
            'updated_at' => $unpaid->updated_at->toJSON(),
        ], $response->json('data.1'));
        $this->assertSame(0, $response->json('data.0.amount_owed'));
        $this->assertSame('paid', $response->json('data.0.status'));
    }

    public function test_debts_are_listed_in_pages_of_15_ordered_by_id(): void
    {
        $subscription = Subscription::factory()->create();

        foreach (range(1, 16) as $month) {
            Debt::factory()->create([
                'subscription_id' => $subscription->id,
                // Later periods get lower IDs, so the order shown is by ID and not by date.
                'period_start' => now()->setDate(2026, 1, 15)->subMonths($month)->toDateString(),
            ]);
        }

        $ids = Debt::query()->orderBy('id')->pluck('id')->all();
        $url = "/api/members/{$subscription->member_id}/debts";

        $first = $this->getJson("{$url}?per_page=100")->assertOk()->assertJsonPath('meta.per_page', 15);
        $second = $this->getJson("{$url}?page=2")->assertOk();

        $this->assertSame(array_slice($ids, 0, 15), $first->json('data.*.id'));
        $this->assertSame(array_slice($ids, 15), $second->json('data.*.id'));
    }
}
