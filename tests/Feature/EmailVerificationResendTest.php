<?php
/*
|
|
| How to follow this file
| Class: Tests\Feature\EmailVerificationResendTest.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmailVerificationResendTest extends TestCase
{
    /** @var list<string> */
    private array $emails = [];

    /**
     * Class: Tests\Feature\EmailVerificationResendTest.
     *
     * tearDown — Cleans up after this test.
     */
    protected function tearDown(): void
    {
        foreach ($this->emails as $email) {
            try {
                User::query()->where('email', $email)->delete();
            } catch (\Throwable) {
            }
        }

        parent::tearDown();
    }

    /**
     * Class: Tests\Feature\EmailVerificationResendTest.
     *
     * makeUser — Makes the user.
     *
     */
    private function makeUser(bool $verified): User
    {
        $email = 'verify.'.uniqid().'@my.cspc.edu.ph';
        $this->emails[] = $email;

        try {
            return User::query()->create([
                'fullname' => 'Verify Tester',
                'email' => $email,
                'password' => Hash::make('Secret12!'),
                'status' => User::STATUS_PENDING,
                'email_verified_at' => $verified ? now() : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $this->markTestSkipped('MongoDB unavailable: '.$e->getMessage());
        }
    }

    /**
     * Class: Tests\Feature\EmailVerificationResendTest.
     *
     * postResend — Post Resend.
     */
    private function postResend(string $email)
    {
        return $this->from(route('verification.resend'))
            ->withSession(['_token' => 'test-token'])
            ->post(route('verification.resend.send'), ['email' => $email, '_token' => 'test-token']);
    }

    /**
     * Class: Tests\Feature\EmailVerificationResendTest test_login_page_links_to_resend_page —
     * Test login page links to resend page.
     *
     * test_login_page_links_to_resend_page — Test login page links to resend page.
     */
    public function test_login_page_links_to_resend_page(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('verification.resend'), false)
            ->assertSee('Resend verification link', false);

        $this->get(route('verification.resend'))
            ->assertOk()
            ->assertSee('Verify your email', false);
    }

    /**
     * Class: Tests\Feature\EmailVerificationResendTest
     * test_unknown_email_sends_nothing_but_answers_the_same — Test unknown email sends nothing
     * but answers the same.
     *
     * but answers the same.
     */
    public function test_unknown_email_sends_nothing_but_answers_the_same(): void
    {
        Notification::fake();

        $this->postResend('missing.'.uniqid().'@my.cspc.edu.ph')
            ->assertRedirect(route('verification.resend'))
            ->assertSessionHas('success');

        Notification::assertNothingSent();
    }

    /**
     * Class: Tests\Feature\EmailVerificationResendTest test_unverified_user_gets_a_new_link —
     * Test unverified user gets a new link.
     *
     * test_unverified_user_gets_a_new_link — Test unverified user gets a new link.
     */
    public function test_unverified_user_gets_a_new_link(): void
    {
        Notification::fake();
        $user = $this->makeUser(verified: false);

        $this->postResend($user->email)
            ->assertRedirect(route('verification.resend'))
            ->assertSessionHas('success');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    /**
     * Class: Tests\Feature\EmailVerificationResendTest test_verified_user_is_not_emailed_again —
     * Test verified user is not emailed again.
     *
     * test_verified_user_is_not_emailed_again — Test verified user is not emailed again.
     */
    public function test_verified_user_is_not_emailed_again(): void
    {
        Notification::fake();
        $user = $this->makeUser(verified: true);

        $this->postResend($user->email)->assertSessionHas('success');

        Notification::assertNotSentTo($user, VerifyEmail::class);
    }

    /**
     * Class: Tests\Feature\EmailVerificationResendTest
     * test_emailed_link_verifies_after_signing_in — Test emailed link verifies after signing in.
     *
     * Returns true.
     */
    public function test_emailed_link_verifies_after_signing_in(): void
    {
        Notification::fake();
        $user = $this->makeUser(verified: false);

        $this->postResend($user->email);

        $link = null;
        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $n) use ($user, &$link) {
            $link = $n->toMail($user)->actionUrl;

            return true;
        });
        $this->assertNotEmpty($link);

        // Opening the link signed-out sends them to sign in first...
        $this->get($link)->assertRedirect(route('login'));

        // ...and signing in returns them to the link instead of the generic notice.
        $this->withSession(['_token' => 'test-token', 'url.intended' => $link])
            ->post(route('login'), ['email' => $user->email, 'password' => 'Secret12!', '_token' => 'test-token'])
            ->assertRedirect($link);

        $this->get($link)->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }
}
