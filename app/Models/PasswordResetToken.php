<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/PasswordResetToken.php
| Class    : App\Models\PasswordResetToken
| Other files that mention this class (2 of 2):
|   app/Http/Controllers/Auth/ForgotPasswordController.php
|   tests/Feature/ForgotPasswordTest.php
|
|
| How to follow this file
| Class: App\Models\PasswordResetToken.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

class PasswordResetToken extends MongoModel
{
    protected $collection = 'password_reset_tokens';

    public $timestamps = false;

    protected $fillable = [
        'email',
        'token',
        'created_at',
    ];

    /**
     * Class: App\Models\PasswordResetToken.
     *
     * casts — Tells Laravel how to read these saved fields.
     *
     * Returns [ 'created_at' => 'datetime', ].
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
