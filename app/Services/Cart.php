<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Cookie;

class Cart
{
    public const COOKIE = 'cart';

    public const MAX_QUANTITY = 99;

    public const COOKIE_MINUTES = 60 * 24 * 30;

    /**
     * Cart items from the cookie as [['id' => int, 'quantity' => int], ...].
     */
    public function items(Request $request): array
    {
        $decoded = json_decode((string) $request->cookie(self::COOKIE, '[]'), true);

        if (! is_array($decoded)) {
            return [];
        }

        $items = [];

        foreach ($decoded as $item) {
            $id = (int) ($item['id'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 0);

            if ($id <= 0 || $quantity <= 0) {
                continue;
            }

            $items[$id] = min(($items[$id] ?? 0) + $quantity, self::MAX_QUANTITY);
        }

        return collect($items)->map(fn ($quantity, $id) => ['id' => $id, 'quantity' => $quantity])->values()->all();
    }

    /**
     * Active products in the cart, each with ->quantity and ->line_total (NGN).
     */
    public function lines(Request $request): Collection
    {
        $quantities = collect($this->items($request))->pluck('quantity', 'id');

        if ($quantities->isEmpty()) {
            return collect();
        }

        return Product::active()
            ->whereIn('id', $quantities->keys())
            ->get()
            ->map(function (Product $product) use ($quantities) {
                $product->quantity = $quantities[$product->id];
                $product->line_total = round((float) $product->price * $product->quantity, 2);

                return $product;
            })
            ->values();
    }

    public function count(Request $request): int
    {
        return (int) collect($this->items($request))->sum('quantity');
    }

    public function add(array $items, int $productId, int $quantity): array
    {
        $quantities = collect($items)->pluck('quantity', 'id');
        $quantities[$productId] = min(($quantities[$productId] ?? 0) + max($quantity, 1), self::MAX_QUANTITY);

        return $this->fromQuantities($quantities);
    }

    public function set(array $items, int $productId, int $quantity): array
    {
        $quantities = collect($items)->pluck('quantity', 'id');

        if ($quantity <= 0) {
            $quantities->forget($productId);
        } else {
            $quantities[$productId] = min($quantity, self::MAX_QUANTITY);
        }

        return $this->fromQuantities($quantities);
    }

    public function cookie(array $items): Cookie
    {
        return cookie(self::COOKIE, json_encode(array_values($items)), self::COOKIE_MINUTES);
    }

    private function fromQuantities(Collection $quantities): array
    {
        return $quantities->map(fn ($quantity, $id) => ['id' => (int) $id, 'quantity' => (int) $quantity])->values()->all();
    }
}
