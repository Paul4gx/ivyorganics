@php
    $searchTerm = request()->routeIs('products.index') ? request('q') : null;
    $onShop = request()->routeIs('products.*');
@endphp

<header class="sticky top-0 z-50 border-b hairline bg-cream-50/95 backdrop-blur-md"
        x-data="{ mobileMenuOpen: false, searchOpen: false }"
        x-on:keydown.escape="mobileMenuOpen = false; searchOpen = false">
    <div class="page-container">
        <div class="flex h-14 items-center justify-between gap-3 md:h-20 md:gap-6">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-forest-700 text-white sm:h-9 sm:w-9">
                    <i class="fas fa-leaf text-sm" aria-hidden="true"></i>
                </span>
                <span class="whitespace-nowrap font-playfair text-xl font-bold tracking-tight text-forest-800 sm:text-2xl">Ivy Organics</span>
            </a>

            <form action="{{ route('products.index') }}" method="GET" role="search" class="hidden max-w-md flex-1 md:block">
                <label for="header-search" class="sr-only">Search products</label>
                <div class="relative">
                    <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="9" r="6"/><path d="M14 14l4 4" stroke-linecap="round"/></svg>
                    <input type="search" id="header-search" name="q" value="{{ $searchTerm }}" placeholder="Search products"
                           class="field-input mt-0 rounded-full pl-11">
                </div>
            </form>

            <nav aria-label="Main" class="hidden md:flex md:items-center md:gap-1">
                <x-nav-link href="{{ route('products.index') }}" :active="$onShop">Shop</x-nav-link>
                <x-nav-link href="{{ route('academy') }}" :active="request()->routeIs('academy')">Academy</x-nav-link>
                <x-currency-selector />
                <a href="{{ route('cart') }}" data-cart-link class="relative inline-flex h-tap w-tap items-center justify-center rounded-full text-forest-900 hover:bg-cream-100">
                    <i class="fas fa-shopping-bag text-lg" aria-hidden="true"></i>
                    <span class="sr-only">Cart</span>
                    <span data-cart-count @if($cartCount < 1) hidden @endif class="absolute right-0 top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-forest-700 px-1 text-xs text-white">{{ $cartCount }}</span>
                </a>
            </nav>

            <div class="flex items-center md:hidden">
                <button type="button" x-on:click="searchOpen = !searchOpen; mobileMenuOpen = false; if (searchOpen) $nextTick(() => $refs.mobileSearch.focus())"
                        class="inline-flex h-tap w-tap items-center justify-center rounded-full text-forest-900"
                        aria-controls="mobile-search" x-bind:aria-expanded="searchOpen.toString()">
                    <span class="sr-only">Search</span>
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="9" r="6"/><path d="M14 14l4 4" stroke-linecap="round"/></svg>
                </button>
                <a href="{{ route('cart') }}" data-cart-link class="relative inline-flex h-tap w-tap items-center justify-center text-forest-900">
                    <i class="fas fa-shopping-bag text-lg" aria-hidden="true"></i>
                    <span class="sr-only">Cart</span>
                    <span data-cart-count @if($cartCount < 1) hidden @endif class="absolute right-0.5 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-forest-700 px-0.5 text-[10px] text-white">{{ $cartCount }}</span>
                </a>
                <button type="button" x-on:click="mobileMenuOpen = !mobileMenuOpen; searchOpen = false" class="-mr-2 inline-flex h-tap w-tap items-center justify-center rounded-full text-forest-900" id="mobile-menu-button" aria-controls="mobile-menu" x-bind:aria-expanded="mobileMenuOpen.toString()">
                    <span class="sr-only">Menu</span>
                    <i class="fas fa-bars text-lg" x-show="!mobileMenuOpen" aria-hidden="true"></i>
                    <i class="fas fa-times text-lg" x-show="mobileMenuOpen" x-cloak aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- Desktop category row --}}
    <nav aria-label="Categories" class="hidden border-t hairline md:block">
        <ul class="page-container flex h-11 items-center gap-6 text-sm">
            @foreach($navCategories as $key => $label)
                @php $current = request()->routeIs('products.index') && request('category') === $key; @endphp
                <li>
                    <a href="{{ route('products.index', ['category' => $key]) }}" @if($current) aria-current="page" @endif
                       class="inline-flex min-h-tap items-center {{ $current ? 'font-medium text-forest-900 underline underline-offset-8' : 'text-ink-muted hover:text-forest-800' }}">{{ $label }}</a>
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- Mobile search --}}
    <div x-show="searchOpen" x-cloak x-transition.opacity.duration.150ms class="border-t hairline bg-cream-50 md:hidden" id="mobile-search">
        <form action="{{ route('products.index') }}" method="GET" role="search" class="page-container flex gap-2 py-3">
            <label for="mobile-search-input" class="sr-only">Search products</label>
            <input type="search" id="mobile-search-input" name="q" value="{{ $searchTerm }}" placeholder="Search products" x-ref="mobileSearch" class="field-input mt-0 flex-1">
            <button type="submit" class="btn-primary">Search</button>
        </form>
    </div>

    {{-- Mobile menu --}}
    <nav x-show="mobileMenuOpen" x-cloak x-transition.opacity.duration.150ms aria-label="Mobile" class="max-h-[calc(100vh-3.5rem)] overflow-y-auto border-t hairline bg-cream-50 md:hidden" id="mobile-menu">
        <div class="page-container space-y-1 py-3">
            <x-mobile-nav-link href="{{ route('home') }}" :active="request()->routeIs('home')">Home</x-mobile-nav-link>
            <x-mobile-nav-link href="{{ route('products.index') }}" :active="request()->routeIs('products.index') && ! request('category')">Shop all</x-mobile-nav-link>
            @foreach($navCategories as $key => $label)
                <x-mobile-nav-link href="{{ route('products.index', ['category' => $key]) }}" :active="request()->routeIs('products.index') && request('category') === $key" class="pl-6">{{ $label }}</x-mobile-nav-link>
            @endforeach
            <x-mobile-nav-link href="{{ route('academy') }}" :active="request()->routeIs('academy')">Academy</x-mobile-nav-link>
            <x-mobile-nav-link href="{{ route('cart') }}" :active="request()->routeIs('cart')">
                Cart
                <span data-cart-count @if($cartCount < 1) hidden @endif class="ml-2 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-forest-700 px-1 text-xs text-white">{{ $cartCount }}</span>
            </x-mobile-nav-link>
            <div class="flex items-center justify-between border-t hairline pt-3">
                <span class="text-sm text-ink-muted">Currency</span>
                <x-currency-selector />
            </div>
        </div>
    </nav>
</header>
