<nav aria-label="Main" class="sticky top-0 z-50 border-b hairline bg-cream-50/95 backdrop-blur-md" x-data="{ mobileMenuOpen: false }" x-on:keydown.escape="mobileMenuOpen = false">
    <div class="page-container">
        <div class="flex h-16 items-center justify-between gap-4 md:h-20">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-forest-700 text-white sm:h-9 sm:w-9">
                    <i class="fas fa-leaf text-sm" aria-hidden="true"></i>
                </span>
                <span class="whitespace-nowrap font-playfair text-xl font-bold tracking-tight text-forest-800 sm:text-2xl">Ivy Organics</span>
            </a>

            <div class="hidden md:flex md:items-center md:gap-1">
                <x-nav-link href="{{ route('home') }}" :active="request()->routeIs('home')">Home</x-nav-link>
                <x-nav-link href="{{ route('products.index') }}" :active="request()->routeIs('products.*')">Shop</x-nav-link>
                <x-nav-link href="{{ route('cart') }}" :active="request()->routeIs('cart')" class="gap-1.5">
                    <i class="fas fa-shopping-bag" aria-hidden="true"></i>
                    <span class="sr-only">Cart</span>
                    <span data-cart-count @if($cartCount < 1) hidden @endif class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-forest-700 px-1 text-xs text-white">{{ $cartCount }}</span>
                </x-nav-link>
                <x-currency-selector />
            </div>

            <div class="flex items-center md:hidden">
                <x-currency-selector />
                <a href="{{ route('cart') }}" class="relative inline-flex h-tap w-tap items-center justify-center text-forest-900">
                    <i class="fas fa-shopping-bag text-lg" aria-hidden="true"></i>
                    <span class="sr-only">Cart</span>
                    <span data-cart-count @if($cartCount < 1) hidden @endif class="absolute right-0.5 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-forest-700 px-0.5 text-[10px] text-white">{{ $cartCount }}</span>
                </a>
                <button type="button" x-on:click="mobileMenuOpen = !mobileMenuOpen" class="inline-flex h-tap w-tap items-center justify-center rounded-full text-forest-900" id="mobile-menu-button" aria-controls="mobile-menu" x-bind:aria-expanded="mobileMenuOpen.toString()">
                    <span class="sr-only">Menu</span>
                    <i class="fas fa-bars text-lg" x-show="!mobileMenuOpen" aria-hidden="true"></i>
                    <i class="fas fa-times text-lg" x-show="mobileMenuOpen" x-cloak aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>
    <div x-show="mobileMenuOpen" x-cloak x-transition.opacity.duration.150ms class="border-t hairline bg-cream-50 md:hidden" id="mobile-menu">
        <div class="page-container space-y-1 py-3">
            <x-mobile-nav-link href="{{ route('home') }}" :active="request()->routeIs('home')">Home</x-mobile-nav-link>
            <x-mobile-nav-link href="{{ route('products.index') }}" :active="request()->routeIs('products.*')">Shop all</x-mobile-nav-link>
            @foreach(\App\Models\Product::categories() as $key => $label)
                <x-mobile-nav-link href="{{ route('products.index', ['category' => $key]) }}" :active="request()->routeIs('products.index') && request('category') === $key" class="pl-6">{{ $label }}</x-mobile-nav-link>
            @endforeach
            <x-mobile-nav-link href="{{ route('cart') }}" :active="request()->routeIs('cart')">
                Cart
                <span data-cart-count @if($cartCount < 1) hidden @endif class="ml-2 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-forest-700 px-1 text-xs text-white">{{ $cartCount }}</span>
            </x-mobile-nav-link>
        </div>
    </div>
</nav>
