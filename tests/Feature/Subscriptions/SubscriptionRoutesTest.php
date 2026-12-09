<?php

namespace Tests\Feature\Subscriptions;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SubscriptionRoutesTest extends TestCase
{
    public function test_no_route_updates_or_deletes_a_subscription_debt_or_payment(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => preg_match('/subscription|debt|payment/', $route->uri()))
            ->map(fn ($route) => $route->methods()[0].' '.$route->uri())
            ->values()
            ->all();

        $this->assertEqualsCanonicalizing([
            'GET api/subscriptions',
            'POST api/subscriptions',
            'GET api/subscriptions/{subscription}',
            'POST api/subscriptions/{subscription}/freeze',
            'POST api/subscriptions/{subscription}/resume',
            'POST api/subscriptions/{subscription}/cancel',
            'POST api/subscriptions/{subscription}/payments',
            'GET api/members/{member}/debts',
        ], $routes);
    }
}
