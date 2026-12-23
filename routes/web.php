<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SeoController;
use App\Models\Product;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;


Route::get('/', HomeController::class)->name('home');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
Route::post('/products/{product}/reviews', [ReviewController::class, 'store'])->middleware('throttle:5,1')->name('reviews.store');
Route::get('/academy', [ProductController::class, 'academy'])->name('academy');

// Policy pages (draft text awaiting client approval)
Route::view('/terms', 'pages.legal.terms')->name('legal.terms');
Route::view('/privacy', 'pages.legal.privacy')->name('legal.privacy');
Route::view('/shipping-policy', 'pages.legal.shipping')->name('legal.shipping');
Route::view('/returns', 'pages.legal.returns')->name('legal.returns');

// Currency routes
Route::post('/currency/switch', [CurrencyController::class, 'switch'])->name('currency.switch');
Route::post('/currency/switch-ajax', [CurrencyController::class, 'switchAjax'])->name('currency.switch.ajax');
Route::get('/currency/current', [CurrencyController::class, 'getCurrentCurrency'])->name('currency.current');
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/currency/debug', function () {
        $currencyService = app(\App\Services\CurrencyService::class);
        $request = request();

        return response()->json([
            'ip' => $request->ip(),
            'detected_currency' => $currencyService->detectCurrencyFromIP($request),
            'current_currency' => $currencyService->getCurrentCurrency($request),
            'cookie_currency' => $request->cookie('selected_currency'),
            'exchange_rate' => $currencyService->getRealTimeExchangeRate('NGN', 'USD'),
            'sample_price_ngn' => $currencyService->formatPrice(1000, 'NGN'),
            'sample_price_usd' => $currencyService->formatPrice(1000, 'USD'),
        ]);
    })->name('currency.debug');

    Route::get('/currency/clear-cache', [CurrencyController::class, 'clearCache'])->name('currency.clear-cache');
});

Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::get('/cart/drawer', [CartController::class, 'drawer'])->name('cart.drawer');
Route::post('/cart/add/{id}', [CartController::class, 'add'])->whereNumber('id')->name('cart.add');
Route::delete('/cart/remove/{id}', [CartController::class, 'remove'])->whereNumber('id')->name('cart.remove');
Route::post('/cart/update/{id}', [CartController::class, 'update'])->whereNumber('id')->name('cart.update');
// Route::get('/checkout', function () {
//     $cart = json_decode(request()->cookie('cart', '[]'), true);
//     $products = Product::allFromJson()
//         ->filter(function ($product) use ($cart) {
//             return in_array($product['id'], array_column($cart, 'id'));
//         })
//         ->map(function ($product) use ($cart) {
//             $cartItem = collect($cart)->firstWhere('id', $product['id']);
//             $product['quantity'] = $cartItem['quantity'] ?? 1;
//             $product['total'] = $product['price'] * $product['quantity'];
//             return $product;
//         });
    
//     $subtotal = $products->sum('total');
//     $total = $subtotal + 5.00; // Shipping
    
//     return view('pages.checkout', compact('products', 'subtotal', 'total'));
// })->name('checkout');

// Route::post('/checkout', function () {
//     // Validate form data
//     $validated = request()->validate([
//         'first_name' => 'required|string|max:255',
//         'last_name' => 'required|string|max:255',
//         'email' => 'required|email',
//         'phone' => 'required|string',
//         'address' => 'required|string',
//         'city' => 'required|string',
//         'state' => 'required|string',
//         'zip' => 'required|string',
//         'country' => 'required|string',
//         'transfer_name' => 'required|string',
//         'transfer_amount' => 'required|numeric',
//         'transfer_date' => 'required|date',
//         'transfer_reference' => 'required|string',
//     ]);
    
//     // Generate order ID
//     $orderId = 'IVY-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
    
//     // Get cart items
//     $cart = json_decode(request()->cookie('cart', '[]'), true);
//     $products = Product::allFromJson()
//         ->filter(function ($product) use ($cart) {
//             return in_array($product['id'], array_column($cart, 'id'));
//         });    
//     return redirect()->route('checkout.success')
//         ->with('order_id', $orderId)
//         ->withoutCookie('cart');
// })->name('checkout.submit');
    
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.submit');
Route::post('/checkout/quote', [CheckoutController::class, 'quote'])->name('checkout.quote');
Route::get('/checkout/verify', [CheckoutController::class, 'verify'])->name('checkout.verify');
Route::get('/checkout/success', function () {
    if (!session()->has('order_id')) {
        return redirect()->route('home');
    }
    
    // order_id is flashed once by the verify step, so the purchase event can't repeat on refresh.
    $order = \App\Models\Order::where('order_number', session('order_id'))->where('payment_status', 'paid')->first();

    return view('pages.checkout-success', [
        'orderId' => session('order_id'),
        'purchase' => $order ? [
            'transaction_id' => $order->order_number,
            'currency' => $order->currency ?: 'NGN',
            'value' => (float) $order->total,
            'shipping' => (float) $order->shipping_fee,
            'items' => collect($order->order_items)->map(fn ($item) => [
                'item_id' => (string) ($item['id'] ?? $item['product_id'] ?? ''),
                'item_name' => $item['name'] ?? '',
                'price' => (float) ($item['charged_price'] ?? $item['price'] ?? 0),
                'quantity' => (int) ($item['quantity'] ?? 1),
            ])->values()->all(),
        ] : null,
    ]);
})->name('checkout.success');
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Admin Routes
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [App\Http\Controllers\Admin\AdminController::class, 'dashboard'])->name('dashboard');
    
    // Products
    Route::resource('products', App\Http\Controllers\Admin\ProductController::class);
    
    // Reviews (approve before publishing)
    Route::get('reviews', [App\Http\Controllers\Admin\ReviewController::class, 'index'])->name('reviews.index');
    Route::patch('reviews/{review}', [App\Http\Controllers\Admin\ReviewController::class, 'update'])->name('reviews.update');
    Route::delete('reviews/{review}', [App\Http\Controllers\Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');

    // Store settings
    Route::get('settings', [App\Http\Controllers\Admin\SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [App\Http\Controllers\Admin\SettingsController::class, 'update'])->name('settings.update');

    // Orders
    Route::resource('orders', App\Http\Controllers\Admin\OrderController::class)->only(['index', 'show', 'update']);
    
    // Shipping
    Route::get('shipping', [App\Http\Controllers\Admin\ShippingController::class, 'index'])->name('shipping.index');
    Route::get('shipping/countries/{country}/states', [App\Http\Controllers\Admin\ShippingController::class, 'showStates'])->name('shipping.countries.states.view');
    
    // Country routes
    Route::post('shipping/countries', [App\Http\Controllers\Admin\ShippingController::class, 'storeCountry'])->name('shipping.countries.store');
    Route::put('shipping/countries/{country}', [App\Http\Controllers\Admin\ShippingController::class, 'updateCountry'])->name('shipping.countries.update');
    Route::delete('shipping/countries/{country}', [App\Http\Controllers\Admin\ShippingController::class, 'destroyCountry'])->name('shipping.countries.destroy');
    Route::patch('shipping/countries/{country}/toggle', [App\Http\Controllers\Admin\ShippingController::class, 'toggleCountry'])->name('shipping.countries.toggle');
    
    // State routes
    Route::post('shipping/states', [App\Http\Controllers\Admin\ShippingController::class, 'storeState'])->name('shipping.states.store');
    Route::put('shipping/states/{state}', [App\Http\Controllers\Admin\ShippingController::class, 'updateState'])->name('shipping.states.update');
    Route::delete('shipping/states/{state}', [App\Http\Controllers\Admin\ShippingController::class, 'destroyState'])->name('shipping.states.destroy');
    Route::patch('shipping/states/{state}/toggle', [App\Http\Controllers\Admin\ShippingController::class, 'toggleState'])->name('shipping.states.toggle');
    
    // API routes
    Route::get('shipping/countries/{country}/states/api', [App\Http\Controllers\Admin\ShippingController::class, 'getStatesByCountry'])->name('shipping.countries.states');
    Route::get('shipping/fee/{country}/{state?}', [App\Http\Controllers\Admin\ShippingController::class, 'getShippingFee'])->name('shipping.fee');
});

require __DIR__.'/auth.php';