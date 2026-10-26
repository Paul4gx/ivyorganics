<nav class="bg-white/95 backdrop-blur-md border-b border-green-900/10 sticky top-0 z-50" x-data="{ mobileMenuOpen: false }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-20">
            <div class="flex items-center">
                <a href="{{ route('home') }}" class="flex items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-green-700 text-white">
                        <i class="fas fa-leaf text-sm"></i>
                    </span>
                    <span class="text-2xl font-playfair text-green-800 font-bold tracking-tight">Ivy Organics</span>
                </a>
            </div>

            <div class="hidden md:flex md:items-center md:gap-2">
                <x-nav-link href="{{ route('home') }}" :active="request()->routeIs('home')">Home</x-nav-link>
                <x-nav-link href="{{ route('products.index') }}" :active="request()->routeIs('products.*')">Products</x-nav-link>
                <x-nav-link href="{{ route('cart') }}" class="inline-flex items-center" aria-label="Cart">
                    <i class="fas fa-shopping-cart"></i>
                    @if($cartCount > 0)
                        <span class="ml-1 bg-green-700 text-white text-xs rounded-full h-5 w-5 inline-flex items-center justify-center">
                            {{ $cartCount }}
                        </span>
                    @endif
                </x-nav-link>
                <x-currency-selector />
            </div>

            <div class="flex items-center gap-1 md:hidden">
                <x-currency-selector />
                <a href="{{ route('cart') }}" aria-label="Cart" class="relative inline-flex items-center justify-center p-2 text-gray-600 hover:text-green-700">
                    <i class="fas fa-shopping-cart"></i>
                    @if($cartCount > 0)
                        <span class="absolute -top-0.5 -right-0.5 bg-green-700 text-white text-[10px] rounded-full h-4 w-4 flex items-center justify-center">
                            {{ $cartCount }}
                        </span>
                    @endif
                </a>
                <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" class="inline-flex items-center justify-center p-2 rounded-md text-gray-600 hover:text-green-700 focus:outline-none" id="mobile-menu-button" :aria-expanded="mobileMenuOpen.toString()">
                    <span class="sr-only">Open main menu</span>
                    <i class="fas fa-bars text-lg" x-show="!mobileMenuOpen"></i>
                    <i class="fas fa-times text-lg" x-show="mobileMenuOpen"></i>
                </button>
            </div>
        </div>
    </div>
    <div x-show="mobileMenuOpen" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-1" class="md:hidden border-t border-green-900/10 bg-white" id="mobile-menu">
        <div class="px-4 py-3 space-y-1">
            <x-mobile-nav-link href="{{ route('home') }}" :active="request()->routeIs('home')">Home</x-mobile-nav-link>
            <x-mobile-nav-link href="{{ route('products.index') }}" :active="request()->routeIs('products.*')">Products</x-mobile-nav-link>
            <x-mobile-nav-link href="{{ route('cart') }}">
                Cart
                @if($cartCount > 0)
                    <span class="ml-1 bg-green-700 text-white text-xs rounded-full h-5 w-5 inline-flex items-center justify-center">
                        {{ $cartCount }}
                    </span>
                @endif
            </x-mobile-nav-link>
        </div>
    </div>
</nav>
