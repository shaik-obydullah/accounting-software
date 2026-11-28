<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Roles;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ChartOfAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_authorized_user_can_view_chart_of_accounts_index(): void
    {
        $user = $this->authorizedUser();
        $this->createAccount(['code' => '1000', 'name' => 'Cash']);

        $this->actingAs($user)
            ->get(route('chart-of-accounts.index'))
            ->assertOk()
            ->assertSee('Chart of Accounts')
            ->assertSee('Cash');
    }

    public function test_unauthorized_user_cannot_view_chart_of_accounts(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Roles::VIEWER);

        $this->actingAs($user)
            ->get(route('chart-of-accounts.index'))
            ->assertForbidden();
    }

    public function test_authorized_user_can_create_account(): void
    {
        $user = $this->authorizedUser();

        $response = $this->actingAs($user)
            ->post(route('chart-of-accounts.store'), [
                'code' => '1000',
                'name' => 'Cash',
                'type' => Account::TYPE_ASSET,
                'parent_id' => null,
                'description' => 'Main cash account',
                'is_active' => true,
            ]);

        $response
            ->assertRedirect(route('chart-of-accounts.index'))
            ->assertSessionHas('status', 'account-created');

        $this->assertDatabaseHas('accounts', [
            'code' => '1000',
            'name' => 'Cash',
            'type' => Account::TYPE_ASSET,
            'normal_balance' => Account::NORMAL_DEBIT,
            'financial_statement_classification' => Account::CLASSIFICATION_BALANCE_SHEET,
            'is_active' => true,
        ]);
    }

    public function test_authorized_user_can_update_account(): void
    {
        $user = $this->authorizedUser();
        $account = $this->createAccount(['code' => '1000', 'name' => 'Cash']);

        $response = $this->actingAs($user)
            ->put(route('chart-of-accounts.update', $account), [
                'code' => '1010',
                'name' => 'Petty Cash',
                'type' => Account::TYPE_ASSET,
                'parent_id' => null,
                'description' => 'Updated',
                'is_active' => true,
            ]);

        $response
            ->assertRedirect(route('chart-of-accounts.edit', $account))
            ->assertSessionHas('status', 'account-updated');

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'code' => '1010',
            'name' => 'Petty Cash',
        ]);
    }

    public function test_account_without_posted_activity_can_be_deleted(): void
    {
        $user = $this->authorizedUser();
        $account = $this->createAccount();

        $this->actingAs($user)
            ->delete(route('chart-of-accounts.destroy', $account))
            ->assertRedirect(route('chart-of-accounts.index'))
            ->assertSessionHas('status', 'account-deleted');

        $this->assertDatabaseMissing('accounts', ['id' => $account->id]);
    }

    public function test_account_with_posted_activity_is_archived_instead_of_deleted(): void
    {
        $user = $this->authorizedUser();
        $account = $this->createAccount(['code' => '2000', 'name' => 'Accounts Payable', 'type' => Account::TYPE_LIABILITY]);

        $mock = \Mockery::mock($account)->makePartial();
        $mock->shouldReceive('hasPostedActivity')->andReturn(true);

        $controller = new \App\Http\Controllers\ChartOfAccountController();
        $response = $controller->destroy($mock);

        $this->assertEquals(route('chart-of-accounts.index'), $response->getTargetUrl());
        $this->assertEquals('account-archived', session('status'));
        $this->assertDatabaseHas('accounts', ['id' => $account->id, 'is_active' => false]);
    }

    public function test_invalid_type_is_rejected(): void
    {
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->post(route('chart-of-accounts.store'), [
                'code' => '1000',
                'name' => 'Cash',
                'type' => 'InvalidType',
                'is_active' => true,
            ])
            ->assertSessionHasErrors(['type']);
    }

    public function test_duplicate_code_is_rejected(): void
    {
        $user = $this->authorizedUser();
        $this->createAccount(['code' => '1000']);

        $this->actingAs($user)
            ->post(route('chart-of-accounts.store'), [
                'code' => '1000',
                'name' => 'Another Cash',
                'type' => Account::TYPE_ASSET,
                'is_active' => true,
            ])
            ->assertSessionHasErrors(['code']);
    }

    private function authorizedUser(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permissions::MANAGE_CHART_OF_ACCOUNTS);

        return $user;
    }

    private function createAccount(array $attributes = []): Account
    {
        $type = $attributes['type'] ?? Account::TYPE_ASSET;

        return Account::create(array_merge([
            'code' => '1000',
            'name' => 'Cash',
            'type' => $type,
            'normal_balance' => Account::normalBalanceForType($type),
            'financial_statement_classification' => Account::classificationForType($type),
            'parent_id' => null,
            'description' => null,
            'is_active' => true,
        ], $attributes));
    }
}
