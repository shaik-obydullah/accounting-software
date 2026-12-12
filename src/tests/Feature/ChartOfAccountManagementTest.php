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
            'report_group' => Account::GROUP_CURRENT_ASSET,
            'financial_statement_classification' => Account::CLASSIFICATION_BALANCE_SHEET,
            'is_active' => true,
        ]);
    }

    public function test_authorized_user_can_create_fixed_asset_and_contra_asset_accounts(): void
    {
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->post(route('chart-of-accounts.store'), [
                'code' => '1520',
                'name' => 'Vehicles',
                'type' => Account::TYPE_ASSET,
                'normal_balance' => Account::NORMAL_DEBIT,
                'report_group' => Account::GROUP_FIXED_ASSET,
                'is_active' => true,
            ])
            ->assertRedirect(route('chart-of-accounts.index'));

        $this->assertDatabaseHas('accounts', [
            'code' => '1520',
            'name' => 'Vehicles',
            'type' => Account::TYPE_ASSET,
            'normal_balance' => Account::NORMAL_DEBIT,
            'report_group' => Account::GROUP_FIXED_ASSET,
        ]);

        $this->actingAs($user)
            ->post(route('chart-of-accounts.store'), [
                'code' => '1530',
                'name' => 'Accumulated Depreciation - Vehicles',
                'type' => Account::TYPE_ASSET,
                'normal_balance' => Account::NORMAL_CREDIT,
                'report_group' => Account::GROUP_FIXED_ASSET,
                'is_active' => true,
            ])
            ->assertRedirect(route('chart-of-accounts.index'));

        $this->assertDatabaseHas('accounts', [
            'code' => '1530',
            'name' => 'Accumulated Depreciation - Vehicles',
            'type' => Account::TYPE_ASSET,
            'normal_balance' => Account::NORMAL_CREDIT,
            'report_group' => Account::GROUP_FIXED_ASSET,
        ]);
    }

    public function test_report_group_must_be_valid_for_the_account_type(): void
    {
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->post(route('chart-of-accounts.store'), [
                'code' => '1540',
                'name' => 'Invalid Group',
                'type' => Account::TYPE_ASSET,
                'normal_balance' => Account::NORMAL_DEBIT,
                'report_group' => Account::GROUP_OPERATING_EXPENSES,
                'is_active' => true,
            ])
            ->assertSessionHasErrors(['report_group']);
    }

    public function test_create_form_exposes_report_group_and_normal_balance(): void
    {
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->get(route('chart-of-accounts.create'))
            ->assertOk()
            ->assertSee('Report Group')
            ->assertSee('Normal Balance')
            ->assertSee(Account::GROUP_FIXED_ASSET);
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

    public function test_authorized_user_can_update_report_group_and_normal_balance(): void
    {
        $user = $this->authorizedUser();
        $account = $this->createAccount(['code' => '1500', 'name' => 'Equipment', 'type' => Account::TYPE_ASSET]);

        $this->actingAs($user)
            ->put(route('chart-of-accounts.update', $account), [
                'code' => '1500',
                'name' => 'Equipment',
                'type' => Account::TYPE_ASSET,
                'normal_balance' => Account::NORMAL_CREDIT,
                'report_group' => Account::GROUP_FIXED_ASSET,
                'is_active' => true,
            ])
            ->assertRedirect(route('chart-of-accounts.edit', $account));

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'normal_balance' => Account::NORMAL_CREDIT,
            'report_group' => Account::GROUP_FIXED_ASSET,
        ]);
    }

    public function test_update_preserves_existing_report_group_when_omitted(): void
    {
        $user = $this->authorizedUser();
        $account = $this->createAccount([
            'code' => '1510',
            'name' => 'Accumulated Depreciation',
            'type' => Account::TYPE_ASSET,
            'normal_balance' => Account::NORMAL_CREDIT,
            'report_group' => Account::GROUP_FIXED_ASSET,
        ]);

        $this->actingAs($user)
            ->put(route('chart-of-accounts.update', $account), [
                'code' => '1510',
                'name' => 'Accumulated Depreciation',
                'type' => Account::TYPE_ASSET,
                'is_active' => true,
            ])
            ->assertRedirect(route('chart-of-accounts.edit', $account));

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'normal_balance' => Account::NORMAL_CREDIT,
            'report_group' => Account::GROUP_FIXED_ASSET,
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
