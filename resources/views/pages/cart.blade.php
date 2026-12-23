@extends('layouts.main')

@section('title', 'Your Cart')
@section('robots', 'noindex, follow')

@section('content')
<section class="page-container pb-section pt-10 md:pt-14">
    <h1 class="text-h1 font-bold">Your cart</h1>

    @if(count($products) > 0)
        <div class="mt-8 grid gap-10 lg:grid-cols-[1fr_22rem] lg:gap-14">
            <ul class="divide-y divide-cream-300 border-y hairline">
                @foreach($products as $product)
                    <li class="flex gap-4 py-6 sm:gap-6">
                        <a href="{{ route('products.show', $product) }}" class="w-24 shrink-0 self-start overflow-hidden rounded-card bg-white ring-1 ring-inset ring-cream-300 sm:w-32" tabindex="-1" aria-hidden="true">
                            <img {{ product_image_attrs($product['image'], '128px') }} alt="" width="500" height="500" loading="lazy" class="aspect-square w-full object-contain">
                        </a>

                        <div class="flex min-w-0 flex-1 flex-col">
                            <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1">
                                <div class="min-w-0">
                                    <h2 class="font-playfair text-lg font-semibold leading-snug">
                                        <a href="{{ route('products.show', $product) }}" class="hover:underline hover:underline-offset-4">{{ $product['name'] }}</a>
                                    </h2>
                                    @if($product['size'])
                                        <p class="mt-0.5 text-sm text-ink-muted">{{ $product['size'] }}</p>
                                    @endif
                                    <p class="mt-1 text-sm text-ink-muted">{{ $prices[$product['id']]['unit_price_formatted'] }} each</p>
                                </div>
                                <span class="font-medium tabular-nums text-forest-900">{{ $prices[$product['id']]['line_total_formatted'] }}</span>
                            </div>

                            <div class="mt-auto flex flex-wrap items-center gap-2 pt-4">
                                <form action="{{ route('cart.update', $product['id']) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="quantity" value="{{ $product['quantity'] - 1 }}">
                                    <button type="submit" class="inline-flex h-tap w-tap items-center justify-center rounded-full border border-cream-300 bg-white text-forest-900 hover:bg-cream-200" aria-label="Decrease quantity of {{ $product['name'] }}">
                                        <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M3 8h10" stroke-linecap="round"/></svg>
                                    </button>
                                </form>
                                <span class="min-w-8 text-center tabular-nums" aria-label="Quantity">{{ $product['quantity'] }}</span>
                                <form action="{{ route('cart.update', $product['id']) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="quantity" value="{{ $product['quantity'] + 1 }}">
                                    <button type="submit" class="inline-flex h-tap w-tap items-center justify-center rounded-full border border-cream-300 bg-white text-forest-900 hover:bg-cream-200 disabled:opacity-40" aria-label="Increase quantity of {{ $product['name'] }}" @disabled($product['quantity'] >= \App\Services\Cart::MAX_QUANTITY)>
                                        <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M8 3v10M3 8h10" stroke-linecap="round"/></svg>
                                    </button>
                                </form>
                                <form action="{{ route('cart.remove', $product['id']) }}" method="POST" class="ml-auto">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ghost min-h-tap text-sm text-ink-muted">Remove<span class="sr-only"> {{ $product['name'] }}</span></button>
                                </form>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <aside aria-labelledby="cart-summary-heading" class="lg:sticky lg:top-36 lg:self-start">
                <div class="rounded-card bg-cream-50 p-6 ring-1 ring-inset ring-cream-300">
                    <h2 id="cart-summary-heading" class="text-h3 font-semibold">Summary</h2>
                    @if($quote['free_delivery_progress'] !== null)
                        <div class="mt-4 rounded-lg bg-forest-50 px-4 py-3 text-sm text-forest-900">
                            @if($quote['free_delivery'])
                                <p class="font-medium">Your order qualifies for free delivery.</p>
                            @else
                                <p>Spend <strong>{{ $quote['free_delivery_remaining_formatted'] }}</strong> more for free delivery.</p>
                            @endif
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-forest-100" role="presentation">
                                <div class="h-full rounded-full bg-forest-700" style="width: {{ $quote['free_delivery_progress'] }}%"></div>
                            </div>
                        </div>
                    @endif
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">Subtotal</dt>
                            <dd class="font-medium tabular-nums text-forest-900">{{ $quote['subtotal_formatted'] }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">Delivery</dt>
                            <dd class="text-ink-muted">
                                @if(! $quote['needs_delivery']) No delivery needed
                                @elseif($quote['free_delivery']) Free
                                @else Calculated at checkout
                                @endif
                            </dd>
                        </div>
                    </dl>
                    <x-ui.button :href="route('checkout')" size="lg" class="mt-6 w-full" data-fab-avoid>Go to checkout</x-ui.button>
                    <a href="{{ route('products.index') }}" class="btn-ghost mt-2 w-full">Continue shopping</a>
                </div>
            </aside>
        </div>
    @else
        <div class="mx-auto max-w-md py-16 text-center">
            <h2 class="text-h2 font-bold">Your cart is empty</h2>
            <p class="mt-3 text-ink-muted">Looks like you haven't added anything yet.</p>
            <x-ui.button :href="route('products.index')" class="mt-8">Start shopping</x-ui.button>
        </div>
    @endif
</section>
@endsection
