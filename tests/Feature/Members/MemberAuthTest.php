<?php

namespace Tests\Feature\Members;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MemberAuthTest extends TestCase
{
    use RefreshDatabase;

    private const INPUT = ['name' => 'Sara Ali', 'email' => 'sara@example.com'];

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function memberRoutes(): array
    {
        return [
            'create' => ['POST', '/api/members', 201],
            'list' => ['GET', '/api/members', 200],
            'show' => ['GET', '/api/members/{id}', 200],
            'update' => ['PATCH', '/api/members/{id}', 200],
            'deactivate' => ['POST', '/api/members/{id}/deactivate', 200],
        ];
    }

    #[DataProvider('memberRoutes')]
    public function test_a_request_without_a_token_is_unauthenticated(string $method, string $uri, int $allowedStatus): void
    {
        $this->assertUnauthenticatedAndUnchanged($method, $uri);
    }

    #[DataProvider('memberRoutes')]
    public function test_a_request_with_an_invalid_token_is_unauthenticated(string $method, string $uri, int $allowedStatus): void
    {
        $this->withToken('not-a-real-token');

        $this->assertUnauthenticatedAndUnchanged($method, $uri);
    }

    #[DataProvider('memberRoutes')]
    public function test_a_request_with_the_token_of_any_user_is_allowed(string $method, string $uri, int $status): void
    {
        $member = Member::factory()->create();
        $token = User::factory()->create()->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->json($method, str_replace('{id}', (string) $member->id, $uri), self::INPUT)
            ->assertStatus($status);
    }

    /**
     * Send the request with and without a JSON Accept header.
     */
    private function assertUnauthenticatedAndUnchanged(string $method, string $uri): void
    {
        $member = Member::factory()->create();
        $uri = str_replace('{id}', (string) $member->id, $uri);
        $before = DB::table('members')->get()->toJson();

        $responses = [
            $this->json($method, $uri, self::INPUT),
            $this->call($method, $uri, self::INPUT, server: $this->transformHeadersToServerVars($this->defaultHeaders)),
        ];

        foreach ($responses as $response) {
            $response->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);
        }

        $this->assertSame($before, DB::table('members')->get()->toJson());
    }
}
