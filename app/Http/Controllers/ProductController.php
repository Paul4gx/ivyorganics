<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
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

        $concerns = Product::concernOptions();
        $concern = is_string($request->query('concern')) && isset($concerns[$request->query('concern')]) ? $request->query('concern') : null;

        $products = Product::active()
            ->physical()
            ->inCategory($category)
            ->forConcern($concern)
            ->search($search)
            ->sorted($sort)
            ->paginate(config('catalog.per_page', 12))
            ->withQueryString();

        $usedConcerns = Product::active()->physical()->whereNotNull('concerns')->pluck('concerns')->flatten()->unique();
        $usedCategories = Product::active()->physical()->distinct()->pluck('category')->push($category)->filter()->all();

        return view('pages.products.index', [
            'products' => $products,
            'categories' => $categories,
            'chipCategories' => collect($categories)->only($usedCategories)->all(),
            'concerns' => collect($concerns)->only($usedConcerns->all())->all(),
            'sorts' => $sorts,
            'category' => $category,
            'concern' => $concern,
            'search' => $search,
            'sort' => $sort,
            'hasFilters' => $category !== null || $concern !== null || $search !== '' || $sort !== 'newest',
        ]);
    }

    public function show(Request $request, Product $product, Cart $cart)
    {
        if ((string) $request->route()->originalParameter('product') !== (string) $product->getRouteKey()) {
            return redirect()->to(route('products.show', array_merge(['product' => $product], $request->query())), 301);
        }

        $cartItem = collect($cart->items($request))->firstWhere('id', $product->id);
        $product->quantity = $cartItem['quantity'] ?? 0;

        $components = $product->bundleComponents();
        $savings = bundle_savings_formatted($product, $components);
        $pairs = $product->isCourse() ? collect() : $product->pairsWell();
        $reviews = $product->approvedReviews()->get();

        return view('pages.products.show', [
            'product' => $product,
            'components' => $components,
            'savings' => $savings,
            'pairs' => $pairs,
            'reviews' => $reviews,
            'averageRating' => $reviews->isNotEmpty() ? round($reviews->avg('rating'), 1) : null,
            'deliveryEstimates' => array_filter([
                'Nigeria' => Setting::get('delivery_estimate_ng'),
                'International' => Setting::get('delivery_estimate_intl'),
            ]),
        ]);
    }

    public function academy()
    {
        return view('pages.academy', [
            'courses' => Product::active()->courses()->latest()->get(),
        ]);
    }
}
