@php
    $whatsappNumber = preg_replace('/\D+/', '', (string) config('services.contact.whatsapp'));
    $enquiry = 'Hello Ivy Organics, I would like to make an enquiry.';
    if (request()->routeIs('products.show') && isset($product)) {
        $productName = is_array($product) ? ($product['name'] ?? null) : ($product->name ?? null);
        if ($productName) {
            $enquiry = 'Hello Ivy Organics, I would like to enquire about '.$productName.'.';
        }
    }
@endphp

{{-- Moves above sticky bars (--fab-offset) and fades out over [data-fab-avoid] buttons; see resources/js/whatsapp-fab.js --}}
<a href="https://wa.me/{{ $whatsappNumber }}?text={{ rawurlencode($enquiry) }}"
   target="_blank"
   rel="noopener noreferrer"
   aria-label="Chat with Ivy Organics on WhatsApp"
   data-whatsapp-fab
   style="bottom: calc(1.25rem + var(--fab-offset, 0px))"
   class="fixed right-5 z-[60] flex h-14 w-14 items-center justify-center rounded-full bg-[#1DA851] text-white shadow-lift transition-[opacity,background-color,bottom] duration-200 hover:bg-[#178F44] data-[covering]:pointer-events-none data-[covering]:opacity-0">
    <i class="fab fa-whatsapp text-3xl" aria-hidden="true"></i>
</a>
