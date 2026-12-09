<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SubscriptionNotFoundTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['GET', '/api/subscriptions/{id}'])]
    #[TestWith(['POST', '/api/subscriptions/{id}/freeze'])]
    #[TestWith(['POST', '/api/subscriptions/{id}/resume'])]
    #[TestWith(['POST', '/api/subscriptions/{id}/cancel'])]
    #[TestWith(['POST', '/api/subscriptions/{id}/payments'])]
    #[TestWith(['GET', '/api/members/{id}/debts'])]
    public function test_an_unknown_record_is_not_found_and_nothing_changes(string $method, string $uri): void
    {
        Sanctum::actingAs(User::factory()->create());
        $debt = Debt::factory()->create();
        $known = str_contains($uri, 'members') ? $debt->member_id : $debt->subscription_id;
        $before = $this->stored();
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];

        foreach ([(string) ($known + 1), 'abc', '99999999999999999999'] as $id) {
            // A valid body, and a malformed one, which must not turn the 404 into a 422.
            foreach (['{"amount":100}', '{"amount":'] as $body) {
                $this->call($method, str_replace('{id}', $id, $uri), server: $server, content: $body)
                    ->assertNotFound()
                    ->assertJsonStructure(['message']);
            }
        }

        $this->assertSame($before, $this->stored());
    }

    private function stored(): string
    {
        return DB::table('subscriptions')->get()->toJson()
            .DB::table('debts')->get()->toJson()
            .DB::table('payments')->get()->toJson();
    }
}
