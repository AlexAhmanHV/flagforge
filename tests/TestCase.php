<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // A leaked DB_URL once silently redirected the "sqlite" test
        // connection to production Postgres, so every test run migrated
        // and refreshed the real database. Fail loudly if that ever
        // happens again instead of quietly wiping real data.
        $driver = DB::connection()->getDriverName();
        if ($driver !== 'sqlite') {
            throw new RuntimeException(
                "Refusing to run tests: DB connection driver is [{$driver}], expected [sqlite]. ".
                'Check phpunit.xml for a leaked DB_URL/DB_CONNECTION override.'
            );
        }
    }
}
