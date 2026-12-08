<?php

namespace Tests\Feature\Plans;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PlanAuthTest extends TestCase
{
    use RefreshDatabase;

    private const INPUT = ['name' => 'Monthly', 'price' => 500, 'billing_interval_months' => 1];

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function planRoutes(): array
    {
        return [
            'create' => ['POST', '/api/plans', 201],
            'list' => ['GET', '/api/plans', 200],
            'show' => ['GET', '/api/plans/{id}', 200],
            'update' => ['PATCH', '/api/plans/{id}', 200],
            'deactivate' => ['POST', '/api/plans/{id}/deactivate', 200],
            'reactivate' => ['POST', '/api/plans/{id}/reactivate', 200],
        ];
    }

    #[DataProvider('planRoutes')]
    public function test_a_request_without_a_token_is_unauthenticated(string $method, string $uri, int $allowedStatus): void
    {
        $this->assertUnauthenticatedAndUnchanged($method, $uri);
    }

    #[DataProvider('planRoutes')]
    public function test_a_request_with_an_invalid_token_is_unauthenticated(string $method, string $uri, int $allowedStatus): void
    {
        $this->withToken('not-a-real-token');

        $this->assertUnauthenticatedAndUnchanged($method, $uri);
    }

    #[DataProvider('planRoutes')]
    public function test_a_request_with_the_token_of_any_user_is_allowed(string $method, string $uri, int $status): void
    {
        $plan = Plan::factory()->create();
        $token = User::factory()->create()->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->json($method, str_replace('{id}', (string) $plan->id, $uri), self::INPUT)
            ->assertStatus($status);
    }

    /**
     * Send the request with and without a JSON Accept header.
     */
    private function assertUnauthenticatedAndUnchanged(string $method, string $uri): void
    {
        $plan = Plan::factory()->create();
        $uri = str_replace('{id}', (string) $plan->id, $uri);
        $before = DB::table('plans')->get()->toJson();

        $responses = [
            $this->json($method, $uri, self::INPUT),
            $this->call($method, $uri, self::INPUT, server: $this->transformHeadersToServerVars($this->defaultHeaders)),
        ];

        foreach ($responses as $response) {
            $response->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);
        }

        $this->assertSame($before, DB::table('plans')->get()->toJson());
    }
}
