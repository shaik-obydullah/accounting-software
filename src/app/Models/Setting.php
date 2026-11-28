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
            'currency' => 'USD',
            'date_time_format' => 'Y-m-d H:i',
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

    public static function currencySymbol(?string $currency = null): string
    {
        $currency ??= static::get('currency', static::defaults()['currency']);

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
        $currency ??= static::get('currency', static::defaults()['currency']);
        $symbol = static::currencySymbol($currency);
        $decimals = $currency === 'JPY' ? 0 : 2;

        return $symbol.number_format((float) $amount, $decimals, '.', ',');
    }
}
