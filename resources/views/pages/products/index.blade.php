@extends('layouts.main')

@section('title', $category ? $categories[$category] : 'Products')

@section('content')
    <section class="border-b hairline">
        <div class="page-container py-10 md:py-14">
            <p class="eyebrow">The collection</p>
            <h1 class="mt-3 text-h1 font-bold">{{ $category ? $categories[$category] : 'Shop all products' }}</h1>
            <p class="mt-3 max-w-2xl text-ink-muted">Each product is crafted with care using the finest organic ingredients nature has to offer.</p>
        </div>
    </section>

    <section class="page-container pt-8">
        <form method="GET" action="{{ route('products.index') }}" id="product-filters" role="search" class="grid grid-cols-2 gap-3 md:grid-cols-[1fr_13rem_13rem_auto] md:items-end">
            <div class="col-span-2 md:col-span-1">
                <label for="search-products" class="field-label">Search</label>
                <div class="relative">
                    <input type="search" id="search-products" name="q" value="{{ $search }}" placeholder="Search by name or ingredient" class="field-input pl-10">
                    <i class="fas fa-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-muted" aria-hidden="true"></i>
                </div>
            </div>
            <div>
                <label for="category-filter" class="field-label">Category</label>
                <select id="category-filter" name="category" class="field-input">
                    <option value="">All categories</option>
                    @foreach($categories as $key => $label)
                        <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="sort-filter" class="field-label">Sort by</label>
                <select id="sort-filter" name="sort" class="field-input">
                    @foreach($sorts as $key => $label)
                        <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-primary col-span-2 md:col-span-1">Apply</button>
        </form>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-b hairline pb-4 text-sm text-ink-muted">
            <p aria-live="polite">
                @if($products->total() > 0)
                    Showing {{ $products->firstItem() }}–{{ $products->lastItem() }} of {{ $products->total() }} {{ Str::plural('product', $products->total()) }}
                @else
                    0 products found
                @endif
            </p>
            @if($hasFilters)
                <a href="{{ route('products.index') }}" class="btn-ghost -mx-3 min-h-0 py-2">Clear filters</a>
            @endif
        </div>
    </section>

    <section class="page-container pb-section pt-8">
        @if($products->count() > 0)
            <h2 class="sr-only">Products</h2>
            <div class="grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 lg:grid-cols-3 xl:grid-cols-4" id="products-grid">
                @foreach($products as $product)
                    <x-ui.product-card :product="$product" :eager="$loop->index < 2" />
                @endforeach
            </div>

            <div class="mt-12">
                {{ $products->links('components.ui.pagination') }}
            </div>
        @else
            <div class="mx-auto max-w-xl py-12 text-center">
                <h2 class="text-h2 font-bold">No products match your search</h2>
                <p class="mt-3 text-ink-muted">
                    @if($search !== '')
                        We couldn't find anything for “{{ $search }}”{{ $category ? ' in '.$categories[$category] : '' }}. Try a shorter word, or browse everything.
                    @else
                        There are no products in this category yet. Browse the full collection instead.
                    @endif
                </p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <x-ui.button :href="route('products.index')">View all products</x-ui.button>
                    <x-ui.button variant="secondary" href="https://wa.me/{{ preg_replace('/\D+/', '', config('services.contact.whatsapp')) }}?text={{ rawurlencode('Hello Ivy Organics, I am looking for '.($search !== '' ? $search : 'a product').'.') }}" target="_blank" rel="noopener noreferrer">Ask us on WhatsApp</x-ui.button>
                </div>
            </div>
        @endif
    </section>
@endsection

@push('scripts')
<script>
const productFilters = document.getElementById('product-filters');

productFilters.addEventListener('submit', function () {
    productFilters.querySelectorAll('input[name], select[name]').forEach(function (field) {
        if (field.value.trim() === '' || (field.name === 'sort' && field.value === 'newest')) {
            field.disabled = true;
        }
    });
});

document.querySelectorAll('#category-filter, #sort-filter').forEach(function (select) {
    select.addEventListener('change', function () {
        productFilters.requestSubmit();
    });
});
</script>
@endpush
