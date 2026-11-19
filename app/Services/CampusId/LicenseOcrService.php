<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Services/CampusId/LicenseOcrService.php
| Class    : App\Services\CampusId\LicenseOcrService
| Other files that mention this class (4 of 4):
|   app/Http/Controllers/Auth/LicenseScanController.php
|   app/Services/CampusId/RegistrationCredentialVerifier.php
|   tests/Feature/LicenseScanTest.php
|   tests/Unit/PersonNameMatchTest.php
| Public methods on this class: scan
|
|
| How to follow this file
| Class: App\Services\CampusId\LicenseOcrService.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Services\CampusId;

use Illuminate\Http\UploadedFile;

class LicenseOcrService
{
    /**
     * Class: App\Services\CampusId\LicenseOcrService.
     *
     * __construct — Sets up a new LicenseOcrService object with the values passed in.
     */
    public function __construct(
        private readonly CampusIdOcrService $ocr,
        private readonly LicenseParser $parser,
    ) {}

    /**
     * Class: App\Services\CampusId\LicenseOcrService.
     *
     * scan — @return array{ ok: bool, full_name: ?string, address: ?string, phone_number:.
     * ?string, address: ?string, phone_number:.
     *
     * ?string, driver_license_number: ?string, plate_number: ?string, warnings: list<string>,
     * message?: string }.
     */
    public function scan(UploadedFile $file): array
    {
        $mime = strtolower((string) $file->getMimeType());

        if ($mime === 'application/pdf') {
            return $this->emptyResult('Auto-scan works best with a photo. Please upload a JPG or PNG, or enter details manually.');
        }

        if (! str_starts_with($mime, 'image/')) {
            return $this->emptyResult('Unsupported file type for scanning.');
        }

        $lines = $this->ocr->extractLines($file, true);
        $parsed = $this->parser->parse($lines);

        $hasAny = $parsed['full_name'] !== null
            || $parsed['address'] !== null
            || $parsed['phone_number'] !== null
            || $parsed['driver_license_number'] !== null
            || $parsed['plate_number'] !== null;

        return [
            'ok' => $hasAny,
            'full_name' => $parsed['full_name'],
            'address' => $parsed['address'],
            'phone_number' => $parsed['phone_number'],
            'driver_license_number' => $parsed['driver_license_number'],
            'plate_number' => $parsed['plate_number'],
            'warnings' => $parsed['warnings'],
            'message' => $hasAny
                ? null
                : 'Could not read this ID. Try a clearer, well-lit photo with the full card visible.',
        ];
    }

    /**
     * Class: App\Services\CampusId\LicenseOcrService.
     *
     * emptyResult — @return array{ ok: bool, full_name: null, address: null, phone_number:.
     * full_name: null, address: null, phone_number:.
     *
     * Null, driver_license_number: null, plate_number: null, warnings: list<string>, message:
     * string }.
     */
    private function emptyResult(string $message): array
    {
        return [
            'ok' => false,
            'full_name' => null,
            'address' => null,
            'phone_number' => null,
            'driver_license_number' => null,
            'plate_number' => null,
            'warnings' => [],
            'message' => $message,
        ];
    }
}
