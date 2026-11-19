<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/PasswordRules.php
| Class    : App\Support\PasswordRules
| Other files that mention this class (6 of 6):
|   app/Http/Controllers/Auth/ForgotPasswordController.php
|   app/Http/Controllers/Auth/RegisterController.php
|   app/Http/Controllers/ProfileController.php
|   resources/views/auth/reset-password.blade.php
|   resources/views/profile/edit.blade.php
|   tests/Feature/CapstoneSystemPassTest.php
|
|
| How to follow this file
| Class: App\Support\PasswordRules.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

use Illuminate\Validation\Rules\Password;

class PasswordRules
{
    /**
     * Class: App\Support\PasswordRules.
     *
     * required — 15–50 chars with upper, lower, number, and special character.
     * special character.
     *
     * Used by: ForgotPasswordController.php, RegisterController.php.
     */
    public static function required(): array
    {
        return array_merge(self::requiredWithoutConfirmed(), ['confirmed']);
    }

    /**
     * Class: App\Support\PasswordRules.
     *
     * requiredWithoutConfirmed — Same complexity without confirmed (when confirmation field has
     * confirmed (when confirmation field has another name).
     *
     * another name).
     *
     * Used by: ProfileController.php.
     */
    public static function requiredWithoutConfirmed(): array
    {
        return [
            'required',
            'string',
            'min:15',
            'max:50',
            Password::min(15)
                ->max(50)
                ->letters()
                ->mixedCase()
                ->numbers()
                ->symbols(),
        ];
    }

    /**
     * Class: App\Support\PasswordRules.
     *
     * hint — Hint.
     *
     * Used by: RegisterController.php, reset-password.blade.php, edit.blade.php.
     */
    public static function hint(): string
    {
        return 'Minimum 15 characters, maximum 50, with uppercase, lowercase, a number, and a symbol';
    }
}
