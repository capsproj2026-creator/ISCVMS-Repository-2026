<?php
/*
|
|
| How to follow this file
| Class: Tests\Unit\ParkingSlotSortTest.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace Tests\Unit;

use App\Models\ParkingSlot;
use PHPUnit\Framework\TestCase;

class ParkingSlotSortTest extends TestCase
{
    /**
     * Class: Tests\Unit\ParkingSlotSortTest
     * test_slot_labels_sort_numerically_not_lexicographically — Test slot labels sort
     * numerically not lexicographically.
     *
     * numerically not lexicographically.
     */
    public function test_slot_labels_sort_numerically_not_lexicographically(): void
    {
        $labels = ['FO-1', 'FO-10', 'FO-11', 'FO-12', 'FO-2', 'FO-20', 'FO-3'];
        usort($labels, fn ($a, $b) => ParkingSlot::naturalSortKey($a) <=> ParkingSlot::naturalSortKey($b));

        $this->assertSame(
            ['FO-1', 'FO-2', 'FO-3', 'FO-10', 'FO-11', 'FO-12', 'FO-20'],
            $labels
        );
    }

    /**
     * Class: Tests\Unit\ParkingSlotSortTest.
     *
     * test_different_prefixes_sort_then_increment — Test different prefixes sort then increment.
     * different prefixes sort then increment.
     *
     */
    public function test_different_prefixes_sort_then_increment(): void
    {
        $labels = ['TA-10', 'AD-2', 'TA-2', 'AD-10'];
        usort($labels, fn ($a, $b) => ParkingSlot::naturalSortKey($a) <=> ParkingSlot::naturalSortKey($b));

        $this->assertSame(['AD-2', 'AD-10', 'TA-2', 'TA-10'], $labels);
    }
}
