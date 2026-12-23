@extends('layouts.main')

@section('title', $product->name)

@php
    $whatsapp = preg_replace('/\D+/', '', (string) config('services.contact.whatsapp'));
    $ingredients = json_decode((string) $product->ingredients, true);
    $ingredients = is_array($ingredients) ? array_filter($ingredients) : trim((string) $product->ingredients);
    $details = array_filter(['Size' => $product->size, 'Texture' => $product->texture, 'Colour' => $product->color, 'Scent' => $product->scent]);
@endphp

@section('content')
<div class="page-container pt-6">
    <nav aria-label="Breadcrumb" class="text-sm text-ink-muted">
        <ol class="flex flex-wrap items-center gap-x-2">
            <li><a href="{{ route('products.index') }}" class="hover:text-forest-800 hover:underline">Shop</a></li>
            @if($product->category_label)
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('products.index', ['category' => $product->category]) }}" class="hover:text-forest-800 hover:underline">{{ $product->category_label }}</a></li>
            @endif
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="truncate text-ink">{{ $product->name }}</li>
        </ol>
    </nav>
</div>

<section class="page-container grid gap-10 pb-section pt-6 md:grid-cols-2 lg:gap-16">
    <div class="md:sticky md:top-28 md:self-start">
        <div class="overflow-hidden rounded-card bg-white ring-1 ring-inset ring-cream-300">
            @if($product->image)
                <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" width="500" height="500" fetchpriority="high"
                     class="aspect-square w-full object-contain">
            @else
                <div class="flex aspect-square items-center justify-center text-ink-muted">No image available</div>
            @endif
        </div>
    </div>

    <div>
        @if($product->category_label)
            <p class="eyebrow">{{ $product->category_label }}</p>
        @endif
        <h1 class="mt-3 text-h1 font-bold">{{ $product->name }}</h1>
        @if($product->tagline)
            <p class="mt-3 text-lg text-ink-muted">{{ $product->tagline }}</p>
        @endif

        <div class="mt-6 flex items-baseline gap-4">
            <x-ui.price :amount="$product->price" class="text-2xl" />
            @if($product->size)
                <span class="text-sm text-ink-muted">{{ $product->size }}</span>
            @endif
        </div>

        <div class="mt-8 border-t hairline pt-8">
            @if(! $product->is_active)
                <p class="rounded-lg bg-cream-200 px-4 py-3 text-ink">This product is currently unavailable.</p>
            @elseif($product->quantity > 0)
                <p class="mb-4 text-sm text-ink-muted">You have this in your cart. Change the quantity or go to checkout.</p>
                <form action="{{ route('cart.update', $product->id) }}" method="POST" id="update-cart-form" class="flex flex-wrap items-center gap-3">
                    @csrf
                    <x-ui.quantity :value="$product->quantity" :min="0" id="quantity-input" />
                    <x-ui.button type="submit" variant="secondary">Update cart</x-ui.button>
                    <x-ui.button :href="route('checkout')">Go to checkout</x-ui.button>
                </form>
            @else
                <form action="{{ route('cart.add', $product->id) }}" method="POST" id="add-to-cart-form" data-quick-add class="flex flex-wrap items-center gap-3">
                    @csrf
                    <x-ui.quantity id="quantity-input" />
                    <button type="submit" class="btn-primary btn-lg flex-1 sm:flex-none"><span data-label>Add to cart</span></button>
                </form>
                <p x-data="{ added: false }" x-on:cart:updated.window="added = true" x-show="added" x-cloak class="mt-4 text-sm">
                    Added to your cart. <a href="{{ route('cart') }}" class="font-medium text-forest-800 underline underline-offset-4">View cart</a>
                    or <a href="{{ route('checkout') }}" class="font-medium text-forest-800 underline underline-offset-4">go to checkout</a>.
                </p>
            @endif

            <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Hello Ivy Organics, I would like to enquire about '.$product->name.'.') }}" target="_blank" rel="noopener noreferrer"
               class="mt-6 inline-flex min-h-tap items-center gap-2 text-sm font-medium text-forest-800 hover:underline hover:underline-offset-4">
                <i class="fab fa-whatsapp text-lg" aria-hidden="true"></i> Questions? Ask us on WhatsApp
            </a>
        </div>

        <div class="mt-8 border-t hairline">
            @if($product->description)
                <x-ui.accordion title="Description" open>
                    <div class="whitespace-pre-line">{{ $product->description }}</div>
                </x-ui.accordion>
            @endif

            @if(!empty($product->features) && is_array($product->features))
                <x-ui.accordion title="Features">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach($product->features as $feature)
                            <li>{{ $feature }}</li>
                        @endforeach
                    </ul>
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

            <x-ui.accordion title="Delivery">
                <p>Delivery cost depends on your state or country and is shown at checkout before you pay. See our <a href="{{ route('legal.shipping') }}" class="text-forest-800 underline underline-offset-4">shipping policy</a>.</p>
            </x-ui.accordion>
        </div>
    </div>
</section>

@if($relatedProducts->isNotEmpty())
    <section class="section border-t hairline bg-cream-50" aria-labelledby="related-heading">
        <div class="page-container">
            <h2 id="related-heading" class="text-h2 font-bold">You may also like</h2>
            <div class="mt-10 grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 lg:grid-cols-4">
                @foreach($relatedProducts as $related)
                    <x-ui.product-card :product="$related" />
                @endforeach
            </div>
        </div>
    </section>
@endif
@endsection
