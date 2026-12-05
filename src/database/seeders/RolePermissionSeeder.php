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
            Permissions::VIEW_INVOICES,
            Permissions::CREATE_INVOICES,
            Permissions::EDIT_INVOICES,
            Permissions::VIEW_EXPENSES,
            Permissions::CREATE_EXPENSES,
            Permissions::VIEW_JOURNALS,
            Permissions::CREATE_JOURNALS,
            Permissions::POST_JOURNALS,
            Permissions::REVERSE_JOURNALS,
            Permissions::VIEW_BANK,
            Permissions::MANAGE_BANK,
            Permissions::RECONCILE_BANK,
            Permissions::MANAGE_PERIODS,
            Permissions::VIEW_AUDIT,
        ]);

        $manager->givePermissionTo([
            Permissions::VIEW_REPORTS,
            Permissions::VIEW_CASHBOOK,
            Permissions::VIEW_INVOICES,
            Permissions::VIEW_EXPENSES,
            Permissions::VIEW_JOURNALS,
            Permissions::APPROVE_JOURNAL_ENTRIES,
            Permissions::POST_JOURNALS,
            Permissions::VIEW_BANK,
            Permissions::RECONCILE_BANK,
            Permissions::VIEW_AUDIT,
        ]);

        $viewer->givePermissionTo([
            Permissions::VIEW_REPORTS,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
