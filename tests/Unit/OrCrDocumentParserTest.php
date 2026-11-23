<?php
/*
|
|
| How to follow this file
| Class: Tests\Unit\OrCrDocumentParserTest.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace Tests\Unit;

use App\Services\CampusId\OrCrDocumentParser;
use Tests\TestCase;

class OrCrDocumentParserTest extends TestCase
{
    /**
     * Class: Tests\Unit\OrCrDocumentParserTest
     * test_accepts_official_receipt_keywords_and_matching_plate — Test accepts official receipt
     * keywords and matching plate.
     *
     * keywords and matching plate.
     */
    public function test_accepts_official_receipt_keywords_and_matching_plate(): void
    {
        $parser = new OrCrDocumentParser;
        $result = $parser->parse([
            ['text' => 'LAND TRANSPORTATION OFFICE'],
            ['text' => 'OFFICIAL RECEIPT'],
            ['text' => 'LTO'],
            ['text' => 'Plate No. ABC 1234'],
        ], 'or', 'ABC-1234');

        $this->assertTrue($result['has_lto']);
        $this->assertTrue($result['has_document_keyword']);
        $this->assertSame('ABC 1234', $result['plate_number']);
        $this->assertSame([], $result['warnings']);
    }

    /**
     * Class: Tests\Unit\OrCrDocumentParserTest test_accepts_keywords_when_ocr_drops_the_spaces —
     * Test accepts keywords when ocr drops the spaces.
     *
     * test_accepts_keywords_when_ocr_drops_the_spaces — Test accepts keywords when ocr drops the
     * spaces.
     */
    public function test_accepts_keywords_when_ocr_drops_the_spaces(): void
    {
        $parser = new OrCrDocumentParser;

        $or = $parser->parse([
            ['text' => 'REPUBLIC OF THEPHILIPPINES'],
            ['text' => 'LANDTRANSPORTATION OFFICE'],
            ['text' => 'OFFICIALRECEIPT'],
            ['text' => 'PlateNo.ABC 1234'],
        ], 'or', 'ABC-1234');

        $this->assertTrue($or['has_lto']);
        $this->assertTrue($or['has_document_keyword']);
        $this->assertSame([], $or['warnings']);

        $cr = $parser->parse([
            ['text' => 'LANDTRANSPORTATION OFFICE'],
            ['text' => 'CERTIFICATEOFREGISTRATION'],
        ], 'cr');

        $this->assertTrue($cr['has_lto']);
        $this->assertTrue($cr['has_document_keyword']);
    }

    /**
     * Class: Tests\Unit\OrCrDocumentParserTest test_flags_missing_cr_keywords_and_plate_mismatch
     * — Test flags missing cr keywords and plate mismatch.
     *
     * test_flags_missing_cr_keywords_and_plate_mismatch — Test flags missing cr keywords and
     * plate mismatch.
     */
    public function test_flags_missing_cr_keywords_and_plate_mismatch(): void
    {
        $parser = new OrCrDocumentParser;
        $result = $parser->parse([
            ['text' => 'Some random photo'],
            ['text' => 'Plate XYZ 9999'],
        ], 'cr', 'ABC 1234');

        $this->assertFalse($result['has_document_keyword']);
        $this->assertNotEmpty($result['warnings']);
        $this->assertTrue(collect($result['warnings'])->contains(fn ($w) => str_contains($w, 'CERTIFICATE OF REGISTRATION')));
        $this->assertTrue(collect($result['warnings'])->contains(fn ($w) => str_contains($w, 'does not match')));
    }

    /**
     * Class: Tests\Unit\OrCrDocumentParserTest test_cr_model_includes_make_series_and_body_type
     * — Test cr model includes make series and body type.
     *
     * test_cr_model_includes_make_series_and_body_type — Test cr model includes make series and
     * body type.
     */
    public function test_cr_model_includes_make_series_and_body_type(): void
    {
        $parser = new OrCrDocumentParser;
        $result = $parser->parse([
            ['text' => 'LAND TRANSPORTATION OFFICE'],
            ['text' => 'CERTIFICATE OF REGISTRATION'],
            ['text' => 'MV FILE NO. 1301-000001234567'],
            ['text' => 'PLATE NO. NAB 4821'],
            ['text' => 'MAKE TOYOTA'],
            ['text' => 'SERIES VIOS'],
            ['text' => 'BODY TYPE SEDAN'],
            ['text' => 'YEAR MODEL 2020'],
            ['text' => 'COLOR PEARL WHITE'],
        ], 'cr', 'NAB-4821');

        $this->assertSame('TOYOTA VIOS SEDAN', $result['vehicle_model']);
        $this->assertSame('PEARL WHITE', $result['vehicle_color']);
        $this->assertSame('NAB 4821', $result['plate_number']);
        $this->assertSame([], $result['warnings']);
    }

    /**
     * Class: Tests\Unit\OrCrDocumentParserTest test_cr_reads_glued_ocr_and_motorcycle_plate —
     * Test cr reads glued ocr and motorcycle plate.
     *
     * test_cr_reads_glued_ocr_and_motorcycle_plate — Test cr reads glued ocr and motorcycle
     * plate.
     */
    public function test_cr_reads_glued_ocr_and_motorcycle_plate(): void
    {
        $parser = new OrCrDocumentParser;
        $result = $parser->parse([
            ['text' => 'CERTIFICATE OF REGISTRATION'],
            ['text' => 'LTO'],
            ['text' => 'MAKEHONDA SERIESCLICK 125I BODYTYPEMOTORCYCLE YEARMODEL2022 COLORRED PLATENO1234AB'],
        ], 'cr');

        $this->assertSame('HONDA CLICK 125I MOTORCYCLE', $result['vehicle_model']);
        $this->assertSame('RED', $result['vehicle_color']);
        $this->assertSame('1234 AB', $result['plate_number']);
    }

    /**
     * Class: Tests\Unit\OrCrDocumentParserTest
     * test_cr_reads_jumbled_rapidocr_lines_from_sample_card — Test cr reads jumbled rapidocr
     * lines from sample card.
     *
     * lines from sample card.
     */
    public function test_cr_reads_jumbled_rapidocr_lines_from_sample_card(): void
    {
        $parser = new OrCrDocumentParser;
        $result = $parser->parse([
            ['text' => 'CERTIFICATEOFREGISTRATION'],
            ['text' => 'MVFILENO.:1234567890'],
            ['text' => 'PLATENO.：'],
            ['text' => 'PLATENO.'],
            ['text' => '：PLATENO.:'],
            ['text' => 'AXY789'],
            ['text' => '：AXY789'],
            ['text' => 'YEARMODEL:'],
            ['text' => 'FUELTYPI'],
            ['text' => 'COLOR:'],
            ['text' => 'FUELTYPE.'],
            ['text' => 'BODYTYPE:'],
            ['text' => 'FUELTYPE:'],
            ['text' => 'IES'],
            ['text' => 'BODY IYPE'],
            ['text' => 'SERIES:'],
            ['text' => 'MAKE:'],
            ['text' => 'BODYIYPE'],
            ['text' => 'SERIES'],
            ['text' => 'White'],
            ['text' => 'Sedan'],
            ['text' => '2018'],
            ['text' => 'Gasoline'],
            ['text' => 'Vios'],
            ['text' => 'Toyota'],
        ], 'cr');

        $this->assertSame('TOYOTA VIOS SEDAN', $result['vehicle_model']);
        $this->assertSame('WHITE', $result['vehicle_color']);
        $this->assertSame('AXY 789', $result['plate_number']);
    }

    public function test_or_reads_plate_when_the_label_and_value_are_on_separate_lines(): void
    {
        $parser = new OrCrDocumentParser;
        $result = $parser->parse([
            ['text' => 'LAND TRANSPORTATION OFFICE'],
            ['text' => 'OFFICIAL RECEIPT'],
            ['text' => 'PLATE NUMBER'],
            ['text' => 'NAB1234'],
        ], 'or');

        $this->assertSame('NAB 1234', $result['plate_number']);
        $this->assertSame([], $result['warnings']);
    }

    public function test_or_reads_a_plate_glued_to_the_plate_number_label(): void
    {
        $parser = new OrCrDocumentParser;
        $result = $parser->parse([
            ['text' => 'LTO'],
            ['text' => 'OFFICIAL RECEIPT'],
            ['text' => 'PLATENUMBERABC1234'],
        ], 'or');

        $this->assertSame('ABC 1234', $result['plate_number']);
    }

    public function test_or_reads_a_six_digit_motorcycle_plate_instead_of_fuel_and_year(): void
    {
        $parser = new OrCrDocumentParser;
        $result = $parser->parse([
            ['text' => 'OFFICIAL RECEIPT'],
            ['text' => 'LAND TRANSPORTATION OFFICE'],
            ['text' => 'Plate No:'],
            ['text' => 'Classification:'],
            ['text' => 'Vehicle Type:'],
            ['text' => 'Fuel Type:'],
            ['text' => 'Year Model:'],
            ['text' => 'Gas'],
            ['text' => '2019'],
            ['text' => '604584'],
            ['text' => 'PAYMENT DETAILS'],
            ['text' => 'Cash'],
            ['text' => '050110'],
            ['text' => 'Private-(PVT)'],
            ['text' => 'File No:'],
            ['text' => '050100000401328'],
            ['text' => 'Motorcycle without Sidecar'],
        ], 'or');

        $this->assertSame('050110', $result['plate_number']);
    }

    public function test_cr_does_not_read_a_file_number_fragment_as_the_plate(): void
    {
        $parser = new OrCrDocumentParser;
        $result = $parser->parse([
            ['text' => 'CERTIFICATE OF REGISTRATION'],
            ['text' => 'LAND TRANSPORTATION OFFICE'],
            ['text' => 'MV FILE NO.'],
            ['text' => '0501-00000401328'],
            ['text' => 'PLATE NO.'],
            ['text' => '401328'],
            ['text' => 'MAKE'],
            ['text' => 'Yamaha'],
            ['text' => 'JAY ALMER FUERTES SABATER'],
        ], 'cr', '050110');

        $this->assertNull($result['plate_number']);
        $this->assertFalse(collect($result['warnings'])->contains(
            fn (string $warning) => str_contains($warning, 'does not match')
        ));
    }

    public function test_or_reads_a_glued_matte_orange_and_black_color(): void
    {
        $parser = new OrCrDocumentParser;
        $result = $parser->parse([
            ['text' => 'LAND TRANSPORTATION OFFICE'],
            ['text' => 'OFFICIAL RECEIPT'],
            ['text' => 'Plate No:'],
            ['text' => '050110'],
            ['text' => 'Private-(PVT)'],
            ['text' => 'Color:'],
            ['text' => 'MATTEORANGE/BLACK'],
            ['text' => 'Fuel Type:'],
            ['text' => 'Gas'],
        ], 'or');

        $this->assertSame('050110', $result['plate_number']);
        $this->assertSame('MATTE ORANGE/BLACK', $result['vehicle_color']);
    }
}
