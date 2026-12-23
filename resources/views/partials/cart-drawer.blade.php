@if($products->isEmpty())
    <div class="flex flex-1 flex-col items-center justify-center py-12 text-center">
        <p class="text-lg text-ink">Your cart is empty.</p>
        <x-ui.button :href="route('products.index')" class="mt-6">Shop all products</x-ui.button>
    </div>
@else
    @if($quote['free_delivery_progress'] !== null)
        <div class="mb-4 rounded-lg bg-forest-50 px-4 py-3 text-sm text-forest-900">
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

    <ul class="divide-y divide-cream-200" aria-label="Items in your cart">
        @foreach($products as $product)
            @php $price = $prices[$product->id] ?? null; @endphp
            <li class="flex gap-4 py-4">
                <a href="{{ route('products.show', $product) }}" class="block h-20 w-20 shrink-0 overflow-hidden rounded-lg bg-white ring-1 ring-inset ring-cream-300">
                    <img {{ product_image_attrs($product->image, '80px') }} alt="" width="80" height="80" loading="lazy" class="h-full w-full object-contain">
                </a>
                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-3">
                        <a href="{{ route('products.show', $product) }}" class="font-medium leading-snug text-ink hover:text-forest-800">{{ $product->name }}</a>
                        <span class="shrink-0 font-medium">{{ $price['line_total_formatted'] ?? '' }}</span>
                    </div>
                    <p class="mt-0.5 text-sm text-ink-muted">
                        {{ $price['unit_price_formatted'] ?? '' }} each
                        @if($product->isCourse()) · No delivery needed @endif
                    </p>
                    <div class="mt-2 flex items-center justify-between gap-2">
                        <div class="flex items-center rounded-full border border-cream-300 bg-white">
                            <form method="POST" action="{{ route('cart.update', $product->id) }}" data-drawer-action="update">
                                @csrf
                                <input type="hidden" name="quantity" value="{{ $product->quantity - 1 }}">
                                <button type="submit" class="inline-flex h-tap w-tap items-center justify-center rounded-full text-forest-900 hover:bg-cream-100">
                                    <span aria-hidden="true">−</span><span class="sr-only">Decrease quantity of {{ $product->name }}</span>
                                </button>
                            </form>
                            <span class="min-w-8 text-center text-sm font-medium" aria-label="Quantity">{{ $product->quantity }}</span>
                            <form method="POST" action="{{ route('cart.update', $product->id) }}" data-drawer-action="update">
                                @csrf
                                <input type="hidden" name="quantity" value="{{ min($product->quantity + 1, \App\Services\Cart::MAX_QUANTITY) }}">
                                <button type="submit" @disabled($product->quantity >= \App\Services\Cart::MAX_QUANTITY) class="inline-flex h-tap w-tap items-center justify-center rounded-full text-forest-900 hover:bg-cream-100 disabled:opacity-40">
                                    <span aria-hidden="true">+</span><span class="sr-only">Increase quantity of {{ $product->name }}</span>
                                </button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('cart.remove', $product->id) }}" data-drawer-action="remove">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="min-h-tap px-2 text-sm text-ink-muted underline underline-offset-4 hover:text-clay-600">
                                Remove<span class="sr-only"> {{ $product->name }}</span>
                            </button>
                        </form>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>

    @if($suggestions->isNotEmpty())
        <section class="mt-4 border-t hairline pt-5" aria-labelledby="drawer-suggestions-heading">
            <h3 id="drawer-suggestions-heading" class="text-base font-semibold">Pairs well with</h3>
            <ul class="mt-3 space-y-3">
                @foreach($suggestions as $suggestion)
                    <li class="flex items-center gap-3">
                        <a href="{{ route('products.show', $suggestion) }}" class="block h-14 w-14 shrink-0 overflow-hidden rounded-lg bg-white ring-1 ring-inset ring-cream-300">
                            <img {{ product_image_attrs($suggestion->image, '56px') }} alt="" width="56" height="56" loading="lazy" class="h-full w-full object-contain">
                        </a>
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('products.show', $suggestion) }}" class="line-clamp-1 text-sm font-medium text-ink hover:text-forest-800">{{ $suggestion->name }}</a>
                            <x-ui.price :amount="$suggestion->price" class="text-sm" />
                        </div>
                        <form method="POST" action="{{ route('cart.add', $suggestion->id) }}" data-quick-add data-analytics-item="{{ json_encode(analytics_item($suggestion)) }}">
                            @csrf
                            <button type="submit" class="btn-secondary px-4"><span data-label>Add</span><span class="sr-only"> {{ $suggestion->name }}</span></button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="sticky -bottom-4 -mx-5 -mb-4 mt-auto border-t hairline bg-cream-50 px-5 pb-5 pt-4">
        <dl class="space-y-1 text-sm">
            <div class="flex justify-between text-base">
                <dt class="font-medium">Subtotal</dt>
                <dd class="font-semibold">{{ $quote['subtotal_formatted'] }}</dd>
            </div>
            <div class="flex justify-between text-ink-muted">
                <dt>Delivery</dt>
                <dd>
                    @if(! $quote['needs_delivery']) No delivery needed
                    @elseif($quote['free_delivery']) Free
                    @else Calculated at checkout
                    @endif
                </dd>
            </div>
        </dl>
        <x-ui.button :href="route('checkout')" size="lg" class="mt-4 w-full">Checkout</x-ui.button>
        <a href="{{ route('cart') }}" class="mt-2 flex min-h-tap items-center justify-center text-sm font-medium text-forest-800 underline underline-offset-4">View full cart</a>
    </div>
@endif
