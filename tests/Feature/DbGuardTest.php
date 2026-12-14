<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The suite must never be able to reach a real database.
 *
 * Ten Feature tests use RefreshDatabase, which runs `migrate:fresh`. For a
 * while `phpunit.xml` had its sqlite lines commented out, so that command
 * would have dropped and rebuilt `tetramns_db` — the live working database —
 * the moment anyone ran the suite.
 *
 * This test fails before any of that can happen if the connection is ever
 * pointed somewhere real again.
 */
class DbGuardTest extends TestCase
{
    public function test_tests_never_point_at_the_live_database(): void
    {
        $connection = config('database.default');

        $this->assertSame('sqlite', $connection, 'The test suite must run on sqlite, never on the MySQL working database.');
        $this->assertSame(
            ':memory:',
            config('database.connections.sqlite.database'),
            'The test sqlite database must be in memory, so nothing is written to disk.'
        );
    }
}
