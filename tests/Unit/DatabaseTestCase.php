<?php

namespace Tests\Unit;

use Tests\Support\CreatesLegacySchema;
use Tests\TestCase;

/**
 * Base class for unit tests that need the database.
 *
 * phpunit.xml forces DB_CONNECTION=sqlite and DB_DATABASE=:memory: in both
 * <env> and <server>, so Docker's mysql settings cannot leak into tests.
 * Each test gets a fresh empty in-memory database. This class fills that
 * database with the legacy tables before the test body runs.
 *
 * Use Tests\TestCase instead when the test never queries MySQL/SQLite
 * (hashing, enums, in-memory model helpers).
 */
abstract class DatabaseTestCase extends TestCase
{
    use CreatesLegacySchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacySchema();
    }
}
