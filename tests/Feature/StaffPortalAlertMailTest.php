<?php

namespace Tests\Feature;

use App\Mail\StaffPortalAlertMail;
use App\Models\Notification;
use App\Models\User;
use App\Services\NavigationService;
use App\Services\RegistrationAlertService;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StaffPortalAlertMailTest extends TestCase
{
    public function test_admin_role_notification_sends_email_to_granted_admins_only(): void
    {
        Mail::fake();

        $admin = User::query()
            ->where('user_role_id', NavigationService::ROLE_ADMIN)
            ->where('status', User::STATUS_GRANTED)
            ->get()
            ->first(fn (User $user) => filled($user->email) && ! str_ends_with(strtolower((string) $user->email), '.invalid'));

        $guard = User::query()
            ->where('user_role_id', NavigationService::ROLE_GUARD)
            ->where('status', User::STATUS_GRANTED)
            ->get()
            ->first(fn (User $user) => filled($user->email) && ! str_ends_with(strtolower((string) $user->email), '.invalid'));

        $student = User::query()
            ->where('user_role_id', NavigationService::ROLE_STUDENT)
            ->where('status', User::STATUS_GRANTED)
            ->first();

        if (! $admin || ! $student) {
            $this->markTestSkipped('Need granted admin and student fixtures.');
        }

        app(RegistrationAlertService::class)->notifyAdmins(
            $student,
            'Registration awaiting approval',
            'A new registration is waiting for admin review.'
        );

        Mail::assertSent(StaffPortalAlertMail::class, function (StaffPortalAlertMail $mail) use ($admin) {
            return $mail->hasTo($admin->email)
                && $mail->roleLabel === 'Admin'
                && $mail->notificationTitle === 'Registration awaiting approval';
        });

        if ($guard && filled($guard->email) && ! str_ends_with(strtolower((string) $guard->email), '.invalid')) {
            Mail::assertNotSent(StaffPortalAlertMail::class, function (StaffPortalAlertMail $mail) use ($guard) {
                return $mail->hasTo($guard->email);
            });
        }
    }

    public function test_student_notification_does_not_send_staff_portal_email(): void
    {
        Mail::fake();

        $student = User::query()
            ->where('user_role_id', NavigationService::ROLE_STUDENT)
            ->where('status', User::STATUS_GRANTED)
            ->get()
            ->first(fn (User $user) => filled($user->email) && ! str_ends_with(strtolower((string) $user->email), '.invalid'));

        if (! $student) {
            $this->markTestSkipped('Need granted student fixture.');
        }

        Notification::query()->create([
            'user_id' => $student->id,
            'sender_id' => null,
            'title' => 'Student-only notice',
            'message' => 'This should stay in-app for students.',
            'type' => 'System',
            'is_read' => false,
            'created_at' => now(),
        ]);

        Mail::assertNotSent(StaffPortalAlertMail::class);
    }
}
