<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Services/CampusId/OrCrOcrService.php
| Class    : App\Services\CampusId\OrCrOcrService
| Other files that mention this class (4 of 4):
|   app/Http/Controllers/Auth/OrCrScanController.php
|   app/Services/CampusId/RegistrationCredentialVerifier.php
|   tests/Feature/LicenseScanTest.php
|   tests/Unit/PersonNameMatchTest.php
| Public methods on this class: scan
|
|
| How to follow this file
| Class: App\Services\CampusId\OrCrOcrService.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Services\CampusId;

use Illuminate\Http\UploadedFile;

class OrCrOcrService
{
    /**
     * Class: App\Services\CampusId\OrCrOcrService.
     *
     * __construct — Sets up a new OrCrOcrService object with the values passed in.
     */
    public function __construct(
        private readonly CampusIdOcrService $ocr,
        private readonly OrCrDocumentParser $parser,
    ) {}

    /**
     * Class: App\Services\CampusId\OrCrOcrService.
     *
     * scan — @return array{ ok: bool, kind: string, plate_number: ?string, owner_name:.
     * plate_number: ?string, owner_name:.
     *
     * ?string, has_lto: bool, has_document_keyword: bool, warnings: list<string>, message:
     * string }.
     */
    public function scan(UploadedFile $file, string $kind, ?string $expectedPlate = null): array
    {
        $kind = strtolower(trim($kind)) === 'cr' ? 'cr' : 'or';
        $mime = strtolower((string) $file->getMimeType());

        if ($mime === 'application/pdf' || ! str_starts_with($mime, 'image/')) {
            return [
                'ok' => false,
                'kind' => $kind,
                'plate_number' => null,
                'owner_name' => null,
                'has_lto' => false,
                'has_document_keyword' => false,
                'warnings' => ['Upload a clear photo of the LTO document. PDF files cannot be checked.'],
                'message' => 'Upload a clear photo of the LTO document.',
            ];
        }

        $lines = $this->ocr->extractLines($file, true);
        $parsed = $this->parser->parse($lines, $kind, $expectedPlate);
        $warnings = $parsed['warnings'];

        return [
            'ok' => true,
            'kind' => $kind,
            'plate_number' => $parsed['plate_number'],
            'owner_name' => $parsed['owner_name'] ?? null,
            'vehicle_model' => $parsed['vehicle_model'] ?? null,
            'vehicle_color' => $parsed['vehicle_color'] ?? null,
            'has_lto' => (bool) ($parsed['has_lto'] ?? false),
            'has_document_keyword' => (bool) ($parsed['has_document_keyword'] ?? false),
            'warnings' => $warnings,
            'message' => $warnings === []
                ? 'Document keywords look consistent with an LTO file. Please still review before submitting.'
                : 'Please review this document. OCR is assistive and may misread text.',
        ];
    }
}
