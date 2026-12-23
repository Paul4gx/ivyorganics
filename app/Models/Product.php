<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Order;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'price',
        'tagline',
        'description',
        'features',
        'image',
        'texture',
        'color',
        'scent',
        'size',
        'category',
        'ingredients',
        'perfect_for',
        'is_featured',
        'is_active'
    ];

    protected $casts = [
        'features' => 'array',
        'price' => 'decimal:2',
        'is_featured' => 'boolean',
        'is_active' => 'boolean'
    ];

    public static function categories(): array
    {
        return config('catalog.categories', []);
    }

    public static function allFromJson()
    {
        $json = File::get(public_path('products.json'));
        return collect(json_decode($json, true)['products']);
    }

    public static function findFromJson($id)
    {
        return self::allFromJson()->firstWhere('id', $id);
    }

    public function getImageUrlAttribute()
    {
        return asset('storage/' . $this->image);
    }

    public function getCategoryLabelAttribute(): ?string
    {
        return self::categories()[$this->category] ?? null;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeInCategory(Builder $query, ?string $category): Builder
    {
        return $category ? $query->where('category', $category) : $query;
    }

    /**
     * Every word must appear in the name, tagline or description.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $words = preg_split('/\s+/', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($words as $word) {
            $like = '%'.addcslashes($word, '\\%_').'%';

            $query->where(function (Builder $inner) use ($like) {
                $inner->where('name', 'like', $like)
                    ->orWhere('tagline', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });
        }

        return $query;
    }

    public function scopeSorted(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderByDesc('id'),
            'name' => $query->orderBy('name')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };
    }

    /**
     * Get the count of times this product appears in order items
     */
    public function getOrderItemsCountAttribute()
    {
        $count = 0;
        $orders = Order::whereNotNull('order_items')->get();

        foreach ($orders as $order) {
            if ($order->order_items) {
                foreach ($order->order_items as $item) {
                    $productId = $item['product_id'] ?? $item['id'] ?? null;
                    if ($productId == $this->id) {
                        $count += $item['quantity'] ?? 1;
                    }
                }
            }
        }

        return $count;
    }
}
