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

<a href="https://wa.me/{{ $whatsappNumber }}?text={{ rawurlencode($enquiry) }}"
   target="_blank"
   rel="noopener noreferrer"
   aria-label="Chat with Ivy Organics on WhatsApp"
   class="whatsapp-fab fixed bottom-5 right-5 z-[60] flex h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-lg transition duration-300 hover:scale-105 hover:bg-[#1ebe5d]">
    <i class="fab fa-whatsapp text-3xl"></i>
</a>
