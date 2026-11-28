<?php

namespace Database\Seeders;

use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed the roles and permissions used by the application.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permissions::ALL as $name) {
            Permission::findOrCreate($name);
        }

        $admin = Role::findOrCreate(Roles::ADMIN);
        $accountant = Role::findOrCreate(Roles::ACCOUNTANT);
        $manager = Role::findOrCreate(Roles::MANAGER);
        $viewer = Role::findOrCreate(Roles::VIEWER);

        // Refresh the registrar so newly created rows are visible to givePermissionTo().
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin->givePermissionTo(Permissions::ALL);

        $accountant->givePermissionTo([
            Permissions::VIEW_REPORTS,
            Permissions::VIEW_CASHBOOK,
            Permissions::CREATE_CASHBOOK_TRANSACTIONS,
            Permissions::VOID_CASHBOOK_TRANSACTIONS,
            Permissions::CREATE_INVOICES,
            Permissions::EDIT_INVOICES,
        ]);

        $manager->givePermissionTo([
            Permissions::VIEW_REPORTS,
            Permissions::VIEW_CASHBOOK,
            Permissions::APPROVE_JOURNAL_ENTRIES,
        ]);

        $viewer->givePermissionTo([
            Permissions::VIEW_REPORTS,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
