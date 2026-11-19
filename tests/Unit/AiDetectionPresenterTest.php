<?php
/*
|
|
| How to follow this file
| Class: Tests\Unit\AiDetectionPresenterTest.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace Tests\Unit;

use App\Support\AiDetectionPresenter;
use Tests\TestCase;

class AiDetectionPresenterTest extends TestCase
{
    /**
     * Class: Tests\Unit\AiDetectionPresenterTest.
     *
     * test_scanning_label_shows_attempt_count — Test scanning label shows attempt count.
     * scanning label shows attempt count.
     *
     */
    public function test_scanning_label_shows_attempt_count(): void
    {
        $label = AiDetectionPresenter::unresolvedPlateLabel([
            'plate_status' => 'pending',
            'ocr_attempts' => 4,
            'ocr_max_attempts' => 10,
            'motion_state' => 'parked',
        ]);

        $this->assertSame('Scanning... 4/10', $label);
    }

    /**
     * Class: Tests\Unit\AiDetectionPresenterTest.
     *
     * test_plate_not_read_line_stays_explicit — Test plate not read line stays explicit.
     * plate not read line stays explicit.
     *
     */
    public function test_plate_not_read_line_stays_explicit(): void
    {
        $line = AiDetectionPresenter::plateLine([
            'plate_status' => 'not_read',
            'class' => 'car',
            'motion_state' => 'parked',
        ]);

        $this->assertStringContainsString('Plate Not Read', $line);
        $this->assertStringNotContainsString('UNKNOWN', $line);
    }
}
