<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\ShippingCountry;

class HomeController extends Controller
{
    public function __invoke()
    {
        $featuredProducts = Product::active()->physical()->featured()->latest()->take(4)->get();

        if ($featuredProducts->isEmpty()) {
            $featuredProducts = Product::active()->physical()->latest()->take(4)->get();
        }

        $active = Product::active()->physical()->latest('id')->get(['id', 'category', 'image', 'concerns', 'bundle_items']);

        $categories = collect(Product::categories())
            ->map(fn ($label, $key) => [
                'key' => $key,
                'label' => $label,
                'count' => $active->where('category', $key)->count(),
                'image' => $active->firstWhere('category', $key)?->image,
            ])
            ->filter(fn ($category) => $category['count'] > 0)
            ->values();

        $concerns = collect(Product::concernOptions())
            ->map(function ($label, $key) use ($active) {
                $tagged = $active->filter(fn (Product $product) => in_array($key, $product->concerns ?? [], true));

                return [
                    'key' => $key,
                    'label' => $label,
                    'count' => $tagged->count(),
                    'image' => $tagged->first()?->image,
                ];
            })
            ->filter(fn ($concern) => $concern['count'] > 0)
            ->values();

        $bundleIds = $active->filter(fn (Product $product) => $product->isBundle())->pluck('id');
        $bundles = Product::whereIn('id', $bundleIds)->latest()->take(3)->get();

        $reviews = Review::approved()
            ->whereHas('product', fn ($query) => $query->active())
            ->with('product:id,name,slug')
            ->latest('approved_at')
            ->take(3)
            ->get();

        return view('pages.home', [
            'featuredProducts' => $featuredProducts,
            'categories' => $categories,
            'concerns' => $concerns,
            'bundles' => $bundles,
            'reviews' => $reviews,
            'brandStory' => Setting::get('brand_story'),
            'faq' => [
                'estimates' => array_filter([
                    'Nigeria' => Setting::get('delivery_estimate_ng'),
                    'International' => Setting::get('delivery_estimate_intl'),
                ]),
                'freeDeliveryNgn' => Setting::freeDeliveryThreshold('NGN'),
                'freeDeliveryUsd' => Setting::freeDeliveryThreshold('USD'),
                'international' => ShippingCountry::active()->where('code', '!=', 'NG')->exists(),
            ],
        ]);
    }
}
