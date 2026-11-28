<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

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

    /**
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return [
            'currency' => 'USD',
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
