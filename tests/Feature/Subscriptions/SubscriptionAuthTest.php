<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SubscriptionAuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string, string, int}>
     */
    public static function subscriptionRoutes(): array
    {
        return [
            'create' => ['POST', '/api/subscriptions', 'active', 201],
            'list' => ['GET', '/api/subscriptions', 'active', 200],
            'show' => ['GET', '/api/subscriptions/{subscription}', 'active', 200],
            'freeze' => ['POST', '/api/subscriptions/{subscription}/freeze', 'active', 200],
            'resume' => ['POST', '/api/subscriptions/{subscription}/resume', 'frozen', 200],
            'cancel' => ['POST', '/api/subscriptions/{subscription}/cancel', 'active', 200],
            'payment' => ['POST', '/api/subscriptions/{subscription}/payments', 'active', 201],
            'member debts' => ['GET', '/api/members/{member}/debts', 'active', 200],
        ];
    }

    #[DataProvider('subscriptionRoutes')]
    public function test_a_request_without_a_token_is_unauthenticated(string $method, string $uri, string $state, int $allowedStatus): void
    {
        $this->assertUnauthenticatedAndUnchanged($method, $uri, $state);
    }

    #[DataProvider('subscriptionRoutes')]
    public function test_a_request_with_an_invalid_token_is_unauthenticated(string $method, string $uri, string $state, int $allowedStatus): void
    {
        $this->withToken('not-a-real-token');

        $this->assertUnauthenticatedAndUnchanged($method, $uri, $state);
    }

    #[DataProvider('subscriptionRoutes')]
    public function test_a_request_with_the_token_of_any_user_is_allowed(string $method, string $uri, string $state, int $status): void
    {
        [$uri, $input] = $this->prepare($method, $uri, $state);
        $token = User::factory()->create()->createToken('test')->plainTextToken;

        $this->withToken($token)->json($method, $uri, $input)->assertStatus($status);
    }

    /**
     * Send the request with and without a JSON Accept header.
     */
    private function assertUnauthenticatedAndUnchanged(string $method, string $uri, string $state): void
    {
        [$uri, $input] = $this->prepare($method, $uri, $state);
        $before = $this->stored();

        $responses = [
            $this->json($method, $uri, $input),
            $this->call($method, $uri, $input, server: $this->transformHeadersToServerVars($this->defaultHeaders)),
        ];

        foreach ($responses as $response) {
            $response->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);
        }

        $this->assertSame($before, $this->stored());
    }

    /**
     * Create the records that would let the request succeed.
     *
     * @return array{string, array<string, mixed>}
     */
    private function prepare(string $method, string $uri, string $state): array
    {
        $subscription = Subscription::factory()->create(['status' => $state]);
        Debt::factory()->create(['subscription_id' => $subscription->id]);

        $input = match (true) {
            $method === 'POST' && $uri === '/api/subscriptions' => [
                'member_id' => Member::factory()->create()->id,
                'plan_id' => Plan::factory()->create()->id,
                'start_date' => '2026-01-15',
            ],
            str_ends_with($uri, '/payments') => ['amount' => 100],
            default => [],
        };

        return [
            str_replace(['{subscription}', '{member}'], [$subscription->id, $subscription->member_id], $uri),
            $input,
        ];
    }

    private function stored(): string
    {
        return collect(['subscriptions', 'debts', 'payments', 'payment_allocations'])
            ->map(fn (string $table) => DB::table($table)->orderBy('id')->get()->toJson())
            ->implode('');
    }
}
