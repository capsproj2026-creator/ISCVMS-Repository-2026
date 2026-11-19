<?php
/*
|
|
| How to follow this file
| Class: Tests\Unit\DatabaseUnavailableTest.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace Tests\Unit;

use App\Support\DatabaseUnavailable;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class DatabaseUnavailableTest extends TestCase
{
    /**
     * Class: Tests\Unit\DatabaseUnavailableTest test_matches_mongo_connection_timeout_messages —
     * Test matches mongo connection timeout messages.
     *
     * test_matches_mongo_connection_timeout_messages — Test matches mongo connection timeout
     * messages.
     */
    public function test_matches_mongo_connection_timeout_messages(): void
    {
        $e = new RuntimeException(
            'No suitable servers found (`serverSelectionTryOnce` set): [connection refused calling hello on 127.0.0.1:27017]'
        );

        $this->assertTrue(DatabaseUnavailable::matches($e));
    }

    /**
     * Class: Tests\Unit\DatabaseUnavailableTest.
     *
     * test_matches_nested_previous_exception — Test matches nested previous exception.
     * matches nested previous exception.
     *
     */
    public function test_matches_nested_previous_exception(): void
    {
        $inner = new RuntimeException('Failed to connect: connection timed out');
        $outer = new RuntimeException('Query failed', 0, $inner);

        $this->assertTrue(DatabaseUnavailable::matches($outer));
    }

    /**
     * Class: Tests\Unit\DatabaseUnavailableTest.
     *
     * test_ignores_unrelated_exceptions — Test ignores unrelated exceptions.
     * unrelated exceptions.
     *
     */
    public function test_ignores_unrelated_exceptions(): void
    {
        $this->assertFalse(DatabaseUnavailable::matches(new RuntimeException('Validation failed for email')));
    }
}
