@php
    $input = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
    $section = 'rounded-lg border border-gray-200 p-5 space-y-5';
    $legend = 'text-base font-semibold text-gray-900';
    $help = 'mt-1 text-sm text-gray-500';

    $features = old('features', $product->features ?? []);
    $concerns = old('concerns', $product->concerns ?? []);
    $pairs = array_map('intval', old('pairs_with', $product->pairs_with ?? []));
    $bundle = old('bundle_items', $product->bundle_items ?? []);
@endphp

@if($errors->any())
    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded" role="alert">
        <p class="font-semibold">Please fix the following:</p>
        <ul class="list-disc pl-5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="space-y-6">
    {{-- Basics --}}
    <fieldset class="{{ $section }}">
        <legend class="{{ $legend }} px-1">Basics</legend>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700">Product name</label>
                <input type="text" name="name" id="name" value="{{ old('name', $product->name) }}" required class="{{ $input }}">
            </div>
            <div>
                <label for="price" class="block text-sm font-medium text-gray-700">Price (₦ NGN)</label>
                <input type="number" name="price" id="price" value="{{ old('price', $product->price) }}" step="0.01" min="0" required class="{{ $input }}">
                <p class="{{ $help }}">Dollar prices are worked out automatically.</p>
            </div>
            <div class="md:col-span-2">
                <label for="slug" class="block text-sm font-medium text-gray-700">Web address (optional)</label>
                <div class="mt-1 flex rounded-md shadow-sm">
                    <span class="inline-flex items-center rounded-l-md border border-r-0 border-gray-300 bg-gray-50 px-3 text-sm text-gray-500">{{ url('/products') }}/</span>
                    <input type="text" name="slug" id="slug" value="{{ old('slug', $product->slug) }}" pattern="[a-z0-9]+(-[a-z0-9]+)*" class="block w-full min-w-0 flex-1 rounded-none rounded-r-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <p class="{{ $help }}">Leave empty to create it from the name. Changing it later breaks links people have saved, so only change it if you must.</p>
            </div>
            <div class="md:col-span-2">
                <label for="tagline" class="block text-sm font-medium text-gray-700">Short benefit line</label>
                <input type="text" name="tagline" id="tagline" value="{{ old('tagline', $product->tagline) }}" required maxlength="255" class="{{ $input }}">
                <p class="{{ $help }}">One sentence shown under the name on product cards. Avoid medical claims.</p>
            </div>
            <div>
                <label for="category" class="block text-sm font-medium text-gray-700">Category</label>
                <select name="category" id="category" required class="{{ $input }}">
                    <option value="">Select a category</option>
                    @foreach(\App\Models\Product::categories() as $key => $label)
                        <option value="{{ $key }}" @selected(old('category', $product->category) == $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="type" class="block text-sm font-medium text-gray-700">Type</label>
                <select name="type" id="type" required class="{{ $input }}">
                    @foreach(config('catalog.types') as $key => $label)
                        <option value="{{ $key }}" @selected(old('type', $product->type ?? 'product') == $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="{{ $help }}">Courses appear on the Academy page and never add a delivery fee.</p>
            </div>
            <div>
                <label for="is_active" class="block text-sm font-medium text-gray-700">Status</label>
                <select name="is_active" id="is_active" required class="{{ $input }}">
                    <option value="1" @selected((string) old('is_active', (int) $product->is_active) === '1')>Active (on sale)</option>
                    <option value="0" @selected((string) old('is_active', (int) $product->is_active) === '0')>Inactive (hidden)</option>
                </select>
            </div>
            <div class="flex items-start gap-3 pt-6">
                <input type="hidden" name="is_featured" value="0">
                <input type="checkbox" name="is_featured" id="is_featured" value="1" @checked(old('is_featured', $product->is_featured)) class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                <label for="is_featured" class="text-sm text-gray-700">
                    <span class="font-medium">Featured on the homepage</span>
                    <span class="block text-gray-500">Up to four featured products are shown.</span>
                </label>
            </div>
        </div>
    </fieldset>

    {{-- Photos --}}
    <fieldset class="{{ $section }}">
        <legend class="{{ $legend }} px-1">Photos</legend>

        <div>
            <label for="image" class="block text-sm font-medium text-gray-700">Main photo</label>
            @if($product->image)
                <img src="{{ asset('storage/' . $product->image) }}" alt="" class="mt-2 h-32 w-32 object-contain rounded border border-gray-200 bg-gray-50">
            @endif
            <input type="file" name="image" id="image" accept="image/*" @if(! $product->exists) required @endif
                class="mt-2 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
            <p class="{{ $help }}">
                @if($product->exists) Leave empty to keep the current photo. @endif
                Photos are never cropped, so text on the packaging stays readable. Max 4 MB.
            </p>
        </div>

        <div>
            <p class="block text-sm font-medium text-gray-700">Extra photos (gallery)</p>
            @if(! empty($product->gallery))
                <ul class="mt-2 flex flex-wrap gap-3">
                    @foreach($product->gallery as $path)
                        <li class="text-center">
                            <img src="{{ asset('storage/' . $path) }}" alt="" class="h-24 w-24 object-contain rounded border border-gray-200 bg-gray-50">
                            <label class="mt-1 flex items-center justify-center gap-1 text-xs text-red-700">
                                <input type="checkbox" name="gallery_remove[]" value="{{ $path }}" class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                                Remove
                            </label>
                        </li>
                    @endforeach
                </ul>
            @endif
            <label for="gallery_new" class="sr-only">Add gallery photos</label>
            <input type="file" name="gallery_new[]" id="gallery_new" accept="image/*" multiple
                class="mt-2 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
            <p class="{{ $help }}">You can pick several photos at once (up to 8 in total).</p>
        </div>
    </fieldset>

    {{-- Product page text --}}
    <fieldset class="{{ $section }}">
        <legend class="{{ $legend }} px-1">Product page text</legend>

        <div>
            <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
            <textarea name="description" id="description" rows="5" required class="{{ $input }}">{{ old('description', $product->description) }}</textarea>
        </div>

        <div x-data="{ rows: @js(array_values($features ?: [''])) }">
            <p class="block text-sm font-medium text-gray-700">Benefits</p>
            <p class="{{ $help }}">One benefit per line, e.g. "Gentle enough for daily use". Shown as the benefit list.</p>
            <template x-for="(row, index) in rows" :key="index">
                <div class="mt-2 flex gap-2">
                    <label class="sr-only" :for="'feature-' + index" x-text="'Benefit ' + (index + 1)"></label>
                    <input type="text" name="features[]" :id="'feature-' + index" x-model="rows[index]" maxlength="255" class="{{ $input }} mt-0">
                    <button type="button" @click="rows.splice(index, 1)" class="shrink-0 rounded-md border border-gray-300 px-3 text-sm text-gray-600 hover:bg-gray-50">Remove</button>
                </div>
            </template>
            <button type="button" @click="rows.push('')" class="mt-2 text-sm font-medium text-indigo-700 hover:underline">+ Add a benefit</button>
        </div>

        <div>
            <label for="how_to_use" class="block text-sm font-medium text-gray-700">How to use</label>
            <textarea name="how_to_use" id="how_to_use" rows="4" class="{{ $input }}">{{ old('how_to_use', $product->how_to_use) }}</textarea>
            <p class="{{ $help }}">Write each step on a new line. Leave empty to hide this section.</p>
        </div>

        <div>
            <label for="ingredients" class="block text-sm font-medium text-gray-700">Ingredients</label>
            <textarea name="ingredients" id="ingredients" rows="3" class="{{ $input }}">{{ old('ingredients', $product->ingredients) }}</textarea>
            <p class="{{ $help }}">Separate ingredients with commas. Leave empty to hide this section.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="perfect_for" class="block text-sm font-medium text-gray-700">Perfect for</label>
                <input type="text" name="perfect_for" id="perfect_for" value="{{ old('perfect_for', $product->perfect_for) }}" class="{{ $input }}">
            </div>
            <div>
                <label for="size" class="block text-sm font-medium text-gray-700">Size</label>
                <input type="text" name="size" id="size" value="{{ old('size', $product->size) }}" placeholder="e.g. 100ml" class="{{ $input }}">
            </div>
            <div>
                <label for="texture" class="block text-sm font-medium text-gray-700">Texture</label>
                <input type="text" name="texture" id="texture" value="{{ old('texture', $product->texture) }}" class="{{ $input }}">
            </div>
            <div>
                <label for="scent" class="block text-sm font-medium text-gray-700">Scent</label>
                <input type="text" name="scent" id="scent" value="{{ old('scent', $product->scent) }}" class="{{ $input }}">
            </div>
            <div>
                <label for="color" class="block text-sm font-medium text-gray-700">Colour</label>
                <input type="text" name="color" id="color" value="{{ old('color', $product->color) }}" class="{{ $input }}">
            </div>
        </div>
    </fieldset>

    {{-- Merchandising --}}
    <fieldset class="{{ $section }}">
        <legend class="{{ $legend }} px-1">Where it appears</legend>

        <div>
            <p class="block text-sm font-medium text-gray-700">Shop by concern</p>
            <p class="{{ $help }}">Tick the concerns this product is meant for. Each concern only shows on the homepage once it has a product.</p>
            <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2">
                @foreach(\App\Models\Product::concernOptions() as $key => $label)
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="concerns[]" value="{{ $key }}" @checked(in_array($key, $concerns, true)) class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
        </div>

        <div>
            <p class="block text-sm font-medium text-gray-700">"Pairs well with"</p>
            <p class="{{ $help }}">Pick products to suggest on this product's page and in the cart. If none are picked, products with the same concern or category are suggested.</p>
            <div class="mt-2 max-h-56 overflow-y-auto rounded-md border border-gray-200 p-3 grid grid-cols-1 sm:grid-cols-2 gap-2">
                @foreach($otherProducts as $other)
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="pairs_with[]" value="{{ $other->id }}" @checked(in_array($other->id, $pairs, true)) class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        {{ $other->name }} @unless($other->is_active)<span class="text-gray-400">(inactive)</span>@endunless
                    </label>
                @endforeach
            </div>
        </div>

        <div x-data="{ rows: @js(array_values($bundle ?: [])) }">
            <p class="block text-sm font-medium text-gray-700">Bundle contents</p>
            <p class="{{ $help }}">
                Only for bundles and packages. Add each product inside it. The saving is only shown to customers when every item is on sale
                and the bundle price is lower than buying them separately.
            </p>
            <template x-for="(row, index) in rows" :key="index">
                <div class="mt-2 flex flex-wrap gap-2 items-center">
                    <label class="sr-only" :for="'bundle-product-' + index">Product</label>
                    <select :name="'bundle_items[' + index + '][id]'" :id="'bundle-product-' + index" x-model="row.id" class="{{ $input }} mt-0 flex-1 min-w-[12rem]">
                        <option value="">Choose a product</option>
                        @foreach($otherProducts as $other)
                            <option value="{{ $other->id }}">{{ $other->name }} (₦{{ number_format($other->price) }})</option>
                        @endforeach
                    </select>
                    <label class="sr-only" :for="'bundle-qty-' + index">Quantity</label>
                    <input type="number" min="1" max="20" :name="'bundle_items[' + index + '][quantity]'" :id="'bundle-qty-' + index" x-model="row.quantity" class="{{ $input }} mt-0 w-20">
                    <button type="button" @click="rows.splice(index, 1)" class="rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50">Remove</button>
                </div>
            </template>
            <button type="button" @click="rows.push({ id: '', quantity: 1 })" class="mt-2 text-sm font-medium text-indigo-700 hover:underline">+ Add a product to this bundle</button>
        </div>
    </fieldset>
</div>
