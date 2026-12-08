<?php

namespace Tests\Feature\Members;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;

class MemberRoutesTest extends TestCase
{
    public function test_no_route_deletes_a_member(): void
    {
        $routes = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => str_starts_with($route->uri(), 'api/members'));

        $this->assertNotEmpty($routes);
        $this->assertNotContains('DELETE', $routes->flatMap(fn (Route $route) => $route->methods())->all());
    }
}
