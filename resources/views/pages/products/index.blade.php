@extends('layouts.main')

@section('title', 'Products')

@section('content')
    <!-- Products Header -->
    <section class="py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <p class="uppercase tracking-[0.22em] text-xs font-semibold text-green-700 mb-3">The collection</p>
            <h1 class="text-4xl md:text-5xl font-playfair font-bold text-green-900 mb-4">Our Organic Products</h1>
            <p class="text-gray-600 max-w-2xl mx-auto">Each product is crafted with care using the finest organic ingredients nature has to offer.</p>
        </div>
    </section>

    <!-- Products Filter -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col md:flex-row justify-between items-center mb-8">
            <div class="mb-4 md:mb-0">
                <label for="category-filter" class="sr-only">Filter by category</label>
                <select id="category-filter" class="border border-gray-300 rounded-full px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent">
                    <option value="all">All Categories</option>
                    <option value="body-care">Body Care</option>
                    <option value="hair-care">Hair Care</option>
                    <option value="full-package">Full Package</option>
                    <option value="face-care">Face Care</option>
                    <option value="wellness">Wellness</option>
                </select>
            </div>
            <div class="relative w-full md:w-64">
                <input type="text" id="search-products" placeholder="Search products..." class="w-full border border-gray-300 rounded-full px-4 py-2 pl-10 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent">
                <div class="absolute left-3 top-2.5 text-gray-400">
                    <i class="fas fa-search"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- Products Grid -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8" id="products-grid">
            @foreach($products as $product)
                <div class="product-card bg-white rounded-3xl shadow-sm ring-1 ring-green-900/5 overflow-hidden transition duration-300 hover:-translate-y-1 hover:shadow-xl" data-category="{{ $product['category'] }}">
                    <div class="relative h-64 overflow-hidden">
                        <img src="{{ asset('storage/'.$product['image']) }}" alt="{{ $product['name'] }}" class="w-full h-full object-cover transition duration-500 hover:scale-105">
                        <div class="absolute top-3 left-3 bg-white/90 text-green-800 text-xs font-semibold px-3 py-1 rounded-full">Organic</div>
                    </div>
                    <div class="p-5">
                        <h3 class="font-semibold text-lg mb-1 font-playfair"><a href="{{ route('products.show', $product['id']) }}" class="text-green-900 hover:text-green-700">{{ $product['name'] }}</a></h3>
                        <p class="text-gray-600 text-sm mb-4">{{ Str::limit($product['description'], 60) }}</p>
                        <div class="flex justify-between items-center">
                            <span class="font-semibold text-green-800">{{ format_currency($product['price']) }}</span>
                            <a href="{{ route('products.show', $product['id']) }}" class="text-sm font-medium text-green-700 hover:text-green-900">View Product</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endsection

@push('scripts')
<script>
// Filter products by category
const categoryFilter = document.getElementById('category-filter');
const initialCategory = new URLSearchParams(window.location.search).get('category');
categoryFilter.addEventListener('change', function() {
    const category = this.value;
    const productCards = document.querySelectorAll('.product-card');
    
    productCards.forEach(card => {
        if (category === 'all' || card.dataset.category === category) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
});

if (initialCategory) {
    categoryFilter.value = initialCategory;
    categoryFilter.dispatchEvent(new Event('change'));
}

// Search products
document.getElementById('search-products').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const productCards = document.querySelectorAll('.product-card');
    
    productCards.forEach(card => {
        const name = card.querySelector('h3').textContent.toLowerCase();
        const description = card.querySelector('p').textContent.toLowerCase();
        
        if (name.includes(searchTerm) || description.includes(searchTerm)) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
});
</script>
@endpush