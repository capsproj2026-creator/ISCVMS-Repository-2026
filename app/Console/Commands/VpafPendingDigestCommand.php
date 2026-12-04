<?php

namespace App\Console\Commands;

use App\Models\SanctionEndorsement;
use App\Services\NavigationService;
use App\Services\RegistrationAlertService;
use Illuminate\Console\Command;

class VpafPendingDigestCommand extends Command
{
    protected $signature = 'vpaf:pending-digest';

    protected $description = 'Notify VPAF accounts when 3rd-offense endorsements are still waiting';

    public function handle(RegistrationAlertService $alerts): int
    {
        $pending = SanctionEndorsement::query()
            ->where('status', SanctionEndorsement::STATUS_PENDING_VPAF)
            ->count();

        if ($pending <= 0) {
            $this->info('No pending VPAF endorsements.');

            return self::SUCCESS;
        }

        $word = $pending === 1 ? 'case is' : 'cases are';
        $alerts->notifyRole(
            NavigationService::ROLE_VPAF,
            null,
            'VPAF pending digest',
            "{$pending} endorsement {$word} waiting for your decision. Open Endorsements to review.",
            'System'
        );

        $this->info("Notified VPAF accounts about {$pending} pending case(s).");

        return self::SUCCESS;
    }
}
