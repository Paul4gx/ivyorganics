@extends('layouts.main')

@section('title', 'Home')

@section('content')
    {{-- Hero --}}
    <section class="border-b hairline">
        <div class="page-container grid items-center gap-10 py-12 md:grid-cols-12 md:gap-12 md:py-20">
            <div class="reveal md:col-span-6 lg:col-span-5">
                <p class="eyebrow">Handcrafted in small batches</p>
                <h1 class="mt-4 text-display font-bold">Pure. Natural. Organic.</h1>
                <p class="mt-6 max-w-md text-lg leading-relaxed text-ink-muted">
                    Discover our handcrafted organic beauty and wellness products made with love and the finest natural ingredients.
                </p>
                <div class="mt-8">
                    <x-ui.button :href="route('products.index')" size="lg" class="cta-sheen">Shop now</x-ui.button>
                </div>
            </div>

            <div class="md:col-span-6 lg:col-span-7">
                <div class="relative mx-auto max-w-md md:max-w-none">
                    <div class="absolute inset-x-6 -bottom-4 top-6 rounded-card bg-forest-100" aria-hidden="true"></div>
                    {{-- The hero photo contains printed text, so it is shown whole rather than cropped. --}}
                    <img src="{{ asset('images/hero.jpg') }}" alt="Ivy Organics Shea Butter Cream body lotion bottles"
                         width="540" height="529" fetchpriority="high"
                         class="relative aspect-[540/529] w-full rounded-card object-contain md:ml-auto md:w-[85%]">
                </div>
            </div>
        </div>
    </section>

    {{-- Reassurance strip: only facts the site itself guarantees. --}}
    <section aria-label="Shopping with Ivy Organics" class="border-b hairline bg-cream-50">
        <ul class="page-container grid gap-4 py-5 text-sm text-ink sm:grid-cols-3 sm:gap-6">
            <li class="flex items-center gap-3">
                <i class="fas fa-lock text-forest-700" aria-hidden="true"></i>
                <span>Secure checkout with Paystack</span>
            </li>
            <li class="flex items-center gap-3">
                <i class="fas fa-coins text-forest-700" aria-hidden="true"></i>
                <span>Pay in naira or US dollars</span>
            </li>
            <li class="flex items-center gap-3">
                <i class="fab fa-whatsapp text-forest-700" aria-hidden="true"></i>
                <span>Questions? We reply on WhatsApp</span>
            </li>
        </ul>
    </section>

    {{-- Shop by category --}}
    @if($categories->isNotEmpty())
        <section class="section" aria-labelledby="categories-heading">
            <div class="page-container">
                <div class="flex items-end justify-between gap-6">
                    <div>
                        <p class="eyebrow">Shop by category</p>
                        <h2 id="categories-heading" class="mt-3 text-h2 font-bold">Find what your routine needs</h2>
                    </div>
                </div>

                <ul class="mt-10 grid grid-cols-2 gap-x-4 gap-y-8 md:grid-cols-3 lg:grid-cols-5">
                    @foreach($categories as $category)
                        <li>
                            <a href="{{ route('products.index', ['category' => $category['key']]) }}" class="group block">
                                <div class="overflow-hidden rounded-card bg-white ring-1 ring-inset ring-cream-300">
                                    @if($category['image'])
                                        <img src="{{ asset('storage/'.$category['image']) }}" alt="" width="500" height="500" loading="lazy" decoding="async"
                                             class="aspect-square w-full object-contain transition duration-500 ease-calm group-hover:scale-[1.03]">
                                    @endif
                                </div>
                                <p class="mt-3 font-playfair text-lg font-semibold text-forest-900 group-hover:underline group-hover:underline-offset-4">{{ $category['label'] }}</p>
                                <p class="text-sm text-ink-muted">{{ $category['count'] }} {{ Str::plural('product', $category['count']) }}</p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Featured products --}}
    <section class="section border-t hairline bg-cream-50" aria-labelledby="featured-heading">
        <div class="page-container">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">Featured</p>
                    <h2 id="featured-heading" class="mt-3 text-h2 font-bold">Customer favourites</h2>
                </div>
                <a href="{{ route('products.index') }}" class="btn-ghost -mx-3">View all products <span aria-hidden="true">&rarr;</span></a>
            </div>

            <div class="mt-10 grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 lg:grid-cols-4">
                @foreach($featuredProducts as $product)
                    <x-ui.product-card :product="$product" />
                @endforeach
            </div>
        </div>
    </section>

    {{-- Values: kept to statements the business already makes; certification claims await client confirmation. --}}
    <section class="section bg-forest-900 text-cream-100" aria-labelledby="values-heading">
        <div class="page-container">
            <h2 id="values-heading" class="max-w-xl text-h2 font-bold text-cream-50">Made by hand, with ingredients you can name</h2>

            <dl class="mt-12 grid gap-10 border-t border-white/15 pt-10 md:grid-cols-3">
                <div>
                    <dt class="font-playfair text-h3 font-semibold text-cream-50">Small batches</dt>
                    <dd class="mt-3 leading-relaxed text-forest-100">Every product is handcrafted in small batches rather than mass-produced.</dd>
                </div>
                <div>
                    <dt class="font-playfair text-h3 font-semibold text-cream-50">Familiar ingredients</dt>
                    <dd class="mt-3 leading-relaxed text-forest-100">Shea butter, goat milk, carrot extract, black soap and herbal blends.</dd>
                </div>
                <div>
                    <dt class="font-playfair text-h3 font-semibold text-cream-50">Real advice</dt>
                    <dd class="mt-3 leading-relaxed text-forest-100">Not sure what suits your skin or hair? Message us on WhatsApp and we will help you choose.</dd>
                </div>
            </dl>
        </div>
    </section>
@endsection
