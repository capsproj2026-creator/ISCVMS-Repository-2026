<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/RegistrationCooldown.php
| Class    : App\Support\RegistrationCooldown
| Other project classes used by this file:
|   App\Models\User  →  app/Models/User.php
| Other files that mention this class (2 of 2):
|   app/Http/Controllers/Auth/RegisterController.php
|   tests/Feature/CapstoneSystemPassTest.php
|
|
| How to follow this file
| Class: App\Support\RegistrationCooldown.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Hash;

class RegistrationCooldown
{
    public const DAYS = 3;

    /**
     * Class: App\Support\RegistrationCooldown.
     *
     * findBlockingDeniedUser — Finds the blocking denied
     * user.
     *
     * Used by: RegisterController.php.
     */
    public static function findBlockingDeniedUser(string $email, string $idNumber): ?User
    {
        return User::query()
            ->where('status', User::STATUS_DENIED)
            ->where(function ($q) use ($email, $idNumber) {
                $q->where('email', $email)->orWhere('id_number', $idNumber);
            })
            ->orderByDesc('declined_at')
            ->orderByDesc('id')
            ->get()
            ->first(function (User $user) {
                if ($user->isRemedialDeclined()) {
                    return true;
                }

                return $user->isFinalDenied() || $user->registrationState() === User::REGISTRATION_DENIED_FINAL;
            });
    }

    /**
     * Class: App\Support\RegistrationCooldown.
     *
     * findActiveRemedialUser — Finds the active remedial
     * user.
     *
     */
    public static function findActiveRemedialUser(string $email, string $idNumber): ?User
    {
        return User::query()
            ->where(function ($q) use ($email, $idNumber) {
                $q->where('email', $email)->orWhere('id_number', $idNumber);
            })
            ->get()
            ->first(fn (User $user) => $user->isRemedialDeclined() && ! $user->remedialAccessExpired());
    }

    /**
     * Class: App\Support\RegistrationCooldown.
     *
     * cooldownEndsAt — Cooldown Ends At.
     */
    public static function cooldownEndsAt(User $user): ?CarbonInterface
    {
        if ($user->isRemedialDeclined()) {
            return null;
        }

        $declinedAt = $user->declined_at;
        if (! $declinedAt) {
            return null;
        }

        return $declinedAt->copy()->addDays(self::DAYS);
    }

    /**
     * Class: App\Support\RegistrationCooldown.
     *
     * isWithinCooldown — Answers whether this is a within cooldown.
     * within cooldown.
     *
     * Used by: RegisterController.php, CapstoneSystemPassTest.php.
     */
    public static function isWithinCooldown(User $user): bool
    {
        if ($user->isRemedialDeclined()) {
            return true;
        }

        $ends = self::cooldownEndsAt($user);
        if (! $ends) {
            return false;
        }

        return now()->lt($ends);
    }

    /**
     * Class: App\Support\RegistrationCooldown.
     *
     * remainingMessage — Remaining Message.
     *
     * Used by: RegisterController.php.
     */
    public static function remainingMessage(User $user): string
    {
        if ($user->isRemedialDeclined()) {
            return 'Your registration needs document correction. Sign in with your existing account to upload corrected documents and resubmit for review.';
        }

        $ends = self::cooldownEndsAt($user);
        if (! $ends) {
            return 'Your previous registration was declined. Please wait '.self::DAYS.' days before registering again.';
        }

        $hours = max(1, (int) ceil(now()->diffInMinutes($ends) / 60));
        if ($hours >= 24) {
            $days = (int) ceil($hours / 24);

            return "Your previous registration was declined. You may register again in {$days} day(s).";
        }

        return "Your previous registration was declined. You may register again in about {$hours} hour(s).";
    }

    /**
     * Class: App\Support\RegistrationCooldown.
     *
     * purgeExpiredDeniedCollisions — Remove expired final-denied accounts that collide on
     * final-denied accounts that collide on email/id so a new registration can proceed.
     *
     * email/id so a new registration can proceed.
     *
     * @return list<User>.
     *
     * Used by: RegisterController.php.
     */
    public static function purgeExpiredDeniedCollisions(string $email, string $idNumber): array
    {
        $denied = User::query()
            ->where('status', User::STATUS_DENIED)
            ->where(function ($q) use ($email, $idNumber) {
                $q->where('email', $email)->orWhere('id_number', $idNumber);
            })
            ->get();

        $purged = [];
        foreach ($denied as $user) {
            if ($user->isRemedialDeclined()) {
                continue;
            }

            if (self::isWithinCooldown($user)) {
                continue;
            }

            $purged[] = $user;
            $user->delete();
        }

        return $purged;
    }

    /**
     * Class: App\Support\RegistrationCooldown.
     *
     * passwordMatchesDenied — Password Matches Denied.
     * denied.
     *
     * Used by: RegisterController.php.
     */
    public static function passwordMatchesDenied(User $denied, string $plainPassword): bool
    {
        $hash = (string) ($denied->password ?? '');

        return $hash !== '' && Hash::check($plainPassword, $hash);
    }
}
