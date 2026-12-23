<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | Ivy Organics</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="icon" type="image/png" href="{{asset('images/favicon.png')}}">
    <!-- Toastr CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    @stack('styles')
</head>
<body data-page="{{ request()->route()?->getName() }}">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[80] focus:rounded-full focus:bg-forest-800 focus:px-5 focus:py-3 focus:text-white">Skip to content</a>
    <p id="cart-status" class="sr-only" role="status" aria-live="polite"></p>
    <!-- Navigation -->
    @include('components.navbar')
    <!-- Main Content -->
    <main id="main" tabindex="-1" class="focus:outline-none">
        @yield('content')
    </main>
    <!-- Footer -->
    @include('components.footer')
    @include('components.whatsapp-widget')
    @unless(request()->routeIs('cart', 'checkout'))
        <x-ui.drawer name="cart" title="Your cart">
            <div id="cart-drawer-body" data-url="{{ route('cart.drawer') }}" class="flex min-h-full flex-col">
                <p class="py-6 text-ink-muted">Loading your cart…</p>
            </div>
        </x-ui.drawer>
    @endunless
    <!-- Scripts -->

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script>
    toastr.options = {
        "closeButton": true,
        "progressBar": true,
        "positionClass": "toast-top-right", // or "toast-bottom-left", etc.
        "timeOut": "5000", // 5 seconds
        }

</script>
@if(session('success'))
    <script>
        toastr.success("{{ session('success') }}");
    </script>
@endif

@if(session('error'))
    <script>
        toastr.error("{{ session('error') }}");
    </script>
@endif

    @stack('scripts')
</body>
</html>