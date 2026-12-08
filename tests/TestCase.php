<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        $database = config('database.connections.pgsql.database');

        if ($database !== 'workspace_subscriptions_test') {
            throw new RuntimeException("Refusing to run tests: database must be workspace_subscriptions_test, got {$database}.");
        }

        return $app;
    }
}
