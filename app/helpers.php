<?php

use App\Services\CurrencyService;

if (!function_exists('format_currency')) {
    function format_currency($price, $currencyCode = null)
    {
        $currencyService = app(CurrencyService::class);
        return $currencyService->formatPrice($price, $currencyCode, request());
    }
}

if (!function_exists('format_currency_raw')) {
    function format_currency_raw($price, $currencyCode = null)
    {
        $currencyService = app(CurrencyService::class);
        return $currencyService->formatPriceRaw($price, $currencyCode, request());
    }
}

if (!function_exists('get_currency_symbol')) {
    function get_currency_symbol($currencyCode = null)
    {
        $currencyService = app(CurrencyService::class);
        return $currencyService->getCurrencySymbol($currencyCode, request());
    }
}

if (!function_exists('get_current_currency')) {
    function get_current_currency()
    {
        $currencyService = app(CurrencyService::class);
        return $currencyService->getCurrentCurrency(request());
    }
}

if (!function_exists('bundle_savings_formatted')) {
    /**
     * Bundle saving in the shopper's currency, worked out from the same
     * rounded unit prices they see, or null when there is no real saving.
     */
    function bundle_savings_formatted(\App\Models\Product $bundle, ?\Illuminate\Support\Collection $components = null): ?string
    {
        $components ??= $bundle->bundleComponents();

        if ($bundle->bundleSavings($components) === null) {
            return null;
        }

        $currencyService = app(CurrencyService::class);
        $currency = $currencyService->getCurrentCurrency(request());
        $unit = fn ($ngn) => $currency === 'NGN'
            ? round((float) $ngn, 2)
            : round((float) $currencyService->convertPrice((float) $ngn, 'NGN', $currency), 2);

        $savings = round($components->sum(fn ($item) => $unit($item->price) * $item->bundle_quantity) - $unit($bundle->price), 2);

        return $savings > 0 ? $currencyService->formatAmount($savings, $currency) : null;
    }
}