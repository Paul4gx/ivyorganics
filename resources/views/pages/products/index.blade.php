@extends('layouts.main')

@php
    $heading = $category ? $categories[$category] : ($concern ? 'Shop for '.Str::lower($concerns[$concern] ?? '') : 'Shop all products');
    $filterUrl = fn (array $changes) => route('products.index', array_filter(array_merge(
        ['q' => $search ?: null, 'category' => $category, 'concern' => $concern, 'sort' => $sort !== 'newest' ? $sort : null],
        $changes
    )));
    $chip = 'inline-flex min-h-tap shrink-0 items-center whitespace-nowrap rounded-full border px-4 text-sm transition';
    $chipOn = 'border-forest-700 bg-forest-700 text-white';
    $chipOff = 'border-cream-300 bg-white text-ink hover:border-forest-600';
@endphp

@section('title', ($category ? $categories[$category] : ($concern ? ($concerns[$concern] ?? 'Products') : 'Shop all products')).($products->currentPage() > 1 ? ' – Page '.$products->currentPage() : ''))
@section('meta_description', $category
    ? 'Shop '.Str::lower($categories[$category]).' from Ivy Organics, handcrafted in small batches. Delivery across Nigeria and abroad with secure Paystack checkout.'
    : ($concern
        ? 'Ivy Organics products picked for '.Str::lower($concerns[$concern] ?? 'your routine').'. Handcrafted in small batches, with delivery across Nigeria and abroad.'
        : 'Shop handcrafted skin, hair and wellness products from Ivy Organics. Delivery across Nigeria and abroad with secure Paystack checkout.'))
@section('canonical', route('products.index', array_filter([
    'category' => $category,
    'concern' => $concern,
    'page' => $products->currentPage() > 1 ? $products->currentPage() : null,
])))
@if($search !== '')
    @section('robots', 'noindex, follow')
@endif

@section('content')
    <section class="border-b hairline">
        <div class="page-container py-8 md:py-12">
            <p class="eyebrow">The collection</p>
            <h1 class="mt-3 text-h1 font-bold">{{ $heading }}</h1>
        </div>
    </section>

    <section class="page-container pt-6">
        <form method="GET" action="{{ route('products.index') }}" id="product-filters" role="search" class="flex flex-col gap-3 md:flex-row md:items-end">
            @if($category)<input type="hidden" name="category" value="{{ $category }}">@endif
            @if($concern)<input type="hidden" name="concern" value="{{ $concern }}">@endif
            <div class="flex-1">
                <label for="search-products" class="field-label">Search</label>
                <div class="mt-1 flex gap-2">
                    <input type="search" id="search-products" name="q" value="{{ $search }}" placeholder="Search by name or ingredient" class="field-input">
                    <button type="submit" class="btn-primary shrink-0">Search</button>
                </div>
            </div>
            <div class="md:w-56">
                <label for="sort-filter" class="field-label">Sort by</label>
                <select id="sort-filter" name="sort" class="field-input mt-1">
                    @foreach($sorts as $key => $label)
                        <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <nav aria-label="Categories" class="mt-5">
            <ul class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
                <li><a href="{{ $filterUrl(['category' => null]) }}" @if(! $category) aria-current="page" @endif class="{{ $chip }} {{ $category ? $chipOff : $chipOn }}">All</a></li>
                @foreach($chipCategories as $key => $label)
                    <li><a href="{{ $filterUrl(['category' => $key]) }}" @if($category === $key) aria-current="page" @endif class="{{ $chip }} {{ $category === $key ? $chipOn : $chipOff }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>

        @if($concerns)
            <nav aria-label="Concerns" class="mt-3">
                <ul class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
                    @foreach($concerns as $key => $label)
                        <li><a href="{{ $filterUrl(['concern' => $concern === $key ? null : $key]) }}" @if($concern === $key) aria-current="page" @endif class="{{ $chip }} {{ $concern === $key ? $chipOn : $chipOff }}">{{ $label }}@if($concern === $key)<span class="sr-only"> (remove filter)</span>@endif</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-b hairline pb-4 text-sm text-ink-muted">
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
                        There are no products here yet. Browse the full collection instead.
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

document.getElementById('sort-filter').addEventListener('change', function () {
    productFilters.requestSubmit();
});
</script>
@endpush
