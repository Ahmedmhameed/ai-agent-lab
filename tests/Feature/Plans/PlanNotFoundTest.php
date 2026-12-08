<?php

namespace Tests\Feature\Plans;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PlanNotFoundTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['GET', ''])]
    #[TestWith(['PATCH', ''])]
    #[TestWith(['POST', '/deactivate'])]
    #[TestWith(['POST', '/reactivate'])]
    public function test_an_unknown_plan_is_not_found_and_nothing_changes(string $method, string $suffix): void
    {
        Sanctum::actingAs(User::factory()->create());
        $plan = Plan::factory()->create();
        $before = DB::table('plans')->get()->toJson();
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];

        foreach ([(string) ($plan->id + 1), 'abc', '99999999999999999999'] as $id) {
            // A valid body, and a malformed one, which must not turn the 404 into a 422.
            foreach (['{"name":"New Name"}', '{"name":'] as $body) {
                $this->call($method, "/api/plans/{$id}{$suffix}", server: $server, content: $body)
                    ->assertNotFound()
                    ->assertJsonStructure(['message']);
            }
        }

        $this->assertSame($before, DB::table('plans')->get()->toJson());
    }
}
