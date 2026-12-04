<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Tests\TestCase;

class VerifyEmailMailTest extends TestCase
{
    public function test_verification_email_uses_the_campus_layout(): void
    {
        $user = new User([
            'fullname' => 'Joshua Fuertes Sabater',
            'email' => 'student@my.cspc.edu.ph',
        ]);
        $user->id = 1;

        $html = (string) (new VerifyEmail)->toMail($user)->render();

        $this->assertStringContainsString('Smart Campus VMS', $html);
        $this->assertStringContainsString('Joshua Fuertes Sabater', $html);
        $this->assertStringContainsString('Verify Email Address', $html);
        $this->assertStringContainsString('#1A365D', $html);
        $this->assertStringContainsString('/email/verify/1/', $html);
    }
}
