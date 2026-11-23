<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Http/Controllers/User/RegistrationResubmitController.php
| Class    : App\Http\Controllers\User\RegistrationResubmitController
| URLs that call this class (open the route file and find the path):
|   GET /user/registration/fix → show() | name: user.registration.fix | role: Student,Staff | routes/web.php
|   POST /user/registration/resubmit → store() | name: user.registration.resubmit | role: Student,Staff | routes/web.php
| Views or Blade templates this class opens or includes:
|   user.registration-resubmit  →  resources/views/user/registration-resubmit.blade.php
| Other project classes used by this file:
|   App\Http\Controllers\Controller  →  app/Http/Controllers/Controller.php
|   App\Models\Notification  →  app/Models/Notification.php
|   App\Models\User  →  app/Models/User.php
|   App\Services\RegistrationAlertService  →  app/Services/RegistrationAlertService.php
|   App\Support\SafeUpload  →  app/Support/SafeUpload.php
| Other files that mention this class (1 of 1):
|   routes/web.php
|
|
| How to follow this file
| Class: App\Http\Controllers\User\RegistrationResubmitController.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\User;
use App\Services\CampusId\LicenseOcrService;
use App\Services\CampusId\RegistrationCredentialVerifier;
use App\Services\RegistrationAlertService;
use App\Support\SafeUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class RegistrationResubmitController extends Controller
{
    /**
     * Class: App\Http\Controllers\User\RegistrationResubmitController.
     *
     * show — Opens the registration fix page.
     *
     * Route: GET /user/registration/fix (user.registration.fix), Student,Staff only.
     */
    public function show(): View|RedirectResponse
    {
        $user = Auth::user();

        if (! $user->isRemedialDeclined()) {
            return redirect()->route('user.dashboard');
        }

        return view('user.registration-resubmit', [
            'user' => $user,
        ]);
    }

    /**
     * Class: App\Http\Controllers\User\RegistrationResubmitController.
     *
     * store — Saves what was submitted on the form. submitted on the form.
     *
     * Route: POST /user/registration/resubmit (user.registration.resubmit), Student,Staff only.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if (! $user->isRemedialDeclined()) {
            return redirect()->route('user.dashboard');
        }

        $validated = $request->validate([
            'driver_license' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'lto_or_photo' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'lto_cr_photo' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'id_document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'driver_license.required' => 'Please upload your driver\'s license.',
            'lto_or_photo.required' => 'Please upload your LTO Official Receipt (OR).',
            'lto_cr_photo.required' => 'Please upload your LTO Certificate of Registration (CR).',
            'id_document.required' => 'Please upload a valid ID document.',
        ]);

        $licenseFile = $request->file('driver_license');
        $scannedNumber = null;
        if ($licenseFile && str_starts_with((string) $licenseFile->getMimeType(), 'image/')) {
            try {
                $scannedNumber = app(LicenseOcrService::class)->scan($licenseFile)['driver_license_number'] ?? null;
            } catch (Throwable $e) {
                report($e);
            }
        }

        $licenseNumberError = app(RegistrationCredentialVerifier::class)->licenseNumberError(
            (string) ($user->driver_license_number ?? ''),
            $scannedNumber
        );
        if ($licenseNumberError !== null) {
            throw ValidationException::withMessages([
                'driver_license' => $licenseNumberError,
            ]);
        }

        $licenseFilename = SafeUpload::store(
            $request->file('driver_license'),
            'uploads/documents/license',
            'LIC',
            'local'
        );
        $orFilename = SafeUpload::store(
            $request->file('lto_or_photo'),
            'uploads/documents/orcr',
            'OR',
            'local'
        );
        $crFilename = SafeUpload::store(
            $request->file('lto_cr_photo'),
            'uploads/documents/cr',
            'CR',
            'local'
        );
        $idDocFilename = SafeUpload::store(
            $request->file('id_document'),
            'uploads/documents/id',
            'IDDOC',
            'local'
        );

        $user->update([
            'driver_license' => $licenseFilename,
            'lto_or_photo' => $orFilename,
            'lto_cr_photo' => $crFilename,
            'or_cr_photo' => $orFilename,
            'id_document' => $idDocFilename,
            'status' => User::STATUS_PENDING,
            'registration_state' => User::REGISTRATION_PENDING,
            'last_decline_remarks' => trim((string) ($user->decline_remarks ?? '')) ?: 'Document correction resubmitted',
            'resubmitted_at' => now(),
            'document_resubmit_count' => (int) ($user->document_resubmit_count ?? 0) + 1,
            'remedial_gate_enabled' => false,
            'remedial_expires_at' => null,
            'Gate_access' => User::GATE_ACCESS_PENDING,
        ]);

        app(RegistrationAlertService::class)->notifyAdmins(
            $user,
            'Registration Resubmitted',
            "{$user->displayName()} resubmitted corrected documents after a remedial decline. Please review in Registration Management.",
        );

        Notification::query()->create([
            'user_id' => $user->id,
            'sender_id' => null,
            'title' => 'Documents Resubmitted',
            'message' => 'Your corrected documents were submitted and are awaiting admin review. Gate access is paused until approval.',
            'type' => 'System',
            'is_read' => false,
            'created_at' => now(),
        ]);

        return redirect()
            ->route('user.dashboard')
            ->with('success', 'Documents submitted. Your registration is back under admin review.');
    }

}
