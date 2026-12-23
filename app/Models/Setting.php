<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Store settings editable in admin. Empty values mean "switched off".
 */
class Setting extends Model
{
    private const CACHE_KEY = 'store_settings';

    protected $fillable = ['key', 'value'];

    public const KEYS = [
        'free_delivery_ngn',
        'free_delivery_usd',
        'delivery_estimate_ng',
        'delivery_estimate_intl',
        'brand_story',
        'ga4_id',
        'meta_pixel_id',
    ];

    public static function allValues(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return self::query()->pluck('value', 'key')->all();
        });
    }

    public static function get(string $key, $default = null)
    {
        $value = self::allValues()[$key] ?? null;

        return filled($value) ? $value : $default;
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            self::updateOrCreate(['key' => $key], ['value' => filled($value) ? (string) $value : null]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Order subtotal (in the order currency) that unlocks free delivery,
     * or null when free delivery is switched off for that currency.
     */
    public static function freeDeliveryThreshold(string $currency): ?float
    {
        $value = self::get('free_delivery_'.strtolower($currency));

        return is_numeric($value) && (float) $value > 0 ? (float) $value : null;
    }
}
