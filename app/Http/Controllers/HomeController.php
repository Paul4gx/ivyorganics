<?php

namespace App\Http\Controllers;

use App\Models\Product;

class HomeController extends Controller
{
    public function __invoke()
    {
        $featuredProducts = Product::active()->featured()->latest()->take(4)->get();

        if ($featuredProducts->isEmpty()) {
            $featuredProducts = Product::active()->latest()->take(4)->get();
        }

        $active = Product::active()->latest('id')->get(['id', 'category', 'image']);

        $categories = collect(Product::categories())
            ->map(fn ($label, $key) => [
                'key' => $key,
                'label' => $label,
                'count' => $active->where('category', $key)->count(),
                'image' => $active->firstWhere('category', $key)?->image,
            ])
            ->filter(fn ($category) => $category['count'] > 0)
            ->values();

        return view('pages.home', compact('featuredProducts', 'categories'));
    }
}
