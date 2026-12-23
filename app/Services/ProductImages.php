<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Small WebP copies of product photos ("products/abc-480w.webp") so cards and
 * thumbnails don't download the full 1200px original. Originals are untouched.
 */
class ProductImages
{
    public const SMALL_WIDTH = 480;

    public static function smallPath(string $path): string
    {
        return preg_replace('/\.[^.\/]+$/', '', $path).'-'.self::SMALL_WIDTH.'w.webp';
    }

    public static function makeSmall(string $path): bool
    {
        $disk = Storage::disk('public');
        $small = self::smallPath($path);

        if (! $disk->exists($path) || $disk->exists($small)) {
            return false;
        }

        (new ImageManager(new Driver()))
            ->read($disk->path($path))
            ->scaleDown(self::SMALL_WIDTH, self::SMALL_WIDTH)
            ->toWebp(78)
            ->save($disk->path($small));

        return true;
    }

    public static function deleteSmall(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete(self::smallPath($path));
        }
    }

    /**
     * Attributes for an <img>: src plus srcset when a small copy exists.
     * Width descriptors assume the original is at most 1200px wide.
     */
    public static function attributes(?string $path, string $sizes): array
    {
        if (! $path) {
            return [];
        }

        $src = asset('storage/'.$path);
        $small = self::smallPath($path);

        if (! Storage::disk('public')->exists($small)) {
            return ['src' => $src];
        }

        return [
            'src' => $src,
            'srcset' => asset('storage/'.$small).' '.self::SMALL_WIDTH.'w, '.$src.' 1200w',
            'sizes' => $sizes,
        ];
    }
}
