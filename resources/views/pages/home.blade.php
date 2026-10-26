@extends('layouts.main')

@section('title', 'Home')

@section('content')
    <section class="relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-24">
            <div class="md:flex items-center gap-12">
                <div class="md:w-1/2 mb-12 md:mb-0">
                    <p class="uppercase tracking-[0.22em] text-xs font-semibold text-green-700 mb-4">Handcrafted in small batches</p>
                    <h1 class="text-4xl md:text-6xl font-playfair font-bold text-green-900 leading-tight mb-6">Pure. Natural. Organic.</h1>
                    <p class="text-lg text-gray-600 mb-8 max-w-lg">Discover our handcrafted organic beauty and wellness products made with love and the finest natural ingredients.</p>
                    <a href="{{ route('products.index') }}" class="inline-block bg-green-700 hover:bg-green-800 text-white font-medium py-3 px-8 rounded-full transition-all duration-300 animate-shine-button relative"><span class="relative z-10">Shop Now</span></a>
                </div>
                <div class="md:w-1/2 flex justify-center">
                    <div class="relative">
                        <div class="absolute -inset-4 rounded-[2rem] bg-green-700/10"></div>
                        <img src="{{ asset('images/hero.jpg') }}" alt="Organic Products" class="relative w-72 h-80 md:w-96 md:h-[28rem] object-cover rounded-[2rem] shadow-2xl">
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-playfair font-bold text-green-800 mb-4">Our Featured Products</h2>
            <p class="text-gray-600 max-w-2xl mx-auto">Each product is carefully crafted with organic ingredients to nourish your body and soul.</p>
        </div>
        
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
            {{-- @dd($featuredProducts) --}}
            @foreach($featuredProducts as $product)
                <div class="product-card bg-white rounded-3xl shadow-sm ring-1 ring-green-900/5 overflow-hidden transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                    <div class="relative h-64 overflow-hidden">
                        <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" class="w-full h-full object-cover transition duration-500 hover:scale-105">
                        <div class="absolute top-3 left-3 bg-white/90 text-green-800 text-xs font-semibold px-3 py-1 rounded-full">Organic</div>
                    </div>
                    <div class="p-5">
                        <h3 class="font-semibold text-lg mb-1 font-playfair"><a href="{{ route('products.show', $product->id) }}" class="text-green-900 hover:text-green-700">{{ $product->name}}</a></h3>
                        <p class="text-gray-600 text-sm mb-4">{{ Str::limit($product->tagline, 60) }}</p>
                        <div class="flex justify-between items-center">
                            <span class="font-semibold text-green-800">{{ format_currency($product->price) }}</span>
                            <a href="{{ route('products.show', $product->id) }}" class="text-sm font-medium text-green-700 hover:text-green-900">View Product</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        
        <div class="text-center mt-12">
            <a href="{{ route('products.index') }}" class="inline-block border-2 border-green-700 text-green-700 hover:bg-green-700 hover:text-white font-medium py-3 px-8 rounded-full transition duration-300">View All Products</a>
        </div>
    </section>
    <section class="bg-green-900 text-white py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-playfair font-bold mb-4">Why Choose Ivy Organics?</h2>
                <p class="text-green-100 max-w-2xl mx-auto">We're committed to your well-being and the health of our planet.</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="text-center p-8 rounded-3xl bg-white/5 ring-1 ring-white/10">
                    <div class="w-14 h-14 bg-green-700 rounded-2xl flex items-center justify-center mx-auto mb-5">
                        <i class="fas fa-leaf text-xl"></i>
                    </div>
                    <h3 class="text-xl font-playfair font-semibold mb-3">100% Organic</h3>
                    <p class="text-green-100">All our ingredients are certified organic, free from harmful chemicals and pesticides.</p>
                </div>
                
                <div class="text-center p-8 rounded-3xl bg-white/5 ring-1 ring-white/10">
                    <div class="w-14 h-14 bg-green-700 rounded-2xl flex items-center justify-center mx-auto mb-5">
                        <i class="fas fa-recycle text-xl"></i>
                    </div>
                    <h3 class="text-xl font-playfair font-semibold mb-3">Eco-Friendly</h3>
                    <p class="text-green-100">Sustainable packaging and ethical sourcing to minimize our environmental impact.</p>
                </div>
                
                <div class="text-center p-8 rounded-3xl bg-white/5 ring-1 ring-white/10">
                    <div class="w-14 h-14 bg-green-700 rounded-2xl flex items-center justify-center mx-auto mb-5">
                        <i class="fas fa-heart text-xl"></i>
                    </div>
                    <h3 class="text-xl font-playfair font-semibold mb-3">Cruelty-Free</h3>
                    <p class="text-green-100">Never tested on animals. We love all creatures great and small.</p>
                </div>
            </div>
        </div>
    </section>
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-playfair font-bold text-green-800 mb-4">What Our Customers Say</h2>
            <p class="text-gray-600 max-w-2xl mx-auto">Real experiences from people who love our products.</p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="bg-white p-6 rounded-3xl shadow-sm ring-1 ring-green-900/5">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 rounded-full bg-green-100 text-green-800 font-semibold flex items-center justify-center mr-4">SJ</div>
                    <div>
                        <h4 class="font-semibold">Sarah Johnson</h4>
                        <div class="flex text-yellow-400">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                </div>
                <p class="text-gray-600 italic">"The lavender body oil is divine! It's become part of my nightly routine and helps me sleep so much better."</p>
            </div>
            
            <div class="bg-white p-6 rounded-3xl shadow-sm ring-1 ring-green-900/5">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 rounded-full bg-green-100 text-green-800 font-semibold flex items-center justify-center mr-4">EC</div>
                    <div>
                        <h4 class="font-semibold">Emily Chen</h4>
                        <div class="flex text-yellow-400">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                </div>
                <p class="text-gray-600 italic">"I've struggled with sensitive skin for years. Ivy Organics is the only brand that doesn't cause irritation. Love their products!"</p>
            </div>
            
            <div class="bg-white p-6 rounded-3xl shadow-sm ring-1 ring-green-900/5">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 rounded-full bg-green-100 text-green-800 font-semibold flex items-center justify-center mr-4">MB</div>
                    <div>
                        <h4 class="font-semibold">Michael Brown</h4>
                        <div class="flex text-yellow-400">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                        </div>
                    </div>
                </div>
                <p class="text-gray-600 italic">"The herbal tea blend is amazing. I drink it every evening and it helps me unwind after a long day at work."</p>
            </div>
        </div>
    </section>
@endsection