<?php

namespace Tests\Feature\Plans;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ListPlansTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_it_lists_all_plans_ordered_by_id(): void
    {
        $first = Plan::factory()->create(['name' => 'Zulu']);
        $second = Plan::factory()->inactive()->create(['name' => 'Alpha']);

        // Updating the first row moves it, so an unordered query would be likely to return it last.
        $first->update(['price' => 1]);

        $response = $this->getJson('/api/plans')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'name', 'description', 'price', 'currency', 'billing_interval_months', 'status', 'created_at', 'updated_at']],
                'links',
                'meta',
            ]);

        $this->assertSame([$first->id, $second->id], $response->json('data.*.id'));
    }

    public function test_a_page_holds_15_plans_whatever_the_caller_asks_for(): void
    {
        Plan::factory()->count(16)->create();

        $this->getJson('/api/plans?per_page=100')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 16);

        $this->getJson('/api/plans?page=2')->assertOk()->assertJsonCount(1, 'data');
    }

    #[TestWith(['active'])]
    #[TestWith(['inactive'])]
    public function test_the_status_filter_returns_only_that_status_and_stays_in_the_links(string $status): void
    {
        Plan::factory()->count(16)->create(['status' => $status]);
        Plan::factory()->create(['status' => $status === 'active' ? 'inactive' : 'active']);

        $response = $this->getJson("/api/plans?status={$status}")
            ->assertOk()
            ->assertJsonPath('meta.total', 16);

        $this->assertSame([$status], array_values(array_unique($response->json('data.*.status'))));
        $this->assertStringContainsString("status={$status}", $response->json('links.next'));
    }

    #[TestWith(['status=frozen'])]
    #[TestWith(['status=ACTIVE'])]
    #[TestWith(['status='])]
    #[TestWith(['status=%20active'])]
    #[TestWith(['status[]=active'])]
    public function test_any_other_status_filter_is_a_validation_error(string $query): void
    {
        $this->getJson("/api/plans?{$query}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }
}
