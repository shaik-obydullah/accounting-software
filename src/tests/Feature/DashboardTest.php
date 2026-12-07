<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Setting::flushCache();
    }

    protected function tearDown(): void
    {
        Setting::flushCache();

        parent::tearDown();
    }

    public function test_dashboard_dates_follow_the_configured_date_format(): void
    {
        Setting::set('date_time_format', 'd/m/Y H:i');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Month to date')
            ->assertSee(now()->startOfMonth()->format('d/m/Y'))
            ->assertSee(now()->format('d/m/Y'))
            ->assertDontSee(now()->format('Y-m-d'));
    }

    public function test_dashboard_shows_the_collapsible_sidebar(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Financial overview')
            ->assertSee('Collapse sidebar')
            ->assertSee('accounting_sidebar_collapsed', false)
            ->assertSee('rotate-180', false)
            ->assertDontSee('max-w-7xl', false)
            ->assertSee('Dashboard');
    }

    public function test_top_navigation_is_removed_and_logout_lives_in_sidebar(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk()
            ->assertDontSee('Primary Navigation Menu', false)
            ->assertSee('Log Out')
            ->assertSee($user->name)
            ->assertSee($user->email);
    }

    public function test_sidebar_hides_restricted_links_for_user_without_permissions(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Invoices')
            ->assertDontSee('Journal Entries')
            ->assertDontSee('Reports')
            ->assertDontSee('Chart of Accounts')
            ->assertDontSee('Users');
    }

    public function test_sidebar_shows_all_links_for_admin(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Roles::ADMIN);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Invoices')
            ->assertSee('Journal Entries')
            ->assertSee('Reports')
            ->assertSee('Chart of Accounts')
            ->assertSee('Users');
    }

    public function test_sidebar_shows_only_permitted_links_for_accountant(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Roles::ACCOUNTANT);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Invoices')
            ->assertSee('Expenses')
            ->assertSee('Journal Entries')
            ->assertSee('Bank')
            ->assertSee('Reports')
            ->assertSee('Periods')
            ->assertDontSee('Chart of Accounts')
            ->assertDontSee('Users');
    }

    public function test_module_routes_require_authentication(): void
    {
        $this->get('/invoices')->assertRedirect('/login');
        $this->get('/reports')->assertRedirect('/login');
        $this->get('/users')->assertRedirect('/login');
    }

    public function test_module_routes_respect_permissions(): void
    {
        $viewer = User::factory()->create();
        $viewer->assignRole(Roles::VIEWER);

        $this->actingAs($viewer)->get('/reports')->assertOk();
        $this->actingAs($viewer)->get('/invoices')->assertForbidden();
        $this->actingAs($viewer)->get('/users')->assertForbidden();

        $manager = User::factory()->create();
        $manager->assignRole(Roles::MANAGER);

        $this->actingAs($manager)->get('/journal-entries')->assertOk();
        $this->actingAs($manager)->get('/users')->assertForbidden();

        $admin = User::factory()->create();
        $admin->assignRole(Roles::ADMIN);

        $this->actingAs($admin)->get('/users')->assertOk();
        $this->actingAs($admin)->get('/chart-of-accounts')->assertOk();
    }

    public function test_reports_page_renders_for_permitted_module(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Roles::VIEWER);

        $this->actingAs($user)
            ->get('/reports')
            ->assertOk()
            ->assertSee('Reports')
            ->assertSee('Trial Balance')
            ->assertSee('Income Statement');
    }
}
