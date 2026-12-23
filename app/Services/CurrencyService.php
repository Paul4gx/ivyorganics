<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CurrencyService
{
    protected $currencies = [
        'NGN' => [
            'name' => 'Nigerian Naira',
            'symbol' => '₦',
            'code' => 'NGN',
            'exchange_rate' => 1.0,
            'countries' => ['NG']
        ],
        'USD' => [
            'name' => 'US Dollar',
            'symbol' => '$',
            'code' => 'USD',
            'exchange_rate' => 0.00083, // Fallback only: 1 NGN ≈ 0.00083 USD
            'countries' => ['US', 'CA', 'GB', 'AU', 'EU']
        ]
    ];

    public function getCurrencies()
    {
        return $this->currencies;
    }

    public function getCurrencyByCode($code)
    {
        return $this->currencies[$code] ?? null;
    }

    /**
     * Orders to Nigeria are charged in naira; everywhere else in dollars.
     */
    public function currencyForCountry(?string $countryCode): string
    {
        return strtoupper((string) $countryCode) === 'NG' ? 'NGN' : 'USD';
    }

    public function detectCurrencyFromIP(Request $request)
    {
        $ip = (string) $request->ip();

        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return 'NGN';
        }

        return Cache::remember("currency_ip_{$ip}", now()->addDay(), function () use ($ip) {
            $services = [
                "http://ip-api.com/json/{$ip}?fields=countryCode" => 'countryCode',
                "https://ipapi.co/{$ip}/json/" => 'country_code',
            ];

            foreach ($services as $url => $field) {
                try {
                    $countryCode = Http::timeout(3)->acceptJson()->get($url)->json($field);

                    if (is_string($countryCode) && $countryCode !== '') {
                        return $this->currencyForCountry($countryCode);
                    }
                } catch (\Throwable $e) {
                    Log::warning("Currency detection failed via {$url}: ".$e->getMessage());
                }
            }

            return 'NGN';
        });
    }

    public function getCurrentCurrency(?Request $request = null)
    {
        $request ??= request();

        if ($request->attributes->has('ivy_currency')) {
            return $request->attributes->get('ivy_currency');
        }

        $selectedCurrency = $request->cookie('selected_currency');

        $currency = ($selectedCurrency && isset($this->currencies[$selectedCurrency]))
            ? $selectedCurrency
            : $this->detectCurrencyFromIP($request);

        $request->attributes->set('ivy_currency', $currency);

        return $currency;
    }

    public function formatPrice($price, $currencyCode = null, ?Request $request = null)
    {
        if (!$currencyCode) {
            $currencyCode = $this->getCurrentCurrency($request);
        }

        $currency = $this->getCurrencyByCode($currencyCode);

        if (!$currency) {
            return '₦' . number_format($price, 2);
        }

        $convertedPrice = $this->convertPrice($price, 'NGN', $currencyCode);

        return $currency['symbol'] . number_format($convertedPrice, 2);
    }

    public function formatPriceRaw($price, $currencyCode = null, ?Request $request = null)
    {
        if (!$currencyCode) {
            $currencyCode = $this->getCurrentCurrency($request);
        }

        if (!$this->getCurrencyByCode($currencyCode)) {
            return $price;
        }

        return $this->convertPrice($price, 'NGN', $currencyCode);
    }

    /**
     * Format an amount that is already in $currencyCode (no conversion).
     */
    public function formatAmount($amount, string $currencyCode): string
    {
        $symbol = $this->currencies[$currencyCode]['symbol'] ?? '₦';

        return $symbol . number_format((float) $amount, 2);
    }

    public function convertPrice($price, $fromCurrency, $toCurrency)
    {
        if ($fromCurrency === $toCurrency) {
            return $price;
        }

        if ($fromCurrency === 'NGN' && $toCurrency === 'USD') {
            return $price * $this->getRealTimeExchangeRate('NGN', 'USD');
        }

        if ($fromCurrency === 'USD' && $toCurrency === 'NGN') {
            return $price / $this->getRealTimeExchangeRate('NGN', 'USD');
        }

        $fromRate = $this->currencies[$fromCurrency]['exchange_rate'] ?? 1;
        $toRate = $this->currencies[$toCurrency]['exchange_rate'] ?? 1;

        return ($price / $fromRate) * $toRate;
    }

    public function getCurrencySymbol($currencyCode = null, ?Request $request = null)
    {
        if (!$currencyCode) {
            $currencyCode = $this->getCurrentCurrency($request);
        }

        return $this->currencies[$currencyCode]['symbol'] ?? '₦';
    }

    public function getRealTimeExchangeRate($fromCurrency = 'NGN', $toCurrency = 'USD')
    {
        return Cache::remember("exchange_rate_{$fromCurrency}_{$toCurrency}", now()->addHour(), function () use ($fromCurrency, $toCurrency) {
            try {
                $rate = Http::timeout(5)->acceptJson()
                    ->get("https://api.exchangerate-api.com/v4/latest/{$fromCurrency}")
                    ->json("rates.{$toCurrency}");

                if (is_numeric($rate) && $rate > 0) {
                    return (float) $rate;
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to get real-time exchange rate: '.$e->getMessage());
            }

            return $this->currencies[$toCurrency]['exchange_rate'] ?? 1;
        });
    }

    public function updateExchangeRates()
    {
        Cache::forget('exchange_rate_NGN_USD');

        $usdRate = $this->getRealTimeExchangeRate('NGN', 'USD');

        if ($usdRate > 0) {
            $this->currencies['USD']['exchange_rate'] = $usdRate;
            Log::info("Updated USD exchange rate to: {$usdRate}");
        }
    }
}
