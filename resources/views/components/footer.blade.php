<footer class="bg-green-950 text-white pt-16 pb-28">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-10">
            <div>
                <div class="flex items-center gap-2 mb-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-green-700 text-white">
                        <i class="fas fa-leaf text-sm"></i>
                    </span>
                    <h3 class="text-xl font-playfair font-bold">Ivy Organics</h3>
                </div>
                <p class="text-green-100/90 max-w-xs">Pure, natural products for your body and home.</p>
            </div>

            <div>
                <h4 class="font-semibold text-lg mb-4">Shop</h4>
                <ul class="space-y-2">
                    <li><a href="{{ route('products.index') }}" class="text-green-100 hover:text-white">All Products</a></li>
                    <li><a href="{{ route('products.index') }}?category=body-care" class="text-green-100 hover:text-white">Body Care</a></li>
                    <li><a href="{{ route('products.index') }}?category=hair-care" class="text-green-100 hover:text-white">Hair Care</a></li>
                    <li><a href="{{ route('products.index') }}?category=face-care" class="text-green-100 hover:text-white">Face Care</a></li>
                    <li><a href="{{ route('products.index') }}?category=wellness" class="text-green-100 hover:text-white">Wellness</a></li>
                </ul>
            </div>

            <div>
                <h4 class="font-semibold text-lg mb-4">Contact</h4>
                <ul class="space-y-3">
                    @if(config('services.contact.address'))
                    <li class="flex items-start">
                        <i class="fas fa-map-marker-alt mt-1 mr-3 text-green-300"></i>
                        <span class="text-green-100">{{ config('services.contact.address') }}</span>
                    </li>
                    @endif
                    <li class="flex items-start">
                        <i class="fas fa-phone-alt mt-1 mr-3 text-green-300"></i>
                        <a href="tel:+{{ preg_replace('/\D+/', '', config('services.contact.phone')) }}" class="text-green-100 hover:text-white">{{ config('services.contact.phone') }}</a>
                    </li>
                    <li class="flex items-start">
                        <i class="fab fa-whatsapp mt-1 mr-3 text-green-300"></i>
                        <a href="https://wa.me/{{ preg_replace('/\D+/', '', config('services.contact.whatsapp')) }}" target="_blank" rel="noopener noreferrer" class="text-green-100 hover:text-white">WhatsApp</a>
                    </li>
                    @if(config('services.contact.email'))
                    <li class="flex items-start">
                        <i class="fas fa-envelope mt-1 mr-3 text-green-300"></i>
                        <a href="mailto:{{ config('services.contact.email') }}" class="text-green-100 hover:text-white">{{ config('services.contact.email') }}</a>
                    </li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="border-t border-green-800 mt-12 pt-8">
            <p class="text-green-100/80 text-sm">© {{ date('Y') }} Ivy Organics. All rights reserved.</p>
        </div>
    </div>
</footer>
