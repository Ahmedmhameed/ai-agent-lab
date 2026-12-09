<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ListSubscriptionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_list_returns_all_states_in_pages_of_15_ordered_by_id(): void
    {
        Subscription::factory()->count(6)->create();
        Subscription::factory()->frozen()->count(6)->create();
        Subscription::factory()->cancelled()->count(5)->create();
        $ids = Subscription::query()->orderBy('id')->pluck('id')->all();

        $first = $this->getJson('/api/subscriptions?per_page=100')
            ->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta'])
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 17);
        $second = $this->getJson('/api/subscriptions?page=2')->assertOk();

        $this->assertSame(array_slice($ids, 0, 15), $first->json('data.*.id'));
        $this->assertSame(array_slice($ids, 15), $second->json('data.*.id'));
        $this->assertEqualsCanonicalizing(
            ['active', 'frozen', 'cancelled'],
            array_values(array_unique([...$first->json('data.*.status'), ...$second->json('data.*.status')])),
        );
        $this->assertSame(
            ['id', 'member_id', 'plan_id', 'start_date', 'price', 'currency', 'billing_interval_months', 'status', 'created_at', 'updated_at'],
            array_keys($first->json('data.0')),
        );
    }
}
