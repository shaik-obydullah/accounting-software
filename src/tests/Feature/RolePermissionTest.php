<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Permissions;
use App\Support\Roles;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);

        Route::middleware(['auth', 'permission:'.Permissions::VIEW_REPORTS])
            ->get('/__tests/view-reports', fn () => response('OK'))
            ->name('tests.view-reports');

        Route::middleware(['auth', 'permission:'.Permissions::APPROVE_JOURNAL_ENTRIES])
            ->get('/__tests/approve-journal-entries', fn () => response('OK'))
            ->name('tests.approve-journal-entries');
    }

    public function test_seeder_creates_roles_and_permissions(): void
    {
        $this->assertDatabaseCount('roles', 4);
        $this->assertDatabaseCount('permissions', count(Permissions::ALL));

        $admin = Role::findByName(Roles::ADMIN);

        foreach (Permissions::ALL as $permission) {
            $this->assertTrue($admin->hasPermissionTo($permission));
        }
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Roles::VIEWER);

        $this->actingAs($user)
            ->get('/__tests/approve-journal-entries')
            ->assertForbidden();
    }

    public function test_user_with_permission_can_access_protected_route(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Roles::ACCOUNTANT);

        $this->actingAs($user)
            ->get('/__tests/view-reports')
            ->assertOk();
    }

    public function test_admin_can_access_all_protected_routes(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Roles::ADMIN);

        $this->actingAs($user)
            ->get('/__tests/approve-journal-entries')
            ->assertOk();
    }

    public function test_direct_permission_checks_work(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Roles::MANAGER);

        $this->assertTrue($user->can(Permissions::VIEW_REPORTS));
        $this->assertTrue($user->can(Permissions::APPROVE_JOURNAL_ENTRIES));
        $this->assertFalse($user->can(Permissions::MANAGE_USERS));
    }
}
