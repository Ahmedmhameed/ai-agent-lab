<?php

namespace Tests\Feature\Plans;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlanRoutesTest extends TestCase
{
    public function test_no_route_removes_a_plan(): void
    {
        $planRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => Str::startsWith($route->uri(), 'api/plans'));

        $this->assertCount(6, $planRoutes);
        $this->assertFalse($planRoutes->contains(fn ($route) => in_array('DELETE', $route->methods(), true)));
    }
}
