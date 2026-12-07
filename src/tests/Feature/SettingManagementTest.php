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
            ->assertSee('Company name')
            ->assertSee('Country')
            ->assertSee('Tax label')
            ->assertSee('Default tax rate')
            ->assertSee('Invoice number prefix')
            ->assertSee('Date & Time Format')
            ->assertSee('d/m/Y H:i')
            ->assertSee('m/d/Y h:i A');
    }

    public function test_authorized_user_can_update_currency_and_date_time_format(): void
    {
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->put(route('settings.update'), $this->settingsPayload([
                'currency' => 'NGN',
                'date_time_format' => 'd/m/Y h:i A',
            ]))
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHas('status', 'settings-updated');

        $this->assertDatabaseHas('settings', [
            'key' => 'date_time_format',
            'value' => 'd/m/Y h:i A',
        ]);
        $this->assertSame('d/m/Y h:i A', Setting::dateTimeFormat());
        $this->assertSame('d/m/Y', Setting::dateFormat());
    }

    public function test_authorized_user_can_update_company_tax_and_invoicing_settings(): void
    {
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->put(route('settings.update'), $this->settingsPayload([
                'company_name' => 'Acme Trading',
                'country' => 'NG',
                'tax_registered' => '0',
                'tax_label' => 'GST',
                'tax_registration_number' => 'GST-12345',
                'default_tax_rate' => '7.5',
                'vat_filing_frequency' => 'monthly',
                'default_payment_terms' => '14',
                'invoice_number_prefix' => 'ACME-',
            ]))
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHas('status', 'settings-updated');

        $this->assertSame('Acme Trading', Setting::companyName());
        $this->assertSame('NG', Setting::country());
        $this->assertFalse(Setting::taxRegistered());
        $this->assertSame('GST', Setting::taxLabel());
        $this->assertSame('GST-12345', Setting::taxRegistrationNumber());
        $this->assertSame('7.50', Setting::defaultTaxRate());
        $this->assertSame('monthly', Setting::vatFilingFrequency());
        $this->assertSame(14, Setting::defaultPaymentTerms());
        $this->assertSame('ACME-', Setting::invoiceNumberPrefix());
    }

    public function test_invoice_create_page_uses_configured_defaults(): void
    {
        Setting::set('currency', 'NGN');
        Setting::set('tax_label', 'GST');
        Setting::set('default_tax_rate', '7.5');
        Setting::set('default_payment_terms', '14');
        Setting::set('invoice_number_prefix', 'ACME-');

        $user = User::factory()->create();
        $user->givePermissionTo([Permissions::VIEW_INVOICES, Permissions::CREATE_INVOICES]);

        $this->actingAs($user)
            ->get(route('invoices.create'))
            ->assertOk()
            ->assertSee('ACME-0001')
            ->assertSee('NGN')
            ->assertSee('GST')
            ->assertSee('7.5', false)
            ->assertSee(now()->addDays(14)->toDateString());
    }

    public function test_invalid_date_time_format_is_rejected(): void
    {
        $user = $this->authorizedUser();

        $this->actingAs($user)
            ->put(route('settings.update'), $this->settingsPayload([
                'currency' => 'USD',
                'date_time_format' => 'not-a-format',
            ]))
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

    private function settingsPayload(array $overrides = []): array
    {
        return array_merge([
            'company_name' => 'LedgerFlow',
            'country' => 'GB',
            'currency' => 'USD',
            'date_time_format' => 'Y-m-d H:i',
            'tax_registered' => '1',
            'tax_label' => 'VAT',
            'tax_registration_number' => '',
            'default_tax_rate' => '20',
            'vat_filing_frequency' => 'quarterly',
            'default_payment_terms' => '30',
            'invoice_number_prefix' => 'INV-',
        ], $overrides);
    }

    private function authorizedUser(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permissions::MANAGE_SETTINGS);

        return $user;
    }
}
