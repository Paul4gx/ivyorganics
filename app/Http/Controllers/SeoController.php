<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $products = Product::active()->orderBy('id')->get(['id', 'slug', 'category', 'type', 'updated_at']);
        $lastChange = $products->max('updated_at');

        $urls = collect([
            ['loc' => route('home'), 'lastmod' => $lastChange],
            ['loc' => route('products.index'), 'lastmod' => $lastChange],
        ]);

        $known = Product::categories();
        $categories = $products->where('type', '!=', 'course')->pluck('category')
            ->filter(fn ($category) => isset($known[$category]))->unique()->sort();
        foreach ($categories as $category) {
            $urls->push([
                'loc' => route('products.index', ['category' => $category]),
                'lastmod' => $products->where('category', $category)->max('updated_at'),
            ]);
        }

        if ($products->contains('type', 'course')) {
            $urls->push(['loc' => route('academy'), 'lastmod' => $products->where('type', 'course')->max('updated_at')]);
        }

        foreach ($products as $product) {
            $urls->push(['loc' => route('products.show', $product), 'lastmod' => $product->updated_at]);
        }

        return response()
            ->view('seo.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /currency',
            'Disallow: /login',
            'Disallow: /register',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
