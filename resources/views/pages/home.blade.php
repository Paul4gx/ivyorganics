@extends('layouts.main')

@section('full_title', 'Ivy Organics | Handcrafted Skin, Hair & Wellness Products')
@section('canonical', route('home'))

@push('preload')
    <link rel="preload" as="image" href="{{ asset('images/hero.jpg') }}" fetchpriority="high">
@endpush

@push('structured-data')
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            array_filter([
                '@type' => 'Organization',
                '@id' => route('home').'#organization',
                'name' => 'Ivy Organics',
                'url' => route('home'),
                'logo' => asset('images/favicon.png'),
                'contactPoint' => config('services.contact.phone') ? [
                    '@type' => 'ContactPoint',
                    'telephone' => '+'.preg_replace('/\D+/', '', config('services.contact.phone')),
                    'contactType' => 'customer service',
                ] : null,
            ]),
            [
                '@type' => 'WebSite',
                '@id' => route('home').'#website',
                'name' => 'Ivy Organics',
                'url' => route('home'),
                'publisher' => ['@id' => route('home').'#organization'],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('products.index').'?q={search_term_string}'],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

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
                <x-icon name="lock" class="h-4 w-4 text-forest-700" />
                <span>Secure checkout with Paystack</span>
            </li>
            <li class="flex items-center gap-3">
                <x-icon name="coins" class="h-4 w-4 text-forest-700" />
                <span>Pay in naira or US dollars</span>
            </li>
            <li class="flex items-center gap-3">
                <x-icon name="whatsapp" class="h-4 w-4 text-forest-700" />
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
                                        <img {{ product_image_attrs($category['image'], '(min-width: 768px) 25vw, 50vw') }} alt="" width="500" height="500" loading="lazy" decoding="async"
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

    {{-- Shop by concern: only concerns that have tagged, active products --}}
    @if($concerns->isNotEmpty())
        <section class="section border-t hairline" aria-labelledby="concerns-heading">
            <div class="page-container">
                <p class="eyebrow">Shop by concern</p>
                <h2 id="concerns-heading" class="mt-3 text-h2 font-bold">What would you like help with?</h2>

                <ul class="mt-10 grid grid-cols-2 gap-4 lg:grid-cols-4">
                    @foreach($concerns as $concern)
                        <li>
                            <a href="{{ route('products.index', ['concern' => $concern['key']]) }}"
                               class="group flex h-full items-center gap-4 rounded-card bg-white p-3 ring-1 ring-inset ring-cream-300 transition hover:ring-forest-600 sm:p-4">
                                @if($concern['image'])
                                    <img {{ product_image_attrs($concern['image'], '64px') }} alt="" width="64" height="64" loading="lazy" class="h-14 w-14 shrink-0 rounded-lg object-contain sm:h-16 sm:w-16">
                                @endif
                                <span>
                                    <span class="block font-semibold leading-snug text-forest-900 group-hover:underline group-hover:underline-offset-4">{{ $concern['label'] }}</span>
                                    <span class="text-sm text-ink-muted">{{ $concern['count'] }} {{ Str::plural('product', $concern['count']) }}</span>
                                </span>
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

    {{-- Bundles: savings badge only when worked out from real item prices --}}
    @if($bundles->isNotEmpty())
        <section class="section border-t hairline" aria-labelledby="bundles-heading">
            <div class="page-container">
                <p class="eyebrow">Bundles</p>
                <h2 id="bundles-heading" class="mt-3 text-h2 font-bold">Complete routines in one order</h2>
                <div class="mt-10 grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 lg:grid-cols-3">
                    @foreach($bundles as $bundle)
                        <x-ui.product-card :product="$bundle" :savings="bundle_savings_formatted($bundle)" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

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

    {{-- Brand story: written by the client in admin settings --}}
    @if($brandStory)
        <section class="section" aria-labelledby="story-heading">
            <div class="page-container max-w-3xl">
                <p class="eyebrow">Our story</p>
                <h2 id="story-heading" class="mt-3 text-h2 font-bold">Why we started Ivy Organics</h2>
                <div class="mt-6 space-y-4 text-lg leading-relaxed text-ink-muted">
                    @foreach(preg_split('/\R{2,}/', trim($brandStory)) as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Reviews: approved reviews from verified buyers only --}}
    @if($reviews->isNotEmpty())
        <section class="section border-t hairline bg-cream-50" aria-labelledby="reviews-heading">
            <div class="page-container">
                <p class="eyebrow">Reviews</p>
                <h2 id="reviews-heading" class="mt-3 text-h2 font-bold">From verified buyers</h2>
                <ul class="mt-10 grid gap-6 md:grid-cols-3">
                    @foreach($reviews as $review)
                        <li class="flex flex-col rounded-card bg-white p-6 ring-1 ring-inset ring-cream-300">
                            <x-ui.stars :rating="$review->rating" />
                            <p class="mt-4 line-clamp-6 flex-1 text-ink">{{ $review->body }}</p>
                            <p class="mt-4 text-sm text-ink-muted">
                                {{ $review->name }} on
                                <a href="{{ route('products.show', $review->product) }}" class="text-forest-800 underline underline-offset-4">{{ $review->product->name }}</a>
                            </p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- FAQ: answers come from how the shop actually works --}}
    <section class="section border-t hairline" aria-labelledby="faq-heading">
        <div class="page-container max-w-3xl">
            <p class="eyebrow">FAQ</p>
            <h2 id="faq-heading" class="mt-3 text-h2 font-bold">Good to know</h2>
            <div class="mt-8 border-t hairline">
                <x-ui.accordion title="How much is delivery?">
                    <p>
                        Delivery depends on your state in Nigeria, or your country if you are abroad.
                        The exact cost is shown at checkout before you pay.
                    </p>
                    @if($faq['freeDeliveryNgn'])
                        <p class="mt-2">Delivery in Nigeria is free on orders over {{ app(\App\Services\CurrencyService::class)->formatAmount($faq['freeDeliveryNgn'], 'NGN') }}.</p>
                    @endif
                    @if($faq['freeDeliveryUsd'])
                        <p class="mt-2">International delivery is free on orders over {{ app(\App\Services\CurrencyService::class)->formatAmount($faq['freeDeliveryUsd'], 'USD') }}.</p>
                    @endif
                </x-ui.accordion>
                @if($faq['estimates'])
                    <x-ui.accordion title="How long does delivery take?">
                        <ul class="space-y-1">
                            @foreach($faq['estimates'] as $region => $estimate)
                                <li><span class="font-medium text-ink">{{ $region }}:</span> {{ $estimate }}</li>
                            @endforeach
                        </ul>
                    </x-ui.accordion>
                @endif
                <x-ui.accordion title="How do I pay?">
                    <p>You pay securely online with Paystack. Mastercard, Visa and Verve cards are accepted. Orders in Nigeria are charged in naira{{ $faq['international'] ? ', and international orders in US dollars' : '' }}.</p>
                </x-ui.accordion>
                @if($faq['international'])
                    <x-ui.accordion title="Do you deliver outside Nigeria?">
                        <p>Yes. Choose your country at checkout to see if we deliver there and what it costs.</p>
                    </x-ui.accordion>
                @endif
                <x-ui.accordion title="Not sure which product is right for you?">
                    <p>Message us on WhatsApp with a little about your skin or hair and we will help you choose.</p>
                </x-ui.accordion>
            </div>
        </div>
    </section>
@endsection
