<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Order;

class Product extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (self $product) {
            if (blank($product->slug)) {
                $product->slug = self::uniqueSlug($product->name, $product->id);
            }
        });
    }

    public static function uniqueSlug(?string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug((string) $name) ?: 'product';
        if (ctype_digit($base)) {
            $base = 'product-'.$base;
        }

        $slug = $base;
        for ($i = 2; self::where('slug', $slug)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    public function getRouteKey()
    {
        return $this->slug ?: $this->getKey();
    }

    /**
     * Accepts the slug or, for old links, the numeric id.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        if ($field) {
            return parent::resolveRouteBinding($value, $field);
        }

        return self::where('slug', $value)->first()
            ?? (ctype_digit((string) $value) ? self::find((int) $value) : null);
    }

    protected $fillable = [
        'name',
        'slug',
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
        'is_active',
        'type',
        'how_to_use',
        'concerns',
        'gallery',
        'bundle_items',
        'pairs_with',
    ];

    protected $casts = [
        'features' => 'array',
        'price' => 'decimal:2',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'concerns' => 'array',
        'gallery' => 'array',
        'bundle_items' => 'array',
        'pairs_with' => 'array',
    ];

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->approved()->latest('approved_at');
    }

    public static function concernOptions(): array
    {
        return config('catalog.concerns', []);
    }

    public function isCourse(): bool
    {
        return $this->type === 'course';
    }

    public function isBundle(): bool
    {
        return ! empty($this->bundle_items);
    }

    /**
     * Image paths for the gallery, main image first.
     */
    public function galleryImages(): array
    {
        return collect([$this->image])
            ->merge($this->gallery ?? [])
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Active component products with the quantity in this bundle.
     */
    public function bundleComponents(): Collection
    {
        $items = collect($this->bundle_items ?? [])
            ->filter(fn ($item) => isset($item['id']))
            ->keyBy(fn ($item) => (int) $item['id']);

        if ($items->isEmpty()) {
            return collect();
        }

        return self::active()
            ->whereIn('id', $items->keys())
            ->get()
            ->each(fn (self $component) => $component->bundle_quantity = max(1, (int) ($items[$component->id]['quantity'] ?? 1)));
    }

    /**
     * NGN saved versus buying each item separately. Null unless every item in
     * the bundle is still on sale and the bundle really is cheaper.
     */
    public function bundleSavings(?Collection $components = null): ?float
    {
        if (! $this->isBundle()) {
            return null;
        }

        $components ??= $this->bundleComponents();

        if ($components->count() !== count($this->bundle_items)) {
            return null;
        }

        $separately = $components->sum(fn (self $component) => (float) $component->price * $component->bundle_quantity);
        $savings = round($separately - (float) $this->price, 2);

        return $savings > 0 ? $savings : null;
    }

    /**
     * Products chosen in admin first, then ones sharing a concern, then the
     * same category. Courses are never suggested.
     */
    public function pairsWell(int $limit = 4, array $exclude = []): Collection
    {
        $exclude = array_merge($exclude, [$this->id]);
        $picked = collect();

        $chosen = collect($this->pairs_with ?? [])->map(fn ($id) => (int) $id)->diff($exclude);
        if ($chosen->isNotEmpty()) {
            $picked = self::active()->physical()->whereIn('id', $chosen)->get()
                ->sortBy(fn (self $product) => $chosen->search($product->id))
                ->values();
        }

        $fill = function (Collection $picked, callable $constrain) use ($limit, $exclude) {
            if ($picked->count() >= $limit) {
                return $picked;
            }

            $more = $constrain(self::active()->physical()->whereNotIn('id', array_merge($exclude, $picked->pluck('id')->all())))
                ->latest()
                ->take($limit - $picked->count())
                ->get();

            return $picked->concat($more);
        };

        foreach ($this->concerns ?? [] as $concern) {
            $picked = $fill($picked, fn (Builder $query) => $query->whereJsonContains('concerns', $concern));
        }

        if ($this->category) {
            $picked = $fill($picked, fn (Builder $query) => $query->where('category', $this->category));
        }

        return $picked->take($limit)->values();
    }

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

    public function scopePhysical(Builder $query): Builder
    {
        return $query->where('type', 'product');
    }

    public function scopeCourses(Builder $query): Builder
    {
        return $query->where('type', 'course');
    }

    public function scopeForConcern(Builder $query, ?string $concern): Builder
    {
        return $concern ? $query->whereJsonContains('concerns', $concern) : $query;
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
