<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Permissions;
use App\Support\Roles;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserRolePermissionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_authorized_user_can_view_users_index(): void
    {
        $admin = $this->adminUser();
        $target = User::factory()->create(['name' => 'Target User']);

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Target User')
            ->assertSee('Manage Access');
    }

    public function test_unauthorized_user_cannot_view_users_index(): void
    {
        $viewer = User::factory()->create();
        $viewer->assignRole(Roles::VIEWER);

        $this->actingAs($viewer)
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_authorized_user_can_view_edit_page(): void
    {
        $admin = $this->adminUser();
        $target = User::factory()->create();
        $target->assignRole(Roles::VIEWER);

        $this->actingAs($admin)
            ->get(route('users.edit', $target))
            ->assertOk()
            ->assertSee($target->name)
            ->assertSee('Roles')
            ->assertSee('Direct Permissions');
    }

    public function test_authorized_user_can_update_roles_and_permissions(): void
    {
        $admin = $this->adminUser();
        $target = User::factory()->create();
        $target->assignRole(Roles::VIEWER);

        $response = $this->actingAs($admin)
            ->from(route('users.edit', $target))
            ->patch(route('users.update', $target), [
                'roles' => [Roles::ACCOUNTANT, Roles::MANAGER],
                'permissions' => [Permissions::MANAGE_USERS],
            ]);

        $response
            ->assertRedirect(route('users.edit', $target))
            ->assertSessionHas('status', 'user-access-updated');

        $target->refresh();

        $this->assertTrue($target->hasRole(Roles::ACCOUNTANT));
        $this->assertTrue($target->hasRole(Roles::MANAGER));
        $this->assertFalse($target->hasRole(Roles::VIEWER));
        $this->assertTrue($target->hasDirectPermission(Permissions::MANAGE_USERS));
    }

    public function test_authorized_user_can_remove_roles_and_permissions(): void
    {
        $admin = $this->adminUser();
        $target = User::factory()->create();
        $target->assignRole(Roles::MANAGER);
        $target->givePermissionTo(Permissions::MANAGE_USERS);

        $this->actingAs($admin)
            ->patch(route('users.update', $target), [
                'roles' => [],
                'permissions' => [],
            ])
            ->assertRedirect(route('users.edit', $target));

        $target->refresh();

        $this->assertCount(0, $target->roles);
        $this->assertCount(0, $target->getDirectPermissions());
    }

    public function test_super_admin_can_modify_their_own_access(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->patch(route('users.update', $admin), [
                'roles' => [Roles::ADMIN, Roles::MANAGER],
                'permissions' => [Permissions::VIEW_REPORTS],
            ])
            ->assertRedirect(route('users.edit', $admin));

        $admin->refresh();
        $this->assertTrue($admin->hasRole(Roles::ADMIN));
        $this->assertTrue($admin->hasRole(Roles::MANAGER));
        $this->assertTrue($admin->hasDirectPermission(Permissions::VIEW_REPORTS));
    }

    public function test_non_super_admin_cannot_modify_their_own_access(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permissions::MANAGE_USERS);
        $user->assignRole(Roles::MANAGER);

        $this->actingAs($user)
            ->patch(route('users.update', $user), [
                'roles' => [Roles::VIEWER],
                'permissions' => [],
            ])
            ->assertForbidden();

        $user->refresh();
        $this->assertTrue($user->hasRole(Roles::MANAGER));
    }

    public function test_invalid_role_or_permission_is_rejected(): void
    {
        $admin = $this->adminUser();
        $target = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('users.update', $target), [
                'roles' => ['not-a-role'],
                'permissions' => ['not-a-permission'],
            ])
            ->assertSessionHasErrors(['roles.0', 'permissions.0']);
    }

    private function adminUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Roles::ADMIN);

        return $user;
    }
}
