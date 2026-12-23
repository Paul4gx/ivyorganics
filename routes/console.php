<?php

use App\Models\Product;
use App\Services\ProductImages;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('products:small-images', function () {
    $made = 0;
    Product::query()->each(function (Product $product) use (&$made) {
        foreach ($product->galleryImages() as $path) {
            try {
                $made += ProductImages::makeSmall($path) ? 1 : 0;
            } catch (\Throwable $e) {
                $this->warn("Skipped {$path}: {$e->getMessage()}");
            }
        }
    });
    $this->info("Created {$made} small image copies.");
})->purpose('Create the 480px copies used on product cards (safe to re-run; originals are not changed)');
