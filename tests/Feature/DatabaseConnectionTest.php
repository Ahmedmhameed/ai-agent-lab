<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseConnectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_tests_run_against_the_migrated_postgresql_test_database(): void
    {
        $this->assertSame('pgsql', DB::getDefaultConnection());
        $this->assertSame('workspace_subscriptions_test', DB::connection()->getDatabaseName());
        $this->assertTrue(Schema::hasTable('users'));
    }
}
