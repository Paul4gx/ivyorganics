@extends('layouts.main')

@section('title', $category ? $categories[$category] : 'Products')

@section('content')
    <!-- Products Header -->
    <section class="py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <p class="uppercase tracking-[0.22em] text-xs font-semibold text-green-700 mb-3">The collection</p>
            <h1 class="text-4xl md:text-5xl font-playfair font-bold text-green-900 mb-4">{{ $category ? $categories[$category] : 'Our Organic Products' }}</h1>
            <p class="text-gray-600 max-w-2xl mx-auto">Each product is crafted with care using the finest organic ingredients nature has to offer.</p>
        </div>
    </section>

    <!-- Products Filter -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="GET" action="{{ route('products.index') }}" id="product-filters" class="grid grid-cols-1 gap-3 md:grid-cols-[1fr_auto_auto_auto] md:items-end">
            <div>
                <label for="search-products" class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                <div class="relative">
                    <input type="search" id="search-products" name="q" value="{{ $search }}" placeholder="Search by name or ingredient" class="w-full border border-gray-300 rounded-full px-4 py-2.5 pl-10 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent">
                    <div class="absolute left-3.5 top-3 text-gray-400" aria-hidden="true">
                        <i class="fas fa-search"></i>
                    </div>
                </div>
            </div>
            <div>
                <label for="category-filter" class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                <select id="category-filter" name="category" class="w-full border border-gray-300 rounded-full px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent">
                    <option value="">All categories</option>
                    @foreach($categories as $key => $label)
                        <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="sort-filter" class="block text-sm font-medium text-gray-700 mb-1">Sort by</label>
                <select id="sort-filter" name="sort" class="w-full border border-gray-300 rounded-full px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent">
                    @foreach($sorts as $key => $label)
                        <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="min-h-[44px] rounded-full bg-green-700 px-6 font-medium text-white hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-700 focus:ring-offset-2">Apply</button>
        </form>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 text-sm text-gray-600">
            <p aria-live="polite">
                @if($products->total() > 0)
                    Showing {{ $products->firstItem() }}–{{ $products->lastItem() }} of {{ $products->total() }} {{ Str::plural('product', $products->total()) }}
                @else
                    0 products found
                @endif
            </p>
            @if($hasFilters)
                <a href="{{ route('products.index') }}" class="font-medium text-green-700 underline underline-offset-4 hover:text-green-900">Clear filters</a>
            @endif
        </div>
    </section>

    <!-- Products Grid -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @if($products->count() > 0)
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8" id="products-grid">
                @foreach($products as $product)
                    <div class="product-card bg-white rounded-3xl shadow-sm ring-1 ring-green-900/5 overflow-hidden transition duration-300 hover:-translate-y-1 hover:shadow-xl" data-category="{{ $product->category }}">
                        <div class="relative h-64 overflow-hidden">
                            <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" loading="lazy" class="w-full h-full object-cover transition duration-500 hover:scale-105">
                            @if($product->category_label)
                                <div class="absolute top-3 left-3 bg-white/90 text-green-800 text-xs font-semibold px-3 py-1 rounded-full">{{ $product->category_label }}</div>
                            @endif
                        </div>
                        <div class="p-5">
                            <h3 class="font-semibold text-lg mb-1 font-playfair"><a href="{{ route('products.show', $product->id) }}" class="text-green-900 hover:text-green-700">{{ $product->name }}</a></h3>
                            <p class="text-gray-600 text-sm mb-4">{{ Str::limit($product->tagline ?: $product->description, 80) }}</p>
                            <div class="flex justify-between items-center">
                                <span class="font-semibold text-green-800">{{ format_currency($product->price) }}</span>
                                <a href="{{ route('products.show', $product->id) }}" class="text-sm font-medium text-green-700 hover:text-green-900">View Product</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-10">
                {{ $products->links() }}
            </div>
        @else
            <div class="rounded-3xl bg-white p-10 text-center ring-1 ring-green-900/5">
                <h2 class="font-playfair text-2xl font-bold text-green-900 mb-2">No products match your search</h2>
                <p class="text-gray-600 mb-6">
                    @if($search !== '')
                        We couldn't find anything for “{{ $search }}”{{ $category ? ' in '.$categories[$category] : '' }}. Try a shorter word, or browse everything.
                    @else
                        There are no products in this category yet. Browse the full collection instead.
                    @endif
                </p>
                <div class="flex flex-wrap justify-center gap-3">
                    <a href="{{ route('products.index') }}" class="inline-flex min-h-[44px] items-center rounded-full bg-green-700 px-6 font-medium text-white hover:bg-green-800">View all products</a>
                    <a href="https://wa.me/{{ preg_replace('/\D+/', '', config('services.contact.whatsapp')) }}?text={{ rawurlencode('Hello Ivy Organics, I am looking for '.($search !== '' ? $search : 'a product').'.') }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-[44px] items-center rounded-full border border-green-700 px-6 font-medium text-green-800 hover:bg-green-50">Ask us on WhatsApp</a>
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
