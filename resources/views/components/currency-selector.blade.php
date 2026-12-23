@php
    $currencies = [
        'NGN' => ['name' => 'Nigerian Naira', 'symbol' => '₦'],
        'USD' => ['name' => 'US Dollar', 'symbol' => '$'],
    ];
    $currentCurrency = get_current_currency();
@endphp

<div x-data="{ open: false }" x-on:keydown.escape="open = false; $refs.toggle.focus()" x-on:click.outside="open = false" class="relative">
    <button type="button" x-ref="toggle" x-on:click="open = !open" x-bind:aria-expanded="open.toString()" aria-haspopup="true"
            class="inline-flex min-h-tap items-center gap-1.5 rounded-full px-3 text-sm font-medium text-ink hover:bg-cream-100">
        <span class="sr-only">Currency:</span>
        <span data-currency-label>{{ $currencies[$currentCurrency]['symbol'] }} {{ $currentCurrency }}</span>
        <svg class="h-4 w-4 text-ink-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
        </svg>
    </button>

    <div x-show="open" x-cloak x-transition.opacity.duration.100ms
         class="absolute right-0 z-50 mt-2 w-52 rounded-card bg-white py-1 shadow-lift ring-1 ring-cream-300">
        @foreach($currencies as $code => $currency)
            <form method="POST" action="{{ route('currency.switch') }}">
                @csrf
                <input type="hidden" name="currency" value="{{ $code }}">
                <button type="submit" @if($code === $currentCurrency) aria-current="true" @endif
                        class="flex min-h-tap w-full items-center gap-2 px-4 text-left text-sm text-ink hover:bg-cream-100 {{ $code === $currentCurrency ? 'font-medium text-forest-900' : '' }}">
                    <span class="w-4">{{ $currency['symbol'] }}</span>
                    <span>{{ $currency['name'] }}</span>
                    @if($code === $currentCurrency)
                        <svg class="ml-auto h-4 w-4 text-forest-700" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    @endif
                </button>
            </form>
        @endforeach
    </div>
</div>
