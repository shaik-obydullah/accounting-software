<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\Permissions;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SettingManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        Setting::flushCache();
    }

    protected function tearDown(): void
    {
        Setting::flushCache();

        parent::tearDown();
    }

    public function test_settings_page_shows_date_time_format_options(): void
    {
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('Date & Time Format')
            ->assertSee('d/m/Y H:i')
            ->assertSee('m/d/Y h:i A');
    }

    public function test_authorized_user_can_update_currency_and_date_time_format(): void
    {
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->put(route('settings.update'), [
                'currency' => 'NGN',
                'date_time_format' => 'd/m/Y h:i A',
            ])
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHas('status', 'settings-updated');

        $this->assertDatabaseHas('settings', [
            'key' => 'date_time_format',
            'value' => 'd/m/Y h:i A',
        ]);
        $this->assertSame('d/m/Y h:i A', Setting::dateTimeFormat());
        $this->assertSame('d/m/Y', Setting::dateFormat());
    }

    public function test_invalid_date_time_format_is_rejected(): void
    {
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->put(route('settings.update'), [
                'currency' => 'USD',
                'date_time_format' => 'not-a-format',
            ])
            ->assertSessionHasErrors(['date_time_format']);

        $this->assertDatabaseMissing('settings', ['key' => 'date_time_format']);
    }

    public function test_format_helpers_use_the_configured_format(): void
    {
        Setting::set('date_time_format', 'm/d/Y H:i');

        $value = Carbon::create(2026, 11, 28, 14, 30);

        $this->assertSame('11/28/2026 14:30', Setting::formatDateTime($value));
        $this->assertSame('11/28/2026', Setting::formatDate($value));
    }

    public function test_unknown_stored_format_falls_back_to_the_default(): void
    {
        Setting::set('date_time_format', 'invalid-format');

        $this->assertSame('Y-m-d H:i', Setting::dateTimeFormat());
        $this->assertSame('Y-m-d', Setting::dateFormat());
    }

    private function authorizedUser(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permissions::MANAGE_SETTINGS);

        return $user;
    }
}
