<footer class="bg-forest-950 pb-28 pt-16 text-cream-100">
    <div class="page-container">
        <div class="grid grid-cols-1 gap-10 sm:grid-cols-2 md:grid-cols-4">
            <div class="sm:col-span-2 md:col-span-2">
                <div class="flex items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-forest-700 text-white">
                        <i class="fas fa-leaf text-sm" aria-hidden="true"></i>
                    </span>
                    <p class="font-playfair text-xl font-bold text-cream-50">Ivy Organics</p>
                </div>
                <p class="mt-4 max-w-xs text-forest-100">Pure, natural products for your body and home.</p>
            </div>

            <nav aria-labelledby="footer-shop">
                <h2 id="footer-shop" class="text-eyebrow uppercase text-forest-200">Shop</h2>
                <ul class="mt-4 space-y-1">
                    <li><a href="{{ route('products.index') }}" class="inline-block py-1.5 text-cream-100 hover:text-white hover:underline hover:underline-offset-4">All products</a></li>
                    @foreach($navCategories as $key => $label)
                        <li><a href="{{ route('products.index', ['category' => $key]) }}" class="inline-block py-1.5 text-cream-100 hover:text-white hover:underline hover:underline-offset-4">{{ $label }}</a></li>
                    @endforeach
                    <li><a href="{{ route('academy') }}" class="inline-block py-1.5 text-cream-100 hover:text-white hover:underline hover:underline-offset-4">Academy</a></li>
                </ul>
            </nav>

            <div>
                <h2 class="text-eyebrow uppercase text-forest-200">Contact</h2>
                <ul class="mt-4 space-y-1">
                    @if(config('services.contact.address'))
                        <li class="flex items-start gap-3 py-1.5">
                            <i class="fas fa-map-marker-alt mt-1 w-4 text-forest-300" aria-hidden="true"></i>
                            <span>{{ config('services.contact.address') }}</span>
                        </li>
                    @endif
                    <li>
                        <a href="tel:+{{ preg_replace('/\D+/', '', config('services.contact.phone')) }}" class="flex items-start gap-3 py-1.5 text-cream-100 hover:text-white hover:underline hover:underline-offset-4">
                            <i class="fas fa-phone-alt mt-1 w-4 text-forest-300" aria-hidden="true"></i>{{ config('services.contact.phone') }}
                        </a>
                    </li>
                    <li>
                        <a href="https://wa.me/{{ preg_replace('/\D+/', '', config('services.contact.whatsapp')) }}" target="_blank" rel="noopener noreferrer" class="flex items-start gap-3 py-1.5 text-cream-100 hover:text-white hover:underline hover:underline-offset-4">
                            <i class="fab fa-whatsapp mt-1 w-4 text-forest-300" aria-hidden="true"></i>WhatsApp
                        </a>
                    </li>
                    @if(config('services.contact.email'))
                        <li>
                            <a href="mailto:{{ config('services.contact.email') }}" class="flex items-start gap-3 break-all py-1.5 text-cream-100 hover:text-white hover:underline hover:underline-offset-4">
                                <i class="fas fa-envelope mt-1 w-4 text-forest-300" aria-hidden="true"></i>{{ config('services.contact.email') }}
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="mt-12 flex flex-col gap-4 border-t border-white/15 pt-8 md:flex-row md:items-center md:justify-between">
            <p class="text-sm text-forest-100">© {{ date('Y') }} Ivy Organics. All rights reserved.</p>
            <nav aria-label="Policies" class="flex flex-wrap gap-x-6 gap-y-1 text-sm">
                <a href="{{ route('legal.terms') }}" class="inline-block py-1.5 text-cream-100 hover:text-white hover:underline">Terms</a>
                <a href="{{ route('legal.privacy') }}" class="inline-block py-1.5 text-cream-100 hover:text-white hover:underline">Privacy</a>
                <a href="{{ route('legal.shipping') }}" class="inline-block py-1.5 text-cream-100 hover:text-white hover:underline">Shipping</a>
                <a href="{{ route('legal.returns') }}" class="inline-block py-1.5 text-cream-100 hover:text-white hover:underline">Returns</a>
            </nav>
        </div>
    </div>
</footer>
