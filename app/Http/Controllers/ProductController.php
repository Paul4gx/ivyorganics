<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $categories = Product::categories();
        $category = $request->query('category');
        $legacy = config('catalog.legacy_categories', []);

        if (is_string($category) && isset($legacy[$category])) {
            return redirect()->route('products.index', array_merge(
                $request->query(),
                ['category' => $legacy[$category]]
            ), 301);
        }

        $category = is_string($category) && isset($categories[$category]) ? $category : null;
        $search = trim((string) $request->query('q', ''));
        $sorts = config('catalog.sorts', []);
        $sort = is_string($request->query('sort')) && isset($sorts[$request->query('sort')]) ? $request->query('sort') : 'newest';

        $products = Product::active()
            ->inCategory($category)
            ->search($search)
            ->sorted($sort)
            ->paginate(config('catalog.per_page', 12))
            ->withQueryString();

        return view('pages.products.index', [
            'products' => $products,
            'categories' => $categories,
            'sorts' => $sorts,
            'category' => $category,
            'search' => $search,
            'sort' => $sort,
            'hasFilters' => $category !== null || $search !== '' || $sort !== 'newest',
        ]);
    }

    public function show(Request $request, Product $product, Cart $cart)
    {
        $cartItem = collect($cart->items($request))->firstWhere('id', $product->id);
        $product->quantity = $cartItem['quantity'] ?? 0;

        $relatedProducts = Product::active()
            ->where('id', '!=', $product->id)
            ->orderByRaw('CASE WHEN category = ? THEN 0 ELSE 1 END', [$product->category])
            ->latest()
            ->take(4)
            ->get();

        return view('pages.products.show', compact('product', 'relatedProducts'));
    }
}
