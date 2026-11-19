<?php
/*
|
|
| How to follow this file
| Class: Tests\Feature\LicenseScanTest.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace Tests\Feature;

use App\Services\CampusId\LicenseOcrService;
use Illuminate\Http\UploadedFile;
use Mockery;
use Tests\TestCase;

class LicenseScanTest extends TestCase
{
    /**
     * Class: Tests\Feature\LicenseScanTest.
     *
     * tearDown — Cleans up after this test.
     */
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Class: Tests\Feature\LicenseScanTest test_register_page_includes_gsu18_form_and_scanner —
     * Test register page includes gsu18 form and scanner.
     *
     * test_register_page_includes_gsu18_form_and_scanner — Test register page includes gsu18
     * form and scanner.
     */
    public function test_register_page_includes_gsu18_form_and_scanner(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Vehicle Registration', false)
            ->assertSee('license-preview', false)
            ->assertSee('Driver’s License Photo', false)
            ->assertDontSee('license-scanner-video', false)
            ->assertSee('Driver’s License Number', false)
            ->assertSee('LTO Official Receipt (OR)', false)
            ->assertSee('LTO Certificate of Registration (CR)', false)
            ->assertSee('Color', false)
            ->assertDontSee('Date of Application', false)
            ->assertDontSee('Classification', false)
            ->assertSee('School ID', false)
            ->assertSee('Profile Picture', false)
            ->assertDontSee('Scan like this', false)
            ->assertDontSee('ocr-guides', false)
            ->assertDontSee('id_scan_status', false)
            ->assertSee('id="register-submit-btn"', false)
            ->assertSee('Submit registration', false)
            ->assertDontSee('id="register-back-btn"', false)
            ->assertDontSee('id="register-next-btn"', false)
            ->assertDontSee('register-steps', false)
            ->assertDontSee('Step 1 of 4', false);
    }

    /**
     * Class: Tests\Feature\LicenseScanTest test_scan_license_endpoint_returns_parsed_fields —
     * Test scan license endpoint returns parsed fields.
     *
     * test_scan_license_endpoint_returns_parsed_fields — Test scan license endpoint returns
     * parsed fields.
     */
    public function test_scan_license_endpoint_returns_parsed_fields(): void
    {
        $mock = Mockery::mock(LicenseOcrService::class);
        $mock->shouldReceive('scan')
            ->once()
            ->andReturn([
                'ok' => true,
                'full_name' => 'Juan Santos Dela Cruz',
                'address' => 'Nabua, Camarines Sur',
                'phone_number' => '09171234567',
                'driver_license_number' => 'N01-12-345678',
                'plate_number' => 'ABC 1234',
                'warnings' => [],
            ]);

        $this->app->instance(LicenseOcrService::class, $mock);

        $file = UploadedFile::fake()->create('license.jpg', 20, 'image/jpeg');

        $this->withSession(['_token' => 'test-token'])->postJson(route('register.scan-license'), [
            'driver_license' => $file,
            '_token' => 'test-token',
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'full_name' => 'Juan Santos Dela Cruz',
                'driver_license_number' => 'N01-12-345678',
                'phone_number' => '09171234567',
            ]);
    }

    /**
     * Class: Tests\Feature\LicenseScanTest.
     *
     * test_scan_license_endpoint_rejects_pdf — Test scan license endpoint rejects pdf.
     * license endpoint rejects pdf.
     *
     */
    public function test_scan_license_endpoint_rejects_pdf(): void
    {
        $file = UploadedFile::fake()->create('license.pdf', 100, 'application/pdf');

        $this->withSession(['_token' => 'test-token'])->postJson(route('register.scan-license'), [
            'driver_license' => $file,
            '_token' => 'test-token',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['driver_license']);
    }

    /**
     * Class: Tests\Feature\LicenseScanTest
     * test_scan_orcr_endpoint_returns_warnings_without_blocking — Test scan orcr endpoint
     * returns warnings without blocking.
     *
     * returns warnings without blocking.
     */
    public function test_scan_orcr_endpoint_returns_warnings_without_blocking(): void
    {
        $mock = Mockery::mock(\App\Services\CampusId\OrCrOcrService::class);
        $mock->shouldReceive('scan')
            ->once()
            ->andReturn([
                'ok' => true,
                'kind' => 'or',
                'plate_number' => 'ABC 1234',
                'warnings' => ['Could not find “OFFICIAL RECEIPT” on this file. Confirm it is the LTO OR.'],
                'message' => 'Please review this document.',
            ]);

        $this->app->instance(\App\Services\CampusId\OrCrOcrService::class, $mock);

        $file = UploadedFile::fake()->create('or.jpg', 20, 'image/jpeg');

        $this->withSession(['_token' => 'test-token'])->postJson(route('register.scan-orcr'), [
            'document' => $file,
            'kind' => 'or',
            'plate_number' => 'XYZ-9999',
            '_token' => 'test-token',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('kind', 'or')
            ->assertJsonFragment(['Could not find “OFFICIAL RECEIPT” on this file. Confirm it is the LTO OR.']);
    }
}
