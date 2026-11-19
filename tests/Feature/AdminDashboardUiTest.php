<?php
/*
|
|
| How to follow this file
| Class: Tests\Feature\AdminDashboardUiTest.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AdminDashboardUiTest extends TestCase
{
    private ?User $admin = null;

    /**
     * Class: Tests\Feature\AdminDashboardUiTest.
     *
     * setUp — Prepares this test.
     *
     */
    protected function setUp(): void
    {
        parent::setUp();

        try {
            $this->admin = User::query()->where('email', 'admin@my.cspc.edu.ph')->first();
        } catch (\Throwable $e) {
            $this->markTestSkipped('MongoDB unavailable: '.$e->getMessage());
        }

        if (! $this->admin) {
            $this->markTestSkipped('Run php artisan db:seed — admin user not found.');
        }
    }

    /**
     * Class: Tests\Feature\AdminDashboardUiTest test_admin_dashboard_matches_reference_sections
     * — Test admin dashboard matches reference sections.
     *
     * test_admin_dashboard_matches_reference_sections — Test admin dashboard matches reference
     * sections.
     */
    public function test_admin_dashboard_matches_reference_sections(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Smart Campus Vehicle Management System Overview')
            ->assertSee('Total Users')
            ->assertSee('Active Violations')
            ->assertSee("Today's Activity", false)
            ->assertSee('Parking')
            ->assertSee('Weekly Entry/Exit Trends')
            ->assertSee('Violation Types Distribution')
            ->assertSee('Recent Violations')
            ->assertSee('View All')
            ->assertSee('Quick Actions')
            ->assertSee('Registrations')
            ->assertSee('RFID Assignment')
            ->assertSee('User Management')
            ->assertDontSee('Add New User')
            ->assertDontSee('Log Violation')
            ->assertSee('Generate Report')
            ->assertSee('View Parking Map')
            ->assertSee('3-Strike System');
    }
}
