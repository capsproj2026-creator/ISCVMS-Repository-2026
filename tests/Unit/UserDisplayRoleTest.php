<?php
/*
|
|
| How to follow this file
| Class: Tests\Unit\UserDisplayRoleTest.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace Tests\Unit;

use App\Models\User;
use App\Models\UserRole;
use App\Services\TemporaryRfidService;
use Tests\TestCase;

class UserDisplayRoleTest extends TestCase
{
    /**
     * Class: Tests\Unit\UserDisplayRoleTest
     * test_staff_role_displays_as_teaching_or_non_teaching_staff — Test staff role displays as
     * teaching or non teaching staff.
     *
     * teaching or non teaching staff.
     */
    public function test_staff_role_displays_as_teaching_or_non_teaching_staff(): void
    {
        $user = new User(['fullname' => 'Jane Faculty']);
        $user->setRelation('role', new UserRole(['role_name' => 'Staff']));

        $this->assertSame(User::STAFF_DISPLAY_LABEL, $user->displayRoleLabel());
        $this->assertSame(User::STAFF_DISPLAY_LABEL, $user->gateRoleLabel());
        $this->assertSame('Staff', $user->roleName());
    }

    /**
     * Class: Tests\Unit\UserDisplayRoleTest test_unregistered_placeholder_stays_student_faculty
     * — Test unregistered placeholder stays student or faculty member.
     *
     * test_unregistered_placeholder_stays_student_faculty — Test unregistered placeholder stays
     * student or faculty member.
     */
    public function test_unregistered_placeholder_stays_student_faculty(): void
    {
        $user = new User([
            'fullname' => TemporaryRfidService::PLACEHOLDER_NAME,
            'account_type' => TemporaryRfidService::ACCOUNT_TEMPORARY,
        ]);
        $user->setRelation('role', new UserRole(['role_name' => 'Student']));

        $this->assertSame('Student / Faculty', $user->displayRoleLabel());
        $this->assertSame('Student / Faculty', $user->gateRoleLabel());
    }
}
