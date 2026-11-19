<?php
/*
|
|
| How to follow this file
| Class: Tests\Unit\PlateLookupTest.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace Tests\Unit;

use App\Support\PlateLookup;
use PHPUnit\Framework\TestCase;

class PlateLookupTest extends TestCase
{
    /**
     * Class: Tests\Unit\PlateLookupTest.
     *
     * test_normalize_strips_hyphens_and_spaces — Test normalize strips hyphens and spaces.
     * normalize strips hyphens and spaces.
     *
     */
    public function test_normalize_strips_hyphens_and_spaces(): void
    {
        $this->assertSame('ABC1234', PlateLookup::normalize('abc-1234'));
        $this->assertSame('ABC1234', PlateLookup::normalize(' ABC 1234 '));
        $this->assertSame('', PlateLookup::normalize(''));
    }

    /**
     * Class: Tests\Unit\PlateLookupTest.
     *
     * test_candidates_include_common_ph_formats — Test candidates include common ph formats.
     * candidates include common ph formats.
     *
     */
    public function test_candidates_include_common_ph_formats(): void
    {
        $candidates = PlateLookup::candidates('abc1234');

        $this->assertContains('ABC1234', $candidates);
        $this->assertContains('ABC-1234', $candidates);
        $this->assertContains('ABC 1234', $candidates);
    }

    /**
     * Class: Tests\Unit\PlateLookupTest.
     *
     * test_candidates_include_lto_motorcycle_formats — Test candidates include lto motorcycle
     * candidates include lto motorcycle formats.
     *
     * formats.
     */
    public function test_candidates_include_lto_motorcycle_formats(): void
    {
        $candidates = PlateLookup::candidates('0501-0401328');

        $this->assertContains('05010401328', $candidates);
        $this->assertContains('0501-0401328', $candidates);
        $this->assertContains('0501 0401328', $candidates);
    }

    /**
     * Class: Tests\Unit\PlateLookupTest.
     *
     * test_ocr_correction_variants_fix_common_mistakes — Test ocr correction variants fix common
     * ocr correction variants fix common mistakes.
     *
     * mistakes.
     */
    public function test_ocr_correction_variants_fix_common_mistakes(): void
    {
        $variants = PlateLookup::ocrCorrectionVariants('AB01234');
        $this->assertContains('AB01234', $variants);
        $this->assertContains('ABO1234', $variants);
    }

    /**
     * Class: Tests\Unit\PlateLookupTest.
     *
     * test_search_keys_deduplicates — Test search keys
     * deduplicates.
     *
     */
    public function test_search_keys_deduplicates(): void
    {
        $keys = PlateLookup::searchKeys('abc-1234');
        $this->assertContains('ABC1234', $keys);
        $this->assertSame($keys, array_values(array_unique($keys)));
    }

    /**
     * Class: Tests\Unit\PlateLookupTest.
     *
     * test_motorcycle_ocr_correction — Test motorcycle ocr
     * correction.
     *
     */
    public function test_motorcycle_ocr_correction(): void
    {
        $variants = PlateLookup::ocrCorrectionVariants('O5010401328');
        $this->assertContains('05010401328', $variants);
    }
}
