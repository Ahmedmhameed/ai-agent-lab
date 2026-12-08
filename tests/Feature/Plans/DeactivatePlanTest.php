<?php

namespace Tests\Feature\Plans;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeactivatePlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_an_active_plan_becomes_inactive(): void
    {
        $plan = Plan::factory()->create();

        $this->postJson("/api/plans/{$plan->id}/deactivate")
            ->assertOk()
            ->assertJsonPath('data.id', $plan->id)
            ->assertJsonPath('data.status', 'inactive')
            ->assertJsonPath('data.currency', 'USD');

        $this->assertSame('inactive', $plan->refresh()->status);
        $this->assertDatabaseCount('plans', 1);
    }

    public function test_repeating_it_changes_nothing(): void
    {
        $this->freezeSecond();
        $plan = Plan::factory()->inactive()->create();
        $before = DB::table('plans')->get()->toJson();
        $this->travel(1)->minutes();

        $this->postJson("/api/plans/{$plan->id}/deactivate")
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive');

        $this->assertSame($before, DB::table('plans')->get()->toJson());
    }
}
