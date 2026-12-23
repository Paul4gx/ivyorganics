@extends('layouts.main')

@section('title', $product->name)

@php
    $whatsapp = preg_replace('/\D+/', '', (string) config('services.contact.whatsapp'));
    $ingredients = json_decode((string) $product->ingredients, true);
    $ingredients = is_array($ingredients) ? array_filter($ingredients) : trim((string) $product->ingredients);
    $details = array_filter(['Size' => $product->size, 'Texture' => $product->texture, 'Colour' => $product->color, 'Scent' => $product->scent]);
    $features = array_values(array_filter(is_array($product->features) ? $product->features : []));
    $steps = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $product->how_to_use))));
    $images = $product->galleryImages();
    $course = $product->isCourse();
    $canBuy = $product->is_active && $product->quantity < 1;
    $reviewErrors = $errors->getBag('review');

    $summary = trim((string) $product->tagline) ?: Str::limit(trim(preg_replace('/\s+/', ' ', (string) $product->description)), 155, '…');
    $productUrl = route('products.show', $product);
    $imageUrls = array_map(fn ($path) => asset('storage/'.$path), $images);
    $crumbs = $course
        ? [['Academy', route('academy')]]
        : array_filter([['Shop', route('products.index')], $product->category_label ? [$product->category_label, route('products.index', ['category' => $product->category])] : null]);
    $crumbs[] = [$product->name, $productUrl];

    // Structured data from stored facts only: no stock level, and a rating only when approved reviews exist.
    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            array_filter([
                '@type' => 'Product',
                'name' => $product->name,
                'description' => $summary ?: null,
                'image' => $imageUrls ?: null,
                'url' => $productUrl,
                'brand' => ['@type' => 'Brand', 'name' => 'Ivy Organics'],
                'offers' => [
                    '@type' => 'Offer',
                    'url' => $productUrl,
                    'price' => number_format((float) $product->price, 2, '.', ''),
                    'priceCurrency' => 'NGN',
                ],
                'aggregateRating' => $averageRating !== null ? [
                    '@type' => 'AggregateRating',
                    'ratingValue' => $averageRating,
                    'reviewCount' => $reviews->count(),
                    'bestRating' => 5,
                    'worstRating' => 1,
                ] : null,
            ]),
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => collect(array_values($crumbs))->map(fn ($crumb, $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $crumb[0],
                    'item' => $crumb[1],
                ])->all(),
            ],
        ],
    ];

    $viewItem = analytics_item($product);
@endphp

@if($summary)
    @section('meta_description', $summary)
@endif
@section('canonical', $productUrl)
@section('og_type', 'product')
@if($imageUrls)
    @section('og_image', $imageUrls[0])
@endif

@push('structured-data')
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@push('analytics')
    <script type="application/json" data-analytics-event="view_item">{!! json_encode([
        'currency' => $viewItem['currency'],
        'value' => $viewItem['price'],
        'items' => [array_filter(array_diff_key($viewItem, ['currency' => 1]), fn ($v) => $v !== null)],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<div class="page-container pt-6">
    <nav aria-label="Breadcrumb" class="text-sm text-ink-muted">
        <ol class="flex flex-wrap items-center gap-x-2">
            @if($course)
                <li><a href="{{ route('academy') }}" class="hover:text-forest-800 hover:underline">Academy</a></li>
            @else
                <li><a href="{{ route('products.index') }}" class="hover:text-forest-800 hover:underline">Shop</a></li>
                @if($product->category_label)
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('products.index', ['category' => $product->category]) }}" class="hover:text-forest-800 hover:underline">{{ $product->category_label }}</a></li>
                @endif
            @endif
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="truncate text-ink">{{ $product->name }}</li>
        </ol>
    </nav>
</div>

<section class="page-container grid gap-10 pb-section pt-6 md:grid-cols-2 lg:gap-16">
    {{-- Gallery --}}
    <div class="md:sticky md:top-36 md:self-start" x-data="{ active: 0 }">
        <div class="overflow-hidden rounded-card bg-white ring-1 ring-inset ring-cream-300">
            @forelse($images as $index => $path)
                <img {{ product_image_attrs($path, '(min-width: 768px) 50vw, 100vw') }} alt="{{ $product->name }}{{ $index ? ' – photo '.($index + 1) : '' }}"
                     width="600" height="600" @if($index === 0) fetchpriority="high" @else loading="lazy" @endif
                     x-show="active === {{ $index }}" @if($index) x-cloak @endif
                     class="aspect-square w-full object-contain">
            @empty
                <div class="flex aspect-square items-center justify-center text-ink-muted">No image available</div>
            @endforelse
        </div>
        @if(count($images) > 1)
            <ul class="mt-3 flex gap-3 overflow-x-auto pb-1" aria-label="Product photos">
                @foreach($images as $index => $path)
                    <li class="shrink-0">
                        <button type="button" x-on:click="active = {{ $index }}" x-bind:aria-pressed="(active === {{ $index }}).toString()"
                                class="block h-16 w-16 overflow-hidden rounded-lg bg-white ring-1 ring-inset ring-cream-300 aria-pressed:ring-2 aria-pressed:ring-forest-700 sm:h-20 sm:w-20">
                            <img {{ product_image_attrs($path, '80px') }} alt="" width="80" height="80" loading="lazy" class="h-full w-full object-contain">
                            <span class="sr-only">Show photo {{ $index + 1 }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Buy box --}}
    <div>
        <p class="eyebrow">{{ $course ? 'Academy course' : ($product->isBundle() ? 'Bundle' : $product->category_label) }}</p>
        <h1 class="mt-3 text-h1 font-bold">{{ $product->name }}</h1>

        @if($averageRating)
            <a href="#reviews" class="mt-2 inline-flex items-center gap-2 text-sm text-ink-muted hover:text-forest-800">
                <x-ui.stars :rating="$averageRating" />
                <span>{{ $averageRating }} out of 5 · {{ $reviews->count() }} {{ Str::plural('review', $reviews->count()) }}</span>
            </a>
        @endif

        @if($product->tagline)
            <p class="mt-3 text-lg text-ink-muted">{{ $product->tagline }}</p>
        @endif

        <div class="mt-6 flex flex-wrap items-baseline gap-x-4 gap-y-1">
            <x-ui.price :amount="$product->price" class="text-2xl" />
            @if($product->size)
                <span class="text-sm text-ink-muted">{{ $product->size }}</span>
            @endif
            @if($savings)
                <x-ui.badge tone="clay">Save {{ $savings }} compared with buying separately</x-ui.badge>
            @endif
        </div>

        @if($features)
            <ul class="mt-6 space-y-2" aria-label="Key benefits">
                @foreach(array_slice($features, 0, 3) as $feature)
                    <li class="flex gap-3 text-ink">
                        <svg class="mt-1 h-4 w-4 shrink-0 text-forest-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 011.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
                        <span>{{ $feature }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        @if($components->isNotEmpty())
            <div class="mt-6 rounded-card border hairline bg-white p-4">
                <h2 class="text-base font-semibold">What's inside</h2>
                <ul class="mt-3 space-y-3">
                    @foreach($components as $inside)
                        <li class="flex items-center gap-3">
                            <img {{ product_image_attrs($inside->image, '48px') }} alt="" width="48" height="48" loading="lazy" class="h-12 w-12 shrink-0 rounded-lg object-contain ring-1 ring-inset ring-cream-300">
                            <a href="{{ route('products.show', $inside) }}" class="flex-1 text-sm font-medium text-ink hover:text-forest-800 hover:underline">
                                @if($inside->bundle_quantity > 1){{ $inside->bundle_quantity }} × @endif{{ $inside->name }}
                            </a>
                            <x-ui.price :amount="$inside->price" class="text-sm text-ink-muted" />
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mt-8 border-t hairline pt-8">
            @if(! $product->is_active)
                <p class="rounded-lg bg-cream-200 px-4 py-3 text-ink">This product is currently unavailable.</p>
            @elseif($product->quantity > 0)
                <p class="mb-4 text-sm text-ink-muted">You have this in your cart. Change the quantity or go to checkout.</p>
                <form action="{{ route('cart.update', $product->id) }}" method="POST" id="update-cart-form" data-sticky-buy-target class="flex flex-wrap items-center gap-3">
                    @csrf
                    <x-ui.quantity :value="$product->quantity" :min="0" id="quantity-input" />
                    <x-ui.button type="submit" variant="secondary">Update cart</x-ui.button>
                    <x-ui.button :href="route('checkout')" data-fab-avoid>Go to checkout</x-ui.button>
                </form>
            @else
                <form action="{{ route('cart.add', $product->id) }}" method="POST" id="add-to-cart-form" data-quick-add data-analytics-item="{{ json_encode(analytics_item($product)) }}" data-sticky-buy-target class="flex flex-wrap items-center gap-3">
                    @csrf
                    <x-ui.quantity id="quantity-input" />
                    <button type="submit" data-fab-avoid class="btn-primary btn-lg flex-1 sm:flex-none"><span data-label>Add to cart</span></button>
                </form>
                <p x-data="{ added: false }" x-on:cart:updated.window="if ($event.detail?.source === 'page') added = true" x-show="added" x-cloak class="mt-4 text-sm">
                    Added to your cart. <a href="{{ route('cart') }}" data-cart-link class="font-medium text-forest-800 underline underline-offset-4">View cart</a>
                    or <a href="{{ route('checkout') }}" class="font-medium text-forest-800 underline underline-offset-4">go to checkout</a>.
                </p>
            @endif

            @if($course)
                <p class="mt-5 text-sm text-ink-muted">This is a course, so there is no delivery fee.</p>
            @elseif($deliveryEstimates)
                <p class="mt-5 text-sm text-ink-muted">
                    <span class="font-medium text-ink">Delivery time:</span>
                    @foreach($deliveryEstimates as $region => $estimate)
                        {{ $region }} {{ $estimate }}@unless($loop->last) · @endunless
                    @endforeach
                </p>
            @endif

            <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Hello Ivy Organics, I would like to enquire about '.$product->name.'.') }}" target="_blank" rel="noopener noreferrer"
               class="mt-4 inline-flex min-h-tap items-center gap-2 text-sm font-medium text-forest-800 hover:underline hover:underline-offset-4">
                <x-icon name="whatsapp" class="h-5 w-5" /> Questions? Ask us on WhatsApp
            </a>
        </div>

        <div class="mt-8 border-t hairline">
            @if($product->description)
                <x-ui.accordion title="Description" open>
                    <div class="whitespace-pre-line">{{ $product->description }}</div>
                </x-ui.accordion>
            @endif

            @if($features)
                <x-ui.accordion title="Benefits">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach($features as $feature)
                            <li>{{ $feature }}</li>
                        @endforeach
                    </ul>
                </x-ui.accordion>
            @endif

            @if($steps)
                <x-ui.accordion title="How to use">
                    @if(count($steps) > 1)
                        <ol class="list-decimal space-y-1 pl-5">
                            @foreach($steps as $step)
                                <li>{{ $step }}</li>
                            @endforeach
                        </ol>
                    @else
                        <p>{{ $steps[0] }}</p>
                    @endif
                </x-ui.accordion>
            @endif

            @if(!empty($ingredients))
                <x-ui.accordion title="Ingredients">
                    @if(is_array($ingredients))
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach($ingredients as $ingredient)
                                <li>{{ is_array($ingredient) ? implode(', ', $ingredient) : $ingredient }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="whitespace-pre-line">{{ $ingredients }}</p>
                    @endif
                </x-ui.accordion>
            @endif

            @if($product->perfect_for)
                <x-ui.accordion title="Perfect for">
                    <p>{{ $product->perfect_for }}</p>
                </x-ui.accordion>
            @endif

            @if($details)
                <x-ui.accordion title="Details">
                    <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2">
                        @foreach($details as $label => $value)
                            <dt class="font-medium text-ink">{{ $label }}</dt>
                            <dd>{{ $value }}</dd>
                        @endforeach
                    </dl>
                </x-ui.accordion>
            @endif

            @unless($course)
                <x-ui.accordion title="Delivery">
                    @if($deliveryEstimates)
                        <ul class="mb-3 space-y-1">
                            @foreach($deliveryEstimates as $region => $estimate)
                                <li><span class="font-medium text-ink">{{ $region }}:</span> {{ $estimate }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <p>Delivery cost depends on your state or country and is shown at checkout before you pay. See our <a href="{{ route('legal.shipping') }}" class="text-forest-800 underline underline-offset-4">shipping policy</a>.</p>
                </x-ui.accordion>
            @endunless
        </div>
    </div>
</section>

{{-- Reviews --}}
<section id="reviews" class="section scroll-mt-36 border-t hairline" aria-labelledby="reviews-heading">
    <div class="page-container grid gap-10 lg:grid-cols-[1fr_24rem]">
        <div>
            <h2 id="reviews-heading" class="text-h2 font-bold">Reviews</h2>
            @if($reviews->isEmpty())
                <p class="mt-4 text-ink-muted">No reviews yet. If you have bought this, we would love to hear what you think.</p>
            @else
                <p class="mt-3 flex items-center gap-2 text-ink-muted">
                    <x-ui.stars :rating="$averageRating" />
                    {{ $averageRating }} out of 5 from {{ $reviews->count() }} verified {{ Str::plural('buyer', $reviews->count()) }}
                </p>
                <ul class="mt-8 space-y-6">
                    @foreach($reviews as $review)
                        <li class="border-b hairline pb-6">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <x-ui.stars :rating="$review->rating" />
                                <span class="font-medium text-ink">{{ $review->name }}</span>
                                <x-ui.badge tone="forest">Verified buyer</x-ui.badge>
                            </div>
                            <p class="mt-3 whitespace-pre-line">{{ $review->body }}</p>
                            <p class="mt-2 text-sm text-ink-muted">{{ $review->approved_at?->format('j F Y') }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div>
            @if(session('review_submitted'))
                <p class="rounded-card bg-forest-50 px-5 py-4 text-forest-900" role="status">
                    Thank you! Your review has been sent and will appear once we have checked it.
                </p>
            @else
                <details class="group rounded-card border hairline bg-white p-5" @if($reviewErrors->any()) open @endif>
                    <summary class="flex min-h-tap cursor-pointer list-none items-center justify-between font-semibold text-ink">
                        Write a review
                        <span class="text-xl text-ink-muted transition group-open:rotate-45" aria-hidden="true">+</span>
                    </summary>
                    <p class="mt-2 text-sm text-ink-muted">Reviews are for verified buyers. Enter the order number from your confirmation email and the email you ordered with.</p>
                    <form method="POST" action="{{ route('reviews.store', $product) }}" class="mt-5 space-y-4" novalidate>
                        @csrf
                        @foreach([
                            ['order_number', 'Order number', 'text', 'e.g. IVY-20260101-ABC123'],
                            ['email', 'Email', 'email', ''],
                            ['name', 'Your name (shown with the review)', 'text', ''],
                        ] as [$field, $label, $type, $placeholder])
                            <div>
                                <label for="review-{{ $field }}" class="field-label">{{ $label }}</label>
                                <input type="{{ $type }}" id="review-{{ $field }}" name="{{ $field }}" value="{{ old($field) }}" placeholder="{{ $placeholder }}" required
                                       class="field-input mt-1" @if($reviewErrors->has($field)) aria-invalid="true" aria-describedby="review-{{ $field }}-error" @endif>
                                @if($reviewErrors->has($field))
                                    <p id="review-{{ $field }}-error" class="field-error">{{ $reviewErrors->first($field) }}</p>
                                @endif
                            </div>
                        @endforeach
                        <fieldset>
                            <legend class="field-label">Rating</legend>
                            <div class="mt-1 flex flex-wrap gap-2">
                                @for($star = 5; $star >= 1; $star--)
                                    <label class="inline-flex min-h-tap cursor-pointer items-center gap-2 rounded-full border border-cream-300 bg-white px-3 text-sm has-[:checked]:border-forest-700 has-[:checked]:bg-forest-50">
                                        <input type="radio" name="rating" value="{{ $star }}" @checked((int) old('rating') === $star) class="text-forest-700 focus:ring-forest-600" required>
                                        {{ $star }} {{ Str::plural('star', $star) }}
                                    </label>
                                @endfor
                            </div>
                            @if($reviewErrors->has('rating'))
                                <p class="field-error">{{ $reviewErrors->first('rating') }}</p>
                            @endif
                        </fieldset>
                        <div>
                            <label for="review-body" class="field-label">Your review</label>
                            <textarea id="review-body" name="body" rows="4" required maxlength="2000" class="field-input mt-1"
                                      @if($reviewErrors->has('body')) aria-invalid="true" aria-describedby="review-body-error" @endif>{{ old('body') }}</textarea>
                            @if($reviewErrors->has('body'))
                                <p id="review-body-error" class="field-error">{{ $reviewErrors->first('body') }}</p>
                            @endif
                        </div>
                        <button type="submit" class="btn-primary w-full">Send review</button>
                    </form>
                </details>
            @endif
        </div>
    </div>
</section>

@if($pairs->isNotEmpty())
    <section class="section border-t hairline bg-cream-100" aria-labelledby="pairs-heading">
        <div class="page-container">
            <h2 id="pairs-heading" class="text-h2 font-bold">Pairs well with</h2>
            <div class="mt-10 grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 lg:grid-cols-4">
                @foreach($pairs as $pair)
                    <x-ui.product-card :product="$pair" />
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- Sticky mobile bar --}}
@if($product->is_active)
    <div data-sticky-buy inert
         class="fixed inset-x-0 bottom-0 z-[55] translate-y-full border-t hairline bg-cream-50/95 px-4 py-3 backdrop-blur-md transition-transform duration-300 ease-calm data-[visible]:translate-y-0 md:hidden">
        <div class="flex items-center gap-3">
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-ink">{{ $product->name }}</p>
                <x-ui.price :amount="$product->price" class="text-sm" />
            </div>
            @if($canBuy)
                <button type="submit" form="add-to-cart-form" data-fab-avoid class="btn-primary shrink-0"><span data-label>Add to cart</span></button>
            @else
                <x-ui.button :href="route('checkout')" class="shrink-0" data-fab-avoid>Go to checkout</x-ui.button>
            @endif
        </div>
    </div>
@endif
@endsection
