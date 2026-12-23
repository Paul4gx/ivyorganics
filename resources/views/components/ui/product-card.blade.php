@props(['product', 'eager' => false, 'savings' => null])

@php
    $url = route('products.show', $product);
    $eyebrow = $product->isCourse() ? 'Academy' : ($product->isBundle() ? 'Bundle' : $product->category_label);
@endphp

<article {{ $attributes->class('group relative flex flex-col') }}>
    <div class="relative overflow-hidden rounded-card bg-white ring-1 ring-inset ring-cream-300">
        @if($savings)
            <x-ui.badge tone="clay" class="absolute left-3 top-3 z-[1]">Save {{ $savings }}</x-ui.badge>
        @endif
        {{-- object-contain: many product photos carry label text that cropping would cut off. --}}
        <img {{ product_image_attrs($product->image, '(min-width: 1024px) 25vw, (min-width: 640px) 33vw, 50vw') }} alt="{{ $product->name }}"
             width="500" height="500" @if($eager) fetchpriority="high" @else loading="lazy" decoding="async" @endif
             class="aspect-square w-full object-contain transition duration-500 ease-calm group-hover:scale-[1.03]">
    </div>

    <div class="mt-4 flex flex-1 flex-col">
        @if($eyebrow)
            <p class="eyebrow">{{ $eyebrow }}</p>
        @endif
        <h3 class="mt-1.5 text-lg font-semibold leading-snug">
            {{-- The stretched link makes the whole card clickable; the form below sits above it. --}}
            <a href="{{ $url }}" class="after:absolute after:inset-0 after:rounded-card focus-visible:ring-0 focus-visible:after:ring-2 focus-visible:after:ring-clay-500">{{ $product->name }}</a>
        </h3>
        @if($product->tagline)
            <p class="mt-1 line-clamp-2 text-sm text-ink-muted">{{ $product->tagline }}</p>
        @endif

        <div class="mt-auto flex flex-col gap-3 pt-4 sm:flex-row sm:items-center sm:justify-between">
            <x-ui.price :amount="$product->price" class="text-base" />
            <form method="POST" action="{{ route('cart.add', $product->id) }}" data-quick-add data-analytics-item="{{ json_encode(analytics_item($product)) }}" class="relative z-10">
                @csrf
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn-secondary w-full whitespace-nowrap px-4 sm:w-auto">
                    <span data-label>Add to cart</span><span class="sr-only">: {{ $product->name }}</span>
                </button>
            </form>
        </div>
    </div>
</article>
