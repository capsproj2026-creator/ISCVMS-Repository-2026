<?php
/*
|
|
| How to follow this file
| Class: Tests\Feature\CampusIdScanTest.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace Tests\Feature;

use App\Services\CampusId\CampusIdOcrService;
use Illuminate\Http\UploadedFile;
use Mockery;
use Tests\TestCase;

class CampusIdScanTest extends TestCase
{
    /**
     * Class: Tests\Feature\CampusIdScanTest.
     *
     * tearDown — Cleans up after this test.
     */
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Class: Tests\Feature\CampusIdScanTest test_register_page_exposes_scan_status_element —
     * Test register page exposes scan status element.
     *
     * test_register_page_exposes_scan_status_element — Test register page exposes scan status
     * element.
     */
    public function test_register_page_exposes_scan_status_element(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('School ID')
            ->assertDontSee('auto-fill your name and SN', false);
    }

    /**
     * Class: Tests\Feature\CampusIdScanTest.
     *
     * test_scan_endpoint_returns_parsed_fields — Test scan endpoint returns parsed fields.
     * endpoint returns parsed fields.
     *
     */
    public function test_scan_endpoint_returns_parsed_fields(): void
    {
        $mock = Mockery::mock(CampusIdOcrService::class);
        $mock->shouldReceive('scan')
            ->once()
            ->andReturn([
                'ok' => true,
                'id_number' => '231002254',
                'full_name' => 'John Michael Moral Toldanes',
                'name_complete' => true,
                'warnings' => [],
            ]);

        $this->app->instance(CampusIdOcrService::class, $mock);

        $file = UploadedFile::fake()->create('campus-id.jpg', 20, 'image/jpeg');

        $this->withSession(['_token' => 'test-token'])->postJson(route('register.scan-id'), [
            'id_document' => $file,
            '_token' => 'test-token',
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'id_number' => '231002254',
                'full_name' => 'John Michael Moral Toldanes',
                'name_complete' => true,
            ]);
    }

    /**
     * Class: Tests\Feature\CampusIdScanTest.
     *
     * test_scan_endpoint_rejects_pdf_for_auto_scan — Test scan endpoint rejects pdf for auto
     * scan endpoint rejects pdf for auto scan.
     *
     * scan.
     */
    public function test_scan_endpoint_rejects_pdf_for_auto_scan(): void
    {
        $file = UploadedFile::fake()->create('campus-id.pdf', 100, 'application/pdf');

        $this->withSession(['_token' => 'test-token'])->postJson(route('register.scan-id'), [
            'id_document' => $file,
            '_token' => 'test-token',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['id_document']);
    }
}
