<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Services/RemedialRfidService.php
| Class    : App\Services\RemedialRfidService
| Other project classes used by this file:
|   App\Models\User  →  app/Models/User.php
| Other files that mention this class (4 of 4):
|   app/Http/Controllers/Admin/RegistrationController.php
|   app/Models/User.php
|   app/Services/RfidAccessService.php
|   app/Support/GateScanPresenter.php
| Public methods on this class: enabled, hours, oneEntryOnly, expiresAtForNewDecline, canUseGate
|
|
| How to follow this file
| Class: App\Services\RemedialRfidService.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Services;

use App\Models\User;

/**
 * Temporary gate access for users in declined_remedial registration state.
 */
class RemedialRfidService
{
    public const GRANT_REASON = 'Remedial access — registration declined pending document correction';

    public const EXPIRED_MESSAGE = 'Remedial access expired. Sign in and resubmit your documents to restore campus entry.';

    public const ONE_TIME_MESSAGE = 'This remedial pass was one-time only. Resubmit your documents to re-enter campus.';

    public const EXIT_ONLY_AFTER_ENTRY = 'Exit is allowed after a remedial entry. Resubmit documents for a new visit.';

    public const GATE_DISABLED_MESSAGE = 'Remedial gate access is disabled. Sign in and resubmit your documents.';

    /**
     * Class: App\Services\RemedialRfidService.
     *
     * enabled — Enabled.
     */
    public function enabled(): bool
    {
        return (bool) config('services.registration.remedial_gate_enabled', true);
    }

    /**
     * Class: App\Services\RemedialRfidService.
     *
     * hours — Hours.
     */
    public function hours(): int
    {
        $hours = (int) config('services.registration.remedial_hours', 0);

        if ($hours > 0) {
            return $hours;
        }

        return max(1, (int) config('services.rfid.temp_access_hours', 5));
    }

    /**
     * Class: App\Services\RemedialRfidService.
     *
     * oneEntryOnly — One Entry Only.
     *
     * Used by: RfidAccessService.php.
     */
    public function oneEntryOnly(): bool
    {
        return (bool) config('services.registration.remedial_one_entry', true);
    }

    /**
     * Class: App\Services\RemedialRfidService.
     *
     * expiresAtForNewDecline — Expires At For New Decline.
     * new decline.
     *
     * Used by: RegistrationController.php.
     */
    public function expiresAtForNewDecline(): \Illuminate\Support\Carbon
    {
        return now()->addHours($this->hours());
    }

    /**
     * Class: App\Services\RemedialRfidService.
     *
     * canUseGate — Answers whether this can use gate.
     *
     * Used by: RfidAccessService.php.
     */
    public function canUseGate(User $user): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        if (! $user->isRemedialDeclined()) {
            return false;
        }

        if (! (bool) ($user->remedial_gate_enabled ?? false)) {
            return false;
        }

        return ! $user->remedialAccessExpired();
    }
}
