@php
    // @section('x', 'value') stores escaped text; decode once so {{ }} below doesn't double-escape.
    $section = fn ($name) => trim(html_entity_decode(View::yieldContent($name), ENT_QUOTES | ENT_HTML5));
    $pageTitle = View::hasSection('full_title') ? $section('full_title') : $section('title').' | Ivy Organics';
    $metaDescription = $section('meta_description')
        ?: 'Handcrafted skin, hair and wellness products from Ivy Organics, made in small batches. Delivery across Nigeria and abroad with secure Paystack checkout.';
    $canonical = $section('canonical') ?: url()->current();
    $ogImage = $section('og_image') ?: asset('images/hero.jpg');
    $ga4 = \App\Models\Setting::get('ga4_id');
    $metaPixel = \App\Models\Setting::get('meta_pixel_id');
    $flash = session('success') ? ['type' => 'success', 'message' => session('success')]
        : (session('error') ? ['type' => 'error', 'message' => session('error')] : null);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ Str::limit($metaDescription, 160) }}">
    <link rel="canonical" href="{{ $canonical }}">
    @hasSection('robots')
        <meta name="robots" content="{{ $section('robots') }}">
    @endif
    <meta property="og:site_name" content="Ivy Organics">
    <meta property="og:type" content="{{ $section('og_type') ?: 'website' }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ Str::limit($metaDescription, 200) }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#10321f">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    @stack('preload')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    @stack('structured-data')

    @if($ga4 || $metaPixel)
        <script>
            window.dataLayer = window.dataLayer || [];
            window.ivyTracking = @json(array_filter(['ga4' => $ga4, 'metaPixel' => $metaPixel]));
        </script>
    @endif
    @if($ga4)
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($ga4) }}"></script>
        <script>
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', @json($ga4));
        </script>
    @endif
    @if($metaPixel)
        <script>
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', @json($metaPixel));
            fbq('track', 'PageView');
        </script>
    @endif
</head>
<body data-page="{{ request()->route()?->getName() }}">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[80] focus:rounded-full focus:bg-forest-800 focus:px-5 focus:py-3 focus:text-white">Skip to content</a>
    <p id="cart-status" class="sr-only" role="status" aria-live="polite"></p>
    @include('components.navbar')
    <main id="main" tabindex="-1" class="focus:outline-none">
        @yield('content')
    </main>
    @include('components.footer')
    @include('components.whatsapp-widget')
    @unless(request()->routeIs('cart', 'checkout'))
        <x-ui.drawer name="cart" title="Your cart">
            <div id="cart-drawer-body" data-url="{{ route('cart.drawer') }}" class="flex min-h-full flex-col">
                <p class="py-6 text-ink-muted">Loading your cart…</p>
            </div>
        </x-ui.drawer>
    @endunless

    @if($flash)
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 6000)" x-show="show" x-transition.opacity
             role="{{ $flash['type'] === 'error' ? 'alert' : 'status' }}"
             class="fixed inset-x-4 top-20 z-[75] mx-auto flex max-w-md items-start gap-3 rounded-card px-4 py-3 text-sm shadow-lift ring-1 ring-inset md:top-28 {{ $flash['type'] === 'error' ? 'bg-red-50 text-red-900 ring-red-200' : 'bg-forest-50 text-forest-900 ring-forest-200' }}">
            <p class="flex-1">{{ $flash['message'] }}</p>
            <button type="button" x-on:click="show = false" class="-m-2 inline-flex h-tap w-tap items-center justify-center rounded-full" aria-label="Dismiss message">
                <x-icon name="close" class="h-4 w-4" />
            </button>
        </div>
    @endif

    @stack('analytics')
    @stack('scripts')
</body>
</html>
