<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductImages;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    private const MAX_IMAGE_SIDE = 1200;

    private const MAX_GALLERY = 8;

    protected $imageManager;

    public function __construct()
    {
        try {
            $this->imageManager = new ImageManager(new Driver());
        } catch (\Exception $e) {
            Log::error('Failed to initialize ImageManager: ' . $e->getMessage());
            throw $e;
        }
    }

    public function index()
    {
        $products = Product::latest()->paginate(10);
        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        return view('admin.products.create', $this->formOptions(new Product(['type' => 'product', 'is_active' => true])));
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request, null);

        $validated['image'] = $this->saveImage($request->file('image'));
        $validated['gallery'] = collect($request->file('gallery_new', []))
            ->take(self::MAX_GALLERY)
            ->map(fn (UploadedFile $file) => $this->saveImage($file))
            ->values()
            ->all();

        Product::create($validated);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product created successfully.');
    }

    public function show(Product $product)
    {
        return redirect()->route('admin.products.edit', $product);
    }

    public function edit(Product $product)
    {
        return view('admin.products.edit', $this->formOptions($product));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $this->validated($request, $product);

        if ($request->hasFile('image')) {
            $this->deleteImage($product->image);
            $validated['image'] = $this->saveImage($request->file('image'));
        }

        $remove = (array) $request->input('gallery_remove', []);
        $gallery = collect($product->gallery ?? [])
            ->reject(function ($path) use ($remove) {
                if (in_array($path, $remove, true)) {
                    $this->deleteImage($path);

                    return true;
                }

                return false;
            });

        foreach ($request->file('gallery_new', []) as $file) {
            if ($gallery->count() >= self::MAX_GALLERY) {
                break;
            }
            $gallery->push($this->saveImage($file));
        }

        $validated['gallery'] = $gallery->values()->all();

        $product->update($validated);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        foreach ($product->galleryImages() as $path) {
            $this->deleteImage($path);
        }

        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', 'Product deleted successfully.');
    }

    private function formOptions(Product $product): array
    {
        return [
            'product' => $product,
            'otherProducts' => Product::where('id', '!=', $product->id ?? 0)->orderBy('name')->get(['id', 'name', 'price', 'is_active']),
        ];
    }

    private function validated(Request $request, ?Product $product): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'not_regex:/^\d+$/', Rule::unique('products', 'slug')->ignore($product?->id)],
            'price' => 'required|numeric|min:0',
            'category' => ['required', 'string', Rule::in(array_keys(Product::categories()))],
            'type' => ['required', Rule::in(array_keys(config('catalog.types')))],
            'description' => 'required|string',
            'ingredients' => 'nullable|string',
            'how_to_use' => 'nullable|string|max:5000',
            'perfect_for' => 'nullable|string',
            'image' => ($product ? 'nullable' : 'required').'|image|max:4096',
            'gallery_new' => 'nullable|array|max:'.self::MAX_GALLERY,
            'gallery_new.*' => 'image|max:4096',
            'gallery_remove' => 'nullable|array',
            'gallery_remove.*' => 'string',
            'is_active' => 'required|boolean',
            'is_featured' => 'nullable|boolean',
            'texture' => 'nullable|string',
            'color' => 'nullable|string',
            'scent' => 'nullable|string',
            'size' => 'nullable|string',
            'tagline' => 'required|string',
            'features' => 'nullable|array',
            'features.*' => 'nullable|string|max:255',
            'concerns' => 'nullable|array',
            'concerns.*' => [Rule::in(array_keys(Product::concernOptions()))],
            'bundle_items' => 'nullable|array',
            'bundle_items.*.id' => ['nullable', 'integer', Rule::exists('products', 'id'), Rule::notIn([$product?->id ?? 0])],
            'bundle_items.*.quantity' => 'nullable|integer|min:1|max:20',
            'pairs_with' => 'nullable|array',
            'pairs_with.*' => ['integer', Rule::exists('products', 'id'), Rule::notIn([$product?->id ?? 0])],
        ], [
            'bundle_items.*.id.not_in' => 'A bundle cannot contain itself.',
            'pairs_with.*.not_in' => 'A product cannot pair with itself.',
            'slug.regex' => 'The web address can only use lowercase letters, numbers and single dashes.',
            'slug.not_regex' => 'The web address cannot be only numbers.',
        ]);

        if (blank($validated['slug'] ?? null)) {
            unset($validated['slug']);
        }

        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['features'] = array_values(array_filter($validated['features'] ?? [], 'filled'));
        $validated['concerns'] = array_values(array_unique($validated['concerns'] ?? [])) ?: null;
        $validated['pairs_with'] = array_values(array_unique(array_map('intval', $validated['pairs_with'] ?? []))) ?: null;
        $validated['bundle_items'] = collect($validated['bundle_items'] ?? [])
            ->filter(fn ($item) => ! empty($item['id']))
            ->groupBy(fn ($item) => (int) $item['id'])
            ->map(fn ($items, $id) => ['id' => (int) $id, 'quantity' => (int) $items->sum(fn ($item) => max(1, (int) ($item['quantity'] ?? 1)))])
            ->values()
            ->all() ?: null;

        unset($validated['gallery_new'], $validated['gallery_remove']);

        return $validated;
    }

    /**
     * Saves a WebP no larger than 1200px on its longest side. The photo is
     * never cropped, so text printed on packaging stays readable.
     */
    private function saveImage(UploadedFile $file): string
    {
        $relativePath = 'products/'.time().'-'.Str::lower(Str::random(8)).'.webp';
        Storage::disk('public')->makeDirectory('products');

        $this->imageManager->read($file)
            ->scaleDown(self::MAX_IMAGE_SIDE, self::MAX_IMAGE_SIDE)
            ->toWebp(80)
            ->save(Storage::disk('public')->path($relativePath));

        ProductImages::makeSmall($relativePath);

        return $relativePath;
    }

    private function deleteImage(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
        ProductImages::deleteSmall($path);
    }
}
