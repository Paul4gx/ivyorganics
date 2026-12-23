<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart;
use App\Services\CheckoutPricing;
use App\Services\CurrencyService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private Cart $cart)
    {
    }

    public function index(Request $request, CheckoutPricing $pricing, CurrencyService $currency)
    {
        $products = $this->cart->lines($request);
        $quote = $pricing->format($pricing->quote($products, null, null, $currency->getCurrentCurrency($request)));
        $prices = collect($quote['items'])->keyBy('id');

        return view('pages.cart', compact('products', 'quote', 'prices'));
    }

    /**
     * The cart drawer body, rendered on the server so prices match checkout.
     */
    public function drawer(Request $request, CheckoutPricing $pricing, CurrencyService $currency)
    {
        $products = $this->cart->lines($request);
        $quote = $pricing->format($pricing->quote($products, null, null, $currency->getCurrentCurrency($request)));
        $prices = collect($quote['items'])->keyBy('id');

        $suggestions = $products
            ->flatMap(fn (Product $product) => $product->isCourse() ? [] : $product->pairsWell(3, $products->pluck('id')->all()))
            ->unique('id')
            ->take(3)
            ->values();

        return response()
            ->view('partials.cart-drawer', compact('products', 'quote', 'prices', 'suggestions'))
            ->header('Cache-Control', 'no-store');
    }

    public function add(Request $request, $id)
    {
        $product = Product::active()->findOrFail($id);

        $validated = $request->validate([
            'quantity' => 'nullable|integer|min:1|max:'.Cart::MAX_QUANTITY,
        ]);

        $items = $this->cart->add($this->cart->items($request), $product->id, (int) ($validated['quantity'] ?? 1));

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Product added to cart!',
                'cart' => $items,
                'count' => collect($items)->sum('quantity'),
            ])->withCookie($this->cart->cookie($items));
        }

        return back()
            ->with('success', 'Product added to cart!')
            ->withCookie($this->cart->cookie($items));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:0|max:'.Cart::MAX_QUANTITY,
        ]);

        $items = $this->cart->set($this->cart->items($request), (int) $id, (int) $validated['quantity']);

        if ($request->expectsJson()) {
            return $this->jsonCart($items);
        }

        return back()
            ->with('success', 'Cart updated')
            ->withCookie($this->cart->cookie($items));
    }

    public function remove(Request $request, $id)
    {
        $items = $this->cart->set($this->cart->items($request), (int) $id, 0);

        if ($request->expectsJson()) {
            return $this->jsonCart($items);
        }

        return back()
            ->with('success', 'Product removed from cart!')
            ->withCookie($this->cart->cookie($items));
    }

    private function jsonCart(array $items)
    {
        return response()->json([
            'success' => true,
            'count' => collect($items)->sum('quantity'),
        ])->withCookie($this->cart->cookie($items));
    }
}
