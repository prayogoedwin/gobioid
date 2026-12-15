<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;

final class SiteConfig
{
    /**
     * @var array<string, mixed>
     */
    public const DEFAULTS = [
        'subscription_price' => 30000,
        'subscription_days' => 30,
        'story_prices' => [5000, 10000, 15000, 20000],
        'author_split_percent' => 60,
        'min_topup' => 20000,
        'max_topup' => 5000000,
        'topup_options' => [30000, 50000, 100000, 200000],
        'min_payout' => 100000,
        'hold_days' => 7,
    ];

    public static function get(string $key): mixed
    {
        return Cache::rememberForever('gobio.setting.'.$key, function () use ($key) {
            $stored = SiteSetting::query()->where('key', $key)->value('value');

            if ($stored === null) {
                return self::DEFAULTS[$key] ?? null;
            }

            $decoded = json_decode($stored, true);

            return json_last_error() === JSON_ERROR_NONE ? $decoded : $stored;
        });
    }

    public static function put(string $key, mixed $value): void
    {
        SiteSetting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => json_encode($value)],
        );

        Cache::forget('gobio.setting.'.$key);
    }

    public static function subscriptionPrice(): int
    {
        return (int) self::get('subscription_price');
    }

    public static function subscriptionDays(): int
    {
        return max(1, (int) self::get('subscription_days'));
    }

    /**
     * @return list<int>
     */
    public static function storyPrices(): array
    {
        $prices = self::get('story_prices');

        if (! is_array($prices)) {
            return self::DEFAULTS['story_prices'];
        }

        return array_values(array_map('intval', $prices));
    }

    /**
     * @return list<int>
     */
    public static function topupOptions(): array
    {
        $options = self::get('topup_options');

        if (! is_array($options)) {
            return self::DEFAULTS['topup_options'];
        }

        return array_values(array_map('intval', $options));
    }

    public static function authorSplitPercent(): int
    {
        return max(0, min(100, (int) self::get('author_split_percent')));
    }

    public static function minTopup(): int
    {
        return (int) self::get('min_topup');
    }

    public static function maxTopup(): int
    {
        return (int) self::get('max_topup');
    }

    public static function minPayout(): int
    {
        return (int) self::get('min_payout');
    }

    public static function holdDays(): int
    {
        return max(0, (int) self::get('hold_days'));
    }
}
