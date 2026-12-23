<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\ShippingCountry;
use Illuminate\Support\Collection;

/**
 * Server-side prices, shipping and totals for checkout.
 *
 * Product prices are stored in NGN. Shipping fees are stored in the
 * currency the order will be charged in: NGN for Nigeria, USD elsewhere.
 */
class CheckoutPricing
{
    public function __construct(private CurrencyService $currency)
    {
    }

    public function countries(): Collection
    {
        return ShippingCountry::active()
            ->with(['states' => fn ($query) => $query->active()->orderBy('name')])
            ->orderByRaw("CASE WHEN code = 'NG' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();
    }

    public function findCountry(?string $code): ?ShippingCountry
    {
        if (! $code) {
            return null;
        }

        return ShippingCountry::active()
            ->with(['states' => fn ($query) => $query->active()->orderBy('name')])
            ->where('code', strtoupper($code))
            ->first();
    }

    /**
     * Null means the fee is not known yet (a state still has to be chosen).
     */
    public function shippingFee(ShippingCountry $country, ?string $stateName): ?float
    {
        $states = $country->relationLoaded('states')
            ? $country->states
            : $country->states()->active()->get();

        if ($states->isEmpty()) {
            return (float) $country->default_shipping_fee;
        }

        $state = $stateName ? $states->firstWhere('name', $stateName) : null;

        if (! $state) {
            return null;
        }

        return (float) ($state->shipping_fee ?? $country->default_shipping_fee);
    }

    public function stateIsValid(ShippingCountry $country, ?string $stateName): bool
    {
        if ($country->states->isEmpty()) {
            return filled($stateName);
        }

        return $country->states->contains('name', $stateName);
    }

    /**
     * @param  Collection  $lines  Products with ->quantity (from Cart::lines)
     */
    public function quote(Collection $lines, ?ShippingCountry $country, ?string $stateName, ?string $fallbackCurrency = null): array
    {
        $currency = $country
            ? $this->currency->currencyForCountry($country->code)
            : ($fallbackCurrency ?: 'NGN');

        $items = $lines->map(function ($product) use ($currency) {
            $unit = $currency === 'NGN'
                ? round((float) $product->price, 2)
                : round((float) $this->currency->convertPrice((float) $product->price, 'NGN', $currency), 2);

            return [
                'id' => $product->id,
                'name' => $product->name,
                'size' => $product->size,
                'image' => $product->image,
                'quantity' => (int) $product->quantity,
                'unit_price' => $unit,
                'line_total' => round($unit * $product->quantity, 2),
            ];
        })->values();

        $subtotal = round($items->sum('line_total'), 2);
        $needsDelivery = $lines->contains(fn ($product) => ($product->type ?? 'product') !== 'course');

        $threshold = Setting::freeDeliveryThreshold($currency);
        $freeDelivery = ! $needsDelivery || ($threshold !== null && $subtotal >= $threshold);

        $shipping = match (true) {
            $freeDelivery => 0.0,
            (bool) $country => $this->shippingFee($country, $stateName),
            default => null,
        };

        $total = round($subtotal + ($shipping ?? 0), 2);

        return [
            'currency' => $currency,
            'items' => $items->all(),
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'shipping_ready' => $shipping !== null,
            'needs_delivery' => $needsDelivery,
            'free_delivery' => $needsDelivery && $freeDelivery,
            'free_delivery_threshold' => $needsDelivery ? $threshold : null,
            'free_delivery_remaining' => $needsDelivery && $threshold !== null && ! $freeDelivery
                ? round($threshold - $subtotal, 2)
                : null,
            'total' => $total,
        ];
    }

    public function format(array $quote): array
    {
        $currency = $quote['currency'];

        return [
            'currency' => $currency,
            'items' => collect($quote['items'])->map(fn ($item) => $item + [
                'unit_price_formatted' => $this->currency->formatAmount($item['unit_price'], $currency),
                'line_total_formatted' => $this->currency->formatAmount($item['line_total'], $currency),
            ])->all(),
            'subtotal' => $quote['subtotal'],
            'subtotal_formatted' => $this->currency->formatAmount($quote['subtotal'], $currency),
            'shipping' => $quote['shipping'],
            'shipping_ready' => $quote['shipping_ready'],
            'shipping_formatted' => match (true) {
                ! $quote['needs_delivery'] => 'No delivery needed',
                $quote['free_delivery'] => 'Free',
                $quote['shipping_ready'] => $this->currency->formatAmount($quote['shipping'], $currency),
                default => null,
            },
            'needs_delivery' => $quote['needs_delivery'],
            'free_delivery' => $quote['free_delivery'],
            'free_delivery_remaining' => $quote['free_delivery_remaining'],
            'free_delivery_remaining_formatted' => $quote['free_delivery_remaining'] !== null
                ? $this->currency->formatAmount($quote['free_delivery_remaining'], $currency)
                : null,
            'free_delivery_progress' => $quote['free_delivery_threshold']
                ? min(100, (int) floor($quote['subtotal'] / $quote['free_delivery_threshold'] * 100))
                : null,
            'total' => $quote['total'],
            'total_formatted' => $this->currency->formatAmount($quote['total'], $currency),
        ];
    }
}
