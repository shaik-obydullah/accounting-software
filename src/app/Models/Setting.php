<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /** @var array<string, mixed> */
    private static array $cache = [];

    public static function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$cache)) {
            return self::$cache[$key];
        }

        $setting = static::query()->where('key', $key)->first();
        $value = $setting?->value ?? $default;
        self::$cache[$key] = $value;

        return $value;
    }

    public static function set(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        self::$cache[$key] = $value;
    }

    public static function flushCache(): void
    {
        self::$cache = [];
    }

    /**
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return [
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
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function countryOptions(): array
    {
        return [
            'AU' => 'Australia',
            'BR' => 'Brazil',
            'CA' => 'Canada',
            'DE' => 'Germany',
            'ES' => 'Spain',
            'FR' => 'France',
            'GB' => 'United Kingdom',
            'IE' => 'Ireland',
            'IN' => 'India',
            'IT' => 'Italy',
            'JP' => 'Japan',
            'KE' => 'Kenya',
            'MX' => 'Mexico',
            'NG' => 'Nigeria',
            'NL' => 'Netherlands',
            'NZ' => 'New Zealand',
            'SG' => 'Singapore',
            'AE' => 'United Arab Emirates',
            'US' => 'United States',
            'ZA' => 'South Africa',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function taxLabelOptions(): array
    {
        return [
            'VAT' => 'VAT - Value Added Tax',
            'GST' => 'GST - Goods and Services Tax',
            'Sales Tax' => 'Sales Tax',
            'Consumption Tax' => 'Consumption Tax',
            'Tax' => 'Tax',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function vatFilingFrequencies(): array
    {
        return [
            'monthly' => 'Monthly',
            'quarterly' => 'Quarterly',
            'annual' => 'Annual',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function currencyOptions(): array
    {
        return [
            'USD' => 'USD - US Dollar',
            'EUR' => 'EUR - Euro',
            'GBP' => 'GBP - British Pound',
            'NGN' => 'NGN - Nigerian Naira',
            'CAD' => 'CAD - Canadian Dollar',
            'AUD' => 'AUD - Australian Dollar',
            'JPY' => 'JPY - Japanese Yen',
            'INR' => 'INR - Indian Rupee',
            'ZAR' => 'ZAR - South African Rand',
            'KES' => 'KES - Kenyan Shilling',
        ];
    }

    /**
     * Presets use a space between the date and time parts so the date-only
     * format can be derived from the combined format.
     *
     * @return array<string, string>
     */
    public static function dateTimeFormats(): array
    {
        return [
            'Y-m-d H:i' => '2026-11-28 14:30 (ISO, 24-hour)',
            'Y-m-d h:i A' => '2026-11-28 02:30 PM (ISO, 12-hour)',
            'd/m/Y H:i' => '28/11/2026 14:30 (DD/MM, 24-hour)',
            'd/m/Y h:i A' => '28/11/2026 02:30 PM (DD/MM, 12-hour)',
            'm/d/Y H:i' => '11/28/2026 14:30 (MM/DD, 24-hour)',
            'm/d/Y h:i A' => '11/28/2026 02:30 PM (MM/DD, 12-hour)',
            'd-M-Y H:i' => '28-Nov-2026 14:30 (DD-Mon, 24-hour)',
        ];
    }

    public static function dateTimeFormat(): string
    {
        $format = static::get('date_time_format', static::defaults()['date_time_format']);

        return is_string($format) && array_key_exists($format, static::dateTimeFormats())
            ? $format
            : static::defaults()['date_time_format'];
    }

    public static function dateFormat(): string
    {
        return explode(' ', static::dateTimeFormat(), 2)[0];
    }

    public static function formatDateTime(DateTimeInterface $value): string
    {
        return $value->format(static::dateTimeFormat());
    }

    public static function formatDate(DateTimeInterface $value): string
    {
        return $value->format(static::dateFormat());
    }

    public static function companyName(): string
    {
        $name = static::get('company_name', static::defaults()['company_name']);

        return is_string($name) && trim($name) !== ''
            ? trim($name)
            : static::defaults()['company_name'];
    }

    public static function country(): string
    {
        $country = static::get('country', static::defaults()['country']);

        return is_string($country) && array_key_exists($country, static::countryOptions())
            ? $country
            : static::defaults()['country'];
    }

    public static function taxRegistered(): bool
    {
        return (string) static::get('tax_registered', static::defaults()['tax_registered']) === '1';
    }

    public static function taxLabel(): string
    {
        $label = static::get('tax_label', static::defaults()['tax_label']);

        return is_string($label) && array_key_exists($label, static::taxLabelOptions())
            ? $label
            : static::defaults()['tax_label'];
    }

    public static function taxRegistrationNumber(): ?string
    {
        $number = static::get('tax_registration_number', static::defaults()['tax_registration_number']);

        return is_string($number) && trim($number) !== '' ? trim($number) : null;
    }

    public static function defaultTaxRate(): string
    {
        $rate = static::get('default_tax_rate', static::defaults()['default_tax_rate']);

        if (! is_numeric($rate) || (float) $rate < 0 || (float) $rate > 100) {
            $rate = static::defaults()['default_tax_rate'];
        }

        return number_format((float) $rate, 2, '.', '');
    }

    public static function vatFilingFrequency(): string
    {
        $frequency = static::get('vat_filing_frequency', static::defaults()['vat_filing_frequency']);

        return is_string($frequency) && array_key_exists($frequency, static::vatFilingFrequencies())
            ? $frequency
            : static::defaults()['vat_filing_frequency'];
    }

    public static function defaultPaymentTerms(): int
    {
        $terms = static::get('default_payment_terms', static::defaults()['default_payment_terms']);

        if (! is_numeric($terms)) {
            return (int) static::defaults()['default_payment_terms'];
        }

        return max(0, min(365, (int) $terms));
    }

    public static function invoiceNumberPrefix(): string
    {
        $prefix = static::get('invoice_number_prefix', static::defaults()['invoice_number_prefix']);

        return is_string($prefix) && trim($prefix) !== ''
            ? trim($prefix)
            : static::defaults()['invoice_number_prefix'];
    }

    public static function currencyCode(): string
    {
        $currency = static::get('currency', static::defaults()['currency']);

        return is_string($currency) && array_key_exists($currency, static::currencyOptions())
            ? $currency
            : static::defaults()['currency'];
    }

    public static function currencySymbol(?string $currency = null): string
    {
        $currency ??= static::currencyCode();

        return match ($currency) {
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'NGN' => '₦',
            'CAD' => 'CA$',
            'AUD' => 'A$',
            'JPY' => '¥',
            'INR' => '₹',
            'ZAR' => 'R',
            'KES' => 'KSh',
            default => $currency.' ',
        };
    }

    public static function formatMoney(float|int|string $amount, ?string $currency = null): string
    {
        $currency ??= static::currencyCode();
        $symbol = static::currencySymbol($currency);
        $decimals = $currency === 'JPY' ? 0 : 2;

        return $symbol.number_format((float) $amount, $decimals, '.', ',');
    }
}
