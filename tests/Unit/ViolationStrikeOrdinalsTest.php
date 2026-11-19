<?php
/*
|
|
| How to follow this file
| Class: Tests\Unit\ViolationStrikeOrdinalsTest.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace Tests\Unit;

use App\Support\ViolationStrikeOrdinals;
use Illuminate\Support\Collection;
use Tests\TestCase;

class ViolationStrikeOrdinalsTest extends TestCase
{
    /**
     * Class: Tests\Unit\ViolationStrikeOrdinalsTest.
     *
     * test_empty_page_returns_empty_map — Test empty page returns empty map.
     * empty page returns empty map.
     *
     */
    public function test_empty_page_returns_empty_map(): void
    {
        $this->assertSame([], ViolationStrikeOrdinals::forPage(new Collection));
    }
}
